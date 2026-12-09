<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\Request;
use App\Core\Response;
use App\Services\Careers;
use App\Services\GitHubAnalyzer;

final class ProfileController extends Controller
{
    public function edit(): void
    {
        Response::view('pages/profile', [
            'title' => 'Your profile',
            'user' => $this->user(),
            'roles' => Careers::names(),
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
        $role = Request::str('target_role', 80);
        $level = Request::str('experience_level', 20);
        $hours = Request::int('hours_per_week', 8);
        $text = Request::str('profile_text', 20000);

        if (mb_strlen($name) < 2) {
            $errors[] = 'Please enter your name.';
        }
        if ($github !== '' && !GitHubAnalyzer::validUsername($github)) {
            $errors[] = 'That does not look like a GitHub username.';
        }
        if ($linkedin !== '' && !preg_match('#^https://([a-z]{2,3}\.)?linkedin\.com/in/[A-Za-z0-9\-_%]{2,100}/?$#i', $linkedin)) {
            $errors[] = 'LinkedIn URL should look like https://www.linkedin.com/in/your-name';
        }
        if ($role !== '' && !Careers::exists($role)) {
            $errors[] = 'Please choose a role from the list.';
        }
        if (!in_array($level, ['student', 'beginner', 'junior', 'mid', 'senior'], true)) {
            $errors[] = 'Please choose your experience level.';
        }
        if ($hours < 1 || $hours > 60) {
            $errors[] = 'Hours per week must be between 1 and 60.';
        }
        if ($errors) {
            $this->back($errors, '/profile');
        }

        $data = [
            'name' => $name,
            'github_username' => $github ?: null,
            'linkedin_url' => $linkedin ?: null,
            'target_role' => $role ?: null,
            'experience_level' => $level,
            'hours_per_week' => $hours,
            'updated_at' => now_utc(),
        ];
        if ($text !== (string) $user['profile_text']) {
            $data['profile_text'] = $text !== '' ? $text : null;
            $data['profile_text_updated_at'] = now_utc();
        }
        DB::update('users', $data, 'id = ?', [$user['id']]);
        $this->ok('Profile saved.', Request::str('next') === 'analyze' ? '/analyze' : '/profile');
    }
}
