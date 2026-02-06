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

cart_clear();

header('Location: cart.php');
exit;
