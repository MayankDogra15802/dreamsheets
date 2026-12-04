<?php
/**
 * DreamSheets - Customer Account Portal (PHP)
 * Supports:
 * - Primary: Google OAuth 2.0 (Sign In if Gmail exists, auto Sign Up if new)
 * - Secondary: Password-hashed Email Auth (password_hash / password_verify, CSRF, Rate Limiting, Password Reset)
 */

$pageTitle = "Customer Account";
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

function getSafeRedirectUrl(string $default = '/index.php'): string {
    $target = $_POST['redirect'] ?? $_GET['redirect'] ?? $_SESSION['login_redirect'] ?? '';

    if (empty($target) && !empty($_SERVER['HTTP_REFERER'])) {
        $parsed = parse_url($_SERVER['HTTP_REFERER']);
        $refHost = $parsed['host'] ?? '';
        $currHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
        if (empty($refHost) || strcasecmp($refHost, $currHost) === 0 || $refHost === 'localhost' || $refHost === '127.0.0.1') {
            $path = $parsed['path'] ?? '/';
            $query = !empty($parsed['query']) ? '?' . $parsed['query'] : '';
            $target = $path . $query;
        }
    }

    if (!empty($target)) {
        if (preg_match('#^/(?![/\\\\])[^\r\n]*$#', $target) && !preg_match('#javascript:#i', $target)) {
            $cleanPath = parse_url($target, PHP_URL_PATH);
            if ($cleanPath === '/account.php' || $cleanPath === '/account') {
                return $default;
            }
            return $target;
        }
    }

    return $default;
}

$authError = '';
$authSuccess = '';

// OAuth error notices
if (!empty($_GET['oauth_error'])) {
    $errMap = [
        'not_configured'   => 'Google OAuth Client ID / Secret are not yet added to .env. Please add them or use the Local Dev Gmail tester below.',
        'invalid_state'    => 'Security check failed (invalid OAuth state). Please try signing in again.',
        'token_failed'     => 'Could not verify authorization with Google. Please try again.',
        'unverified_email' => 'Your Google account email is not verified.',
        'invalid_email'    => 'Please enter a valid Gmail address.',
        'account_exists'   => 'An account with this Gmail already exists. Please Sign In below instead.',
        'no_account'       => 'No account found for this Gmail. Please Sign Up below to create your account.',
    ];
    $authError = $errMap[$_GET['oauth_error']] ?? 'Google sign-in could not be completed.';
}

