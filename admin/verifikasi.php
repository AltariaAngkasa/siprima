<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
siprima_session_start();
wajib_role('admin');
$db   = getDB();
$base = defined('BASE_URL') ? BASE_URL : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['umkm_id'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';
    $status_baru = match($aksi) { 'terima'=>'approved', 'tolak'=>'rejected', default=>null };
    if ($id > 0 && $status_baru) {
        $db->prepare('UPDATE umkm SET status = ? WHERE id = ? AND status = ?')->execute([$status_baru, $id, 'pending']);
        $_SESSION['flash_success'] = $status_baru === 'approved' ? 'UMKM berhasil disetujui.' : 'UMKM berhasil ditolak.';
    }
    header('Location: ' . base_url('admin/verifikasi.php')); exit;
}
$pending = $db->query("SELECT u.id, u.nama_umkm, u.pemilik, u.kelurahan, u.jenis_usaha, u.alamat, u.created_at, d.omset, d.lama_usaha, d.kepemilikan_tempat, d.kebutuhan_bantuan FROM umkm u LEFT JOIN umkm_data d ON d.umkm_id = u.id WHERE u.status = 'pending' ORDER BY u.created_at ASC")->fetchAll();
$page_title = 'Verifikasi UMKM';
require_once __DIR__ . '/../includes/header.php';
if (!empty($_SESSION['flash_success'])) { echo '<div class="alert alert-success" data-auto-dismiss>'.htmlspecialchars($_SESSION['flash_success']).'</div>'; unset($_SESSION['flash_success']); }
$kondisi_label = [3=>'Turun',2=>'Tetap',1=>'Naik'];
?>
<div class="page-header"><h1>Verifikasi Pendaftaran UMKM</h1><p>Periksa data, lalu pilih <strong>Terima</strong> atau <strong>Tolak</strong>.</p></div>
<?php if (empty($pending)): ?>
<div class="card"><div class="card-body text-center" style="padding:3rem;"><h2 style="color:var(--clr-primary);">Antrian kosong</h2><p class="text-muted">Tidak ada UMKM yang menunggu verifikasi.</p><a href="<?= $base ?>/admin/dashboard.php" class="btn btn-outline mt-2">Kembali ke Dashboard</a></div></div>
<?php else: ?>
<div class="card">
    <div class="card-header"><h2>Antrian Pending (<?= count($pending) ?> UMKM)</h2></div>
    <div class="table-wrap"><table>
        <thead><tr><th>#</th><th>Nama Usaha</th><th>Pemilik</th><th>Kelurahan</th><th>Omset/Bln</th><th>Lama</th><th>Tempat</th><th>Kondisi</th><th>Tanggal</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($pending as $i => $u): ?>
        <tr>
            <td><?= $i+1 ?></td>
            <td><strong><?= htmlspecialchars($u['nama_umkm']) ?></strong><br><small class="text-muted"><?= htmlspecialchars($u['alamat']) ?></small></td>
            <td><?= htmlspecialchars($u['pemilik']) ?></td>
            <td><?= htmlspecialchars($u['kelurahan']) ?></td>
            <td>Rp <?= number_format($u['omset']??0,0,',','.') ?></td>
            <td><?= (int)($u['lama_usaha']??0) ?> th</td>
            <td><?= $u['kepemilikan_tempat'] ? 'Milik' : 'Sewa' ?></td>
            <td><span class="badge badge-<?= ($u['kebutuhan_bantuan']??0)==3?'rejected':(($u['kebutuhan_bantuan']??0)==2?'pending':'approved') ?>"><?= $kondisi_label[$u['kebutuhan_bantuan']??0]??'-' ?></span></td>
            <td style="font-size:.8rem;"><?= htmlspecialchars($u['created_at']) ?></td>
            <td>
                <form method="POST" action="<?= $base ?>/admin/verifikasi.php" style="display:inline;" onsubmit="return confirm('Setujui?')">
                    <input type="hidden" name="umkm_id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="aksi" value="terima">
                    <button type="submit" class="btn btn-success btn-sm">Terima</button>
                </form>
                <form method="POST" action="<?= $base ?>/admin/verifikasi.php" style="display:inline;" onsubmit="return confirm('Tolak?')">
                    <input type="hidden" name="umkm_id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="aksi" value="tolak">
                    <button type="submit" class="btn btn-danger btn-sm">Tolak</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
