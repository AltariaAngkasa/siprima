<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
siprima_session_start();
wajib_role('pelaku');
$db   = getDB();
$base = defined('BASE_URL') ? BASE_URL : '';
$user = user_info();

$s = $db->prepare('SELECT u.*, d.omset, d.lama_usaha, d.kepemilikan_tempat, d.kebutuhan_bantuan FROM umkm u LEFT JOIN umkm_data d ON d.umkm_id=u.id WHERE u.user_id=? LIMIT 1');
$s->execute([$user['id']]);
$umkm = $s->fetch();
if (!$umkm) { header('Location: '.base_url('daftar_umkm.php')); exit; }

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $f = fn($k) => trim($_POST[$k] ?? '');
    $kelurahan_valid = ['Tegal','Kemang','Pabuaran','Semplak Barat','Jampang','Parakanjaya','Pondok Udik','Bojong','Atang Senjaya'];
    $nama_umkm   = $f('nama_umkm');
    $kelurahan   = $f('kelurahan');
    $jenis_usaha = $f('jenis_usaha');
    $alamat      = $f('alamat');
    $nib         = $f('nib') ?: null;
    $kode_bentuk = $f('kode_bentuk_usaha') ?: null;
    $kode_tipe   = $f('kode_tipe_usaha') ?: null;
    $tgl_lahir   = $f('tanggal_lahir') ?: null;
    $jk          = in_array($f('jenis_kelamin'),['L','P']) ? $f('jenis_kelamin') : null;
    $disabilitas = in_array($f('disabilitas_pengusaha'),['Ya','Tidak']) ? $f('disabilitas_pengusaha') : 'Tidak';
    $alamat_p    = $f('alamat_pengusaha') ?: null;
    $kode_pend   = $f('kode_pendidikan') ?: null;
    $jml_kar     = (int)($_POST['jumlah_karyawan'] ?? 0);
    $jml_dis     = (int)($_POST['jumlah_karyawan_disabilitas'] ?? 0);
    $modal_s     = $_POST['modal_awal_sendiri'] !== '' ? (float)$_POST['modal_awal_sendiri'] : null;
    $modal_a     = $_POST['modal_awal_aset']    !== '' ? (float)$_POST['modal_awal_aset']    : null;
    $omset       = (float)($_POST['omset'] ?? 0);
    $tahun       = (int)($_POST['tahun_berdiri'] ?? 0);
    $kep         = (int)($_POST['kepemilikan_tempat'] ?? 0);
    $keb         = (int)($_POST['kebutuhan_bantuan'] ?? 0);
    $err = [];
    if (!$nama_umkm) $err[] = 'Nama usaha wajib diisi.';
    if (!in_array($kelurahan, $kelurahan_valid, true)) $err[] = 'Kelurahan tidak valid.';
    if ($omset <= 0) $err[] = 'Omset harus lebih dari 0.';
    if ($tahun < 1900 || $tahun > 2026) $err[] = 'Tahun berdiri tidak valid.';
    if (!$err) {
        $lama = max(0, 2026 - $tahun);
        try {
            $db->beginTransaction();
            $db->prepare('UPDATE umkm SET nama_umkm=?,kelurahan=?,jenis_usaha=?,alamat=?,nib=?,kode_bentuk_usaha=?,kode_tipe_usaha=?,tanggal_lahir=?,jenis_kelamin=?,disabilitas_pengusaha=?,alamat_pengusaha=?,kode_pendidikan=?,jumlah_karyawan=?,jumlah_karyawan_disabilitas=?,modal_awal_sendiri=?,modal_awal_aset=? WHERE id=? AND user_id=?')->execute([$nama_umkm,$kelurahan,$jenis_usaha,$alamat,$nib,$kode_bentuk,$kode_tipe,$tgl_lahir,$jk,$disabilitas,$alamat_p,$kode_pend,$jml_kar,$jml_dis,$modal_s,$modal_a,$umkm['id'],$user['id']]);
            $ex = $db->prepare('SELECT id FROM umkm_data WHERE umkm_id=?'); $ex->execute([$umkm['id']]);
            if ($ex->fetch()) { $db->prepare('UPDATE umkm_data SET omset=?,lama_usaha=?,kepemilikan_tempat=?,kebutuhan_bantuan=? WHERE umkm_id=?')->execute([$omset,$lama,$kep,$keb,$umkm['id']]); }
            else { $db->prepare('INSERT INTO umkm_data (umkm_id,omset,lama_usaha,kepemilikan_tempat,kebutuhan_bantuan) VALUES(?,?,?,?,?)')->execute([$umkm['id'],$omset,$lama,$kep,$keb]); }
            $db->commit();
            $_SESSION['flash_success'] = 'Data usaha berhasil diperbarui.';
            header('Location: '.base_url('pelaku/dashboard.php')); exit;
        } catch (PDOException $e) { $db->rollBack(); $err[] = 'Kesalahan sistem.'; }
    }
    $_SESSION['flash_error'] = implode(' ', $err);
    header('Location: '.base_url('pelaku/update_umkm.php')); exit;
}

