<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Deterministic checks on a CV or LinkedIn text (LinkedIn "Save to PDF" export, a CV file
 * read in the browser, or pasted text). Run once for each, with the matching $kind.
 */
final class ProfileAnalyzer
{
    private const SECTIONS = [
        'summary' => ['summary', 'about', 'profile', 'objective'],
        'experience' => ['experience', 'employment', 'work history', 'internship'],
        'education' => ['education', 'university', 'college', 'bachelor', 'degree'],
        'skills' => ['skills', 'technologies', 'tech stack', 'top skills'],
        'projects' => ['projects', 'portfolio'],
        'certifications' => ['certifications', 'certificates', 'licenses', 'certified'],
    ];

    /** @param string $kind 'cv' or 'linkedin' (only changes the wording of findings) */
    public function analyze(string $text, string $role, ?string $field = null, string $kind = 'cv'): array
    {
        $cfg = Careers::get($role, $field);
        $what = $kind === 'linkedin' ? 'LinkedIn profile' : 'CV';
        $clean = trim(preg_replace('/[ \t]+/', ' ', $text) ?? '');
        $lower = mb_strtolower($clean);
        $len = mb_strlen($clean);

        if ($len < 50) {
            return [
                'provided' => false,
                'score' => null,
                'chars' => $len,
                'sections' => [],
                'matched_skills' => [],
                'kind' => $kind,
                'missing_skills' => $cfg['skills'],
                'findings' => [['severity' => 'medium', 'text' => $kind === 'linkedin'
                    ? 'No LinkedIn profile text was provided. Most recruiters check LinkedIn first: add the "Save to PDF" export on your Profile page.'
                    : 'No CV was provided. Upload it on your Profile page so the analysis can check it.']],
            ];
        }

        $sections = [];
        foreach (self::SECTIONS as $name => $words) {
            foreach ($words as $w) {
                if (preg_match('/\b' . preg_quote($w, '/') . '\b/u', $lower)) {
                    $sections[$name] = true;
                    break;
                }
            }
        }

        $skills = $cfg['skills'];
        $matched = array_values(array_filter($skills, static fn ($s) => str_contains($lower, mb_strtolower($s))));
        $missing = array_values(array_diff($skills, $matched));

        $quantified = preg_match_all('/(\b\d+(\.\d+)?\s?(%|percent|users|customers|clients|ms|x\b|k\b|hours|projects|students|people|followers|sales|leads|sites|accounts|members|employees|staff|workers|storey|floors|km|tonnes|units|crore|lakh|million|days|weeks)|(rs\.?|npr|\$|usd)\s?\d)/iu', $clean);
        $hasLinks = (bool) preg_match('#(github\.com/|behance\.net/|dribbble\.com/|kaggle\.com/|https?://|www\.)#i', $clean);

        $score = 0;
        $score += min(15, (int) round($len / 200));                // enough detail
        $score += count($sections) * 7;                             // up to 42
        $score += (int) round(count($matched) / max(1, count($skills)) * 28);
        $score += min(10, $quantified * 3);
        $score += $hasLinks ? 5 : 0;
        $score = min(100, $score);

        $f = [];
        $projectWord = match ($cfg['field']) {
            'design' => 'Projects/Portfolio section with 3-6 pieces of work',
            'engineering' => 'Projects section (final-year project, site visits, designs) with your role in each',
            'finance', 'business' => 'Projects section (a case study, analysis, model or report you made)',
            'marketing' => 'Projects section (campaigns, content or pages you worked on, with results)',
            default => 'Projects section with 2-4 projects and links',
        };
        foreach (['summary' => "Add a short About/Summary at the top of your $what that names the role you are targeting.", 'skills' => "List your skills explicitly in a Skills section of your $what.", 'projects' => "Add to your $what a $projectWord.", 'experience' => 'Add experience: internships, part-time jobs, freelance, volunteering, clubs or teaching all count.'] as $s => $msg) {
            if (empty($sections[$s])) {
                $f[] = ['severity' => $s === 'projects' || $s === 'skills' ? 'high' : 'medium', 'text' => $msg];
            }
        }
        if (empty($sections['education'])) {
            $f[] = ['severity' => 'low', 'text' => "Add an Education section to your $what (degree, college, year, and relevant subjects)."];
        }
        if ($quantified === 0) {
            $f[] = ['severity' => 'medium', 'text' => "No measurable results found in your $what. Add numbers (\"handled 40 client files a month\", \"grew followers 30%\", \"taught 60 students\")."];
        }
        if (!$hasLinks) {
            $f[] = ['severity' => 'low', 'text' => $cfg['github']
                ? "No links found. Add your GitHub and portfolio links to your $what."
                : "No links found. Add your LinkedIn and portfolio (or work samples) links to your $what."];
        }
        if ($kind === 'cv' && $len > 9000) {
            $f[] = ['severity' => 'low', 'text' => 'Your CV looks long. For entry-level roles keep it to 1-2 pages: cut anything not related to the target role.'];
        }
        if (count($matched) >= count($skills) / 2) {
            $f[] = ['severity' => 'good', 'text' => "Your $what already mentions many skills expected for this role: " . implode(', ', array_slice($matched, 0, 6)) . '.'];
        }

        return [
            'provided' => true,
            'kind' => $kind,
            'score' => $score,
            'chars' => $len,
            'sections' => array_keys($sections),
            'matched_skills' => $matched,
            'missing_skills' => $missing,
            'findings' => $f,
        ];
    }
}
