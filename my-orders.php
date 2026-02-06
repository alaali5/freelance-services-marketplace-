<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php.inc';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

start_session_if_needed();
enforce_session_timeout();

if (empty($_SESSION['user']['user_id']) || (($_SESSION['user']['role'] ?? '') !== 'Client')) {
    header('Location: login.php');
    exit;
}

$uid = (string)$_SESSION['user']['user_id'];


$sql = "
  SELECT
    o.order_id,
    o.status,
    o.order_date,
    o.expected_delivery,
    CONCAT(u.first_name,' ',u.last_name) AS freelancer_name
  FROM orders o
  JOIN users u ON o.freelancer_id = u.user_id
  WHERE o.client_id = :uid
  ORDER BY o.order_date DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([':uid' => $uid]);
$orders = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">My Orders</h1>

<?php if (empty($orders)): ?>
  <div class="empty-state">
    <p>No orders found.</p>
    <a class="btn btn-primary" href="browse-services.php">Browse Services</a>
  </div>
<?php else: ?>
<div class="table-wrapper">
  <table class="orders-table">
    <thead>
      <tr>
        <th>Order ID</th>
        <th>Freelancer</th>
        <th>Status</th>
        <th>Order Date</th>
        <th>Expected Delivery</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($orders as $o): ?>
        <tr>
          <td><?= e((string)$o['order_id']) ?></td>
          <td><?= e((string)$o['freelancer_name']) ?></td>
          <td><?= e((string)$o['status']) ?></td>
          <td><?= e((string)$o['order_date']) ?></td>
          <td><?= e((string)$o['expected_delivery']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
