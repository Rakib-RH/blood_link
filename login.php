<?php
/**
 * Blood Link / Blood Connect
 * User & Admin Authentication (login.php)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin/dashboard.php' : 'user/dashboard.php');
}

$error = '';
$email = '';
$next  = trim((string)($_GET['next'] ?? ($_POST['next'] ?? '')));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $csrf     = (string)($_POST['csrf_token'] ?? '');

    if (!verify_csrf($csrf)) {
        $error = 'Security token mismatch. Please try submitting again.';
    } elseif ($email === '' || $password === '') {
        $error = 'Please enter both your email address and password.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = (int)$user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_role'] = $user['role'];

            sync_all_donor_cooldowns($pdo);
            set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');

            // Safe local redirect check (prevent open redirect)
            if ($next !== '' && str_starts_with($next, '/') && !str_starts_with($next, '//')) {
                header('Location: ' . $next);
                exit;
            }

            redirect($user['role'] === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php');
        } else {
            $error = 'Invalid email address or password. Please try again.';
        }
    }
}

$pageTitle  = 'Login — Blood Link';
$activePage = 'login';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="auth-container">
    <div class="card">
      <div class="card-header">
        <h2>Sign In to Blood Link</h2>
        <span class="badge badge-normal">Donor / Receiver / Admin</span>
      </div>

      <?php if ($error !== ''): ?>
        <div class="alert alert-error" role="alert">
          <span><?= e($error) ?></span>
        </div>
      <?php endif; ?>

      <form method="POST" action="<?= e(BASE_URL) ?>/login.php">
        <?= csrf_field() ?>
        <?php if ($next !== ''): ?>
          <input type="hidden" name="next" value="<?= e($next) ?>">
        <?php endif; ?>

        <div class="field">
          <label for="loginEmail">Email Address</label>
          <span id="loginEmailHint" class="field-hint">Format: name@example.com</span>
          <input
            type="email"
            id="loginEmail"
            name="email"
            value="<?= e($email) ?>"
            required
            autocomplete="email"
            aria-describedby="loginEmailHint"
            data-error="loginEmailErr"
            placeholder="you@bloodlink.com"
          >
          <div id="loginEmailErr" class="error-msg">Please enter a valid email address.</div>
        </div>

        <div class="field">
          <label for="loginPassword">Password</label>
          <input
            type="password"
            id="loginPassword"
            name="password"
            required
            autocomplete="current-password"
            data-error="loginPasswordErr"
            placeholder="Enter your password"
          >
          <div id="loginPasswordErr" class="error-msg">Password is required.</div>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Sign In</button>
      </form>

      <p class="mt-2" style="text-align:center;font-size:0.9rem;">
        Don't have an account yet? <a href="<?= e(BASE_URL) ?>/register.php"><strong>Create a Donor/Receiver Account</strong></a>
      </p>

      <div class="demo-box">
        <strong>Live Presentation Demo Credentials:</strong><br>
        &bull; <strong>Admin:</strong> <code>rakibsagour4@gmail.com</code> / <code>01773920595</code><br>
        &bull; <strong>Available Donor (O+):</strong> <code>rafiq@bloodlink.com</code> / <code>donor123</code><br>
        &bull; <strong>Cooldown Donor (A+):</strong> <code>nusrat@bloodlink.com</code> / <code>donor123</code>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
