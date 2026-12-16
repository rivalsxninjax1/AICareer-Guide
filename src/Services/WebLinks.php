<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/**
 * Outbound links, done safely:
 *  - trusted(): the free-learning sites the AI may link to directly (everything else is dropped)
 *  - check():   is a link actually alive? (parallel, cached; YouTube via oEmbed because a
 *               made-up video id still returns a normal-looking page)
 *  - fetchPage(): read a public page a user gave us (portfolio, Behance…) without letting
 *               anyone point the server at private/internal addresses (SSRF protection)
 *  - platform(): what a profile link is (GitHub, Behance, Kaggle…)
 */
final class WebLinks
{
    /** host suffix => label. Free learning material only (paid-only platforms are left out). */
    public const TRUSTED = [
        'khanacademy.org' => 'Khan Academy',
        'coursera.org' => 'Coursera (free audit)',
        'edx.org' => 'edX (free audit)',
        'ocw.mit.edu' => 'MIT OpenCourseWare',
        'openstax.org' => 'OpenStax',
        'open.edu' => 'OpenLearn',
        'saylor.org' => 'Saylor Academy',
        'alison.com' => 'Alison',
        'nptel.ac.in' => 'NPTEL',
        'youtube.com' => 'YouTube',
        'freecodecamp.org' => 'freeCodeCamp',
        'developer.mozilla.org' => 'MDN',
        'w3schools.com' => 'W3Schools',
        'learn.microsoft.com' => 'Microsoft Learn',
        'support.microsoft.com' => 'Microsoft Support',
        'grow.google' => 'Grow with Google',
        'skillshop.withgoogle.com' => 'Google Skillshop',
        'support.google.com' => 'Google Help',
        'developers.google.com' => 'Google Developers',
        'academy.hubspot.com' => 'HubSpot Academy',
        'semrush.com' => 'Semrush Academy',
        'moz.com' => 'Moz',
        'ahrefs.com' => 'Ahrefs',
        'canva.com' => 'Canva Design School',
        'help.figma.com' => 'Figma Help',
        'figma.com' => 'Figma',
        'helpx.adobe.com' => 'Adobe Help',
        'blender.org' => 'Blender',
        'nngroup.com' => 'Nielsen Norman Group',
        'smashingmagazine.com' => 'Smashing Magazine',
        'atlassian.com' => 'Atlassian',
        'scrum.org' => 'Scrum.org',
        'scrumguides.org' => 'Scrum Guide',
        'pmi.org' => 'PMI',
        'investopedia.com' => 'Investopedia',
        'corporatefinanceinstitute.com' => 'CFI',
        'ifrs.org' => 'IFRS Foundation',
        'kaggle.com' => 'Kaggle',
        'github.com' => 'GitHub',
        'docs.github.com' => 'GitHub Docs',
        'wikipedia.org' => 'Wikipedia',
        'engineeringtoolbox.com' => 'Engineering ToolBox',
        'autodesk.com' => 'Autodesk',
        'sketchup.com' => 'SketchUp',
        'gov.np' => 'Government of Nepal',
        'nrb.org.np' => 'Nepal Rastra Bank',
        'ican.org.np' => 'ICAN',
        'gov' => 'Government site',
        'gov.uk' => 'GOV.UK',
        'hbr.org' => 'Harvard Business Review',
        'mindtools.com' => 'Mind Tools',
    ];

    private const PLATFORMS = [
        'github.com' => 'github', 'linkedin.com' => 'linkedin', 'behance.net' => 'behance', 'dribbble.com' => 'dribbble',
        'kaggle.com' => 'kaggle', 'medium.com' => 'medium', 'youtube.com' => 'youtube', 'youtu.be' => 'youtube',
        'scholar.google.com' => 'scholar', 'researchgate.net' => 'scholar', 'orcid.org' => 'scholar',
        'leetcode.com' => 'leetcode', 'hackerrank.com' => 'leetcode', 'stackoverflow.com' => 'stackoverflow',
        'tryhackme.com' => 'labs', 'hackthebox.com' => 'labs', 'substack.com' => 'blog', 'wordpress.com' => 'blog',
        'blogspot.com' => 'blog', 'hashnode.dev' => 'blog', 'dev.to' => 'blog', 'artstation.com' => 'behance',
        'instagram.com' => 'social', 'x.com' => 'social', 'twitter.com' => 'social', 'tiktok.com' => 'social', 'facebook.com' => 'social',
    ];

