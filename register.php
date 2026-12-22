<?php
/**
 * Blood Link / Blood Connect
 * Combined Donor & Receiver Registration (register.php)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin/dashboard.php' : 'user/dashboard.php');
}

$errors = [];
$old = [
    'full_name'          => '',
    'email'              => '',
    'phone'              => '',
    'blood_group'        => '',
    'district'           => 'Dhaka',
    'area'               => '',
    'gender'             => 'Male',
    'date_of_birth'      => '',
    'weight_kg'          => '',
    'last_donation_date' => '',
    'is_donor'           => 1,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string)($_POST['csrf_token'] ?? '');
    foreach ($old as $k => $v) {
        if ($k === 'is_donor') {
            $old[$k] = isset($_POST['is_donor']) ? 1 : 0;
        } else {
            $old[$k] = trim((string)($_POST[$k] ?? ''));
        }
    }
    $password        = (string)($_POST['password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    if (!verify_csrf($csrf)) {
        $errors[] = 'Security token expired. Please submit the form again.';
    }
    if (mb_strlen($old['full_name']) < 2) {
        $errors[] = 'Full name must be at least 2 characters.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please provide a valid email address.';
    }
    if (mb_strlen($old['phone']) < 8) {
        $errors[] = 'Please provide a valid phone number.';
    }
    if (!in_array($old['blood_group'], BLOOD_GROUPS, true)) {
        $errors[] = 'Please select a valid blood group.';
    }
    if ($old['district'] === '' || $old['area'] === '') {
        $errors[] = 'Both district and area/neighborhood are required.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        // Check email uniqueness
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$old['email']]);
        if ($check->fetch()) {
            $errors[] = 'An account with this email already exists. Please log in instead.';
        }
    }

    if (empty($errors)) {
        $lastDonation = $old['last_donation_date'] !== '' ? $old['last_donation_date'] : null;
        $cooldown     = evaluate_donor_cooldown($lastDonation, $old['is_donor'] ? 'Available' : 'Unavailable');
        $status       = $old['is_donor'] ? $cooldown['status'] : 'Unavailable';

        $weightVal = $old['weight_kg'] !== '' ? (float)$old['weight_kg'] : null;
        $dobVal    = $old['date_of_birth'] !== '' ? $old['date_of_birth'] : null;

        $insert = $pdo->prepare('
            INSERT INTO users (
                full_name, email, password_hash, phone, blood_group,
                district, area, gender, date_of_birth, weight_kg,
                is_donor, last_donation_date, availability_status,
                is_verified, show_phone, role
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, "user")
        ');

        $insert->execute([
            $old['full_name'],
            $old['email'],
            password_hash($password, PASSWORD_DEFAULT),
            $old['phone'],
            $old['blood_group'],
            $old['district'],
            $old['area'],
            in_array($old['gender'], ['Male', 'Female', 'Other'], true) ? $old['gender'] : 'Male',
            $dobVal,
            $weightVal,
            $old['is_donor'],
            $lastDonation,
            $status,
        ]);

        $newUserId = (int)$pdo->lastInsertId();
        session_regenerate_id(true);
        $_SESSION['user_id']   = $newUserId;
        $_SESSION['user_name'] = $old['full_name'];
        $_SESSION['user_role'] = 'user';

        $msg = 'Registration successful! Your combined Donor & Receiver account is ready.';
        if ($cooldown['in_cooldown']) {
            $msg .= ' Note: Based on your last donation date, you are in a 90-day recovery cooldown (' . $cooldown['days_remaining'] . ' days left).';
        }
        set_flash('success', $msg);
        redirect('user/dashboard.php');
    }
}

$pageTitle  = 'Register — Blood Link';
$activePage = 'register';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="auth-container-wide">
    <div class="card">
      <div class="card-header">
        <h2>Create Your Blood Link Account</h2>
        <span class="badge badge-available">Combined Donor &amp; Receiver</span>
      </div>

      <p class="privacy-note">
        <strong>Privacy Protected:</strong> Your phone number is hidden publicly by default. Other users contact you via secure in-app private messaging until you choose to share details.
      </p>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-error" role="alert">
          <ul style="margin:0;padding-left:18px;">
            <?php foreach ($errors as $err): ?>
              <li><?= e($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="POST" action="<?= e(BASE_URL) ?>/register.php">
        <?= csrf_field() ?>

        <div class="form-grid">
          <div class="field">
            <label for="regName">Full Name *</label>
            <input type="text" id="regName" name="full_name" value="<?= e($old['full_name']) ?>" required autocomplete="name" placeholder="e.g. Md. Rakibul Islam" data-error="regNameErr">
            <div id="regNameErr" class="error-msg">Please enter your full name.</div>
          </div>

          <div class="field">
            <label for="regEmail">Email Address *</label>
            <input type="email" id="regEmail" name="email" value="<?= e($old['email']) ?>" required autocomplete="email" placeholder="you@example.com" data-error="regEmailErr">
            <div id="regEmailErr" class="error-msg">Enter a valid email like you@example.com.</div>
          </div>

          <div class="field">
            <label for="regPhone">Phone Number (Kept Private) *</label>
            <input type="tel" id="regPhone" name="phone" value="<?= e($old['phone']) ?>" required autocomplete="tel" placeholder="+8801XXXXXXXXX" data-error="regPhoneErr">
            <div id="regPhoneErr" class="error-msg">Enter your mobile phone number.</div>
          </div>

          <div class="field">
            <label for="regBloodGroup">Blood Group *</label>
            <select id="regBloodGroup" name="blood_group" required data-error="regBgErr">
              <option value="">Select Blood Group</option>
              <?php foreach (BLOOD_GROUPS as $bg): ?>
                <option value="<?= e($bg) ?>" <?= $old['blood_group'] === $bg ? 'selected' : '' ?>><?= e($bg) ?></option>
              <?php endforeach; ?>
            </select>
            <div id="regBgErr" class="error-msg">Please select your blood group.</div>
          </div>

          <div class="field">
            <label for="regDistrict">District *</label>
            <input type="text" id="regDistrict" name="district" value="<?= e($old['district']) ?>" required placeholder="e.g. Dhaka, Chattogram, Sylhet">
          </div>

          <div class="field">
            <label for="regArea">Area / Thana *</label>
            <input type="text" id="regArea" name="area" value="<?= e($old['area']) ?>" required placeholder="e.g. Uttara Sector 7, Mirpur 10">
          </div>

          <div class="field">
            <label for="regGender">Gender</label>
            <select id="regGender" name="gender">
              <option value="Male" <?= $old['gender'] === 'Male' ? 'selected' : '' ?>>Male</option>
              <option value="Female" <?= $old['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
              <option value="Other" <?= $old['gender'] === 'Other' ? 'selected' : '' ?>>Other</option>
            </select>
          </div>

          <div class="field">
            <label for="regWeight">Weight in kg (Optional)</label>
            <input type="number" id="regWeight" name="weight_kg" value="<?= e($old['weight_kg']) ?>" min="30" max="200" step="0.5" placeholder="e.g. 65">
          </div>

          <div class="field">
            <label for="regDob">Date of Birth (Optional)</label>
            <input type="date" id="regDob" name="date_of_birth" value="<?= e($old['date_of_birth']) ?>" max="<?= date('Y-m-d') ?>">
          </div>

          <div class="field">
            <label for="regLastDonation">Last Donation Date (Optional)</label>
            <span class="field-hint">Auto-calculates 90-day cooldown if recent</span>
            <input type="date" id="regLastDonation" name="last_donation_date" value="<?= e($old['last_donation_date']) ?>" max="<?= date('Y-m-d') ?>">
          </div>

          <div class="field">
            <label for="regPassword">Password *</label>
            <span class="field-hint">Minimum 6 characters</span>
            <input type="password" id="regPassword" name="password" required minlength="6" autocomplete="new-password" data-error="regPassErr">
            <div id="regPassErr" class="error-msg">Password must be at least 6 characters.</div>
          </div>

          <div class="field">
            <label for="regConfirm">Confirm Password *</label>
            <input type="password" id="regConfirm" name="confirm_password" required minlength="6" autocomplete="new-password" data-error="regConfErr">
            <div id="regConfErr" class="error-msg">Please confirm your password.</div>
          </div>

          <div class="field full-span">
            <label class="checkbox-row">
              <input type="checkbox" name="is_donor" value="1" <?= $old['is_donor'] ? 'checked' : '' ?>>
              <span>List me in the Blood Donor Directory (you can also post blood requests as a receiver anytime).</span>
            </label>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block mt-1">Create Account</button>
      </form>

      <p class="mt-2" style="text-align:center;font-size:0.9rem;">
        Already registered? <a href="<?= e(BASE_URL) ?>/login.php"><strong>Sign in here</strong></a>
      </p>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
