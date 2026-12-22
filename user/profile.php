<?php
/**
 * Blood Link / Blood Connect
 * User Profile & Smart 90-Day Cooldown Management (user/profile.php)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

$user = require_user();
if ($user['role'] === 'admin') {
    redirect('admin/dashboard.php');
}

$userId = (int)$user['id'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf((string)($_POST['csrf_token'] ?? ''))) {
        set_flash('error', 'Security token mismatch. Please try again.');
        redirect('user/profile.php');
    }

    $action = (string)($_POST['action'] ?? 'update_profile');

    if ($action === 'update_profile') {
        $fullName         = trim((string)($_POST['full_name'] ?? ''));
        $phone            = trim((string)($_POST['phone'] ?? ''));
        $bloodGroup       = trim((string)($_POST['blood_group'] ?? ''));
        $district         = trim((string)($_POST['district'] ?? ''));
        $area             = trim((string)($_POST['area'] ?? ''));
        $gender           = trim((string)($_POST['gender'] ?? 'Male'));
        $dob              = trim((string)($_POST['date_of_birth'] ?? ''));
        $weight           = trim((string)($_POST['weight_kg'] ?? ''));
        $lastDonationDate = trim((string)($_POST['last_donation_date'] ?? ''));
        $isDonor          = isset($_POST['is_donor']) ? 1 : 0;
        $showPhone        = isset($_POST['show_phone']) ? 1 : 0;
        $manualStatus     = trim((string)($_POST['availability_status'] ?? 'Available'));

        if (mb_strlen($fullName) < 2) {
            $errors[] = 'Full name must be at least 2 characters.';
        }
        if (mb_strlen($phone) < 8) {
            $errors[] = 'Please enter a valid phone number.';
        }
        if (!in_array($bloodGroup, BLOOD_GROUPS, true)) {
            $errors[] = 'Please choose a valid blood group.';
        }
        if ($district === '' || $area === '') {
            $errors[] = 'District and area are required.';
        }
        if ($lastDonationDate !== '' && strtotime($lastDonationDate) > strtotime('today')) {
            $errors[] = 'Last donation date cannot be in the future.';
        }

        if (empty($errors)) {
            $lastDateOrNull = $lastDonationDate !== '' ? $lastDonationDate : null;
            $desiredStatus  = in_array($manualStatus, ['Available', 'Unavailable'], true) ? $manualStatus : 'Available';

            // Apply Smart 90-Day Cooldown Logic
            $cooldown = evaluate_donor_cooldown($lastDateOrNull, $desiredStatus);
            $finalStatus = $cooldown['in_cooldown'] ? 'Not Available (Cooldown)' : $cooldown['status'];

            $stmt = $pdo->prepare('
                UPDATE users
                SET full_name = ?, phone = ?, blood_group = ?, district = ?, area = ?,
                    gender = ?, date_of_birth = ?, weight_kg = ?, is_donor = ?,
                    last_donation_date = ?, availability_status = ?, show_phone = ?
                WHERE id = ?
            ');
            $stmt->execute([
                $fullName,
                $phone,
                $bloodGroup,
                $district,
                $area,
                in_array($gender, ['Male', 'Female', 'Other'], true) ? $gender : 'Male',
                $dob !== '' ? $dob : null,
                $weight !== '' ? (float)$weight : null,
                $isDonor,
                $lastDateOrNull,
                $finalStatus,
                $showPhone,
                $userId,
            ]);

            $_SESSION['user_name'] = $fullName;

            if ($cooldown['in_cooldown']) {
                set_flash('warning', "Profile updated! Because your last donation was {$cooldown['days_passed']} day(s) ago (< 90 days), your status is automatically set to \"Not Available (Cooldown)\" with {$cooldown['days_remaining']} day(s) remaining (eligible on {$cooldown['next_eligible_date']}).");
            } else {
                set_flash('success', "Profile updated! Your donor availability status is currently \"{$finalStatus}\".");
            }
            redirect('user/profile.php');
        }
    } elseif ($action === 'change_password') {
        $currentPw = (string)($_POST['current_password'] ?? '');
        $newPw     = (string)($_POST['new_password'] ?? '');
        $confirmPw = (string)($_POST['confirm_password'] ?? '');

        if (!password_verify($currentPw, $user['password_hash'])) {
            $errors[] = 'Your current password is incorrect.';
        } elseif (strlen($newPw) < 6) {
            $errors[] = 'New password must be at least 6 characters.';
        } elseif ($newPw !== $confirmPw) {
            $errors[] = 'New password confirmation does not match.';
        } else {
            $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $upd->execute([password_hash($newPw, PASSWORD_DEFAULT), $userId]);
            set_flash('success', 'Password changed successfully.');
            redirect('user/profile.php');
        }
    }
}

$cooldown = evaluate_donor_cooldown($user['last_donation_date'], $user['availability_status']);
$unreadMsgs = get_unread_message_count($pdo, $userId);

$pageTitle  = 'Profile & 90-Day Cooldown — Blood Link';
$activePage = 'user_profile';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-banner">
  <div class="container page-banner-inner">
    <div>
      <h1>Donor Profile &amp; 90-Day Cooldown Settings</h1>
      <p>Keep your location, privacy settings, and last donation date up to date.</p>
    </div>
    <a href="<?= e(BASE_URL) ?>/user/dashboard.php" class="btn btn-light btn-sm">&larr; Back to Dashboard</a>
  </div>
</section>

<div class="container">
  <nav class="subnav-tabs" aria-label="User Panel Navigation">
    <a href="<?= e(BASE_URL) ?>/user/dashboard.php">Overview</a>
    <a href="<?= e(BASE_URL) ?>/user/profile.php" class="active">Profile &amp; Cooldown Settings</a>
    <a href="<?= e(BASE_URL) ?>/user/my_requests.php">My Blood Requests</a>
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

  <div class="two-col-layout" style="grid-template-columns: 1.45fr 0.85fr;">
    <!-- Main Profile & Cooldown Form -->
    <div class="card">
      <div class="card-header">
        <h2>Personal &amp; Donor Information</h2>
        <?php if ($cooldown['in_cooldown']): ?>
          <span class="badge badge-cooldown">Cooldown: <?= $cooldown['days_remaining'] ?>d left</span>
        <?php elseif ($user['availability_status'] === 'Available'): ?>
          <span class="badge badge-available">Available</span>
        <?php else: ?>
          <span class="badge badge-unavailable">Unavailable</span>
        <?php endif; ?>
      </div>

      <form method="POST" action="<?= e(BASE_URL) ?>/user/profile.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_profile">

        <div class="form-grid">
          <div class="field">
            <label for="profName">Full Name *</label>
            <input type="text" id="profName" name="full_name" value="<?= e($user['full_name']) ?>" required>
          </div>

          <div class="field">
            <label for="profEmail">Email Address (Read-only)</label>
            <input type="email" id="profEmail" value="<?= e($user['email']) ?>" disabled>
          </div>

          <div class="field">
            <label for="profPhone">Phone Number *</label>
            <input type="tel" id="profPhone" name="phone" value="<?= e($user['phone']) ?>" required>
          </div>

          <div class="field">
            <label for="profBg">Blood Group *</label>
            <select id="profBg" name="blood_group" required>
              <?php foreach (BLOOD_GROUPS as $bg): ?>
                <option value="<?= e($bg) ?>" <?= $user['blood_group'] === $bg ? 'selected' : '' ?>><?= e($bg) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="field">
            <label for="profDistrict">District *</label>
            <input type="text" id="profDistrict" name="district" value="<?= e($user['district']) ?>" required>
          </div>

          <div class="field">
            <label for="profArea">Area / Neighborhood *</label>
            <input type="text" id="profArea" name="area" value="<?= e($user['area']) ?>" required>
          </div>

          <div class="field">
            <label for="profGender">Gender</label>
            <select id="profGender" name="gender">
              <?php foreach (['Male', 'Female', 'Other'] as $g): ?>
                <option value="<?= $g ?>" <?= $user['gender'] === $g ? 'selected' : '' ?>><?= $g ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="field">
            <label for="profWeight">Weight (kg)</label>
            <input type="number" id="profWeight" name="weight_kg" step="0.5" min="30" max="200" value="<?= e((string)($user['weight_kg'] ?? '')) ?>">
          </div>

          <div class="field">
            <label for="profDob">Date of Birth</label>
            <input type="date" id="profDob" name="date_of_birth" value="<?= e((string)($user['date_of_birth'] ?? '')) ?>" max="<?= date('Y-m-d') ?>">
          </div>

          <div class="field">
            <label for="profLastDonation">Last Donation Date (Smart 90-Day Logic)</label>
            <span class="field-hint">&lt;90 days ago = automatic Cooldown; &ge;90 days = Available</span>
            <input type="date" id="profLastDonation" name="last_donation_date" value="<?= e((string)($user['last_donation_date'] ?? '')) ?>" max="<?= date('Y-m-d') ?>">
          </div>

          <div class="field full-span">
            <label for="profStatus">Availability Preference (when not in 90-day cooldown)</label>
            <select id="profStatus" name="availability_status" <?= $cooldown['in_cooldown'] ? 'disabled' : '' ?>>
              <option value="Available" <?= $user['availability_status'] === 'Available' ? 'selected' : '' ?>>Available to Donate</option>
              <option value="Unavailable" <?= $user['availability_status'] === 'Unavailable' ? 'selected' : '' ?>>Temporarily Unavailable</option>
            </select>
            <?php if ($cooldown['in_cooldown']): ?>
              <span class="field-hint" style="color:var(--amber-700);margin-top:4px;">
                Locked in "Not Available (Cooldown)" for <?= $cooldown['days_remaining'] ?> more day(s) until <?= e($cooldown['next_eligible_date']) ?>.
              </span>
            <?php endif; ?>
          </div>

          <div class="field full-span">
            <label class="checkbox-row">
              <input type="checkbox" name="is_donor" value="1" <?= (int)$user['is_donor'] === 1 ? 'checked' : '' ?>>
              <span>Appear in public Smart Donor Search directory</span>
            </label>
          </div>

          <div class="field full-span">
            <label class="checkbox-row">
              <input type="checkbox" name="show_phone" value="1" <?= (int)$user['show_phone'] === 1 ? 'checked' : '' ?>>
              <span>Display my phone number publicly on donor cards (unchecked = safer; users contact you via in-app messages first)</span>
            </label>
          </div>
        </div>

        <button type="submit" class="btn btn-primary mt-1">Save Profile &amp; Recalculate Eligibility</button>
      </form>
    </div>

    <!-- Change Password Card -->
    <div style="display:grid;gap:20px;">
      <div class="card">
        <div class="card-header">
          <h2>Change Password</h2>
        </div>
        <form method="POST" action="<?= e(BASE_URL) ?>/user/profile.php">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="change_password">

          <div class="field">
            <label for="curPw">Current Password</label>
            <input type="password" id="curPw" name="current_password" required autocomplete="current-password">
          </div>

          <div class="field">
            <label for="newPw">New Password</label>
            <span class="field-hint">At least 6 characters</span>
            <input type="password" id="newPw" name="new_password" required minlength="6" autocomplete="new-password">
          </div>

          <div class="field">
            <label for="confPw">Confirm New Password</label>
            <input type="password" id="confPw" name="confirm_password" required minlength="6" autocomplete="new-password">
          </div>

          <button type="submit" class="btn btn-outline btn-block">Update Password</button>
        </form>
      </div>

      <div class="card">
        <div class="card-header">
          <h3>Verification Badge</h3>
        </div>
        <?php if ((int)$user['is_verified'] === 1): ?>
          <p class="text-muted" style="margin:0;">
            <span class="badge badge-verified">&#10003; Verified Donor</span><br><br>
            Your profile has been reviewed and verified by the Blood Link Administrator. Receivers see your trust badge in search results.
          </p>
        <?php else: ?>
          <p class="text-muted" style="margin:0 0 12px;">
            Your donor profile is currently unverified. Message the Admin with your student/national ID info to earn the Verified Donor badge.
          </p>
          <a href="<?= e(BASE_URL) ?>/user/messages.php?to=1" class="btn btn-sm btn-outline">Request Verification from Admin</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
