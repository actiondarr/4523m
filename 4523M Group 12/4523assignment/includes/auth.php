<?php
date_default_timezone_set('Asia/Hong_Kong');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/functions.php';

function isCustomerLoggedIn(): bool
{
    return isset($_SESSION['user']) && ($_SESSION['user']['role'] ?? '') === 'customer';
}

function isStaffLoggedIn(): bool
{
    return isset($_SESSION['user']) && ($_SESSION['user']['role'] ?? '') === 'staff';
}

function requireCustomerLogin(string $redirect = 'login.php'): void
{
    if (!isCustomerLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        header('Location: ' . appUrl($redirect));
        exit;
    }
}

function requireStaffLogin(string $redirect = 'login.php?role=staff'): void
{
    if (!isStaffLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        header('Location: ' . appUrl($redirect));
        exit;
    }
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function logoutUser(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
