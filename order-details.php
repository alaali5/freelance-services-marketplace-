<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php.inc';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

start_session_if_needed();
enforce_session_timeout();

if (empty($_SESSION['user']['user_id'])) {
    header('Location: login.php');
    exit;
}

$uid  = (string)$_SESSION['user']['user_id'];
$role = (string)($_SESSION['user']['role'] ?? 'Guest');

$orderId = trim((string)($_GET['id'] ?? ''));
if ($orderId === '') {
    header('Location: browse-services.php');
    exit;
}

$sqlOrder = "
  SELECT o.*
  FROM orders o
  WHERE o.order_id = :oid
    AND (o.client_id = :uid OR o.freelancer_id = :uid)
  LIMIT 1
";
$stmt = $pdo->prepare($sqlOrder);
$stmt->execute([':oid' => $orderId, ':uid' => $uid]);
$order = $stmt->fetch();

if (!$order) {
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="message-error">Order not found.</div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$sqlItems = "
  SELECT oi.qty, oi.unit_price, oi.line_total, s.title
  FROM order_items oi
  JOIN services s ON oi.service_id = s.service_id
  WHERE oi.order_id = :oid
";
$stmt = $pdo->prepare($sqlItems);
$stmt->execute([':oid' => $orderId]);
$items = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">Order Details</h1>

<div class="profile-card" style="margin-bottom:16px;">
  <div class="profile-main">
    <div><strong>Order ID:</strong> <?= e((string)$order['order_id']) ?></div>
    <div><strong>Status:</strong> <?= e((string)$order['status']) ?></div>
    <div><strong>Order Date:</strong> <?= e((string)$order['order_date']) ?></div>
    <div><strong>Expected:</strong> <?= e((string)$order['expected_delivery']) ?></div>
    <div><strong>Total:</strong> $<?= number_format((float)$order['total_price'], 2) ?></div>
  </div>
</div>

<?php if (empty($items)): ?>
  <div class="empty-state"><p>No items.</p></div>
<?php else: ?>
<div class="table-wrapper">
  <table class="orders-table">
    <thead>
      <tr>
        <th>Service</th>
        <th>Unit</th>
        <th>Qty</th>
        <th>Line</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($items as $it): ?>
        <tr>
          <td><?= e((string)$it['title']) ?></td>
          <td>$<?= number_format((float)$it['unit_price'], 2) ?></td>
          <td><?= (int)$it['qty'] ?></td>
          <td>$<?= number_format((float)$it['line_total'], 2) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
