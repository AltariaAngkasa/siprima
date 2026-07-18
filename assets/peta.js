/**
 * assets/peta.js
 * Grid kotak kelurahan Kecamatan Kemang — interaktif, klik untuk detail.
 * Tidak membutuhkan Leaflet atau koneksi internet.
 */

// ============================================================
// DATA AGREGAT KELURAHAN (untuk panel detail - guest friendly)
// ============================================================
const DATA_KELURAHAN = {
  'Tegal':         { umkm:462, omset:416666,  pct_sewa:15.4, naik:152, tetap:290, turun:12  },
  'Kemang':        { umkm:281, omset:1250000, pct_sewa:4.6,  naik:55,  tetap:204, turun:20  },
  'Pabuaran':      { umkm:252, omset:833333,  pct_sewa:6.3,  naik:45,  tetap:196, turun:9   },
  'Semplak Barat': { umkm:246, omset:833333,  pct_sewa:18.7, naik:54,  tetap:187, turun:4   },
  'Jampang':       { umkm:209, omset:1250000, pct_sewa:13.4, naik:44,  tetap:151, turun:13  },
  'Parakanjaya':   { umkm:173, omset:1250000, pct_sewa:6.9,  naik:27,  tetap:137, turun:6   },
  'Pondok Udik':   { umkm:151, omset:833333,  pct_sewa:11.3, naik:40,  tetap:105, turun:6   },
  'Bojong':        { umkm:147, omset:833333,  pct_sewa:6.1,  naik:27,  tetap:114, turun:4   },
  'Atang Senjaya': { umkm:65,  omset:1000000, pct_sewa:4.6,  naik:12,  tetap:52,  turun:0   },
};

// ============================================================
// WARNA PER KELURAHAN
// ============================================================
const WARNA = {
  'Tegal':         { bg: '#dbeafe', accent: '#3498db', text: '#1e3a5f' },
  'Kemang':        { bg: '#fee2e2', accent: '#e74c3c', text: '#5f1e1e' },
  'Pabuaran':      { bg: '#dcfce7', accent: '#2ecc71', text: '#1e5f2e' },
  'Semplak Barat': { bg: '#f3e8ff', accent: '#9b59b6', text: '#3b1e5f' },
  'Jampang':       { bg: '#fef9c3', accent: '#f39c12', text: '#5f4a1e' },
  'Parakanjaya':   { bg: '#ccfbf1', accent: '#1abc9c', text: '#1e4a40' },
  'Pondok Udik':   { bg: '#ffedd5', accent: '#e67e22', text: '#5f3a1e' },
  'Bojong':        { bg: '#e2e8f0', accent: '#34495e', text: '#1e2a3a' },
  'Atang Senjaya': { bg: '#ccfbf1', accent: '#16a085', text: '#1a3d35' },
};

// ============================================================
// RENDER GRID KELURAHAN
// Dipanggil oleh DOMContentLoaded — build kotak-kotak HTML
// ============================================================
function renderGridKelurahan() {
  const container = document.getElementById('grid-kelurahan');
  if (!container) return;

  const kelurahanList = Object.keys(DATA_KELURAHAN);

  kelurahanList.forEach((nama, idx) => {
    const data  = DATA_KELURAHAN[nama];
    const warna = WARNA[nama] || { bg: '#f0ede3', accent: '#1b5e4a', text: '#16241f' };
    const total = data.naik + data.tetap + data.turun;
    const pctNaik  = total ? Math.round(data.naik  / total * 100) : 0;
    const pctTurun = total ? Math.round(data.turun / total * 100) : 0;

    const card = document.createElement('button');
    card.className  = 'kel-card';
    card.setAttribute('aria-label', `Lihat detail kelurahan ${nama}`);
    card.setAttribute('data-nama', nama);
    card.style.setProperty('--kel-bg',     warna.bg);
    card.style.setProperty('--kel-accent', warna.accent);
    card.style.setProperty('--kel-text',   warna.text);
    card.style.animationDelay = (idx * 0.06) + 's';

    card.innerHTML = `
      <div class="kel-card__stripe"></div>
      <div class="kel-card__body">
        <div class="kel-card__nama">${nama}</div>
        <div class="kel-card__umkm">${data.umkm.toLocaleString('id-ID')} UMKM</div>
        <div class="kel-card__bar-wrap">
          <div class="kel-card__bar kel-card__bar--naik"  style="width:${pctNaik}%"  title="Naik ${pctNaik}%"></div>
          <div class="kel-card__bar kel-card__bar--turun" style="width:${pctTurun}%" title="Turun ${pctTurun}%"></div>
        </div>
        <div class="kel-card__hint">Klik untuk detail</div>
      </div>
    `;

    card.addEventListener('click', () => {
      // Hapus aktif dari semua
      document.querySelectorAll('.kel-card').forEach(c => c.classList.remove('kel-card--aktif'));
      card.classList.add('kel-card--aktif');
      tampilkanDetailKelurahan(nama);
    });

    container.appendChild(card);
  });
}

