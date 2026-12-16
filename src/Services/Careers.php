<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Supported target roles. For each: catalog tags (which free resources are relevant),
 * GitHub languages that signal relevant work, and core skills used for keyword checks.
 */
final class Careers
{
    /**
     * Fields of work. 'presence' = where people in this field show their work (most important first);
     * 'github' = whether GitHub is a normal place to show work in this field.
     */
    public const FIELDS = [
        'it' => ['label' => 'IT, software & data', 'github' => true, 'presence' => ['github', 'linkedin', 'portfolio', 'kaggle', 'medium'],
            'tags' => ['programming-basics', 'git', 'career', 'interview', 'portfolio-projects'],
            'skills' => ['programming', 'git', 'problem solving', 'databases', 'testing', 'communication', 'documentation', 'linux', 'api', 'projects']],
        'business' => ['label' => 'Business & management', 'github' => false, 'presence' => ['linkedin', 'portfolio', 'medium'],
            'tags' => ['excel', 'project-management', 'data-analysis', 'career', 'interview'],
            'skills' => ['communication', 'excel', 'presentation', 'analysis', 'reporting', 'teamwork', 'problem solving', 'planning', 'stakeholder', 'leadership']],
        'finance' => ['label' => 'Accounting & finance', 'github' => false, 'presence' => ['linkedin', 'portfolio', 'kaggle'],
            'tags' => ['excel', 'data-analysis', 'career', 'interview'],
            'skills' => ['accounting', 'excel', 'financial statements', 'tax', 'analysis', 'reporting', 'compliance', 'budgeting', 'attention to detail', 'communication']],
        'marketing' => ['label' => 'Marketing, sales & communication', 'github' => false, 'presence' => ['linkedin', 'portfolio', 'medium', 'youtube', 'behance'],
            'tags' => ['data-analysis', 'excel', 'career', 'interview'],
            'skills' => ['content', 'copywriting', 'social media', 'analytics', 'campaign', 'seo', 'communication', 'presentation', 'crm', 'brand']],
        'design' => ['label' => 'Design & creative', 'github' => false, 'presence' => ['portfolio', 'behance', 'dribbble', 'linkedin', 'youtube'],
            'tags' => ['ui-ux', 'portfolio-projects', 'career'],
            'skills' => ['figma', 'photoshop', 'illustrator', 'typography', 'layout', 'color theory', 'branding', 'portfolio', 'feedback', 'client brief']],
        'engineering' => ['label' => 'Engineering & architecture', 'github' => false, 'presence' => ['linkedin', 'portfolio', 'scholar', 'github'],
            'tags' => ['math', 'excel', 'career', 'interview'],
            'skills' => ['autocad', 'design', 'calculations', 'project', 'site', 'codes and standards', 'estimation', 'reports', 'safety', 'teamwork']],
    ];

