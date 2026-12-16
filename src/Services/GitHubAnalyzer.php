<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\Http;
use RuntimeException;

/**
 * Reads a user's PUBLIC GitHub data through the official REST API and turns it into
 * deterministic metrics + a 0–100 portfolio score. Same input → same score, every time.
 */
final class GitHubAnalyzer
{
    private ?string $field = null;

    private const API = 'https://api.github.com';

    public static function validUsername(string $u): bool
    {
        return (bool) preg_match('/^[A-Za-z0-9](?:[A-Za-z0-9]|-(?=[A-Za-z0-9])){0,38}$/', $u);
    }

    /** Accepts "octocat", "@octocat" or "https://github.com/octocat". */
    public static function normalizeUsername(string $input): string
    {
        $input = trim($input);
        if (preg_match('#github\.com/([A-Za-z0-9-]{1,39})#i', $input, $m)) {
            return $m[1];
        }
        return ltrim($input, '@');
    }

    public function analyze(string $username, string $role, ?string $field = null): array
    {
        $this->field = $field;
        if (!self::validUsername($username)) {
            throw new RuntimeException('That GitHub username is not valid.');
        }
        $user = $this->get("/users/$username");
        if ($user === null) {
            throw new RuntimeException("GitHub user \"$username\" was not found.");
        }
        $repos = $this->get("/users/$username/repos?per_page=100&sort=pushed&type=owner") ?? [];
        $events = $this->get("/users/$username/events/public?per_page=100") ?? [];

        $now = time();
        $originals = array_values(array_filter($repos, static fn ($r) => empty($r['fork']) && empty($r['archived'])));
        $forks = count($repos) - count($originals);

        // Profile README lives in a repo named exactly like the user.
        $hasProfileReadme = false;
        foreach ($repos as $r) {
            if (strcasecmp($r['name'], $username) === 0) {
                $hasProfileReadme = $this->exists("/repos/$username/" . rawurlencode($r['name']) . "/readme");
            }
        }

        // README check on the most relevant original repos (by stars, then recency).
        $top = $originals;
        usort($top, static fn ($a, $b) => [$b['stargazers_count'], strtotime($b['pushed_at'] ?? '')] <=> [$a['stargazers_count'], strtotime($a['pushed_at'] ?? '')]);
        $top = array_slice(array_values(array_filter($top, static fn ($r) => strcasecmp($r['name'], $username) !== 0)), 0, 6);
        $readmeChecked = 0;
        $readmeFound = 0;
        $readmeShort = 0;
        $topSummary = [];
        foreach ($top as $r) {
            $bytes = $this->readmeSize("/repos/$username/" . rawurlencode($r['name']) . "/readme");
            $has = $bytes !== null;
            $readmeChecked++;
            $readmeFound += $has ? 1 : 0;
            $readmeShort += ($has && $bytes < 400) ? 1 : 0;
            $topSummary[] = [
                'name' => mb_substr($r['name'], 0, 60),
                'description' => mb_substr((string) ($r['description'] ?? ''), 0, 160),
                'language' => $r['language'],
                'stars' => (int) $r['stargazers_count'],
                'topics' => array_slice($r['topics'] ?? [], 0, 6),
                'has_readme' => $has,
                'readme_bytes' => $bytes,
                'has_homepage' => !empty($r['homepage']),
                'last_push' => substr((string) ($r['pushed_at'] ?? ''), 0, 10),
                'url' => $r['html_url'],
            ];
        }

        $languages = [];
        $withDesc = $withTopics = $withHomepage = $withLicense = $recent90 = $substantial = 0;
        $stars = 0;
        $lastPush = 0;
        foreach ($originals as $r) {
            if (!empty($r['language'])) {
                $languages[$r['language']] = ($languages[$r['language']] ?? 0) + 1;
            }
            $withDesc += !empty($r['description']) ? 1 : 0;
            $withTopics += !empty($r['topics']) ? 1 : 0;
            $withHomepage += !empty($r['homepage']) ? 1 : 0;
            $withLicense += !empty($r['license']) ? 1 : 0;
            $stars += (int) $r['stargazers_count'];
            $pushed = strtotime($r['pushed_at'] ?? '') ?: 0;
            $lastPush = max($lastPush, $pushed);
            $recent90 += ($now - $pushed) < 90 * 86400 ? 1 : 0;
            $substantial += ((int) $r['size'] >= 200 || !empty($r['homepage'])) ? 1 : 0;
        }
        arsort($languages);

        $activeDays = [];
        $pushEvents = 0;
        foreach ($events as $ev) {
            $t = strtotime($ev['created_at'] ?? '') ?: 0;
            if ($now - $t > 90 * 86400) {
                continue;
            }
            $activeDays[gmdate('Y-m-d', $t)] = true;
            $pushEvents += ($ev['type'] ?? '') === 'PushEvent' ? 1 : 0;
        }

        $n = max(1, count($originals));
        $metrics = [
            'username' => $user['login'],
            'name' => $user['name'] ?? null,
            'bio' => mb_substr((string) ($user['bio'] ?? ''), 0, 200),
            'avatar_url' => $user['avatar_url'] ?? null,
            'profile_url' => $user['html_url'] ?? "https://github.com/$username",
            'has_website' => !empty($user['blog']),
            'has_location' => !empty($user['location']),
            'followers' => (int) ($user['followers'] ?? 0),
            'account_age_years' => round(($now - (strtotime($user['created_at'] ?? 'now') ?: $now)) / 31557600, 1),
            'public_repos' => (int) ($user['public_repos'] ?? count($repos)),
            'original_repos' => count($originals),
            'forked_repos' => $forks,
            'substantial_repos' => $substantial,
            'total_stars' => $stars,
            'languages' => array_slice($languages, 0, 8, true),
            'description_ratio' => round($withDesc / $n, 2),
            'topics_ratio' => round($withTopics / $n, 2),
            'homepage_ratio' => round($withHomepage / $n, 2),
            'license_ratio' => round($withLicense / $n, 2),
            'readme_ratio' => $readmeChecked ? round($readmeFound / $readmeChecked, 2) : 0.0,
            // a README under ~400 bytes is usually just a title: counts half
            'readme_quality' => $readmeChecked ? round(($readmeFound - $readmeShort * 0.5) / $readmeChecked, 2) : 0.0,
            'readme_short' => $readmeShort,
            'has_profile_readme' => $hasProfileReadme,
            'active_days_90' => count($activeDays),
            'push_events_90' => $pushEvents,
            'repos_pushed_90' => $recent90,
            'days_since_last_push' => $lastPush ? (int) floor(($now - $lastPush) / 86400) : null,
            'top_repos' => $topSummary,
        ];
        [$score, $breakdown, $findings] = $this->score($metrics, $role, count($originals) > 0);
        $metrics['score'] = $score;
        $metrics['breakdown'] = $breakdown;
        $metrics['findings'] = $findings;
        return $metrics;
    }

