<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php.inc';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
enforce_session_timeout();

// Only Clients
if (empty($_SESSION['user']['user_id']) || ($_SESSION['user']['role'] ?? '') !== 'Client') {
    header('Location: login.php');
    exit;
}

$orderIds = $_SESSION['last_created_orders'] ?? [];
if (!is_array($orderIds)) $orderIds = [];

$orders = [];

if (!empty($orderIds)) {
    $params = [];
    $in = [];
    foreach ($orderIds as $i => $oid) {
        $k = ":oid$i";
        $in[] = $k;
        $params[$k] = $oid;
    }

    $sql = "
        SELECT 
            o.order_id,
            o.status,
            o.price,
            o.expected_delivery,
            s.title AS service_title,
            u.user_id AS freelancer_id,
            CONCAT(u.first_name, ' ', u.last_name) AS freelancer_name
        FROM orders o
        JOIN services s ON o.service_id = s.service_id
        JOIN users u ON o.freelancer_id = u.user_id
        WHERE o.order_id IN (" . implode(',', $in) . ")
        ORDER BY o.order_date DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll();
}

unset($_SESSION['last_created_orders']);

require_once __DIR__ . '/includes/header.php';
?>

<div class="success-banner">
  <h1>Orders Placed Successfully!</h1>
  <p>Your order(s) have been created. You can track them anytime from My Orders.</p>
</div>

<?php if (empty($orders)): ?>
  <div class="empty-state">
    <p>No recent orders found.</p>
  </div>
<?php else: ?>

  <div class="order-cards">
    <?php foreach ($orders as $o): ?>
      <?php
        // On success page: show Pending badge (orange)
        $badgeClass = 'badge badge-pending';
      ?>
      <div class="order-card">
        <div class="order-card-top">
          <div class="order-id">
            Order #<?= e((string)$o['order_id']) ?>
          </div>

          <div class="<?= e($badgeClass) ?>">Pending</div>
        </div>

        <div class="order-body">
          <div class="order-row">
            <span class="label">Service</span>
            <span class="value"><?= e((string)$o['service_title']) ?></span>
          </div>

          <div class="order-row">
            <span class="label">Freelancer</span>
            <span class="value">
              <a class="link" href="profile.php?id=<?= e((string)$o['freelancer_id']) ?>">
                <?= e((string)$o['freelancer_name']) ?>
              </a>
            </span>
          </div>

          <div class="order-row">
            <span class="label">Total</span>
            <span class="value">$<?= number_format((float)$o['price'], 2) ?></span>
          </div>

          <div class="order-row">
            <span class="label">Expected Delivery</span>
            <span class="value"><?= e((string)$o['expected_delivery']) ?></span>
          </div>
        </div>

        <div class="order-actions">
          <a class="btn btn-primary" href="order-details.php?id=<?= e((string)$o['order_id']) ?>">
            View Details
          </a>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

<?php endif; ?>

<div class="success-actions">
  <a class="btn btn-primary btn-lg" href="my-orders.php">View All Orders</a>
  <a class="btn btn-secondary btn-lg" href="browse-services.php">Browse More Services</a>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
