<?php
declare(strict_types=1);

namespace App\AI;

use App\Core\Http;

/**
 * Any API that speaks the OpenAI Chat Completions format:
 * Groq, xAI Grok, OpenAI, Gemini (compat endpoint), OpenRouter, Ollama, Together, DeepSeek, LM Studio…
 */
final class OpenAICompatibleProvider implements Provider
{
    public function __construct(
        private readonly string $name,
        private readonly string $baseUrl,
        private readonly ?string $apiKey,
        private readonly string $model,
        private readonly bool $jsonMode,
        private readonly bool $requiresKey = true,
        private readonly array $extra = [],
    ) {
    }

    public function name(): string { return $this->name; }
    public function model(): string { return $this->model; }

    public function isConfigured(): bool
    {
        return $this->baseUrl !== '' && $this->model !== '' && (!$this->requiresKey || ($this->apiKey !== null && $this->apiKey !== ''));
    }

    public function complete(string $system, string $user, array $opts = []): AiResult
    {
        if (!$this->isConfigured()) {
            throw new AiException("AI provider '{$this->name}' is not configured (check its API key and model in .env).", 'config');
        }
        $maxTokens = (int) ($opts['max_tokens'] ?? 3000);
        $payload = [
            'model' => $this->model,
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ],
        ];
        // OpenAI reasoning models (o-series, gpt-5*) reject custom temperature and max_tokens.
        $isOpenAiReasoning = $this->name === 'openai' && preg_match('/^(o\d|gpt-5)/', $this->model);
        if (!$isOpenAiReasoning) {
            $payload['temperature'] = (float) ($opts['temperature'] ?? 0.2);
        }
        if (in_array($this->name, ['openai', 'groq'], true)) {
            $payload['max_completion_tokens'] = $maxTokens;
        } else {
            $payload['max_tokens'] = $maxTokens;
        }
        if ($this->jsonMode && ($opts['json'] ?? true)) {
            $payload['response_format'] = ['type' => 'json_object'];
        }
        if (!empty($this->extra['reasoning_effort']) && preg_match('/gpt-oss|^o\d|gpt-5|qwen3/i', $this->model)) {
            $payload['reasoning_effort'] = $this->extra['reasoning_effort'];
        }
        if ($this->name === 'openai') {
            $payload['seed'] = 7; // best-effort determinism where supported
        }

        $headers = [];
        if ($this->apiKey) {
            $headers[] = 'Authorization: Bearer ' . $this->apiKey;
        }
        if ($this->name === 'openrouter') {
            $headers[] = 'HTTP-Referer: ' . app_url();
            $headers[] = 'X-Title: ' . app_name();
        }

        $res = Http::postJson(rtrim($this->baseUrl, '/') . '/chat/completions', $payload, $headers, env_int('AI_TIMEOUT_SECONDS', 90));
        if ($res['error'] !== null) {
            throw new AiException('Could not reach the AI provider: ' . $res['error'], 'network');
        }
        $data = json_decode($res['body'], true);
        if ($res['status'] !== 200) {
            throw ErrorMapper::fromResponse($res['status'], is_array($data) ? $data : [], $res['headers'], $this->name);
        }
        $choice = $data['choices'][0] ?? null;
        $text = $choice['message']['content'] ?? null;
        if (!is_string($text) || trim($text) === '') {
            throw new AiException('The AI returned an empty answer.', 'bad_output');
        }
        return new AiResult(
            $text,
            (int) ($data['usage']['prompt_tokens'] ?? 0),
            (int) ($data['usage']['completion_tokens'] ?? 0),
            ($choice['finish_reason'] ?? '') === 'length',
        );
    }
}
