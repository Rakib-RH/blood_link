<?php
/**
 * Blood Link / Blood Connect
 * Database Connection (PDO with Prepared Statements) & Core Application Helpers
 *
 * Default XAMPP MySQL credentials:
 *   Host     : 127.0.0.1 / localhost
 *   Database : bloodlink
 *   User     : root
 *   Password : (empty)
 */

declare(strict_types=1);

date_default_timezone_set('Asia/Dhaka');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// -----------------------------------------------------------------------------
// 1. Dynamic Base URL Detection (works in /blood_link/ or root web directory)
// -----------------------------------------------------------------------------
if (!defined('BASE_URL')) {
    $projectRoot = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: '');
    $docRoot     = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
    $basePath    = '';

    if ($docRoot !== '' && $projectRoot !== '' && stripos($projectRoot, $docRoot) === 0) {
        $basePath = substr($projectRoot, strlen($docRoot));
    }
    $basePath = rtrim($basePath, '/');
    if ($basePath !== '' && $basePath[0] !== '/') {
        $basePath = '/' . $basePath;
    }
    define('BASE_URL', $basePath);
}

// -----------------------------------------------------------------------------
// 2. Database Configuration (XAMPP Defaults)
// -----------------------------------------------------------------------------
define('DB_HOST', 'localhost');
define('DB_NAME', 'bloodlink');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

define('BLOOD_GROUPS', ['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-']);
define('COOLDOWN_DAYS', 90);

/**
 * Establish and return a singleton PDO connection.
 */
function getDB(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        $pdo->exec("SET time_zone = '+06:00'");
    } catch (PDOException $e) {
        http_response_code(500);
        die(
            '<div style="font-family:system-ui,sans-serif;max-width:600px;margin:60px auto;padding:24px;border:1px solid #fecaca;background:#fef2f2;border-radius:12px;color:#991b1b;">'
            . '<h2 style="margin-top:0;">Database Connection Failed</h2>'
            . '<p>Could not connect to the <strong>bloodlink</strong> MySQL database.</p>'
            . '<ol><li>Ensure Apache &amp; MySQL are running in XAMPP Control Panel.</li>'
            . '<li>Import <code>database/blood_link.sql</code> in phpMyAdmin.</li>'
            . '<li>Verify credentials in <code>config/db.php</code>.</li></ol>'
            . '</div>'
        );
    }

    return $pdo;
}

// Initialize global $pdo for convenience across pages
$pdo = getDB();

// -----------------------------------------------------------------------------
// 3. Security, Formatting & Session Helpers
// -----------------------------------------------------------------------------

/**
 * HTML-escape output to prevent XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Generate or return the session CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render hidden CSRF token input inside forms.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verify submitted CSRF token.
 */
function verify_csrf(?string $token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Store a one-time flash notification in session.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Retrieve and clear the current flash notification.
 */
function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Redirect cleanly using BASE_URL-relative path.
 */
function redirect(string $path): never
{
    $url = (str_starts_with($path, 'http://') || str_starts_with($path, 'https://'))
        ? $path
        : BASE_URL . '/' . ltrim($path, '/');
    header('Location: ' . $url);
    exit;
}

/**
 * Check if a user is logged in.
 */
function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

/**
 * Check if logged-in user is an admin.
 */
function is_admin(): bool
{
    return is_logged_in() && (($_SESSION['user_role'] ?? '') === 'admin');
}

// -----------------------------------------------------------------------------
// 4. Smart 90-Day Cooldown Logic
// -----------------------------------------------------------------------------

/**
 * Evaluate a donor's 90-day cooldown status from their last_donation_date.
 *
 * @return array{
 *   status: string,
 *   in_cooldown: bool,
 *   days_passed: ?int,
 *   days_remaining: int,
 *   next_eligible_date: ?string
 * }
 */
function evaluate_donor_cooldown(?string $lastDonationDate, string $currentStatus = 'Available'): array
{
    if (empty($lastDonationDate)) {
        $resolved = ($currentStatus === 'Not Available (Cooldown)') ? 'Available' : $currentStatus;
        return [
            'status'             => $resolved,
            'in_cooldown'        => false,
            'days_passed'        => null,
            'days_remaining'     => 0,
            'next_eligible_date' => null,
        ];
    }

    try {
        $lastDate = new DateTimeImmutable($lastDonationDate);
        $today    = new DateTimeImmutable('today');
    } catch (Exception $e) {
        return [
            'status'             => $currentStatus,
            'in_cooldown'        => false,
            'days_passed'        => null,
            'days_remaining'     => 0,
            'next_eligible_date' => null,
        ];
    }

    $daysPassed = (int)$lastDate->diff($today)->format('%r%a');

    if ($daysPassed >= 0 && $daysPassed < COOLDOWN_DAYS) {
        $remaining = COOLDOWN_DAYS - $daysPassed;
        $nextDate  = $lastDate->modify('+' . COOLDOWN_DAYS . ' days')->format('Y-m-d');
        return [
            'status'             => 'Not Available (Cooldown)',
            'in_cooldown'        => true,
            'days_passed'        => $daysPassed,
            'days_remaining'     => $remaining,
            'next_eligible_date' => $nextDate,
        ];
    }

    // 90+ days have passed: automatically lift cooldown back to Available
    $resolved = ($currentStatus === 'Not Available (Cooldown)') ? 'Available' : $currentStatus;
    return [
        'status'             => $resolved,
        'in_cooldown'        => false,
        'days_passed'        => $daysPassed,
        'days_remaining'     => 0,
        'next_eligible_date' => null,
    ];
}

/**
 * Synchronize all donor 90-day cooldown statuses directly in MySQL so search,
 * chatbot counts, and dashboards always reflect real-time eligibility.
 */
function sync_all_donor_cooldowns(PDO $pdo): void
{
    // Put donors who donated < 90 days ago into automatic cooldown
    $pdo->exec("
        UPDATE users
        SET availability_status = 'Not Available (Cooldown)'
        WHERE role = 'user'
          AND last_donation_date IS NOT NULL
          AND DATEDIFF(CURDATE(), last_donation_date) >= 0
          AND DATEDIFF(CURDATE(), last_donation_date) < 90
          AND availability_status <> 'Not Available (Cooldown)'
    ");

    // Automatically restore donors back to Available once 90 days have elapsed
    $pdo->exec("
        UPDATE users
        SET availability_status = 'Available'
        WHERE role = 'user'
          AND availability_status = 'Not Available (Cooldown)'
          AND (last_donation_date IS NULL OR DATEDIFF(CURDATE(), last_donation_date) >= 90)
    ");
}

/**
 * Count unread messages for the currently logged-in user.
 */
function get_unread_message_count(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

/**
 * Format a timestamp into a friendly relative string (e.g., "2 hours ago").
 */
function time_ago(string $datetime): string
{
    $ts = strtotime($datetime);
    if ($ts === false) {
        return $datetime;
    }
    $diff = time() - $ts;
    if ($diff < 60) {
        return 'Just now';
    }
    if ($diff < 3600) {
        $m = (int)floor($diff / 60);
        return $m . ' min' . ($m > 1 ? 's' : '') . ' ago';
    }
    if ($diff < 86400) {
        $h = (int)floor($diff / 3600);
        return $h . ' hr' . ($h > 1 ? 's' : '') . ' ago';
    }
    if ($diff < 604800) {
        $d = (int)floor($diff / 86400);
        return $d . ' day' . ($d > 1 ? 's' : '') . ' ago';
    }
    return date('M j, Y', $ts);
}
