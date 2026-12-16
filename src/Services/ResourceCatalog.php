<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\Http;

/** The curated list of free resources the AI is allowed to recommend. */
final class ResourceCatalog
{
    private static ?array $bySlug = null;

    /** Upsert database/resources.php into the resources table. Returns [added, updated, deactivated]. */
    public static function sync(): array
    {
        $items = require BASE_PATH . '/database/resources.php';
        $added = $updated = 0;
        foreach ($items as $slug => [$title, $url, $provider, $kind, $level, $tags]) {
            $exists = DB::value('SELECT id FROM resources WHERE slug = ?', [$slug]);
            $row = ['title' => $title, 'url' => $url, 'provider' => $provider, 'kind' => $kind, 'level' => $level, 'tags' => $tags, 'is_active' => 1];
            if ($exists) {
                DB::update('resources', $row, 'id = ?', [$exists]);
                $updated++;
            } else {
                DB::insert('resources', ['slug' => $slug] + $row);
                $added++;
            }
        }
        $slugs = array_keys($items);
        $placeholders = implode(',', array_fill(0, count($slugs), '?'));
        $deactivated = DB::run("UPDATE resources SET is_active = 0 WHERE slug NOT IN ($placeholders)", $slugs)->rowCount();
        self::$bySlug = null;
        return [$added, $updated, $deactivated];
    }

    public static function all(): array
    {
        if (self::$bySlug === null) {
            self::$bySlug = [];
            foreach (DB::all('SELECT * FROM resources WHERE is_active = 1 ORDER BY id') as $r) {
                self::$bySlug[$r['slug']] = $r;
            }
        }
        return self::$bySlug;
    }

    public static function find(string $slug): ?array
    {
        return self::all()[$slug] ?? null;
    }

    /** Resources relevant to a role, ranked by how many of the role's tags they match. */
    public static function forRole(string $role, string $experience = 'beginner', int $limit = 45, ?string $field = null): array
    {
        $roleTags = Careers::get($role, $field)['tags'];
        $scored = [];
        foreach (self::all() as $slug => $r) {
            $tags = array_map('trim', explode(',', $r['tags']));
            $match = count(array_intersect($tags, $roleTags));
            if ($match === 0) {
                continue;
            }
            $levelBoost = match (true) {
                $r['level'] === 'all' => 0.5,
                in_array($experience, ['student', 'beginner'], true) && $r['level'] === 'beginner' => 1,
                in_array($experience, ['mid', 'senior'], true) && $r['level'] === 'advanced' => 1,
                $experience === 'junior' && $r['level'] === 'intermediate' => 1,
                default => 0,
            };
            $scored[$slug] = $match + $levelBoost;
        }
        arsort($scored);
        $out = [];
        foreach (array_slice(array_keys($scored), 0, $limit) as $slug) {
            $out[$slug] = self::all()[$slug];
        }
        return $out;
    }

    /** Compact text the AI sees: one resource per line. */
    public static function promptList(array $resources): string
    {
        $lines = [];
        foreach ($resources as $slug => $r) {
            $lines[] = sprintf('%s | %s | %s | %s | %s', $slug, $r['title'], $r['kind'], $r['level'], $r['tags']);
        }
        return implode("\n", $lines);
    }

    /** Always-valid fallback links for a topic: free searches on trusted sites. */
    public static function searchLinks(string $query): array
    {
        $q = trim(preg_replace('/\s+/', ' ', mb_substr($query, 0, 80)) ?? '');
        if ($q === '') {
            return [];
        }
        return [
            ['title' => "Free videos: $q", 'url' => 'https://www.youtube.com/results?search_query=' . rawurlencode($q . ' tutorial'), 'provider' => 'YouTube search', 'kind' => 'video'],
            ['title' => "Free guides: $q", 'url' => 'https://duckduckgo.com/?q=' . rawurlencode($q . ' free tutorial'), 'provider' => 'Web search', 'kind' => 'article'],
        ];
    }

    /** HEAD/GET every catalog URL and record the HTTP status. Run from the CLI on the server. */
    public static function checkLinks(callable $progress): array
    {
        $bad = [];
        foreach (self::all() as $slug => $r) {
            $res = Http::request('HEAD', $r['url'], [], null, 15);
            if ($res['status'] === 405 || $res['status'] === 403 || $res['status'] === 0) {
                $res = Http::request('GET', $r['url'], ['Range: bytes=0-1024'], null, 20);
            }
            DB::update('resources', ['last_checked_at' => now_utc(), 'last_status' => $res['status']], 'id = ?', [$r['id']]);
            $progress($slug, $res['status']);
            if ($res['status'] === 0 || $res['status'] >= 400) {
                $bad[$slug] = $res['status'];
            }
        }
        return $bad;
    }
}
