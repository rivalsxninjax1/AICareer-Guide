<?php
declare(strict_types=1);

namespace App\Services;

use App\AI\AiException;
use App\AI\AiManager;
use App\Core\DB;
use App\Core\Lock;
use App\Core\Logger;
use RuntimeException;
use Throwable;

/**
 * Builds a report as a small state machine so no single request is long, and provider
 * rate limits (e.g. Groq free tier ~8K tokens/min) are respected:
 *
 *   step 0  collect evidence (GitHub, CV, LinkedIn, portfolio pages) — no AI
 *   step 1  outline: verdict + gaps + roadmap skeleton           — 1 AI call
 *   step 2… one AI call per month with concrete tasks + resources
 *
 * The browser calls advance() repeatedly and shows progress. A cron job can also finish
 * reports in the background (bin/console cron).
 */
final class ReportBuilder
{
    /** Create a queued report from the user's current profile. Returns the report id. */
    /**
     * @param array $use which evidence to include: ['github' => bool, 'cv' => bool, 'linkedin' => bool, 'links' => bool]
     */
    public static function create(array $user, string $role, ?string $field, int $months, int $hoursPerWeek, array $use): int
    {
        $field = Careers::fieldOf($role, $field);
        $useLinks = !empty($use['links']);
        $inputs = [
            'target_role' => $role,
            'field' => $field,
            'months' => $months,
            'hours_per_week' => $hoursPerWeek,
            'experience_level' => $user['experience_level'],
            'github_username' => !empty($use['github']) ? $user['github_username'] : null,
            'profile_text' => !empty($use['cv']) ? mb_substr((string) $user['profile_text'], 0, 20000) : '',
            'linkedin_text' => !empty($use['linkedin']) ? mb_substr((string) ($user['linkedin_text'] ?? ''), 0, 20000) : '',
            'linkedin_url' => $useLinks ? ($user['linkedin_url'] ?? null) : null,
            'portfolio_url' => $useLinks ? ($user['portfolio_url'] ?? null) : null,
            'links' => $useLinks ? self::userLinks($user) : [],
        ];
        return DB::insert('reports', [
            'user_id' => $user['id'],
            'status' => 'queued',
            'progress_step' => 0,
            'progress_total' => 2 + $months,
            'status_message' => 'Reading your CV, profiles and portfolio…',
            'target_role' => $role,
            'career_field' => $field,
            'months' => $months,
            'hours_per_week' => $hoursPerWeek,
            'experience_level' => $user['experience_level'],
            'github_username' => $inputs['github_username'],
            'inputs_json' => json_encode($inputs, JSON_UNESCAPED_UNICODE),
            'created_at' => now_utc(),
        ]);
    }

    /**
     * Do the next step. Returns a status array for the UI:
     * ['status'=>…, 'step'=>n, 'total'=>n, 'message'=>…, 'wait'=>seconds|null]
     */
    public static function advance(int $reportId): array
    {
        $lock = "report:$reportId";
        if (!Lock::acquire($lock, 180)) {
            $r = DB::one('SELECT * FROM reports WHERE id = ?', [$reportId]);
            return self::state($r, 3);
        }
        try {
            $r = DB::one('SELECT * FROM reports WHERE id = ?', [$reportId]);
            if (!$r || in_array($r['status'], ['ready', 'failed'], true)) {
                return self::state($r);
            }
            if ($r['retry_after'] && strtotime($r['retry_after'] . ' UTC') > time()) {
                return self::state($r, strtotime($r['retry_after'] . ' UTC') - time());
            }
            $inputs = json_decode($r['inputs_json'], true);
            try {
                if ($r['status'] === 'queued' && (int) $r['progress_step'] === 0) {
                    self::collectEvidence($r, $inputs);
                } elseif ($r['status'] === 'queued') {
                    self::buildOutline($r, $inputs);
                } else {
                    self::buildNextMonth($r, $inputs);
                }
            } catch (AiException $e) {
                self::handleAiError($r, $e);
            } catch (RuntimeException $e) {
                // Friendly, expected problems (e.g. GitHub user not found)
                self::fail($r, $e->getMessage());
            }
            return self::state(DB::one('SELECT * FROM reports WHERE id = ?', [$reportId]));
        } catch (Throwable $e) {
            $id = Logger::exception($e);
            DB::update('reports', ['status' => 'failed', 'status_message' => "Unexpected error (id $id). Please try again."], 'id = ?', [$reportId]);
            return self::state(DB::one('SELECT * FROM reports WHERE id = ?', [$reportId]));
        } finally {
            Lock::release($lock);
        }
    }