// ============================================================
// INIT
// ============================================================
document.addEventListener('DOMContentLoaded', () => {

  // Navbar toggle mobile
  const toggle  = document.getElementById('navToggle');
  const navMenu = document.getElementById('navMenu');
  if (toggle && navMenu) {
    toggle.addEventListener('click', () => {
      const open = navMenu.classList.toggle('open');
      toggle.setAttribute('aria-expanded', String(open));
    });
  }

  // Highlight nav aktif
  const currentPath = window.location.pathname;
  document.querySelectorAll('.nav-link').forEach(link => {
    if (link.getAttribute('href') === currentPath) {
      link.classList.add('active');
      link.setAttribute('aria-current', 'page');
    }
  });

  // Render grid kotak kelurahan
  renderGridKelurahan();

  // Auto-dismiss alert
  document.querySelectorAll('.alert[data-auto-dismiss]').forEach(el => {
    setTimeout(() => {
      el.style.transition = 'opacity .5s';
      el.style.opacity = '0';
      setTimeout(() => el.remove(), 500);
    }, 5000);
  });
});

// ============================================================
// TAMPILKAN PANEL DETAIL KELURAHAN
// Hanya data agregat (aman untuk guest, tanpa ranking)
// ============================================================
function tampilkanDetailKelurahan(nama) {
  const data  = DATA_KELURAHAN[nama];
  const panel = document.getElementById('detailPanel');
  if (!panel || !data) return;

  const fmt   = n => 'Rp ' + n.toLocaleString('id-ID');
  const total = data.naik + data.tetap + data.turun;
  const pct   = n => total ? ((n / total) * 100).toFixed(1) : 0;

  document.getElementById('detailNama').textContent = nama;
  document.getElementById('detailBody').innerHTML = `
    <div class="kel-detail-stat">
      <div class="kel-detail-stat-val">${data.umkm.toLocaleString('id-ID')}</div>
      <div class="kel-detail-stat-lbl">Jumlah UMKM</div>
    </div>
    <div class="kel-detail-stat">
      <div class="kel-detail-stat-val">${fmt(data.omset)}</div>
      <div class="kel-detail-stat-lbl">Omset Median/Bulan</div>
    </div>
    <div class="kel-detail-stat">
      <div class="kel-detail-stat-val">${data.pct_sewa}%</div>
      <div class="kel-detail-stat-lbl">Menyewa Tempat</div>
    </div>
    <div class="kel-detail-stat">
      <div class="kel-detail-stat-val" style="color:#16a34a">${pct(data.naik)}%</div>
      <div class="kel-detail-stat-lbl">Usaha Naik (${data.naik})</div>
    </div>
    <div class="kel-detail-stat">
      <div class="kel-detail-stat-val" style="color:#856404">${pct(data.tetap)}%</div>
      <div class="kel-detail-stat-lbl">Usaha Tetap (${data.tetap})</div>
    </div>
    <div class="kel-detail-stat">
      <div class="kel-detail-stat-val" style="color:#dc2626">${pct(data.turun)}%</div>
      <div class="kel-detail-stat-lbl">Usaha Turun (${data.turun})</div>
    </div>
  `;

  panel.classList.add('visible');
  panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

// ============================================================
// TOAST GLOBAL
// ============================================================
function showToast(pesan, tipe = 'success') {
  const toast = document.getElementById('toast');
  if (!toast) return;
  toast.textContent   = pesan;
  toast.className     = 'toast toast-' + tipe + ' show';
  clearTimeout(toast._timer);
  toast._timer = setTimeout(() => toast.classList.remove('show'), 3500);
}
window.showToast = showToast;
