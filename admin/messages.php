<?php
/**
 * Blood Link / Blood Connect
 * Admin Inbox — Reply to User Messages, Verification Requests & Reports
 * Powered by Real-Time AJAX polling (api/message_handler.php)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

$admin     = require_admin();
$adminId   = (int)$admin['id'];
$partnerId = (int)($_GET['to'] ?? 0);
$requestId = (int)($_GET['request_id'] ?? 0);

// Fetch all users who have messaged Admin or received messages from Admin
$stmtThreads = $pdo->prepare("
    SELECT
        u.id,
        u.full_name,
        u.email,
        u.blood_group,
        u.area,
        u.district,
        u.is_verified,
        MAX(m.created_at) AS last_time,
        SUM(CASE WHEN m.receiver_id = ? AND m.is_read = 0 THEN 1 ELSE 0 END) AS unread_count
    FROM messages m
    JOIN users u ON u.id = CASE WHEN m.sender_id = ? THEN m.receiver_id ELSE m.sender_id END
    WHERE m.sender_id = ? OR m.receiver_id = ?
    GROUP BY u.id, u.full_name, u.email, u.blood_group, u.area, u.district, u.is_verified
    ORDER BY last_time DESC
");
$stmtThreads->execute([$adminId, $adminId, $adminId, $adminId]);
$threads = $stmtThreads->fetchAll();

// Determine active conversation partner
$activePartner = null;
if ($partnerId > 0 && $partnerId !== $adminId) {
    $stmtP = $pdo->prepare('SELECT id, full_name, email, phone, blood_group, area, district, is_verified, availability_status FROM users WHERE id = ? LIMIT 1');
    $stmtP->execute([$partnerId]);
    $activePartner = $stmtP->fetch() ?: null;
} elseif (!empty($threads)) {
    $partnerId = (int)$threads[0]['id'];
    $stmtP = $pdo->prepare('SELECT id, full_name, email, phone, blood_group, area, district, is_verified, availability_status FROM users WHERE id = ? LIMIT 1');
    $stmtP->execute([$partnerId]);
    $activePartner = $stmtP->fetch() ?: null;
}

if ($activePartner) {
    $exists = false;
    foreach ($threads as $t) {
        if ((int)$t['id'] === (int)$activePartner['id']) {
            $exists = true;
            break;
        }
    }
    if (!$exists) {
        array_unshift($threads, [
            'id'           => $activePartner['id'],
            'full_name'    => $activePartner['full_name'],
            'email'        => $activePartner['email'],
            'blood_group'  => $activePartner['blood_group'],
            'area'         => $activePartner['area'],
            'district'     => $activePartner['district'],
            'is_verified'  => $activePartner['is_verified'],
            'last_time'    => null,
            'unread_count' => 0,
        ]);
    }
}

$pageTitle  = 'Admin Inbox — Blood Link';
$activePage = 'admin_messages';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-banner">
  <div class="container page-banner-inner">
    <div>
      <h1>Admin Support Inbox</h1>
      <p>Respond to user inquiries, urgent approval follow-ups, donor verification requests, and reports.</p>
    </div>
    <a href="<?= e(BASE_URL) ?>/admin/manage_users.php" class="btn btn-outline btn-sm">Browse Users to Message</a>
  </div>
</section>

<div class="container">
  <nav class="subnav-tabs" aria-label="Admin Navigation">
    <a href="<?= e(BASE_URL) ?>/admin/dashboard.php">Dashboard</a>
    <a href="<?= e(BASE_URL) ?>/admin/manage_stock.php">Blood Stock Inventory</a>
    <a href="<?= e(BASE_URL) ?>/admin/manage_users.php">Users &amp; Donors</a>
    <a href="<?= e(BASE_URL) ?>/admin/manage_requests.php">Blood Requests</a>
    <a href="<?= e(BASE_URL) ?>/admin/messages.php" class="active">Admin Inbox</a>
  </nav>

  <div
    class="chat-layout"
    id="chatApp"
    data-partner-id="<?= $activePartner ? (int)$activePartner['id'] : 0 ?>"
    data-request-id="<?= $requestId ?>"
  >
    <aside class="chat-sidebar" aria-label="User Message Threads">
      <div class="chat-sidebar-header">
        <h2>User Inquiries (<?= count($threads) ?>)</h2>
      </div>

      <?php if (empty($threads)): ?>
        <div style="padding:24px 16px;text-align:center;color:var(--gray-500);font-size:0.88rem;">
          <p>No user messages yet.</p>
        </div>
      <?php else: ?>
        <ul class="chat-thread-list">
          <?php foreach ($threads as $t):
            $isActive = $activePartner && (int)$activePartner['id'] === (int)$t['id'];
          ?>
            <li>
              <a
                href="<?= e(BASE_URL) ?>/admin/messages.php?to=<?= (int)$t['id'] ?>"
                class="chat-thread-item <?= $isActive ? 'active' : '' ?>"
              >
                <span class="blood-pill blood-pill-sm"><?= e($t['blood_group']) ?></span>
                <div class="chat-thread-meta">
                  <div class="chat-thread-name">
                    <?= e($t['full_name']) ?>
                    <?php if ((int)$t['is_verified'] === 1): ?>
                      <span class="badge badge-verified">&#10003;</span>
                    <?php endif; ?>
                  </div>
                  <div class="chat-thread-preview">
                    <?= e($t['area']) ?>, <?= e($t['district']) ?>
                    <?= !empty($t['last_time']) ? ' &bull; ' . e(time_ago($t['last_time'])) : '' ?>
                  </div>
                </div>
                <?php if ((int)$t['unread_count'] > 0): ?>
                  <span class="badge-pill"><?= (int)$t['unread_count'] ?></span>
                <?php endif; ?>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </aside>

    <section class="chat-main" aria-label="Admin Conversation View">
      <?php if ($activePartner): ?>
        <div class="chat-main-header">
          <div style="display:flex;align-items:center;gap:12px;">
            <span class="blood-pill blood-pill-sm"><?= e($activePartner['blood_group']) ?></span>
            <div>
              <strong><?= e($activePartner['full_name']) ?></strong>
              <?php if ((int)$activePartner['is_verified'] === 1): ?>
                <span class="badge badge-verified" style="margin-left:4px;">&#10003; Verified</span>
              <?php else: ?>
                <span class="badge badge-pending" style="margin-left:4px;">Unverified</span>
              <?php endif; ?>
              <div style="font-size:0.8rem;color:var(--gray-500);">
                <?= e($activePartner['email']) ?> &bull; <?= e($activePartner['phone']) ?> &bull; <?= e($activePartner['area']) ?>, <?= e($activePartner['district']) ?>
              </div>
            </div>
          </div>
          <a href="<?= e(BASE_URL) ?>/admin/manage_users.php?q=<?= urlencode($activePartner['email']) ?>" class="btn btn-sm btn-light">Moderate User</a>
        </div>

        <div class="chat-feed" id="chatFeed" aria-live="polite">
          <p class="text-muted" style="text-align:center;margin:auto;">Loading conversation...</p>
        </div>

        <form class="chat-compose" id="chatComposeForm">
          <label for="chatMessageInput" class="sr-only">Write admin reply</label>
          <textarea
            id="chatMessageInput"
            rows="1"
            maxlength="2000"
            required
            placeholder="Write an official admin reply..."
          ></textarea>
          <button type="submit" class="btn btn-primary">Send Reply</button>
        </form>
      <?php else: ?>
        <div class="empty-state" style="margin:auto;border:none;">
          <h3>Admin Inbox Ready</h3>
          <p>Select a user thread from the left to reply, or open "Users &amp; Donors" to start a new message.</p>
        </div>
      <?php endif; ?>
    </section>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
