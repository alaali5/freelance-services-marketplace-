<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
enforce_session_timeout();

if (empty($_SESSION['user']['user_id']) || (($_SESSION['user']['role'] ?? '') !== 'Client')) {
    header('Location: login.php');
    exit;
}

$serviceId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($serviceId > 0) {
    cart_remove($serviceId);
}

header('Location: cart.php');
exit;