    public const ROLES = [
        'Frontend Developer' => [
            'field' => 'it',
            'tags' => ['html-css', 'javascript', 'typescript', 'react', 'accessibility', 'git', 'testing', 'portfolio-projects', 'interview', 'career'],
            'languages' => ['JavaScript', 'TypeScript', 'HTML', 'CSS', 'SCSS', 'Vue', 'Svelte'],
            'skills' => ['html', 'css', 'javascript', 'typescript', 'react', 'responsive', 'accessibility', 'git', 'testing', 'api'],
        ],
        'Backend Developer' => [
            'field' => 'it',
            'tags' => ['web-backend', 'api', 'sql', 'databases', 'python', 'node', 'php', 'java', 'go', 'git', 'linux', 'docker', 'system-design', 'testing', 'interview', 'career'],
            'languages' => ['Python', 'JavaScript', 'TypeScript', 'PHP', 'Java', 'Go', 'C#', 'Ruby', 'Kotlin', 'Rust'],
            'skills' => ['api', 'rest', 'sql', 'database', 'authentication', 'docker', 'linux', 'testing', 'git', 'caching'],
        ],
        'Full Stack Developer' => [
            'field' => 'it',
            'tags' => ['html-css', 'javascript', 'typescript', 'react', 'node', 'web-backend', 'api', 'sql', 'databases', 'git', 'docker', 'testing', 'system-design', 'portfolio-projects', 'interview', 'career'],
            'languages' => ['JavaScript', 'TypeScript', 'Python', 'PHP', 'HTML', 'CSS', 'Go', 'Java'],
            'skills' => ['javascript', 'react', 'node', 'api', 'sql', 'html', 'css', 'git', 'docker', 'deployment'],
        ],
        'Mobile App Developer' => [
            'field' => 'it',
            'tags' => ['mobile', 'android', 'kotlin', 'ios', 'swift', 'dart-flutter', 'react', 'api', 'git', 'ui-ux', 'testing', 'portfolio-projects', 'career'],
            'languages' => ['Kotlin', 'Java', 'Swift', 'Dart', 'JavaScript', 'TypeScript', 'Objective-C'],
            'skills' => ['android', 'ios', 'kotlin', 'swift', 'flutter', 'react native', 'api', 'ui', 'git', 'app store'],
        ],
        'Software Engineer' => [
            'field' => 'it',
            'tags' => ['programming-basics', 'dsa', 'system-design', 'git', 'linux', 'sql', 'testing', 'python', 'java', 'go', 'interview', 'career', 'portfolio-projects'],
            'languages' => ['Python', 'Java', 'C++', 'C', 'Go', 'JavaScript', 'TypeScript', 'Rust', 'C#'],
            'skills' => ['data structures', 'algorithms', 'system design', 'testing', 'git', 'sql', 'oop', 'linux', 'api', 'debugging'],
        ],
        'Cybersecurity Analyst (SOC)' => [
            'field' => 'it',
            'tags' => ['security-fundamentals', 'blue-team', 'networking', 'linux', 'monitoring', 'web-security', 'it-support', 'shell', 'python', 'career', 'interview'],
            'languages' => ['Python', 'PowerShell', 'Shell', 'YARA', 'Go'],
            'skills' => ['siem', 'splunk', 'incident response', 'log analysis', 'networking', 'wireshark', 'mitre att&ck', 'linux', 'windows', 'threat'],
        ],
        'Penetration Tester' => [
            'field' => 'it',
            'tags' => ['offensive-security', 'web-security', 'security-fundamentals', 'networking', 'linux', 'shell', 'python', 'career', 'interview'],
            'languages' => ['Python', 'Shell', 'C', 'Go', 'PowerShell', 'Ruby'],
            'skills' => ['burp', 'nmap', 'web application', 'owasp', 'exploitation', 'privilege escalation', 'active directory', 'linux', 'report', 'ctf'],
        ],
        'Cloud Engineer' => [
            'field' => 'it',
            'tags' => ['cloud', 'aws', 'azure', 'gcp', 'linux', 'networking', 'iac', 'docker', 'kubernetes', 'ci-cd', 'security-fundamentals', 'career'],
            'languages' => ['Python', 'Shell', 'HCL', 'Go', 'PowerShell', 'Dockerfile'],
            'skills' => ['aws', 'azure', 'gcp', 'terraform', 'linux', 'networking', 'iam', 'docker', 'kubernetes', 'ci/cd'],
        ],
        'DevOps Engineer' => [
            'field' => 'it',
            'tags' => ['devops', 'linux', 'shell', 'docker', 'kubernetes', 'ci-cd', 'iac', 'monitoring', 'cloud', 'aws', 'git', 'networking', 'career', 'interview'],
            'languages' => ['Shell', 'Python', 'Go', 'HCL', 'Dockerfile', 'YAML'],
            'skills' => ['linux', 'docker', 'kubernetes', 'ci/cd', 'terraform', 'ansible', 'monitoring', 'git', 'cloud', 'scripting'],
        ],
        'Data Analyst' => [
            'field' => 'it',
            'tags' => ['data-analysis', 'sql', 'excel', 'bi', 'visualization', 'statistics', 'python', 'career', 'portfolio-projects'],
            'languages' => ['Python', 'Jupyter Notebook', 'R', 'SQL', 'TSQL', 'PLpgSQL'],
            'skills' => ['sql', 'excel', 'power bi', 'tableau', 'python', 'pandas', 'statistics', 'dashboard', 'visualization', 'cleaning'],
        ],
        'Data Scientist' => [
            'field' => 'it',
            'tags' => ['data-analysis', 'statistics', 'machine-learning', 'python', 'sql', 'visualization', 'math', 'portfolio-projects', 'career'],
            'languages' => ['Python', 'Jupyter Notebook', 'R', 'SQL'],
            'skills' => ['python', 'statistics', 'machine learning', 'pandas', 'sql', 'scikit-learn', 'visualization', 'experiment', 'feature', 'model'],
        ],
        'Machine Learning Engineer' => [
            'field' => 'it',
            'tags' => ['machine-learning', 'deep-learning', 'python', 'math', 'statistics', 'docker', 'cloud', 'git', 'system-design', 'career'],
            'languages' => ['Python', 'Jupyter Notebook', 'C++', 'CUDA', 'Rust'],
            'skills' => ['python', 'pytorch', 'tensorflow', 'machine learning', 'deep learning', 'mlops', 'docker', 'llm', 'deployment', 'math'],
        ],
        'UI/UX Designer' => [
            'field' => 'design',
            'tags' => ['ui-ux', 'accessibility', 'html-css', 'portfolio-projects', 'career'],
            'languages' => ['HTML', 'CSS', 'JavaScript'],
            'skills' => ['figma', 'user research', 'wireframe', 'prototype', 'usability', 'design system', 'accessibility', 'case study', 'interaction', 'visual design'],
        ],
        'QA / Test Engineer' => [
            'field' => 'it',
            'tags' => ['testing', 'javascript', 'python', 'api', 'git', 'ci-cd', 'agile', 'career'],
            'languages' => ['JavaScript', 'TypeScript', 'Python', 'Java', 'Gherkin'],
            'skills' => ['test cases', 'automation', 'selenium', 'playwright', 'cypress', 'api testing', 'bug', 'regression', 'ci', 'agile'],
        ],
        'Systems / IT Support' => [
            'field' => 'it',
            'tags' => ['it-support', 'linux', 'networking', 'shell', 'security-fundamentals', 'cloud', 'azure', 'career'],
            'languages' => ['PowerShell', 'Shell', 'Python', 'Batchfile'],
            'skills' => ['windows', 'linux', 'active directory', 'networking', 'troubleshooting', 'ticketing', 'powershell', 'hardware', 'backup', 'security'],
        ],
        'Database Administrator' => [
            'field' => 'it',
            'tags' => ['sql', 'databases', 'linux', 'cloud', 'shell', 'monitoring', 'career'],
            'languages' => ['SQL', 'PLpgSQL', 'TSQL', 'PLSQL', 'Shell', 'Python'],
            'skills' => ['sql', 'postgresql', 'mysql', 'backup', 'replication', 'indexing', 'performance', 'security', 'linux', 'cloud'],
        ],
        'Product / Project Manager' => [
            'field' => 'business',
            'tags' => ['product', 'agile', 'project-management', 'ui-ux', 'data-analysis', 'career'],
            'languages' => [],
            'skills' => ['roadmap', 'stakeholder', 'agile', 'scrum', 'user research', 'metrics', 'prioritization', 'jira', 'communication', 'requirements'],
        ],
        'Game Developer' => [
            'field' => 'it',
            'tags' => ['game-dev', 'csharp', 'c', 'math', 'git', 'portfolio-projects', 'career'],
            'languages' => ['C#', 'C++', 'GDScript', 'C', 'ShaderLab', 'HLSL', 'GLSL'],
            'skills' => ['unity', 'unreal', 'godot', 'c#', 'c++', 'game design', 'physics', 'shader', 'git', 'prototype'],
        ],
        'Blockchain Developer' => [
            'field' => 'it',
            'tags' => ['blockchain', 'javascript', 'typescript', 'web-security', 'git', 'testing', 'career'],
            'languages' => ['Solidity', 'Rust', 'TypeScript', 'JavaScript', 'Go'],
            'skills' => ['solidity', 'smart contract', 'ethereum', 'web3', 'security audit', 'testing', 'hardhat', 'foundry', 'defi', 'rust'],
        ],

        // ── Business & management ──
        'Business Analyst' => [
            'field' => 'business',
            'tags' => ['data-analysis', 'excel', 'sql', 'bi', 'visualization', 'product', 'agile', 'project-management', 'career', 'interview'],
            'languages' => ['SQL', 'Python', 'Jupyter Notebook'],
            'skills' => ['requirements', 'stakeholder', 'excel', 'sql', 'process mapping', 'power bi', 'user stories', 'documentation', 'presentation', 'analysis'],
        ],
        'HR / Talent Acquisition Specialist' => [
            'field' => 'business',
            'tags' => ['excel', 'career', 'interview', 'project-management'],
            'languages' => [],
            'skills' => ['recruitment', 'interviewing', 'onboarding', 'labour law', 'hris', 'payroll', 'employee relations', 'excel', 'communication', 'sourcing'],
        ],
        'Operations / Supply Chain Executive' => [
            'field' => 'business',
            'tags' => ['excel', 'data-analysis', 'project-management', 'career', 'interview'],
            'languages' => [],
            'skills' => ['inventory', 'procurement', 'logistics', 'excel', 'erp', 'forecasting', 'vendor', 'process improvement', 'reporting', 'kpi'],
        ],
        'Management Trainee' => [
            'field' => 'business',
            'tags' => ['excel', 'project-management', 'data-analysis', 'career', 'interview'],
            'languages' => [],
            'skills' => ['communication', 'excel', 'presentation', 'teamwork', 'problem solving', 'business writing', 'analysis', 'leadership', 'time management', 'reporting'],
        ],
        // ── Accounting & finance ──
        'Accountant' => [
            'field' => 'finance',
            'tags' => ['excel', 'data-analysis', 'career', 'interview'],
            'languages' => [],
            'skills' => ['bookkeeping', 'financial statements', 'tally', 'quickbooks', 'excel', 'reconciliation', 'vat', 'tax', 'ifrs', 'payroll'],
        ],
        'Auditor' => [
            'field' => 'finance',
            'tags' => ['excel', 'data-analysis', 'career', 'interview'],
            'languages' => [],
            'skills' => ['audit', 'internal control', 'risk', 'ifrs', 'financial statements', 'excel', 'sampling', 'compliance', 'documentation', 'nsa'],
        ],
        'Financial Analyst' => [
            'field' => 'finance',
            'tags' => ['excel', 'data-analysis', 'statistics', 'visualization', 'bi', 'python', 'career', 'interview'],
            'languages' => ['Python', 'Jupyter Notebook', 'R'],
            'skills' => ['financial modelling', 'excel', 'valuation', 'forecasting', 'financial statements', 'ratio analysis', 'power bi', 'budgeting', 'presentation', 'dcf'],
        ],
        'Banking Officer' => [
            'field' => 'finance',
            'tags' => ['excel', 'career', 'interview'],
            'languages' => [],
            'skills' => ['customer service', 'credit analysis', 'kyc', 'aml', 'loans', 'banking regulations', 'excel', 'sales', 'communication', 'financial statements'],
        ],
        'Tax Consultant' => [
            'field' => 'finance',
            'tags' => ['excel', 'career', 'interview'],
            'languages' => [],
            'skills' => ['income tax', 'vat', 'tax filing', 'tds', 'tax planning', 'compliance', 'excel', 'accounting', 'client communication', 'tax law'],
        ],
        // ── Marketing, sales & communication ──
        'Digital Marketing Specialist' => [
            'field' => 'marketing',
            'tags' => ['data-analysis', 'excel', 'visualization', 'career', 'interview'],
            'languages' => [],
            'skills' => ['seo', 'google ads', 'meta ads', 'google analytics', 'content', 'email marketing', 'social media', 'campaign', 'copywriting', 'conversion'],
        ],
        'Social Media / Content Marketer' => [
            'field' => 'marketing',
            'tags' => ['career', 'interview'],
            'languages' => [],
            'skills' => ['content calendar', 'copywriting', 'canva', 'video', 'instagram', 'tiktok', 'linkedin', 'analytics', 'community', 'brand'],
        ],
        'SEO Specialist' => [
            'field' => 'marketing',
            'tags' => ['html-css', 'data-analysis', 'excel', 'career', 'interview'],
            'languages' => ['HTML'],
            'skills' => ['keyword research', 'on-page seo', 'technical seo', 'link building', 'google search console', 'google analytics', 'content', 'site audit', 'wordpress', 'reporting'],
        ],
        'Sales / Business Development Executive' => [
            'field' => 'marketing',
            'tags' => ['excel', 'career', 'interview'],
            'languages' => [],
            'skills' => ['prospecting', 'crm', 'negotiation', 'cold email', 'presentation', 'pipeline', 'closing', 'communication', 'targets', 'follow-up'],
        ],
        'Content Writer / Copywriter' => [
            'field' => 'marketing',
            'tags' => ['career', 'interview'],
            'languages' => [],
            'skills' => ['copywriting', 'seo writing', 'editing', 'research', 'blog', 'storytelling', 'grammar', 'headlines', 'content strategy', 'portfolio'],
        ],
        // ── Design & creative ──
        'Graphic Designer' => [
            'field' => 'design',
            'tags' => ['ui-ux', 'portfolio-projects', 'career'],
            'languages' => [],
            'skills' => ['photoshop', 'illustrator', 'figma', 'typography', 'branding', 'layout', 'color theory', 'logo', 'print', 'social media design'],
        ],
        'Video Editor / Motion Designer' => [
            'field' => 'design',
            'tags' => ['portfolio-projects', 'career'],
            'languages' => [],
            'skills' => ['premiere pro', 'after effects', 'davinci resolve', 'storytelling', 'color grading', 'motion graphics', 'sound', 'editing', 'youtube', 'reels'],
        ],
        'Interior Designer' => [
            'field' => 'design',
            'tags' => ['portfolio-projects', 'career'],
            'languages' => [],
            'skills' => ['autocad', 'sketchup', '3ds max', 'space planning', 'materials', 'lighting', 'rendering', 'client brief', 'estimation', 'portfolio'],
        ],
        // ── Engineering & architecture ──
        'Civil Engineer' => [
            'field' => 'engineering',
            'tags' => ['math', 'excel', 'career', 'interview'],
            'languages' => [],
            'skills' => ['autocad', 'structural analysis', 'etabs', 'sap2000', 'estimation', 'surveying', 'site supervision', 'building codes', 'quantity', 'project management'],
        ],
        'Mechanical Engineer' => [
            'field' => 'engineering',
            'tags' => ['math', 'excel', 'career', 'interview'],
            'languages' => ['MATLAB', 'Python'],
            'skills' => ['solidworks', 'autocad', 'thermodynamics', 'manufacturing', 'cad', 'fea', 'maintenance', 'hvac', 'gd&t', 'project'],
        ],
        'Electrical Engineer' => [
            'field' => 'engineering',
            'tags' => ['math', 'excel', 'career', 'interview'],
            'languages' => ['MATLAB', 'Python', 'C'],
            'skills' => ['power systems', 'autocad electrical', 'etap', 'plc', 'wiring', 'protection', 'substation', 'matlab', 'safety', 'estimation'],
        ],
        'Electronics & Communication Engineer' => [
            'field' => 'engineering',
            'tags' => ['math', 'c', 'python', 'networking', 'career', 'interview'],
            'languages' => ['C', 'C++', 'Python', 'MATLAB', 'VHDL', 'Verilog'],
            'skills' => ['embedded', 'microcontroller', 'arduino', 'pcb', 'signal processing', 'communication systems', 'iot', 'matlab', 'networking', 'circuit design'],
        ],
        'Architect' => [
            'field' => 'engineering',
            'tags' => ['portfolio-projects', 'career'],
            'languages' => [],
            'skills' => ['autocad', 'revit', 'sketchup', 'design concept', 'building codes', 'rendering', 'site analysis', 'drawings', 'bim', 'portfolio'],
        ],
    ];

