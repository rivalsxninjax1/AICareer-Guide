<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Supported target roles. For each: catalog tags (which free resources are relevant),
 * GitHub languages that signal relevant work, and core skills used for keyword checks.
 */
final class Careers
{
    public const ROLES = [
        'Frontend Developer' => [
            'tags' => ['html-css', 'javascript', 'typescript', 'react', 'accessibility', 'git', 'testing', 'portfolio-projects', 'interview', 'career'],
            'languages' => ['JavaScript', 'TypeScript', 'HTML', 'CSS', 'SCSS', 'Vue', 'Svelte'],
            'skills' => ['html', 'css', 'javascript', 'typescript', 'react', 'responsive', 'accessibility', 'git', 'testing', 'api'],
        ],
        'Backend Developer' => [
            'tags' => ['web-backend', 'api', 'sql', 'databases', 'python', 'node', 'php', 'java', 'go', 'git', 'linux', 'docker', 'system-design', 'testing', 'interview', 'career'],
            'languages' => ['Python', 'JavaScript', 'TypeScript', 'PHP', 'Java', 'Go', 'C#', 'Ruby', 'Kotlin', 'Rust'],
            'skills' => ['api', 'rest', 'sql', 'database', 'authentication', 'docker', 'linux', 'testing', 'git', 'caching'],
        ],
        'Full Stack Developer' => [
            'tags' => ['html-css', 'javascript', 'typescript', 'react', 'node', 'web-backend', 'api', 'sql', 'databases', 'git', 'docker', 'testing', 'system-design', 'portfolio-projects', 'interview', 'career'],
            'languages' => ['JavaScript', 'TypeScript', 'Python', 'PHP', 'HTML', 'CSS', 'Go', 'Java'],
            'skills' => ['javascript', 'react', 'node', 'api', 'sql', 'html', 'css', 'git', 'docker', 'deployment'],
        ],
        'Mobile App Developer' => [
            'tags' => ['mobile', 'android', 'kotlin', 'ios', 'swift', 'dart-flutter', 'react', 'api', 'git', 'ui-ux', 'testing', 'portfolio-projects', 'career'],
            'languages' => ['Kotlin', 'Java', 'Swift', 'Dart', 'JavaScript', 'TypeScript', 'Objective-C'],
            'skills' => ['android', 'ios', 'kotlin', 'swift', 'flutter', 'react native', 'api', 'ui', 'git', 'app store'],
        ],
        'Software Engineer' => [
            'tags' => ['programming-basics', 'dsa', 'system-design', 'git', 'linux', 'sql', 'testing', 'python', 'java', 'go', 'interview', 'career', 'portfolio-projects'],
            'languages' => ['Python', 'Java', 'C++', 'C', 'Go', 'JavaScript', 'TypeScript', 'Rust', 'C#'],
            'skills' => ['data structures', 'algorithms', 'system design', 'testing', 'git', 'sql', 'oop', 'linux', 'api', 'debugging'],
        ],
        'Cybersecurity Analyst (SOC)' => [
            'tags' => ['security-fundamentals', 'blue-team', 'networking', 'linux', 'monitoring', 'web-security', 'it-support', 'shell', 'python', 'career', 'interview'],
            'languages' => ['Python', 'PowerShell', 'Shell', 'YARA', 'Go'],
            'skills' => ['siem', 'splunk', 'incident response', 'log analysis', 'networking', 'wireshark', 'mitre att&ck', 'linux', 'windows', 'threat'],
        ],
        'Penetration Tester' => [
            'tags' => ['offensive-security', 'web-security', 'security-fundamentals', 'networking', 'linux', 'shell', 'python', 'career', 'interview'],
            'languages' => ['Python', 'Shell', 'C', 'Go', 'PowerShell', 'Ruby'],
            'skills' => ['burp', 'nmap', 'web application', 'owasp', 'exploitation', 'privilege escalation', 'active directory', 'linux', 'report', 'ctf'],
        ],
        'Cloud Engineer' => [
            'tags' => ['cloud', 'aws', 'azure', 'gcp', 'linux', 'networking', 'iac', 'docker', 'kubernetes', 'ci-cd', 'security-fundamentals', 'career'],
            'languages' => ['Python', 'Shell', 'HCL', 'Go', 'PowerShell', 'Dockerfile'],
            'skills' => ['aws', 'azure', 'gcp', 'terraform', 'linux', 'networking', 'iam', 'docker', 'kubernetes', 'ci/cd'],
        ],
        'DevOps Engineer' => [
            'tags' => ['devops', 'linux', 'shell', 'docker', 'kubernetes', 'ci-cd', 'iac', 'monitoring', 'cloud', 'aws', 'git', 'networking', 'career', 'interview'],
            'languages' => ['Shell', 'Python', 'Go', 'HCL', 'Dockerfile', 'YAML'],
            'skills' => ['linux', 'docker', 'kubernetes', 'ci/cd', 'terraform', 'ansible', 'monitoring', 'git', 'cloud', 'scripting'],
        ],
        'Data Analyst' => [
            'tags' => ['data-analysis', 'sql', 'excel', 'bi', 'visualization', 'statistics', 'python', 'career', 'portfolio-projects'],
            'languages' => ['Python', 'Jupyter Notebook', 'R', 'SQL', 'TSQL', 'PLpgSQL'],
            'skills' => ['sql', 'excel', 'power bi', 'tableau', 'python', 'pandas', 'statistics', 'dashboard', 'visualization', 'cleaning'],
        ],
        'Data Scientist' => [
            'tags' => ['data-analysis', 'statistics', 'machine-learning', 'python', 'sql', 'visualization', 'math', 'portfolio-projects', 'career'],
            'languages' => ['Python', 'Jupyter Notebook', 'R', 'SQL'],
            'skills' => ['python', 'statistics', 'machine learning', 'pandas', 'sql', 'scikit-learn', 'visualization', 'experiment', 'feature', 'model'],
        ],
        'Machine Learning Engineer' => [
            'tags' => ['machine-learning', 'deep-learning', 'python', 'math', 'statistics', 'docker', 'cloud', 'git', 'system-design', 'career'],
            'languages' => ['Python', 'Jupyter Notebook', 'C++', 'CUDA', 'Rust'],
            'skills' => ['python', 'pytorch', 'tensorflow', 'machine learning', 'deep learning', 'mlops', 'docker', 'llm', 'deployment', 'math'],
        ],
        'UI/UX Designer' => [
            'tags' => ['ui-ux', 'accessibility', 'html-css', 'portfolio-projects', 'career'],
            'languages' => ['HTML', 'CSS', 'JavaScript'],
            'skills' => ['figma', 'user research', 'wireframe', 'prototype', 'usability', 'design system', 'accessibility', 'case study', 'interaction', 'visual design'],
        ],
        'QA / Test Engineer' => [
            'tags' => ['testing', 'javascript', 'python', 'api', 'git', 'ci-cd', 'agile', 'career'],
            'languages' => ['JavaScript', 'TypeScript', 'Python', 'Java', 'Gherkin'],
            'skills' => ['test cases', 'automation', 'selenium', 'playwright', 'cypress', 'api testing', 'bug', 'regression', 'ci', 'agile'],
        ],
        'Systems / IT Support' => [
            'tags' => ['it-support', 'linux', 'networking', 'shell', 'security-fundamentals', 'cloud', 'azure', 'career'],
            'languages' => ['PowerShell', 'Shell', 'Python', 'Batchfile'],
            'skills' => ['windows', 'linux', 'active directory', 'networking', 'troubleshooting', 'ticketing', 'powershell', 'hardware', 'backup', 'security'],
        ],
        'Database Administrator' => [
            'tags' => ['sql', 'databases', 'linux', 'cloud', 'shell', 'monitoring', 'career'],
            'languages' => ['SQL', 'PLpgSQL', 'TSQL', 'PLSQL', 'Shell', 'Python'],
            'skills' => ['sql', 'postgresql', 'mysql', 'backup', 'replication', 'indexing', 'performance', 'security', 'linux', 'cloud'],
        ],
        'Product / Project Manager' => [
            'tags' => ['product', 'agile', 'project-management', 'ui-ux', 'data-analysis', 'career'],
            'languages' => [],
            'skills' => ['roadmap', 'stakeholder', 'agile', 'scrum', 'user research', 'metrics', 'prioritization', 'jira', 'communication', 'requirements'],
        ],
        'Game Developer' => [
            'tags' => ['game-dev', 'csharp', 'c', 'math', 'git', 'portfolio-projects', 'career'],
            'languages' => ['C#', 'C++', 'GDScript', 'C', 'ShaderLab', 'HLSL', 'GLSL'],
            'skills' => ['unity', 'unreal', 'godot', 'c#', 'c++', 'game design', 'physics', 'shader', 'git', 'prototype'],
        ],
        'Blockchain Developer' => [
            'tags' => ['blockchain', 'javascript', 'typescript', 'web-security', 'git', 'testing', 'career'],
            'languages' => ['Solidity', 'Rust', 'TypeScript', 'JavaScript', 'Go'],
            'skills' => ['solidity', 'smart contract', 'ethereum', 'web3', 'security audit', 'testing', 'hardhat', 'foundry', 'defi', 'rust'],
        ],
    ];

    public static function names(): array
    {
        return array_keys(self::ROLES);
    }

    public static function exists(string $role): bool
    {
        return isset(self::ROLES[$role]);
    }

    public static function get(string $role): array
    {
        return self::ROLES[$role] ?? self::ROLES['Software Engineer'];
    }
}
