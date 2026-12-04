<?php
/**
 * DreamSheets - Login Dropdown Component
 * Inspired by Flipkart Header Account/Login Dropdown
 * Placed on the left of language & country selectors
 */

$isCustomerLoggedIn = !empty($_SESSION['customer_email']);
$customerName = $_SESSION['customer_name'] ?? 'Account';
$customerEmail = $_SESSION['customer_email'] ?? '';
$displayTriggerText = $isCustomerLoggedIn 
    ? (strlen($customerName) > 10 ? substr($customerName, 0, 9) . '...' : $customerName)
    : t('nav_login_btn', 'Login');

// Capture current page to safely return user here after login or logout
$currentRequestUri = $_SERVER['REQUEST_URI'] ?? '/index.php';
$authRedirectQuery = (strpos($currentRequestUri, 'account.php') === false && !empty($currentRequestUri)) 
    ? '?redirect=' . urlencode($currentRequestUri) 
    : '';
?>
<div class="login-dropdown-wrapper">
  <!-- Trigger Button: Minimalist Standalone Profile Icon (No Text, No Arrow) -->
  <button type="button" 
          id="loginDropdownTrigger" 
          class="action-btn login-trigger-btn <?php echo $isCustomerLoggedIn ? 'is-logged-in' : ''; ?>" 
          aria-haspopup="true" 
          aria-expanded="false" 
          aria-label="<?php echo $isCustomerLoggedIn ? 'User Account Menu (' . htmlspecialchars($customerName) . ')' : 'Customer Account & Login'; ?>"
          title="<?php echo $isCustomerLoggedIn ? 'Account: ' . htmlspecialchars($customerName) : 'Account & Login'; ?>">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
      <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
      <circle cx="12" cy="7" r="4"></circle>
    </svg>
    <?php if ($isCustomerLoggedIn): ?>
      <span class="user-active-dot" aria-hidden="true"></span>
    <?php endif; ?>
  </button>

  <!-- Login Popover Menu -->
  <div id="loginPopover" class="login-popover" role="dialog" aria-label="Customer Account Dropdown">
    <?php if (!$isCustomerLoggedIn): ?>
      <!-- Guest State -->
      <div class="login-popover-top">
        <span class="login-welcome-title"><?php echo t('login_welcome', 'Welcome to DreamSheets'); ?></span>
        <span class="login-welcome-desc"><?php echo t('login_subtext', 'To access account & track orders'); ?></span>
      </div>

      <div class="login-menu-list">
        <!-- 1. Login -->
        <a href="/account.php<?php echo $authRedirectQuery; ?>" class="login-menu-link login-primary-link">
          <span class="login-menu-icon" aria-hidden="true">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
              <polyline points="10 17 15 12 10 7"></polyline>
              <line x1="15" y1="12" x2="3" y2="12"></line>
            </svg>
          </span>
          <span class="login-menu-label"><?php echo t('nav_login', 'Login'); ?></span>
        </a>

        <!-- 2. Create an Account / Sign Up -->
        <a href="/account.php?mode=signup<?php echo $authRedirectQuery ? '&' . substr($authRedirectQuery, 1) : ''; ?>" class="login-menu-link">
          <span class="login-menu-icon" aria-hidden="true">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
              <circle cx="8.5" cy="7" r="4"></circle>
              <line x1="20" y1="8" x2="20" y2="14"></line>
              <line x1="23" y1="11" x2="17" y2="11"></line>
            </svg>
          </span>
          <span class="login-menu-label"><?php echo t('nav_signup', 'Create an Account / Sign Up'); ?></span>
        </a>

        <div class="login-menu-divider"></div>

        <!-- 3. My Profile -->
        <a href="/account.php" class="login-menu-link">
          <span class="login-menu-icon" aria-hidden="true">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="8" r="4"></circle>
              <path d="M6 21v-2a6 6 0 0 1 12 0v2"></path>
            </svg>
          </span>
          <span class="login-menu-label"><?php echo t('nav_my_profile', 'My Profile'); ?></span>
        </a>

        <!-- 4. My Orders -->
        <a href="/account.php#orders" class="login-menu-link">
          <span class="login-menu-icon" aria-hidden="true">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="16.5" y1="9.4" x2="7.5" y2="4.21"></line>
              <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
              <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
              <line x1="12" y1="22.08" x2="12" y2="12"></line>
            </svg>
          </span>
          <span class="login-menu-label"><?php echo t('nav_my_orders', 'My Orders'); ?></span>
        </a>
      </div>

    <?php else: ?>
      <!-- Logged In State -->
      <div class="login-popover-user-badge">
        <div class="login-user-avatar">
          <?php echo strtoupper(substr($customerName, 0, 1)); ?>
        </div>
        <div class="login-user-details">
          <span class="login-user-name">Hello, <?php echo htmlspecialchars($customerName); ?></span>
          <span class="login-user-email"><?php echo htmlspecialchars($customerEmail); ?></span>
        </div>
      </div>

      <div class="login-menu-divider"></div>

      <div class="login-menu-list">
        <!-- 3. My Profile -->
        <a href="/account.php" class="login-menu-link">
          <span class="login-menu-icon" aria-hidden="true">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="8" r="4"></circle>
              <path d="M6 21v-2a6 6 0 0 1 12 0v2"></path>
            </svg>
          </span>
          <span class="login-menu-label"><?php echo t('nav_my_profile', 'My Profile'); ?></span>
        </a>

        <!-- 4. My Orders -->
        <a href="/account.php#orders" class="login-menu-link">
          <span class="login-menu-icon" aria-hidden="true">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="16.5" y1="9.4" x2="7.5" y2="4.21"></line>
              <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
              <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
              <line x1="12" y1="22.08" x2="12" y2="12"></line>
            </svg>
          </span>
          <span class="login-menu-label"><?php echo t('nav_my_orders', 'My Orders'); ?></span>
        </a>

        <div class="login-menu-divider"></div>

        <!-- 5. Logout (Only when the user is logged in) -->
        <a href="/account.php?action=logout&csrf=<?php echo urlencode(csrf_token()); ?><?php echo $authRedirectQuery ? '&' . substr($authRedirectQuery, 1) : ''; ?>" class="login-menu-link login-logout-link">
          <span class="login-menu-icon" aria-hidden="true">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
              <polyline points="16 17 21 12 16 7"></polyline>
              <line x1="21" y1="12" x2="9" y2="12"></line>
            </svg>
          </span>
          <span class="login-menu-label"><?php echo t('nav_logout', 'Logout'); ?></span>
        </a>
      </div>
    <?php endif; ?>
  </div>
</div>
