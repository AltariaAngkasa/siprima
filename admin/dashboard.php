<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
siprima_session_start();
wajib_role('admin');
$db   = getDB();
$base = defined('BASE_URL') ? BASE_URL : '';
$user = user_info();

// Statistik UMKM
$total_umkm = (int)$db->query('SELECT COUNT(*) FROM umkm')->fetchColumn();
$pending    = (int)$db->query("SELECT COUNT(*) FROM umkm WHERE status='pending'")->fetchColumn();
$approved   = (int)$db->query("SELECT COUNT(*) FROM umkm WHERE status='approved'")->fetchColumn();
$rejected   = (int)$db->query("SELECT COUNT(*) FROM umkm WHERE status='rejected'")->fetchColumn();

// Distribusi per kelurahan
$per_kel = $db->query(
    "SELECT kelurahan, COUNT(*) as total,
            SUM(CASE WHEN status='approved' THEN 1 ELSE 0 END) as aktif
     FROM umkm GROUP BY kelurahan ORDER BY total DESC"
)->fetchAll();

// Analisis terakhir
$last_run = $db->query(
    'SELECT run_id, created_at, jumlah_umkm, silhouette, davies_bouldin, quantization_error
     FROM metrik_analisis ORDER BY created_at DESC LIMIT 1'
)->fetch();
$segmen = [];
if ($last_run) {
    $stmt = $db->prepare('SELECT label, COUNT(*) as jumlah FROM hasil_clustering WHERE run_id=? GROUP BY label ORDER BY FIELD(label,"Mikro","Kecil","Menengah")');
    $stmt->execute([$last_run['run_id']]);
    $segmen = $stmt->fetchAll();
}

// 5 UMKM terbaru
$umkm_terbaru = $db->query(
    "SELECT id, nama_umkm, kelurahan, status, created_at
     FROM umkm ORDER BY created_at DESC LIMIT 5"
)->fetchAll();

// Jumlah analisis
$total_run = (int)$db->query('SELECT COUNT(*) FROM metrik_analisis')->fetchColumn();

$page_title = 'Dashboard Admin';
require_once __DIR__ . '/../includes/header.php';

// Salam berdasarkan jam
$jam  = (int)date('G');
$salam = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
?>

<!-- WELCOME BANNER -->
<div class="dash-welcome">
    <h1><?= $salam ?>, <?= htmlspecialchars($user['nama']) ?></h1>
    <p>Kelola data UMKM Kecamatan Kemang dan jalankan analisis prioritas bantuan.</p>
    <div class="dash-time">Hari ini, <?= date('l, d F Y') ?> &mdash; <?= $total_run ?> sesi analisis telah dijalankan</div>
</div>

