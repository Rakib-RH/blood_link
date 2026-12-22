<?php
/**
 * Blood Link / Blood Connect
 * Public Landing Page (index.php)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';

sync_all_donor_cooldowns($pdo);

// Fetch live statistics
$totalDonors     = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user' AND is_donor = 1")->fetchColumn();
$availableDonors = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user' AND is_donor = 1 AND availability_status = 'Available'")->fetchColumn();
$totalStockBags  = (int)$pdo->query("SELECT COALESCE(SUM(units_available), 0) FROM blood_stock")->fetchColumn();

// Fetch live blood stock for all 8 groups
$stockRows = $pdo->query("SELECT blood_group, units_available, updated_at FROM blood_stock ORDER BY id ASC")->fetchAll();

// Fetch preview of active approved blood requests (Emergency first)
$urgentRequests = $pdo->query("
    SELECT r.*, u.full_name AS requester_name, u.is_verified AS requester_verified
    FROM blood_requests r
    JOIN users u ON u.id = r.requester_id
    WHERE r.status = 'Approved'
    ORDER BY FIELD(r.urgency, 'Emergency', 'Normal'), r.needed_date ASC, r.created_at DESC
    LIMIT 6
")->fetchAll();

// Fetch distinct districts for quick search
$districts = $pdo->query("SELECT DISTINCT district FROM users WHERE role = 'user' AND is_donor = 1 ORDER BY district ASC")->fetchAll(PDO::FETCH_COLUMN);

$pageTitle  = 'Blood Link / Blood Connect — Smart Blood Bank Management System';
$activePage = 'home';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero">
  <div class="container hero-grid">
    <div>
      <span class="hero-eyebrow">&#9829; Real-Time Donor &amp; Blood Bank Network</span>
      <h1>Every Drop Connects a Life. Find Verified Blood Donors Instantly.</h1>
      <p class="hero-lead">
        Blood Link connects emergency patients, hospitals, and verified voluntary donors with automatic
        90-day medical cooldown tracking, live blood bank inventory, and privacy-first in-app messaging.
      </p>
      <div class="hero-cta-group">
        <a href="<?= e(BASE_URL) ?>/search.php" class="btn btn-lg btn-hero-white">Find Donors Now</a>
        <a href="<?= e(BASE_URL) ?>/requests.php" class="btn btn-lg btn-hero-ghost">Urgent Requests</a>
        <a href="<?= e(BASE_URL) ?>/eligibility.php" class="btn btn-lg btn-hero-ghost">Can I Donate?</a>
      </div>

      <div class="hero-stats-strip">
        <div class="hero-stat">
          <strong><?= $availableDonors ?></strong>
          <span>Available Donors</span>
        </div>
        <div class="hero-stat">
          <strong><?= $totalStockBags ?></strong>
          <span>Blood Bags in Stock</span>
        </div>
        <div class="hero-stat">
          <strong><?= $totalDonors ?></strong>
          <span>Registered Donors</span>
        </div>
      </div>
    </div>

    <!-- Quick Blood Search Card -->
    <div class="hero-search-card">
      <h2>Quick Donor Search</h2>
      <p>Filter verified, available blood donors by group and area.</p>
      <form action="<?= e(BASE_URL) ?>/search.php" method="GET">
        <div class="field">
          <label for="quickBloodGroup">Blood Group Needed</label>
          <select id="quickBloodGroup" name="blood_group">
            <option value="">All Blood Groups</option>
            <?php foreach (BLOOD_GROUPS as $bg): ?>
              <option value="<?= e($bg) ?>"><?= e($bg) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="quickDistrict">District</label>
          <select id="quickDistrict" name="district">
            <option value="">All Districts</option>
            <?php foreach ($districts as $dist): ?>
              <option value="<?= e($dist) ?>"><?= e($dist) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="quickLocation">Area / Neighborhood (Optional)</label>
          <input type="text" id="quickLocation" name="location" placeholder="e.g. Uttara, Mirpur, Dhanmondi">
        </div>

        <input type="hidden" name="available_only" value="1">
        <button type="submit" class="btn btn-primary btn-block">Search Available Donors</button>
      </form>
    </div>
  </div>
</section>

<!-- Live Blood Stock Summary -->
<section class="section" id="live-stock">
  <div class="container">
    <div class="section-header">
      <div>
        <h2>Live Blood Bank Stock</h2>
        <p>Real-time blood bag inventory managed by Blood Link administrators.</p>
      </div>
      <a href="<?= e(BASE_URL) ?>/search.php" class="btn btn-outline btn-sm">Match with Donors &rarr;</a>
    </div>

    <div class="stock-grid">
      <?php foreach ($stockRows as $stock):
        $units = (int)$stock['units_available'];
        $isLow = $units <= 4;
      ?>
        <a
          href="<?= e(BASE_URL) ?>/search.php?blood_group=<?= urlencode($stock['blood_group']) ?>&amp;available_only=1"
          class="stock-card <?= $isLow ? 'stock-low' : '' ?>"
          title="Search <?= e($stock['blood_group']) ?> donors"
        >
          <div class="stock-group"><?= e($stock['blood_group']) ?></div>
          <div class="stock-units"><?= $units ?></div>
          <div class="stock-label"><?= $units === 1 ? 'Bag Available' : 'Bags Available' ?></div>
          <?php if ($isLow): ?>
            <span class="badge badge-emergency mt-1">Low Stock</span>
          <?php else: ?>
            <span class="badge badge-available mt-1">In Stock</span>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Urgent & Active Blood Requests Preview -->
<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <h2>Active &amp; Emergency Blood Requests</h2>
        <p>Verified requests needing donors right now. Message requesters privately without exposing phone numbers.</p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="<?= e(BASE_URL) ?>/requests.php" class="btn btn-outline btn-sm">View All Requests</a>
        <a href="<?= e(BASE_URL) ?>/<?= is_logged_in() ? 'user/my_requests.php' : 'register.php' ?>" class="btn btn-primary btn-sm">+ Post Blood Request</a>
      </div>
    </div>

    <?php if (empty($urgentRequests)): ?>
      <div class="empty-state">
        <h3>No active blood requests right now</h3>
        <p>All current emergency requests have been fulfilled.</p>
      </div>
    <?php else: ?>
      <div class="cards-grid">
        <?php foreach ($urgentRequests as $req):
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
                    <span class="badge badge-approved"><?= (int)$req['units_needed'] ?> Bag<?= (int)$req['units_needed'] > 1 ? 's' : '' ?></span>
                  </div>
                </div>
              </div>
            </div>

            <ul class="meta-list">
              <li><span>Hospital</span><strong><?= e($req['hospital_name']) ?></strong></li>
              <li><span>Location</span><strong><?= e($req['area']) ?>, <?= e($req['district']) ?></strong></li>
              <li><span>Needed By</span><strong><?= e(date('M j, Y', strtotime($req['needed_date']))) ?></strong></li>
              <li><span>Posted By</span><strong><?= e($req['requester_name']) ?></strong></li>
            </ul>

            <?php if (!empty($req['notes'])): ?>
              <p class="request-notes"><?= e($req['notes']) ?></p>
            <?php endif; ?>

            <div class="card-footer-actions">
              <span class="text-muted" style="font-size:0.8rem;">Posted <?= e(time_ago($req['created_at'])) ?></span>
              <?php if (is_logged_in() && (int)$_SESSION['user_id'] === (int)$req['requester_id']): ?>
                <a href="<?= e(BASE_URL) ?>/user/my_requests.php" class="btn btn-sm btn-light">Manage Request</a>
              <?php else: ?>
                <a href="<?= e($msgUrl) ?>" class="btn btn-sm btn-primary">Offer Help / Message</a>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- How Blood Link Protects Donors & Patients -->
<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <h2>Why Blood Link / Blood Connect?</h2>
        <p>Built for speed, medical safety, and donor privacy.</p>
      </div>
    </div>

    <div class="cards-grid">
      <div class="card">
        <h3>Smart 90-Day Cooldown</h3>
        <p class="text-muted">
          When a donor logs a donation date, Blood Link automatically marks them in a safe 90-day recovery cooldown,
          displays their remaining days, and restores them to <strong>Available</strong> automatically after 90 days.
        </p>
      </div>
      <div class="card">
        <h3>Privacy-First In-App Chat</h3>
        <p class="text-muted">
          Donor phone numbers are hidden by default. Receivers and donors coordinate safely via real-time
          in-app private messaging and share contact numbers only when both sides are ready.
        </p>
      </div>
      <div class="card">
        <h3>DB-Connected Smart Chatbot</h3>
        <p class="text-muted">
          Try the floating assistant at the bottom-right! Type any blood group like <strong>O+</strong> or
          <strong>AB-</strong> to query live MySQL donor availability and blood bank inventory immediately.
        </p>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
