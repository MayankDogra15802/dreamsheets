<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$token = $_POST['csrf_token'] ?? $_GET['csrf'] ?? '';
if (!empty($_SESSION['admin_logged_in']) && verify_csrf_token($token)) {
    log_admin_audit('ADMIN_LOGOUT', $_SESSION['admin_email'] ?? '', 'Signed out cleanly');
    destroy_admin_session();
}
header('Location: ' . get_admin_login_url());
exit;
