<?php
/**
 * Blood Link / Blood Connect
 * Interactive Blood Donation Eligibility Checker (Client-Side JS Evaluation)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';

$pageTitle  = 'Blood Donation Eligibility Checker — Blood Link';
$activePage = 'eligibility';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container page-banner-inner">
    <div>
      <h1>Interactive Blood Donation Eligibility Checker</h1>
      <p>Check in seconds whether you meet the age, body weight, health, and 90-day cooldown guidelines.</p>
    </div>
    <a href="<?= e(BASE_URL) ?>/register.php" class="btn btn-primary btn-sm">Become a Donor</a>
  </div>
</section>

<div class="container">
  <div class="two-col-layout">
    <!-- Interactive Checker Form -->
    <div class="card">
      <div class="card-header">
        <h2>Quick Self-Assessment</h2>
        <span class="badge badge-normal">Instant JS Check</span>
      </div>

      <form id="eligibilityForm" novalidate>
        <div class="form-grid">
          <div class="field">
            <label for="eligAge">Your Age (Years)</label>
            <span class="field-hint">Must be between 18 and 65</span>
            <input type="number" id="eligAge" name="age" min="10" max="100" required placeholder="e.g. 24" data-error="eligAgeErr">
            <div id="eligAgeErr" class="error-msg">Please enter your age in years.</div>
          </div>

          <div class="field">
            <label for="eligWeight">Body Weight (kg)</label>
            <span class="field-hint">Minimum 50 kg required</span>
            <input type="number" id="eligWeight" name="weight" min="20" max="250" step="0.5" required placeholder="e.g. 62" data-error="eligWeightErr">
            <div id="eligWeightErr" class="error-msg">Please enter your weight in kg.</div>
          </div>
        </div>

        <div class="field">
          <label for="eligLastDonation">Last Whole-Blood Donation Date (Leave blank if never donated)</label>
          <span class="field-hint">We automatically check the 90-day medical recovery interval</span>
          <input type="date" id="eligLastDonation" name="last_donation_date" max="<?= date('Y-m-d') ?>">
        </div>

        <div class="field">
          <label class="checkbox-row">
            <input type="checkbox" id="eligHealthy" checked>
            <span>I am feeling well today with no fever, cold, flu, or active antibiotic treatment.</span>
          </label>
        </div>

        <div class="field">
          <label class="checkbox-row">
            <input type="checkbox" id="eligNoSurgery" checked>
            <span>I have NOT had major surgery, blood transfusion, or a new tattoo/piercing in the past 6 months.</span>
          </label>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Check My Eligibility</button>
      </form>

      <div id="eligibilityResult" class="eligibility-result" role="status" aria-live="polite"></div>
    </div>

    <!-- Educational Guidelines & Blood Compatibility Chart -->
    <div style="display:grid;gap:20px;">
      <div class="card">
        <div class="card-header">
          <h3>Standard Medical Guidelines</h3>
        </div>
        <ul style="margin:0;padding-left:20px;display:grid;gap:8px;color:var(--gray-700);">
          <li><strong>Age Limit:</strong> 18 to 65 years old.</li>
          <li><strong>Minimum Weight:</strong> 50 kg (110 lbs) or above.</li>
          <li><strong>90-Day Cooldown:</strong> At least 90 days (3 months) must pass between whole-blood donations so red blood cells and iron stores recover safely.</li>
          <li><strong>Before Donating:</strong> Sleep well, eat a light iron-rich meal, and drink plenty of water before visiting the blood bank.</li>
        </ul>
      </div>

      <div class="card">
        <div class="card-header">
          <h3>Red Blood Cell Compatibility Reference</h3>
        </div>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Blood Group</th>
                <th>Can Donate To</th>
                <th>Can Receive From</th>
              </tr>
            </thead>
            <tbody>
              <tr><td><strong>O-</strong></td><td>All Groups (Universal Donor)</td><td>O-</td></tr>
              <tr><td><strong>O+</strong></td><td>O+, A+, B+, AB+</td><td>O+, O-</td></tr>
              <tr><td><strong>A-</strong></td><td>A+, A-, AB+, AB-</td><td>A-, O-</td></tr>
              <tr><td><strong>A+</strong></td><td>A+, AB+</td><td>A+, A-, O+, O-</td></tr>
              <tr><td><strong>B-</strong></td><td>B+, B-, AB+, AB-</td><td>B-, O-</td></tr>
              <tr><td><strong>B+</strong></td><td>B+, AB+</td><td>B+, B-, O+, O-</td></tr>
              <tr><td><strong>AB-</strong></td><td>AB+, AB-</td><td>AB-, A-, B-, O-</td></tr>
              <tr><td><strong>AB+</strong></td><td>AB+ Only</td><td>All Groups (Universal Receiver)</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
