<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php.inc';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

start_session_if_needed();
if (!empty($_SESSION['user']['user_id'])) {
    enforce_session_timeout();
}

$q = trim((string)($_GET['q'] ?? ''));

if ($q !== '') {
    $sql = "
        SELECT
            s.service_id,
            s.title,
            s.description,
            s.price,
            s.delivery_time,
            s.image_1,
            u.user_id AS freelancer_id,
            CONCAT(u.first_name,' ',u.last_name) AS freelancer_name
        FROM services s
        JOIN users u ON u.user_id = s.freelancer_id
        WHERE s.status = 'Active'
          AND (
              s.title LIKE :q
              OR s.category LIKE :q
              OR s.subcategory LIKE :q
              OR CONCAT(u.first_name,' ',u.last_name) LIKE :q
          )
        ORDER BY s.created_date DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':q' => '%' . $q . '%']);
} else {
    $sql = "
        SELECT
            s.service_id,
            s.title,
            s.description,
            s.price,
            s.delivery_time,
            s.image_1,
            u.user_id AS freelancer_id,
            CONCAT(u.first_name,' ',u.last_name) AS freelancer_name
        FROM services s
        JOIN users u ON u.user_id = s.freelancer_id
        WHERE s.status = 'Active'
        ORDER BY s.created_date DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
}

$services = $stmt->fetchAll();

$isClient = !empty($_SESSION['user']['user_id']) && (($_SESSION['user']['role'] ?? '') === 'Client');

require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">Browse Services</h1>

<?php if (empty($services)): ?>
  <div class="empty-state">
    <p>No services available<?= $q !== '' ? ' for your search.' : ' at the moment.' ?></p>
    <?php if ($q !== ''): ?>
      <a class="btn btn-secondary" href="browse-services.php">Clear search</a>
    <?php endif; ?>
  </div>

<?php else: ?>

<div class="services-table-wrapper">
  <table class="services-table">
    <thead>
      <tr>
        <th>Service</th>
        <th>Freelancer</th>
        <th>Price</th>
        <th>Delivery</th>
        <th>Action</th>
      </tr>
    </thead>

    <tbody>
    <?php foreach ($services as $service): ?>
      <?php
        // ===== Image path fixing (SERVER SAFE) =====
        $img = trim((string)($service['image_1'] ?? ''));
        $img = str_replace('\\', '/', $img);

        $fallback = 'assets/images/services/service-1.jpg';

        if ($img === '') {
            $img = $fallback;
        } else {
            $img = ltrim($img, '/');

            // If only filename, assume it belongs to assets/images/services/
            if (strpos($img, '/') === false) {
                $img = 'assets/images/services/' . $img;
            }
        }

        // Check if file exists under this project folder
        $imgFsPath = __DIR__ . '/' . $img;
        if (!is_file($imgFsPath)) {
            $img = $fallback;
        }

        // ===== Description trim without mb_* =====
        $description = (string)($service['description'] ?? '');
        if (strlen($description) > 120) {
            $description = substr($description, 0, 117) . '...';
        }
      ?>

      <tr>
        <td class="service-cell">
          <div class="service-info">
            <img
              src="<?= e($img) ?>"
              alt="<?= e((string)($service['title'] ?? '')) ?>"
              class="service-thumb"
            >

            <div>
              <strong><?= e((string)($service['title'] ?? '')) ?></strong>
              <p class="muted"><?= e($description) ?></p>
            </div>
          </div>
        </td>

        <td><?= e((string)($service['freelancer_name'] ?? '')) ?></td>

        <td class="price">
          $<?= number_format((float)($service['price'] ?? 0), 2) ?>
        </td>

        <td><?= (int)($service['delivery_time'] ?? 0) ?> days</td>

        <td>
          <a class="btn btn-secondary btn-sm"
             href="service-details.php?id=<?= e((string)($service['service_id'] ?? '')) ?>">
            View
          </a>

          <?php if ($isClient): ?>
            <a class="btn btn-primary btn-sm"
               href="add-to-cart.php?id=<?= e((string)($service['service_id'] ?? '')) ?>">
              Add to Cart
            </a>
          <?php endif; ?>
        </td>
      </tr>

    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