<!-- STAT CARDS -->
<div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr));margin-bottom:2rem;">
    <div class="stat-card">
        <div class="stat-value" data-count="<?= $total_umkm ?>"><?= $total_umkm ?></div>
        <div class="stat-label">Total UMKM</div>
        <div class="trend-bar">
            <?php for($i=0;$i<7;$i++): ?><span style="height:<?= rand(30,100) ?>%"></span><?php endfor; ?>
        </div>
    </div>
    <div class="stat-card" style="--accent:#856404;">
        <div class="stat-value" style="color:#856404;" data-count="<?= $pending ?>"><?= $pending ?></div>
        <div class="stat-label">Menunggu Verifikasi</div>
        <?php if($pending>0): ?>
        <div style="margin-top:.5rem;"><a href="<?= $base ?>/admin/verifikasi.php" style="font-size:.75rem;color:#856404;font-weight:600;">Tinjau sekarang &rarr;</a></div>
        <?php endif; ?>
    </div>
    <div class="stat-card" style="--accent:#198754;">
        <div class="stat-value" style="color:#198754;" data-count="<?= $approved ?>"><?= $approved ?></div>
        <div class="stat-label">Disetujui (Aktif)</div>
        <div style="margin-top:.5rem;font-size:.75rem;color:var(--clr-ink-muted);"><?= $total_umkm>0?round($approved/$total_umkm*100):0 ?>% dari total</div>
    </div>
    <div class="stat-card" style="--accent:#c0392b;">
        <div class="stat-value" style="color:#c0392b;" data-count="<?= $rejected ?>"><?= $rejected ?></div>
        <div class="stat-label">Ditolak</div>
    </div>
    <div class="stat-card">
        <div class="stat-value" data-count="<?= $total_run ?>"><?= $total_run ?></div>
        <div class="stat-label">Sesi Analisis</div>
        <?php if($last_run): ?>
        <div style="margin-top:.5rem;font-size:.72rem;color:var(--clr-ink-muted);">Terakhir: <?= date('d M Y', strtotime($last_run['created_at'])) ?></div>
        <?php endif; ?>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-bottom:2rem;">

    <!-- AKSI CEPAT -->
    <div class="card">
        <div class="card-header"><h2>Aksi Cepat</h2></div>
        <div class="card-body">
            <div class="quick-actions">
                <a href="<?= $base ?>/admin/verifikasi.php" class="quick-action-card">
                    <div class="quick-action-icon">V</div>
                    <span>Verifikasi<br><small style="font-weight:400;color:var(--clr-ink-muted);"><?= $pending ?> pending</small></span>
                </a>
                <a href="<?= $base ?>/admin/data_umkm.php" class="quick-action-card">
                    <div class="quick-action-icon">D</div>
                    <span>Data UMKM</span>
                </a>
                <a href="<?= $base ?>/admin/proses_analisis.php" class="quick-action-card accent">
                    <div class="quick-action-icon accent">A</div>
                    <span>Analisis<br><small style="font-weight:400;color:var(--clr-ink-muted);">SOM + TOPSIS</small></span>
                </a>
                <a href="<?= $base ?>/daftar_umkm.php" class="quick-action-card">
                    <div class="quick-action-icon">+</div>
                    <span>Tambah UMKM</span>
                </a>
            </div>
        </div>
    </div>

    <!-- ANALISIS TERAKHIR -->
    <div class="card">
        <div class="card-header"><h2>Analisis Terakhir</h2></div>
        <div class="card-body">
            <?php if ($last_run): ?>
            <p style="font-size:.8rem;color:var(--clr-ink-muted);margin-bottom:1rem;">
                <?= htmlspecialchars($last_run['created_at']) ?> &mdash; <strong><?= $last_run['jumlah_umkm'] ?> UMKM</strong>
            </p>
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:.75rem;margin-bottom:1rem;">
                <div style="text-align:center;padding:.75rem;background:var(--clr-bg);border-radius:8px;">
                    <div style="font-size:1.4rem;font-weight:700;color:var(--clr-primary);"><?= number_format($last_run['silhouette'],3) ?></div>
                    <div style="font-size:.7rem;color:var(--clr-ink-muted);margin-top:.2rem;">Silhouette</div>
                </div>
                <div style="text-align:center;padding:.75rem;background:var(--clr-bg);border-radius:8px;">
                    <div style="font-size:1.4rem;font-weight:700;color:var(--clr-primary);"><?= number_format($last_run['davies_bouldin'],3) ?></div>
                    <div style="font-size:.7rem;color:var(--clr-ink-muted);margin-top:.2rem;">Davies-Bouldin</div>
                </div>
                <div style="text-align:center;padding:.75rem;background:var(--clr-bg);border-radius:8px;">
                    <div style="font-size:1.4rem;font-weight:700;color:var(--clr-primary);"><?= number_format($last_run['quantization_error'],3) ?></div>
                    <div style="font-size:.7rem;color:var(--clr-ink-muted);margin-top:.2rem;">Quant. Error</div>
                </div>
            </div>
            <?php if ($segmen): ?>
            <div style="display:flex;gap:.4rem;flex-wrap:wrap;">
                <?php $clr=['Mikro'=>'#e74c3c','Kecil'=>'#f39c12','Menengah'=>'#2ecc71'];
                foreach ($segmen as $s): ?>
                <div style="flex:1;min-width:80px;background:var(--clr-bg);border-radius:8px;padding:.6rem;text-align:center;border-top:3px solid <?= $clr[$s['label']] ?? '#999' ?>;">
                    <div style="font-size:1.2rem;font-weight:700;"><?= $s['jumlah'] ?></div>
                    <div style="font-size:.7rem;color:var(--clr-ink-muted);"><?= htmlspecialchars($s['label']) ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <?php else: ?>
            <div style="text-align:center;padding:2rem;">
                <div style="font-size:2.5rem;margin-bottom:.75rem;opacity:.4;">--</div>
                <p style="color:var(--clr-ink-muted);font-size:.9rem;">Belum ada analisis.</p>
                <a href="<?= $base ?>/admin/proses_analisis.php" class="btn btn-accent btn-sm" style="margin-top:.75rem;">Jalankan sekarang</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-bottom:2rem;">

    <!-- DISTRIBUSI PER KELURAHAN -->
    <div class="card">
        <div class="card-header"><h2>Sebaran per Kelurahan</h2></div>
        <div class="card-body" style="padding:0;">
            <?php foreach ($per_kel as $k):
                $pct = $k['total'] > 0 ? round($k['aktif'] / $k['total'] * 100) : 0;
            ?>
            <div style="display:flex;align-items:center;gap:.75rem;padding:.7rem 1.5rem;border-bottom:1px solid var(--clr-border);transition:background .2s;" onmouseover="this.style.background='#f8f6f0'" onmouseout="this.style.background=''">
                <div style="width:8px;height:8px;border-radius:50%;background:var(--clr-primary);flex-shrink:0;"></div>
                <div style="flex:1;min-width:0;">
                    <div style="font-size:.85rem;font-weight:600;"><?= htmlspecialchars($k['kelurahan']) ?></div>
                    <div style="display:flex;align-items:center;gap:.5rem;margin-top:.2rem;">
                        <div style="flex:1;height:4px;background:#e9ecef;border-radius:2px;">
                            <div style="width:<?= $pct ?>%;height:100%;background:var(--clr-primary);border-radius:2px;transition:width .6s ease;"></div>
                        </div>
                        <span style="font-size:.72rem;color:var(--clr-ink-muted);min-width:60px;"><?= $k['aktif'] ?>/<?= $k['total'] ?> aktif</span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- PENDAFTARAN TERBARU + INFO KEMANG -->
    <div style="display:flex;flex-direction:column;gap:1.5rem;">

        <!-- UMKM terbaru -->
        <div class="card">
            <div class="card-header"><h2>Pendaftaran Terbaru</h2><a href="<?= $base ?>/admin/data_umkm.php" style="font-size:.8rem;color:var(--clr-primary);">Lihat semua</a></div>
            <div class="activity-feed">
                <?php foreach ($umkm_terbaru as $u): ?>
                <div class="activity-item">
                    <div class="activity-dot activity-dot--<?= htmlspecialchars($u['status']) ?>"></div>
                    <div>
                        <div class="activity-text"><strong><?= htmlspecialchars($u['nama_umkm']) ?></strong> &mdash; <?= htmlspecialchars($u['kelurahan']) ?></div>
                        <div class="activity-time"><?= htmlspecialchars($u['created_at']) ?> &middot; <span class="badge badge-<?= htmlspecialchars($u['status']) ?>" style="font-size:.68rem;padding:.1rem .4rem;"><?= ucfirst($u['status']) ?></span></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

    </div>
