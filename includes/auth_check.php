<?php
/**
 * Blood Link / Blood Connect
 * Role-Based Session Authentication & Authorization Guard
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

/**
 * Require any authenticated user (donor/receiver or admin).
 */
function require_login(): void
{
    if (!is_logged_in()) {
        $next = $_SERVER['REQUEST_URI'] ?? '';
        set_flash('warning', 'Please log in to access your account.');
        $query = $next !== '' ? '?next=' . urlencode($next) : '';
        redirect('login.php' . $query);
    }
}

/**
 * Require a standard logged-in user (redirects admins to admin dashboard if needed,
 * or allows access). Here we allow logged-in users and keep role data fresh.
 */
function require_user(): array
{
    require_login();
    $pdo = getDB();
    sync_all_donor_cooldowns($pdo);

    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        session_destroy();
        redirect('login.php');
    }

    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['user_role'] = $user['role'];

    return $user;
}

/**
 * Require administrator role (`role = 'admin'`).
 */
function require_admin(): array
{
    $user = require_user();
    if ($user['role'] !== 'admin') {
        set_flash('error', 'Access denied. Administrator privileges are required.');
        redirect('user/dashboard.php');
    }
    return $user;
}
