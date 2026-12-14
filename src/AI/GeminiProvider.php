<?php
declare(strict_types=1);

namespace App\AI;

use App\Core\Http;

/**
 * Google Gemini via the NATIVE generateContent API.
 *
 * Why native and not the OpenAI-compatible endpoint: new AI Studio keys start with "AQ."
 * (auth keys). They work on the native endpoint with the x-goog-api-key header, but are
 * often rejected by the OpenAI-compatible endpoint.
 *
 * Consistency: answers are forced into a JSON schema (responseJsonSchema). For Gemini 3,
 * Google recommends keeping temperature at 1.0, so we don't lower it; the schema and the
 * app's own validation keep the output consistent.
 */
final class GeminiProvider implements Provider
{
    /** Which optional request fields this API accepted (learned once per process). */
    private static array $dropped = [];

    public function __construct(
        private readonly string $baseUrl,
        private readonly ?string $apiKey,
        private readonly string $model,
        private readonly ?string $thinkingLevel,
        private readonly ?float $temperature,
    ) {
    }

    public function name(): string { return 'gemini'; }
    public function model(): string { return $this->model; }

    public function isConfigured(): bool
    {
        return (string) $this->apiKey !== '' && $this->model !== '';
    }

    public function complete(string $system, string $user, array $opts = []): AiResult
    {
        if (!$this->isConfigured()) {
            throw new AiException('Gemini is not configured (set GEMINI_API_KEY and GEMINI_MODEL in .env).', 'config');
        }
        $base = rtrim(preg_replace('#/openai/?$#', '', $this->baseUrl) ?? $this->baseUrl, '/');
        $url = $base . '/models/' . rawurlencode($this->model) . ':generateContent';

        $gen = [
            // Thinking tokens count against this budget, so Gemini gets a larger one.
            'maxOutputTokens' => max((int) ($opts['max_tokens'] ?? 0), env_int('GEMINI_MAX_TOKENS', 16000)),
            'responseMimeType' => 'application/json',
        ];
        if (!empty($opts['schema'])) {
            $gen['responseJsonSchema'] = $opts['schema'];
        }
        $isGemini3 = (bool) preg_match('/gemini-[3-9]/', $this->model);
        $temp = $this->temperature ?? ($isGemini3 ? 1.0 : (float) ($opts['temperature'] ?? 0.2));
        $gen['temperature'] = $temp;
        if ($this->thinkingLevel) {
            $gen['thinkingConfig'] = $isGemini3
                ? ['thinkingLevel' => $this->thinkingLevel]
                : ['thinkingBudget' => ['minimal' => 0, 'low' => 1024, 'medium' => 8192, 'high' => 24576][$this->thinkingLevel] ?? 1024];
        }

        $payload = [
            'systemInstruction' => ['parts' => [['text' => $system]]],
            'contents' => [['role' => 'user', 'parts' => [['text' => $user]]]],
            'generationConfig' => $gen,
        ];

        // If the API rejects an optional field (older/newer API revisions), drop it and retry.
        $optional = ['thinkingConfig', 'responseJsonSchema', 'responseMimeType'];
        foreach (self::$dropped as $f) {
            unset($payload['generationConfig'][$f]);
        }
        for ($try = 0; $try < 4; $try++) {
            $res = Http::postJson($url, $payload, ['x-goog-api-key: ' . $this->apiKey], env_int('AI_TIMEOUT_SECONDS', 90));
            if ($res['error'] !== null) {
                throw new AiException('Could not reach Gemini: ' . $res['error'], 'network');
            }
            $data = json_decode($res['body'], true);
            $data = is_array($data) ? $data : [];
            if ($res['status'] === 400) {
                $msg = (string) ($data['error']['message'] ?? '');
                $field = null;
                foreach ($optional as $f) {
                    if (isset($payload['generationConfig'][$f]) && (stripos($msg, $f) !== false || stripos($msg, $this->snake($f)) !== false)) {
                        $field = $f;
                        break;
                    }
                }
                if ($field !== null) {
                    unset($payload['generationConfig'][$field]);
                    self::$dropped[] = $field;
                    continue;
                }
                // Schema too complex for Gemini to enforce: retry this call without it.
                // The prompt still describes the exact shape, and the app validates the answer.
                if (isset($payload['generationConfig']['responseJsonSchema']) && preg_match('/schema|too many states|constraint/i', $msg)) {
                    unset($payload['generationConfig']['responseJsonSchema']);
                    continue;
                }
            }
            if ($res['status'] !== 200) {
                throw self::error($res['status'], $data, $res['headers']);
            }
            return $this->parse($data);
        }
        throw new AiException('Gemini rejected the request format.', 'config');
    }

