<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'admin/includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $uploadDir = 'uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $urls = [];
    $files = $_FILES['file'];
    
    // Check if it's a multiple upload or single
    $fileCount = is_array($files['name']) ? count($files['name']) : 1;

    for ($i = 0; $i < $fileCount; $i++) {
        $name = is_array($files['name']) ? $files['name'][$i] : $files['name'];
        $tmpName = is_array($files['tmp_name']) ? $files['tmp_name'][$i] : $files['tmp_name'];
        $error = is_array($files['error']) ? $files['error'][$i] : $files['error'];
        $size = is_array($files['size']) ? $files['size'][$i] : $files['size'];

        if ($error === UPLOAD_ERR_OK) {
            // SECURITY: Size limit (5MB)
            if ($size > 5 * 1024 * 1024) {
                continue;
            }
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            
            // SECURITY: Strict whitelist validation
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
            $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp'];
            
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $tmpName);
            finfo_close($finfo);

            if (!in_array($ext, $allowedExtensions) || !in_array($mimeType, $allowedMimeTypes)) {
                logSecurityEvent("Blocked unauthorized file upload attempt", [
                    'filename' => $name,
                    'extension' => $ext,
                    'mime_type' => $mimeType,
                    'user_id' => $_SESSION['user_id'] ?? 'guest'
                ]);
                continue;
            }

            $newName = 'asset_' . bin2hex(random_bytes(8)) . '.' . $ext;
            $targetPath = $uploadDir . $newName;

            if (move_uploaded_file($tmpName, $targetPath)) {
                $urls[] = 'uploads/' . $newName;
            }
        }
    }

    if (!empty($urls)) {
        echo json_encode(['urls' => $urls]);
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Upload failed']);
    }
    exit;
}

http_response_code(400);
echo json_encode(['error' => 'Invalid request']);
exit;
