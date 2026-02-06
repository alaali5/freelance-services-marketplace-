<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php.inc';
require_once __DIR__ . '/includes/auth.php';

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
enforce_session_timeout();

if (empty($_SESSION['user']['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = (string)$_SESSION['user']['user_id'];

$fileId = (int)($_GET['file_id'] ?? 0);
if ($fileId <= 0) {
    http_response_code(404);
    echo "File not found.";
    exit;
}

$sql = "
    SELECT fa.file_id, fa.order_id, fa.file_path, fa.original_filename,
           o.client_id, o.freelancer_id
    FROM file_attachments fa
    JOIN orders o ON fa.order_id = o.order_id
    WHERE fa.file_id = :fid
    LIMIT 1
";
$stmt = $pdo->prepare($sql);
$stmt->execute([':fid' => $fileId]);
$row = $stmt->fetch();

if (!$row) {
    http_response_code(404);
    echo "File not found.";
    exit;
}

$canAccess = ($userId === (string)$row['client_id']) || ($userId === (string)$row['freelancer_id']);
if (!$canAccess) {
    http_response_code(403);
    echo "Access denied.";
    exit;
}

$relative = (string)$row['file_path']; 
$full = __DIR__ . '/' . ltrim($relative, '/');

if (!is_file($full)) {
    http_response_code(404);
    echo "File missing on server.";
    exit;
}

$filename = (string)$row['original_filename'];

header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($filename) . '"');
header('Content-Length: ' . filesize($full));
header('Pragma: public');

readfile($full);
exit;
