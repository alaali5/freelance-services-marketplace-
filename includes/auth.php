<?php
declare(strict_types=1);

const SESSION_TIMEOUT = 86400; // 24 hours

function start_session_if_needed(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

function enforce_session_timeout(): void
{
    start_session_if_needed();

    if (!isset($_SESSION['last_activity'])) {
        $_SESSION['last_activity'] = time();
        return;
    }

    if (time() - (int)$_SESSION['last_activity'] > SESSION_TIMEOUT) {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $p['path'],
                $p['domain'],
                (bool)$p['secure'],
                (bool)$p['httponly']
            );
        }

        session_destroy();
        header('Location: login.php?expired=1');
        exit;
    }

    $_SESSION['last_activity'] = time();
}

function is_logged_in(): bool
{
    start_session_if_needed();
    return !empty($_SESSION['user']['user_id']);
}

function current_role(): string
{
    start_session_if_needed();
    return (string)($_SESSION['user']['role'] ?? 'Guest');
}

function require_login(): void
{
    enforce_session_timeout();
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function require_role(string $role): void
{
    require_login();
    if (current_role() !== $role) {
        header('Location: browse-services.php');
        exit;
    }
}

function require_client(): void
{
    require_role('Client');
}

function require_freelancer(): void
{
    require_role('Freelancer');
}
