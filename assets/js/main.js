/**
 * AccessForm — Main JavaScript
 * Handles: theme toggle, accessibility toolbar, navbar, toast notifications,
 *          keyboard shortcuts, ARIA live announcements, user menu.
 */

/* ── Helpers ─────────────────────────────────────────────── */
const $ = id => document.getElementById(id);
const announce = (msg) => {
  const el = $('aria-live');
  if (el) { el.textContent = ''; requestAnimationFrame(() => { el.textContent = msg; }); }
};
const showToast = (msg, type = 'info', duration = 4000) => {
  const container = $('toast-container');
  if (!container) return;
  const icons = { success: '✅', error: '❌', info: 'ℹ️' };
  const toast = document.createElement('div');
  toast.className = `toast toast--${type}`;
  toast.setAttribute('role', 'status');
  toast.setAttribute('aria-live', 'polite');
  toast.innerHTML = `<span aria-hidden="true">${icons[type] || 'ℹ️'}</span> ${msg}`;
  container.appendChild(toast);
  announce(msg);
  setTimeout(() => { toast.style.opacity = '0'; toast.style.transform = 'translateX(40px)';
    setTimeout(() => toast.remove(), 400); }, duration);
};
window.showToast = showToast; // expose globally

/* ── Preference Storage ──────────────────────────────────── */
const prefs = {
  get: (k, def) => { try { return JSON.parse(localStorage.getItem('af_' + k)) ?? def; } catch { return def; } },
  set: (k, v)   => { try { localStorage.setItem('af_' + k, JSON.stringify(v)); } catch {} }
};

/* ── Theme (light / dark) ────────────────────────────────── */
function applyTheme(theme) {
  document.documentElement.setAttribute('data-theme', theme);
  const icon = $('theme-icon');
  if (icon) icon.className = theme === 'light' ? 'fa-solid fa-moon' : 'fa-solid fa-sun';
  prefs.set('theme', theme);
  announce(`Switched to ${theme} mode`);
}

