<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php.inc';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

start_session_if_needed();

if (!empty($_SESSION['user']['user_id'])) {
    enforce_session_timeout();
}

$id = trim($_GET['id'] ?? '');

if ($id === '') {
    header('Location: browse-services.php');
    exit;
}

$sql = "
    SELECT 
        s.*,
        CONCAT(u.first_name, ' ', u.last_name) AS freelancer_name
    FROM services s
    JOIN users u ON s.freelancer_id = u.user_id
    WHERE s.service_id = :id AND s.status = 'Active'
    LIMIT 1
";

$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $id]);
$service = $stmt->fetch();

if (!$service) {
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="message-error">Service not found.</div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// معالجة الصورة
$img = trim((string)($service['image_1'] ?? ''));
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

$isLoggedIn = !empty($_SESSION['user']['user_id']);
$role = $_SESSION['user']['role'] ?? 'Guest';

require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">Service Details</h1>

<div class="service-details-card">
    <div class="service-details-top">
        <div class="service-details-media">
            <img class="service-details-img" 
                 src="<?= e($img) ?>" 
                 alt="<?= e((string)$service['title']) ?>">
        </div>

        <div class="service-details-info">
            <h2><?= e((string)$service['title']) ?></h2>
            <div class="muted">By <?= e((string)$service['freelancer_name']) ?></div>
            
            <div class="service-price">
                $<?= number_format((float)$service['price'], 2) ?>
            </div>
            
            <div class="muted">
                Delivery: <?= (int)$service['delivery_time'] ?> days • 
                Revisions: <?= (int)$service['revisions_included'] ?>
            </div>

            <div class="service-actions">
                <?php if (!$isLoggedIn): ?>
                    <a class="btn btn-primary btn-block" href="login.php">Login to Order</a>
                    <a class="btn btn-secondary btn-block" href="browse-services.php">Back</a>
                
                <?php elseif ($role === 'Client'): ?>
                    <a class="btn btn-primary btn-block" 
                       href="add-to-cart.php?id=<?= e((string)$service['service_id']) ?>">
                        Add to Cart
                    </a>
                    <a class="btn btn-secondary btn-block" href="cart.php">Order Now</a>
                
                <?php else: ?>
                    <div class="message-error">
                        Freelancer accounts cannot add services to cart.
                    </div>
                    <a class="btn btn-secondary btn-block" href="browse-services.php">Back</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <hr>

    <h3>Description</h3>
    <p><?= nl2br(e((string)$service['description'])) ?></p>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>