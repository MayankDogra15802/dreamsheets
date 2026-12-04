<?php
/**
 * DreamSheets - Google OAuth 2.0 (Gmail) Sign-In & Sign-Up Controller
 * - Automatically Signs In if the Gmail already exists in `customers`.
 * - Automatically Signs Up (creates account) if the Gmail is not yet registered.
 * - Enforces OAuth `state` CSRF verification, `session_regenerate_id(true)`, and `email_verified` check.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

function ds_oauth_safe_redirect(string $target): string {
    if (!empty($target) && preg_match('#^/(?![/\\\\])[^\r\n]*$#', $target) && !preg_match('#javascript:#i', $target)) {
        $cleanPath = parse_url($target, PHP_URL_PATH);
        if ($cleanPath !== '/account.php' && $cleanPath !== '/account') {
            return $target;
        }
    }
    return '/index.php';
}

function ds_complete_google_login(string $email, string $firstName, string $lastName, string $googleSub, string $avatarUrl = '', string $intent = 'login'): void {
    $email = strtolower(trim($email));
    $db = Database::getConnection();
    $isNewUser = false;
    $customerId = '';

    if ($db) {
        $stmt = $db->prepare("SELECT id, first_name, last_name, phone FROM customers WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        $existing = $stmt->fetch();

        if ($intent === 'signup' && $existing) {
            // User clicked Sign Up, but Gmail already exists -> prompt account already exists
            unset($_SESSION['oauth_redirect']);
            header('Location: /account.php?oauth_error=account_exists');
            exit;
        }

        if ($intent === 'login' && !$existing) {
            // User clicked Sign In, but Gmail is not registered -> prompt to Sign Up
            unset($_SESSION['oauth_redirect']);
            header('Location: /account.php?mode=signup&oauth_error=no_account');
            exit;
        }

        if ($existing) {
            // Existing Gmail -> Sign In
            $customerId = $existing['id'];
            if (empty($firstName)) $firstName = $existing['first_name'];
            if (empty($lastName)) $lastName = $existing['last_name'] ?? '';
            $upd = $db->prepare("
                UPDATE customers
                SET google_sub = :sub, avatar_url = :avatar, auth_provider = 'google', last_login_at = :now
                WHERE id = :id
            ");
            $upd->execute([
                ':sub' => $googleSub,
                ':avatar' => $avatarUrl,
                ':now' => date('Y-m-d H:i:s'),
                ':id' => $customerId
            ]);
        } else {
            // New Gmail -> Sign Up
            $isNewUser = true;
            $customerId = 'cust_' . bin2hex(random_bytes(12));
            $ins = $db->prepare("
                INSERT INTO customers (id, first_name, last_name, email, phone, google_sub, avatar_url, auth_provider, last_login_at, created_at)
                VALUES (:id, :fn, :ln, :email, '', :sub, :avatar, 'google', :now, :now)
            ");
            $ins->execute([
                ':id' => $customerId,
                ':fn' => $firstName ?: ucfirst(explode('@', $email)[0]),
                ':ln' => $lastName,
                ':email' => $email,
                ':sub' => $googleSub,
                ':avatar' => $avatarUrl,
                ':now' => date('Y-m-d H:i:s')
            ]);
        }
    }

    // Prevent Session Fixation
    session_regenerate_id(true);

    $fullName = trim($firstName . ' ' . $lastName);
    if (empty($fullName)) {
        $fullName = ucfirst(preg_replace('/[^a-zA-Z0-9]/', ' ', explode('@', $email)[0]));
    }

    $_SESSION['customer_id'] = $customerId;
    $_SESSION['customer_email'] = $email;
    $_SESSION['customer_name'] = $fullName;
    $_SESSION['customer_avatar'] = $avatarUrl;
    $_SESSION['auth_provider'] = 'google';

    record_login_attempt($email, true, 'customer_google');

    $_SESSION['flash_notice'] = $isNewUser
        ? "Welcome to DreamSheets, {$fullName}! Your Gmail account is now registered and signed in."
        : "Welcome back, {$fullName}! Signed in with Google.";

    $redirect = ds_oauth_safe_redirect($_SESSION['oauth_redirect'] ?? '/index.php');
    unset($_SESSION['oauth_redirect']);
    header('Location: ' . $redirect);
    exit;
}

// 1. Start Google OAuth Flow
if (isset($_GET['action']) && $_GET['action'] === 'start') {
    if (empty(GOOGLE_CLIENT_ID) || empty(GOOGLE_CLIENT_SECRET)) {
        header('Location: /account.php?oauth_error=not_configured');
        exit;
    }

    // Ensure session cookie host matches GOOGLE_REDIRECT_URI host (fixes 127.0.0.1 vs localhost OAuth state mismatch)
    $cbParts = parse_url(GOOGLE_REDIRECT_URI);
    $cbHost = ($cbParts['host'] ?? '') . (!empty($cbParts['port']) ? ':' . $cbParts['port'] : '');
    $curHost = (string)($_SERVER['HTTP_HOST'] ?? '');
    if ($cbHost !== '' && $curHost !== '' && strcasecmp($cbHost, $curHost) !== 0 && in_array($cbParts['host'] ?? '', ['localhost', '127.0.0.1'], true)) {
        $scheme = $cbParts['scheme'] ?? 'http';
        $qs = http_build_query($_GET);
        header('Location: ' . $scheme . '://' . $cbHost . '/api/google-auth.php' . ($qs ? '?' . $qs : ''));
        exit;
    }

    $state = bin2hex(random_bytes(24));
    $_SESSION['oauth_state'] = $state;
    $_SESSION['oauth_intent'] = (($_GET['intent'] ?? 'login') === 'signup') ? 'signup' : 'login';
    $_SESSION['oauth_redirect'] = ds_oauth_safe_redirect($_GET['redirect'] ?? '/index.php');
    session_write_close();

    $params = [
        'client_id'     => GOOGLE_CLIENT_ID,
        'redirect_uri'  => GOOGLE_REDIRECT_URI,
        'response_type' => 'code',
        'scope'         => 'openid email profile',
        'state'         => $state,
        'access_type'   => 'online',
        'prompt'        => 'select_account',
    ];

    header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params));
    exit;
}

// 2. Local Development Sandbox Google OAuth Simulator (ONLY active when ENVIRONMENT === 'development' & real keys unset)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'dev_google_oauth') {
    if (ENVIRONMENT !== 'development' || (!empty(GOOGLE_CLIENT_ID) && !empty(GOOGLE_CLIENT_SECRET))) {
        http_response_code(403);
        die('Forbidden: Development OAuth simulator is disabled.');
    }
    require_csrf_post();

    $gmail = strtolower(trim($_POST['gmail'] ?? ''));
    $fullName = sanitize_text($_POST['full_name'] ?? '', 80);

    if (empty($gmail) || !filter_var($gmail, FILTER_VALIDATE_EMAIL)) {
        header('Location: /account.php?oauth_error=invalid_email');
        exit;
    }

    $intent = (($_POST['intent'] ?? 'login') === 'signup') ? 'signup' : 'login';
    $_SESSION['oauth_redirect'] = ds_oauth_safe_redirect($_POST['redirect'] ?? '/index.php');
    $parts = explode(' ', $fullName, 2);
    $fn = $parts[0] ?: ucfirst(explode('@', $gmail)[0]);
    $ln = $parts[1] ?? '';
    ds_complete_google_login($gmail, $fn, $ln, 'dev_sub_' . hash('sha256', $gmail), '', $intent);
}

// 3. Google OAuth Callback
if (isset($_GET['code'])) {
    $state = (string)($_GET['state'] ?? '');
    $expectedState = (string)($_SESSION['oauth_state'] ?? '');
    unset($_SESSION['oauth_state']);

    if (empty($state) || empty($expectedState) || !hash_equals($expectedState, $state)) {
        http_response_code(403);
        header('Location: /account.php?oauth_error=invalid_state');
        exit;
    }

    if (empty(GOOGLE_CLIENT_ID) || empty(GOOGLE_CLIENT_SECRET)) {
        header('Location: /account.php?oauth_error=not_configured');
        exit;
    }

    // Exchange authorization code for access token
    $caBundle = dirname(__DIR__) . '/config/cacert.pem';
    $ch = curl_init('https://oauth2.googleapis.com/token');
    $curlOpts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query([
            'code'          => $_GET['code'],
            'client_id'     => GOOGLE_CLIENT_ID,
            'client_secret' => GOOGLE_CLIENT_SECRET,
            'redirect_uri'  => GOOGLE_REDIRECT_URI,
            'grant_type'    => 'authorization_code',
        ]),
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ];
    if (file_exists($caBundle)) {
        $curlOpts[CURLOPT_CAINFO] = $caBundle;
    }
    curl_setopt_array($ch, $curlOpts);
    $tokenRaw = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    $tokenData = json_decode((string)$tokenRaw, true);
    if ($httpCode !== 200 || empty($tokenData['access_token'])) {
        error_log('[DreamSheets OAuth] Token exchange failed: HTTP ' . $httpCode . ($curlErr ? ' | cURL: ' . $curlErr : ''));
        header('Location: /account.php?oauth_error=token_failed');
        exit;
    }

    // Fetch verified Google user profile
    $chUser = curl_init('https://openidconnect.googleapis.com/v1/userinfo');
    $userOpts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $tokenData['access_token']],
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ];
    if (file_exists($caBundle)) {
        $userOpts[CURLOPT_CAINFO] = $caBundle;
    }
    curl_setopt_array($chUser, $userOpts);
    $userRaw = curl_exec($chUser);
    $userCode = curl_getinfo($chUser, CURLINFO_HTTP_CODE);
    curl_close($chUser);

    $userInfo = json_decode((string)$userRaw, true);
    if ($userCode !== 200 || empty($userInfo['email']) || empty($userInfo['email_verified'])) {
        header('Location: /account.php?oauth_error=unverified_email');
        exit;
    }

    $intent = $_SESSION['oauth_intent'] ?? 'login';
    unset($_SESSION['oauth_intent']);

    ds_complete_google_login(
        $userInfo['email'],
        sanitize_text($userInfo['given_name'] ?? ($userInfo['name'] ?? ''), 60),
        sanitize_text($userInfo['family_name'] ?? '', 60),
        sanitize_text($userInfo['sub'] ?? '', 120),
        filter_var($userInfo['picture'] ?? '', FILTER_VALIDATE_URL) ?: '',
        $intent
    );
}

header('Location: /account.php');
exit;
