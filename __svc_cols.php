<?php
declare(strict_types=1);

ini_set('display_errors','1');
error_reporting(E_ALL);

require_once __DIR__.'/includes/db.php.inc';

$stmt = $pdo->query("DESCRIBE services");
$cols = $stmt->fetchAll(PDO::FETCH_COLUMN);

echo "<pre>";
print_r($cols);
echo "</pre>";
