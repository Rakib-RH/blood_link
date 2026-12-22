<?php
/**
 * Blood Link / Blood Connect
 * Smart Blood Donor Search Page (AJAX-Powered, Zero Full Page Reload)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';

$districts = $pdo->query("SELECT DISTINCT district FROM users WHERE role = 'user' AND is_donor = 1 ORDER BY district ASC")->fetchAll(PDO::FETCH_COLUMN);

$selectedGroup     = trim((string)($_GET['blood_group'] ?? ''));
$selectedDistrict  = trim((string)($_GET['district'] ?? ''));
$selectedLocation  = trim((string)($_GET['location'] ?? ''));
$availableOnlyInit = isset($_GET['available_only']) && $_GET['available_only'] === '1';

$pageTitle  = 'Smart Donor Search — Blood Link';
$activePage = 'search';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container page-banner-inner">
    <div>
      <h1>Smart Blood Donor Search</h1>
      <p>Real-time AJAX filtering by blood group, district, area, verification badge, and 90-day cooldown availability.</p>
    </div>
    <a href="<?= e(BASE_URL) ?>/requests.php" class="btn btn-outline btn-sm">View Emergency Requests</a>
  </div>
</section>

<div class="container">
  <form id="donorSearchForm" class="filter-bar" autocomplete="off">
    <div class="form-grid-3">
      <div class="field" style="margin-bottom:0;">
        <label for="searchBloodGroup">Blood Group</label>
        <select id="searchBloodGroup" name="blood_group">
          <option value="">All Blood Groups</option>
          <?php foreach (BLOOD_GROUPS as $bg): ?>
            <option value="<?= e($bg) ?>" <?= $selectedGroup === $bg ? 'selected' : '' ?>><?= e($bg) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field" style="margin-bottom:0;">
        <label for="searchDistrict">District</label>
        <select id="searchDistrict" name="district">
          <option value="">All Districts</option>
          <?php foreach ($districts as $dist): ?>
            <option value="<?= e($dist) ?>" <?= $selectedDistrict === $dist ? 'selected' : '' ?>><?= e($dist) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field" style="margin-bottom:0;">
        <label for="searchLocation">Area / Neighborhood</label>
        <input
          type="text"
          id="searchLocation"
          name="location"
          value="<?= e($selectedLocation) ?>"
          placeholder="Type area (e.g. Uttara, Mirpur, Banani)..."
        >
      </div>
    </div>

    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:14px;margin-top:16px;padding-top:14px;border-top:1px solid var(--gray-100);">
      <div style="display:flex;flex-wrap:wrap;gap:18px;">
        <label class="checkbox-row">
          <input type="checkbox" name="available_only" value="1" <?= $availableOnlyInit ? 'checked' : '' ?>>
          <span>Available Now Only (exclude 90-day cooldown)</span>
        </label>
        <label class="checkbox-row">
          <input type="checkbox" name="verified_only" value="1">
          <span>Verified Donors Only</span>
        </label>
      </div>

      <div style="display:flex;gap:8px;align-items:center;">
        <span id="donorResultsCount" class="text-muted" style="font-weight:600;font-size:0.88rem;">Loading donors...</span>
        <button type="button" id="resetDonorFilters" class="btn btn-sm btn-light">Reset</button>
        <button type="submit" class="btn btn-sm btn-primary">Filter</button>
      </div>
    </div>
  </form>

  <!-- Live AJAX Results Grid -->
  <div id="donorResults" class="cards-grid" aria-live="polite">
    <div class="empty-state" style="grid-column: 1 / -1;">
      <p>Loading available blood donors...</p>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
