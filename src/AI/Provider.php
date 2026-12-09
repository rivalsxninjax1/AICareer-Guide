<?php
declare(strict_types=1);

namespace App\AI;

interface Provider
{
    public function name(): string;

    public function model(): string;

    public function isConfigured(): bool;

    /**
     * @param string $system  system instructions
     * @param string $user    user content
     * @param array{max_tokens?:int, temperature?:float, json?:bool, purpose?:string, context?:array} $opts
     */
    public function complete(string $system, string $user, array $opts = []): AiResult;
}
