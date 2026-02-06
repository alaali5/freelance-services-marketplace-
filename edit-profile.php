<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php.inc';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
enforce_session_timeout();

if (empty($_SESSION['user']['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = (string)$_SESSION['user']['user_id'];

$errors = [];

// fetch current user info
$stmt = $pdo->prepare("
    SELECT user_id, first_name, last_name, email, phone, city, status
    FROM users
    WHERE user_id = :uid
    LIMIT 1
");
$stmt->execute([':uid' => $userId]);
$u = $stmt->fetch();

if (!$u || ($u['status'] ?? '') !== 'Active') {
    header('Location: login.php');
    exit;
}

// defaults
$city  = (string)($u['city'] ?? '');
$phone = (string)($u['phone'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $city  = trim((string)($_POST['city'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));

    if ($city === '') {
        $errors['city'] = 'City is required.';
    }

    if ($phone === '' || !is_valid_phone($phone)) {
        $errors['phone'] = 'Phone must be exactly 10 digits.';
    }

    if (empty($errors)) {
        $upd = $pdo->prepare("
            UPDATE users
            SET city = :city,
                phone = :phone
            WHERE user_id = :uid
            LIMIT 1
        ");
        $upd->execute([
            ':city'  => $city,
            ':phone' => $phone,
            ':uid'   => $userId
        ]);

        post_redirect_get("profile.php?id=" . urlencode($userId), [
            'type' => 'success',
            'msg'  => 'Profile updated successfully.'
        ]);
    }
}

require_once __DIR__ . '/includes/header.php';
$flash = get_flash();
?>

<h1 class="page-title">Edit Profile</h1>

<?php if (!empty($flash)): ?>
  <div class="message-success"><?= e((string)$flash['msg']) ?></div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
  <div class="message-error">
    <ul>
      <?php foreach ($errors as $msg): ?>
        <li><?= e($msg) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<form method="post" class="form">

  <label class="form-label">Full Name</label>
  <input class="form-input" value="<?= e($u['first_name'].' '.$u['last_name']) ?>" disabled>

  <label class="form-label">Email</label>
  <input class="form-input" value="<?= e($u['email']) ?>" disabled>

  <label class="form-label">City</label>
  <input class="form-input" name="city" value="<?= e($city) ?>">

  <label class="form-label">Phone</label>
  <input class="form-input" name="phone" value="<?= e($phone) ?>">

  <button class="btn btn-primary" type="submit">Save Changes</button>
  <a class="btn btn-secondary" href="profile.php?id=<?= e($userId) ?>">Cancel</a>

</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
