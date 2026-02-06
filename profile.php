<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php.inc';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

//  only enforce timeout if logged in
if (!empty($_SESSION['user']['user_id'])) {
    enforce_session_timeout();
}

// Flash messages (from post_redirect_get)
$flash = get_flash();

// Get profile id
$id = trim((string)($_GET['id'] ?? ''));
if ($id === '') {
    header('Location: browse-services.php');
    exit;
}

// Fetch user
$stmt = $pdo->prepare("
    SELECT user_id, first_name, last_name, email, phone, country, city, role, profile_photo, registration_date, status
    FROM users
    WHERE user_id = :id
    LIMIT 1
");
$stmt->execute([':id' => $id]);
$u = $stmt->fetch();

// Is owner?
$isOwner = !empty($_SESSION['user']['user_id'])
    && ((string)$_SESSION['user']['user_id'] === (string)$id);

require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">User Profile</h1>

<?php if (!empty($flash)): ?>
  <div class="<?= (($flash['type'] ?? '') === 'success') ? 'message-success' : 'message-error' ?>">
    <?= e((string)($flash['msg'] ?? '')) ?>
  </div>
<?php endif; ?>

<?php if (!$u): ?>
  <div class="message-error">User not found.</div>
<?php else: ?>

  <div class="profile-card">
    <div class="profile-main">
      <h2><?= e(trim((string)$u['first_name'] . ' ' . (string)$u['last_name'])) ?></h2>

      <div class="muted">
        Role: <?= e((string)$u['role']) ?> • Status: <?= e((string)$u['status']) ?>
      </div>

      <div class="muted">
        City: <?= e((string)$u['city']) ?> • Country: <?= e((string)$u['country']) ?>
      </div>

      <div class="muted">
        Member since: <?= e((string)$u['registration_date']) ?>
      </div>

      <?php if ($isOwner): ?>
        <div class="actions-bar">
          <a class="btn btn-primary btn-sm" href="edit-profile.php">Edit Profile</a>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <?php if (($u['role'] ?? '') === 'Freelancer'): ?>
    <?php
      $stmt = $pdo->prepare("
        SELECT service_id, title, price, delivery_time
        FROM services
        WHERE freelancer_id = :fid
          AND status = 'Active'
        ORDER BY created_date DESC
        LIMIT 12
      ");
      $stmt->execute([':fid' => (string)$u['user_id']]);
      $services = $stmt->fetchAll();
    ?>

    <h2 class="section-title">Active Services</h2>

    <?php if (empty($services)): ?>
      <div class="empty-state">
        <p>No active services.</p>
      </div>
    <?php else: ?>
      <div class="services-grid">
        <?php foreach ($services as $s): ?>
          <div class="service-card">
            <h3><?= e((string)$s['title']) ?></h3>
            <div class="muted">
              $<?= number_format((float)$s['price'], 2) ?> • <?= (int)$s['delivery_time'] ?> days
            </div>
            <a class="btn btn-secondary btn-sm"
               href="service-details.php?id=<?= e((string)$s['service_id']) ?>">
              View Service
            </a>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>

<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
