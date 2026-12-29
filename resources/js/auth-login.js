function togglePasswordVisibility() {
  const input = document.getElementById('password');
  const eyeIcon = document.getElementById('passwordEyeIcon');
  const eyeOffIcon = document.getElementById('passwordEyeOffIcon');
  const toggleBtn = document.getElementById('togglePasswordBtn');
  if (!input) return;

  const isPassword = input.type === 'password';
  input.type = isPassword ? 'text' : 'password';
  if (eyeIcon) eyeIcon.classList.toggle('hidden', isPassword);
  if (eyeOffIcon) eyeOffIcon.classList.toggle('hidden', !isPassword);
  if (toggleBtn) toggleBtn.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
}

function switchGuestTab(tab) {
  const contentNew = document.getElementById('guestTabContentNew');
  const contentTrack = document.getElementById('guestTabContentTrack');
  const btnNew = document.getElementById('guestTabBtnNew');
  const btnTrack = document.getElementById('guestTabBtnTrack');

  const activeClass =
    'flex-1 py-3 text-xs font-semibold uppercase tracking-wider text-indigo-600 border-b-2 border-indigo-600 bg-white transition-colors';
  const inactiveClass =
    'flex-1 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 hover:text-slate-600 transition-colors';

  const isNew = tab === 'new';
  if (contentNew) contentNew.classList.toggle('hidden', !isNew);
  if (contentTrack) contentTrack.classList.toggle('hidden', isNew);
  if (btnNew) {
    btnNew.className = isNew ? activeClass : inactiveClass;
    btnNew.setAttribute('aria-selected', isNew ? 'true' : 'false');
  }
  if (btnTrack) {
    btnTrack.className = isNew ? inactiveClass : activeClass;
    btnTrack.setAttribute('aria-selected', isNew ? 'false' : 'true');
  }
}

function openLoginHelpModal(tab = 'new') {
  const modal = document.getElementById('loginHelpModal');
  const iconClosed = document.getElementById('guestConciergeIconClosed');
  const iconOpen = document.getElementById('guestConciergeIconOpen');
  const toggleBtn = document.getElementById('guestConciergeToggleBtn');

  if (!modal) return;
  modal.classList.remove('hidden');
  modal.classList.add('flex');
  if (iconClosed) iconClosed.classList.add('hidden');
  if (iconOpen) iconOpen.classList.remove('hidden');
  if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'true');
  switchGuestTab(tab);
  setTimeout(() => {
    document.getElementById(tab === 'new' ? 'nik_input' : 'track_ticket')?.focus();
  }, 60);
}

function closeLoginHelpModal() {
  const modal = document.getElementById('loginHelpModal');
  const iconClosed = document.getElementById('guestConciergeIconClosed');
  const iconOpen = document.getElementById('guestConciergeIconOpen');
  const toggleBtn = document.getElementById('guestConciergeToggleBtn');

  if (!modal) return;
  modal.classList.remove('flex');
  modal.classList.add('hidden');
  if (iconClosed) iconClosed.classList.remove('hidden');
  if (iconOpen) iconOpen.classList.add('hidden');
  if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
}

function toggleLoginHelpModal() {
  const modal = document.getElementById('loginHelpModal');
  if (modal && !modal.classList.contains('hidden')) {
    closeLoginHelpModal();
  } else {
    openLoginHelpModal('new');
  }
}

function initLoginPage() {
  document.getElementById('togglePasswordBtn')?.addEventListener('click', togglePasswordVisibility);

  document.querySelectorAll('[data-open-help-modal]').forEach((el) => {
    el.addEventListener('click', () => {
      openLoginHelpModal(el.dataset.openHelpModal || 'new');
    });
  });

  document.querySelectorAll('[data-close-help-modal]').forEach((el) => {
    el.addEventListener('click', closeLoginHelpModal);
  });

  document.querySelectorAll('[data-toggle-help-modal]').forEach((el) => {
    el.addEventListener('click', toggleLoginHelpModal);
  });

  document.querySelectorAll('[data-guest-tab]').forEach((el) => {
    el.addEventListener('click', () => {
      switchGuestTab(el.dataset.guestTab || 'new');
    });
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeLoginHelpModal();
    }
  });

  document.addEventListener('click', (e) => {
    const modal = document.getElementById('loginHelpModal');
    const toggleBtn = document.getElementById('guestConciergeToggleBtn');
    if (modal && !modal.classList.contains('hidden')) {
      if (!modal.contains(e.target) && (!toggleBtn || !toggleBtn.contains(e.target))) {
        if (!e.target.closest('[data-open-help-modal]')) {
          closeLoginHelpModal();
        }
      }
    }
  });

  const modal = document.getElementById('loginHelpModal');
  if (modal?.dataset.autoOpen === 'true') {
    openLoginHelpModal('new');
  }

  // Client-side format validation strictly for NIK (zero public network requests / anti-enumeration)
  const nikInput = document.getElementById('nik_input');
  const feedback = document.getElementById('nik-feedback');
  if (nikInput && feedback) {
    const msgEmailDisabled = nikInput.dataset.msgEmailDisabled || '';
    const msgNikValid = nikInput.dataset.msgNikValid || '';
    const nikRegex = /^[a-zA-Z0-9]{3,20}$/;

    nikInput.addEventListener('input', () => {
      const val = nikInput.value.trim();
      feedback.replaceChildren();

      if (!val) return;

      if (val.includes('@')) {
        const span = document.createElement('span');
        span.className = 'inline-flex items-center gap-1 text-rose-600 font-semibold';
        span.textContent = `✕ ${msgEmailDisabled}`;
        feedback.appendChild(span);
        return;
      }

      if (nikRegex.test(val)) {
        const span = document.createElement('span');
        span.className = 'inline-flex items-center gap-1 text-emerald-600 font-semibold';
        span.textContent = `✓ ${msgNikValid}`;
        feedback.appendChild(span);
      }
    });
  }
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initLoginPage);
} else {
  initLoginPage();
}
