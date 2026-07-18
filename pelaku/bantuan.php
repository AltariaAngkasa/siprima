<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
siprima_session_start();
wajib_role('pelaku');
$db   = getDB();
$base = defined('BASE_URL') ? BASE_URL : '';
$user = user_info();

$umkm_stmt = $db->prepare('SELECT id, nama_umkm FROM umkm WHERE user_id=? LIMIT 1');
$umkm_stmt->execute([$user['id']]);
$umkm = $umkm_stmt->fetch();

$bantuan = [];
if ($umkm) {
    $b = $db->prepare('SELECT b.*, u.nama AS admin_nama FROM bantuan b LEFT JOIN users u ON u.id=b.diberikan_oleh WHERE b.umkm_id=? ORDER BY b.tanggal DESC');
    $b->execute([$umkm['id']]);
    $bantuan = $b->fetchAll();
}

$page_title = 'Riwayat Bantuan';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <h1>Riwayat Bantuan</h1>
    <p>Daftar bantuan yang telah diterima oleh usaha Anda.</p>
</div>
<?php if (!$umkm): ?>
<div class="alert alert-warning">Data usaha belum terdaftar.</div>
<?php elseif (empty($bantuan)): ?>
<div class="card">
    <div class="card-body text-center" style="padding:3rem;">
        <h2 style="color:var(--clr-primary);">Belum ada riwayat bantuan</h2>
        <p class="text-muted">Bantuan yang Anda terima akan muncul di sini.</p>
    </div>
</div>
<?php else: ?>
<div class="card">
    <div class="card-header">
        <h2><?= htmlspecialchars($umkm['nama_umkm']) ?></h2>
        <span style="font-size:.85rem;color:var(--clr-ink-muted);"><?= count($bantuan) ?> bantuan tercatat</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>Jenis Bantuan</th><th>Tanggal</th><th>Nominal</th><th>Keterangan</th><th>Dicatat oleh</th></tr></thead>
            <tbody>
            <?php foreach ($bantuan as $i => $b): ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td><strong><?= htmlspecialchars($b['jenis_bantuan']) ?></strong></td>
                <td><?= date('d M Y', strtotime($b['tanggal'])) ?></td>
                <td><?= $b['nominal'] ? 'Rp '.number_format($b['nominal'],0,',','.') : '-' ?></td>
                <td style="max-width:240px;"><?= htmlspecialchars($b['keterangan'] ?? '-') ?></td>
                <td style="font-size:.85rem;color:var(--clr-ink-muted);"><?= htmlspecialchars($b['admin_nama'] ?? 'Admin') ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<div style="margin-top:1.5rem;">
    <a href="<?= $base ?>/pelaku/dashboard.php" class="btn btn-outline">Kembali ke Dashboard</a>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
