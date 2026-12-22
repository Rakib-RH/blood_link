<?php
/**
 * Blood Link / Blood Connect
 * User Dashboard (Combined Donor & Receiver Hub)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

$user = require_user();
if ($user['role'] === 'admin') {
    redirect('admin/dashboard.php');
}

$userId = (int)$user['id'];

// Handle Quick "Log a Blood Donation" action right from Dashboard
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'log_donation') {
    if (!verify_csrf((string)($_POST['csrf_token'] ?? ''))) {
        set_flash('error', 'Invalid security token.');
        redirect('user/dashboard.php');
    }

    $donationDate = trim((string)($_POST['donation_date'] ?? ''));
    $hospital     = trim((string)($_POST['hospital_or_center'] ?? ''));
    $units        = max(1, min(3, (int)($_POST['units_donated'] ?? 1)));
    $notes        = trim((string)($_POST['notes'] ?? ''));

    if ($donationDate === '' || $hospital === '') {
        set_flash('error', 'Please enter both the donation date and hospital/center name.');
        redirect('user/dashboard.php');
    }

    if (strtotime($donationDate) > strtotime('today')) {
        set_flash('error', 'Donation date cannot be in the future.');
        redirect('user/dashboard.php');
    }

    // Record in donations table
    $ins = $pdo->prepare('
        INSERT INTO donations (donor_id, blood_group, donation_date, hospital_or_center, units_donated, notes)
        VALUES (?, ?, ?, ?, ?, ?)
    ');
    $ins->execute([$userId, $user['blood_group'], $donationDate, $hospital, $units, $notes !== '' ? $notes : null]);

    // Update user's last_donation_date if newer than current value (or null)
    $latestDate = $donationDate;
    if (!empty($user['last_donation_date']) && strtotime($user['last_donation_date']) > strtotime($donationDate)) {
        $latestDate = $user['last_donation_date'];
    }

    $cooldown = evaluate_donor_cooldown($latestDate, $user['availability_status']);
    $upd = $pdo->prepare('UPDATE users SET last_donation_date = ?, availability_status = ? WHERE id = ?');
    $upd->execute([$latestDate, $cooldown['status'], $userId]);

    if ($cooldown['in_cooldown']) {
        set_flash('success', "Donation logged! Thank you for saving a life. Smart 90-day cooldown is now active ({$cooldown['days_remaining']} days remaining until {$cooldown['next_eligible_date']}).");
    } else {
        set_flash('success', 'Past donation logged! Over 90 days have elapsed, so your status remains Available.');
    }
    redirect('user/dashboard.php');
}

// Re-evaluate cooldown info for UI banner
$cooldown = evaluate_donor_cooldown($user['last_donation_date'], $user['availability_status']);
$progressPct = $cooldown['in_cooldown']
    ? min(100, max(3, (int)round(($cooldown['days_passed'] / COOLDOWN_DAYS) * 100)))
    : 100;

// Fetch KPI stats
$stmtDonCount = $pdo->prepare('SELECT COUNT(*) FROM donations WHERE donor_id = ?');
$stmtDonCount->execute([$userId]);
$donationCount = (int)$stmtDonCount->fetchColumn();

$stmtReqCount = $pdo->prepare('SELECT COUNT(*) FROM blood_requests WHERE requester_id = ?');
$stmtReqCount->execute([$userId]);
$myRequestsCount = (int)$stmtReqCount->fetchColumn();

$unreadMsgs = get_unread_message_count($pdo, $userId);

// Fetch recent donation history
$stmtHistory = $pdo->prepare('SELECT * FROM donations WHERE donor_id = ? ORDER BY donation_date DESC, id DESC LIMIT 5');
$stmtHistory->execute([$userId]);
$donations = $stmtHistory->fetchAll();

// Fetch active approved requests matching the user's blood group
$stmtMatching = $pdo->prepare("
    SELECT r.*, u.full_name AS requester_name
    FROM blood_requests r
    JOIN users u ON u.id = r.requester_id
    WHERE r.status = 'Approved'
      AND r.blood_group = ?
      AND r.requester_id <> ?
    ORDER BY FIELD(r.urgency, 'Emergency', 'Normal'), r.needed_date ASC
    LIMIT 4
");
$stmtMatching->execute([$user['blood_group'], $userId]);
$matchingRequests = $stmtMatching->fetchAll();

$adminId = (int)($pdo->query("SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1")->fetchColumn() ?: 1);

$pageTitle  = 'My Dashboard — Blood Link';
$activePage = 'user_dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-banner">
  <div class="container page-banner-inner">
    <div>
      <h1>Welcome, <?= e($user['full_name']) ?></h1>
      <p>
        Blood Group: <strong><?= e($user['blood_group']) ?></strong> &bull;
        <?= e($user['area']) ?>, <?= e($user['district']) ?>
        <?php if ((int)$user['is_verified'] === 1): ?>
          &bull; <span class="badge badge-verified">&#10003; Verified Donor</span>
        <?php else: ?>
          &bull; <span class="badge badge-pending">Pending Admin Verification</span>
        <?php endif; ?>
      </p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a href="<?= e(BASE_URL) ?>/user/my_requests.php" class="btn btn-primary btn-sm">+ Post Blood Request</a>
      <a href="<?= e(BASE_URL) ?>/user/messages.php?to=<?= $adminId ?>" class="btn btn-outline btn-sm">Message Admin</a>
    </div>
  </div>
</section>

<div class="container">
  <nav class="subnav-tabs" aria-label="User Panel Navigation">
    <a href="<?= e(BASE_URL) ?>/user/dashboard.php" class="active">Overview</a>
    <a href="<?= e(BASE_URL) ?>/user/profile.php">Profile &amp; Cooldown Settings</a>
    <a href="<?= e(BASE_URL) ?>/user/my_requests.php">My Blood Requests (<?= $myRequestsCount ?>)</a>
    <a href="<?= e(BASE_URL) ?>/user/messages.php">Private Messages <?= $unreadMsgs > 0 ? '(' . $unreadMsgs . ' new)' : '' ?></a>
  </nav>

  <!-- Smart 90-Day Cooldown Status Banner -->
  <div class="cooldown-banner <?= $cooldown['in_cooldown'] ? 'in-cooldown' : 'is-ready' ?>">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
      <div>
        <strong style="font-size:1.05rem;">
          <?php if ($cooldown['in_cooldown']): ?>
            Smart 90-Day Cooldown Active &mdash; <?= $cooldown['days_remaining'] ?> Day<?= $cooldown['days_remaining'] === 1 ? '' : 's' ?> Remaining
          <?php elseif ($user['availability_status'] === 'Available'): ?>
            &#10003; You Are Currently Available to Donate Blood
          <?php else: ?>
            Donor Availability Currently Set to Unavailable
          <?php endif; ?>
        </strong>
        <p style="margin:4px 0 0;font-size:0.9rem;color:var(--gray-700);">
          <?php if ($cooldown['in_cooldown']): ?>
            Last donation recorded on <strong><?= e($user['last_donation_date']) ?></strong> (<?= $cooldown['days_passed'] ?> of 90 days elapsed).
            Your account will automatically switch back to <strong>Available</strong> on <strong><?= e($cooldown['next_eligible_date']) ?></strong>.
          <?php else: ?>
            <?php if (!empty($user['last_donation_date'])): ?>
              Last donation was on <strong><?= e($user['last_donation_date']) ?></strong> (<?= $cooldown['days_passed'] ?> days ago &mdash; 90-day cooldown completed).
            <?php else: ?>
              No recent donation cooldown active. You can respond to emergency requests or update your last donation date anytime.
            <?php endif; ?>
          <?php endif; ?>
        </p>
      </div>
      <a href="<?= e(BASE_URL) ?>/user/profile.php" class="btn btn-sm btn-light">Update Donation Date</a>
    </div>

    <div class="progress-track" role="progressbar" aria-valuenow="<?= $progressPct ?>" aria-valuemin="0" aria-valuemax="100">
      <div class="progress-fill" style="width: <?= $progressPct ?>%;"></div>
    </div>
    <div style="display:flex;justify-content:space-between;font-size:0.78rem;color:var(--gray-600);">
      <span><?= $cooldown['in_cooldown'] ? $cooldown['days_passed'] . ' days recovered' : '90-day recovery met' ?></span>
      <span>90-Day Medical Standard</span>
    </div>
  </div>

  <!-- KPI Cards -->
  <div class="kpi-grid">
    <div class="kpi-card">
      <div class="kpi-label">Donor Status</div>
      <div class="kpi-value" style="font-size:1.3rem;">
        <?= e($cooldown['status']) ?>
      </div>
      <div class="kpi-sub">Blood Group: <strong><?= e($user['blood_group']) ?></strong></div>
    </div>

    <div class="kpi-card kpi-green">
      <div class="kpi-label">Donations Logged</div>
      <div class="kpi-value"><?= $donationCount ?></div>
      <div class="kpi-sub">Voluntary blood donations</div>
    </div>

    <div class="kpi-card kpi-amber">
      <div class="kpi-label">My Blood Requests</div>
      <div class="kpi-value"><?= $myRequestsCount ?></div>
      <div class="kpi-sub"><a href="<?= e(BASE_URL) ?>/user/my_requests.php">Manage requests &rarr;</a></div>
    </div>

    <div class="kpi-card kpi-blue">
      <div class="kpi-label">Unread Messages</div>
      <div class="kpi-value"><?= $unreadMsgs ?></div>
      <div class="kpi-sub"><a href="<?= e(BASE_URL) ?>/user/messages.php">Open private inbox &rarr;</a></div>
    </div>
  </div>

  <div class="two-col-layout">
    <!-- Quick Log Donation Form -->
    <div class="card">
      <div class="card-header">
        <h2>Log a Blood Donation</h2>
        <span class="badge badge-normal">Auto-Triggers 90-Day Cooldown</span>
      </div>
      <form method="POST" action="<?= e(BASE_URL) ?>/user/dashboard.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="log_donation">

        <div class="form-grid">
          <div class="field">
            <label for="donDate">Donation Date *</label>
            <input type="date" id="donDate" name="donation_date" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="field">
            <label for="donUnits">Bags Donated</label>
            <input type="number" id="donUnits" name="units_donated" value="1" min="1" max="2" required>
          </div>
        </div>

        <div class="field">
          <label for="donHospital">Hospital / Blood Bank Center *</label>
          <input type="text" id="donHospital" name="hospital_or_center" required placeholder="e.g. Dhaka Medical College Blood Bank">
        </div>

        <div class="field">
          <label for="donNotes">Notes (Optional)</label>
          <input type="text" id="donNotes" name="notes" placeholder="e.g. Emergency patient support or campus blood drive">
        </div>

        <button type="submit" class="btn btn-primary btn-block">Record Donation &amp; Update Cooldown</button>
      </form>
    </div>

    <!-- Matching Blood Requests for Your Group -->
    <div class="card">
      <div class="card-header">
        <h2>Patients Needing <?= e($user['blood_group']) ?> Blood</h2>
        <a href="<?= e(BASE_URL) ?>/requests.php?blood_group=<?= urlencode($user['blood_group']) ?>" class="btn btn-sm btn-ghost">See All</a>
      </div>

      <?php if (empty($matchingRequests)): ?>
        <div class="empty-state">
          <p>No active requests specifically for <strong><?= e($user['blood_group']) ?></strong> right now.</p>
          <a href="<?= e(BASE_URL) ?>/requests.php" class="btn btn-sm btn-outline mt-1">Browse All Blood Requests</a>
        </div>
      <?php else: ?>
        <div style="display:grid;gap:12px;">
          <?php foreach ($matchingRequests as $req): ?>
            <div style="padding:12px 14px;border:1px solid var(--gray-200);border-radius:var(--radius-sm);background:var(--gray-50);">
              <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                <strong><?= e($req['patient_name']) ?></strong>
                <span class="badge <?= $req['urgency'] === 'Emergency' ? 'badge-emergency' : 'badge-normal' ?>">
                  <?= e($req['urgency']) ?>
                </span>
              </div>
              <p style="margin:4px 0 10px;font-size:0.86rem;color:var(--gray-600);">
                <?= e($req['hospital_name']) ?> (<?= e($req['area']) ?>) &bull; <?= (int)$req['units_needed'] ?> unit(s) needed by <?= e($req['needed_date']) ?>
              </p>
              <a href="<?= e(BASE_URL) ?>/user/messages.php?to=<?= (int)$req['requester_id'] ?>&amp;request_id=<?= (int)$req['id'] ?>" class="btn btn-sm btn-primary">
                Message <?= e($req['requester_name']) ?>
              </a>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Recent Donation History Table -->
  <div class="card mt-3">
    <div class="card-header">
      <h2>My Donation History</h2>
    </div>
    <?php if (empty($donations)): ?>
      <p class="text-muted">You have not logged any donations yet. Record your first donation above to track your impact.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Date</th>
              <th>Blood Group</th>
              <th>Hospital / Center</th>
              <th>Units</th>
              <th>Notes</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($donations as $d): ?>
              <tr>
                <td><strong><?= e(date('M j, Y', strtotime($d['donation_date']))) ?></strong></td>
                <td><span class="blood-pill blood-pill-sm"><?= e($d['blood_group']) ?></span></td>
                <td><?= e($d['hospital_or_center']) ?></td>
                <td><?= (int)$d['units_donated'] ?> Bag(s)</td>
                <td><?= e($d['notes'] ?? '—') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
