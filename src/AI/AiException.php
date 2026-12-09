<?php
declare(strict_types=1);

namespace App\AI;

use RuntimeException;

final class AiException extends RuntimeException
{
    /**
     * @param string   $kind        rate_limit | too_large | auth | config | server | network | bad_output | quota
     * @param int|null $retryAfter  seconds to wait before retrying (rate limits)
     */
    public function __construct(
        string $message,
        public readonly string $kind = 'server',
        public readonly ?int $retryAfter = null,
    ) {
        parent::__construct($message);
    }

    public function retryable(): bool
    {
        return in_array($this->kind, ['rate_limit', 'server', 'network', 'bad_output'], true);
    }
}