    /** Deterministic scoring. Max: activity 25, original work 20, docs 20, presentation 15, relevance 20. */
    private function score(array $m, string $role, bool $hasRepos): array
    {
        $roleLangs = Careers::get($role, $this->field)['languages'];
        $daysSince = $m['days_since_last_push'];

        $activity = min(20, $m['active_days_90']) + ($daysSince !== null && $daysSince <= 30 ? 5 : ($daysSince !== null && $daysSince <= 90 ? 2 : 0));
        $original = min(12, (int) round($m['original_repos'] * 1.5)) + min(8, $m['substantial_repos'] * 2);
        $docs = $hasRepos ? (int) round($m['readme_quality'] * 12 + $m['description_ratio'] * 8) : 0;
        $presentation = ($m['bio'] !== '' ? 3 : 0) + ($m['has_profile_readme'] ? 5 : 0) + ($m['name'] ? 1 : 0)
            + ($m['has_website'] ? 2 : 0) + ($m['has_location'] ? 1 : 0) + (int) round($m['topics_ratio'] * 3);

        if ($roleLangs === []) {
            $relevance = min(20, $m['original_repos'] * 4);
            $matching = 0;
        } else {
            $matching = 0;
            foreach ($m['languages'] as $lang => $count) {
                if (in_array($lang, $roleLangs, true)) {
                    $matching += $count;
                }
            }
            $share = $m['original_repos'] ? $matching / $m['original_repos'] : 0;
            $relevance = (int) round(min(1, $share) * 14) + min(6, $matching * 2);
        }

        $breakdown = [
            'activity' => [min(25, $activity), 25],
            'original_work' => [min(20, $original), 20],
            'documentation' => [min(20, $docs), 20],
            'presentation' => [min(15, $presentation), 15],
            'relevance' => [min(20, $relevance), 20],
        ];
        $score = array_sum(array_column($breakdown, 0));

        $f = [];
        if (!$hasRepos) {
            $f[] = ['high', 'No original public repositories yet. Recruiters can\'t see any of your work.'];
        }
        if ($m['active_days_90'] < 10) {
            $f[] = ['high', "Only {$m['active_days_90']} active days on GitHub in the last 90 days. Aim for steady weekly commits."];
        } elseif ($m['active_days_90'] >= 30) {
            $f[] = ['good', "Consistent activity: {$m['active_days_90']} active days in the last 90 days."];
        }
        if (!$m['has_profile_readme']) {
            $f[] = ['medium', 'No profile README. Add one (a repo named after your username) with a short intro, skills and pinned projects.'];
        } else {
            $f[] = ['good', 'You have a profile README.'];
        }
        if ($hasRepos && $m['readme_ratio'] < 0.7) {
            $f[] = ['high', sprintf('%d%% of your top repositories have no README. Each project needs a README with what it does, screenshots and how to run it.', (int) round((1 - $m['readme_ratio']) * 100))];
        }
        if ($m['readme_short'] > 0) {
            $f[] = ['medium', $m['readme_short'] . ' of your top repositories have a very short README (just a title or a line). Add what it does, a screenshot, how to run it, and what you learned.'];
        }
        if ($hasRepos && $m['description_ratio'] < 0.6) {
            $f[] = ['medium', 'Many repositories have no description. Add a one-line description and topics to each.'];
        }
        if ($m['bio'] === '') {
            $f[] = ['low', 'Your GitHub bio is empty. Say who you are and what you are aiming for.'];
        }
        if ($roleLangs !== [] && $hasRepos && $matching === 0) {
            $f[] = ['high', "None of your original repositories use the languages typical for a $role (" . implode(', ', array_slice($roleLangs, 0, 4)) . ').'];
        }
        if ($m['forked_repos'] > $m['original_repos'] && $m['forked_repos'] > 3) {
            $f[] = ['low', 'You have more forks than original projects. Forks without your own changes add little to a portfolio.'];
        }
        if ($m['homepage_ratio'] === 0.0 && $hasRepos) {
            $f[] = ['low', 'None of your projects link a live demo. Deploy at least one (GitHub Pages, Netlify, etc.).'];
        }
        return [$score, $breakdown, array_map(static fn ($x) => ['severity' => $x[0], 'text' => $x[1]], $f)];
    }

