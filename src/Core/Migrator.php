<?php
declare(strict_types=1);

namespace App\Core;

use App\Services\ResourceCatalog;

final class Migrator
{
    /** Apply pending SQL migrations and sync the resource catalog. Returns log lines. */
    public static function run(): array
    {
        $log = [];
        DB::run('CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(100) PRIMARY KEY, applied_at DATETIME NOT NULL) ENGINE=InnoDB');
        $done = array_column(DB::all('SELECT version FROM schema_migrations'), 'version');
        $files = glob(BASE_PATH . '/database/migrations/*.sql') ?: [];
        sort($files);
        foreach ($files as $file) {
            $version = basename($file, '.sql');
            if (in_array($version, $done, true)) {
                continue;
            }
            $sql = preg_replace('/^\s*--.*$/m', '', (string) file_get_contents($file)) ?? '';
            foreach (preg_split('/;\s*(\r?\n|$)/', $sql) ?: [] as $statement) {
                if (trim($statement) !== '') {
                    DB::pdo()->exec($statement);
                }
            }
            DB::insert('schema_migrations', ['version' => $version, 'applied_at' => now_utc()]);
            $log[] = "Applied $version";
        }
        $log[] = $log ? 'Migrations complete.' : 'Database already up to date.';
        [$a, $u, $d] = ResourceCatalog::sync();
        $log[] = "Resource catalog: $a added, $u updated, $d deactivated.";
        @file_put_contents(self::marker(), gmdate('c'));
        return $log;
    }

    /** AUTO_MIGRATE=true (hosts without SSH): migrate once per code version on a web request. */
    public static function autoRun(): void
    {
        if (!env_bool('AUTO_MIGRATE') || is_file(self::marker())) {
            return;
        }
        try {
            DB::run('CREATE TABLE IF NOT EXISTS app_locks (name VARCHAR(64) PRIMARY KEY, locked_until DATETIME NOT NULL) ENGINE=InnoDB');
            if (Lock::acquire('migrate', 120)) {
                self::run();
                Lock::release('migrate');
            }
        } catch (\Throwable $e) {
            Logger::exception($e);
        }
    }

    private static function marker(): string
    {
        $files = glob(BASE_PATH . '/database/migrations/*.sql') ?: [];
        $sig = md5(implode('|', array_map('basename', $files)) . '|' . (string) @filemtime(BASE_PATH . '/database/resources.php'));
        return STORAGE_PATH . '/cache/migrated-' . $sig;
    }
}