    public const PLATFORM_LABELS = [
        'github' => 'GitHub', 'linkedin' => 'LinkedIn', 'portfolio' => 'Portfolio website', 'website' => 'Website', 'behance' => 'Behance / ArtStation',
        'dribbble' => 'Dribbble', 'kaggle' => 'Kaggle', 'medium' => 'Medium', 'youtube' => 'YouTube', 'scholar' => 'Google Scholar / ResearchGate',
        'leetcode' => 'LeetCode / HackerRank', 'stackoverflow' => 'Stack Overflow', 'labs' => 'TryHackMe / Hack The Box', 'blog' => 'Blog',
        'social' => 'Social media',
    ];

    public static function host(string $url): string
    {
        return strtolower(rtrim((string) parse_url($url, PHP_URL_HOST), '.'));
    }

    private static function hostMatches(string $host, string $suffix): bool
    {
        return $host === $suffix || str_ends_with($host, '.' . $suffix);
    }

    /** Label of the trusted site, or null if the AI may not link there. */
    public static function trusted(string $url): ?string
    {
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = self::host($url);
        if ($host === '' || strlen($url) > 400 || parse_url($url, PHP_URL_USER) !== null) {
            return null;
        }
        foreach (self::testHosts() as $h) {
            if ($host === $h && in_array($scheme, ['http', 'https'], true)) {
                return 'Test site';
            }
        }
        if ($scheme !== 'https' || parse_url($url, PHP_URL_PORT) !== null) {
            return null;
        }
        foreach (self::TRUSTED as $suffix => $label) {
            if (self::hostMatches($host, $suffix)) {
                return $label;
            }
        }
        return null;
    }

    /** Hosts allowed over plain http for automated tests only (never set on a live site). */
    private static function testHosts(): array
    {
        $v = trim((string) env('LINK_TEST_HOSTS', ''));
        return $v === '' ? [] : array_map('trim', explode(',', $v));
    }

    public static function platform(string $url): string
    {
        $host = self::host($url);
        foreach (self::PLATFORMS as $suffix => $p) {
            if (self::hostMatches($host, $suffix)) {
                return $p;
            }
        }
        return 'website';
    }

