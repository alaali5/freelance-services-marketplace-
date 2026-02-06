<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php.inc';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

start_session_if_needed();
enforce_session_timeout();

if (empty($_SESSION['user']['user_id']) || ($_SESSION['user']['role'] ?? '') !== 'Client') {
    header('Location: login.php');
    exit;
}

$clientId = (string)$_SESSION['user']['user_id'];
$cartMap  = cart_get_map(); 

if (empty($cartMap)) {
    header('Location: cart.php');
    exit;
}

$serviceIds = array_keys($cartMap);

$placeholders = [];
$params = [];
foreach ($serviceIds as $i => $sid) {
    $ph = ':sid' . $i;
    $placeholders[] = $ph;
    $params[$ph] = (string)$sid;
}

$sql = "
    SELECT service_id, freelancer_id, title, price, delivery_time
    FROM services
    WHERE status = 'Active'
      AND service_id IN (" . implode(',', $placeholders) . ")
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$services = $stmt->fetchAll();

if (empty($services)) {
    cart_clear();
    header('Location: cart.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        $insOrder = $pdo->prepare("
            INSERT INTO orders (order_id, client_id, freelancer_id, status, order_date, expected_delivery, total_price)
            VALUES (:oid, :cid, :fid, 'Pending', NOW(), :exp, :total)
        ");

        $insItem = $pdo->prepare("
            INSERT INTO order_items (order_id, service_id, qty, unit_price, line_total)
            VALUES (:oid, :sid, :qty, :unit, :line)
        ");

        foreach ($services as $s) {
            $serviceId = (string)$s['service_id'];
            $qty = (int)($cartMap[(int)$serviceId] ?? $cartMap[(int)$s['service_id']] ?? 1);
            if ($qty < 1) $qty = 1;

            $unit = (float)$s['price'];
            $line = $unit * $qty;

            $days = (int)$s['delivery_time'];
            if ($days < 0) $days = 0;
            $dt = new DateTime('now');
            $dt->modify("+{$days} days");
            $expected = $dt->format('Y-m-d H:i:s');

            $orderId = (string)generate_unique_10_digit_id($pdo, 'orders', 'order_id');

            $insOrder->execute([
                ':oid' => $orderId,
                ':cid' => $clientId,
                ':fid' => (string)$s['freelancer_id'],
                ':exp' => $expected,
                ':total' => $line
            ]);

            $insItem->execute([
                ':oid' => $orderId,
                ':sid' => $serviceId,
                ':qty' => $qty,
                ':unit' => $unit,
                ':line' => $line
            ]);
        }

        $pdo->commit();

        cart_clear();
        header('Location: my-orders.php');
        exit;

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $errorMsg = "Checkout failed. Please try again.";
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">Checkout</h1>

<?php if (!empty($errorMsg ?? '')): ?>
  <div class="message-error"><?= e($errorMsg) ?></div>
<?php endif; ?>

<div class="table-wrapper">
  <table class="orders-table">
    <thead>
      <tr>
        <th>Service</th>
        <th>Unit Price</th>
        <th>Qty</th>
        <th>Line Total</th>
      </tr>
    </thead>
    <tbody>
      <?php $grand = 0.0; ?>
      <?php foreach ($services as $s): ?>
        <?php
          $sid = (string)$s['service_id'];
          $qty = (int)($cartMap[(int)$sid] ?? 1);
          if ($qty < 1) $qty = 1;
          $unit = (float)$s['price'];
          $line = $unit * $qty;
          $grand += $line;
        ?>
        <tr>
          <td><?= e((string)$s['title']) ?></td>
          <td>$<?= number_format($unit, 2) ?></td>
          <td><?= (int)$qty ?></td>
          <td>$<?= number_format($line, 2) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="cart-summary" style="max-width:420px;margin-top:16px;">
  <div class="summary-row total">
    <span>Total</span>
    <span>$<?= number_format($grand, 2) ?></span>
  </div>

  <form method="post" action="checkout.php" class="summary-actions">
    <button class="btn btn-primary btn-block" type="submit">Place Order</button>
    <a class="btn btn-secondary btn-block" href="cart.php">Back to Cart</a>
  </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
