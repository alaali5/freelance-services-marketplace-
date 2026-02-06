<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php.inc';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

start_session_if_needed();
enforce_session_timeout();

if (empty($_SESSION['user']['user_id']) || ($_SESSION['user']['role'] ?? '') !== 'Freelancer') {
    header('Location: login.php');
    exit;
}

$fid = (string)$_SESSION['user']['user_id'];

$sql = "
  SELECT
    o.order_id, o.status, o.order_date, o.expected_delivery, o.total_price,
    CONCAT(c.first_name,' ',c.last_name) AS client_name
  FROM orders o
  JOIN users c ON o.client_id = c.user_id
  WHERE o.freelancer_id = :fid
  ORDER BY o.order_date DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute([':fid' => $fid]);
$orders = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">Orders Received</h1>

<?php if (empty($orders)): ?>
  <div class="empty-state"><p>No orders yet.</p></div>
<?php else: ?>
<div class="table-wrapper">
  <table class="orders-table">
    <thead>
      <tr>
        <th>Order ID</th>
        <th>Client</th>
        <th>Total</th>
        <th>Status</th>
        <th>Order Date</th>
        <th>Expected</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($orders as $o): ?>
        <tr>
          <td><?= e((string)$o['order_id']) ?></td>
          <td><?= e((string)$o['client_name']) ?></td>
          <td>$<?= number_format((float)$o['total_price'], 2) ?></td>
          <td><?= e((string)$o['status']) ?></td>
          <td><?= e((string)$o['order_date']) ?></td>
          <td><?= e((string)$o['expected_delivery']) ?></td>
          <td>
            <a class="btn btn-secondary btn-sm" href="order-details.php?id=<?= e((string)$o['order_id']) ?>">
              View
            </a>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
