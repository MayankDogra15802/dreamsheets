<?php
/**
 * DreamSheets - Newsletter Subscription API (JSON)
 * Persists to MySQL newsletter_subscribers table
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$email = trim($input['email'] ?? '');
$source = trim($input['source'] ?? 'website');

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['error' => 'Please enter a valid email address.']);
    exit;
}

$db = Database::getConnection();
if ($db) {
    try {
        $stmt = $db->prepare("
            INSERT INTO `newsletter_subscribers` (`id`, `email`, `source`, `created_at`)
            VALUES (:id, :email, :source, NOW())
            ON DUPLICATE KEY UPDATE `source` = VALUES(`source`)
        ");
        $stmt->execute([
            ':id' => bin2hex(random_bytes(16)),
            ':email' => strtolower($email),
            ':source' => $source
        ]);
    } catch (Exception $e) {
        // Fallback gracefully
    }
}

echo json_encode(['ok' => true, 'message' => 'Thank you for subscribing to DreamSheets!']);
