<?php
namespace Agriva\Core;

use Exception;

class Mailer {
    /**
     * Load SMTP settings from system_settings table, falling back to env/constants.
     */
    public static function getConfig(): array {
        $cfg = [
            'host' => getenv('SMTP_HOST') ?: '',
            'port' => (int)(getenv('SMTP_PORT') ?: 587),
            'encryption' => getenv('SMTP_ENCRYPTION') ?: 'tls', // 'tls', 'ssl', or 'none'
            'username' => getenv('SMTP_USERNAME') ?: '',
            'password' => getenv('SMTP_PASSWORD') ?: '',
            'from_email' => getenv('SMTP_FROM_EMAIL') ?: '',
            'from_name' => getenv('SMTP_FROM_NAME') ?: 'AGRIVA Marketplace'
        ];

        try {
            $db = Database::getConnection();
            $rows = $db->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key LIKE 'smtp_%'")->fetchAll();
            $map = [];
            foreach ($rows as $r) {
                $map[$r['setting_key']] = trim((string)$r['setting_value']);
            }
            if (!empty($map['smtp_host'])) $cfg['host'] = $map['smtp_host'];
            if (!empty($map['smtp_port'])) $cfg['port'] = (int)$map['smtp_port'];
            if (!empty($map['smtp_encryption'])) $cfg['encryption'] = strtolower($map['smtp_encryption']);
            if (!empty($map['smtp_username'])) $cfg['username'] = $map['smtp_username'];
            if (!empty($map['smtp_password'])) $cfg['password'] = $map['smtp_password'];
            if (!empty($map['smtp_from_email'])) $cfg['from_email'] = $map['smtp_from_email'];
            if (!empty($map['smtp_from_name'])) $cfg['from_name'] = $map['smtp_from_name'];
        } catch (\Throwable $e) {
            // Fall back to env defaults
        }

        if (empty($cfg['from_email']) && !empty($cfg['username'])) {
            $cfg['from_email'] = $cfg['username'];
        }

        return $cfg;
    }

    public static function isConfigured(?array $cfg = null): bool {
        $cfg = $cfg ?? self::getConfig();
        return !empty($cfg['host']) && !empty($cfg['username']) && !empty($cfg['password']) && !empty($cfg['from_email']);
    }

    /**
     * Send an email via authenticated SMTP (STARTTLS / SSL).
     */
    public static function send(string $toEmail, string $toName, string $subject, string $htmlBody, string $textBody = ''): array {
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return ['sent' => false, 'reason' => 'Invalid recipient email address.'];
        }

        $cfg = self::getConfig();
        if (!self::isConfigured($cfg)) {
            return [
                'sent' => false,
                'configured' => false,
                'reason' => 'SMTP is not configured yet. Configure smtp_host, smtp_username, and smtp_password in Admin Dashboard -> Settings.'
            ];
        }

        $host = $cfg['host'];
        $port = (int)$cfg['port'];
        $enc = $cfg['encryption'];
        $timeout = 6;
        $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;

        $errno = 0;
        $errstr = '';
        $fp = @stream_socket_client($remote, $errno, $errstr, $timeout);
        if (!$fp) {
            return ['sent' => false, 'configured' => true, 'reason' => "SMTP connect failed: $errstr ($errno)"];
        }

        stream_set_timeout($fp, $timeout);

        try {
            self::expect($fp, 220);
            $ehloHost = $_SERVER['SERVER_NAME'] ?? 'localhost';
            self::cmd($fp, "EHLO $ehloHost", 250);

            if ($enc === 'tls') {
                self::cmd($fp, "STARTTLS", 220);
                if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new Exception('Failed to enable STARTTLS encryption.');
                }
                self::cmd($fp, "EHLO $ehloHost", 250);
            }

            self::cmd($fp, "AUTH LOGIN", 334);
            self::cmd($fp, base64_encode($cfg['username']), 334);
            self::cmd($fp, base64_encode($cfg['password']), 235);

            self::cmd($fp, "MAIL FROM:<{$cfg['from_email']}>", 250);
            self::cmd($fp, "RCPT TO:<{$toEmail}>", [250, 251]);
            self::cmd($fp, "DATA", 354);

            $boundary = 'AGRIVA_' . bin2hex(random_bytes(8));
            $plain = $textBody ?: trim(strip_tags(str_replace(['<br>', '<br/>', '</p>'], "\n", $htmlBody)));
            $fromHeader = self::encodeHeader($cfg['from_name']) . " <{$cfg['from_email']}>";
            $toHeader = ($toName ? self::encodeHeader($toName) . " " : '') . "<{$toEmail}>";

