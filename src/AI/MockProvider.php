<?php
declare(strict_types=1);

namespace App\AI;

use App\Services\Careers;
use App\Services\WebLinks;

/**
 * Offline provider (AI_PROVIDER=mock). Produces deterministic, schema-valid output so the
 * whole app can be tried and tested without an API key. Not real advice.
 */
final class MockProvider implements Provider
{
    public function name(): string { return 'mock'; }
    public function model(): string { return 'mock-v1'; }
    public function isConfigured(): bool { return true; }

    public function complete(string $system, string $user, array $opts = []): AiResult
    {
        $ctx = $opts['context'] ?? [];
        $data = match ($opts['purpose'] ?? '') {
            'month' => $this->month($ctx),
            'coach' => [
                'explain' => '(Demo output from the mock AI provider.) This task builds a core skill for your target role. Focus on understanding why each step works, not just copying it.',
                'steps' => ['Open the first resource and skim the outline', 'Work through the exercises in order, typing everything yourself', 'Write 3 lines of notes on what you learned', 'Commit any code to GitHub'],
                'done_when' => 'You can do the exercise again without looking at the solution.',
                'mistakes' => ['Copy-pasting instead of typing', 'Skipping the exercises and only reading'],
                'self_test' => [['q' => 'What problem does this topic solve?', 'a' => 'Answer in your own words, then check the resource.'], ['q' => 'Name the two most important commands or ideas.', 'a' => 'Compare with your notes.'], ['q' => 'Where would you use this at work?', 'a' => 'One real example.']],
            ],
            default => $this->outline($ctx),
        };
        $json = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return new AiResult((string) $json, (int) (strlen($system . $user) / 4), (int) (strlen((string) $json) / 4));
    }

    private function outline(array $ctx): array
    {
        $in = $ctx['inputs'] ?? ['target_role' => 'Software Engineer', 'months' => 3];
        $role = $in['target_role'];
        $cfg = Careers::get($role, $in['field'] ?? null);
        $skills = $cfg['skills'];
        $months = max(1, (int) $in['months']);
        $anchor = (int) ($ctx['anchor'] ?? 30);
        $roadmap = [];
        for ($m = 0; $m < $months; $m++) {
            $s1 = $skills[($m * 2) % count($skills)];
            $s2 = $skills[($m * 2 + 1) % count($skills)];
            $roadmap[] = [
                'title' => ucfirst($s1) . ' & ' . $s2,
                'goal' => "Get practical with $s1 and $s2 and ship a small project that uses both.",
                'weeks' => [
                    ['title' => ucfirst($s1) . ' fundamentals', 'focus' => "Core concepts of $s1 with hands-on exercises."],
                    ['title' => ucfirst($s1) . ' in practice', 'focus' => "Apply $s1 in small exercises and labs."],
                    ['title' => ucfirst($s2) . ' fundamentals', 'focus' => "Learn $s2 basics and connect them to $s1."],
                    ['title' => 'Mini project & review', 'focus' => 'Build, document and publish a small project.'],
                ],
            ];
        }
        return [
            'verdict' => [
                'readiness_score' => $anchor,
                'projected_score' => min(90, $anchor + 10 + $months * 8),
                'headline' => "Solid start for a $role, but your portfolio does not prove the core skills yet.",
                'summary' => "(Demo output from the mock AI provider.) You have some evidence of programming, but recruiters for $role roles look for finished, documented projects. Focus on " . $skills[0] . ' and ' . $skills[1] . ' first.',
            ],
            'strengths' => ['You already code regularly', 'You are learning in public', 'Clear career target'],
            'skill_gaps' => array_map(static fn ($s, $i) => ['skill' => $s, 'priority' => $i < 2 ? 'high' : ($i < 4 ? 'medium' : 'low'), 'why' => "Most $role job posts ask for $s."], array_slice($skills, 0, 5), range(0, 4)),
            'profile_actions' => array_values(array_filter([
                $cfg['github'] ? ['area' => 'github', 'action' => 'Add a README with screenshots and setup steps to your top 3 repositories.'] : null,
                ['area' => 'linkedin', 'action' => "Rewrite your headline to name the role you want: \"Aspiring $role | " . $skills[0] . '"'],
                ['area' => 'cv', 'action' => 'Put a 3-line summary at the top of your CV naming the role and your two strongest skills.'],
                ['area' => 'portfolio', 'action' => 'Publish your best 3 pieces of work with what you did and the result.'],
            ])),
            'quick_wins' => ['Rename your CV file to Firstname-Lastname-CV.pdf', 'Use a professional email address on your CV', "Turn on LinkedIn \"Open to work\" for $role roles"],
            'visibility_plan' => [
                ['channel' => 'LinkedIn', 'action' => 'Post a short summary of each finished piece of work with a screenshot.', 'cadence' => 'every 2 weeks'],
                ['channel' => WebLinks::PLATFORM_LABELS[$cfg['presence'][0]] ?? 'Portfolio', 'action' => 'Add every finished project with a short write-up.', 'cadence' => 'monthly'],
                ['channel' => 'Networking', 'action' => "Comment thoughtfully on 3 posts by $role professionals.", 'cadence' => 'weekly'],
            ],
            'project_ideas' => [
                ['title' => 'Portfolio capstone', 'description' => "An end-to-end project that shows " . implode(', ', array_slice($skills, 0, 3)) . '.', 'skills' => array_slice($skills, 0, 3), 'difficulty' => 'intermediate'],
                ['title' => 'Small tool for a real problem', 'description' => 'Solve a problem you or your classmates have and document it well.', 'skills' => array_slice($skills, 2, 2), 'difficulty' => 'beginner'],
            ],
            'interview_prep' => ['Explain one project end to end', 'Common ' . $skills[0] . ' questions', 'Behavioural: a time you fixed a hard bug'],
            'roadmap' => $roadmap,
        ];
    }

