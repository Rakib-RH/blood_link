<?php
/**
 * Blood Link / Blood Connect
 * Emergency & Active Blood Requests Board (Public Page)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';

$filterGroup   = trim((string)($_GET['blood_group'] ?? ''));
$filterUrgency = trim((string)($_GET['urgency'] ?? ''));

$sql = "
    SELECT r.*, u.full_name AS requester_name, u.is_verified AS requester_verified
    FROM blood_requests r
    JOIN users u ON u.id = r.requester_id
    WHERE r.status = 'Approved'
";
$params = [];

if ($filterGroup !== '' && in_array($filterGroup, BLOOD_GROUPS, true)) {
    $sql .= ' AND r.blood_group = ?';
    $params[] = $filterGroup;
}

if (in_array($filterUrgency, ['Emergency', 'Normal'], true)) {
    $sql .= ' AND r.urgency = ?';
    $params[] = $filterUrgency;
}

$sql .= " ORDER BY FIELD(r.urgency, 'Emergency', 'Normal'), r.needed_date ASC, r.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();

$pageTitle  = 'Emergency Blood Requests Board — Blood Link';
$activePage = 'requests';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container page-banner-inner">
    <div>
      <h1>Emergency Blood Requests Board</h1>
      <p>Active, admin-approved blood requests across hospitals. Reach out privately to coordinate donation.</p>
    </div>
    <a href="<?= e(BASE_URL) ?>/<?= is_logged_in() ? 'user/my_requests.php' : 'login.php?next=' . urlencode(BASE_URL . '/user/my_requests.php') ?>" class="btn btn-primary">
      + Post New Blood Request
    </a>
  </div>
</section>

<div class="container">
  <form method="GET" class="filter-bar">
    <div class="form-grid-3" style="align-items:end;">
      <div class="field" style="margin-bottom:0;">
        <label for="reqBloodGroup">Filter by Blood Group</label>
        <select id="reqBloodGroup" name="blood_group">
          <option value="">All Blood Groups</option>
          <?php foreach (BLOOD_GROUPS as $bg): ?>
            <option value="<?= e($bg) ?>" <?= $filterGroup === $bg ? 'selected' : '' ?>><?= e($bg) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field" style="margin-bottom:0;">
        <label for="reqUrgency">Urgency Level</label>
        <select id="reqUrgency" name="urgency">
          <option value="">All Levels</option>
          <option value="Emergency" <?= $filterUrgency === 'Emergency' ? 'selected' : '' ?>>Emergency Only</option>
          <option value="Normal" <?= $filterUrgency === 'Normal' ? 'selected' : '' ?>>Normal Only</option>
        </select>
      </div>

      <div style="display:flex;gap:8px;">
        <button type="submit" class="btn btn-primary">Apply Filter</button>
        <a href="<?= e(BASE_URL) ?>/requests.php" class="btn btn-light">Reset</a>
      </div>
    </div>
  </form>

  <?php if (empty($requests)): ?>
    <div class="empty-state">
      <h3>No matching active requests</h3>
      <p>Try clearing filters or check back later.</p>
    </div>
  <?php else: ?>
    <div class="cards-grid">
      <?php foreach ($requests as $req):
        $isEmergency = $req['urgency'] === 'Emergency';
        $msgUrl = is_logged_in()
          ? BASE_URL . (is_admin() ? '/admin/messages.php' : '/user/messages.php') . '?to=' . (int)$req['requester_id'] . '&request_id=' . (int)$req['id']
          : BASE_URL . '/login.php?next=' . urlencode(BASE_URL . '/user/messages.php?to=' . (int)$req['requester_id'] . '&request_id=' . (int)$req['id']);
      ?>
        <article class="card card-hover request-card <?= $isEmergency ? 'is-emergency' : '' ?>">
          <div class="request-card-top">
            <div class="donor-identity">
              <div class="blood-pill"><?= e($req['blood_group']) ?></div>
              <div>
                <h3 class="donor-name"><?= e($req['patient_name']) ?></h3>
                <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:4px;">
                  <span class="badge <?= $isEmergency ? 'badge-emergency' : 'badge-normal' ?>">
                    <?= $isEmergency ? '&#9888; Emergency' : 'Normal' ?>
                  </span>
                  <span class="badge badge-approved"><?= (int)$req['units_needed'] ?> Unit<?= (int)$req['units_needed'] > 1 ? 's' : '' ?> Needed</span>
                </div>
              </div>
            </div>
          </div>

          <ul class="meta-list">
            <li><span>Hospital</span><strong><?= e($req['hospital_name']) ?></strong></li>
            <li><span>Area</span><strong><?= e($req['area']) ?>, <?= e($req['district']) ?></strong></li>
            <li><span>Needed Date</span><strong><?= e(date('M j, Y', strtotime($req['needed_date']))) ?></strong></li>
            <li>
              <span>Requester</span>
              <strong>
                <?= e($req['requester_name']) ?>
                <?php if ((int)$req['requester_verified'] === 1): ?>
                  <span class="badge badge-verified" style="margin-left:4px;">&#10003;</span>
                <?php endif; ?>
              </strong>
            </li>
          </ul>

          <?php if (!empty($req['notes'])): ?>
            <p class="request-notes"><?= e($req['notes']) ?></p>
          <?php endif; ?>

          <?php if (!empty($req['contact_note'])): ?>
            <p style="font-size:0.82rem;color:var(--gray-600);margin:0 0 12px;">
              <strong>Coordination Note:</strong> <?= e($req['contact_note']) ?>
            </p>
          <?php endif; ?>

          <div class="card-footer-actions">
            <span class="text-muted" style="font-size:0.8rem;"><?= e(time_ago($req['created_at'])) ?></span>
            <?php if (is_logged_in() && (int)$_SESSION['user_id'] === (int)$req['requester_id']): ?>
              <a href="<?= e(BASE_URL) ?>/user/my_requests.php" class="btn btn-sm btn-light">Your Request</a>
            <?php else: ?>
              <a href="<?= e($msgUrl) ?>" class="btn btn-sm btn-primary">Message Requester</a>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
