<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php.inc';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
enforce_session_timeout();

if (empty($_SESSION['user']['user_id']) || (($_SESSION['user']['role'] ?? '') !== 'Client')) {
    header('Location: login.php');
    exit;
}


$cartMap = cart_get_map();              
$serviceIds = array_keys($cartMap);     

$items = [];
$total = 0.0;

if (!empty($serviceIds)) {
    $placeholders = [];
    $params = [];
    foreach ($serviceIds as $i => $sid) {
        $key = ':id' . $i;
        $placeholders[] = $key;
        $params[$key] = $sid;
    }

    $sql = "
        SELECT
            service_id,
            title,
            price,
            delivery_time,
            image_1
        FROM services
        WHERE status = 'Active'
          AND service_id IN (" . implode(',', $placeholders) . ")
        ORDER BY title
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $services = $stmt->fetchAll();

    foreach ($services as $s) {
        $sid = (int)$s['service_id'];
        $qty = (int)($cartMap[$sid] ?? 0);
        if ($qty <= 0) continue;

        $price = (float)$s['price'];
        $lineTotal = $price * $qty;
        $total += $lineTotal;

        // ------- image handling like browse-services -------
        $img = trim((string)($s['image_1'] ?? ''));
        $img = str_replace('\\', '/', $img);
        $fallback = 'assets/images/services/service-1.jpg';

        if ($img === '') {
            $img = $fallback;
        } else {
            $img = ltrim($img, '/');
            if (strpos($img, '/') === false) {
                $img = 'assets/images/services/' . $img;
            }
            if (!file_exists(__DIR__ . '/' . $img)) {
                $img = $fallback;
            }
        }

        $items[] = [
            'service_id' => $sid,
            'qty' => $qty,
            'title' => (string)$s['title'],
            'price' => $price,
            'delivery_time' => (int)$s['delivery_time'],
            'image_1' => $img,
            'line_total' => $lineTotal,
        ];
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">Shopping Cart</h1>

<?php if (empty($items)): ?>
  <div class="empty-state">
    <p>Your cart is empty.</p>
    <a class="btn btn-primary" href="browse-services.php">Browse Services</a>
  </div>
<?php else: ?>

<div class="cart-layout">
  <div>
    <table class="cart-table">
      <thead>
        <tr>
          <th>Service</th>
          <th>Price</th>
          <th>Qty</th>
          <th>Total</th>
          <th>Actions</th>
        </tr>
      </thead>

      <tbody>
      <?php foreach ($items as $it): ?>
        <tr>
          <td>
            <div class="cart-item">
              <img class="cart-thumb"
                   src="<?= e($it['image_1']) ?>"
                   alt="<?= e($it['title']) ?>">
              <div>
                <strong><?= e($it['title']) ?></strong><br>
                <span class="muted"><?= (int)$it['delivery_time'] ?> days delivery</span>
              </div>
            </div>
          </td>

          <td>$<?= number_format((float)$it['price'], 2) ?></td>
          <td><?= (int)$it['qty'] ?></td>
          <td>$<?= number_format((float)$it['line_total'], 2) ?></td>

          <td>
            <a class="btn btn-secondary btn-sm"
               href="remove-from-cart.php?id=<?= e((string)$it['service_id']) ?>"
               onclick="return true;">
              Remove
            </a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="cart-summary">
    <div class="summary-row total">
      <span>Total</span>
      <span>$<?= number_format($total, 2) ?></span>
    </div>

    <div class="summary-actions">
      <a class="btn btn-primary btn-block" href="checkout.php">Proceed to Checkout</a>
      <a class="btn btn-secondary btn-block" href="browse-services.php">Continue Shopping</a>
      <a class="btn btn-secondary btn-block" href="clear-cart.php">Clear Cart</a>
    </div>
  </div>
</div>

<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
