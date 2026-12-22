  </main>

  <footer class="site-footer">
    <div class="container footer-grid">
      <!-- Column 1: Brand & Emergency Card -->
      <div class="footer-brand">
        <div class="brand">
          <span class="brand-drop" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor">
              <path d="M12 2.2C12 2.2 5 10.1 5 14.8C5 18.8 8.1 22 12 22C15.9 22 19 18.8 19 14.8C19 10.1 12 2.2 12 2.2Z"/>
            </svg>
          </span>
          <span class="brand-text">
            <strong>Blood Link</strong>
            <small>Blood Connect Network</small>
          </span>
        </div>
        <p class="footer-desc">
          A privacy-first smart blood bank management platform connecting verified voluntary donors,
          hospitals, and patients in emergency need across Bangladesh.
        </p>

        <div class="footer-emergency-box">
          <div class="footer-emergency-label">
            <span class="live-dot" aria-hidden="true"></span>
            24/7 Emergency Blood Desk
          </div>
          <a href="tel:+8801773920595" class="footer-emergency-number">+880 1773-920595</a>
          <span class="footer-emergency-sub">National Emergency: <strong>999</strong> &bull; Health Line: <strong>16263</strong></span>
        </div>
      </div>

      <!-- Column 2: Quick Links -->
      <div class="footer-col">
        <h4>Quick Links</h4>
        <ul class="footer-links">
          <li><a href="<?= e(BASE_URL) ?>/search.php">Smart Donor Search</a></li>
          <li><a href="<?= e(BASE_URL) ?>/requests.php">Emergency Blood Board</a></li>
          <li><a href="<?= e(BASE_URL) ?>/eligibility.php">Donation Eligibility Checker</a></li>
          <li><a href="<?= e(BASE_URL) ?>/register.php">Become a Verified Donor</a></li>
          <li><a href="<?= e(BASE_URL) ?>/login.php">Donor / Admin Login</a></li>
        </ul>
      </div>

      <!-- Column 3: Safety & Privacy -->
      <div class="footer-col">
        <h4>Safety &amp; Privacy</h4>
        <ul class="footer-checklist">
          <li>Automatic 90-day medical cooldown</li>
          <li>Private in-app chat (no public phone leaks)</li>
          <li>Admin-verified donor trust badges</li>
          <li>Real-time 8-group blood stock tracking</li>
        </ul>
      </div>

      <!-- Column 4: Official Contact & Support -->
      <div class="footer-col">
        <h4>Contact &amp; Support</h4>
        <ul class="footer-contact-list">
          <li>
            <span class="footer-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
              </svg>
            </span>
            <div>
              <small>Emergency Contact</small>
              <a href="tel:+8801773920595">01773-920595</a>
            </div>
          </li>

          <li>
            <span class="footer-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                <polyline points="22,6 12,13 2,6"/>
              </svg>
            </span>
            <div>
              <small>Official Email</small>
              <a href="mailto:rakibsagour4@gmail.com">rakibsagour4@gmail.com</a>
            </div>
          </li>

          <li>
            <span class="footer-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                <circle cx="12" cy="10" r="3"/>
              </svg>
            </span>
            <div>
              <small>Blood Bank Coordinator</small>
              <span>MD Rakib Hasan &bull; Dhaka, BD</span>
            </div>
          </li>
        </ul>

        <a
          href="<?= e(BASE_URL) ?>/<?= is_logged_in() ? (is_admin() ? 'admin/messages.php' : 'user/messages.php?to=1') : 'login.php' ?>"
          class="footer-support-btn"
        >
          Message Admin Support &rarr;
        </a>
      </div>
    </div>

    <div class="footer-bottom">
      <div class="container footer-bottom-inner">
        <p>&copy; <?= date('Y') ?> <strong>Blood Link / Blood Connect</strong> &mdash; Managed by MD Rakib Hasan. All Rights Reserved.</p>
        <p class="footer-hotline">
          <span class="live-dot" aria-hidden="true"></span>
          Emergency Helpline: <a href="tel:+8801773920595"><strong>01773-920595</strong></a> &nbsp;|&nbsp; National: <strong>999 / 16263</strong>
        </p>
      </div>
    </div>
  </footer>

  <!-- Floating Rule-Based Smart Chatbot Widget -->
  <div class="chatbot-wrapper" id="chatbotWrapper">
    <div class="chatbot-panel" id="chatbotPanel" role="dialog" aria-label="Blood Link Smart Assistant" aria-hidden="true">
      <div class="chatbot-header">
        <div class="chatbot-title">
          <span class="chatbot-avatar" aria-hidden="true">+</span>
          <div>
            <strong>Blood Link Assistant</strong>
            <small>Live DB-Connected Bot</small>
          </div>
        </div>
        <button type="button" class="chatbot-close" id="chatbotClose" aria-label="Close chat assistant">&times;</button>
      </div>

      <div class="chatbot-messages" id="chatbotMessages" aria-live="polite">
        <div class="bot-msg bot-incoming">
          <p>Hello! I am the <strong>Blood Link Assistant</strong>. Type any blood group (like <strong>O+</strong>, <strong>A-</strong>, or <strong>AB+</strong>) to check live donor availability, or pick a quick action below.</p>
        </div>
      </div>

      <div class="chatbot-quick-actions" id="chatbotQuickActions">
        <button type="button" class="quick-chip" data-action="Need Blood Urgently">Need Blood Urgently</button>
        <button type="button" class="quick-chip" data-action="Can I Donate?">Can I Donate?</button>
        <button type="button" class="quick-chip" data-action="Find Donors">Find Donors</button>
        <button type="button" class="quick-chip" data-action="Contact Admin">Contact Admin</button>
      </div>

      <form class="chatbot-form" id="chatbotForm" autocomplete="off">
        <label for="chatbotInput" class="sr-only">Type a message or blood group</label>
        <input
          type="text"
          id="chatbotInput"
          placeholder="Type blood group (e.g. O+, A-) or question..."
          maxlength="200"
          required
        >
        <button type="submit" class="btn btn-primary btn-sm" aria-label="Send message">Send</button>
      </form>
    </div>

    <button
      type="button"
      class="chatbot-fab"
      id="chatbotToggle"
      aria-label="Open Blood Link Smart Assistant"
      aria-expanded="false"
      aria-controls="chatbotPanel"
    >
      <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
      </svg>
      <span class="chatbot-fab-pulse" aria-hidden="true"></span>
    </button>
  </div>

  <script src="<?= e(BASE_URL) ?>/assets/js/main.js?v=<?= (int)(@filemtime(__DIR__ . '/../assets/js/main.js') ?: 2) ?>" defer></script>
  <script src="<?= e(BASE_URL) ?>/assets/js/assistant.js?v=<?= (int)(@filemtime(__DIR__ . '/../assets/js/assistant.js') ?: 2) ?>" defer></script>
</body>
</html>
