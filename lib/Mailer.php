<?php
/**
 * DreamSheets - Authenticated SMTP Mailer (BigRock cPanel / Standard SMTP)
 * Includes strict per-type rate limiting (default: max 3 forgot_password & 3 order_confirmation emails)
 * to protect your hosting email quota against spammers.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

class Mailer {
    /**
     * Check if sending this email type is within the allowed limit (default: 3 per 24h).
     */
    public static function canSend(string $type, string $recipientEmail, int $maxLimit = 3, int $windowSeconds = 86400): bool {
        $max = (int)env('EMAIL_RATE_LIMIT_MAX', $maxLimit);
        $win = (int)env('EMAIL_RATE_LIMIT_WINDOW', $windowSeconds);
        $ip = function_exists('get_client_ip') ? get_client_ip() : ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        $email = strtolower(trim($recipientEmail));

        try {
            $db = Database::getConnection();
            if (!$db) {
                return true;
            }
            $cutoff = date('Y-m-d H:i:s', time() - $win);
            $stmt = $db->prepare("
                SELECT COUNT(*) FROM email_rate_limits
                WHERE email_type = :type
                  AND (recipient_email = :email OR ip_address = :ip)
                  AND sent_at >= :cutoff
            ");
            $stmt->execute([
                ':type'   => $type,
                ':email'  => $email,
                ':ip'     => $ip,
                ':cutoff' => $cutoff,
            ]);
            $count = (int)$stmt->fetchColumn();
            return $count < $max;
        } catch (\Throwable $e) {
            return true;
        }
    }

    public static function recordSent(string $type, string $recipientEmail): void {
        $ip = function_exists('get_client_ip') ? get_client_ip() : ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        $email = strtolower(trim($recipientEmail));
        try {
            $db = Database::getConnection();
            if (!$db) return;
            $stmt = $db->prepare("
                INSERT INTO email_rate_limits (id, email_type, recipient_email, ip_address, sent_at)
                VALUES (:id, :type, :email, :ip, :at)
            ");
            $stmt->execute([
                ':id'    => bin2hex(random_bytes(16)),
                ':type'  => $type,
                ':email' => $email,
                ':ip'    => $ip,
                ':at'    => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            error_log('[DreamSheets Mailer] Rate limit log error: ' . $e->getMessage());
        }
    }

    public static function sendPasswordReset(string $toEmail, string $resetUrl): bool {
        if (!self::canSend('forgot_password', $toEmail, 3, 86400)) {
            error_log('[DreamSheets Mailer] Rate limit (3) reached for forgot_password -> ' . $toEmail);
            return false;
        }
        $subject = 'Reset Your DreamSheets Password';
        $body = "<div style='font-family:sans-serif;max-width:560px;margin:auto;padding:24px;border:1px solid #e8e2d9;border-radius:12px;'>"
              . "<h2 style='color:#1B3B2B;margin-top:0;'>DreamSheets Password Reset</h2>"
              . "<p>We received a request to reset your password. This link expires in <strong>30 minutes</strong> and can only be used once:</p>"
              . "<p style='margin:24px 0;'><a href='" . htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8') . "' style='background:#1B3B2B;color:#fff;padding:12px 24px;border-radius:999px;text-decoration:none;font-weight:600;'>Reset Password</a></p>"
              . "<p style='color:#666;font-size:13px;'>If you did not request this, you can safely ignore this email.</p>"
              . "</div>";

        $sent = self::sendSmtp($toEmail, $subject, $body);
        self::recordSent('forgot_password', $toEmail);
        return $sent;
    }

    public static function sendOrderConfirmation(array $order): bool {
        $toEmail = trim($order['customer']['email'] ?? '');
        if (empty($toEmail) || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        if (!self::canSend('order_confirmation', $toEmail, 3, 86400)) {
            error_log('[DreamSheets Mailer] Rate limit (3) reached for order_confirmation -> ' . $toEmail);
            return false;
        }

        $orderId = htmlspecialchars($order['id'] ?? '', ENT_QUOTES, 'UTF-8');
        $name = htmlspecialchars($order['customer']['firstName'] ?? 'Customer', ENT_QUOTES, 'UTF-8');
        $total = number_format((float)($order['pricing']['totalAmount'] ?? 0), 2);
        $payLabel = htmlspecialchars($order['paymentMethodLabel'] ?? 'COD', ENT_QUOTES, 'UTF-8');
        $est = htmlspecialchars($order['deliveryEstimate'] ?? '', ENT_QUOTES, 'UTF-8');

        $subject = "Order Confirmed: #{$orderId} | DreamSheets";
        $body = "<div style='font-family:sans-serif;max-width:580px;margin:auto;padding:24px;border:1px solid #e8e2d9;border-radius:12px;'>"
              . "<h2 style='color:#1B3B2B;margin-top:0;'>Thank you for your order, {$name}!</h2>"
              . "<p>Your DreamSheets order <strong>#{$orderId}</strong> has been confirmed.</p>"
              . "<p><strong>Total Amount:</strong> ₹{$total}<br>"
              . "<strong>Payment:</strong> {$payLabel}<br>"
              . "<strong>Estimated Delivery:</strong> {$est}</p>"
              . "<p style='color:#666;font-size:13px;'>Thank you for shopping with DreamSheets.</p>"
              . "</div>";

        $sent = self::sendSmtp($toEmail, $subject, $body);
        self::recordSent('order_confirmation', $toEmail);
        return $sent;
    }

    /**
     * Send HTML email via authenticated SMTP (SSL 465 / STARTTLS 587).
     * If SMTP_HOST is not yet configured in .env, logs safely to data/logs/mail_outbox.log.
     */
    private static function sendSmtp(string $to, string $subject, string $htmlBody): bool {
        $to = preg_replace('/[\r\n]+/', '', trim($to));
        $subject = preg_replace('/[\r\n]+/', '', trim($subject));
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $host = trim((string)env('SMTP_HOST', ''));
        $port = (int)env('SMTP_PORT', 465);
        $user = trim((string)env('SMTP_USER', ''));
        $pass = (string)env('SMTP_PASS', '');
        $fromEmail = trim((string)env('SMTP_FROM_EMAIL', $user ?: 'noreply@dreamsheets.in'));
        $fromName = preg_replace('/[\r\n]+/', '', (string)env('SMTP_FROM_NAME', 'DreamSheets'));

        if (empty($host) || empty($user) || empty($pass)) {
            $logFile = dirname(__DIR__) . '/data/logs/mail_outbox.log';
            @file_put_contents(
                $logFile,
                '[' . date('Y-m-d H:i:s') . "] [SMTP NOT CONFIGURED] To: {$to} | Subject: {$subject}\n",
                FILE_APPEND
            );
            return true;
        }

        $remote = ($port === 465 ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
        $fp = @stream_socket_client($remote, $errno, $errstr, 12, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            error_log("[DreamSheets Mailer] SMTP connect failed ({$host}:{$port}): {$errstr}");
            return false;
        }

        $read = function() use ($fp) {
            $data = '';
            while ($line = fgets($fp, 515)) {
                $data .= $line;
                if (isset($line[3]) && $line[3] === ' ') break;
            }
            return $data;
        };
        $cmd = function(string $command) use ($fp, $read) {
            fwrite($fp, $command . "\r\n");
            return $read();
        };

        $read(); // banner
        $ehloHost = preg_replace('/[^a-zA-Z0-9\.\-]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
        $cmd("EHLO " . ($ehloHost ?: 'localhost'));

        if ($port === 587) {
            $cmd("STARTTLS");
            @stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            $cmd("EHLO " . ($ehloHost ?: 'localhost'));
        }

        $cmd("AUTH LOGIN");
        $cmd(base64_encode($user));
        $authResp = $cmd(base64_encode($pass));
        if (strpos($authResp, '235') !== 0) {
            error_log("[DreamSheets Mailer] SMTP Auth failed for {$user}");
            fclose($fp);
            return false;
        }

        $cmd("MAIL FROM:<{$fromEmail}>");
        $cmd("RCPT TO:<{$to}>");
        $cmd("DATA");

        $headers  = "From: {$fromName} <{$fromEmail}>\r\n"
                  . "To: <{$to}>\r\n"
                  . "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n"
                  . "MIME-Version: 1.0\r\n"
                  . "Content-Type: text/html; charset=UTF-8\r\n";

        fwrite($fp, $headers . "\r\n" . $htmlBody . "\r\n.\r\n");
        $dataResp = $read();
        $cmd("QUIT");
        fclose($fp);

        return strpos($dataResp, '250') === 0;
    }
}
