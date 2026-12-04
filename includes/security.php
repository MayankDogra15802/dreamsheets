<?php
/**
 * DreamSheets - Central Security Architecture
 * Handles:
 * - Error hiding & secure file logging
 * - Hardened PHP session configuration (HttpOnly, SameSite, Strict Mode, Idle Timeout, Fingerprinting)
 * - HTTP Security Headers (CSP, HSTS, X-Content-Type-Options, frame-ancestors, Referrer-Policy)
 * - CSRF token generation & enforcement
 * - Brute-force rate limiting & account lockout
 * - Login & Admin Audit logging
 * - Role-Based Access Control (Owner > Admin > Staff)
 * - Optional TOTP 2FA verification
 * - Payment HMAC SHA-256 signature generation & verification
 * - Google OAuth 2.0 configuration helpers
 */

if (!defined('DS_SECURITY_LOADED')) {
    define('DS_SECURITY_LOADED', true);
}

// 1. Suppress PHP error disclosure to visitors; log safely to disk
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
@ini_set('expose_php', '0');

$logDir = dirname(__DIR__) . '/data/logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0750, true);
}
@ini_set('error_log', $logDir . '/php_errors.log');

// 2. HTTPS detection & Security Headers
function ds_is_https(): bool {
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    if (($_SERVER['SERVER_PORT'] ?? null) == 443) {
        return true;
    }
    if (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') {
        return true;
    }
    return false;
}

function send_security_headers(): void {
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }

    // Enforce HTTPS in production if configured
    $isProd = (defined('ENVIRONMENT') && ENVIRONMENT === 'production');
    if ($isProd && !ds_is_https() && !empty($_SERVER['HTTP_HOST'])) {
        $host = preg_replace('/[^a-zA-Z0-9\.\-:]/', '', $_SERVER['HTTP_HOST']);
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        header('Location: https://' . $host . $uri, true, 301);
        exit;
    }

    if (ds_is_https()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
    }

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header_remove('X-Powered-By');

    // Content Security Policy allowing Shopify CDN images, Google Fonts/OAuth, inline scripts/styles currently used by storefront
    $csp = "default-src 'self'; "
         . "script-src 'self' 'unsafe-inline' https://accounts.google.com https://apis.google.com https://checkout.razorpay.com; "
         . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
         . "font-src 'self' https://fonts.gstatic.com data:; "
         . "img-src 'self' data: https://*.razorpay.com https://*.googleusercontent.com https://lh3.googleusercontent.com; "
         . "connect-src 'self' https://oauth2.googleapis.com https://www.googleapis.com https://api.razorpay.com https://checkout.razorpay.com https://lumberjack.razorpay.com; "
         . "frame-src https://accounts.google.com https://api.razorpay.com https://checkout.razorpay.com; "
         . "frame-ancestors 'none'; "
         . "base-uri 'self'; "
         . "form-action 'self' https://accounts.google.com https://api.razorpay.com;";
    header('Content-Security-Policy: ' . $csp);
}

// 3. Hardened Session Initialization
function init_secure_session(): void {
    if (PHP_SAPI === 'cli') {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        return;
    }

    if (session_status() === PHP_SESSION_NONE) {
        $isHttps = ds_is_https();
        @ini_set('session.use_strict_mode', '1');
        @ini_set('session.use_only_cookies', '1');
        @ini_set('session.cookie_httponly', '1');
        @ini_set('session.cookie_samesite', 'Lax');
        @ini_set('session.gc_maxlifetime', '1800');

        session_name('DS_SESSID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    // Idle session timeout (30 minutes)
    $now = time();
    $idleLimit = 1800;
    if (!empty($_SESSION['last_activity']) && ($now - (int)$_SESSION['last_activity']) > $idleLimit) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        session_start();
        session_regenerate_id(true);
    }
    $_SESSION['last_activity'] = $now;

    // Bind session to User-Agent hash to mitigate session hijacking
    $uaHash = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
    if (empty($_SESSION['ua_fingerprint'])) {
        $_SESSION['ua_fingerprint'] = $uaHash;
    } elseif (!hash_equals($_SESSION['ua_fingerprint'], $uaHash)) {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['ua_fingerprint'] = $uaHash;
        $_SESSION['last_activity'] = $now;
    }
}

// 4. CSRF Helpers
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function require_csrf_post(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!verify_csrf_token($token)) {
            http_response_code(403);
            die('Security Error: Invalid or missing CSRF token. Please refresh the page and try again.');
        }
    }
}

function verify_api_csrf(array $input = []): bool {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $input['csrf_token'] ?? $_POST['csrf_token'] ?? '';
    return verify_csrf_token($token);
}

