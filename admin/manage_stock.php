<?php
/**
 * Blood Link / Blood Connect
 * Admin Blood Inventory / Stock Management (All 8 Blood Groups)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

$admin   = require_admin();
$adminId = (int)$admin['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf((string)($_POST['csrf_token'] ?? ''))) {
        set_flash('error', 'Security token mismatch.');
        redirect('admin/manage_stock.php');
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'bulk_update' && isset($_POST['units']) && is_array($_POST['units'])) {
        $stmt = $pdo->prepare('UPDATE blood_stock SET units_available = ?, updated_by = ? WHERE blood_group = ?');
        foreach ($_POST['units'] as $bg => $val) {
            if (in_array($bg, BLOOD_GROUPS, true)) {
                $safeUnits = max(0, min(999, (int)$val));
                $stmt->execute([$safeUnits, $adminId, $bg]);
            }
        }
        set_flash('success', 'All blood bank stock quantities have been updated successfully!');
        redirect('admin/manage_stock.php');
    }

    if ($action === 'adjust') {
        $bg    = trim((string)($_POST['blood_group'] ?? ''));
        $delta = (int)($_POST['delta'] ?? 0);
        if (in_array($bg, BLOOD_GROUPS, true) && $delta !== 0) {
            $stmt = $pdo->prepare('
                UPDATE blood_stock
                SET units_available = GREATEST(0, units_available + ?), updated_by = ?
                WHERE blood_group = ?
            ');
            $stmt->execute([$delta, $adminId, $bg]);
            set_flash('success', "Updated {$bg} stock by " . ($delta > 0 ? "+{$delta}" : (string)$delta) . ' bag(s).');
        }
        redirect('admin/manage_stock.php');
    }
}

$stockRows = $pdo->query("
    SELECT s.*, u.full_name AS updater_name
    FROM blood_stock s
    LEFT JOIN users u ON u.id = s.updated_by
    ORDER BY s.id ASC
")->fetchAll();

$totalUnits = array_sum(array_map(static fn($r) => (int)$r['units_available'], $stockRows));
$unreadAdminMsgs = get_unread_message_count($pdo, $adminId);

$pageTitle  = 'Blood Stock Management — Admin Panel';
$activePage = 'admin_stock';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-banner">
  <div class="container page-banner-inner">
    <div>
      <h1>Blood Bank Inventory Management</h1>
      <p>Update available bags across all 8 blood groups. Changes reflect instantly on the landing page and smart chatbot.</p>
    </div>
    <span class="badge badge-available" style="font-size:0.9rem;padding:8px 14px;">Total Stock: <?= $totalUnits ?> Bags</span>
  </div>
</section>

<div class="container">
  <nav class="subnav-tabs" aria-label="Admin Navigation">
    <a href="<?= e(BASE_URL) ?>/admin/dashboard.php">Dashboard</a>
    <a href="<?= e(BASE_URL) ?>/admin/manage_stock.php" class="active">Blood Stock Inventory</a>
    <a href="<?= e(BASE_URL) ?>/admin/manage_users.php">Users &amp; Donors</a>
    <a href="<?= e(BASE_URL) ?>/admin/manage_requests.php">Blood Requests</a>
    <a href="<?= e(BASE_URL) ?>/admin/messages.php">Admin Inbox <?= $unreadAdminMsgs > 0 ? '(' . $unreadAdminMsgs . ' new)' : '' ?></a>
  </nav>

  <!-- Quick +/- Adjustment Cards -->
  <div class="stock-grid mb-2">
    <?php foreach ($stockRows as $s):
      $units = (int)$s['units_available'];
      $isLow = $units <= 4;
    ?>
      <div class="stock-card <?= $isLow ? 'stock-low' : '' ?>">
        <div class="stock-group"><?= e($s['blood_group']) ?></div>
        <div class="stock-units"><?= $units ?></div>
        <div class="stock-label"><?= $isLow ? 'Low Stock Alert' : 'Available Bags' ?></div>
        <div style="display:flex;justify-content:center;gap:6px;margin-top:12px;">
          <form method="POST" action="<?= e(BASE_URL) ?>/admin/manage_stock.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="adjust">
            <input type="hidden" name="blood_group" value="<?= e($s['blood_group']) ?>">
            <input type="hidden" name="delta" value="-1">
            <button type="submit" class="btn btn-sm btn-light" title="Remove 1 bag" <?= $units === 0 ? 'disabled' : '' ?>>-1</button>
          </form>
          <form method="POST" action="<?= e(BASE_URL) ?>/admin/manage_stock.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="adjust">
            <input type="hidden" name="blood_group" value="<?= e($s['blood_group']) ?>">
            <input type="hidden" name="delta" value="1">
            <button type="submit" class="btn btn-sm btn-primary" title="Add 1 bag">+1</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Bulk Set Exact Quantities Table -->
  <div class="card">
    <div class="card-header">
      <h2>Set Exact Blood Bag Counts</h2>
    </div>
    <form method="POST" action="<?= e(BASE_URL) ?>/admin/manage_stock.php">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="bulk_update">

      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Blood Group</th>
              <th>Status</th>
              <th>Available Bags (Units)</th>
              <th>Last Updated</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($stockRows as $s):
              $units = (int)$s['units_available'];
            ?>
              <tr>
                <td><span class="blood-pill blood-pill-sm"><?= e($s['blood_group']) ?></span></td>
                <td>
                  <?php if ($units === 0): ?>
                    <span class="badge badge-emergency">Out of Stock</span>
                  <?php elseif ($units <= 4): ?>
                    <span class="badge badge-pending">Low Stock</span>
                  <?php else: ?>
                    <span class="badge badge-available">Healthy Stock</span>
                  <?php endif; ?>
                </td>
                <td style="max-width:160px;">
                  <input
                    type="number"
                    name="units[<?= e($s['blood_group']) ?>]"
                    value="<?= $units ?>"
                    min="0"
                    max="999"
                    required
                    style="width:110px;padding:7px 10px;border:1px solid var(--gray-300);border-radius:var(--radius-sm);"
                  >
                </td>
                <td class="text-muted" style="font-size:0.84rem;">
                  <?= e(date('M j, Y g:i A', strtotime($s['updated_at']))) ?>
                  <?= !empty($s['updater_name']) ? ' by ' . e($s['updater_name']) : '' ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="mt-2" style="display:flex;justify-content:flex-end;">
        <button type="submit" class="btn btn-primary">Save All Stock Updates</button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
