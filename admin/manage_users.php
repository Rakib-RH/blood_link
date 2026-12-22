<?php
/**
 * Blood Link / Blood Connect
 * Admin User & Donor Moderation (Verify Donors, Delete Spam Accounts)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

$admin = require_admin();
$adminId = (int)$admin['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf((string)($_POST['csrf_token'] ?? ''))) {
        set_flash('error', 'Security token mismatch.');
        redirect('admin/manage_users.php');
    }

    $action = (string)($_POST['action'] ?? '');
    $targetId = (int)($_POST['user_id'] ?? 0);

    if ($targetId > 0 && $targetId !== $adminId) {
        if ($action === 'toggle_verify') {
            $stmt = $pdo->prepare("UPDATE users SET is_verified = IF(is_verified = 1, 0, 1) WHERE id = ? AND role = 'user'");
            $stmt->execute([$targetId]);
            set_flash('success', 'Donor verification status updated.');
        } elseif ($action === 'delete_user') {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'user'");
            $stmt->execute([$targetId]);
            set_flash('info', 'User account and associated records deleted.');
        }
    }
    redirect('admin/manage_users.php');
}

// Filters
$search = trim((string)($_GET['q'] ?? ''));
$group  = trim((string)($_GET['blood_group'] ?? ''));
$ver    = trim((string)($_GET['verified'] ?? ''));

$sql = "SELECT * FROM users WHERE role = 'user'";
$params = [];

if ($search !== '') {
    $sql .= ' AND (full_name LIKE ? OR email LIKE ? OR area LIKE ? OR district LIKE ?)';
    $like = '%' . $search . '%';
    $params = array_merge($params, [$like, $like, $like, $like]);
}
if ($group !== '' && in_array($group, BLOOD_GROUPS, true)) {
    $sql .= ' AND blood_group = ?';
    $params[] = $group;
}
if ($ver === '1' || $ver === '0') {
    $sql .= ' AND is_verified = ?';
    $params[] = (int)$ver;
}

$sql .= ' ORDER BY is_verified ASC, created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$unreadAdminMsgs = get_unread_message_count($pdo, $adminId);

$pageTitle  = 'Manage Users & Donors — Admin Panel';
$activePage = 'admin_users';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-banner">
  <div class="container page-banner-inner">
    <div>
      <h1>User &amp; Donor Moderation</h1>
      <p>Award "Verified" trust badges to genuine donors, inspect 90-day cooldowns, or remove spam accounts.</p>
    </div>
    <a href="<?= e(BASE_URL) ?>/admin/dashboard.php" class="btn btn-light btn-sm">&larr; Back to Dashboard</a>
  </div>
</section>

<div class="container">
  <nav class="subnav-tabs" aria-label="Admin Navigation">
    <a href="<?= e(BASE_URL) ?>/admin/dashboard.php">Dashboard</a>
    <a href="<?= e(BASE_URL) ?>/admin/manage_stock.php">Blood Stock Inventory</a>
    <a href="<?= e(BASE_URL) ?>/admin/manage_users.php" class="active">Users &amp; Donors</a>
    <a href="<?= e(BASE_URL) ?>/admin/manage_requests.php">Blood Requests</a>
    <a href="<?= e(BASE_URL) ?>/admin/messages.php">Admin Inbox <?= $unreadAdminMsgs > 0 ? '(' . $unreadAdminMsgs . ' new)' : '' ?></a>
  </nav>

  <form method="GET" class="filter-bar">
    <div class="form-grid-3" style="align-items:end;">
      <div class="field" style="margin-bottom:0;">
        <label for="uSearch">Search Name, Email, or Area</label>
        <input type="text" id="uSearch" name="q" value="<?= e($search) ?>" placeholder="e.g. Rafiq, Uttara, gmail...">
      </div>
      <div class="field" style="margin-bottom:0;">
        <label for="uGroup">Blood Group</label>
        <select id="uGroup" name="blood_group">
          <option value="">All Groups</option>
          <?php foreach (BLOOD_GROUPS as $bg): ?>
            <option value="<?= e($bg) ?>" <?= $group === $bg ? 'selected' : '' ?>><?= e($bg) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div style="display:flex;gap:8px;align-items:end;">
        <div class="field" style="margin-bottom:0;flex:1;">
          <label for="uVer">Verification</label>
          <select id="uVer" name="verified">
            <option value="">All</option>
            <option value="1" <?= $ver === '1' ? 'selected' : '' ?>>Verified Only</option>
            <option value="0" <?= $ver === '0' ? 'selected' : '' ?>>Unverified Only</option>
          </select>
        </div>
        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="<?= e(BASE_URL) ?>/admin/manage_users.php" class="btn btn-light">Reset</a>
      </div>
    </div>
  </form>

  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Donor / User</th>
          <th>Group</th>
          <th>Location &amp; Contact</th>
          <th>Availability / Cooldown</th>
          <th>Badge</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($users)): ?>
          <tr><td colspan="6" style="text-align:center;padding:30px;">No users match your filter criteria.</td></tr>
        <?php else: ?>
          <?php foreach ($users as $u):
            $cd = evaluate_donor_cooldown($u['last_donation_date'], $u['availability_status']);
          ?>
            <tr>
              <td>
                <strong><?= e($u['full_name']) ?></strong><br>
                <span class="text-muted" style="font-size:0.8rem;"><?= e($u['email']) ?></span>
              </td>
              <td><span class="blood-pill blood-pill-sm"><?= e($u['blood_group']) ?></span></td>
              <td>
                <?= e($u['area']) ?>, <?= e($u['district']) ?><br>
                <span class="text-muted" style="font-size:0.8rem;"><?= e($u['phone']) ?></span>
              </td>
              <td>
                <?php if ($cd['in_cooldown']): ?>
                  <span class="badge badge-cooldown">Cooldown (<?= $cd['days_remaining'] ?>d left)</span><br>
                  <span class="text-muted" style="font-size:0.78rem;">Last: <?= e($u['last_donation_date']) ?></span>
                <?php elseif ($u['availability_status'] === 'Available'): ?>
                  <span class="badge badge-available">Available</span>
                <?php else: ?>
                  <span class="badge badge-unavailable">Unavailable</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ((int)$u['is_verified'] === 1): ?>
                  <span class="badge badge-verified">&#10003; Verified</span>
                <?php else: ?>
                  <span class="badge badge-pending">Unverified</span>
                <?php endif; ?>
              </td>
              <td>
                <div class="table-actions">
                  <form method="POST" action="<?= e(BASE_URL) ?>/admin/manage_users.php" style="display:inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                    <button type="submit" name="action" value="toggle_verify" class="btn btn-sm <?= (int)$u['is_verified'] === 1 ? 'btn-light' : 'btn-success' ?>">
                      <?= (int)$u['is_verified'] === 1 ? 'Unverify' : 'Verify' ?>
                    </button>
                  </form>
                  <a href="<?= e(BASE_URL) ?>/admin/messages.php?to=<?= (int)$u['id'] ?>" class="btn btn-sm btn-outline">Message</a>
                  <form method="POST" action="<?= e(BASE_URL) ?>/admin/manage_users.php" style="display:inline;" onsubmit="return confirm('Permanently delete user <?= e($u['full_name']) ?>? This cannot be undone.');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                    <button type="submit" name="action" value="delete_user" class="btn btn-sm btn-danger">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
