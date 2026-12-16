<?php
declare(strict_types=1);

namespace App\Services;

/**
 * "Can employers find and judge your work online?" — rule-based, so the same links always
 * get the same score. Reads the public portfolio page and up to 4 other public profile pages.
 * LinkedIn and GitHub are not fetched here (LinkedIn blocks it; GitHub has its own analyser),
 * but having them counts as presence on those platforms.
 */
final class PresenceAnalyzer
{
    private const FETCH_LIMIT = 5;

    /**
     * @param array $links  list of ['platform' => string, 'url' => string]
     */
    public function analyze(?string $portfolioUrl, array $links, ?string $linkedinUrl, ?string $github, string $role, ?string $field = null): array
    {
        $cfg = Careers::get($role, $field);
        $present = [];
        if ($linkedinUrl) {
            $present['linkedin'] = true;
        }
        if ($github) {
            $present['github'] = true;
        }
        $targets = [];
        if ($portfolioUrl) {
            $present['portfolio'] = true;
            $targets[] = ['platform' => 'portfolio', 'url' => $portfolioUrl];
        }
        foreach ($links as $l) {
            $p = $l['platform'];
            $present[$p] = true;
            if (!in_array($p, ['linkedin', 'github', 'social'], true)) {
                $targets[] = $l;
            }
        }
        $provided = $present !== [];

        $pages = [];
        foreach (array_slice($targets, 0, self::FETCH_LIMIT) as $t) {
            $page = WebLinks::fetchPage($t['url']);
            $readable = $page !== null && $page['status'] >= 200 && $page['status'] < 300;
            $pages[] = [
                'platform' => $t['platform'],
                'url' => $t['url'],
                'ok' => $readable,
                'status' => $page['status'] ?? 0,
                'title' => $page['title'] ?? '',
                'description' => $page['description'] ?? '',
                'text' => mb_substr($page['text'] ?? '', 0, 2500),
                'hosts' => $page['hosts'] ?? [],
            ];
        }

        if (!$provided) {
            return [
                'provided' => false, 'score' => null, 'platforms' => [], 'pages' => [], 'matched_skills' => [],
                'findings' => [['severity' => 'high', 'text' => self::missingPortfolioText($cfg)]],
            ];
        }

        $allText = mb_strtolower(implode("\n", array_map(static fn ($p) => $p['title'] . ' ' . $p['description'] . ' ' . $p['text'], $pages)));
        $matched = array_values(array_filter($cfg['skills'], static fn ($s) => $allText !== '' && str_contains($allText, mb_strtolower($s))));
        $portfolio = ($pages[0]['platform'] ?? '') === 'portfolio' ? $pages[0] : null;

        $score = 0;
        $f = [];
        // 1. A place that shows your work (30)
        if ($portfolio && $portfolio['ok']) {
            $score += 30;
        } elseif ($portfolio) {
            $score += 5;
            $f[] = ['severity' => 'high', 'text' => 'Your portfolio link could not be opened (status ' . ($portfolio['status'] ?: 'no answer') . '). Check it works in a private browser window, because employers will click it.'];
        } else {
            $score += array_intersect_key($present, array_flip(['behance', 'dribbble', 'kaggle', 'github', 'medium', 'youtube', 'blog'])) ? 15 : 0;
            $f[] = ['severity' => in_array($cfg['field'], ['design', 'marketing'], true) ? 'high' : 'medium', 'text' => self::missingPortfolioText($cfg)];
        }
        // 2. On the platforms this field uses (30)
        $top = array_slice(array_values(array_filter($cfg['presence'], static fn ($p) => $p !== 'github' || $cfg['github'])), 0, 3);
        $have = array_values(array_filter($top, static fn ($p) => !empty($present[$p])));
        $score += count($have) * 10;
        foreach (array_diff($top, $have) as $miss) {
            if ($miss === 'portfolio' || ($miss === 'github' && !$cfg['github'])) {
                continue; // portfolio already reported; GitHub only matters where the field uses it
            }
            $f[] = ['severity' => $miss === $top[0] ? 'high' : 'low', 'text' => 'Not on ' . (WebLinks::PLATFORM_LABELS[$miss] ?? $miss) . ' yet. People hiring for ' . $cfg['field_label'] . ' roles often look there.'];
        }
        // 3. Your pages talk about the role's skills (25)
        $score += (int) round(min(1, count($matched) / 5) * 25);
        if ($pages && count($matched) < 2 && array_filter($pages, static fn ($p) => $p['ok'])) {
            $f[] = ['severity' => 'medium', 'text' => 'Your public pages barely mention the skills employers search for (e.g. ' . implode(', ', array_slice($cfg['skills'], 0, 4)) . '). Name them in titles and project descriptions.'];
        }
        // 4. Page basics (15)
        if ($portfolio && $portfolio['ok']) {
            $low = mb_strtolower($portfolio['text']);
            if ($portfolio['title'] !== '' && $portfolio['description'] !== '') {
                $score += 5;
            } else {
                $f[] = ['severity' => 'low', 'text' => 'Your portfolio has no page title or description, so it looks poor in Google and when shared on LinkedIn.'];
            }
            if (preg_match('/(contact|email|e-mail|@|hire me|get in touch)/u', $low)) {
                $score += 5;
            } else {
                $f[] = ['severity' => 'medium', 'text' => 'Add a clear way to contact you (email or contact form) on your portfolio.'];
            }
            if (preg_match('/(project|case study|work|portfolio|experience)/u', $low)) {
                $score += 5;
            } else {
                $f[] = ['severity' => 'medium', 'text' => 'Show 3-6 of your best pieces of work on the portfolio, each with what you did and the result.'];
            }
        }
        foreach ($pages as $p) {
            if (!$p['ok'] && $p['platform'] !== 'portfolio') {
                $f[] = ['severity' => 'low', 'text' => (WebLinks::PLATFORM_LABELS[$p['platform']] ?? 'A link') . ' could not be read automatically (' . WebLinks::host($p['url']) . '). Make sure it is public.'];
            }
        }
        if (count($have) === count($top) && $portfolio && $portfolio['ok']) {
            $f[] = ['severity' => 'good', 'text' => 'You are visible where employers in your field look.'];
        }

        return [
            'provided' => true,
            'score' => min(100, $score),
            'platforms' => array_keys($present),
            'pages' => $pages,
            'matched_skills' => $matched,
            'findings' => $f,
        ];
    }

    private static function missingPortfolioText(array $cfg): string
    {
        return match ($cfg['field']) {
            'design' => 'No portfolio yet. For design roles this matters more than a CV: put 4-6 projects on Behance, Dribbble or a simple site.',
            'marketing' => 'Nothing public shows your work yet. Publish samples: posts, a campaign case study, a blog or a simple portfolio page.',
            'engineering' => 'No portfolio of projects yet. A simple page or PDF with your best project drawings, calculations and photos helps a lot.',
            'finance', 'business' => 'Nothing public shows your work yet. A short portfolio (an analysis, a model, a report you wrote) on LinkedIn Featured or a simple page sets you apart.',
            default => 'No portfolio or project links yet. Employers want to see real work: add GitHub, a portfolio site or project write-ups.',
        };
    }
}
