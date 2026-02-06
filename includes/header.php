<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}



if (!empty($_SESSION['user']['user_id'])) {
    enforce_session_timeout();
}

$current = basename($_SERVER['PHP_SELF']);

$isLoggedIn = !empty($_SESSION['user']['user_id']);
$role = (string)($_SESSION['user']['role'] ?? 'Guest');

$fullName =
    (string)($_SESSION['user']['full_name'] ?? '')
    ?: (string)($_SESSION['user']['name'] ?? '')
    ?: trim((string)($_SESSION['user']['first_name'] ?? '') . ' ' . (string)($_SESSION['user']['last_name'] ?? ''))
    ?: 'Guest';

$cartCount = 0;
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $qty) {
        $q = (int)$qty;
        if ($q > 0) {
            $cartCount += $q;
        }
    }
}

$roleClass = '';
if ($role === 'Client') {
    $roleClass = 'client';
} elseif ($role === 'Freelancer') {
    $roleClass = 'freelancer';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Freelance Services Marketplace</title>

  <link rel="stylesheet" href="assets/css/style.css" />
</head>
<body>

<header class="site-header">
  <div class="header-inner">
    <div class="logo-area">
      <a class="logo" href="browse-services.php" aria-label="Home">FSM</a>
      <span class="logo-text">Freelance Services Marketplace</span>
    </div>

    <form class="header-search" method="get" action="browse-services.php">
      <input type="search" name="q" placeholder="Search services..." value="<?= e((string)($_GET['q'] ?? '')) ?>" />
      <button type="submit">Search</button>
    </form>

    <div class="header-actions">
      <?php if (!$isLoggedIn): ?>
        <a class="btn btn-link" href="register.php">Register</a>
        <a class="btn btn-primary" href="login.php">Login</a>
      <?php else: ?>

        <div class="user-card <?= e($roleClass) ?>">
          <div class="user-name"><?= e($fullName) ?></div>
          <div class="user-role"><?= e($role) ?></div>
        </div>

        <?php if ($role === 'Client'): ?>
          <a class="cart-link" href="cart.php" aria-label="Cart">
            🛒
            <span class="cart-count"><?= (int)$cartCount ?></span>
          </a>
        <?php endif; ?>

        <a class="btn btn-link" href="logout.php">Logout</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<div class="layout">
  <nav class="side-nav" aria-label="Main navigation">
    <ul class="nav-list">
      <li>
        <a class="nav-link <?= $current === 'browse-services.php' ? 'active' : '' ?>" href="browse-services.php">
          Browse Services
        </a>
      </li>

      <?php if (!$isLoggedIn): ?>
        <li><a class="nav-link <?= $current === 'login.php' ? 'active' : '' ?>" href="login.php">Login</a></li>
        <li><a class="nav-link <?= $current === 'register.php' ? 'active' : '' ?>" href="register.php">Register</a></li>

      <?php else: ?>
        <?php if ($role === 'Client'): ?>
          <li><a class="nav-link <?= $current === 'my-orders.php' ? 'active' : '' ?>" href="my-orders.php">My Orders</a></li>
          <li><a class="nav-link <?= $current === 'cart.php' ? 'active' : '' ?>" href="cart.php">Cart</a></li>
          <li><a class="nav-link <?= $current === 'profile.php' ? 'active' : '' ?>" href="profile.php?id=<?= e((string)($_SESSION['user']['user_id'] ?? '')) ?>">My Profile</a></li>

        <?php else: ?>
          <li><a class="nav-link <?= $current === 'freelancer-dashboard.php' ? 'active' : '' ?>" href="freelancer-dashboard.php">Dashboard</a></li>
          <li><a class="nav-link <?= $current === 'my-services.php' ? 'active' : '' ?>" href="my-services.php">My Services</a></li>

          <li><a class="nav-link <?= $current === 'create-service.php' ? 'active' : '' ?>" href="create-service.php">Create Service</a></li>

          <li><a class="nav-link <?= $current === 'profile.php' ? 'active' : '' ?>" href="profile.php?id=<?= e((string)($_SESSION['user']['user_id'] ?? '')) ?>">My Profile</a></li>
        <?php endif; ?>
      <?php endif; ?>
    </ul>
  </nav>

  <main class="main-content">