// CSRF-protected GET logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    if (verify_csrf_token($_GET['csrf'] ?? '')) {
        destroy_customer_session();
        $_SESSION['flash_notice'] = "You have been signed out successfully.";
    }
    $logoutRedirect = getSafeRedirectUrl('/index.php');
    header("Location: " . $logoutRedirect);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_post();
    $action = $_POST['action'] ?? '';
    $db = Database::getConnection();

    if ($action === 'logout') {
        destroy_customer_session();
        $_SESSION['flash_notice'] = "You have been signed out successfully.";
        header("Location: " . getSafeRedirectUrl('/index.php'));
        exit;
    }

    if ($action === 'login' || $action === 'signup') {
        $loginEmail = strtolower(trim($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $fullNameInput = sanitize_text($_POST['full_name'] ?? '', 80);

        if (empty($loginEmail) || !filter_var($loginEmail, FILTER_VALIDATE_EMAIL)) {
            $authError = "Please enter a valid email address.";
        } elseif (strlen($password) < 8) {
            $authError = "Password must be at least 8 characters.";
        } else {
            $rl = check_login_rate_limit($loginEmail, 5, 900);
            if (!$rl['allowed']) {
                $mins = ceil($rl['retry_after'] / 60);
                $authError = "Too many failed login attempts. Please try again in {$mins} minute(s).";
            } elseif ($db) {
                $stmt = $db->prepare("SELECT id, first_name, last_name, password_hash, auth_provider FROM customers WHERE email = :email LIMIT 1");
                $stmt->execute([':email' => $loginEmail]);
                $existing = $stmt->fetch();

                if ($action === 'signup') {
                    if ($existing) {
                        $authError = "An account with this email already exists. Please Sign In instead (or use Google Sign-In).";
                    } else {
                        $parts = explode(' ', $fullNameInput, 2);
                        $fn = $parts[0] ?: ucfirst(explode('@', $loginEmail)[0]);
                        $ln = $parts[1] ?? '';
                        $custId = 'cust_' . bin2hex(random_bytes(12));
                        $ins = $db->prepare("
                            INSERT INTO customers (id, first_name, last_name, email, phone, auth_provider, password_hash, last_login_at, created_at)
                            VALUES (:id, :fn, :ln, :email, '', 'password', :hash, :now, :now)
                        ");
                        $ins->execute([
                            ':id' => $custId,
                            ':fn' => $fn,
                            ':ln' => $ln,
                            ':email' => $loginEmail,
                            ':hash' => password_hash($password, PASSWORD_DEFAULT),
                            ':now' => date('Y-m-d H:i:s')
                        ]);
                        session_regenerate_id(true);
                        $_SESSION['customer_id'] = $custId;
                        $_SESSION['customer_email'] = $loginEmail;
                        $_SESSION['customer_name'] = trim($fn . ' ' . $ln);
                        $_SESSION['auth_provider'] = 'password';
                        record_login_attempt($loginEmail, true, 'customer_password');
                        $_SESSION['flash_notice'] = "Welcome, {$_SESSION['customer_name']}! Account created.";
                        header("Location: " . getSafeRedirectUrl('/index.php'));
                        exit;
                    }
                } else {
                    // Password Login
                    if ($existing && !empty($existing['password_hash']) && password_verify($password, $existing['password_hash'])) {
                        session_regenerate_id(true);
                        $cName = trim($existing['first_name'] . ' ' . ($existing['last_name'] ?? ''));
                        $_SESSION['customer_id'] = $existing['id'];
                        $_SESSION['customer_email'] = $loginEmail;
                        $_SESSION['customer_name'] = $cName;
                        $_SESSION['auth_provider'] = $existing['auth_provider'] ?? 'password';
                        $db->prepare("UPDATE customers SET last_login_at = :now WHERE id = :id")->execute([':now' => date('Y-m-d H:i:s'), ':id' => $existing['id']]);
                        record_login_attempt($loginEmail, true, 'customer_password');
                        $_SESSION['flash_notice'] = "Welcome back, {$cName}!";
                        header("Location: " . getSafeRedirectUrl('/index.php'));
                        exit;
                    } else {
                        record_login_attempt($loginEmail, false, 'customer_password');
                        if ($existing && empty($existing['password_hash']) && ($existing['auth_provider'] ?? '') === 'google') {
                            $authError = "This Gmail account uses Google Sign-In. Please click 'Continue with Google' above.";
                        } else {
                            $authError = "Invalid email or password.";
                        }
                    }
                }
            } else {
                $authError = "Database unavailable. Please use Google Sign-In.";
            }
        }
    } elseif ($action === 'forgot_password' && $db) {
        $resetEmail = strtolower(trim($_POST['email'] ?? ''));
        if (filter_var($resetEmail, FILTER_VALIDATE_EMAIL)) {
            $stmt = $db->prepare("SELECT id FROM customers WHERE email = :email LIMIT 1");
            $stmt->execute([':email' => $resetEmail]);
            if ($stmt->fetch()) {
                $rawToken = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $rawToken);
                $db->prepare("INSERT INTO password_resets (id, email, token_hash, expires_at, used) VALUES (:id, :email, :th, :exp, 0)")
                   ->execute([
                       ':id' => bin2hex(random_bytes(16)),
                       ':email' => $resetEmail,
                       ':th' => $tokenHash,
                       ':exp' => date('Y-m-d H:i:s', time() + 1800) // 30 min expiry
                   ]);
                // Never expose reset tokens in the HTTP response (prevents account takeover & email enumeration)
                $resetUrl = SITE_URL . '/account.php?mode=reset&token=' . $rawToken;
                require_once __DIR__ . '/lib/Mailer.php';
                Mailer::sendPasswordReset($resetEmail, $resetUrl);
            }
            $authSuccess = "If an account exists for that email, a password reset link has been sent.";
        }
    } elseif ($action === 'reset_password' && $db) {
        $rawToken = trim($_POST['token'] ?? '');
        $newPass = (string)($_POST['new_password'] ?? '');
        if (strlen($newPass) < 8) {
            $authError = "New password must be at least 8 characters.";
        } else {
            $th = hash('sha256', $rawToken);
            $stmt = $db->prepare("SELECT id, email, expires_at, used FROM password_resets WHERE token_hash = :th LIMIT 1");
            $stmt->execute([':th' => $th]);
            $row = $stmt->fetch();
            if ($row && (int)$row['used'] === 0 && strtotime($row['expires_at']) > time()) {
                $db->beginTransaction();
                $db->prepare("UPDATE customers SET password_hash = :hash WHERE email = :email")
                   ->execute([':hash' => password_hash($newPass, PASSWORD_DEFAULT), ':email' => $row['email']]);
                $db->prepare("UPDATE password_resets SET used = 1 WHERE id = :id")->execute([':id' => $row['id']]);
                $db->commit();
                $authSuccess = "Password updated successfully. You may now sign in.";
            } else {
                $authError = "Reset token is invalid or expired.";
            }
        }
    }
}

$loggedIn = !empty($_SESSION['customer_email']);
$email = $_SESSION['customer_email'] ?? '';
$name = $_SESSION['customer_name'] ?? 'DreamSheets Customer';
$mode = $_GET['mode'] ?? '';
$isSignUp = ($mode === 'signup' || $mode === 'register');
$isForgot = ($mode === 'forgot');
$isReset  = ($mode === 'reset');

if ($loggedIn && ($mode === 'login' || $isSignUp)) {
    header("Location: " . getSafeRedirectUrl('/index.php'));
    exit;
}

$redirectTarget = getSafeRedirectUrl('/index.php');
$googleConfigured = (!empty(GOOGLE_CLIENT_ID) && !empty(GOOGLE_CLIENT_SECRET));

require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="padding-top: 3rem; padding-bottom: 5rem; max-width: 900px;">
  <p class="section-subtitle" style="text-align: left;">CUSTOMER PORTAL</p>
  <h1 style="font-family: var(--font-serif); font-size: 2.25rem; font-weight: 600; color: var(--text-dark); margin-top: 0.25rem;">
    My DreamSheets Account
  </h1>

  <?php if ($loggedIn): ?>
    <div style="background: #ffffff; border: 1px solid var(--border-color); border-radius: 1.5rem; padding: 2rem; margin-top: 2rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
      <div style="display: flex; align-items: center; gap: 1rem;">
        <?php if (!empty($_SESSION['customer_avatar'])): ?>
          <img src="<?php echo htmlspecialchars($_SESSION['customer_avatar']); ?>" alt="Profile" style="width: 52px; height: 52px; border-radius: 50%; object-fit: cover;">
        <?php else: ?>
          <div style="width: 52px; height: 52px; border-radius: 50%; background-color: var(--forest-green); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.25rem; font-weight: 600;">
            <?php echo strtoupper(substr($name, 0, 1)); ?>
          </div>
        <?php endif; ?>
        <div>
          <h2 style="font-family: var(--font-serif); font-size: 1.35rem; font-weight: 600;"><?php echo htmlspecialchars($name); ?></h2>
          <p style="font-size: 0.85rem; color: var(--text-muted);">
            <?php echo htmlspecialchars($email); ?>
            <?php if (($_SESSION['auth_provider'] ?? '') === 'google'): ?>
              <span style="display: inline-block; background: #E8F4EC; color: #166534; font-size: 0.72rem; font-weight: 700; padding: 2px 8px; border-radius: 999px; margin-left: 6px;">✓ Google Verified</span>
            <?php endif; ?>
          </p>
        </div>
      </div>

      <form method="POST">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="logout">
        <button type="submit" class="btn-secondary" style="font-size: 0.8rem; padding: 0.5rem 1.25rem;">Sign Out</button>
      </form>
    </div>

    <?php 
      $accLang = getCurrentLanguageData();
      $accCountry = getCurrentCountryData();
    ?>
    <div style="background: #ffffff; border: 1px solid var(--border-color); border-radius: 1.5rem; padding: 1.75rem 2rem; margin-top: 1.5rem;">
      <h3 style="font-family: var(--font-serif); font-size: 1.15rem; font-weight: 600; margin-bottom: 0.5rem; color: var(--text-dark);">
        🌐 Regional &amp; Language Settings
      </h3>
      <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1.25rem;">
        Your preferences are synchronized with your DreamSheets customer account.
      </p>
      <div style="display: flex; gap: 2rem; flex-wrap: wrap; align-items: center;">
        <div>
          <span style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); font-weight: 600; display: block;">Active Language</span>
          <span style="font-size: 1rem; font-weight: 600; color: var(--text-dark); margin-top: 0.2rem; display: inline-block;">
            <?php echo htmlspecialchars($accLang['native']); ?> (<?php echo htmlspecialchars($accLang['name']); ?>)
          </span>
        </div>
        <div>
          <span style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); font-weight: 600; display: block;">Shipping Destination &amp; Currency</span>
          <span style="font-size: 1rem; font-weight: 600; color: var(--text-dark); margin-top: 0.2rem; display: inline-block;">
            <?php echo $accCountry['flag']; ?> <?php echo htmlspecialchars($accCountry['name']); ?> &bull; <?php echo htmlspecialchars($accCountry['currency']); ?>
          </span>
        </div>
      </div>
    </div>

    <!-- Orders Section (Strictly scoped to logged-in customer's email) -->
    <?php
      $ordersList = [];
      $db = Database::getConnection();
      if ($db && !empty($email)) {
          $stmtOrd = $db->prepare("SELECT * FROM orders WHERE LOWER(customer_email) = :email ORDER BY created_at DESC LIMIT 50");
          $stmtOrd->execute([':email' => strtolower($email)]);
          foreach ($stmtOrd->fetchAll() as $row) {
              $ordersList[] = [
                  'id' => $row['id'],
                  'createdAt' => $row['created_at'],
                  'paymentMethodLabel' => $row['payment_method'],
                  'status' => $row['status'],
                  'pricing' => ['totalAmount' => (float)$row['total_amount']],
                  'items' => json_decode($row['items_json'], true) ?: []
              ];
          }
      }
      if (empty($ordersList)) {
          foreach (array_reverse($_SESSION['customer_orders'] ?? []) as $ord) {
              if (strcasecmp($ord['customer']['email'] ?? '', $email) === 0) {
                  $ordersList[] = $ord;
              }
          }
      }
    ?>
    <div id="orders" style="margin-top: 3rem;">
      <h2 style="font-family: var(--font-serif); font-size: 1.5rem; font-weight: 600; margin-bottom: 1rem;">Order History</h2>
      <?php if (!empty($ordersList)): ?>
        <div style="display: flex; flex-direction: column; gap: 1.25rem;">
          <?php foreach ($ordersList as $ord): ?>
            <div style="background: #ffffff; border: 1px solid var(--border-color); border-radius: 1.25rem; padding: 1.5rem 1.75rem; box-shadow: 0 2px 8px rgba(0,0,0,0.02);">
              <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 0.75rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1rem; margin-bottom: 1rem;">
                <div>
                  <div style="font-weight: 700; font-size: 1.05rem; color: var(--forest-green);">
                    Order #<?php echo htmlspecialchars($ord['id']); ?>
                  </div>
                  <div style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.2rem;">
                    Placed on <?php echo date('M d, Y', strtotime($ord['createdAt'] ?? 'now')); ?> &bull; Payment: <?php echo htmlspecialchars($ord['paymentMethodLabel'] ?? 'COD'); ?>
                  </div>
                </div>
                <div style="text-align: right;">
                  <span style="display: inline-block; background: #EAF4EE; color: var(--forest-green); font-weight: 700; font-size: 0.78rem; padding: 0.3rem 0.75rem; border-radius: 999px;">
                    <?php echo htmlspecialchars($ord['status'] ?? 'Confirmed'); ?>
                  </span>
                  <div style="font-size: 1.15rem; font-weight: 700; color: var(--text-dark); margin-top: 0.35rem;">
                    <?php echo formatPrice($ord['pricing']['totalAmount'] ?? 0); ?>
                  </div>
                </div>
              </div>

              <div style="display: flex; flex-direction: column; gap: 0.65rem;">
                <?php foreach (($ord['items'] ?? []) as $it): ?>
                  <div style="display: flex; align-items: center; gap: 0.85rem;">
                    <img src="<?php echo htmlspecialchars($it['image'] ?? '/public/images/cat-bedsheet-sets.jpg'); ?>" style="width: 44px; height: 44px; border-radius: 6px; object-fit: cover;">
                    <div style="flex: 1;">
                      <div style="font-size: 0.88rem; font-weight: 600;"><?php echo htmlspecialchars($it['title']); ?></div>
                      <div style="font-size: 0.78rem; color: var(--text-muted);">Qty: <?php echo (int)$it['quantity']; ?> &bull; Size: <?php echo htmlspecialchars($it['variantTitle']); ?></div>
                    </div>
                    <div style="font-size: 0.9rem; font-weight: 600;"><?php echo formatPrice($it['total']); ?></div>
                  </div>
                <?php endforeach; ?>
              </div>
              <div style="margin-top: 0.85rem; text-align: right;">
                <a href="/order-details?order_id=<?php echo urlencode($ord['id']); ?>" style="font-size: 0.8rem; color: var(--forest-green); font-weight: 600; text-decoration: underline;">Get More Details &rarr;</a>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div style="background: #ffffff; border: 1px solid var(--border-color); border-radius: 1.5rem; padding: 2.5rem; text-align: center;">
          <p style="font-size: 0.95rem; color: var(--text-dark); font-weight: 600;">No recent orders found</p>
          <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.25rem;">Your orders placed on DreamSheets will appear here.</p>
          <a href="/collections/all" class="btn-primary" style="margin-top: 1.25rem; display: inline-block;">Explore Bedding Collections</a>
        </div>
      <?php endif; ?>
    </div>

  <?php else: ?>
    <!-- Login / Sign Up Card (Google OAuth Primary) -->
    <div style="background: #ffffff; border: 1px solid var(--border-color); border-radius: 1.5rem; padding: 2.5rem; margin-top: 2rem; max-width: 500px; box-shadow: 0 4px 20px rgba(0,0,0,0.03);">
      <h2 style="font-family: var(--font-serif); font-size: 1.65rem; font-weight: 600; margin-bottom: 0.45rem; color: var(--text-dark);">
        <?php echo $isForgot ? 'Reset Password' : ($isReset ? 'Choose New Password' : ($isSignUp ? 'Sign Up with Google' : 'Sign In with Google')); ?>
      </h2>
      <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1.35rem; line-height: 1.5;">
        <?php echo $isForgot
          ? 'Enter your registered email to receive a single-use reset link.'
          : 'Use your real Gmail account — no password required. Existing Gmail users sign in automatically, and new Gmail users are signed up instantly.'; ?>
      </p>

      <?php if ($authError): ?>
        <div style="background: #FEF2F2; color: #991B1B; border: 1px solid #FECACA; padding: 0.75rem 1rem; border-radius: 0.75rem; font-size: 0.84rem; margin-bottom: 1.25rem;">
          <?php echo htmlspecialchars($authError); ?>
        </div>
      <?php endif; ?>

      <?php if ($authSuccess): ?>
        <div style="background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; padding: 0.75rem 1rem; border-radius: 0.75rem; font-size: 0.84rem; margin-bottom: 1.25rem; word-break: break-all;">
          <?php echo htmlspecialchars($authSuccess); ?>
        </div>
      <?php endif; ?>

      <?php if (!$isForgot && !$isReset): ?>
        <!-- Primary Google OAuth Button -->
        <a href="/api/google-auth.php?action=start&intent=<?php echo $isSignUp ? 'signup' : 'login'; ?>&redirect=<?php echo urlencode($redirectTarget); ?>"
           style="display: flex; align-items: center; justify-content: center; gap: 0.75rem; width: 100%; padding: 0.85rem 1.25rem; border-radius: 999px; border: 1px solid #D1D5DB; background: #FFFFFF; color: #1F2937; font-weight: 600; font-size: 0.92rem; text-decoration: none; box-shadow: 0 1px 3px rgba(0,0,0,0.06); transition: background 0.2s;">
          <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true">
            <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17z"/>
            <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24z"/>
            <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14z"/>
            <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96z"/>
          </svg>
          <span><?php echo $isSignUp ? 'Sign Up with Google (Gmail)' : 'Sign In with Google (Gmail)'; ?></span>
        </a>

        <?php if (!$googleConfigured && ENVIRONMENT === 'development'): ?>
          <div style="margin-top: 1rem; background: #FFFBEB; border: 1px dashed #F59E0B; border-radius: 0.85rem; padding: 1rem;">
            <div style="font-size: 0.75rem; font-weight: 700; color: #92400E; text-transform: uppercase;">Local Dev Gmail OAuth Tester</div>
            <p style="font-size: 0.76rem; color: #78350F; margin: 0.3rem 0 0.65rem;">
              Add <code>GOOGLE_CLIENT_ID</code> &amp; <code>GOOGLE_CLIENT_SECRET</code> in <code>.env</code> for live Google Consent Screen. In local dev, test the Gmail Sign-In / Sign-Up DB check below:
            </p>
            <form method="POST" action="/api/google-auth.php" style="display: flex; flex-direction: column; gap: 0.5rem;">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="dev_google_oauth">
              <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirectTarget); ?>">
              <input type="email" name="gmail" required placeholder="yourname@gmail.com" style="padding: 0.55rem 0.85rem; border-radius: 0.5rem; border: 1px solid #FCD34D; font-size: 0.84rem;">
              <input type="text" name="full_name" placeholder="Full Name (for new Gmail sign-up)" style="padding: 0.55rem 0.85rem; border-radius: 0.5rem; border: 1px solid #FCD34D; font-size: 0.84rem;">
              <button type="submit" style="background: #1B3B2B; color: #fff; border: none; padding: 0.55rem; border-radius: 0.5rem; font-size: 0.82rem; font-weight: 600; cursor: pointer;">
                Simulate Google OAuth (Auto Sign-In / Sign-Up)
              </button>
            </form>
          </div>
        <?php endif; ?>

        <div style="display: flex; align-items: center; gap: 0.75rem; margin: 1.5rem 0;">
          <div style="flex: 1; height: 1px; background: var(--border-color);"></div>
          <span style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase;">or use email &amp; password</span>
          <div style="flex: 1; height: 1px; background: var(--border-color);"></div>
        </div>

        <form method="POST">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="<?php echo $isSignUp ? 'signup' : 'login'; ?>">
          <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirectTarget); ?>">

          <?php if ($isSignUp): ?>
            <div style="margin-bottom: 0.9rem;">
              <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">Full Name</label>
              <input type="text" name="full_name" required placeholder="Your full name" style="width: 100%; padding: 0.75rem 1rem; border-radius: 0.75rem; border: 1px solid var(--border-color); font-size: 0.9rem; outline: none;">
            </div>
          <?php endif; ?>

          <div style="margin-bottom: 0.9rem;">
            <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">Email Address</label>
            <input type="email" name="email" required placeholder="name@example.com" style="width: 100%; padding: 0.75rem 1rem; border-radius: 0.75rem; border: 1px solid var(--border-color); font-size: 0.9rem; outline: none;">
          </div>

          <div style="margin-bottom: 1rem;">
            <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">Password (min 8 characters)</label>
            <input type="password" name="password" required minlength="8" placeholder="Enter password" style="width: 100%; padding: 0.75rem 1rem; border-radius: 0.75rem; border: 1px solid var(--border-color); font-size: 0.9rem; outline: none;">
          </div>

          <button type="submit" class="btn-primary" style="width: 100%; padding: 0.85rem; font-size: 0.9rem;">
            <?php echo $isSignUp ? 'Create Account & Sign In' : 'Sign In to DreamSheets'; ?>
          </button>
        </form>

        <div style="margin-top: 1.15rem; text-align: center; font-size: 0.825rem; color: var(--text-muted); display: flex; flex-direction: column; gap: 0.4rem;">
          <div>
            <?php if ($isSignUp): ?>
              Already have an account? <a href="/account.php" style="color: var(--forest-green); font-weight: 600; text-decoration: underline;">Sign In</a>
            <?php else: ?>
              New to DreamSheets? <a href="/account.php?mode=signup" style="color: var(--forest-green); font-weight: 600; text-decoration: underline;">Create an Account / Sign Up</a>
            <?php endif; ?>
          </div>
          <div>
            <a href="/account.php?mode=forgot" style="color: var(--text-muted); font-size: 0.78rem; text-decoration: underline;">Forgot password?</a>
          </div>
        </div>

      <?php elseif ($isForgot): ?>
        <form method="POST">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="forgot_password">
          <div style="margin-bottom: 1rem;">
            <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">Registered Email</label>
            <input type="email" name="email" required placeholder="name@example.com" style="width: 100%; padding: 0.75rem 1rem; border-radius: 0.75rem; border: 1px solid var(--border-color); font-size: 0.9rem;">
          </div>
          <button type="submit" class="btn-primary" style="width: 100%; padding: 0.85rem;">Send Reset Link</button>
          <div style="margin-top: 1rem; text-align: center;">
            <a href="/account.php" style="font-size: 0.82rem; color: var(--forest-green);">Back to Sign In</a>
          </div>
        </form>

      <?php elseif ($isReset): ?>
        <form method="POST">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="reset_password">
          <input type="hidden" name="token" value="<?php echo htmlspecialchars($_GET['token'] ?? ''); ?>">
          <div style="margin-bottom: 1rem;">
            <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">New Password (min 8 chars)</label>
            <input type="password" name="new_password" required minlength="8" style="width: 100%; padding: 0.75rem 1rem; border-radius: 0.75rem; border: 1px solid var(--border-color); font-size: 0.9rem;">
          </div>
          <button type="submit" class="btn-primary" style="width: 100%; padding: 0.85rem;">Update Password</button>
        </form>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
