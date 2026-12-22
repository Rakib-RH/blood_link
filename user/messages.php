<?php
/**
 * Blood Link / Blood Connect
 * User Private In-App Messaging Inbox (Donor <-> Receiver & User <-> Admin)
 * Powered by AJAX polling via api/message_handler.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

$user = require_user();
if ($user['role'] === 'admin') {
    redirect('admin/messages.php' . (!empty($_GET['to']) ? '?to=' . (int)$_GET['to'] : ''));
}

$userId    = (int)$user['id'];
$partnerId = (int)($_GET['to'] ?? 0);
$requestId = (int)($_GET['request_id'] ?? 0);

// Fetch primary Admin ID for one-click support messaging
$adminId = (int)($pdo->query("SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1")->fetchColumn() ?: 1);

// Fetch all distinct conversation partners for this user
$stmtThreads = $pdo->prepare("
    SELECT
        u.id,
        u.full_name,
        u.blood_group,
        u.area,
        u.district,
        u.role,
        u.is_verified,
        MAX(m.created_at) AS last_time,
        SUM(CASE WHEN m.receiver_id = ? AND m.is_read = 0 THEN 1 ELSE 0 END) AS unread_count
    FROM messages m
    JOIN users u ON u.id = CASE WHEN m.sender_id = ? THEN m.receiver_id ELSE m.sender_id END
    WHERE m.sender_id = ? OR m.receiver_id = ?
    GROUP BY u.id, u.full_name, u.blood_group, u.area, u.district, u.role, u.is_verified
    ORDER BY last_time DESC
");
$stmtThreads->execute([$userId, $userId, $userId, $userId]);
$threads = $stmtThreads->fetchAll();

// Determine active partner
$activePartner = null;
if ($partnerId > 0 && $partnerId !== $userId) {
    $stmtP = $pdo->prepare('SELECT id, full_name, blood_group, area, district, role, is_verified, availability_status FROM users WHERE id = ? LIMIT 1');
    $stmtP->execute([$partnerId]);
    $activePartner = $stmtP->fetch() ?: null;
} elseif (!empty($threads)) {
    $partnerId = (int)$threads[0]['id'];
    $stmtP = $pdo->prepare('SELECT id, full_name, blood_group, area, district, role, is_verified, availability_status FROM users WHERE id = ? LIMIT 1');
    $stmtP->execute([$partnerId]);
    $activePartner = $stmtP->fetch() ?: null;
}

// Ensure active partner appears in thread list even if starting a brand-new conversation
if ($activePartner) {
    $existsInList = false;
    foreach ($threads as $t) {
        if ((int)$t['id'] === (int)$activePartner['id']) {
            $existsInList = true;
            break;
        }
    }
    if (!$existsInList) {
        array_unshift($threads, [
            'id'           => $activePartner['id'],
            'full_name'    => $activePartner['full_name'],
            'blood_group'  => $activePartner['blood_group'],
            'area'         => $activePartner['area'],
            'district'     => $activePartner['district'],
            'role'         => $activePartner['role'],
            'is_verified'  => $activePartner['is_verified'],
            'last_time'    => null,
            'unread_count' => 0,
        ]);
    }
}

$pageTitle  = 'Private Messages — Blood Link';
$activePage = 'user_messages';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-banner">
  <div class="container page-banner-inner">
    <div>
      <h1>Private In-App Messaging</h1>
      <p>Coordinate blood donations safely without exposing phone numbers publicly until both parties agree.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a href="<?= e(BASE_URL) ?>/user/messages.php?to=<?= $adminId ?>" class="btn btn-outline btn-sm">Message Admin Support</a>
      <a href="<?= e(BASE_URL) ?>/search.php" class="btn btn-primary btn-sm">Find Donors to Message</a>
    </div>
  </div>
</section>

<div class="container">
  <nav class="subnav-tabs" aria-label="User Panel Navigation">
    <a href="<?= e(BASE_URL) ?>/user/dashboard.php">Overview</a>
    <a href="<?= e(BASE_URL) ?>/user/profile.php">Profile &amp; Cooldown Settings</a>
    <a href="<?= e(BASE_URL) ?>/user/my_requests.php">My Blood Requests</a>
    <a href="<?= e(BASE_URL) ?>/user/messages.php" class="active">Private Messages</a>
  </nav>

  <div
    class="chat-layout"
    id="chatApp"
    data-partner-id="<?= $activePartner ? (int)$activePartner['id'] : 0 ?>"
    data-request-id="<?= $requestId ?>"
  >
    <!-- Thread List Sidebar -->
    <aside class="chat-sidebar" aria-label="Conversations">
      <div class="chat-sidebar-header">
        <h2>Conversations (<?= count($threads) ?>)</h2>
      </div>

      <?php if (empty($threads)): ?>
        <div style="padding:24px 16px;text-align:center;color:var(--gray-500);font-size:0.88rem;">
          <p>No conversations yet.</p>
          <a href="<?= e(BASE_URL) ?>/search.php" class="btn btn-sm btn-primary mt-1">Find a Donor</a>
        </div>
      <?php else: ?>
        <ul class="chat-thread-list">
          <?php foreach ($threads as $t):
            $isActive = $activePartner && (int)$activePartner['id'] === (int)$t['id'];
          ?>
            <li>
              <a
                href="<?= e(BASE_URL) ?>/user/messages.php?to=<?= (int)$t['id'] ?>"
                class="chat-thread-item <?= $isActive ? 'active' : '' ?>"
              >
                <span class="blood-pill blood-pill-sm">
                  <?= $t['role'] === 'admin' ? 'ADM' : e($t['blood_group']) ?>
                </span>
                <div class="chat-thread-meta">
                  <div class="chat-thread-name">
                    <?= e($t['full_name']) ?>
                    <?php if ($t['role'] === 'admin'): ?>
                      <span class="badge badge-emergency">Admin</span>
                    <?php endif; ?>
                  </div>
                  <div class="chat-thread-preview">
                    <?= e($t['area']) ?>, <?= e($t['district']) ?>
                    <?= !empty($t['last_time']) ? ' &bull; ' . e(time_ago($t['last_time'])) : ' &bull; New chat' ?>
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

    <!-- Active Chat Feed -->
    <section class="chat-main" aria-label="Active Conversation">
      <?php if ($activePartner): ?>
        <div class="chat-main-header">
          <div style="display:flex;align-items:center;gap:12px;">
            <span class="blood-pill blood-pill-sm">
              <?= $activePartner['role'] === 'admin' ? 'ADM' : e($activePartner['blood_group']) ?>
            </span>
            <div>
              <strong><?= e($activePartner['full_name']) ?></strong>
              <?php if ((int)$activePartner['is_verified'] === 1): ?>
                <span class="badge badge-verified" style="margin-left:4px;">&#10003; Verified</span>
              <?php endif; ?>
              <div style="font-size:0.8rem;color:var(--gray-500);">
                <?= e($activePartner['area']) ?>, <?= e($activePartner['district']) ?>
                <?php if ($activePartner['role'] !== 'admin'): ?>
                  &bull; Status: <?= e($activePartner['availability_status']) ?>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <span class="badge badge-available">Live AJAX Sync</span>
        </div>

        <div class="chat-feed" id="chatFeed" aria-live="polite">
          <p class="text-muted" style="text-align:center;margin:auto;">Loading conversation...</p>
        </div>

        <form class="chat-compose" id="chatComposeForm">
          <label for="chatMessageInput" class="sr-only">Write a private message</label>
          <textarea
            id="chatMessageInput"
            rows="1"
            maxlength="2000"
            required
            placeholder="Write a message... (Share your phone number here only when you feel comfortable)"
          ></textarea>
          <button type="submit" class="btn btn-primary">Send</button>
        </form>
      <?php else: ?>
        <div class="empty-state" style="margin:auto;border:none;">
          <h3>Select a Conversation</h3>
          <p>Choose an existing chat on the left, message a donor from Smart Search, or contact the Blood Link Administrator.</p>
          <div style="display:flex;gap:10px;justify-content:center;margin-top:12px;">
            <a href="<?= e(BASE_URL) ?>/search.php" class="btn btn-primary btn-sm">Find Donors</a>
            <a href="<?= e(BASE_URL) ?>/user/messages.php?to=<?= $adminId ?>" class="btn btn-outline btn-sm">Contact Admin</a>
          </div>
        </div>
      <?php endif; ?>
    </section>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
