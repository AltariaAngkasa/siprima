<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/auth.php';
siprima_session_start();
$page_title = 'Beranda';
require_once __DIR__ . '/includes/header.php';
?>



<!-- ============================================================
     HERO — full-width, split layout kiri/kanan
     ============================================================ -->
<section class="landing-hero" aria-labelledby="heroTitle">
    <div class="landing-hero__inner">
        <!-- Kiri: teks -->
        <div class="landing-hero__copy">
            <div class="landing-hero__eyebrow">Kecamatan Kemang, Kabupaten Bogor</div>
            <h1 class="landing-hero__title" id="heroTitle">
                Sistem Prioritas<br>
                <span class="landing-hero__accent">Bantuan UMKM</span>
            </h1>
            <p class="landing-hero__desc">
                SIPRIMA menggabungkan metode <strong>Self-Organizing Map</strong>
                dan <strong>TOPSIS</strong> untuk menentukan UMKM yang paling
                membutuhkan bantuan secara objektif dan transparan.
            </p>
            <div class="landing-hero__actions">
                <?php if (!sudah_login()): ?>
                <a href="<?= BASE_URL ?>/daftar_umkm.php" class="btn btn-accent btn-lg">Daftarkan Usaha Anda</a>
                <a href="<?= BASE_URL ?>/login.php" class="btn btn-outline-white">Masuk ke Sistem</a>
                <?php else: ?>
                <a href="<?= get_role()==='admin' ? BASE_URL.'/admin/dashboard.php' : (get_role()==='pemerintah' ? BASE_URL.'/pemerintah/laporan.php' : BASE_URL.'/daftar_umkm.php') ?>" class="btn btn-accent btn-lg">Ke Dashboard</a>
                <?php endif; ?>
            </div>
            <!-- Angka kecil di bawah CTA -->
            <div class="landing-hero__stats">
                <div class="landing-hero__stat">
                    <span class="landing-hero__stat-val">1.000+</span>
                    <span class="landing-hero__stat-lbl">UMKM Tercatat</span>
                </div>
                <div class="landing-hero__stat-divider"></div>
                <div class="landing-hero__stat">
                    <span class="landing-hero__stat-val">9</span>
                    <span class="landing-hero__stat-lbl">Kelurahan</span>
                </div>
                <div class="landing-hero__stat-divider"></div>
                <div class="landing-hero__stat">
                    <span class="landing-hero__stat-val">3</span>
                    <span class="landing-hero__stat-lbl">Segmen Prioritas</span>
                </div>
            </div>
        </div>
        <!-- Kanan: grid kelurahan -->
        <div class="landing-hero__map">
            <div class="landing-hero__map-badge">9 Kelurahan</div>
            <div id="grid-kelurahan" class="kel-grid" aria-label="Grid kelurahan Kecamatan Kemang"></div>
        </div>
    </div>
    <!-- Gelombang dekoratif di bawah hero -->
    <div class="landing-hero__wave" aria-hidden="true">
        <svg viewBox="0 0 1440 60" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
            <path d="M0,30 C360,60 1080,0 1440,30 L1440,60 L0,60 Z" fill="#f5f2e9"/>
        </svg>
    </div>
</section>

<!-- Panel detail kelurahan (muncul setelah klik kotak) -->
<div id="detailPanel" class="kel-detail-panel" aria-live="polite" role="region" aria-label="Detail kelurahan">
    <div class="kel-detail-header">
        <div>
            <div class="kel-detail-eyebrow">Kelurahan</div>
            <h3 class="kel-detail-nama" id="detailNama"></h3>
        </div>
        <button onclick="document.getElementById('detailPanel').classList.remove('visible'); document.querySelectorAll('.kel-card').forEach(c=>c.classList.remove('kel-card--aktif'));"
                class="kel-detail-close" aria-label="Tutup">&#x2715;</button>
    </div>
    <div class="kel-detail-body" id="detailBody"></div>
</div>

<!-- ============================================================
     SECTION: Fakta Kecamatan Kemang
     ============================================================ -->
