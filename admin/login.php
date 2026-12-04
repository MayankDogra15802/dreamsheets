<?php
/**
 * DreamSheets - Hardened Admin Login (PHP)
 * Features:
 * - CSRF Protection
 * - Brute-Force Rate Limiting & Account Lockout
 * - password_verify() against hashed credentials in admin_users
 * - Optional RFC 6238 TOTP Two-Factor Authentication (2FA)
 * - Session Fixation Protection (session_regenerate_id(true))
 * - Login Activity Logging
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

if (!empty($_SESSION['admin_logged_in'])) {
    header('Location: ' . get_admin_home_url());
    exit;
}

$error = !empty($_GET['expired']) ? 'Your admin session expired due to inactivity. Please sign in again.' : '';
$needs2FA = !empty($_SESSION['admin_2fa_pending']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_post();
    $db = Database::getConnection();

    // Handle 2FA Verification Step
    if (isset($_POST['action']) && $_POST['action'] === 'verify_2fa' && !empty($_SESSION['admin_2fa_pending'])) {
        $pending = $_SESSION['admin_2fa_pending'];
        $code = trim($_POST['totp_code'] ?? '');
        if (verify_totp_code($pending['totp_secret'], $code)) {
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_email'] = $pending['email'];
            $_SESSION['admin_name'] = $pending['name'];
            $_SESSION['admin_role'] = $pending['role'];
            $_SESSION['admin_last_activity'] = time();
            unset($_SESSION['admin_2fa_pending']);
            record_login_attempt($pending['email'], true, 'admin_2fa');
            log_admin_audit('ADMIN_LOGIN_2FA', $pending['email'], 'Signed in with 2FA');
            header('Location: ' . get_admin_home_url());
            exit;
        } else {
            record_login_attempt($pending['email'], false, 'admin_2fa');
            $error = 'Invalid 2FA authenticator code.';
            $needs2FA = true;
        }
    } else {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        $rl = check_login_rate_limit($email, 5, 900);
        if (!$rl['allowed']) {
            $mins = ceil($rl['retry_after'] / 60);
            $error = "Account temporarily locked due to too many failed attempts. Retry in {$mins} minute(s).";
            record_login_attempt($email, false, 'admin_locked');
        } else {
            $authenticatedUser = null;
            if ($db) {
                $stmt = $db->prepare("SELECT id, name, email, password_hash, role, totp_secret FROM admin_users WHERE LOWER(email) = :email LIMIT 1");
                $stmt->execute([':email' => $email]);
                $row = $stmt->fetch();
                if ($row && password_verify($password, $row['password_hash'])) {
                    $authenticatedUser = $row;
                }
            } elseif (!empty(ADMIN_PASSWORD_HASH) && $email === strtolower(ADMIN_EMAIL) && password_verify($password, ADMIN_PASSWORD_HASH)) {
                $authenticatedUser = [
                    'name' => 'DreamSheets Owner',
                    'email' => $email,
                    'role' => 'owner',
                    'totp_secret' => ''
                ];
            }

            if ($authenticatedUser) {
                if (!empty($authenticatedUser['totp_secret'])) {
                    $_SESSION['admin_2fa_pending'] = $authenticatedUser;
                    $needs2FA = true;
                } else {
                    session_regenerate_id(true);
                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_email'] = $authenticatedUser['email'];
                    $_SESSION['admin_name'] = $authenticatedUser['name'];
                    $_SESSION['admin_role'] = $authenticatedUser['role'] ?? 'staff';
                    $_SESSION['admin_last_activity'] = time();
                    record_login_attempt($email, true, 'admin');
                    log_admin_audit('ADMIN_LOGIN', $email, 'Role: ' . ($_SESSION['admin_role']));
                    header('Location: ' . get_admin_home_url());
                    exit;
                }
            } else {
                record_login_attempt($email, false, 'admin');
                $error = "Invalid admin email or password.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>DreamSheets Operations Login</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <link rel="stylesheet" href="/public/css/style.css">
</head>
<body style="background-color: var(--bg-main); display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 1.5rem;">

<div style="background: #ffffff; border: 1px solid var(--border-color); border-radius: 1.5rem; padding: 2.5rem; width: 100%; max-width: 440px; box-shadow: 0 4px 20px rgba(0,0,0,0.04);">
  <div style="display: flex; align-items: center; gap: 0.85rem; margin-bottom: 1.5rem;">
    <span class="logo-badge" style="width: 36px; height: 36px;">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2">
        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
      </svg>
    </span>
    <div>
      <h1 style="font-family: var(--font-serif); font-size: 1.5rem; font-weight: 600; line-height: 1.1;">DreamSheets Admin</h1>
      <p style="font-size: 0.75rem; color: var(--text-muted);">Secured Operations Portal</p>
    </div>
  </div>

  <?php if ($error): ?>
    <div style="background: #FEF2F2; color: #991B1B; font-size: 0.85rem; padding: 0.75rem 1rem; border-radius: 0.75rem; margin-bottom: 1.25rem;">
      <?php echo htmlspecialchars($error); ?>
    </div>
  <?php endif; ?>

  <?php if ($needs2FA): ?>
    <form method="POST">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="verify_2fa">
      <div style="margin-bottom: 1.5rem;">
        <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">2FA Authenticator Code (6 digits)</label>
        <input type="text" name="totp_code" required pattern="\d{6}" maxlength="6" placeholder="000000" autofocus style="width: 100%; padding: 0.75rem 1rem; border-radius: 0.75rem; border: 1px solid var(--border-color); outline: none; font-size: 1.1rem; letter-spacing: 0.25em; text-align: center;">
      </div>
      <button type="submit" class="btn-primary" style="width: 100%; padding: 0.85rem; font-size: 0.9rem;">
        Verify 2FA &amp; Sign In
      </button>
    </form>
  <?php else: ?>
    <form method="POST">
      <?php echo csrf_field(); ?>
      <div style="margin-bottom: 1.25rem;">
        <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">Admin Email</label>
        <input type="email" name="email" value="<?php echo (defined('ENVIRONMENT') && ENVIRONMENT === 'development') ? htmlspecialchars(ADMIN_EMAIL) : ''; ?>" placeholder="admin@dreamsheets.in" required autocomplete="username" style="width: 100%; padding: 0.75rem 1rem; border-radius: 0.75rem; border: 1px solid var(--border-color); outline: none; font-size: 0.9rem;">
      </div>

      <div style="margin-bottom: 1.5rem;">
        <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">Password</label>
        <div style="position: relative;">
          <input type="password" id="adminPasswordInput" name="password" required autofocus autocomplete="current-password" placeholder="Enter admin password" style="width: 100%; padding: 0.75rem 2.75rem 0.75rem 1rem; border-radius: 0.75rem; border: 1px solid var(--border-color); outline: none; font-size: 0.9rem;">
          <button type="button" onclick="var p=document.getElementById('adminPasswordInput'); p.type=(p.type==='password'?'text':'password'); this.textContent=(p.type==='password'?'Show':'Hide');" style="position: absolute; right: 0.75rem; top: 50%; transform: translateY(-50%); background: none; border: none; font-size: 0.75rem; font-weight: 600; color: var(--text-muted); cursor: pointer;">Show</button>
        </div>
      </div>

      <button type="submit" class="btn-primary" style="width: 100%; padding: 0.85rem; font-size: 0.9rem;">
        Sign In to Admin
      </button>
    </form>
  <?php endif; ?>

  <p style="text-align: center; margin-top: 1.5rem; font-size: 0.8rem;">
    <a href="/index.php" style="color: var(--text-muted);">&larr; Return to DreamSheets Storefront</a>
  </p>
</div>

</body>
</html>
