<?php
/**
 * Blood Link / Blood Connect
 * Admin Panel Dashboard (Role-Based Access: admin)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

$admin = require_admin();
$adminId = (int)$admin['id'];

// Dashboard KPI Metrics
$totalDonors     = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user' AND is_donor = 1")->fetchColumn();
$availableDonors = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user' AND is_donor = 1 AND availability_status = 'Available'")->fetchColumn();
$cooldownDonors  = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user' AND is_donor = 1 AND availability_status = 'Not Available (Cooldown)'")->fetchColumn();
$totalStockBags  = (int)$pdo->query("SELECT COALESCE(SUM(units_available), 0) FROM blood_stock")->fetchColumn();
$pendingRequests = (int)$pdo->query("SELECT COUNT(*) FROM blood_requests WHERE status = 'Pending'")->fetchColumn();
$unreadAdminMsgs = get_unread_message_count($pdo, $adminId);

// Live Stock Summary
$stockRows = $pdo->query("SELECT * FROM blood_stock ORDER BY id ASC")->fetchAll();

// Pending Blood Requests Preview
$pendingList = $pdo->query("
    SELECT r.*, u.full_name AS requester_name
    FROM blood_requests r
    JOIN users u ON u.id = r.requester_id
    WHERE r.status = 'Pending'
    ORDER BY FIELD(r.urgency, 'Emergency', 'Normal'), r.created_at DESC
    LIMIT 6
")->fetchAll();

// Unverified Donors Preview
$unverifiedDonors = $pdo->query("
    SELECT id, full_name, email, blood_group, area, district, created_at
    FROM users
    WHERE role = 'user' AND is_verified = 0
    ORDER BY created_at DESC
    LIMIT 6
")->fetchAll();

$pageTitle  = 'Admin Dashboard — Blood Link';
$activePage = 'admin_dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-banner">
  <div class="container page-banner-inner">
    <div>
      <h1>Administrator Control Center</h1>
      <p>Monitor live blood inventory, moderate donors, approve emergency requests, and respond to user messages.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a href="<?= e(BASE_URL) ?>/admin/manage_stock.php" class="btn btn-primary btn-sm">Update Blood Stock</a>
      <a href="<?= e(BASE_URL) ?>/admin/messages.php" class="btn btn-outline btn-sm">Admin Inbox <?= $unreadAdminMsgs > 0 ? '(' . $unreadAdminMsgs . ')' : '' ?></a>
    </div>
  </div>
</section>

<div class="container">
  <nav class="subnav-tabs" aria-label="Admin Navigation">
    <a href="<?= e(BASE_URL) ?>/admin/dashboard.php" class="active">Dashboard</a>
    <a href="<?= e(BASE_URL) ?>/admin/manage_stock.php">Blood Stock Inventory</a>
    <a href="<?= e(BASE_URL) ?>/admin/manage_users.php">Users &amp; Donors (<?= $totalDonors ?>)</a>
    <a href="<?= e(BASE_URL) ?>/admin/manage_requests.php">Blood Requests <?= $pendingRequests > 0 ? '(' . $pendingRequests . ' pending)' : '' ?></a>
    <a href="<?= e(BASE_URL) ?>/admin/messages.php">Admin Inbox <?= $unreadAdminMsgs > 0 ? '(' . $unreadAdminMsgs . ' new)' : '' ?></a>
  </nav>

  <!-- Primary Statistics Cards -->
  <div class="kpi-grid">
    <div class="kpi-card">
      <div class="kpi-label">Total Donors</div>
      <div class="kpi-value"><?= $totalDonors ?></div>
      <div class="kpi-sub"><?= $cooldownDonors ?> currently in 90-day cooldown</div>
    </div>

    <div class="kpi-card kpi-green">
      <div class="kpi-label">Available Donors</div>
      <div class="kpi-value"><?= $availableDonors ?></div>
      <div class="kpi-sub">Eligible &amp; ready to donate now</div>
    </div>

    <div class="kpi-card kpi-blue">
      <div class="kpi-label">Blood Bags in Stock</div>
      <div class="kpi-value"><?= $totalStockBags ?></div>
      <div class="kpi-sub"><a href="<?= e(BASE_URL) ?>/admin/manage_stock.php">Manage all 8 groups &rarr;</a></div>
    </div>

    <div class="kpi-card kpi-amber">
      <div class="kpi-label">Pending Requests</div>
      <div class="kpi-value"><?= $pendingRequests ?></div>
      <div class="kpi-sub"><a href="<?= e(BASE_URL) ?>/admin/manage_requests.php?status=Pending">Review approvals &rarr;</a></div>
    </div>
  </div>

  <!-- Live Blood Stock Grid -->
  <div class="card mb-2">
    <div class="card-header">
      <h2>Blood Inventory Snapshot</h2>
      <a href="<?= e(BASE_URL) ?>/admin/manage_stock.php" class="btn btn-sm btn-outline">Edit Inventory</a>
    </div>
    <div class="stock-grid">
      <?php foreach ($stockRows as $s):
        $units = (int)$s['units_available'];
        $isLow = $units <= 4;
      ?>
        <div class="stock-card <?= $isLow ? 'stock-low' : '' ?>">
          <div class="stock-group"><?= e($s['blood_group']) ?></div>
          <div class="stock-units"><?= $units ?></div>
          <div class="stock-label">Bags</div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="two-col-layout">
    <!-- Pending Blood Requests Queue -->
    <div class="card">
      <div class="card-header">
        <h2>Pending Request Approvals</h2>
        <a href="<?= e(BASE_URL) ?>/admin/manage_requests.php" class="btn btn-sm btn-ghost">View All</a>
      </div>

      <?php if (empty($pendingList)): ?>
        <p class="text-muted">All blood requests have been reviewed. No pending queue!</p>
      <?php else: ?>
        <div style="display:grid;gap:12px;">
          <?php foreach ($pendingList as $req): ?>
            <div style="padding:12px 14px;border:1px solid var(--gray-200);border-radius:var(--radius-sm);background:var(--gray-50);">
              <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                <div>
                  <span class="blood-pill blood-pill-sm" style="margin-right:8px;"><?= e($req['blood_group']) ?></span>
                  <strong><?= e($req['patient_name']) ?></strong>
                </div>
                <span class="badge <?= $req['urgency'] === 'Emergency' ? 'badge-emergency' : 'badge-normal' ?>">
                  <?= e($req['urgency']) ?>
                </span>
              </div>
              <p style="margin:8px 0 10px;font-size:0.86rem;color:var(--gray-600);">
                <?= e($req['hospital_name']) ?> (<?= e($req['area']) ?>, <?= e($req['district']) ?>) &bull; Requested by <?= e($req['requester_name']) ?>
              </p>
              <form method="POST" action="<?= e(BASE_URL) ?>/admin/manage_requests.php" style="display:flex;gap:8px;flex-wrap:wrap;">
                <?= csrf_field() ?>
                <input type="hidden" name="request_id" value="<?= (int)$req['id'] ?>">
                <button type="submit" name="action" value="approve" class="btn btn-sm btn-success">Approve Now</button>
                <a href="<?= e(BASE_URL) ?>/admin/messages.php?to=<?= (int)$req['requester_id'] ?>" class="btn btn-sm btn-light">Message Requester</a>
              </form>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- Unverified Donors Queue -->
    <div class="card">
      <div class="card-header">
        <h2>Donors Awaiting Verification</h2>
        <a href="<?= e(BASE_URL) ?>/admin/manage_users.php" class="btn btn-sm btn-ghost">Manage Users</a>
      </div>

      <?php if (empty($unverifiedDonors)): ?>
        <p class="text-muted">All registered donors are currently verified.</p>
      <?php else: ?>
        <div style="display:grid;gap:10px;">
          <?php foreach ($unverifiedDonors as $u): ?>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;border:1px solid var(--gray-200);border-radius:var(--radius-sm);">
              <div>
                <strong><?= e($u['full_name']) ?></strong>
                <span class="badge badge-normal" style="margin-left:4px;"><?= e($u['blood_group']) ?></span>
                <div style="font-size:0.8rem;color:var(--gray-500);"><?= e($u['area']) ?>, <?= e($u['district']) ?> &bull; <?= e($u['email']) ?></div>
              </div>
              <form method="POST" action="<?= e(BASE_URL) ?>/admin/manage_users.php">
                <?= csrf_field() ?>
                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                <button type="submit" name="action" value="toggle_verify" class="btn btn-sm btn-primary">Verify</button>
              </form>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