<section class="landing-facts" aria-labelledby="judulFakta">
    <div class="landing-section-inner">
        <div class="landing-section-head">
            <h2 id="judulFakta">Kondisi UMKM Kecamatan Kemang</h2>
            <p>Data riil sebaran dan kondisi usaha mikro, kecil, dan menengah di 9 kelurahan.</p>
        </div>
        <div class="landing-facts__grid">
            <div class="landing-fact-card landing-fact-card--green">
                <div class="landing-fact-card__val">1.000+</div>
                <div class="landing-fact-card__lbl">Total UMKM</div>
                <div class="landing-fact-card__sub">Tersebar di 9 kelurahan</div>
            </div>
            <div class="landing-fact-card landing-fact-card--gold">
                <div class="landing-fact-card__val">Rp 927 rb</div>
                <div class="landing-fact-card__lbl">Median Omset/Bulan</div>
                <div class="landing-fact-card__sub">Rata-rata seluruh kecamatan</div>
            </div>
            <div class="landing-fact-card landing-fact-card--red">
                <div class="landing-fact-card__val">9,4%</div>
                <div class="landing-fact-card__lbl">Omset Menurun</div>
                <div class="landing-fact-card__sub">Prioritas penerima bantuan</div>
            </div>
            <div class="landing-fact-card landing-fact-card--blue">
                <div class="landing-fact-card__val">462</div>
                <div class="landing-fact-card__lbl">UMKM Terbanyak</div>
                <div class="landing-fact-card__sub">Kelurahan Tegal</div>
            </div>
            <div class="landing-fact-card landing-fact-card--purple">
                <div class="landing-fact-card__val">10,5%</div>
                <div class="landing-fact-card__lbl">Menyewa Tempat</div>
                <div class="landing-fact-card__sub">Rata-rata kecamatan</div>
            </div>
            <div class="landing-fact-card landing-fact-card--teal">
                <div class="landing-fact-card__val">3</div>
                <div class="landing-fact-card__lbl">Segmen SOM</div>
                <div class="landing-fact-card__sub">Mikro, Kecil, Menengah</div>
            </div>
        </div>
    </div>
</section>

<!-- ============================================================
     SECTION: Cara Kerja
     ============================================================ -->
<section class="landing-steps" aria-labelledby="judulCara">
    <div class="landing-section-inner">
        <div class="landing-section-head">
            <h2 id="judulCara">Bagaimana SIPRIMA Bekerja</h2>
            <p>Empat tahap yang transparan dan dapat dipertanggungjawabkan.</p>
        </div>
        <div class="landing-steps__grid">
            <div class="landing-step">
                <div class="landing-step__num">01</div>
                <div class="landing-step__line"></div>
                <h3 class="landing-step__title">Pendaftaran</h3>
                <p class="landing-step__desc">Pelaku usaha mengisi formulir data UMKM — omset, lama usaha, status tempat, dan kondisi usaha saat ini.</p>
            </div>
            <div class="landing-step">
                <div class="landing-step__num">02</div>
                <div class="landing-step__line"></div>
                <h3 class="landing-step__title">Verifikasi Admin</h3>
                <p class="landing-step__desc">Tim admin memverifikasi keabsahan data sebelum masuk ke tahap analisis komputasional.</p>
            </div>
            <div class="landing-step">
                <div class="landing-step__num">03</div>
                <div class="landing-step__line"></div>
                <h3 class="landing-step__title">Segmentasi SOM</h3>
                <p class="landing-step__desc">Self-Organizing Map 5x5 mengelompokkan UMKM ke 3 segmen setara sehingga perbandingan lebih adil.</p>
            </div>
            <div class="landing-step">
                <div class="landing-step__num">04</div>
                <div class="landing-step__line"></div>
                <h3 class="landing-step__title">Ranking TOPSIS</h3>
                <p class="landing-step__desc">TOPSIS merangking prioritas penerima bantuan dalam tiap segmen berdasarkan 4 kriteria terbobot.</p>
            </div>
        </div>
    </div>
</section>

<!-- ============================================================
     SECTION: CTA bawah
     ============================================================ -->
<?php if (!sudah_login()): ?>
<section class="landing-cta" aria-labelledby="judulCta">
    <div class="landing-section-inner" style="text-align:center;">
        <h2 id="judulCta">Usaha Anda Layak Mendapat Bantuan</h2>
        <p style="max-width:480px;margin:0 auto;">Daftarkan usaha Anda sekarang. Gratis, mudah, dan data Anda diproses secara objektif menggunakan metode ilmiah.</p>
        <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap;margin-top:1.75rem;">
            <a href="<?= BASE_URL ?>/daftar_umkm.php" class="btn btn-accent btn-lg">Daftarkan Usaha Saya</a>
            <a href="<?= BASE_URL ?>/login.php" class="btn btn-outline">Sudah punya akun? Masuk</a>
        </div>
        <p style="margin-top:1.25rem;font-size:.85rem;color:var(--clr-ink-muted);">Lebih dari 1.000 UMKM sudah terdaftar di Kecamatan Kemang.</p>
    </div>
</section>
<?php endif; ?>

<script src="<?= BASE_URL ?>/assets/peta.js"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
