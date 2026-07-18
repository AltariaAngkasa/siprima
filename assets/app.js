/**
 * assets/app.js
 * Script global SIPRIMA.
 * - Navbar toggle mobile
 * - Highlight nav-link aktif
 * - Toast notifikasi global
 * - Auto-dismiss alert
 * Logika peta Leaflet ada di assets/peta.js
 */

document.addEventListener('DOMContentLoaded', () => {

  // Navbar toggle (mobile)
  const toggle  = document.getElementById('navToggle');
  const navMenu = document.getElementById('navMenu');
  if (toggle && navMenu) {
    toggle.addEventListener('click', () => {
      const open = navMenu.classList.toggle('open');
      toggle.setAttribute('aria-expanded', String(open));
      toggle.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
    });
  }

  // Highlight nav-link aktif
  const currentPath = window.location.pathname;
  document.querySelectorAll('.nav-link').forEach(link => {
    if (link.getAttribute('href') === currentPath) {
      link.classList.add('active');
      link.setAttribute('aria-current', 'page');
    }
  });

  // Auto-dismiss alert setelah 5 detik
  document.querySelectorAll('.alert[data-auto-dismiss]').forEach(el => {
    setTimeout(() => {
      el.style.transition = 'opacity .5s';
      el.style.opacity    = '0';
      setTimeout(() => el.remove(), 500);
    }, 5000);
  });
});

// Toast notifikasi global
function showToast(pesan, tipe = 'success') {
  const toast = document.getElementById('toast');
  if (!toast) return;
  toast.textContent = pesan;
  toast.className   = 'toast toast-' + tipe + ' show';
  clearTimeout(toast._timer);
  toast._timer = setTimeout(() => toast.classList.remove('show'), 3500);
}
window.showToast = showToast;
