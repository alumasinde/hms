<?php
// core/Mailer.php - minimal SMTP client, no external dependencies.
//
// Configuration: Control > Facility settings (smtp_host, smtp_port,
// smtp_user, smtp_pass) with the same SMTP_* env names as fallbacks.
// Port 465 = ssl, 587 = starttls, 25 = plain.
//
// Every attempt is written to message_log with channel 'email'.

class Mailer
{
    private static function cfg($key, $default = null)
    {
        $v = setting(strtolower($key), '');
        return $v !== '' ? $v : Env::get($key, $default);
    }

    public static function send($to, $subject, $body, $orgId = null)
    {
        $pdo = Database::getInstance();
        $pdo->prepare(
            "INSERT INTO message_log (organization_id, channel, recipient, subject, body, status, provider)
             VALUES (:o, 'email', :r, :s, :b, 'queued', 'smtp')"
        )->execute([
            'o' => $orgId, 'r' => $to, 's' => $subject,
            'b' => substr($body, 0, 1600),
        ]);
        $logId = (int)$pdo->lastInsertId();

        try {
            self::deliver($to, $subject, $body);
            $pdo->prepare("UPDATE message_log SET status = 'sent', sent_at = NOW() WHERE id = :id")
                ->execute(['id' => $logId]);
        } catch (Throwable $e) {
            $pdo->prepare("UPDATE message_log SET status = 'failed', error = :e WHERE id = :id")
                ->execute(['e' => substr($e->getMessage(), 0, 500), 'id' => $logId]);
            error_log("Email to {$to} failed: " . $e->getMessage());
        }
        return $logId;
    }

    private static function deliver($to, $subject, $body)
    {
        $host = self::cfg('SMTP_HOST');
        if (!$host) {
            throw new RuntimeException('SMTP not configured');
        }
        $port = (int)self::cfg('SMTP_PORT', '587');
        $secure = strtolower(self::cfg('SMTP_SECURE', $port === 465 ? 'ssl' : ($port === 25 ? 'none' : 'tls')));
        $from = self::cfg('SMTP_FROM', 'no-reply@hospital.local');
        $fromName = self::cfg('SMTP_FROM_NAME', setting('facility_name', 'Hospital'));

        $remote = ($secure === 'ssl' ? 'ssl://' : '') . $host;
        $fp = @fsockopen($remote, $port, $errno, $errstr, 15);
        if (!$fp) {
            throw new RuntimeException("SMTP connect failed: $errstr ($errno)");
        }
        stream_set_timeout($fp, 15);

        try {
            self::expect($fp, 220);
            self::cmd($fp, 'EHLO ' . ($_SERVER['SERVER_NAME'] ?? 'hms.local'), 250);

            if ($secure === 'tls') {
                self::cmd($fp, 'STARTTLS', 220);
                if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('STARTTLS negotiation failed');
                }
                self::cmd($fp, 'EHLO ' . ($_SERVER['SERVER_NAME'] ?? 'hms.local'), 250);
            }

            $user = self::cfg('SMTP_USER');
            $pass = self::cfg('SMTP_PASS');
            if ($user) {
                self::cmd($fp, 'AUTH LOGIN', 334);
                self::cmd($fp, base64_encode($user), 334);
                self::cmd($fp, base64_encode($pass), 235);
            }

            self::cmd($fp, "MAIL FROM:<{$from}>", 250);
            self::cmd($fp, "RCPT TO:<{$to}>", [250, 251]);
            self::cmd($fp, 'DATA', 354);

            $headers = implode("\r\n", [
                'From: ' . self::headerName($fromName) . " <{$from}>",
                "To: <{$to}>",
                'Subject: ' . self::headerName($subject),
                'MIME-Version: 1.0',
                'Content-Type: text/plain; charset=utf-8',
                'Date: ' . date(DATE_RFC2822),
                'Message-ID: <' . bin2hex(random_bytes(8)) . '@hms>',
            ]);
            // Dot-stuff lines per RFC 5321
            $data = preg_replace('/\r\n\./', "\r\n..", $headers . "\r\n\r\n" . $body);
            self::cmd($fp, $data . "\r\n.", 250);
            self::cmd($fp, 'QUIT', 221);
        } finally {
            fclose($fp);
        }
    }

    private static function headerName($s)
    {
        return preg_replace('/[^\x20-\x7E]/', '', (string)$s) ?: 'HIMS';
    }

    private static function cmd($fp, $cmd, $expect)
    {
        fwrite($fp, $cmd . "\r\n");
        return self::expect($fp, $expect);
    }

    private static function expect($fp, $codes)
    {
        $codes = (array)$codes;
        // Read multi-line SMTP replies ("250-..." lines then "250 ...")
        $line = '';
        do {
            $chunk = fgets($fp, 512);
            if ($chunk === false) {
                throw new RuntimeException('SMTP read failed');
            }
            $line .= $chunk;
        } while (isset($chunk[3]) && $chunk[3] === '-');

        $code = (int)substr($line, 0, 3);
        if (!in_array($code, $codes, true)) {
            throw new RuntimeException("SMTP error: " . trim($line));
        }
        return $line;
    }
}
