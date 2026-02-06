<?php
declare(strict_types=1);


function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): void
{
    header("Location: {$url}");
    exit;
}

/**
 * Use after POST to avoid re-submission on refresh.
 */
function post_redirect_get(string $url, array $flash = []): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (!empty($flash)) {
        $_SESSION['flash'] = $flash;
    }
    redirect($url);
}

function get_flash(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $flash = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($flash) ? $flash : [];
}



function cart_init(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = []; // format: [service_id => qty]
    }
}

function cart_add(int $serviceId, int $qty = 1): void
{
    cart_init();

    if ($serviceId <= 0)
        return;
    if ($qty < 1)
        $qty = 1;

    if (!isset($_SESSION['cart'][(string) $serviceId])) {
        $_SESSION['cart'][(string) $serviceId] = 0;
    }
    $_SESSION['cart'][(string) $serviceId] += $qty;
}

function cart_set_qty(int $serviceId, int $qty): void
{
    cart_init();

    if ($serviceId <= 0)
        return;

    if ($qty <= 0) {
        unset($_SESSION['cart'][(string) $serviceId]);
        return;
    }

    $_SESSION['cart'][(string) $serviceId] = $qty;
}

function cart_remove(int $serviceId): void
{
    cart_init();
    unset($_SESSION['cart'][(string) $serviceId]);
}

function cart_clear(): void
{
    cart_init();
    $_SESSION['cart'] = [];
}

function cart_count_items(): int
{
    cart_init();
    $sum = 0;
    foreach ($_SESSION['cart'] as $qty) {
        $q = (int) $qty;
        if ($q > 0)
            $sum += $q;
    }
    return $sum;
}

function cart_get_map(): array
{
    cart_init();
    $out = [];
    foreach ($_SESSION['cart'] as $sid => $qty) {
        $sidInt = (int) $sid;
        $qtyInt = (int) $qty;
        if ($sidInt > 0 && $qtyInt > 0) {
            $out[$sidInt] = $qtyInt;
        }
    }
    return $out;
}

function cart_get_ids(): array
{
    $map = cart_get_map();
    return array_keys($map);
}



function is_valid_full_name(string $name): bool
{
    $len = strlen($name);
    // 2-50 chars, allow letters and spaces
    if ($len < 2 || $len > 50)
        return false;
    return (bool) preg_match('/^[a-zA-Z\s]+$/', $name);
}

function is_valid_password(string $password): bool
{
    // 8 chars, upper, lower, number, special
    if (strlen($password) < 8)
        return false;
    if (!preg_match('/[A-Z]/', $password))
        return false;
    if (!preg_match('/[a-z]/', $password))
        return false;
    if (!preg_match('/[0-9]/', $password))
        return false;
    if (!preg_match('/[\W_]/', $password))
        return false;
    return true;
}

function is_valid_phone(string $phone): bool
{
    // exactly 10 digits
    return (bool) preg_match('/^\d{10}$/', $phone);
}

function split_full_name(string $full_name): array
{
    $parts = explode(' ', $full_name, 2);
    return [
        $parts[0] ?? '',
        $parts[1] ?? ''
    ];
}

function generate_unique_10_digit_id(PDO $pdo, string $table, string $col): int
{
    // Try up to 10 times to get a unique ID
    for ($i = 0; $i < 10; $i++) {
        $id = random_int(1000000000, 9999999999);
        $stmt = $pdo->prepare("SELECT 1 FROM `$table` WHERE `$col` = ?");
        $stmt->execute([$id]);
        if (!$stmt->fetch()) {
            return $id;
        }
    }
    throw new RuntimeException("Failed to generate unique ID after 10 attempts");
}