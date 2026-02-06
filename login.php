<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php.inc';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

start_session_if_needed();
enforce_session_timeout();

$errors = [];
$email = '';

const WINDOW_SECONDS = 15 * 60;   // 15 minutes
const LOCK_SECONDS   = 30 * 60;   // 30 minutes
const MAX_ATTEMPTS   = 5;

if (!isset($_SESSION['login_sec'])) {
    $_SESSION['login_sec'] = [
        'attempts'   => [],
        'lock_until' => []
    ];
}

function clean_old_attempts(array $times): array
{
    $now = time();
    $out = [];
    foreach ($times as $t) {
        $t = (int)$t;
        if (($now - $t) <= WINDOW_SECONDS) {
            $out[] = $t;
        }
    }
    return array_values($out);
}

function is_locked(string $email): array
{
    $lockUntil = (int)($_SESSION['login_sec']['lock_until'][$email] ?? 0);
    if ($lockUntil > time()) {
        $mins = (int)ceil(($lockUntil - time()) / 60);
        return [true, $mins];
    }
    return [false, 0];
}

function record_failure(string $email): array
{
    $now = time();

    $arr = $_SESSION['login_sec']['attempts'][$email] ?? [];
    if (!is_array($arr)) $arr = [];

    $arr = clean_old_attempts($arr);
    $arr[] = $now;

    $_SESSION['login_sec']['attempts'][$email] = $arr;

    $count = count($arr);
    if ($count >= MAX_ATTEMPTS) {
        $_SESSION['login_sec']['lock_until'][$email] = $now + LOCK_SECONDS;
        return ['locked' => true, 'count' => $count];
    }
    return ['locked' => false, 'count' => $count];
}

function clear_security(string $email): void
{
    unset($_SESSION['login_sec']['attempts'][$email], $_SESSION['login_sec']['lock_until'][$email]);
}

function lower_email(string $email): string
{
    $email = trim($email);
    // mbstring may be disabled on server
    if (function_exists('mb_strtolower')) {
        return mb_strtolower($email, 'UTF-8');
    }
    return strtolower($email);
}

if (!empty($_GET['expired'])) {
    $errors['global'] = 'Your session expired. Please login again.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = lower_email((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email.';
    }
    if ($password === '') {
        $errors['password'] = 'Password is required.';
    }

    if (empty($errors['email'])) {
        [$locked, $mins] = is_locked($email);
        if ($locked) {
            $errors['global'] = "Account temporarily locked. Please try again in {$mins} minutes.";
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("
            SELECT user_id, first_name, last_name, email, password, role, status, profile_photo
            FROM users
            WHERE email = :email
            LIMIT 1
        ");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        $valid = false;
        if ($user && (string)($user['status'] ?? '') === 'Active') {
            $hash = (string)($user['password'] ?? '');
            if ($hash !== '' && password_verify($password, $hash)) {
                $valid = true;
            }
        }

        if (!$valid) {
            $sec = record_failure($email);

            if (!empty($sec['locked'])) {
                $errors['global'] = "Account temporarily locked. Please try again in 30 minutes.";
            } else {
                $errors['global'] = "Invalid email or password.";

                $attempts = $_SESSION['login_sec']['attempts'][$email] ?? [];
                if (!is_array($attempts)) $attempts = [];
                $attempts = clean_old_attempts($attempts);
                $count = count($attempts);

                if ($count >= 3) {
                    $errors['remaining'] = "Remaining attempts: " . (MAX_ATTEMPTS - $count);
                }
            }
        } else {
            clear_security($email);

            $fullName = trim((string)($user['first_name'] ?? '') . ' ' . (string)($user['last_name'] ?? ''));
            if ($fullName === '') $fullName = 'User';

            $_SESSION['user'] = [
                'user_id'       => $user['user_id'],
                'role'          => $user['role'],
                'full_name'     => $fullName,
                'profile_photo' => $user['profile_photo'] ?? null
            ];
            $_SESSION['last_activity'] = time();

            if ((string)($user['role'] ?? '') === 'Client' && !isset($_SESSION['cart'])) {
                $_SESSION['cart'] = [];
            }

            if ((string)($user['role'] ?? '') === 'Client') {
                header('Location: browse-services.php');
                exit;
            }

            header('Location: freelancer-dashboard.php');
            exit;
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="form-container" data-size="sm">
  <h1>Login to Your Account</h1>

  <?php if (!empty($errors['global'])): ?>
    <div class="message-error"><?= e($errors['global']) ?></div>
  <?php endif; ?>

  <?php if (!empty($errors['remaining'])): ?>
    <div class="message-error"><?= e($errors['remaining']) ?></div>
  <?php endif; ?>

  <form method="post" action="login.php" novalidate>
    <div class="form-group">
      <label class="form-label" for="email">Email</label>
      <input class="form-input <?= isset($errors['email']) ? 'input-error' : '' ?>"
             type="email" id="email" name="email" value="<?= e($email) ?>">
      <?php if (isset($errors['email'])): ?>
        <div class="form-error"><?= e($errors['email']) ?></div>
      <?php endif; ?>
    </div>

    <div class="form-group">
      <label class="form-label" for="password">Password</label>
      <input class="form-input <?= isset($errors['password']) ? 'input-error' : '' ?>"
             type="password" id="password" name="password" value="">
      <?php if (isset($errors['password'])): ?>
        <div class="form-error"><?= e($errors['password']) ?></div>
      <?php endif; ?>
    </div>

    <div class="form-actions">
      <button class="btn btn-primary form-button" type="submit">Login</button>
    </div>

    <p class="form-hint">
      <a href="#" class="link">Forgot password?</a>
      &nbsp; | &nbsp;
      <a href="register.php" class="link">Don't have an account? Sign up</a>
    </p>
  </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
