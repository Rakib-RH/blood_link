<?php
/**
 * Blood Link / Blood Connect
 * Admin Blood Request Approval & Management (Approve / Complete / Delete)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

$admin   = require_admin();
$adminId = (int)$admin['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf((string)($_POST['csrf_token'] ?? ''))) {
        set_flash('error', 'Security token mismatch.');
        redirect('admin/manage_requests.php');
    }

    $action = (string)($_POST['action'] ?? '');
    $reqId  = (int)($_POST['request_id'] ?? 0);

    if ($reqId > 0) {
        if ($action === 'approve') {
            $stmt = $pdo->prepare("UPDATE blood_requests SET status = 'Approved' WHERE id = ?");
            $stmt->execute([$reqId]);
            set_flash('success', 'Blood request approved and published to the public Emergency Board.');
        } elseif ($action === 'fulfill') {
            $stmt = $pdo->prepare("UPDATE blood_requests SET status = 'Fulfilled' WHERE id = ?");
            $stmt->execute([$reqId]);
            set_flash('success', 'Blood request marked as Fulfilled.');
        } elseif ($action === 'pending') {
            $stmt = $pdo->prepare("UPDATE blood_requests SET status = 'Pending' WHERE id = ?");
            $stmt->execute([$reqId]);
            set_flash('info', 'Blood request moved back to Pending review.');
        } elseif ($action === 'delete') {
            $stmt = $pdo->prepare('DELETE FROM blood_requests WHERE id = ?');
            $stmt->execute([$reqId]);
            set_flash('info', 'Blood request deleted.');
        }
    }
    redirect('admin/manage_requests.php');
}

$statusFilter  = trim((string)($_GET['status'] ?? ''));
$urgencyFilter = trim((string)($_GET['urgency'] ?? ''));

$sql = "
    SELECT r.*, u.full_name AS requester_name, u.email AS requester_email, u.phone AS requester_phone
    FROM blood_requests r
    JOIN users u ON u.id = r.requester_id
    WHERE 1=1
";
$params = [];

if (in_array($statusFilter, ['Pending', 'Approved', 'Fulfilled'], true)) {
    $sql .= ' AND r.status = ?';
    $params[] = $statusFilter;
}
if (in_array($urgencyFilter, ['Emergency', 'Normal'], true)) {
    $sql .= ' AND r.urgency = ?';
    $params[] = $urgencyFilter;
}

$sql .= " ORDER BY FIELD(r.status, 'Pending', 'Approved', 'Fulfilled'), FIELD(r.urgency, 'Emergency', 'Normal'), r.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();

$unreadAdminMsgs = get_unread_message_count($pdo, $adminId);

$pageTitle  = 'Manage Blood Requests — Admin Panel';
$activePage = 'admin_requests';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-banner">
  <div class="container page-banner-inner">
    <div>
      <h1>Blood Request Approval &amp; Management</h1>
      <p>Approve pending requests to publish them publicly, mark fulfilled cases, or remove spam entries.</p>
    </div>
    <a href="<?= e(BASE_URL) ?>/requests.php" class="btn btn-outline btn-sm">View Public Board</a>
  </div>
</section>

<div class="container">
  <nav class="subnav-tabs" aria-label="Admin Navigation">
    <a href="<?= e(BASE_URL) ?>/admin/dashboard.php">Dashboard</a>
    <a href="<?= e(BASE_URL) ?>/admin/manage_stock.php">Blood Stock Inventory</a>
    <a href="<?= e(BASE_URL) ?>/admin/manage_users.php">Users &amp; Donors</a>
    <a href="<?= e(BASE_URL) ?>/admin/manage_requests.php" class="active">Blood Requests</a>
    <a href="<?= e(BASE_URL) ?>/admin/messages.php">Admin Inbox <?= $unreadAdminMsgs > 0 ? '(' . $unreadAdminMsgs . ' new)' : '' ?></a>
  </nav>

  <form method="GET" class="filter-bar">
    <div class="form-grid-3" style="align-items:end;">
      <div class="field" style="margin-bottom:0;">
        <label for="fStatus">Status</label>
        <select id="fStatus" name="status">
          <option value="">All Statuses</option>
          <option value="Pending" <?= $statusFilter === 'Pending' ? 'selected' : '' ?>>Pending</option>
          <option value="Approved" <?= $statusFilter === 'Approved' ? 'selected' : '' ?>>Approved</option>
          <option value="Fulfilled" <?= $statusFilter === 'Fulfilled' ? 'selected' : '' ?>>Fulfilled</option>
        </select>
      </div>
      <div class="field" style="margin-bottom:0;">
        <label for="fUrgency">Urgency</label>
        <select id="fUrgency" name="urgency">
          <option value="">All Levels</option>
          <option value="Emergency" <?= $urgencyFilter === 'Emergency' ? 'selected' : '' ?>>Emergency</option>
          <option value="Normal" <?= $urgencyFilter === 'Normal' ? 'selected' : '' ?>>Normal</option>
        </select>
      </div>
      <div style="display:flex;gap:8px;">
        <button type="submit" class="btn btn-primary">Apply Filter</button>
        <a href="<?= e(BASE_URL) ?>/admin/manage_requests.php" class="btn btn-light">Reset</a>
      </div>
    </div>
  </form>

  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Blood</th>
          <th>Patient &amp; Hospital</th>
          <th>Requester</th>
          <th>Urgency &amp; Date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($requests)): ?>
          <tr><td colspan="6" style="text-align:center;padding:30px;">No blood requests found for this filter.</td></tr>
        <?php else: ?>
          <?php foreach ($requests as $r):
            $statusClass = match ($r['status']) {
              'Approved'  => 'badge-approved',
              'Fulfilled' => 'badge-fulfilled',
              default     => 'badge-pending',
            };
          ?>
            <tr>
              <td><span class="blood-pill blood-pill-sm"><?= e($r['blood_group']) ?></span></td>
              <td>
                <strong><?= e($r['patient_name']) ?></strong> (<?= (int)$r['units_needed'] ?> unit<?= (int)$r['units_needed'] > 1 ? 's' : '' ?>)<br>
                <span class="text-muted" style="font-size:0.82rem;"><?= e($r['hospital_name']) ?> &mdash; <?= e($r['area']) ?>, <?= e($r['district']) ?></span>
                <?php if (!empty($r['notes'])): ?>
                  <div style="font-size:0.78rem;color:var(--gray-500);margin-top:3px;"><?= e($r['notes']) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <strong><?= e($r['requester_name']) ?></strong><br>
                <span class="text-muted" style="font-size:0.78rem;"><?= e($r['requester_phone']) ?></span>
              </td>
              <td>
                <span class="badge <?= $r['urgency'] === 'Emergency' ? 'badge-emergency' : 'badge-normal' ?>">
                  <?= e($r['urgency']) ?>
                </span><br>
                <span class="text-muted" style="font-size:0.8rem;">Need: <?= e($r['needed_date']) ?></span>
              </td>
              <td><span class="badge <?= $statusClass ?>"><?= e($r['status']) ?></span></td>
              <td>
                <div class="table-actions">
                  <form method="POST" action="<?= e(BASE_URL) ?>/admin/manage_requests.php" style="display:flex;flex-wrap:wrap;gap:6px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">

                    <?php if ($r['status'] !== 'Approved'): ?>
                      <button type="submit" name="action" value="approve" class="btn btn-sm btn-success">Approve</button>
                    <?php endif; ?>

                    <?php if ($r['status'] !== 'Fulfilled'): ?>
                      <button type="submit" name="action" value="fulfill" class="btn btn-sm btn-primary">Complete</button>
                    <?php endif; ?>

                    <a href="<?= e(BASE_URL) ?>/admin/messages.php?to=<?= (int)$r['requester_id'] ?>&amp;request_id=<?= (int)$r['id'] ?>" class="btn btn-sm btn-outline">Message</a>

                    <button type="submit" name="action" value="delete" class="btn btn-sm btn-danger" onclick="return confirm('Delete this blood request permanently?');">Delete</button>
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
