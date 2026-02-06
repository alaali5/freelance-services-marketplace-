<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php.inc';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
enforce_session_timeout();

if (empty($_SESSION['user']['user_id']) || ($_SESSION['user']['role'] ?? '') !== 'Client') {
    header('Location: login.php');
    exit;
}

$cart = $_SESSION['cart'] ?? [];
if (empty($cart) || !is_array($cart)) {
    header('Location: cart.php');
    exit;
}

$requirements  = trim((string)($_POST['requirements'] ?? ''));
$paymentMethod = trim((string)($_POST['payment_method'] ?? ''));

$errors = [];
$old = [
    'requirements'   => $requirements,
    'payment_method' => $paymentMethod,
];

if ($requirements === '') {
    $errors['requirements'] = 'Requirements are required.';
}
if ($paymentMethod === '') {
    $errors['payment_method'] = 'Please select a payment method.';
}

if (!empty($_FILES['req_files']) && is_array($_FILES['req_files']['name'])) {
    $count = count($_FILES['req_files']['name']);
    if ($count > 3) {
        $errors['files'] = 'You can upload up to 3 files only.';
    }
}

if (!empty($errors)) {
    $_SESSION['checkout_errors'] = $errors;
    $_SESSION['checkout_old']    = $old;
    header('Location: checkout.php');
    exit;
}

$clientId = (string)$_SESSION['user']['user_id'];

$ids = array_keys($cart);
$params = [];
$in = [];

foreach ($ids as $i => $id) {
    $k = ":id$i";
    $in[] = $k;
    $params[$k] = $id;
}

$sql = "
    SELECT service_id, freelancer_id, price, delivery_time, revisions_included, title
    FROM services
    WHERE service_id IN (" . implode(',', $in) . ")
      AND status='Active'
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$services = $stmt->fetchAll();

if (empty($services)) {
    $_SESSION['checkout_errors'] = ['global' => 'No valid services found in your cart.'];
    $_SESSION['checkout_old']    = $old;
    header('Location: checkout.php');
    exit;
}

$allowedExt = ['pdf','doc','docx','png','jpg','jpeg'];
$createdOrders = [];

$pdo->beginTransaction();

try {
    foreach ($services as $s) {
        $serviceId = (string)$s['service_id'];
        $orderId   = generate_unique_10_digit_id($pdo, 'orders', 'order_id');

        $price        = (float)$s['price'];
        $deliveryTime = (int)$s['delivery_time'];
        $revs         = (int)$s['revisions_included'];
        $serviceTitle = (string)($s['title'] ?? '');

        $expected = (new DateTime())->modify('+' . $deliveryTime . ' days')->format('Y-m-d');

        $ins = $pdo->prepare("
            INSERT INTO orders
              (order_id, client_id, freelancer_id, service_id,
               service_title, price, delivery_time, revisions_included,
               requirements, status, payment_method, expected_delivery)
            VALUES
              (:oid, :cid, :fid, :sid,
               :stitle, :price, :dt, :rev,
               :req, 'Pending', :pm, :exp)
        ");
        $ins->execute([
            ':oid'    => $orderId,
            ':cid'    => $clientId,
            ':fid'    => (string)$s['freelancer_id'],
            ':sid'    => $serviceId,
            ':stitle' => $serviceTitle,
            ':price'  => $price,
            ':dt'     => $deliveryTime,
            ':rev'    => $revs,
            ':req'    => $requirements,
            ':pm'     => $paymentMethod,
            ':exp'    => $expected,
        ]);

        $fsDir = __DIR__ . "/uploads/orders/$orderId/requirements/";
        if (!is_dir($fsDir)) {
            mkdir($fsDir, 0755, true);
        }

        if (!empty($_FILES['req_files']) && is_array($_FILES['req_files']['name'])) {
            $names = $_FILES['req_files']['name'];
            $tmp   = $_FILES['req_files']['tmp_name'];
            $sizes = $_FILES['req_files']['size'];
            $errs  = $_FILES['req_files']['error'];
            $types = $_FILES['req_files']['type'] ?? [];

            $max = min(count($names), 3);

            for ($i = 0; $i < $max; $i++) {
                if ((int)$errs[$i] !== UPLOAD_ERR_OK) continue;
                if ((int)$sizes[$i] <= 0) continue;

                $orig = basename((string)$names[$i]);
                $ext  = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
                if (!in_array($ext, $allowedExt, true)) continue;

                $newName = uniqid('req_', true) . '.' . $ext;
                $destFs  = $fsDir . $newName;

                if (move_uploaded_file((string)$tmp[$i], $destFs)) {
                    $webPath = "uploads/orders/$orderId/requirements/$newName";

                    $mime = 'application/octet-stream';
                    if (is_array($types) && isset($types[$i]) && trim((string)$types[$i]) !== '') {
                        $mime = (string)$types[$i];
                    }

                    $fins = $pdo->prepare("
                        INSERT INTO file_attachments
                          (order_id, file_path, original_filename, file_size, mime_type, file_type)
                        VALUES
                          (:oid, :path, :orig, :size, :mime, 'requirement')
                    ");
                    $fins->execute([
                        ':oid'  => $orderId,
                        ':path' => $webPath,
                        ':orig' => $orig,
                        ':size' => (int)$sizes[$i],
                        ':mime' => $mime,
                    ]);
                }
            }
        }

        $createdOrders[] = $orderId;
    }

    $pdo->commit();
} catch (Throwable $t) {
    $pdo->rollBack();

    $_SESSION['checkout_errors'] = ['global' => 'Something went wrong while placing your order. Please try again.'];
    $_SESSION['checkout_old']    = $old;
    header('Location: checkout.php');
    exit;
}

/** Clear cart + store created orders for success page */
$_SESSION['cart'] = [];
$_SESSION['last_created_orders'] = $createdOrders;

header('Location: order-success.php');
exit;