    /** The user's saved extra links as [['platform' => …, 'url' => …], …]. */
    public static function userLinks(array $user): array
    {
        $links = json_decode((string) ($user['links_json'] ?? ''), true);
        return is_array($links) ? array_values(array_filter($links, static fn ($l) => is_array($l) && !empty($l['url']) && !empty($l['platform']))) : [];
    }

    private static function collectEvidence(array $r, array $inputs): void
    {
        $role = $inputs['target_role'];
        $field = $inputs['field'] ?? null;
        $github = null;
        if (!empty($inputs['github_username'])) {
            $github = (new GitHubAnalyzer())->analyze($inputs['github_username'], $role, $field);
        }
        $analyzer = new ProfileAnalyzer();
        $profile = $analyzer->analyze((string) ($inputs['profile_text'] ?? ''), $role, $field, 'cv');
        $linkedin = $analyzer->analyze((string) ($inputs['linkedin_text'] ?? ''), $role, $field, 'linkedin');
        $presence = (new PresenceAnalyzer())->analyze($inputs['portfolio_url'] ?? null, $inputs['links'] ?? [], $inputs['linkedin_url'] ?? null, $inputs['github_username'] ?? null, $role, $field);
        $inputs['github'] = $github;
        $inputs['profile'] = $profile;
        $inputs['linkedin'] = $linkedin;
        $inputs['presence'] = $presence;
        DB::update('reports', [
            'inputs_json' => json_encode($inputs, JSON_UNESCAPED_UNICODE),
            'github_score' => $github['score'] ?? null,
            'profile_score' => $profile['score'],
            'presence_score' => $presence['score'],
            'progress_step' => 1,
            'status_message' => 'Writing your verdict and roadmap outline…',
        ], 'id = ?', [$r['id']]);
    }

    private static function buildOutline(array $r, array $inputs): void
    {
        [$system, $user] = CareerAnalyzer::outlinePrompt($inputs);
        $res = AiManager::json(
            $system,
            $user,
            static fn (array $d) => CareerAnalyzer::validateOutline($d, $inputs),
            ['purpose' => 'outline', 'schema' => CareerAnalyzer::outlineSchema((int) $inputs['months']), 'max_tokens' => env_int('AI_MAX_TOKENS', 3500), 'context' => ['inputs' => $inputs, 'anchor' => CareerAnalyzer::anchorScore($inputs)]],
            (int) $r['user_id'],
            (int) $r['id']
        );
        $out = $res['data'];
        DB::update('reports', [
            'status' => 'building',
            'result_json' => json_encode($out, JSON_UNESCAPED_UNICODE),
            'readiness_score' => $out['verdict']['readiness_score'],
            'projected_score' => $out['verdict']['projected_score'],
            'level' => $out['verdict']['level'],
            'provider' => $res['provider'],
            'model' => $res['model'],
            'progress_step' => 2,
            'attempts' => 0,
            'status_message' => 'Planning month 1 of ' . count($out['roadmap']) . ' with free resources…',
        ], 'id = ?', [$r['id']]);
    }

    private static function buildNextMonth(array $r, array $inputs): void
    {
        $out = json_decode((string) $r['result_json'], true);
        $index = null;
        foreach ($out['roadmap'] as $i => $m) {
            if (empty($m['detailed'])) {
                $index = $i;
                break;
            }
        }
        if ($index === null) {
            self::finish($r);
            return;
        }
        $catalog = ResourceCatalog::forRole($inputs['target_role'], $inputs['experience_level'], 40, $inputs['field'] ?? null);
        // After a "too large" error, ask for fewer tasks per week.
        $tasksPerWeek = (int) $r['attempts'] > 0 ? 3 : 5;
        [$system, $user] = CareerAnalyzer::monthPrompt($inputs, $out, $index, $catalog, $tasksPerWeek);
        $res = AiManager::json(
            $system,
            $user,
            static fn (array $d) => ['weeks' => CareerAnalyzer::validateMonth($d, $catalog, (int) $inputs['hours_per_week'])],
            ['purpose' => 'month', 'schema' => CareerAnalyzer::monthSchema(array_keys($catalog), $tasksPerWeek), 'max_tokens' => env_int('AI_MAX_TOKENS', 3500), 'context' => ['inputs' => $inputs, 'outline' => $out, 'month' => $index, 'catalog' => $catalog]],
            (int) $r['user_id'],
            (int) $r['id']
        );
        foreach (self::dropDeadLinks($res['data']['weeks']) as $w => $tasks) {
            $out['roadmap'][$index]['weeks'][$w]['tasks'] = $tasks;
        }
        $out['roadmap'][$index]['detailed'] = true;
        $next = $index + 2;
        $total = count($out['roadmap']);
        DB::update('reports', [
            'result_json' => json_encode($out, JSON_UNESCAPED_UNICODE),
            'progress_step' => 2 + $index + 1,
            'attempts' => 0,
            'status_message' => $next <= $total ? "Planning month {$next} of {$total}…" : 'Finishing up…',
        ], 'id = ?', [$r['id']]);
        if ($index + 1 >= $total) {
            self::finish(DB::one('SELECT * FROM reports WHERE id = ?', [$r['id']]));
        }
    }

