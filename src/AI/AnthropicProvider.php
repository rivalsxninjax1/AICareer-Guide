<?php
declare(strict_types=1);

namespace App\AI;

use App\Core\Http;

/** Anthropic Claude via the Messages API. */
final class AnthropicProvider implements Provider
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly ?string $apiKey,
        private readonly string $model,
    ) {
    }

    public function name(): string { return 'anthropic'; }
    public function model(): string { return $this->model; }

    public function isConfigured(): bool
    {
        return (string) $this->apiKey !== '' && $this->model !== '';
    }

    public function complete(string $system, string $user, array $opts = []): AiResult
    {
        if (!$this->isConfigured()) {
            throw new AiException('Anthropic is not configured (set ANTHROPIC_API_KEY and ANTHROPIC_MODEL).', 'config');
        }
        $payload = [
            'model' => $this->model,
            'max_tokens' => (int) ($opts['max_tokens'] ?? 3000),
            'temperature' => (float) ($opts['temperature'] ?? 0.2),
            'system' => $system . "\n\nRespond with a single JSON object only. No prose, no markdown fences.",
            'messages' => [['role' => 'user', 'content' => $user]],
        ];
        $res = Http::postJson(rtrim($this->baseUrl, '/') . '/messages', $payload, [
            'x-api-key: ' . $this->apiKey,
            'anthropic-version: 2023-06-01',
        ], env_int('AI_TIMEOUT_SECONDS', 90));
        if ($res['error'] !== null) {
            throw new AiException('Could not reach Anthropic: ' . $res['error'], 'network');
        }
        $data = json_decode($res['body'], true);
        if ($res['status'] !== 200) {
            throw ErrorMapper::fromResponse($res['status'], is_array($data) ? $data : [], $res['headers'], 'anthropic');
        }
        $text = '';
        foreach ($data['content'] ?? [] as $block) {
            if (($block['type'] ?? '') === 'text') {
                $text .= $block['text'];
            }
        }
        if (trim($text) === '') {
            throw new AiException('Claude returned an empty answer.', 'bad_output');
        }
        return new AiResult(
            $text,
            (int) ($data['usage']['input_tokens'] ?? 0),
            (int) ($data['usage']['output_tokens'] ?? 0),
            ($data['stop_reason'] ?? '') === 'max_tokens',
        );
    }
}
