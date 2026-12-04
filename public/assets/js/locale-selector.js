/**
 * DreamSheets - Locale & Country Selector Client Scripts
 * Handles dropdown toggles, AJAX preference saves, real-time search, and UI updates
 */

document.addEventListener('DOMContentLoaded', () => {
  // Elements
  const loginTrigger = document.getElementById('loginDropdownTrigger');
  const loginPopover = document.getElementById('loginPopover');

  const langTrigger = document.getElementById('langDropdownTrigger');
  const langPopover = document.getElementById('langPopover');
  const langTriggerText = document.getElementById('langTriggerText');
  const langRadios = document.querySelectorAll('input[name="store_language"]');

  const countryTrigger = document.getElementById('countryDropdownTrigger');
  const countryPopover = document.getElementById('countryPopover');
  const countryTriggerFlag = document.getElementById('countryTriggerFlag');
  const countryTriggerText = document.getElementById('countryTriggerText');
  const countrySearch = document.getElementById('countrySearchInput');
  const countryButtons = document.querySelectorAll('.country-item-btn');

  const learnMoreBtn = document.getElementById('langLearnMoreBtn');
  const learnMoreModal = document.getElementById('localeLearnMoreModal');
  const modalCloseBtns = document.querySelectorAll('.js-close-locale-modal');

  // Close all popovers
  function closeAllPopovers() {
    if (loginPopover) {
      loginPopover.classList.remove('is-open');
      loginTrigger?.setAttribute('aria-expanded', 'false');
    }
    if (langPopover) {
      langPopover.classList.remove('is-open');
      langTrigger?.setAttribute('aria-expanded', 'false');
    }
    if (countryPopover) {
      countryPopover.classList.remove('is-open');
      countryTrigger?.setAttribute('aria-expanded', 'false');
    }
  }

  // 0. Login Popover Toggle
  if (loginTrigger && loginPopover) {
    loginTrigger.addEventListener('click', (e) => {
      e.stopPropagation();
      const isOpen = loginPopover.classList.contains('is-open');
      closeAllPopovers();
      if (!isOpen) {
        loginPopover.classList.add('is-open');
        loginTrigger.setAttribute('aria-expanded', 'true');
      }
    });

    loginPopover.addEventListener('click', (e) => {
      e.stopPropagation();
    });
  }

  // 1. Language Popover Toggle
  if (langTrigger && langPopover) {
    langTrigger.addEventListener('click', (e) => {
      e.stopPropagation();
      const isOpen = langPopover.classList.contains('is-open');
      closeAllPopovers();
      if (!isOpen) {
        langPopover.classList.add('is-open');
        langTrigger.setAttribute('aria-expanded', 'true');
      }
    });
  }

  // 2. Country Popover Toggle
  if (countryTrigger && countryPopover) {
    countryTrigger.addEventListener('click', (e) => {
      e.stopPropagation();
      const isOpen = countryPopover.classList.contains('is-open');
      closeAllPopovers();
      if (!isOpen) {
        countryPopover.classList.add('is-open');
        countryTrigger.setAttribute('aria-expanded', 'true');
        if (countrySearch) {
          countrySearch.value = '';
          filterCountries('');
          setTimeout(() => countrySearch.focus(), 80);
        }
      }
    });
  }

  // Prevent dropdown clicks from closing themselves
  langPopover?.addEventListener('click', (e) => e.stopPropagation());
  countryPopover?.addEventListener('click', (e) => e.stopPropagation());

  // Close on outside click
  document.addEventListener('click', () => {
    closeAllPopovers();
  });

  // Close on ESC key
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeAllPopovers();
      closeModal();
    }
  });

  // 3. Language Selection & AJAX Save
  langRadios.forEach((radio) => {
    radio.addEventListener('change', async (e) => {
      const selectedLang = e.target.value;
      const langName = e.target.dataset.name || 'English';

      // Update active label styles
      document.querySelectorAll('.locale-radio-label').forEach((lbl) => {
        lbl.classList.remove('is-selected');
      });
      e.target.closest('.locale-radio-label')?.classList.add('is-selected');

      // Update button tooltip & accessibility immediately
      if (langTriggerText) {
        langTriggerText.textContent = langName;
      }
      if (langTrigger) {
        langTrigger.setAttribute('title', 'Language: ' + langName);
        langTrigger.setAttribute('aria-label', 'Select Language (Current: ' + langName + ')');
      }

      // Smoothly close popover
      setTimeout(() => {
        closeAllPopovers();
      }, 150);

      try {
        const res = await fetch('/api/locale.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
          },
          body: JSON.stringify({ language: selectedLang })
        });

        const data = await res.json();
        if (data.success) {
          showToastNotification(`Language set to ${data.current_lang.name} (${data.current_lang.short})`);
          // Soft reload so the entire page renders with translated server-side content
          setTimeout(() => {
            window.location.reload();
          }, 350);
        }
      } catch (err) {
        console.error('Error saving language preference:', err);
      }
    });
  });

  // 4. Country Search Filtering
  function filterCountries(query) {
    const q = query.trim().toLowerCase();
    let hasMatches = false;

    countryButtons.forEach((btn) => {
      const name = (btn.dataset.name || '').toLowerCase();
      const code = (btn.dataset.code || '').toLowerCase();
      const curr = (btn.dataset.currency || '').toLowerCase();

      if (!q || name.includes(q) || code.includes(q) || curr.includes(q)) {
        btn.style.display = 'flex';
        hasMatches = true;
      } else {
        btn.style.display = 'none';
      }
    });

    const noResults = document.getElementById('countryNoResults');
    if (noResults) {
      noResults.style.display = hasMatches ? 'none' : 'block';
    }
  }

  if (countrySearch) {
    countrySearch.addEventListener('input', (e) => {
      filterCountries(e.target.value);
    });
  }

  // 5. Country Selection & AJAX Save
  countryButtons.forEach((btn) => {
    btn.addEventListener('click', async (e) => {
      e.preventDefault();
      const countryCode = btn.dataset.code;
      const countryName = btn.dataset.name;
      const countryFlag = btn.dataset.flag;

      // Update UI active states
      countryButtons.forEach((b) => b.classList.remove('is-active'));
      btn.classList.add('is-active');

      // Update trigger button
      if (countryTriggerFlag) countryTriggerFlag.textContent = countryFlag;
      if (countryTriggerText) countryTriggerText.textContent = countryName;

      // Close popover
      setTimeout(() => {
        closeAllPopovers();
      }, 150);

      try {
        const res = await fetch('/api/locale.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
          },
          body: JSON.stringify({ country: countryCode })
        });

        const data = await res.json();
        if (data.success) {
          showToastNotification(`Country set to ${data.current_country.name} (${data.current_country.currency})`);
          // Soft reload to apply prices and currencies across all components
          setTimeout(() => {
            window.location.reload();
          }, 350);
        }
      } catch (err) {
        console.error('Error saving country preference:', err);
      }
    });
  });

  // 6. Learn More Modal
  function openModal() {
    closeAllPopovers();
    if (learnMoreModal) {
      learnMoreModal.classList.add('is-visible');
      document.body.style.overflow = 'hidden';
    }
  }

  function closeModal() {
    if (learnMoreModal) {
      learnMoreModal.classList.remove('is-visible');
      document.body.style.overflow = '';
    }
  }

  learnMoreBtn?.addEventListener('click', (e) => {
    e.preventDefault();
    openModal();
  });

  modalCloseBtns.forEach((btn) => {
    btn.addEventListener('click', closeModal);
  });

  learnMoreModal?.addEventListener('click', (e) => {
    if (e.target === learnMoreModal) {
      closeModal();
    }
  });

  // Toast notification helper
  function showToastNotification(message) {
    let toast = document.getElementById('dsLocaleToast');
    if (!toast) {
      toast = document.createElement('div');
      toast.id = 'dsLocaleToast';
      toast.style.cssText = `
        position: fixed;
        bottom: 24px;
        right: 24px;
        background: #1B3B2B;
        color: #FFFFFF;
        padding: 0.75rem 1.25rem;
        border-radius: 8px;
        font-size: 0.85rem;
        font-weight: 500;
        box-shadow: 0 4px 16px rgba(0,0,0,0.18);
        z-index: 3000;
        opacity: 0;
        transform: translateY(12px);
        transition: all 0.22s ease;
        display: flex;
        align-items: center;
        gap: 0.5rem;
      `;
      document.body.appendChild(toast);
    }
    toast.innerHTML = `<span>✓</span> <span>${message}</span>`;
    toast.style.opacity = '1';
    toast.style.transform = 'translateY(0)';

    clearTimeout(toast._timeout);
    toast._timeout = setTimeout(() => {
      toast.style.opacity = '0';
      toast.style.transform = 'translateY(12px)';
    }, 2800);
  }
});