    /** Check every AI-suggested link (in parallel, cached) and remove the ones that do not open. */
    private static function dropDeadLinks(array $weeks): array
    {
        $urls = [];
        foreach ($weeks as $tasks) {
            foreach ($tasks as $t) {
                foreach ($t['links'] ?? [] as $l) {
                    $urls[] = $l['url'];
                }
            }
        }
        if ($urls === [] || !env_bool('LINK_CHECK', true)) {
            return $weeks;
        }
        $alive = WebLinks::check($urls);
        foreach ($weeks as &$tasks) {
            foreach ($tasks as &$t) {
                $t['links'] = array_values(array_filter($t['links'] ?? [], static fn ($l) => $alive[$l['url']] ?? false));
            }
            unset($t);
        }
        unset($tasks);
        return $weeks;
    }

    private static function finish(array $r): void
    {
        DB::update('reports', [
            'status' => 'ready',
            'progress_step' => $r['progress_total'],
            'status_message' => 'Your report is ready.',
            'completed_at' => now_utc(),
            'retry_after' => null,
        ], 'id = ?', [$r['id']]);
    }

    private static function handleAiError(array $r, AiException $e): void
    {
        $attempts = (int) $r['attempts'] + 1;
        if ($e->kind === 'rate_limit' && $attempts <= 12) {
            DB::update('reports', [
                'attempts' => $attempts,
                'retry_after' => gmdate('Y-m-d H:i:s', time() + (int) $e->retryAfter),
                'status_message' => "The AI provider's free tier is busy. Continuing in {$e->retryAfter}s…",
            ], 'id = ?', [$r['id']]);
            return;
        }
        if (in_array($e->kind, ['too_large', 'bad_output', 'server', 'network'], true) && $attempts <= 3) {
            DB::update('reports', [
                'attempts' => $attempts,
                'retry_after' => gmdate('Y-m-d H:i:s', time() + 5 * $attempts),
                'status_message' => 'The AI answer needed a retry. Trying again…',
            ], 'id = ?', [$r['id']]);
            return;
        }
        self::fail($r, $e->getMessage());
    }

    private static function fail(array $r, string $message): void
    {
        DB::update('reports', ['status' => 'failed', 'status_message' => mb_substr($message, 0, 255), 'retry_after' => null], 'id = ?', [$r['id']]);
    }

    private static function state(?array $r, ?int $wait = null): array
    {
        if (!$r) {
            return ['status' => 'missing', 'step' => 0, 'total' => 1, 'message' => 'Report not found.', 'wait' => null];
        }
        return [
            'status' => $r['status'],
            'step' => (int) $r['progress_step'],
            'total' => (int) $r['progress_total'],
            'message' => (string) $r['status_message'],
            'wait' => $wait !== null ? max(1, $wait) : self::secondsUntil($r['retry_after']),
        ];
    }

    private static function secondsUntil(?string $when): ?int
    {
        if (!$when) {
            return null;
        }
        $s = strtotime($when . ' UTC') - time();
        return $s > 0 ? $s : null;
    }

    /** Background completion for reports whose browser tab was closed (called by cron). */
    public static function advanceStale(int $max = 5): int
    {
        $rows = DB::all(
            "SELECT id FROM reports WHERE status IN ('queued','building') AND (retry_after IS NULL OR retry_after <= ?) AND created_at > ? ORDER BY id LIMIT $max",
            [now_utc(), gmdate('Y-m-d H:i:s', time() - 86400)]
        );
        foreach ($rows as $row) {
            self::advance((int) $row['id']);
        }
        DB::run("UPDATE reports SET status = 'failed', status_message = 'This analysis took too long and was stopped. Please start a new one.' WHERE status IN ('queued','building') AND created_at <= ?", [gmdate('Y-m-d H:i:s', time() - 86400)]);
        return count($rows);
    }
}