            $headers = [
                "Date: " . date('r'),
                "From: $fromHeader",
                "To: $toHeader",
                "Subject: " . self::encodeHeader($subject),
                "MIME-Version: 1.0",
                "Content-Type: multipart/alternative; boundary=\"$boundary\""
            ];

            $body = implode("\r\n", $headers) . "\r\n\r\n"
                . "--$boundary\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($plain)) . "\r\n"
                . "--$boundary\r\n"
                . "Content-Type: text/html; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($htmlBody)) . "\r\n"
                . "--$boundary--\r\n.";

            fwrite($fp, $body . "\r\n");
            self::expect($fp, 250);
            @fwrite($fp, "QUIT\r\n");
            fclose($fp);

            return ['sent' => true, 'configured' => true, 'to' => $toEmail];
        } catch (Exception $e) {
            @fclose($fp);
            return ['sent' => false, 'configured' => true, 'reason' => $e->getMessage()];
        }
    }

    /**
     * Send a login notification email to the user's registered email address.
     */
    public static function sendLoginAlert(array $user): array {
        $toEmail = trim($user['email'] ?? '');
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return ['sent' => false, 'reason' => 'No valid email on account.'];
        }

        $name = htmlspecialchars($user['full_name'] ?? 'AGRIVA Member');
        $role = htmlspecialchars($user['role_display_en'] ?? ($user['role_name'] ?? 'Member'));
        $time = date('d M Y, h:i:s A T');
        $ip = htmlspecialchars($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        $agent = htmlspecialchars(substr($_SERVER['HTTP_USER_AGENT'] ?? 'Web Browser', 0, 120));
        $appUrl = defined('APP_URL') ? APP_URL : 'http://localhost:8080';

        $subject = "New Sign-In to Your AGRIVA Account";
        $html = "
          <div style='font-family: Arial, sans-serif; max-width: 560px; margin: 0 auto; border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden;'>
            <div style='background: #0e5b42; color: #ffffff; padding: 20px 24px;'>
              <h2 style='margin: 0; font-size: 20px;'>AGRIVA Marketplace</h2>
              <p style='margin: 4px 0 0 0; font-size: 13px; color: #d1fae5;'>Account Sign-In Alert</p>
            </div>
            <div style='padding: 24px; color: #1e293b; line-height: 1.6;'>
              <p>Hello <strong>{$name}</strong>,</p>
              <p>Your AGRIVA account (<strong>{$toEmail}</strong>) was just signed in:</p>
              <table style='width: 100%; border-collapse: collapse; margin: 16px 0; background: #f8fafc; border-radius: 6px;'>
                <tr><td style='padding: 8px 12px; color: #64748b;'>Role</td><td style='padding: 8px 12px; font-weight: bold;'>{$role}</td></tr>
                <tr><td style='padding: 8px 12px; color: #64748b;'>Time</td><td style='padding: 8px 12px;'>{$time}</td></tr>
                <tr><td style='padding: 8px 12px; color: #64748b;'>IP Address</td><td style='padding: 8px 12px;'>{$ip}</td></tr>
                <tr><td style='padding: 8px 12px; color: #64748b;'>Device</td><td style='padding: 8px 12px; font-size: 12px;'>{$agent}</td></tr>
              </table>
              <p style='font-size: 13px; color: #64748b;'>If this was you, no action is needed. If you did not sign in, please contact AGRIVA support immediately.</p>
              <a href='{$appUrl}' style='display: inline-block; margin-top: 8px; padding: 10px 18px; background: #0e5b42; color: #ffffff; text-decoration: none; border-radius: 6px; font-weight: bold;'>Open AGRIVA</a>
            </div>
          </div>
        ";

        $res = self::send($toEmail, $user['full_name'] ?? '', $subject, $html);

        Auth::logAudit(
            (int)($user['id'] ?? 0),
            !empty($res['sent']) ? 'LOGIN_EMAIL_SENT' : 'LOGIN_EMAIL_SKIPPED',
            'users',
            (int)($user['id'] ?? 0),
            ['to' => $toEmail, 'sent' => !empty($res['sent']), 'reason' => $res['reason'] ?? 'ok']
        );

        return $res;
    }

    private static function cmd($fp, string $command, int|array $expectedCodes): string {
        fwrite($fp, $command . "\r\n");
        return self::expect($fp, $expectedCodes);
    }

    private static function expect($fp, int|array $expectedCodes): string {
        $expected = (array)$expectedCodes;
        $response = '';
        while (($line = fgets($fp, 515)) !== false) {
            $response .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        $code = (int)substr($response, 0, 3);
        if (!in_array($code, $expected, true)) {
            throw new Exception("SMTP unexpected response ($code): " . trim($response));
        }
        return $response;
    }

    private static function encodeHeader(string $value): string {
        return '=?UTF-8?B?' . base64_encode($value) . '?=';
    }
}