    private function parse(array $data): AiResult
    {
        if (!empty($data['promptFeedback']['blockReason'])) {
            throw new AiException('Gemini blocked the request (' . $data['promptFeedback']['blockReason'] . ').', 'bad_output');
        }
        $cand = $data['candidates'][0] ?? null;
        $text = '';
        foreach ($cand['content']['parts'] ?? [] as $p) {
            if (empty($p['thought']) && isset($p['text'])) {
                $text .= $p['text'];
            }
        }
        $finish = (string) ($cand['finishReason'] ?? '');
        if (trim($text) === '') {
            throw new AiException('Gemini returned an empty answer' . ($finish ? " ($finish)" : '') . '.', $finish === 'MAX_TOKENS' ? 'too_large' : 'bad_output');
        }
        $u = $data['usageMetadata'] ?? [];
        return new AiResult(
            $text,
            (int) ($u['promptTokenCount'] ?? 0),
            (int) ($u['candidatesTokenCount'] ?? 0) + (int) ($u['thoughtsTokenCount'] ?? 0),
            $finish === 'MAX_TOKENS',
        );
    }

    /** Gemini errors: 429 carries RetryInfo.retryDelay and QuotaFailure ids (per-minute vs per-day). */
    public static function error(int $status, array $data, array $headers): AiException
    {
        $err = $data['error'] ?? [];
        $msg = is_string($err['message'] ?? null) ? mb_substr($err['message'], 0, 300) : '';
        $statusName = (string) ($err['status'] ?? '');
        $retry = null;
        $daily = false;
        foreach ($err['details'] ?? [] as $d) {
            $type = (string) ($d['@type'] ?? '');
            if (str_ends_with($type, 'RetryInfo') && preg_match('/^([\d.]+)s$/', (string) ($d['retryDelay'] ?? ''), $m)) {
                $retry = (int) ceil((float) $m[1]);
            }
            if (str_ends_with($type, 'QuotaFailure')) {
                foreach ($d['violations'] ?? [] as $v) {
                    if (stripos((string) ($v['quotaId'] ?? ''), 'PerDay') !== false) {
                        $daily = true;
                    }
                }
            }
            if (str_ends_with($type, 'ErrorInfo') && ($d['reason'] ?? '') === 'ACCESS_TOKEN_TYPE_UNSUPPORTED') {
                return new AiException('Gemini did not accept this key type. Create a new key in Google AI Studio and make sure GEMINI_BASE_URL is the native endpoint (…/v1beta, not …/openai).', 'auth');
            }
        }
        if ($retry === null && isset($headers['retry-after']) && is_numeric($headers['retry-after'])) {
            $retry = (int) ceil((float) $headers['retry-after']);
        }
        if ($status === 429 || $statusName === 'RESOURCE_EXHAUSTED') {
            if ($daily) {
                return new AiException("Gemini's free daily limit for this model was reached. It resets daily; try again tomorrow or switch GEMINI_MODEL.", 'quota', $retry);
            }
            return new AiException('The AI provider is busy (rate limit). Waiting and retrying…', 'rate_limit', max(2, min(90, $retry ?? 30)));
        }
        if ($status === 401 || $status === 403 || in_array($statusName, ['UNAUTHENTICATED', 'PERMISSION_DENIED'], true)) {
            return new AiException('Gemini rejected the API key (' . ($statusName ?: $status) . '). Check GEMINI_API_KEY in .env.', 'auth');
        }
        if ($status === 404 || $statusName === 'NOT_FOUND') {
            return new AiException('The Gemini model in GEMINI_MODEL is not available to your key. Try another model name (see the models list in Google AI Studio).', 'config');
        }
        if ($status === 400) {
            return new AiException('Gemini rejected the request: ' . $msg, 'config');
        }
        if ($status >= 500) {
            return new AiException('Gemini had a temporary error.', 'server', 10);
        }
        return new AiException("The Gemini request failed (HTTP $status).", 'server');
    }

    private function snake(string $camel): string
    {
        return strtolower(preg_replace('/[A-Z]/', '_$0', $camel) ?? $camel);
    }
}
