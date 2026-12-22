<?php
/**
 * Blood Link / Blood Connect
 * Shared Responsive Navigation Header
 *
 * Expected optional variables before including:
 *   $pageTitle  (string) - Document <title>
 *   $activePage (string) - Active nav slug (home, search, requests, eligibility, dashboard, admin, etc.)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

$pageTitle  = $pageTitle ?? 'Blood Link — Blood Bank Management System';
$activePage = $activePage ?? '';
$unreadCount = is_logged_in() ? get_unread_message_count($pdo, (int)$_SESSION['user_id']) : 0;
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="Blood Link / Blood Connect — Smart Blood Bank Management System connecting verified blood donors, hospitals, and emergency receivers.">
  <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css?v=<?= (int)(@filemtime(__DIR__ . '/../assets/css/style.css') ?: 2) ?>">
  <script>
    window.BLOODLINK_CONFIG = {
      baseUrl: <?= json_encode(BASE_URL) ?>,
      isLoggedIn: <?= is_logged_in() ? 'true' : 'false' ?>,
      isAdmin: <?= is_admin() ? 'true' : 'false' ?>,
      userId: <?= is_logged_in() ? (int)$_SESSION['user_id'] : 'null' ?>,
      csrfToken: <?= json_encode(csrf_token()) ?>
    };
  </script>
</head>
<body>
  <a class="skip-link" href="#main-content">Skip to main content</a>

  <header class="site-header">
    <div class="container nav-container">
      <a class="brand" href="<?= e(BASE_URL) ?>/index.php" aria-label="Blood Link Home">
        <span class="brand-drop" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor">
            <path d="M12 2.2C12 2.2 5 10.1 5 14.8C5 18.8 8.1 22 12 22C15.9 22 19 18.8 19 14.8C19 10.1 12 2.2 12 2.2ZM10.3 17.5C8.8 16.9 8 15.4 8.2 13.8C8.3 13.3 8.7 13 9.2 13.1C9.7 13.2 10 13.6 9.9 14.1C9.8 14.9 10.2 15.6 10.9 15.9C11.4 16.1 11.6 16.6 11.4 17.1C11.2 17.5 10.7 17.7 10.3 17.5Z"/>
          </svg>
        </span>
        <span class="brand-text">
          <strong>Blood Link</strong>
          <small>Blood Connect</small>
        </span>
      </a>

      <button
        type="button"
        class="nav-toggle"
        id="navToggle"
        aria-label="Toggle navigation menu"
        aria-expanded="false"
        aria-controls="primaryNav"
      >
        <span></span><span></span><span></span>
      </button>

      <nav class="primary-nav" id="primaryNav" aria-label="Primary Navigation">
        <ul class="nav-links">
          <li><a href="<?= e(BASE_URL) ?>/index.php" class="<?= $activePage === 'home' ? 'active' : '' ?>">Home</a></li>
          <li><a href="<?= e(BASE_URL) ?>/search.php" class="<?= $activePage === 'search' ? 'active' : '' ?>">Find Donors</a></li>
          <li><a href="<?= e(BASE_URL) ?>/requests.php" class="<?= $activePage === 'requests' ? 'active' : '' ?>">Blood Requests</a></li>
          <li><a href="<?= e(BASE_URL) ?>/eligibility.php" class="<?= $activePage === 'eligibility' ? 'active' : '' ?>">Eligibility Check</a></li>
        </ul>

        <div class="nav-actions">
          <?php if (is_logged_in()): ?>
            <?php if (is_admin()): ?>
              <a href="<?= e(BASE_URL) ?>/admin/dashboard.php" class="btn btn-sm <?= str_starts_with($activePage, 'admin') ? 'btn-primary' : 'btn-outline' ?>">
                Admin Panel
              </a>
              <a href="<?= e(BASE_URL) ?>/admin/messages.php" class="btn btn-sm btn-ghost nav-inbox-btn" title="Admin Inbox">
                Inbox
                <?php if ($unreadCount > 0): ?>
                  <span class="badge-pill"><?= $unreadCount ?></span>
                <?php endif; ?>
              </a>
            <?php else: ?>
              <a href="<?= e(BASE_URL) ?>/user/dashboard.php" class="btn btn-sm <?= str_starts_with($activePage, 'user') ? 'btn-primary' : 'btn-outline' ?>">
                My Dashboard
              </a>
              <a href="<?= e(BASE_URL) ?>/user/messages.php" class="btn btn-sm btn-ghost nav-inbox-btn" title="Messages">
                Messages
                <?php if ($unreadCount > 0): ?>
                  <span class="badge-pill"><?= $unreadCount ?></span>
                <?php endif; ?>
              </a>
            <?php endif; ?>
            <a href="<?= e(BASE_URL) ?>/logout.php" class="btn btn-sm btn-light">Logout</a>
          <?php else: ?>
            <a href="<?= e(BASE_URL) ?>/login.php" class="btn btn-sm btn-outline <?= $activePage === 'login' ? 'active' : '' ?>">Login</a>
            <a href="<?= e(BASE_URL) ?>/register.php" class="btn btn-sm btn-primary <?= $activePage === 'register' ? 'active' : '' ?>">Register / Donate</a>
          <?php endif; ?>
        </div>
      </nav>
    </div>
  </header>

  <?php if ($flash): ?>
    <div class="container flash-wrap">
      <div class="alert alert-<?= e($flash['type']) ?>" role="status">
        <span><?= e($flash['message']) ?></span>
        <button type="button" class="alert-close" aria-label="Dismiss alert">&times;</button>
      </div>
    </div>
  <?php endif; ?>

  <main id="main-content" class="site-main">
