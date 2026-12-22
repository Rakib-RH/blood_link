<?php
/**
 * Blood Link / Blood Connect
 * User Blood Request Management (Post, Track Status, Mark Fulfilled)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

$user = require_user();
if ($user['role'] === 'admin') {
    redirect('admin/manage_requests.php');
}

$userId = (int)$user['id'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf((string)($_POST['csrf_token'] ?? ''))) {
        set_flash('error', 'Security token expired. Please try again.');
        redirect('user/my_requests.php');
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'create_request') {
        $patientName  = trim((string)($_POST['patient_name'] ?? ''));
        $bloodGroup   = trim((string)($_POST['blood_group'] ?? ''));
        $unitsNeeded  = max(1, min(10, (int)($_POST['units_needed'] ?? 1)));
        $hospitalName = trim((string)($_POST['hospital_name'] ?? ''));
        $district     = trim((string)($_POST['district'] ?? ''));
        $area         = trim((string)($_POST['area'] ?? ''));
        $urgency      = trim((string)($_POST['urgency'] ?? 'Normal'));
        $neededDate   = trim((string)($_POST['needed_date'] ?? ''));
        $contactNote  = trim((string)($_POST['contact_note'] ?? ''));
        $notes        = trim((string)($_POST['notes'] ?? ''));

        if ($patientName === '' || $hospitalName === '' || $district === '' || $area === '' || $neededDate === '') {
            $errors[] = 'Please fill in all required patient, hospital, location, and date fields.';
        }
        if (!in_array($bloodGroup, BLOOD_GROUPS, true)) {
            $errors[] = 'Please select a valid blood group.';
        }
        if (!in_array($urgency, ['Normal', 'Emergency'], true)) {
            $urgency = 'Normal';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare('
                INSERT INTO blood_requests (
                    requester_id, patient_name, blood_group, units_needed,
                    hospital_name, district, area, urgency, needed_date,
                    contact_note, notes, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "Pending")
            ');
            $stmt->execute([
                $userId,
                $patientName,
                $bloodGroup,
                $unitsNeeded,
                $hospitalName,
                $district,
                $area,
                $urgency,
                $neededDate,
                $contactNote !== '' ? $contactNote : 'Please message me via Blood Link for ward details.',
                $notes !== '' ? $notes : null,
            ]);

            set_flash('success', 'Your blood request has been submitted (Status: Pending Admin Approval). Once approved, it will appear on the public Emergency Board.');
            redirect('user/my_requests.php');
        }
    } elseif ($action === 'mark_fulfilled') {
        $reqId = (int)($_POST['request_id'] ?? 0);
        $upd = $pdo->prepare("UPDATE blood_requests SET status = 'Fulfilled' WHERE id = ? AND requester_id = ?");
        $upd->execute([$reqId, $userId]);
        set_flash('success', 'Blood request marked as Fulfilled! Thank you for updating the board.');
        redirect('user/my_requests.php');
    } elseif ($action === 'delete_request') {
        $reqId = (int)($_POST['request_id'] ?? 0);
        $del = $pdo->prepare('DELETE FROM blood_requests WHERE id = ? AND requester_id = ?');
        $del->execute([$reqId, $userId]);
        set_flash('info', 'Blood request removed.');
        redirect('user/my_requests.php');
    }
}

$stmt = $pdo->prepare('SELECT * FROM blood_requests WHERE requester_id = ? ORDER BY created_at DESC');
$stmt->execute([$userId]);
$myRequests = $stmt->fetchAll();

$unreadMsgs = get_unread_message_count($pdo, $userId);

$pageTitle  = 'My Blood Requests — Blood Link';
$activePage = 'user_requests';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-banner">
  <div class="container page-banner-inner">
    <div>
      <h1>My Blood Requests</h1>
      <p>Post new patient blood requests, monitor admin approval status, and mark fulfilled requests.</p>
    </div>
    <a href="<?= e(BASE_URL) ?>/search.php" class="btn btn-outline btn-sm">Search Donors Directly</a>
  </div>
</section>

<div class="container">
  <nav class="subnav-tabs" aria-label="User Panel Navigation">
    <a href="<?= e(BASE_URL) ?>/user/dashboard.php">Overview</a>
    <a href="<?= e(BASE_URL) ?>/user/profile.php">Profile &amp; Cooldown Settings</a>
    <a href="<?= e(BASE_URL) ?>/user/my_requests.php" class="active">My Blood Requests (<?= count($myRequests) ?>)</a>
    <a href="<?= e(BASE_URL) ?>/user/messages.php">Private Messages <?= $unreadMsgs > 0 ? '(' . $unreadMsgs . ' new)' : '' ?></a>
  </nav>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-error">
      <ul style="margin:0;padding-left:18px;">
        <?php foreach ($errors as $err): ?>
          <li><?= e($err) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <!-- Create New Blood Request Card -->
  <div class="card mb-2">
    <div class="card-header">
      <h2>Post a New Blood Request</h2>
      <span class="badge badge-pending">Reviewed by Admin</span>
    </div>

    <form method="POST" action="<?= e(BASE_URL) ?>/user/my_requests.php">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_request">

      <div class="form-grid-3">
        <div class="field">
          <label for="reqPatient">Patient Name &amp; Age *</label>
          <input type="text" id="reqPatient" name="patient_name" required placeholder="e.g. Rahim Uddin (Age 48)">
        </div>

        <div class="field">
          <label for="reqBg">Blood Group Needed *</label>
          <select id="reqBg" name="blood_group" required>
            <option value="">Select Group</option>
            <?php foreach (BLOOD_GROUPS as $bg): ?>
              <option value="<?= e($bg) ?>"><?= e($bg) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="reqUnits">Units (Bags) Needed *</label>
          <input type="number" id="reqUnits" name="units_needed" min="1" max="10" value="1" required>
        </div>

        <div class="field">
          <label for="reqHospital">Hospital Name *</label>
          <input type="text" id="reqHospital" name="hospital_name" required placeholder="e.g. Dhaka Medical College Hospital">
        </div>

        <div class="field">
          <label for="reqDistrict">District *</label>
          <input type="text" id="reqDistrict" name="district" value="<?= e($user['district']) ?>" required>
        </div>

        <div class="field">
          <label for="reqArea">Area / Location *</label>
          <input type="text" id="reqArea" name="area" value="<?= e($user['area']) ?>" required placeholder="e.g. Shahbagh, Uttara">
        </div>

        <div class="field">
          <label for="reqUrgency">Urgency Level *</label>
          <select id="reqUrgency" name="urgency" required>
            <option value="Normal">Normal (Scheduled)</option>
            <option value="Emergency">Emergency (Urgent / Critical)</option>
          </select>
        </div>

        <div class="field">
          <label for="reqDate">Date Needed *</label>
          <input type="date" id="reqDate" name="needed_date" value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" required>
        </div>

        <div class="field">
          <label for="reqContactNote">Coordination Note (Privacy-Safe)</label>
          <input type="text" id="reqContactNote" name="contact_note" placeholder="e.g. Message me in-app for Ward 8 details">
        </div>

        <div class="field full-span">
          <label for="reqNotes">Medical Context / Additional Notes</label>
          <textarea id="reqNotes" name="notes" rows="2" placeholder="Optional details such as surgery type, cross-matching status, or visiting hours..."></textarea>
        </div>
      </div>

      <button type="submit" class="btn btn-primary">Submit Blood Request</button>
    </form>
  </div>

  <!-- User's Submitted Requests Table -->
  <div class="card">
    <div class="card-header">
      <h2>Your Submitted Requests</h2>
    </div>

    <?php if (empty($myRequests)): ?>
      <div class="empty-state">
        <h3>No blood requests posted yet</h3>
        <p>Use the form above whenever you or a family member need blood donors.</p>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Blood</th>
              <th>Patient &amp; Hospital</th>
              <th>Urgency</th>
              <th>Needed Date</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($myRequests as $r):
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
                </td>
                <td>
                  <span class="badge <?= $r['urgency'] === 'Emergency' ? 'badge-emergency' : 'badge-normal' ?>">
                    <?= e($r['urgency']) ?>
                  </span>
                </td>
                <td><?= e(date('M j, Y', strtotime($r['needed_date']))) ?></td>
                <td><span class="badge <?= $statusClass ?>"><?= e($r['status']) ?></span></td>
                <td>
                  <div class="table-actions">
                    <?php if ($r['status'] !== 'Fulfilled'): ?>
                      <form method="POST" action="<?= e(BASE_URL) ?>/user/my_requests.php" style="display:inline;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="mark_fulfilled">
                        <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-success">Mark Fulfilled</button>
                      </form>
                    <?php endif; ?>
                    <form method="POST" action="<?= e(BASE_URL) ?>/user/my_requests.php" style="display:inline;" onsubmit="return confirm('Delete this blood request?');">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete_request">
                      <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
                      <button type="submit" class="btn btn-sm btn-light">Delete</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
