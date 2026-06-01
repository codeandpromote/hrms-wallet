<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Minimal SMTP mailer. No Composer dependency, suitable for Hostinger
 * shared hosting where PHP's mail() is unreliable. Speaks plain SMTP
 * over a stream socket with STARTTLS.
 */
final class Mailer
{
    public static function send(string $to, string $subject, string $htmlBody, string $textBody = ''): bool
    {
        $host = Env::get('MAIL_HOST', '');
        $port = (int) Env::get('MAIL_PORT', '587');
        $user = Env::get('MAIL_USER', '');
        $pass = Env::get('MAIL_PASS', '');
        $from = Env::get('MAIL_FROM', 'noreply@example.com');
        $fromName = Env::get('MAIL_FROM_NAME', 'Wallet');

        if ($host === '' || $user === '') {
            error_log('[mail] SMTP not configured; skipping send to ' . $to);
            return false;
        }

        if ($textBody === '') {
            $textBody = trim(strip_tags($htmlBody));
        }

        try {
            $fp = @stream_socket_client("tcp://{$host}:{$port}", $errno, $errstr, 15);
            if (!$fp) throw new \RuntimeException("SMTP connect failed: {$errstr}");
            stream_set_timeout($fp, 15);

            $read = function () use ($fp): string {
                $data = '';
                while ($line = fgets($fp, 1024)) {
                    $data .= $line;
                    if (isset($line[3]) && $line[3] === ' ') break;
                }
                return $data;
            };
            $write = function (string $cmd) use ($fp): void { fwrite($fp, $cmd . "\r\n"); };

            $read();
            $write('EHLO ' . ($_SERVER['HTTP_HOST'] ?? 'localhost')); $read();
            $write('STARTTLS'); $read();
            stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            $write('EHLO ' . ($_SERVER['HTTP_HOST'] ?? 'localhost')); $read();
            $write('AUTH LOGIN'); $read();
            $write(base64_encode($user)); $read();
            $write(base64_encode($pass)); $read();
            $write('MAIL FROM:<' . $from . '>'); $read();
            $write('RCPT TO:<' . $to . '>'); $read();
            $write('DATA'); $read();

            $boundary = 'b_' . bin2hex(random_bytes(8));
            $headers = [
                'From: ' . self::encodeHeader($fromName) . ' <' . $from . '>',
                'To: <' . $to . '>',
                'Subject: ' . self::encodeHeader($subject),
                'MIME-Version: 1.0',
                'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
                'Date: ' . date('r'),
            ];
            $body  = implode("\r\n", $headers) . "\r\n\r\n";
            $body .= "--{$boundary}\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n" . $textBody . "\r\n";
            $body .= "--{$boundary}\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n" . $htmlBody . "\r\n";
            $body .= "--{$boundary}--\r\n.";

            $write($body); $read();
            $write('QUIT'); $read();
            fclose($fp);
            return true;
        } catch (\Throwable $e) {
            error_log('[mail] send failed: ' . $e->getMessage());
            return false;
        }
    }

    private static function encodeHeader(string $value): string
    {
        return '=?UTF-8?B?' . base64_encode($value) . '?=';
    }
}
