<?php
declare(strict_types=1);

namespace App\AI;

use App\Core\DB;
use App\Core\Logger;

/**
 * Builds providers from .env, applies the global quota, logs usage, falls back to a
 * second provider, and guarantees the caller gets parsed + validated JSON.
 */
final class AiManager
{
    public static function provider(string $name): Provider
    {
        $name = strtolower(trim($name));
        $compat = static function (string $prefix, string $name, bool $requiresKey = true, array $extra = []): OpenAICompatibleProvider {
            return new OpenAICompatibleProvider(
                $name,
                (string) env($prefix . '_BASE_URL', ''),
                env($prefix . '_API_KEY'),
                (string) env($prefix . '_MODEL', ''),
                env_bool($prefix . '_JSON_MODE', true),
                $requiresKey,
                $extra
            );
        };
        return match ($name) {
            'groq' => $compat('GROQ', 'groq', true, ['reasoning_effort' => env('GROQ_REASONING_EFFORT', 'low')]),
            'xai', 'grok' => $compat('XAI', 'xai'),
            'openai' => $compat('OPENAI', 'openai', true, ['reasoning_effort' => env('OPENAI_REASONING_EFFORT', 'low')]),
            'gemini' => new GeminiProvider(
                (string) env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
                env('GEMINI_API_KEY'),
                (string) env('GEMINI_MODEL', 'gemini-3-flash-preview'),
                env('GEMINI_THINKING_LEVEL', 'low'),
                env('GEMINI_TEMPERATURE') !== null ? (float) env('GEMINI_TEMPERATURE') : null,
            ),
            // For older "AIza…" keys you can also use Gemini's OpenAI-compatible endpoint:
            'gemini_openai' => $compat('GEMINI_OPENAI', 'gemini_openai'),
            'openrouter' => $compat('OPENROUTER', 'openrouter'),
            'ollama' => $compat('OLLAMA', 'ollama', false),
            'custom' => $compat('CUSTOM', 'custom', false),
            'anthropic', 'claude' => new AnthropicProvider((string) env('ANTHROPIC_BASE_URL', 'https://api.anthropic.com/v1'), env('ANTHROPIC_API_KEY'), (string) env('ANTHROPIC_MODEL', '')),
            'mock' => new MockProvider(),
            default => throw new AiException("Unknown AI_PROVIDER '$name'.", 'config'),
        };
    }

    /** @return Provider[] primary first, then fallback (if configured) */
    public static function chain(): array
    {
        $chain = [self::provider((string) env('AI_PROVIDER', 'groq'))];
        $fb = env('AI_FALLBACK_PROVIDER');
        if ($fb && strtolower($fb) !== strtolower((string) env('AI_PROVIDER', 'groq'))) {
            $p = self::provider($fb);
            if ($p->isConfigured()) {
                $chain[] = $p;
            }
        }
        return $chain;
    }

    public static function status(): array
    {
        $out = [];
        foreach (self::chain() as $i => $p) {
            $out[] = ['role' => $i === 0 ? 'primary' : 'fallback', 'name' => $p->name(), 'model' => $p->model(), 'configured' => $p->isConfigured()];
        }
        return $out;
    }

    /**
     * Ask for JSON and validate it.
     *
     * @param callable(array):array $validate normalises the decoded JSON or throws AiException('bad_output')
     * @return array{data:array, provider:string, model:string}
     */
    public static function json(string $system, string $user, callable $validate, array $opts, ?int $userId, ?int $reportId): array
    {
        $globalCap = env_int('AI_DAILY_CALLS_GLOBAL', 500);
        $today = (int) DB::value('SELECT COUNT(*) FROM ai_usage WHERE created_at >= ?', [gmdate('Y-m-d 00:00:00')]);
        if ($today >= $globalCap) {
            throw new AiException('The site reached its daily AI limit. Please try again tomorrow.', 'quota');
        }

        $opts += ['max_tokens' => env_int('AI_MAX_TOKENS', 3500), 'temperature' => (float) env('AI_TEMPERATURE', '0.2'), 'json' => true];
        $lastError = null;
        foreach (self::chain() as $provider) {
            $note = '';
            for ($attempt = 1; $attempt <= 2; $attempt++) {
                $t0 = microtime(true);
                try {
                    $res = $provider->complete($system, $user . $note, $opts);
                    $data = self::decode($res->text);
                    if ($data === null) {
                        throw new AiException($res->truncated ? 'The AI answer was cut off.' : 'The AI did not return valid JSON.', $res->truncated ? 'too_large' : 'bad_output');
                    }
                    $data = $validate($data);
                    self::log($userId, $reportId, $provider, $opts['purpose'] ?? 'ai', $res, true, null, $t0);
                    return ['data' => $data, 'provider' => $provider->name(), 'model' => $provider->model()];
                } catch (AiException $e) {
                    self::log($userId, $reportId, $provider, $opts['purpose'] ?? 'ai', $res ?? null, false, $e->kind . ': ' . $e->getMessage(), $t0);
                    unset($res);
                    $lastError = $e;
                    Logger::warning('AI call failed', ['provider' => $provider->name(), 'kind' => $e->kind, 'msg' => $e->getMessage()]);
                    if ($e->kind === 'bad_output' && $attempt === 1) {
                        $note = "\n\nIMPORTANT: your previous answer was not valid JSON matching the schema. Return ONLY the JSON object, exactly as specified.";
                        continue; // one repair attempt on the same provider
                    }
                    break;
                }
            }
            // rate limits are handled by the caller (wait + retry) unless a fallback exists
            if ($lastError && $lastError->kind === 'rate_limit' && count(self::chain()) === 1) {
                throw $lastError;
            }
        }
        throw $lastError ?? new AiException('AI request failed.', 'server');
    }

    /** Extract the first JSON object from a model answer (handles ```json fences and stray text). */
    public static function decode(string $text): ?array
    {
        $text = trim($text);
        $text = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $text) ?? $text;
        $data = json_decode($text, true);
        if (is_array($data)) {
            return $data;
        }
        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start === false || $end === false || $end <= $start) {
            return null;
        }
        $data = json_decode(substr($text, $start, $end - $start + 1), true);
        return is_array($data) ? $data : null;
    }

    private static function log(?int $userId, ?int $reportId, Provider $p, string $purpose, ?AiResult $res, bool $ok, ?string $error, float $t0): void
    {
        DB::insert('ai_usage', [
            'user_id' => $userId,
            'report_id' => $reportId,
            'provider' => $p->name(),
            'model' => mb_substr($p->model(), 0, 120),
            'purpose' => $purpose,
            'prompt_tokens' => $res?->promptTokens ?? 0,
            'completion_tokens' => $res?->completionTokens ?? 0,
            'success' => $ok ? 1 : 0,
            'error' => $error ? mb_substr($error, 0, 255) : null,
            'latency_ms' => (int) round((microtime(true) - $t0) * 1000),
            'created_at' => now_utc(),
        ]);
    }
}
