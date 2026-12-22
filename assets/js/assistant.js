/**
 * Blood Link / Blood Connect
 * Floating Rule-Based Smart Assistant Widget (Vanilla JS + AJAX -> api/assistant.php)
 */

'use strict';

document.addEventListener('DOMContentLoaded', () => {
  const cfg = window.BLOODLINK_CONFIG || { baseUrl: '' };

  const toggleBtn = document.getElementById('chatbotToggle');
  const closeBtn = document.getElementById('chatbotClose');
  const panel = document.getElementById('chatbotPanel');
  const messagesBox = document.getElementById('chatbotMessages');
  const form = document.getElementById('chatbotForm');
  const input = document.getElementById('chatbotInput');
  const quickActions = document.getElementById('chatbotQuickActions');

  if (!toggleBtn || !panel || !messagesBox || !form || !input) {
    return;
  }

  const setOpen = (open) => {
    panel.classList.toggle('open', open);
    panel.setAttribute('aria-hidden', String(!open));
    toggleBtn.setAttribute('aria-expanded', String(open));
    if (open) {
      input.focus();
    }
  };

  toggleBtn.addEventListener('click', () => {
    const currentlyOpen = panel.classList.contains('open');
    setOpen(!currentlyOpen);
  });

  if (closeBtn) {
    closeBtn.addEventListener('click', () => setOpen(false));
  }

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && panel.classList.contains('open')) {
      setOpen(false);
    }
  });

  /**
   * Append a message bubble safely using DOM nodes (XSS-safe).
   */
  const appendMessage = (text, sender = 'bot', links = []) => {
    const bubble = document.createElement('div');
    bubble.className = `bot-msg ${sender === 'user' ? 'bot-outgoing' : 'bot-incoming'}`;

    const lines = String(text || '').split('\n');
    lines.forEach((line, idx) => {
      const p = document.createElement('p');
      p.textContent = line;
      if (idx > 0) p.style.marginTop = '6px';
      bubble.appendChild(p);
    });

    if (Array.isArray(links) && links.length > 0) {
      const linkWrap = document.createElement('div');
      linkWrap.style.display = 'flex';
      linkWrap.style.flexWrap = 'wrap';
      linkWrap.style.gap = '6px';
      linkWrap.style.marginTop = '4px';

      links.forEach((lnk) => {
        if (!lnk || !lnk.url || !lnk.label) return;
        const a = document.createElement('a');
        a.className = 'bot-cta-link';
        a.href = lnk.url;
        a.textContent = lnk.label;
        linkWrap.appendChild(a);
      });

      bubble.appendChild(linkWrap);
    }

    messagesBox.appendChild(bubble);
    messagesBox.scrollTop = messagesBox.scrollHeight;
  };

  const sendToBot = async (queryText) => {
    const clean = queryText.trim();
    if (!clean) return;

    appendMessage(clean, 'user');

    // Temporary typing indicator
    const typingEl = document.createElement('div');
    typingEl.className = 'bot-msg bot-incoming';
    typingEl.innerHTML = '<p style="opacity:0.7;">Checking Blood Link database...</p>';
    messagesBox.appendChild(typingEl);
    messagesBox.scrollTop = messagesBox.scrollHeight;

    try {
      const res = await fetch(`${cfg.baseUrl}/api/assistant.php`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: JSON.stringify({ message: clean })
      });

      const data = await res.json();
      typingEl.remove();

      if (data && data.reply) {
        appendMessage(data.reply, 'bot', data.links || []);
      } else {
        appendMessage('Sorry, I could not process that right now. Try typing a blood group like O+ or A-.', 'bot');
      }
    } catch (err) {
      typingEl.remove();
      appendMessage('Connection issue while reaching Blood Link server. Please ensure XAMPP Apache & MySQL are running.', 'bot');
    }
  };

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const val = input.value;
    input.value = '';
    sendToBot(val);
  });

  if (quickActions) {
    quickActions.querySelectorAll('.quick-chip').forEach((chip) => {
      chip.addEventListener('click', () => {
        const actionText = chip.dataset.action || chip.textContent;
        sendToBot(actionText);
      });
    });
  }
});
