<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Deterministic checks on the LinkedIn / CV text a user provides
 * (LinkedIn "Save to PDF" export, a CV, or pasted text).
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

    public function analyze(string $text, string $role): array
    {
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
                'missing_skills' => Careers::get($role)['skills'],
                'findings' => [['severity' => 'medium', 'text' => 'No LinkedIn profile or CV was provided, so that part of the analysis is skipped. Add it on your Profile page for a fuller verdict.']],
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

        $skills = Careers::get($role)['skills'];
        $matched = array_values(array_filter($skills, static fn ($s) => str_contains($lower, mb_strtolower($s))));
        $missing = array_values(array_diff($skills, $matched));

        $quantified = preg_match_all('/\b\d+(\.\d+)?\s?(%|percent|users|customers|ms|x\b|k\b|hours|projects|students)/iu', $clean);
        $hasLinks = (bool) preg_match('#(github\.com/|https?://)#i', $clean);

        $score = 0;
        $score += min(15, (int) round($len / 200));                // enough detail
        $score += count($sections) * 7;                             // up to 42
        $score += (int) round(count($matched) / max(1, count($skills)) * 28);
        $score += min(10, $quantified * 3);
        $score += $hasLinks ? 5 : 0;
        $score = min(100, $score);

        $f = [];
        foreach (['summary' => 'Add a short About/Summary that names the role you are targeting.', 'skills' => 'List your skills explicitly in a Skills section.', 'projects' => 'Add a Projects section with 2–4 projects and links.', 'experience' => 'Add experience: internships, freelance, volunteering or teaching all count.'] as $s => $msg) {
            if (empty($sections[$s])) {
                $f[] = ['severity' => $s === 'projects' || $s === 'skills' ? 'high' : 'medium', 'text' => $msg];
            }
        }
        if ($quantified === 0) {
            $f[] = ['severity' => 'medium', 'text' => 'No measurable results found. Add numbers ("cut load time 40%", "taught 60 students").'];
        }
        if (!$hasLinks) {
            $f[] = ['severity' => 'low', 'text' => 'No links found. Add your GitHub and portfolio URLs.'];
        }
        if (count($matched) >= count($skills) / 2) {
            $f[] = ['severity' => 'good', 'text' => 'Your profile already mentions many skills expected for this role: ' . implode(', ', array_slice($matched, 0, 6)) . '.'];
        }

        return [
            'provided' => true,
            'score' => $score,
            'chars' => $len,
            'sections' => array_keys($sections),
            'matched_skills' => $matched,
            'missing_skills' => $missing,
            'findings' => $f,
        ];
    }
}