    private function month(array $ctx): array
    {
        $slugs = array_keys($ctx['catalog'] ?? []);
        $hours = (int) ($ctx['inputs']['hours_per_week'] ?? 8);
        $month = $ctx['outline']['roadmap'][$ctx['month'] ?? 0] ?? ['weeks' => array_fill(0, 4, ['title' => 'Practice'])];
        $weeks = [];
        foreach ($month['weeks'] as $i => $w) {
            $r1 = $slugs[($i * 2 + ($ctx['month'] ?? 0)) % max(1, count($slugs))] ?? null;
            $r2 = $slugs[($i * 2 + 1 + ($ctx['month'] ?? 0)) % max(1, count($slugs))] ?? null;
            $extra = array_values(array_filter(array_map('trim', explode(',', (string) env('MOCK_EXTRA_LINKS', '')))));
            $links = $extra ? array_map(static fn ($u) => ['url' => $u, 'title' => 'Free lesson'], $extra) : [['url' => 'https://www.khanacademy.org/', 'title' => 'Khan Academy']];
            $weeks[] = ['tasks' => [
                ['title' => 'Study: ' . $w['title'], 'type' => 'read', 'hours' => round($hours * 0.3, 1), 'description' => 'Work through the material and take short notes.', 'resources' => array_values(array_filter([$r1])), 'links' => $i === 0 ? $links : [], 'search' => $w['title']],
                ['title' => 'Hands-on lab: ' . $w['title'], 'type' => 'lab', 'hours' => round($hours * 0.4, 1), 'description' => 'Do the exercises until you can repeat them without help.', 'resources' => array_values(array_filter([$r2])), 'search' => $w['title'] . ' exercises'],
                ['title' => $i === 3 ? 'Review the month and publish your project' : 'Build: add this to your project', 'type' => $i === 3 ? 'review' : 'build', 'hours' => round($hours * 0.25, 1), 'description' => 'Save your work where others can see it, with a short note on what you did.', 'resources' => [], 'links' => [], 'search' => $w['title'] . ' project'],
                ['title' => 'Post on LinkedIn: one thing you learned about ' . $w['title'], 'type' => 'share', 'hours' => 0.5, 'description' => '100-150 words plus a screenshot of your work. Tag the skill.', 'resources' => [], 'links' => [], 'search' => ''],
            ]];
        }
        return ['weeks' => $weeks];
    }
}