    public static function names(): array
    {
        return array_keys(self::ROLES);
    }

    /** ['it' => ['label' => …, 'roles' => [...]], …] for grouped dropdowns. */
    public static function grouped(): array
    {
        $out = [];
        foreach (self::FIELDS as $key => $f) {
            $out[$key] = ['label' => $f['label'], 'roles' => []];
        }
        foreach (self::ROLES as $name => $r) {
            $out[$r['field']]['roles'][] = $name;
        }
        return $out;
    }

    public static function exists(string $role): bool
    {
        return isset(self::ROLES[$role]);
    }

    public static function fieldExists(string $field): bool
    {
        return isset(self::FIELDS[$field]);
    }

    /** A role typed by the user: 3-80 characters of ordinary text. */
    public static function validCustomRole(string $role): bool
    {
        return (bool) preg_match('/^[\p{L}\p{N}][\p{L}\p{N} \/&().,+\-\']{2,79}$/u', $role);
    }

    /**
     * Read a role choice from a form: a listed role, or "__other" plus a typed role and a field.
     * @return array{0:?string,1:?string,2:?string} [role, field, error]
     */
    public static function fromForm(string $selected, string $custom, string $field): array
    {
        if ($selected === '') {
            return [null, null, null];
        }
        if ($selected !== '__other') {
            return self::exists($selected) ? [$selected, self::ROLES[$selected]['field'], null] : [null, null, 'Please choose a role from the list.'];
        }
        $custom = trim(preg_replace('/\s+/', ' ', $custom) ?? '');
        if (!self::validCustomRole($custom)) {
            return [null, null, 'Type the role you want (3-80 letters, e.g. "Chartered Accountant").'];
        }
        if (!self::fieldExists($field)) {
            return [null, null, 'Choose which field your role belongs to.'];
        }
        // Typed a role that is on the list after all? Use the listed one.
        foreach (self::ROLES as $name => $r) {
            if (strcasecmp($name, $custom) === 0) {
                return [$name, $r['field'], null];
            }
        }
        return [$custom, $field, null];
    }

    /** The field a role belongs to: listed roles know it; custom roles use what the user chose. */
    public static function fieldOf(string $role, ?string $field = null): string
    {
        if (isset(self::ROLES[$role])) {
            return self::ROLES[$role]['field'];
        }
        return $field !== null && isset(self::FIELDS[$field]) ? $field : 'business';
    }

    /**
     * Config for a role: tags, languages, skills, field, presence, github.
     * Custom roles get their field's general skills, so the rule-based checks still work.
     */
    public static function get(string $role, ?string $field = null): array
    {
        $f = self::fieldOf($role, $field);
        $fieldCfg = self::FIELDS[$f];
        $cfg = self::ROLES[$role] ?? ['field' => $f, 'tags' => $fieldCfg['tags'], 'languages' => [], 'skills' => $fieldCfg['skills']];
        return $cfg + ['presence' => $fieldCfg['presence'], 'github' => $fieldCfg['github'] || $cfg['languages'] !== [], 'field_label' => $fieldCfg['label'], 'custom' => !isset(self::ROLES[$role])];
    }
}