    /** A user-supplied profile link: https URL, no credentials/ports, sane length. Returns cleaned URL or null. */
    public static function cleanUserUrl(string $url): ?string
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }
        if (!preg_match('#^[a-z][a-z0-9+.-]*://#i', $url)) {
            $url = 'https://' . $url;
        }
        $p = parse_url($url);
        if (!$p || !in_array(strtolower($p['scheme'] ?? ''), ['https', 'http'], true) || empty($p['host']) || isset($p['user']) || isset($p['pass']) || strlen($url) > 300) {
            return null;
        }
        if (in_array(strtolower($p['host']), self::testHosts(), true)) {
            return $url; // automated tests only
        }
        if (isset($p['port']) || !preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/i', $p['host'])) {
            return null;
        }
        return preg_replace('#^http://#i', 'https://', $url);
    }

    /**
     * Which of these links are alive? Returns [url => bool]. Results are cached for 7 days
     * (dead links for 1 day). Runs up to 8 requests in parallel with short timeouts.
     */
    public static function check(array $urls): array
    {
        $urls = array_values(array_unique(array_filter($urls, static fn ($u) => is_string($u) && self::trusted($u) !== null)));
        $result = [];
        $todo = [];
        foreach ($urls as $u) {
            $row = DB::one('SELECT status FROM http_cache WHERE ckey = ? AND expires_at > ?', [self::key($u), now_utc()]);
            if ($row) {
                $result[$u] = (int) $row['status'] === 200;
            } else {
                $todo[] = $u;
            }
        }
        foreach (array_chunk($todo, 8) as $batch) {
            $mh = curl_multi_init();
            $handles = [];
            foreach ($batch as $u) {
                $probe = self::isYouTubeVideo($u) ? 'https://www.youtube.com/oembed?format=json&url=' . rawurlencode($u) : $u;
                $ch = curl_init($probe);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_MAXREDIRS => 4,
                    CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
                    CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
                    CURLOPT_CONNECTTIMEOUT => 5,
                    CURLOPT_TIMEOUT => 9,
                    CURLOPT_RANGE => '0-4095',
                    CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; AICareerGuide link check; +' . app_url() . ')',
                    CURLOPT_HTTPHEADER => ['Accept: text/html,application/json;q=0.9,*/*;q=0.5'],
                ]);
                curl_multi_add_handle($mh, $ch);
                $handles[$u] = $ch;
            }
            do {
                $status = curl_multi_exec($mh, $running);
                if ($running) {
                    curl_multi_select($mh, 1.0);
                }
            } while ($running && $status === CURLM_OK);
            foreach ($handles as $u => $ch) {
                $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
                $final = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
                $alive = ($code >= 200 && $code < 300) || $code === 206;
                // Redirected off to a login page or a different, untrusted site = not usable for a free learner.
                if ($alive && $final !== '' && !self::isYouTubeVideo($u) && (self::trusted($final) === null || preg_match('#/(login|signin|sign-in|auth)\b#i', (string) parse_url($final, PHP_URL_PATH)))) {
                    $alive = false;
                }
                // Blocked by bot protection: we cannot tell, so do not call a good link dead for long.
                $unknown = in_array($code, [0, 403, 429, 503], true);
                DB::run(
                    'REPLACE INTO http_cache (ckey, status, body, expires_at) VALUES (?, ?, ?, ?)',
                    [self::key($u), $alive ? 200 : ($code ?: 599), '', gmdate('Y-m-d H:i:s', time() + ($alive ? 7 * 86400 : ($unknown ? 3600 : 86400)))]
                );
                $result[$u] = $alive;
                curl_multi_remove_handle($mh, $ch);
                curl_close($ch);
            }
            curl_multi_close($mh);
        }
        return $result;
    }

    private static function isYouTubeVideo(string $url): bool
    {
        $host = self::host($url);
        return ($host === 'youtu.be' || self::hostMatches($host, 'youtube.com')) && preg_match('#(watch\?v=|youtu\.be/|/shorts/|/embed/)#', $url);
    }

    private static function key(string $url): string
    {
        return hash('sha256', 'linkcheck|' . $url);
    }

    /** Is this IP address one the public internet can reach (not private, loopback, link-local, reserved)? */
    public static function publicIp(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false
            && !str_starts_with($ip, '100.64.') && !preg_match('/^(0\.|169\.254\.|127\.)/', $ip);
    }

    /**
     * Read a public web page (portfolio etc.). Each hop is resolved and checked first, and cURL is
     * pinned to that checked address, so DNS tricks cannot reach internal services.
     * Returns null when the page cannot be read safely.
     *
     * @return array{url:string,status:int,title:string,description:string,text:string,hosts:array}|null
     */
    public static function fetchPage(string $url, int $maxBytes = 600000): ?array
    {
        $allowPrivate = env_bool('SAFE_FETCH_ALLOW_PRIVATE'); // automated tests only
        for ($hop = 0; $hop < 4; $hop++) {
            $p = parse_url($url);
            $scheme = strtolower($p['scheme'] ?? '');
            $host = strtolower($p['host'] ?? '');
            if (!in_array($scheme, ['http', 'https'], true) || $host === '' || isset($p['user'])) {
                return null;
            }
            $port = (int) ($p['port'] ?? ($scheme === 'https' ? 443 : 80));
            if (!$allowPrivate && !in_array($port, [80, 443], true)) {
                return null;
            }
            $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : (gethostbynamel($host)[0] ?? null);
            if ($ip === null || (!$allowPrivate && !self::publicIp($ip))) {
                return null;
            }
            $body = '';
            $headers = [];
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RESOLVE => ["$host:$port:$ip"],
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 8,
                CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; AICareerGuide profile reader; +' . app_url() . ')',
                CURLOPT_HTTPHEADER => ['Accept: text/html,text/plain;q=0.9', 'Accept-Language: en'],
                CURLOPT_ENCODING => '',
                CURLOPT_HEADERFUNCTION => static function ($ch, string $line) use (&$headers): int {
                    $parts = explode(':', $line, 2);
                    if (count($parts) === 2) {
                        $headers[strtolower(trim($parts[0]))] = trim($parts[1]);
                    }
                    return strlen($line);
                },
                CURLOPT_WRITEFUNCTION => static function ($ch, string $chunk) use (&$body, $maxBytes): int {
                    $body .= $chunk;
                    return strlen($body) > $maxBytes ? 0 : strlen($chunk); // stop huge pages
                },
            ]);
            curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            curl_close($ch);
            if ($code >= 300 && $code < 400 && !empty($headers['location'])) {
                $url = self::resolve($url, $headers['location']);
                continue;
            }
            if ($code < 200 || $code >= 300 || $body === '') {
                return ['url' => $url, 'status' => $code, 'title' => '', 'description' => '', 'text' => '', 'hosts' => []];
            }
            $type = strtolower($headers['content-type'] ?? 'text/html');
            if (!str_contains($type, 'html') && !str_contains($type, 'text/plain')) {
                return ['url' => $url, 'status' => $code, 'title' => '', 'description' => '', 'text' => '', 'hosts' => []];
            }
            return ['url' => $url, 'status' => $code] + self::extract($body);
        }
        return null;
    }

    private static function resolve(string $base, string $loc): string
    {
        if (preg_match('#^https?://#i', $loc)) {
            return $loc;
        }
        $p = parse_url($base);
        $root = $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
        return str_starts_with($loc, '/') ? $root . $loc : $root . '/' . ltrim($loc, '/');
    }

    /** Title, meta description, readable text and linked hosts from HTML. */
    public static function extract(string $html): array
    {
        $html = mb_convert_encoding($html, 'UTF-8', 'UTF-8');
        preg_match('#<title[^>]*>(.*?)</title>#is', $html, $t);
        preg_match('#<meta[^>]+(?:name|property)=["\'](?:description|og:description)["\'][^>]*content=["\']([^"\']*)#i', $html, $d);
        if (!$d) {
            preg_match('#<meta[^>]+content=["\']([^"\']*)["\'][^>]*(?:name|property)=["\'](?:description|og:description)["\']#i', $html, $d);
        }
        preg_match_all('~href=["\']https?://([^/"\'?#:]+)~i', $html, $h);
        $text = preg_replace('#<(head|script|style|noscript|svg|template)\b[^>]*>.*?</\1>#is', ' ', $html) ?? '';
        $text = preg_replace('#<(br|p|div|li|h[1-6]|section|article|tr)\b[^>]*>#i', "\n", $text) ?? '';
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace("/[ \t\r]+/", ' ', preg_replace("/\n\s*\n+/", "\n", $text) ?? '') ?? '');
        $clean = static fn (string $s) => trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
        return [
            'title' => mb_substr($clean($t[1] ?? ''), 0, 160),
            'description' => mb_substr($clean($d[1] ?? ''), 0, 300),
            'text' => mb_substr($text, 0, 8000),
            'hosts' => array_values(array_unique(array_map('strtolower', $h[1] ?? []))),
        ];
    }
}