    private function headers(): array
    {
        $h = ['Accept: application/vnd.github+json', 'X-GitHub-Api-Version: 2022-11-28'];
        $token = env('GITHUB_TOKEN');
        if ($token) {
            $h[] = 'Authorization: Bearer ' . $token;
        }
        return $h;
    }

    /** GET with DB cache. Returns decoded JSON, or null on 404. Throws on rate limit / errors. */
    private function get(string $path): ?array
    {
        $res = $this->cached($path);
        if ($res['status'] === 404) {
            return null;
        }
        if ($res['status'] !== 200) {
            throw new RuntimeException($this->errorMessage($res));
        }
        $data = json_decode($res['body'], true);
        return is_array($data) ? $data : [];
    }

    /** README size in bytes, or null if the repository has no README. */
    private function readmeSize(string $path): ?int
    {
        $res = $this->cached($path);
        if ($res['status'] === 404) {
            return null;
        }
        if ($res['status'] !== 200) {
            throw new RuntimeException($this->errorMessage($res));
        }
        $d = json_decode($res['body'], true);
        return isset($d['size']) ? (int) $d['size'] : 1000; // unknown size: assume a real README
    }

    private function exists(string $path): bool
    {
        $res = $this->cached($path);
        if ($res['status'] === 200) {
            return true;
        }
        if ($res['status'] === 404) {
            return false;
        }
        throw new RuntimeException($this->errorMessage($res));
    }

    private function cached(string $path): array
    {
        $key = hash('sha256', 'gh:' . strtolower($path));
        $row = DB::one('SELECT status, body FROM http_cache WHERE ckey = ? AND expires_at > ?', [$key, now_utc()]);
        if ($row) {
            return ['status' => (int) $row['status'], 'body' => $row['body'], 'headers' => []];
        }
        $res = Http::request('GET', self::API . $path, $this->headers(), null, 20);
        if (in_array($res['status'], [200, 404], true)) {
            // README bodies are large and we only need existence: store a stub.
            $body = str_ends_with($path, '/readme')
                ? (string) json_encode(['size' => (int) ((json_decode($res['body'], true)['size'] ?? 0))])
                : $res['body'];
            $ttl = env_int('GITHUB_CACHE_TTL', 21600);
            DB::run(
                'INSERT INTO http_cache (ckey, status, body, expires_at) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE status = ?, body = ?, expires_at = ?',
                [$key, $res['status'], $body, gmdate('Y-m-d H:i:s', time() + $ttl), $res['status'], $body, gmdate('Y-m-d H:i:s', time() + $ttl)]
            );
        }
        return $res;
    }

    private function errorMessage(array $res): string
    {
        if (in_array($res['status'], [403, 429], true) && ($res['headers']['x-ratelimit-remaining'] ?? '') === '0') {
            $reset = (int) ($res['headers']['x-ratelimit-reset'] ?? 0);
            $mins = $reset ? max(1, (int) ceil(($reset - time()) / 60)) : 60;
            return "GitHub's rate limit was reached. Try again in about $mins minutes" . (env('GITHUB_TOKEN') ? '.' : ' (the site owner can add a GITHUB_TOKEN to raise the limit).');
        }
        if ($res['status'] === 0) {
            return 'Could not reach GitHub. Please try again shortly.';
        }
        return 'GitHub returned an error (HTTP ' . $res['status'] . '). Please try again shortly.';
    }

    public static function pruneCache(): void
    {
        DB::run('DELETE FROM http_cache WHERE expires_at < ?', [now_utc()]);
    }
}
