<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php.inc';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
enforce_session_timeout();

// Freelancer only
if (empty($_SESSION['user']['user_id']) || (($_SESSION['user']['role'] ?? '') !== 'Freelancer')) {
    header('Location: login.php');
    exit;
}

$fid = (string)$_SESSION['user']['user_id'];

$stmt = $pdo->prepare("
    SELECT
        service_id,
        title,
        price,
        delivery_time,
        status,
        featured_status,
        created_date
    FROM services
    WHERE freelancer_id = :fid
    ORDER BY created_date DESC
");
$stmt->execute([':fid' => $fid]);
$rows = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">My Services</h1>

<div style="margin-bottom:16px;">
  <a class="btn btn-primary" href="create-service.php">+ Create Service</a>
</div>

<?php if (empty($rows)): ?>
  <div class="empty-state">
    <p>No services yet.</p>
    <div class="muted">Next step: Create Service Listing (Use Case 4).</div>
  </div>
<?php else: ?>
  <div class="services-table-wrapper">
    <table class="services-table">
      <thead>
  <tr>
    <th>Service ID</th>
    <th>Title</th>
    <th>Price</th>
    <th>Delivery</th>
    <th>Status</th>
    <th>Featured</th>
    <th>Created</th>
    <th>Actions</th>
  </tr>
</thead>

<tbody>
<?php foreach ($rows as $r): ?>
  <tr>
    <td><?= e((string)$r['service_id']) ?></td>
    <td><?= e((string)$r['title']) ?></td>
    <td>$<?= number_format((float)$r['price'], 2) ?></td>
    <td><?= (int)$r['delivery_time'] ?> days</td>
    <td><?= e((string)$r['status']) ?></td>
    <td><?= e((string)$r['featured_status']) ?></td>
    <td><?= e((string)$r['created_date']) ?></td>
    <td style="white-space:nowrap;">
      <a class="btn btn-secondary btn-sm" href="service-details.php?id=<?= e((string)$r['service_id']) ?>">View</a>
      <a class="btn btn-primary btn-sm" href="edit-service.php?id=<?= e((string)$r['service_id']) ?>">Edit</a>
    </td>
  </tr>
<?php endforeach; ?>
</tbody>

    </table>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
