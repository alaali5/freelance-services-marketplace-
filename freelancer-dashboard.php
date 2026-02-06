<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
enforce_session_timeout();

// Only Freelancer
if (empty($_SESSION['user']['user_id']) || ($_SESSION['user']['role'] ?? '') !== 'Freelancer') {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">Freelancer Dashboard</h1>

<div class="dashboard-cards">

  <a class="dashboard-card" href="my-services.php">
    <h3>My Services</h3>
    <p>View and manage your services</p>
  </a>

  <a class="dashboard-card" href="my-orders.php">
    <h3>My Orders</h3>
    <p>View incoming client orders</p>
  </a>

  <a class="dashboard-card" href="logout.php">
    <h3>Logout</h3>
    <p>Sign out of your account</p>
  </a>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
