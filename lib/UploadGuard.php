<?php
/**
 * DreamSheets - Secure File Upload Validator & Storage Guard
 * Prevents arbitrary PHP upload, MIME spoofing, path traversal, and oversized files.
 */

class UploadGuard {
    private const ALLOWED_MIME_MAP = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    private const MAX_BYTES = 5 * 1024 * 1024; // 5 MB

    /**
     * Validate and safely store an uploaded image file.
     * Returns ['ok' => true, 'path' => ..., 'filename' => ...] or ['ok' => false, 'error' => ...].
     */
    public static function storeImage(array $file, string $subDir = 'products'): array {
        if (empty($file) || !isset($file['error']) || is_array($file['error'])) {
            return ['ok' => false, 'error' => 'Invalid upload payload.'];
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'File upload failed with code ' . (int)$file['error']];
        }
        if (($file['size'] ?? 0) <= 0 || $file['size'] > self::MAX_BYTES) {
            return ['ok' => false, 'error' => 'File size must be between 1 byte and 5 MB.'];
        }
        if (!is_uploaded_file($file['tmp_name'])) {
            return ['ok' => false, 'error' => 'Possible file upload attack detected.'];
        }

        // Verify real MIME type from file magic bytes (not browser Content-Type)
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!isset(self::ALLOWED_MIME_MAP[$mime])) {
            return ['ok' => false, 'error' => 'Unsupported file type. Only JPG, PNG, and WEBP images are allowed.'];
        }

        // Verify original extension is also safe (block double-extensions like .php.jpg)
        $origName = basename((string)($file['name'] ?? ''));
        if (preg_match('/\.(php\d*|phtml|phar|exe|sh|bat|js|html?)\b/i', $origName)) {
            return ['ok' => false, 'error' => 'Dangerous filename rejected.'];
        }

        $safeExt = self::ALLOWED_MIME_MAP[$mime];
        $safeSub = preg_replace('/[^a-zA-Z0-9_-]/', '', $subDir) ?: 'misc';
        $targetDir = dirname(__DIR__) . '/public/uploads/' . $safeSub;
        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0750, true);
        }

        $newFilename = bin2hex(random_bytes(16)) . '.' . $safeExt;
        $destPath = $targetDir . '/' . $newFilename;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            return ['ok' => false, 'error' => 'Failed to save uploaded file.'];
        }
        @chmod($destPath, 0640);

        return [
            'ok' => true,
            'filename' => $newFilename,
            'url' => '/public/uploads/' . $safeSub . '/' . $newFilename,
        ];
    }
}
