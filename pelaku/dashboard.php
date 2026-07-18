<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
siprima_session_start();
wajib_role('pelaku');
$db   = getDB();
$base = defined('BASE_URL') ? BASE_URL : '';
$user = user_info();

// Ambil data UMKM milik user ini
$umkm = $db->prepare('SELECT u.*, d.omset, d.lama_usaha, d.kepemilikan_tempat, d.kebutuhan_bantuan FROM umkm u LEFT JOIN umkm_data d ON d.umkm_id=u.id WHERE u.user_id=? ORDER BY u.created_at DESC LIMIT 1');
$umkm->execute([$user['id']]);
$umkm = $umkm->fetch();

// Ambil riwayat bantuan
$bantuan = [];
if ($umkm) {
    $b = $db->prepare('SELECT b.*, u.nama AS admin_nama FROM bantuan b LEFT JOIN users u ON u.id=b.diberikan_oleh WHERE b.umkm_id=? ORDER BY b.tanggal DESC');
    $b->execute([$umkm['id']]);
    $bantuan = $b->fetchAll();
}

// Hitung pesan belum dibaca
$admin = $db->query("SELECT id FROM users WHERE role='admin' LIMIT 1")->fetch();
$unread = 0;
if ($admin) {
    $ur = $db->prepare('SELECT COUNT(*) FROM pesan WHERE dari_user_id=? AND ke_user_id=? AND is_read=0');
    $ur->execute([$admin['id'], $user['id']]);
    $unread = (int)$ur->fetchColumn();
}

$page_title = 'Dashboard Saya';
require_once __DIR__ . '/../includes/header.php';
if (!empty($_SESSION['flash_success'])) { echo '<div class="alert alert-success" data-auto-dismiss>'.htmlspecialchars($_SESSION['flash_success']).'</div>'; unset($_SESSION['flash_success']); }
if (!empty($_SESSION['flash_error']))   { echo '<div class="alert alert-danger"  data-auto-dismiss>'.htmlspecialchars($_SESSION['flash_error']).'</div>';   unset($_SESSION['flash_error']); }
?>

<div class="dash-welcome">
    <h1>Selamat datang, <?= htmlspecialchars($user['nama']) ?></h1>
    <p>Pantau status usaha, riwayat bantuan, dan komunikasi dengan admin di sini.</p>
</div>

<!-- Status UMKM -->
<?php if (!$umkm): ?>
<div class="card mb-3">
    <div class="card-body text-center" style="padding:3rem;">
        <h2 style="color:var(--clr-primary);">Belum ada data usaha</h2>
        <p class="text-muted">Anda belum mendaftarkan data usaha.</p>
        <a href="<?= $base ?>/daftar_umkm.php" class="btn btn-primary" style="margin-top:1rem;">Daftarkan Usaha</a>
    </div>
</div>
<?php else: ?>

<!-- Status card -->
<div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));margin-bottom:2rem;">
    <div class="stat-card">
        <div class="stat-label" style="margin-bottom:.4rem;">Status Verifikasi</div>
        <div>
            <?php
            $status_map = ['pending'=>['label'=>'Menunggu','color'=>'#856404','bg'=>'#fff3cd'],
                           'approved'=>['label'=>'Disetujui','color'=>'#198754','bg'=>'#d1e7dd'],
                           'rejected'=>['label'=>'Ditolak','color'=>'#c0392b','bg'=>'#f8d7da']];
            $st = $status_map[$umkm['status']] ?? $status_map['pending'];
            ?>
            <span style="background:<?= $st['bg'] ?>;color:<?= $st['color'] ?>;padding:.4rem 1rem;border-radius:20px;font-weight:700;font-size:.95rem;"><?= $st['label'] ?></span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-value">Rp <?= number_format($umkm['omset']??0,0,',','.') ?></div>
        <div class="stat-label">Omset/Bulan</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?= count($bantuan) ?></div>
        <div class="stat-label">Bantuan Diterima</div>
    </div>
    <div class="stat-card" style="cursor:pointer;" onclick="window.location='<?= $base ?>/pelaku/pesan.php'">
        <div class="stat-value" style="color:<?= $unread>0?'#c0392b':'var(--clr-primary)' ?>"><?= $unread ?></div>
        <div class="stat-label">Pesan Belum Dibaca</div>
        <?php if($unread>0): ?><div style="font-size:.75rem;color:#c0392b;margin-top:.3rem;">Klik untuk buka</div><?php endif; ?>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;">
    <!-- Info Usaha -->
    <div class="card">
        <div class="card-header">
            <h2>Data Usaha</h2>
            <a href="<?= $base ?>/pelaku/update_umkm.php" class="btn btn-outline btn-sm">Edit</a>
        </div>
        <div class="card-body">
            <table style="width:100%;font-size:.9rem;border-collapse:collapse;">
                <?php $rows = [['Nama Usaha',$umkm['nama_umkm']],['Pemilik',$umkm['pemilik']],['Kelurahan',$umkm['kelurahan']],['Jenis Usaha',$umkm['jenis_usaha']],['Alamat',$umkm['alamat']],['Lama Usaha',$umkm['lama_usaha'].' tahun'],['Kepemilikan',$umkm['kepemilikan_tempat']?'Milik Sendiri':'Sewa']]; ?>
                <?php foreach($rows as [$lbl,$val]): ?>
                <tr style="border-bottom:1px solid var(--clr-border);">
                    <td style="padding:.6rem .5rem;color:var(--clr-ink-muted);width:40%;"><?= $lbl ?></td>
                    <td style="padding:.6rem .5rem;font-weight:500;"><?= htmlspecialchars($val) ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>

    <!-- Riwayat Bantuan -->
    <div class="card">
        <div class="card-header">
            <h2>Riwayat Bantuan</h2>
            <a href="<?= $base ?>/pelaku/bantuan.php" class="btn btn-outline btn-sm">Lihat Semua</a>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if (empty($bantuan)): ?>
            <div style="padding:2rem;text-align:center;color:var(--clr-ink-muted);">Belum ada riwayat bantuan.</div>
            <?php else: ?>
            <?php foreach(array_slice($bantuan,0,4) as $b): ?>
            <div style="padding:.85rem 1.5rem;border-bottom:1px solid var(--clr-border);">
                <div style="font-weight:600;font-size:.9rem;"><?= htmlspecialchars($b['jenis_bantuan']) ?></div>
                <div style="font-size:.8rem;color:var(--clr-ink-muted);margin-top:.2rem;">
                    <?= date('d M Y', strtotime($b['tanggal'])) ?>
                    <?php if($b['nominal']): ?> &mdash; Rp <?= number_format($b['nominal'],0,',','.') ?><?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Aksi cepat -->
<div style="display:flex;gap:1rem;margin-top:1.5rem;flex-wrap:wrap;">
    <a href="<?= $base ?>/pelaku/pesan.php" class="btn btn-primary">Hubungi Admin<?= $unread>0?' ('.$unread.')':'' ?></a>
    <a href="<?= $base ?>/pelaku/update_umkm.php" class="btn btn-outline">Update Data Usaha</a>
    <a href="<?= $base ?>/pelaku/bantuan.php" class="btn btn-outline">Riwayat Bantuan</a>
</div>

<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