$tahun_berdiri = 2026 - (int)($umkm['lama_usaha'] ?? 0);
$kelurahan_valid = ['Tegal','Kemang','Pabuaran','Semplak Barat','Jampang','Parakanjaya','Pondok Udik','Bojong','Atang Senjaya'];
$page_title = 'Update Data Usaha';
require_once __DIR__ . '/../includes/header.php';
if (!empty($_SESSION['flash_error'])){echo '<div class="alert alert-danger" data-auto-dismiss>'.htmlspecialchars($_SESSION['flash_error']).'</div>';unset($_SESSION['flash_error']);}
?>
<div class="page-header"><h1>Update Data Usaha</h1><p>Perbarui informasi usaha Anda.</p></div>
<div class="card" style="max-width:860px;"><div class="card-body">
<form method="POST" action="<?= $base ?>/pelaku/update_umkm.php" novalidate>
    <h3 style="font-size:.95rem;font-weight:700;color:var(--clr-primary);margin-bottom:1rem;padding-bottom:.5rem;border-bottom:1px solid var(--clr-border);">Identitas Pengusaha</h3>
    <div class="form-grid">
        <div class="form-group"><label class="form-label">Tanggal Lahir</label><input type="date" name="tanggal_lahir" class="form-control" value="<?= htmlspecialchars($umkm['tanggal_lahir']??'') ?>"></div>
        <div class="form-group"><label class="form-label">Jenis Kelamin</label>
            <select name="jenis_kelamin" class="form-control">
                <option value="">-- Pilih --</option>
                <option value="L" <?= ($umkm['jenis_kelamin']??'')==='L'?'selected':'' ?>>Laki-laki</option>
                <option value="P" <?= ($umkm['jenis_kelamin']??'')==='P'?'selected':'' ?>>Perempuan</option>
            </select></div>
    </div>
    <div class="form-grid">
        <div class="form-group"><label class="form-label">Penyandang Disabilitas</label>
            <select name="disabilitas_pengusaha" class="form-control">
                <option value="Tidak" <?= ($umkm['disabilitas_pengusaha']??'Tidak')==='Tidak'?'selected':'' ?>>Tidak</option>
                <option value="Ya"    <?= ($umkm['disabilitas_pengusaha']??'')==='Ya'?'selected':'' ?>>Ya</option>
            </select></div>
        <div class="form-group"><label class="form-label">Pendidikan Terakhir</label>
            <select name="kode_pendidikan" class="form-control">
                <option value="">-- Pilih --</option>
                <?php foreach(['1'=>'SD','2'=>'SMP','3'=>'SMA/SMK','4'=>'D3','5'=>'S1','6'=>'S2/S3'] as $k=>$v):?>
                <option value="<?=$k?>" <?=($umkm['kode_pendidikan']??'')===$k?'selected':''?>><?=$v?></option>
                <?php endforeach;?>
            </select></div>
    </div>
    <div class="form-group"><label class="form-label">Alamat Tempat Tinggal</label><textarea name="alamat_pengusaha" class="form-control"><?= htmlspecialchars($umkm['alamat_pengusaha']??'') ?></textarea></div>

    <h3 style="font-size:.95rem;font-weight:700;color:var(--clr-primary);margin:1.5rem 0 1rem;padding-bottom:.5rem;border-bottom:1px solid var(--clr-border);">Identitas Usaha</h3>
    <div class="form-grid">
        <div class="form-group"><label class="form-label">Nama Usaha <span class="req">*</span></label><input type="text" name="nama_umkm" class="form-control" required value="<?= htmlspecialchars($umkm['nama_umkm']) ?>"></div>
        <div class="form-group"><label class="form-label">NIB</label><input type="text" name="nib" class="form-control" value="<?= htmlspecialchars($umkm['nib']??'') ?>"></div>
    </div>
    <div class="form-grid">
        <div class="form-group"><label class="form-label">Kelurahan <span class="req">*</span></label>
            <select name="kelurahan" class="form-control" required>
                <?php foreach($kelurahan_valid as $kv):?><option value="<?=htmlspecialchars($kv)?>" <?=$umkm['kelurahan']===$kv?'selected':''?>><?=htmlspecialchars($kv)?></option><?php endforeach;?>
            </select></div>
        <div class="form-group"><label class="form-label">Jenis Usaha <span class="req">*</span></label><input type="text" name="jenis_usaha" class="form-control" required value="<?= htmlspecialchars($umkm['jenis_usaha']) ?>"></div>
    </div>
    <div class="form-group"><label class="form-label">Alamat Usaha</label><textarea name="alamat" class="form-control"><?= htmlspecialchars($umkm['alamat']) ?></textarea></div>
    <div class="form-grid">
        <div class="form-group"><label class="form-label">Bentuk Usaha</label>
            <select name="kode_bentuk_usaha" class="form-control">
                <option value="">-- Pilih --</option>
                <?php foreach(['1'=>'Perseorangan','2'=>'CV','3'=>'PT','4'=>'Koperasi','5'=>'Lainnya'] as $k=>$v):?>
                <option value="<?=$k?>" <?=($umkm['kode_bentuk_usaha']??'')===$k?'selected':''?>><?=$v?></option>
                <?php endforeach;?>
            </select></div>
        <div class="form-group"><label class="form-label">Tipe Usaha</label>
            <select name="kode_tipe_usaha" class="form-control">
                <option value="">-- Pilih --</option>
                <?php foreach(['1'=>'Mikro','2'=>'Kecil','3'=>'Menengah'] as $k=>$v):?>
                <option value="<?=$k?>" <?=($umkm['kode_tipe_usaha']??'')===$k?'selected':''?>><?=$v?></option>
                <?php endforeach;?>
            </select></div>
    </div>

    <h3 style="font-size:.95rem;font-weight:700;color:var(--clr-primary);margin:1.5rem 0 1rem;padding-bottom:.5rem;border-bottom:1px solid var(--clr-border);">Ketenagakerjaan & Modal</h3>
    <div class="form-grid">
        <div class="form-group"><label class="form-label">Jumlah Karyawan</label><input type="number" name="jumlah_karyawan" class="form-control" min="0" value="<?=(int)($umkm['jumlah_karyawan']??0)?>"></div>
        <div class="form-group"><label class="form-label">Karyawan Disabilitas</label><input type="number" name="jumlah_karyawan_disabilitas" class="form-control" min="0" value="<?=(int)($umkm['jumlah_karyawan_disabilitas']??0)?>"></div>
    </div>
    <div class="form-grid">
        <div class="form-group"><label class="form-label">Modal Awal Sendiri (Rp)</label><input type="number" name="modal_awal_sendiri" class="form-control" min="0" value="<?=htmlspecialchars($umkm['modal_awal_sendiri']??'')?>"></div>
        <div class="form-group"><label class="form-label">Modal Awal Aset (Rp)</label><input type="number" name="modal_awal_aset" class="form-control" min="0" value="<?=htmlspecialchars($umkm['modal_awal_aset']??'')?>"></div>
    </div>

    <h3 style="font-size:.95rem;font-weight:700;color:var(--clr-primary);margin:1.5rem 0 1rem;padding-bottom:.5rem;border-bottom:1px solid var(--clr-border);">Kriteria Penilaian</h3>
    <div class="form-grid">
        <div class="form-group"><label class="form-label">Omset/Bulan (Rp) <span class="req">*</span></label><input type="number" name="omset" class="form-control" required min="1" value="<?=htmlspecialchars($umkm['omset']??'')?>"></div>
        <div class="form-group"><label class="form-label">Tahun Berdiri <span class="req">*</span></label><input type="number" name="tahun_berdiri" class="form-control" required min="1900" max="2026" value="<?=$tahun_berdiri?>"></div>
    </div>
    <div class="form-grid">
        <div class="form-group"><label class="form-label">Status Tempat</label>
            <select name="kepemilikan_tempat" class="form-control">
                <option value="1" <?=($umkm['kepemilikan_tempat']??0)==1?'selected':''?>>Milik Sendiri</option>
                <option value="0" <?=($umkm['kepemilikan_tempat']??0)==0?'selected':''?>>Sewa</option>
            </select></div>
        <div class="form-group"><label class="form-label">Kondisi Usaha</label>
            <select name="kebutuhan_bantuan" class="form-control">
                <option value="3" <?=($umkm['kebutuhan_bantuan']??0)==3?'selected':''?>>Turun</option>
                <option value="2" <?=($umkm['kebutuhan_bantuan']??0)==2?'selected':''?>>Tetap</option>
                <option value="1" <?=($umkm['kebutuhan_bantuan']??0)==1?'selected':''?>>Naik</option>
            </select></div>
    </div>
    <div style="display:flex;gap:1rem;">
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        <a href="<?= $base ?>/pelaku/dashboard.php" class="btn btn-outline">Batal</a>
    </div>
</form>
</div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