</div>

<!-- INFO KECAMATAN KEMANG -->
<div class="info-kemang">
    <div class="info-kemang-header">Profil Kecamatan Kemang, Kabupaten Bogor</div>
    <div class="info-kemang-grid">
        <div class="info-kemang-item">
            <div class="info-kemang-val">9</div>
            <div class="info-kemang-lbl">Kelurahan</div>
            <div class="info-kemang-sub">Kemang, Tegal, Pabuaran, dst.</div>
        </div>
        <div class="info-kemang-item">
            <div class="info-kemang-val">1.986</div>
            <div class="info-kemang-lbl">Total UMKM Riil</div>
            <div class="info-kemang-sub">Data sensus kecamatan</div>
        </div>
        <div class="info-kemang-item">
            <div class="info-kemang-val">Rp 927 rb</div>
            <div class="info-kemang-lbl">Median Omset/Bulan</div>
            <div class="info-kemang-sub">Seluruh kecamatan</div>
        </div>
        <div class="info-kemang-item">
            <div class="info-kemang-val">9,4%</div>
            <div class="info-kemang-lbl">UMKM Omset Turun</div>
            <div class="info-kemang-sub">Perlu prioritas bantuan</div>
        </div>
        <div class="info-kemang-item">
            <div class="info-kemang-val">462</div>
            <div class="info-kemang-lbl">UMKM Terbanyak</div>
            <div class="info-kemang-sub">Kelurahan Tegal</div>
        </div>
        <div class="info-kemang-item">
            <div class="info-kemang-val">10,5%</div>
            <div class="info-kemang-lbl">Menyewa Tempat</div>
            <div class="info-kemang-sub">Rata-rata kecamatan</div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
