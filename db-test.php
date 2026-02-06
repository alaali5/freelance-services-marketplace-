<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/db.php.inc';

$stmt = $pdo->query("SELECT DATABASE() AS dbname");
$row = $stmt->fetch();
echo "Connected DB: " . htmlspecialchars((string)$row['dbname']);
