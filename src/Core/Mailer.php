<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Dependency-free mailer.
 *  MAIL_DRIVER=smtp → real SMTP (STARTTLS on 587 or implicit TLS on 465, AUTH LOGIN)
 *  MAIL_DRIVER=log  → writes the message to storage/logs/mail.log (development)
 * Works with Brevo, Gmail (app password), Zoho, Mailgun SMTP, etc.
 */
final class Mailer
{
    public static function enabled(): bool
    {
        return env('MAIL_DRIVER', 'log') === 'smtp' && env('MAIL_USERNAME') !== null;
    }

    public static function send(string $to, string $subject, string $text, ?string $html = null): bool
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $subject = str_replace(["\r", "\n"], '', $subject);
        if (env('MAIL_DRIVER', 'log') !== 'smtp') {
            @file_put_contents(
                STORAGE_PATH . '/logs/mail.log',
                sprintf("==== %s\nTo: %s\nSubject: %s\n\n%s\n\n", gmdate('c'), $to, $subject, $text),
                FILE_APPEND | LOCK_EX
            );
            return true;
        }
        try {
            self::smtp($to, $subject, $text, $html);
            return true;
        } catch (\Throwable $e) {
            Logger::error('Mail send failed: ' . $e->getMessage(), ['to_domain' => substr(strrchr($to, '@') ?: '', 1)]);
            return false;
        }
    }

    private static function smtp(string $to, string $subject, string $text, ?string $html): void
    {
        $host = (string) env('MAIL_HOST');
        $port = env_int('MAIL_PORT', 587);
        $enc = strtolower((string) env('MAIL_ENCRYPTION', 'tls'));
        $from = (string) env('MAIL_FROM_ADDRESS');
        $fromName = (string) env('MAIL_FROM_NAME', app_name());

        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host]]);
        $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $fp = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            throw new RuntimeException("SMTP connect failed: $errstr");
        }
        stream_set_timeout($fp, 20);

        $read = static function () use ($fp): string {
            $data = '';
            while (($line = fgets($fp, 515)) !== false) {
                $data .= $line;
                if (isset($line[3]) && $line[3] === ' ') {
                    break;
                }
            }
            return $data;
        };
        $cmd = static function (string $c, array $ok) use ($fp, $read): string {
            fwrite($fp, $c . "\r\n");
            $resp = $read();
            if (!in_array((int) substr($resp, 0, 3), $ok, true)) {
                throw new RuntimeException('SMTP error after "' . explode(' ', $c)[0] . '": ' . trim($resp));
            }
            return $resp;
        };

        $read();
        $ehloHost = parse_url(app_url(), PHP_URL_HOST) ?: 'localhost';
        $cmd("EHLO $ehloHost", [250]);
        if ($enc === 'tls') {
            $cmd('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                throw new RuntimeException('STARTTLS failed');
            }
            $cmd("EHLO $ehloHost", [250]);
        }
        $cmd('AUTH LOGIN', [334]);
        $cmd(base64_encode((string) env('MAIL_USERNAME')), [334]);
        $cmd(base64_encode((string) env('MAIL_PASSWORD')), [235]);
        $cmd("MAIL FROM:<$from>", [250]);
        $cmd("RCPT TO:<$to>", [250, 251]);
        $cmd('DATA', [354]);

        $boundary = 'b' . bin2hex(random_bytes(12));
        $headers = [
            'Date: ' . date(DATE_RFC2822),
            'From: ' . mb_encode_mimeheader($fromName) . " <$from>",
            "To: <$to>",
            'Subject: ' . mb_encode_mimeheader($subject),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $ehloHost . '>',
            'MIME-Version: 1.0',
        ];
        if ($html !== null) {
            $headers[] = "Content-Type: multipart/alternative; boundary=\"$boundary\"";
            $body = "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($text))
                . "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($html))
                . "--$boundary--";
        } else {
            $headers[] = 'Content-Type: text/plain; charset=UTF-8';
            $headers[] = 'Content-Transfer-Encoding: base64';
            $body = chunk_split(base64_encode($text));
        }
        $cmd(implode("\r\n", $headers) . "\r\n\r\n" . $body . "\r\n.", [250]);
        $cmd('QUIT', [221]);
        fclose($fp);
    }
}
