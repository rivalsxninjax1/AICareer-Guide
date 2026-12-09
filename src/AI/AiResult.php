<?php
declare(strict_types=1);

namespace App\AI;

final class AiResult
{
    public function __construct(
        public readonly string $text,
        public readonly int $promptTokens = 0,
        public readonly int $completionTokens = 0,
        public readonly bool $truncated = false,
    ) {
    }
}
