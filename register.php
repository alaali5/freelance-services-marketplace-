<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php.inc';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
enforce_session_timeout();

$errors = [];
$success = false;

$full_name = '';
$email = '';
$phone = '';
$role = '';
$city = '';
$bio = '';
$age_ok = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = (string)($_POST['password'] ?? '');
    $confirm   = (string)($_POST['confirm_password'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $role      = (string)($_POST['role'] ?? '');
    $city      = (string)($_POST['city'] ?? '');
    $bio       = trim((string)($_POST['bio'] ?? ''));
    $age_ok    = isset($_POST['age_ok']);

    // Full name
    if ($full_name === '' || !is_valid_full_name($full_name)) {
        $errors['full_name'] = 'Full Name must be 2–50 letters only.';
    }

    // Email
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Invalid email address.';
    } else {
        $stmt = $pdo->prepare("SELECT 1 FROM users WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        if ($stmt->fetch()) {
            $errors['email'] = 'Email already registered.';
        }
    }

    // Password
    if ($password === '' || !is_valid_password($password)) {
        $errors['password'] = 'Password must be strong (8 chars, upper, lower, number, special).';
    }

    // Confirm password
    if ($confirm !== $password) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    // Phone
    if ($phone === '' || !is_valid_phone($phone)) {
        $errors['phone'] = 'Phone must be exactly 10 digits.';
    }

    // Role
    if ($role !== 'Client' && $role !== 'Freelancer') {
        $errors['role'] = 'Please choose account type.';
    }

    // City
    if ($city === '') {
        $errors['city'] = 'Please select a city.';
    }

    // Bio
    if (strlen($bio) > 500) {
        $errors['bio'] = 'Bio max 500 characters.';
    }
    if ($role === 'Freelancer' && $bio === '') {
        $errors['bio'] = 'Bio is required for Freelancer.';
    }

    // Age
    if (!$age_ok) {
        $errors['age_ok'] = 'You must be 18+.';
    }

    // INSERT
    if (empty($errors)) {

        [$first_name, $last_name] = split_full_name($full_name);
        $user_id = generate_unique_10_digit_id($pdo, 'users', 'user_id');
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("
            INSERT INTO users
            (user_id, first_name, last_name, email, password, phone, country, city, role, status, profile_photo, registration_date)
            VALUES
            (:user_id, :first_name, :last_name, :email, :password, :phone, 'Palestine', :city, :role, 'Active', NULL, NOW())
        ");

        $stmt->execute([
            ':user_id'    => $user_id,
            ':first_name' => $first_name,
            ':last_name'  => $last_name,
            ':email'      => $email,
            ':password'   => $hash,
            ':phone'      => $phone,
            ':city'       => $city,
            ':role'       => $role
        ]);

        $success = true;
        header("Refresh:2; url=login.php");
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="form-container">
  <h1>Register</h1>

  <?php if ($success): ?>
    <div class="message-success">Account created successfully. Redirecting to login…</div>
  <?php endif; ?>

  <?php if (!empty($errors)): ?>
    <div class="message-error">
      <ul class="errors-list">
        <?php foreach ($errors as $e): ?>
          <li><?= e($e) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="post" novalidate>

    <div class="form-group">
      <label class="form-label">Full Name</label>
      <input class="form-input" name="full_name" value="<?= e($full_name) ?>">
    </div>

    <div class="form-group">
      <label class="form-label">Email</label>
      <input class="form-input" type="email" name="email" value="<?= e($email) ?>">
    </div>

    <div class="form-group">
      <label class="form-label">Password</label>
      <input class="form-input" type="password" name="password">
    </div>

    <div class="form-group">
      <label class="form-label">Confirm Password</label>
      <input class="form-input" type="password" name="confirm_password">
    </div>

    <div class="form-group">
      <label class="form-label">Phone</label>
      <input class="form-input" name="phone" value="<?= e($phone) ?>">
    </div>

    <div class="form-group">
      <label>Account Type</label><br>
      <label><input type="radio" name="role" value="Client"> Client</label>
      <label><input type="radio" name="role" value="Freelancer"> Freelancer</label>
    </div>

    <div class="form-group">
      <label class="form-label">City</label>
      <input class="form-input" name="city" value="<?= e($city) ?>">
    </div>

    <div class="form-group">
      <label class="form-label">Bio</label>
      <textarea class="form-input" name="bio"><?= e($bio) ?></textarea>
    </div>

    <div class="form-group">
      <label>
        <input type="checkbox" name="age_ok" <?= $age_ok ? 'checked' : '' ?>>
        I am 18+
      </label>
    </div>

    <button class="btn btn-primary btn-block">Register</button>
  </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