const savedTheme = prefs.get('theme', window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark');
applyTheme(savedTheme);

document.addEventListener('DOMContentLoaded', () => {
  const themeBtn = $('theme-toggle');
  if (themeBtn) {
    themeBtn.addEventListener('click', () => {
      const current = document.documentElement.getAttribute('data-theme');
      applyTheme(current === 'dark' ? 'light' : 'dark');
    });
  }

  /* ── Accessibility Toolbar ──────────────────────────────── */
  const a11yToggle = $('a11y-toggle');
  const a11yPanel  = $('a11y-panel');

  if (a11yToggle && a11yPanel) {
    a11yToggle.addEventListener('click', () => {
      const open = !a11yPanel.hidden;
      a11yPanel.hidden = open;
      a11yToggle.setAttribute('aria-expanded', String(!open));
    });
    // Close on outside click
    document.addEventListener('click', e => {
      if (!a11yToggle.contains(e.target) && !a11yPanel.contains(e.target)) {
        a11yPanel.hidden = true;
        a11yToggle.setAttribute('aria-expanded', 'false');
      }
    });
    // Escape closes
    a11yPanel.addEventListener('keydown', e => {
      if (e.key === 'Escape') { a11yPanel.hidden = true; a11yToggle.focus(); }
    });
  }

  // High Contrast
  const hcCheck = $('toggle-hc');
  if (hcCheck) {
    hcCheck.checked = prefs.get('hc', false);
    document.documentElement.setAttribute('data-hc', String(hcCheck.checked));
    hcCheck.addEventListener('change', () => {
      document.documentElement.setAttribute('data-hc', String(hcCheck.checked));
      prefs.set('hc', hcCheck.checked);
      announce(hcCheck.checked ? 'High contrast mode enabled' : 'High contrast mode disabled');
    });
  }

  // Dyslexia Font
  const dyxCheck = $('toggle-dyslexia');
  if (dyxCheck) {
    dyxCheck.checked = prefs.get('dyslexia', false);
    document.documentElement.setAttribute('data-dyslexia', String(dyxCheck.checked));
    dyxCheck.addEventListener('change', () => {
      document.documentElement.setAttribute('data-dyslexia', String(dyxCheck.checked));
      prefs.set('dyslexia', dyxCheck.checked);
      announce(dyxCheck.checked ? 'Dyslexia-friendly font enabled' : 'Standard font restored');
    });
  }

  // Large Text
  const ltCheck = $('toggle-large-text');
  if (ltCheck) {
    ltCheck.checked = prefs.get('largeText', false);
    document.documentElement.setAttribute('data-large-text', String(ltCheck.checked));
    ltCheck.addEventListener('change', () => {
      document.documentElement.setAttribute('data-large-text', String(ltCheck.checked));
      prefs.set('largeText', ltCheck.checked);
      announce(ltCheck.checked ? 'Large text enabled' : 'Standard text size restored');
    });
  }

  // Reduced Motion
  const motionCheck = $('toggle-motion');
  if (motionCheck) {
    const sysPref = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    motionCheck.checked = prefs.get('reducedMotion', sysPref);
    document.documentElement.setAttribute('data-reduced-motion', String(motionCheck.checked));
    motionCheck.addEventListener('change', () => {
      document.documentElement.setAttribute('data-reduced-motion', String(motionCheck.checked));
      prefs.set('reducedMotion', motionCheck.checked);
      announce(motionCheck.checked ? 'Reduced motion enabled' : 'Animations restored');
    });
  }

  // Restore on page load
  document.documentElement.setAttribute('data-hc',             String(prefs.get('hc', false)));
  document.documentElement.setAttribute('data-dyslexia',       String(prefs.get('dyslexia', false)));
  document.documentElement.setAttribute('data-large-text',     String(prefs.get('largeText', false)));
  document.documentElement.setAttribute('data-reduced-motion', String(prefs.get('reducedMotion', false)));

  /* ── User Menu ───────────────────────────────────────────── */
  const userMenuBtn = $('user-menu-btn');
  const userMenu    = $('user-menu');
  if (userMenuBtn && userMenu) {
    userMenuBtn.addEventListener('click', () => {
      const open = !userMenu.hidden;
      userMenu.hidden = open;
      userMenuBtn.setAttribute('aria-expanded', String(!open));
      if (!open) { const first = userMenu.querySelector('[role=menuitem]'); if (first) first.focus(); }
    });
    document.addEventListener('click', e => {
      if (!userMenuBtn.contains(e.target) && !userMenu.contains(e.target)) {
        userMenu.hidden = true;
        userMenuBtn.setAttribute('aria-expanded', 'false');
      }
    });
    // Arrow key nav in menu
    userMenu.addEventListener('keydown', e => {
      const items = [...userMenu.querySelectorAll('[role=menuitem]')];
      const idx   = items.indexOf(document.activeElement);
      if (e.key === 'ArrowDown') { e.preventDefault(); items[(idx + 1) % items.length]?.focus(); }
      if (e.key === 'ArrowUp')   { e.preventDefault(); items[(idx - 1 + items.length) % items.length]?.focus(); }
      if (e.key === 'Escape')    { userMenu.hidden = true; userMenuBtn.setAttribute('aria-expanded','false'); userMenuBtn.focus(); }
    });
  }

  /* ── Hamburger Mobile Nav ────────────────────────────────── */
  const hamburger = $('hamburger');
  const mainNav   = $('main-nav');
  if (hamburger && mainNav) {
    hamburger.addEventListener('click', () => {
      const open = hamburger.getAttribute('aria-expanded') === 'true';
      hamburger.setAttribute('aria-expanded', String(!open));
      mainNav.style.display = open ? '' : 'flex';
      mainNav.style.flexDirection = 'column';
      mainNav.style.position = 'absolute';
      mainNav.style.top = '64px';
      mainNav.style.right = '1rem';
      mainNav.style.background = 'var(--bg-surface)';
      mainNav.style.border = '1px solid var(--border)';
      mainNav.style.borderRadius = 'var(--radius)';
      mainNav.style.padding = '.5rem';
      mainNav.style.zIndex = '200';
      if (open) mainNav.removeAttribute('style');
    });
  }

  /* ── Keyboard Shortcut Help ──────────────────────────────── */
  // Alt+1 = skip to main, Alt+A = open a11y panel
  document.addEventListener('keydown', e => {
    if (e.altKey && e.key === '1') { e.preventDefault(); const m = $('main-content'); if (m) m.focus(); }
    if (e.altKey && e.key === 'a') { e.preventDefault(); if (a11yToggle) a11yToggle.click(); }
  });
});
