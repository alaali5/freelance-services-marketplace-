<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php.inc';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
enforce_session_timeout();

if (empty($_SESSION['user']['user_id']) || (($_SESSION['user']['role'] ?? '') !== 'Freelancer')) {
    header('Location: login.php');
    exit;
}

$fid = (string)$_SESSION['user']['user_id'];
$serviceId = trim((string)($_GET['id'] ?? ''));

if ($serviceId === '') {
    header('Location: my-services.php');
    exit;
}

$errors = [];
$old = [
    'title' => '',
    'category' => '',
    'subcategory' => '',
    'description' => '',
    'price' => '',
    'delivery_time' => '',
    'revisions_included' => '',
    'status' => 'Active',
    'image_1' => '',
    'image_2' => '',
    'image_3' => '',
];

// Fetch service (must belong to logged-in freelancer)
$stmt = $pdo->prepare("
    SELECT service_id, freelancer_id, title, category, subcategory, description,
           price, delivery_time, revisions_included, image_1, image_2, image_3, status
    FROM services
    WHERE service_id = :sid AND freelancer_id = :fid
    LIMIT 1
");
$stmt->execute([':sid' => $serviceId, ':fid' => $fid]);
$s = $stmt->fetch();

if (!$s) {
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="message-error">Service not found (or not yours).</div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// default form values from DB
foreach ($old as $k => $_) {
    if (isset($s[$k])) {
        $old[$k] = trim((string)$s[$k]);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    foreach ($old as $k => $_) {
        $old[$k] = trim((string)($_POST[$k] ?? $old[$k]));
    }

    // Validation (same as create)
    if ($old['title'] === '' || mb_strlen($old['title']) > 200) $errors[] = "Title is required (max 200).";
    if ($old['category'] === '' || mb_strlen($old['category']) > 100) $errors[] = "Category is required (max 100).";
    if ($old['subcategory'] === '' || mb_strlen($old['subcategory']) > 100) $errors[] = "Subcategory is required (max 100).";
    if ($old['description'] === '') $errors[] = "Description is required.";

    if ($old['price'] === '' || !is_numeric($old['price']) || (float)$old['price'] <= 0) $errors[] = "Price must be a positive number.";
    if ($old['delivery_time'] === '' || !ctype_digit($old['delivery_time']) || (int)$old['delivery_time'] <= 0) $errors[] = "Delivery time must be a positive integer.";
    if ($old['revisions_included'] === '' || !ctype_digit($old['revisions_included']) || (int)$old['revisions_included'] < 0) $errors[] = "Revisions must be 0 or more.";

    if ($old['status'] !== 'Active' && $old['status'] !== 'Inactive') $old['status'] = 'Active';

    foreach (['image_1','image_2','image_3'] as $imgKey) {
        if (mb_strlen($old[$imgKey]) > 255) $errors[] = "$imgKey max length 255.";
    }

    if (empty($errors)) {

        $upd = $pdo->prepare("
            UPDATE services
            SET title = :title,
                category = :cat,
                subcategory = :subcat,
                description = :descr,
                price = :price,
                delivery_time = :del,
                revisions_included = :rev,
                image_1 = :img1,
                image_2 = :img2,
                image_3 = :img3,
                status = :status
            WHERE service_id = :sid AND freelancer_id = :fid
            LIMIT 1
        ");

        $upd->execute([
            ':title' => $old['title'],
            ':cat' => $old['category'],
            ':subcat' => $old['subcategory'],
            ':descr' => $old['description'],
            ':price' => (float)$old['price'],
            ':del' => (int)$old['delivery_time'],
            ':rev' => (int)$old['revisions_included'],
            ':img1' => $old['image_1'],
            ':img2' => ($old['image_2'] !== '' ? $old['image_2'] : null),
            ':img3' => ($old['image_3'] !== '' ? $old['image_3'] : null),
            ':status' => $old['status'],
            ':sid' => $serviceId,
            ':fid' => $fid,
        ]);

        header('Location: my-services.php');
        exit;
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">Edit Service Listing</h1>

<?php if (!empty($errors)): ?>
  <div class="message-error">
    <ul class="errors-list">
      <?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<form method="post" action="edit-service.php?id=<?= e($serviceId) ?>" class="form">

  <label class="form-label">Title</label>
  <input class="form-input" name="title" value="<?= e($old['title']) ?>" maxlength="200" required>

  <label class="form-label">Category</label>
  <input class="form-input" name="category" value="<?= e($old['category']) ?>" maxlength="100" required>

  <label class="form-label">Subcategory</label>
  <input class="form-input" name="subcategory" value="<?= e($old['subcategory']) ?>" maxlength="100" required>

  <label class="form-label">Description</label>
  <textarea class="form-input" name="description" rows="5" required><?= e($old['description']) ?></textarea>

  <div class="form-row">
    <div>
      <label class="form-label">Price ($)</label>
      <input class="form-input" name="price" value="<?= e($old['price']) ?>" required>
    </div>
    <div>
      <label class="form-label">Delivery time (days)</label>
      <input class="form-input" name="delivery_time" value="<?= e($old['delivery_time']) ?>" required>
    </div>
    <div>
      <label class="form-label">Revisions included</label>
      <input class="form-input" name="revisions_included" value="<?= e($old['revisions_included']) ?>" required>
    </div>
  </div>

  <label class="form-label">Image 1 (path)</label>
  <input class="form-input" name="image_1" value="<?= e($old['image_1']) ?>" maxlength="255">

  <label class="form-label">Image 2 (optional)</label>
  <input class="form-input" name="image_2" value="<?= e($old['image_2']) ?>" maxlength="255">

  <label class="form-label">Image 3 (optional)</label>
  <input class="form-input" name="image_3" value="<?= e($old['image_3']) ?>" maxlength="255">

  <label class="form-label">Status</label>
  <select class="form-input" name="status">
    <option value="Active" <?= $old['status']==='Active'?'selected':'' ?>>Active</option>
    <option value="Inactive" <?= $old['status']==='Inactive'?'selected':'' ?>>Inactive</option>
  </select>

  <button class="btn btn-primary" type="submit">Save Changes</button>
  <a class="btn btn-secondary" href="my-services.php">Cancel</a>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
