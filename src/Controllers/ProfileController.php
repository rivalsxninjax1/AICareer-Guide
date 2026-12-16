<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\Request;
use App\Core\Response;
use App\Services\Careers;
use App\Services\GitHubAnalyzer;
use App\Services\ReportBuilder;
use App\Services\WebLinks;

final class ProfileController extends Controller
{
    public const MAX_LINKS = 6;

    public function edit(): void
    {
        $user = $this->user();
        Response::view('pages/profile', [
            'title' => 'Your profile',
            'user' => $user,
            'groups' => Careers::grouped(),
            'fields' => Careers::FIELDS,
            'links' => ReportBuilder::userLinks($user),
            'welcome' => Request::query('welcome') === '1',
        ]);
    }

    public function update(): void
    {
        $user = $this->user();
        $errors = [];

        $name = Request::str('name', 100);
        $github = GitHubAnalyzer::normalizeUsername(Request::str('github_username', 120));
        $linkedin = Request::str('linkedin_url', 255);
        [$role, $field, $roleError] = Careers::fromForm(Request::str('target_role', 80), Request::str('custom_role', 80), Request::str('career_field', 40));
        $level = Request::str('experience_level', 20);
        $hours = Request::int('hours_per_week', 8);
        $cvText = Request::str('profile_text', 20000);
        $linkedinText = Request::str('linkedin_text', 20000);
        $portfolioRaw = Request::str('portfolio_url', 300);
        $portfolio = $portfolioRaw === '' ? null : WebLinks::cleanUserUrl($portfolioRaw);

        if (mb_strlen($name) < 2) {
            $errors[] = 'Please enter your name.';
        }
        if ($github !== '' && !GitHubAnalyzer::validUsername($github)) {
            $errors[] = 'That does not look like a GitHub username.';
        }
        if ($linkedin !== '' && !preg_match('#^https://([a-z]{2,3}\.)?linkedin\.com/in/[A-Za-z0-9\-_%]{2,100}/?$#i', $linkedin)) {
            $errors[] = 'LinkedIn URL should look like https://www.linkedin.com/in/your-name';
        }
        if ($roleError) {
            $errors[] = $roleError;
        }
        if ($portfolioRaw !== '' && $portfolio === null) {
            $errors[] = 'The portfolio link does not look like a web address (e.g. https://yourname.com).';
        }
        if (!in_array($level, ['student', 'beginner', 'junior', 'mid', 'senior'], true)) {
            $errors[] = 'Please choose your experience level.';
        }
        if ($hours < 1 || $hours > 60) {
            $errors[] = 'Hours per week must be between 1 and 60.';
        }

        // Extra profile links (Behance, Kaggle, Medium, a blog…). The platform is worked out from the address.
        $links = [];
        $raw = $_POST['link_url'] ?? [];
        foreach (is_array($raw) ? array_slice($raw, 0, 20) : [] as $u) {
            $u = is_string($u) ? trim(mb_substr($u, 0, 300)) : '';
            if ($u === '') {
                continue;
            }
            $clean = WebLinks::cleanUserUrl($u);
            if ($clean === null) {
                $errors[] = 'This link does not look like a web address: ' . mb_substr($u, 0, 60);
                continue;
            }
            $platform = WebLinks::platform($clean);
            if ($platform === 'github' && $github === '' && preg_match('#github\.com/([A-Za-z0-9-]{1,39})/?$#', $clean, $m)) {
                $github = $m[1];
                continue;
            }
            if ($platform === 'linkedin' && $linkedin === '' && preg_match('#linkedin\.com/in/#i', $clean)) {
                $linkedin = $clean;
                continue;
            }
            if ($clean === $portfolio || in_array($clean, array_column($links, 'url'), true)) {
                continue;
            }
            $links[] = ['platform' => $platform === 'website' ? 'website' : $platform, 'url' => $clean];
        }
        if (count($links) > self::MAX_LINKS) {
            $errors[] = 'You can add up to ' . self::MAX_LINKS . ' extra links. Keep the ones that show your best work.';
        }
        if ($errors) {
            $this->back($errors, '/profile');
        }

        $data = [
            'name' => $name,
            'github_username' => $github ?: null,
            'linkedin_url' => $linkedin ?: null,
            'portfolio_url' => $portfolio,
            'links_json' => $links ? json_encode($links, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null,
            'target_role' => $role,
            'career_field' => $field,
            'experience_level' => $level,
            'hours_per_week' => $hours,
            'updated_at' => now_utc(),
        ];
        if ($cvText !== (string) $user['profile_text']) {
            $data['profile_text'] = $cvText !== '' ? $cvText : null;
            $data['profile_text_updated_at'] = now_utc();
        }
        if ($linkedinText !== (string) ($user['linkedin_text'] ?? '')) {
            $data['linkedin_text'] = $linkedinText !== '' ? $linkedinText : null;
        }
        DB::update('users', $data, 'id = ?', [$user['id']]);
        $this->ok('Profile saved.', Request::str('next') === 'analyze' ? '/analyze' : '/profile');
    }
}