// 5. Client IP & Sanitization
function get_client_ip(): string {
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

function sanitize_text(?string $val, int $maxLen = 255): string {
    $clean = trim(strip_tags((string)$val));
    if (function_exists('mb_substr')) {
        return mb_substr($clean, 0, $maxLen, 'UTF-8');
    }
    return substr($clean, 0, $maxLen);
}

// 6. Rate Limiting & Brute Force Lockout (DB-backed)
function check_login_rate_limit(string $identifier, int $maxAttempts = 5, int $windowSeconds = 900): array {
    $ip = get_client_ip();
    try {
        $db = Database::getConnection();
        if (!$db) {
            return ['allowed' => true, 'remaining' => $maxAttempts, 'retry_after' => 0];
        }
        $cutoff = date('Y-m-d H:i:s', time() - $windowSeconds);
        $stmt = $db->prepare("
            SELECT COUNT(*) as fail_count, MAX(attempted_at) as last_fail
            FROM login_attempts
            WHERE (ip_address = :ip OR email = :email)
              AND success = 0
              AND attempted_at >= :cutoff
        ");
        $stmt->execute([
            ':ip' => $ip,
            ':email' => strtolower(trim($identifier)),
            ':cutoff' => $cutoff
        ]);
        $row = $stmt->fetch();
        $fails = (int)($row['fail_count'] ?? 0);
        if ($fails >= $maxAttempts) {
            $lastFailTs = strtotime($row['last_fail'] ?? 'now');
            $retryAfter = max(1, ($lastFailTs + $windowSeconds) - time());
            return ['allowed' => false, 'remaining' => 0, 'retry_after' => $retryAfter];
        }
        return ['allowed' => true, 'remaining' => $maxAttempts - $fails, 'retry_after' => 0];
    } catch (\Throwable $e) {
        return ['allowed' => true, 'remaining' => $maxAttempts, 'retry_after' => 0];
    }
}

function record_login_attempt(string $identifier, bool $success, string $userType = 'admin'): void {
    $ip = get_client_ip();
    $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? 'unknown', 0, 250);
    $email = strtolower(trim($identifier));
    try {
        $db = Database::getConnection();
        if (!$db) return;

        $stmt = $db->prepare("
            INSERT INTO login_attempts (id, ip_address, email, attempted_at, success)
            VALUES (:id, :ip, :email, :at, :success)
        ");
        $stmt->execute([
            ':id' => bin2hex(random_bytes(16)),
            ':ip' => $ip,
            ':email' => $email,
            ':at' => date('Y-m-d H:i:s'),
            ':success' => $success ? 1 : 0
        ]);

        // Clear failed attempts on successful login
        if ($success) {
            $clr = $db->prepare("DELETE FROM login_attempts WHERE (ip_address = :ip OR email = :email) AND success = 0");
            $clr->execute([':ip' => $ip, ':email' => $email]);
        }

        // Write to login_logs
        $log = $db->prepare("
            INSERT INTO login_logs (id, user_type, email, ip_address, user_agent, status, created_at)
            VALUES (:id, :utype, :email, :ip, :ua, :status, :at)
        ");
        $log->execute([
            ':id' => bin2hex(random_bytes(16)),
            ':utype' => $userType,
            ':email' => $email,
            ':ip' => $ip,
            ':ua' => $ua,
            ':status' => $success ? 'SUCCESS' : 'FAILED',
            ':at' => date('Y-m-d H:i:s')
        ]);
    } catch (\Throwable $e) {
        error_log('[DreamSheets Security] Login log error: ' . $e->getMessage());
    }
}

// 7. Admin Audit Logging
function log_admin_audit(string $action, string $target = '', string $details = ''): void {
    $email = $_SESSION['admin_email'] ?? 'system';
    $role = $_SESSION['admin_role'] ?? 'unknown';
    $ip = get_client_ip();
    try {
        $db = Database::getConnection();
        if (!$db) return;
        $stmt = $db->prepare("
            INSERT INTO audit_logs (id, admin_email, admin_role, action, target, details, ip_address, created_at)
            VALUES (:id, :email, :role, :action, :target, :details, :ip, :at)
        ");
        $stmt->execute([
            ':id' => bin2hex(random_bytes(16)),
            ':email' => $email,
            ':role' => $role,
            ':action' => $action,
            ':target' => $target,
            ':details' => $details,
            ':ip' => $ip,
            ':at' => date('Y-m-d H:i:s')
        ]);
    } catch (\Throwable $e) {
        error_log('[DreamSheets Audit] Error: ' . $e->getMessage());
    }
}

// 8. Admin Session & RBAC Guard
function admin_role_rank(string $role): int {
    $map = ['staff' => 1, 'admin' => 2, 'owner' => 3];
    return $map[strtolower($role)] ?? 0;
}

function get_admin_login_url(): string {
    return defined('ADMIN_PORTAL_PATH') ? ADMIN_PORTAL_PATH . '/login' : '/ds-control-9x4k/login';
}

function get_admin_home_url(): string {
    return defined('ADMIN_PORTAL_PATH') ? ADMIN_PORTAL_PATH : '/ds-control-9x4k';
}

function require_admin_auth(string $minRole = 'staff'): void {
    $isLoggedIn = !empty($_SESSION['admin_logged_in']) && !empty($_SESSION['admin_email']);
    if (!$isLoggedIn) {
        header('Location: ' . get_admin_login_url());
        exit;
    }

    // Separate admin idle timeout (20 min)
    $now = time();
    if (!empty($_SESSION['admin_last_activity']) && ($now - (int)$_SESSION['admin_last_activity']) > 1200) {
        destroy_admin_session();
        header('Location: ' . get_admin_login_url() . '?expired=1');
        exit;
    }
    $_SESSION['admin_last_activity'] = $now;

    $role = $_SESSION['admin_role'] ?? 'staff';
    if (admin_role_rank($role) < admin_role_rank($minRole)) {
        http_response_code(403);
        die('Access Denied: Insufficient role privileges (' . htmlspecialchars($minRole) . ' required).');
    }
}

function destroy_admin_session(): void {
    unset(
        $_SESSION['admin_logged_in'],
        $_SESSION['admin_email'],
        $_SESSION['admin_role'],
        $_SESSION['admin_name'],
        $_SESSION['admin_last_activity'],
        $_SESSION['admin_2fa_pending']
    );
    session_regenerate_id(true);
}

function destroy_customer_session(): void {
    unset(
        $_SESSION['customer_email'],
        $_SESSION['customer_name'],
        $_SESSION['customer_id'],
        $_SESSION['customer_avatar'],
        $_SESSION['auth_provider']
    );
    session_regenerate_id(true);
}

// 9. Payment HMAC SHA-256 Signing & Verification (Prevents client-side price/status tampering)
function get_payment_hmac_secret(): string {
    $secret = env('PAYMENT_HMAC_SECRET', '');
    if (empty($secret)) {
        // Derive deterministic app secret from admin token or fallback
        $secret = hash('sha256', env('SHOPIFY_ADMIN_ACCESS_TOKEN', 'ds-dev-hmac-key-2026') . '|dreamsheets-pay');
    }
    return $secret;
}

function sign_payment_intent(string $sessionId, float $amountInr, string $nonce): string {
    $payload = $sessionId . '|' . number_format($amountInr, 2, '.', '') . '|' . $nonce;
    return hash_hmac('sha256', $payload, get_payment_hmac_secret());
}

function verify_payment_intent(string $sessionId, float $amountInr, string $nonce, string $signature): bool {
    if (empty($nonce) || empty($signature)) {
        return false;
    }
    $expected = sign_payment_intent($sessionId, $amountInr, $nonce);
    return hash_equals($expected, $signature);
}

// 10. Simple RFC 6238 TOTP (2FA) Helper
function verify_totp_code(string $secretBase32, string $code): bool {
    $code = preg_replace('/\s+/', '', $code);
    if (!preg_match('/^\d{6}$/', $code) || empty($secretBase32)) {
        return false;
    }
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $secretBase32 = strtoupper(preg_replace('/[^A-Z2-7]/', '', $secretBase32));
    $binary = '';
    foreach (str_split($secretBase32) as $char) {
        $pos = strpos($alphabet, $char);
        if ($pos === false) continue;
        $binary .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
    }
    $key = '';
    foreach (str_split($binary, 8) as $byte) {
        if (strlen($byte) === 8) {
            $key .= chr(bindec($byte));
        }
    }
    $timeSlice = floor(time() / 30);
    for ($i = -1; $i <= 1; $i++) {
        $ts = pack('N*', 0) . pack('N*', $timeSlice + $i);
        $hm = hash_hmac('sha1', $ts, $key, true);
        $offset = ord(substr($hm, -1)) & 0x0F;
        $hashpart = substr($hm, $offset, 4);
        $value = unpack('N', $hashpart)[1] & 0x7FFFFFFF;
        $modulo = str_pad((string)($value % 1000000), 6, '0', STR_PAD_LEFT);
        if (hash_equals($modulo, $code)) {
            return true;
        }
    }
    return false;
}
