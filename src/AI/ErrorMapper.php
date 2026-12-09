<?php
declare(strict_types=1);

namespace App\AI;

/** Turns provider HTTP errors into typed AiExceptions with friendly messages. */
final class ErrorMapper
{
    public static function fromResponse(int $status, array $data, array $headers, string $provider): AiException
    {
        $raw = $data['error']['message'] ?? $data['message'] ?? $data['error'] ?? '';
        $raw = is_string($raw) ? mb_substr($raw, 0, 300) : '';

        if ($status === 429) {
            $retry = null;
            if (isset($headers['retry-after']) && is_numeric($headers['retry-after'])) {
                $retry = (int) ceil((float) $headers['retry-after']);
            } elseif (preg_match('/try again in\s+(?:(\d+)m)?\s*([\d.]+)\s*s/i', $raw, $m)) {
                $retry = (int) ceil(((int) ($m[1] ?? 0)) * 60 + (float) $m[2]);
            } elseif (preg_match('/try again in\s+([\d.]+)\s*ms/i', $raw, $m)) {
                $retry = 1;
            }
            $daily = (bool) preg_match('/per day|tokens per day|TPD|RPD|quota/i', $raw);
            if ($daily && ($retry === null || $retry > 300)) {
                return new AiException("The AI provider's daily limit was reached. Please try again tomorrow.", 'quota', $retry);
            }
            return new AiException('The AI provider is busy (rate limit). Waiting and retrying…', 'rate_limit', max(2, min(90, $retry ?? 20)));
        }
        if ($status === 413 || preg_match('/request too large|context length|maximum context|too many tokens/i', $raw)) {
            return new AiException('The request was too large for this AI model.', 'too_large');
        }
        if ($status === 401 || $status === 403) {
            return new AiException("The $provider API key was rejected. Check it in .env.", 'auth');
        }
        if ($status === 404 || preg_match('/model.*(not found|decommissioned|does not exist)/i', $raw)) {
            return new AiException("The configured $provider model is not available (it may have been retired). Update the *_MODEL value in .env.", 'config');
        }
        if ($status >= 500) {
            return new AiException("The $provider service had a temporary error.", 'server', 10);
        }
        return new AiException("The AI request failed (HTTP $status).", 'server');
    }
}
