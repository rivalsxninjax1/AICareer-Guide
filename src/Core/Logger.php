<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

/** File logger (one file per day). Never logs secrets: callers must not pass keys/passwords. */
final class Logger
{
    public static function log(string $level, string $message, array $context = []): void
    {
        $line = sprintf(
            "[%s] %s: %s%s\n",
            gmdate('Y-m-d H:i:s'),
            strtoupper($level),
            str_replace(["\r", "\n"], ' ', $message),
            $context ? ' ' . json_encode(self::scrub($context), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR) : ''
        );
        @file_put_contents(STORAGE_PATH . '/logs/app-' . gmdate('Y-m-d') . '.log', $line, FILE_APPEND | LOCK_EX);
    }

    public static function info(string $m, array $c = []): void { self::log('info', $m, $c); }
    public static function warning(string $m, array $c = []): void { self::log('warning', $m, $c); }
    public static function error(string $m, array $c = []): void { self::log('error', $m, $c); }

    /** Logs an exception and returns a short id the user can quote to support. */
    public static function exception(Throwable $e): string
    {
        $id = bin2hex(random_bytes(4));
        self::error("[$id] " . get_class($e) . ': ' . $e->getMessage(), [
            'file' => $e->getFile() . ':' . $e->getLine(),
            'trace' => array_slice(explode("\n", $e->getTraceAsString()), 0, 12),
        ]);
        return $id;
    }

    private static function scrub(array $context): array
    {
        foreach ($context as $k => $v) {
            if (is_string($k) && preg_match('/pass|secret|token|key|authorization/i', $k)) {
                $context[$k] = '[redacted]';
            } elseif (is_array($v)) {
                $context[$k] = self::scrub($v);
            }
        }
        return $context;
    }
}
