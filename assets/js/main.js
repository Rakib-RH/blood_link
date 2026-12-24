/**
 * Blood Link / Blood Connect
 * Core Frontend Interactivity (Vanilla JS + Fetch API)
 * - Responsive Nav & Alert Dismissal
 * - Deferred Form Validation Accessibility (:user-invalid fallback)
 * - Accessible Password Visibility Show/Hide Toggle (login, register, profile)
 * - Live AJAX Donor Search (search.php)
 * - Interactive Blood Donation Eligibility Checker (eligibility.php)
 * - Real-Time AJAX In-App Private Messaging (user/messages.php & admin/messages.php)
 */

'use strict';

document.addEventListener('DOMContentLoaded', () => {
  const cfg = window.BLOODLINK_CONFIG || { baseUrl: '', isLoggedIn: false, userId: null, csrfToken: '' };

  // ---------------------------------------------------------------------------
  // 1. Mobile Navigation Toggle
  // ---------------------------------------------------------------------------
  const navToggle = document.getElementById('navToggle');
  const primaryNav = document.getElementById('primaryNav');
  if (navToggle && primaryNav) {
    navToggle.addEventListener('click', () => {
      const isOpen = primaryNav.classList.toggle('open');
      navToggle.setAttribute('aria-expanded', String(isOpen));
    });
  }

  // ---------------------------------------------------------------------------
  // 2. Dismissible Flash Alerts
  // ---------------------------------------------------------------------------
  document.querySelectorAll('.alert-close').forEach((btn) => {
    btn.addEventListener('click', () => {
      const alertEl = btn.closest('.alert');
      if (alertEl) alertEl.remove();
    });
  });

  // ---------------------------------------------------------------------------
  // 3. Deferred Form Validation ARIA + Fallback Support
  // ---------------------------------------------------------------------------
  const dirtyState = new WeakMap();
  const linkFieldError = (input, shown) => {
    const errorId = input.dataset ? input.dataset.error : '';
    if (!errorId) return;
    const ids = (input.getAttribute('aria-describedby') || '')
      .split(/\s+/)
      .filter((id) => id && id !== errorId);
    if (shown) ids.push(errorId);
    if (ids.length) input.setAttribute('aria-describedby', ids.join(' '));
    else input.removeAttribute('aria-describedby');
  };

  const updateFieldValidity = (input) => {
    if (!input.validity) return;
    const isValid = input.validity.valid;
    input.classList.toggle('user-invalid-fallback', !isValid);
    input.classList.toggle('user-valid-fallback', isValid);
    input.setAttribute('aria-invalid', isValid ? 'false' : 'true');
    linkFieldError(input, !isValid);
  };

  document.addEventListener('invalid', (e) => {
    const el = e.target;
    if (el && el.matches && el.matches('input, select, textarea')) {
      dirtyState.set(el, { interacted: true, blurred: true });
      updateFieldValidity(el);
    }
  }, true);

  document.addEventListener('blur', (e) => {
    const el = e.target;
    if (el && el.matches && el.matches('input, select, textarea')) {
      const state = dirtyState.get(el) || { interacted: false, blurred: false };
      state.blurred = true;
      dirtyState.set(el, state);
      if (state.interacted) updateFieldValidity(el);
    }
  }, true);

  document.addEventListener('input', (e) => {
    const el = e.target;
    if (el && el.matches && el.matches('input, select, textarea')) {
      const state = dirtyState.get(el) || { interacted: false, blurred: false };
      state.interacted = true;
      dirtyState.set(el, state);
      if (state.blurred) updateFieldValidity(el);
    }
  }, true);

  // ---------------------------------------------------------------------------
  // 3b. Accessible Password Show/Hide Toggle (login, register, profile)
  // ---------------------------------------------------------------------------
  const eyeShowSvg = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
  const eyeHideSvg = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';

  document.querySelectorAll('input[type="password"]').forEach((pwInput) => {
    if (pwInput.closest('.password-input-wrap')) return;

    const wrap = document.createElement('div');
    wrap.className = 'password-input-wrap';
    pwInput.parentNode.insertBefore(wrap, pwInput);
    wrap.appendChild(pwInput);

    const toggleBtn = document.createElement('button');
    toggleBtn.type = 'button';
    toggleBtn.className = 'password-toggle';
    toggleBtn.setAttribute('aria-label', 'Show password');
    toggleBtn.setAttribute('aria-pressed', 'false');
    toggleBtn.title = 'Show password';
    toggleBtn.innerHTML = eyeShowSvg;

    toggleBtn.addEventListener('click', () => {
      const showing = pwInput.type === 'text';
      pwInput.type = showing ? 'password' : 'text';
      toggleBtn.setAttribute('aria-pressed', String(!showing));
      toggleBtn.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
      toggleBtn.title = showing ? 'Show password' : 'Hide password';
      toggleBtn.innerHTML = showing ? eyeShowSvg : eyeHideSvg;
      pwInput.focus({ preventScroll: true });
    });

    wrap.appendChild(toggleBtn);
  });

  // ---------------------------------------------------------------------------
  // 4. AJAX Smart Donor Search (search.php)
  // ---------------------------------------------------------------------------
  const searchForm = document.getElementById('donorSearchForm');
  const resultsContainer = document.getElementById('donorResults');
  const resultsCount = document.getElementById('donorResultsCount');

  if (searchForm && resultsContainer) {
    let debounceTimer = null;

    const escapeHtml = (str) => {
      const div = document.createElement('div');
      div.textContent = str ?? '';
      return div.innerHTML;
    };

    const renderDonors = (data) => {
      const donors = data.donors || [];
      if (resultsCount) {
        resultsCount.textContent = `${donors.length} donor${donors.length === 1 ? '' : 's'} found`;
      }

      if (donors.length === 0) {
        resultsContainer.innerHTML = `
          <div class="empty-state" style="grid-column: 1 / -1;">
            <h3>No matching donors found</h3>
            <p>Try widening your area filter, switching "Available Only" off, or posting an emergency blood request.</p>
            <a href="${escapeHtml(cfg.baseUrl)}/requests.php" class="btn btn-primary btn-sm mt-1">View / Post Blood Request</a>
          </div>
        `;
        return;
      }

      resultsContainer.innerHTML = donors.map((d) => {
        const isAvailable = d.availability_status === 'Available';
        const isCooldown = d.availability_status === 'Not Available (Cooldown)';

        let statusBadge = `<span class="badge badge-unavailable">${escapeHtml(d.availability_status)}</span>`;
        if (isAvailable) {
          statusBadge = `<span class="badge badge-available">Available Now</span>`;
        } else if (isCooldown) {
          const daysText = d.days_remaining > 0 ? ` (${d.days_remaining}d left)` : '';
          statusBadge = `<span class="badge badge-cooldown">90-Day Cooldown${escapeHtml(daysText)}</span>`;
        }

        const verifiedBadge = Number(d.is_verified) === 1
          ? `<span class="badge badge-verified" title="Identity verified by Admin">&#10003; Verified</span>`
          : '';

        const lastDonated = d.last_donation_date ? escapeHtml(d.last_donation_date) : 'First-time / Not recorded';

        let actionBtn = '';
        if (cfg.isLoggedIn && Number(cfg.userId) === Number(d.id)) {
          actionBtn = `<a href="${escapeHtml(cfg.baseUrl)}/user/profile.php" class="btn btn-sm btn-light">Your Profile</a>`;
        } else if (cfg.isLoggedIn) {
          const msgPath = cfg.isAdmin ? '/admin/messages.php' : '/user/messages.php';
          actionBtn = `<a href="${escapeHtml(cfg.baseUrl)}${msgPath}?to=${encodeURIComponent(d.id)}" class="btn btn-sm btn-primary">Message Donor</a>`;
        } else {
          const nextUrl = encodeURIComponent(`${cfg.baseUrl}/user/messages.php?to=${d.id}`);
          actionBtn = `<a href="${escapeHtml(cfg.baseUrl)}/login.php?next=${nextUrl}" class="btn btn-sm btn-outline">Login to Message</a>`;
        }

        const privacyLabel = Number(d.show_phone) === 1 && d.phone
          ? `Phone: <strong>${escapeHtml(d.phone)}</strong>`
          : `<span class="text-muted" style="font-size:0.8rem;">Phone protected via in-app chat</span>`;

        return `
          <article class="card card-hover">
            <div class="donor-card-top">
              <div class="donor-identity">
                <div class="blood-pill" aria-label="Blood group ${escapeHtml(d.blood_group)}">${escapeHtml(d.blood_group)}</div>
                <div>
                  <h3 class="donor-name">${escapeHtml(d.full_name)}</h3>
                  <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:4px;">
                    ${verifiedBadge}
                    ${statusBadge}
                  </div>
                </div>
              </div>
            </div>

            <ul class="meta-list">
              <li><span>Location</span><strong>${escapeHtml(d.area)}, ${escapeHtml(d.district)}</strong></li>
              <li><span>Last Donated</span><strong>${lastDonated}</strong></li>
              ${isCooldown && d.next_eligible_date ? `<li><span>Eligible Again</span><strong>${escapeHtml(d.next_eligible_date)}</strong></li>` : ''}
            </ul>

            <div class="card-footer-actions">
              <div>${privacyLabel}</div>
              ${actionBtn}
            </div>
          </article>
        `;
      }).join('');
    };

    const fetchDonors = async () => {
      const formData = new FormData(searchForm);
      const params = new URLSearchParams();
      for (const [k, v] of formData.entries()) {
        if (String(v).trim() !== '') params.set(k, String(v).trim());
      }

      resultsContainer.innerHTML = `<div class="empty-state" style="grid-column:1 / -1;"><p>Searching verified donors...</p></div>`;

      try {
        const res = await fetch(`${cfg.baseUrl}/api/search_donors.php?${params.toString()}`, {
          headers: { 'Accept': 'application/json' }
        });
        if (!res.ok) throw new Error('Network response failed');
        const data = await res.json();
        renderDonors(data);
      } catch (err) {
        resultsContainer.innerHTML = `
          <div class="empty-state" style="grid-column:1 / -1;">
            <h3>Unable to load donors</h3>
            <p>Unable to reach the server right now. Please refresh and try again.</p>
          </div>
        `;
      }
    };

    searchForm.addEventListener('submit', (e) => {
      e.preventDefault();
      fetchDonors();
    });

    searchForm.querySelectorAll('select, input[type="checkbox"]').forEach((el) => {
      el.addEventListener('change', fetchDonors);
    });

    searchForm.querySelectorAll('input[type="text"]').forEach((el) => {
      el.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(fetchDonors, 280);
      });
    });

    const resetBtn = document.getElementById('resetDonorFilters');
    if (resetBtn) {
      resetBtn.addEventListener('click', () => {
        searchForm.reset();
        const availCheck = searchForm.querySelector('input[name="available_only"]');
        if (availCheck) availCheck.checked = false;
        fetchDonors();
      });
    }

    // Trigger initial AJAX load
    fetchDonors();
  }

  // ---------------------------------------------------------------------------
  // 5. Interactive Blood Donation Eligibility Checker (eligibility.php)
  // ---------------------------------------------------------------------------
  const eligibilityForm = document.getElementById('eligibilityForm');
  const eligibilityResult = document.getElementById('eligibilityResult');

  if (eligibilityForm && eligibilityResult) {
    eligibilityForm.addEventListener('submit', (e) => {
      e.preventDefault();

      const age = parseInt(document.getElementById('eligAge').value, 10);
      const weight = parseFloat(document.getElementById('eligWeight').value);
      const lastDateVal = document.getElementById('eligLastDonation').value;
      const healthy = document.getElementById('eligHealthy').checked;
      const noRecentSurgery = document.getElementById('eligNoSurgery').checked;

      const reasons = [];
      let nextEligibleStr = '';

      if (Number.isNaN(age) || age < 18 || age > 65) {
        reasons.push('Donors must be between 18 and 65 years old.');
      }

      if (Number.isNaN(weight) || weight < 50) {
        reasons.push('Minimum body weight required for safe whole-blood donation is 50 kg (110 lbs).');
      }

      if (!healthy) {
        reasons.push('You must feel completely healthy and free from fever, cold, or infection on donation day.');
      }

      if (!noRecentSurgery) {
        reasons.push('Major surgery, tattoos, or blood transfusions generally require a temporary medical deferral.');
      }

      if (lastDateVal) {
        const lastDate = new Date(lastDateVal + 'T00:00:00');
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        const diffDays = Math.floor((today.getTime() - lastDate.getTime()) / (1000 * 60 * 60 * 24));

        if (diffDays < 0) {
          reasons.push('Last donation date cannot be in the future.');
        } else if (diffDays < 90) {
          const remaining = 90 - diffDays;
          const nextDate = new Date(lastDate.getTime() + 90 * 24 * 60 * 60 * 1000);
          nextEligibleStr = nextDate.toISOString().split('T')[0];
          reasons.push(`Smart 90-Day Cooldown active: ${diffDays} day(s) have passed since your last donation. Please wait ${remaining} more day(s) (eligible on ${nextEligibleStr}).`);
        }
      }

      eligibilityResult.classList.remove('eligible', 'not-eligible');
      eligibilityResult.classList.add('show');

      if (reasons.length === 0) {
        eligibilityResult.classList.add('eligible');
        eligibilityResult.innerHTML = `
          <h3 style="margin:0 0 8px;">&#10003; Great News — You Appear Eligible to Donate!</h3>
          <p style="margin:0 0 12px;">You meet the standard age, weight, health, and 90-day recovery criteria. Final hemoglobin and blood pressure screening will be performed at the donation center.</p>
          <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <a href="${cfg.baseUrl}/${cfg.isLoggedIn ? 'user/dashboard.php' : 'register.php'}" class="btn btn-success btn-sm">
              ${cfg.isLoggedIn ? 'Go to My Donor Dashboard' : 'Register as a Donor Now'}
            </a>
            <a href="${cfg.baseUrl}/requests.php" class="btn btn-outline btn-sm">See Urgent Blood Requests</a>
          </div>
        `;
      } else {
        eligibilityResult.classList.add('not-eligible');
        const listHtml = reasons.map((r) => `<li>${r}</li>`).join('');
        eligibilityResult.innerHTML = `
          <h3 style="margin:0 0 8px;">Not Eligible to Donate Today</h3>
          <p style="margin:0 0 8px;">Based on the details provided, please defer donation for your safety:</p>
          <ul style="margin:0 0 12px;padding-left:20px;">${listHtml}</ul>
          <p style="margin:0;font-size:0.88rem;">You can still register on Blood Link to request blood or become automatically active once your cooldown ends.</p>
        `;
      }

      eligibilityResult.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });
  }

  // ---------------------------------------------------------------------------
  // 6. Real-Time AJAX In-App Private Messaging (User & Admin Inbox)
  // ---------------------------------------------------------------------------
  const chatApp = document.getElementById('chatApp');
  if (chatApp) {
    const partnerId = parseInt(chatApp.dataset.partnerId || '0', 10);
    const requestId = parseInt(chatApp.dataset.requestId || '0', 10);
    const chatFeed = document.getElementById('chatFeed');
    const chatForm = document.getElementById('chatComposeForm');
    const chatInput = document.getElementById('chatMessageInput');
    let lastMessageId = 0;

    const escapeText = (str) => {
      const div = document.createElement('div');
      div.textContent = str ?? '';
      return div.innerHTML;
    };

    const renderMessages = (messages, forceScroll = false) => {
      if (!chatFeed) return;
      const wasAtBottom = (chatFeed.scrollHeight - chatFeed.scrollTop - chatFeed.clientHeight) < 60;

      if (messages.length === 0) {
        chatFeed.innerHTML = `
          <div class="empty-state" style="margin:auto;">
            <p>No messages yet. Say hello to coordinate safely without exposing your phone number publicly.</p>
          </div>
        `;
        return;
      }

      const newestId = Number(messages[messages.length - 1].id);
      if (newestId === lastMessageId && !forceScroll) {
        return;
      }
      lastMessageId = newestId;

      chatFeed.innerHTML = messages.map((m) => {
        const isOutgoing = Number(m.sender_id) === Number(cfg.userId);
        const subjectHtml = m.subject
          ? `<div style="font-size:0.75rem;font-weight:700;margin-bottom:4px;opacity:0.85;">Re: ${escapeText(m.subject)}</div>`
          : '';
        return `
          <div class="chat-bubble ${isOutgoing ? 'outgoing' : 'incoming'}">
            ${subjectHtml}
            <div>${escapeText(m.message).replace(/\n/g, '<br>')}</div>
            <span class="chat-bubble-time">${escapeText(m.time_label)}</span>
          </div>
        `;
      }).join('');

      if (forceScroll || wasAtBottom) {
        chatFeed.scrollTop = chatFeed.scrollHeight;
      }
    };

    const pollMessages = async (forceScroll = false) => {
      if (!partnerId) return;
      try {
        const res = await fetch(`${cfg.baseUrl}/api/message_handler.php?action=fetch&partner_id=${partnerId}`, {
          headers: { 'Accept': 'application/json' }
        });
        if (!res.ok) return;
        const data = await res.json();
        if (data.success) {
          renderMessages(data.messages || [], forceScroll);
        }
      } catch (err) {
        // Silent retry on next poll tick
      }
    };

    if (partnerId > 0) {
      pollMessages(true);
      setInterval(() => pollMessages(false), 4000);
    }

    if (chatForm && chatInput && partnerId > 0) {
      chatForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const text = chatInput.value.trim();
        if (!text) return;

        const submitBtn = chatForm.querySelector('button[type="submit"]');
        if (submitBtn) submitBtn.disabled = true;

        try {
          const payload = new URLSearchParams();
          payload.set('action', 'send');
          payload.set('receiver_id', String(partnerId));
          payload.set('message', text);
          payload.set('csrf_token', cfg.csrfToken);
          if (requestId > 0) payload.set('request_id', String(requestId));

          const res = await fetch(`${cfg.baseUrl}/api/message_handler.php`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/x-www-form-urlencoded',
              'Accept': 'application/json'
            },
            body: payload.toString()
          });

          const data = await res.json();
          if (data.success) {
            chatInput.value = '';
            lastMessageId = 0;
            await pollMessages(true);
          } else {
            alert(data.error || 'Failed to send message.');
          }
        } catch (err) {
          alert('Network error while sending message.');
        } finally {
          if (submitBtn) submitBtn.disabled = false;
          chatInput.focus();
        }
      });

      // Allow Ctrl+Enter or Enter (without Shift) to send
      chatInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
          e.preventDefault();
          chatForm.requestSubmit();
        }
      });
    }
  }
});
