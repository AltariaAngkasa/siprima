<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
siprima_session_start();
wajib_role('admin');
$db   = getDB();
$base = defined('BASE_URL') ? BASE_URL : '';
$aksi = $_GET['aksi'] ?? 'list';
$id   = (int)($_GET['id'] ?? 0);
$kelurahan_valid = ['Tegal','Kemang','Pabuaran','Semplak Barat','Jampang','Parakanjaya','Pondok Udik','Bojong','Atang Senjaya'];
$kode_pendidikan_map = ['1'=>'SD','2'=>'SMP','3'=>'SMA','4'=>'D3','5'=>'S1','6'=>'S2+'];
$kondisi_label = [3=>'Turun',2=>'Tetap',1=>'Naik'];

// HAPUS
if ($aksi==='hapus' && $id>0 && $_SERVER['REQUEST_METHOD']==='POST') {
    $db->prepare('DELETE FROM umkm WHERE id=?')->execute([$id]);
    $_SESSION['flash_success']='Data UMKM berhasil dihapus.';
    header('Location: '.base_url('admin/data_umkm.php')); exit;
}

// SIMPAN (tambah/edit)
if ($_SERVER['REQUEST_METHOD']==='POST' && in_array($aksi,['tambah','edit'])) {
    $f = fn($k) => trim($_POST[$k] ?? '');
    $nama_umkm   = $f('nama_umkm');
    $pemilik     = $f('pemilik');
    $kelurahan   = $f('kelurahan');
    $jenis_usaha = $f('jenis_usaha');
    $alamat      = $f('alamat');
    $status      = $f('status') ?: 'pending';
    $kode_kbli   = $f('kode_kbli') ?: null;
    $nib         = $f('nib') ?: null;
    $kode_kec    = $f('kode_kecamatan') ?: null;
    $kode_kel    = $f('kode_kelurahan') ?: null;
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
    $kepemilikan = (int)($_POST['kepemilikan_tempat'] ?? 0);
    $kebutuhan   = (int)($_POST['kebutuhan_bantuan'] ?? 0);
    $err=[];
    if (!$nama_umkm) $err[]='Nama usaha wajib.';
    if (!in_array($kelurahan,$kelurahan_valid,true)) $err[]='Kelurahan tidak valid.';
    if ($omset<=0) $err[]='Omset harus > 0.';
    if ($tahun<1900||$tahun>2026) $err[]='Tahun berdiri tidak valid.';
    if (!in_array($status,['pending','approved','rejected'])) $err[]='Status tidak valid.';
    if (!$err) {
        $lama=max(0,2026-$tahun);
        try {
            $db->beginTransaction();
            if ($aksi==='tambah') {
                $db->prepare('INSERT INTO umkm (nama_umkm,kode_kbli,kode_kecamatan,kelurahan,kode_kelurahan,jenis_usaha,alamat,kode_bentuk_usaha,kode_tipe_usaha,nib,pemilik,tanggal_lahir,jenis_kelamin,disabilitas_pengusaha,alamat_pengusaha,kode_pendidikan,jumlah_karyawan,jumlah_karyawan_disabilitas,modal_awal_sendiri,modal_awal_aset,status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute([$nama_umkm,$kode_kbli,$kode_kec,$kelurahan,$kode_kel,$jenis_usaha,$alamat,$kode_bentuk,$kode_tipe,$nib,$pemilik,$tgl_lahir,$jk,$disabilitas,$alamat_p,$kode_pend,$jml_kar,$jml_dis,$modal_s,$modal_a,$status]);
                $new_id=(int)$db->lastInsertId();
                $db->prepare('INSERT INTO umkm_data (umkm_id,omset,lama_usaha,kepemilikan_tempat,kebutuhan_bantuan) VALUES(?,?,?,?,?)')->execute([$new_id,$omset,$lama,$kepemilikan,$kebutuhan]);
            } else {
                $db->prepare('UPDATE umkm SET nama_umkm=?,kode_kbli=?,kode_kecamatan=?,kelurahan=?,kode_kelurahan=?,jenis_usaha=?,alamat=?,kode_bentuk_usaha=?,kode_tipe_usaha=?,nib=?,pemilik=?,tanggal_lahir=?,jenis_kelamin=?,disabilitas_pengusaha=?,alamat_pengusaha=?,kode_pendidikan=?,jumlah_karyawan=?,jumlah_karyawan_disabilitas=?,modal_awal_sendiri=?,modal_awal_aset=?,status=? WHERE id=?')->execute([$nama_umkm,$kode_kbli,$kode_kec,$kelurahan,$kode_kel,$jenis_usaha,$alamat,$kode_bentuk,$kode_tipe,$nib,$pemilik,$tgl_lahir,$jk,$disabilitas,$alamat_p,$kode_pend,$jml_kar,$jml_dis,$modal_s,$modal_a,$status,$id]);
                $ex=$db->prepare('SELECT id FROM umkm_data WHERE umkm_id=?'); $ex->execute([$id]);
                if ($ex->fetch()) { $db->prepare('UPDATE umkm_data SET omset=?,lama_usaha=?,kepemilikan_tempat=?,kebutuhan_bantuan=? WHERE umkm_id=?')->execute([$omset,$lama,$kepemilikan,$kebutuhan,$id]); }
                else { $db->prepare('INSERT INTO umkm_data (umkm_id,omset,lama_usaha,kepemilikan_tempat,kebutuhan_bantuan) VALUES(?,?,?,?,?)')->execute([$id,$omset,$lama,$kepemilikan,$kebutuhan]); }
            }
            $db->commit();
            $_SESSION['flash_success']=$aksi==='tambah'?'UMKM berhasil ditambahkan.':'Data berhasil diperbarui.';
            header('Location: '.base_url('admin/data_umkm.php')); exit;
        } catch(PDOException $e){ $db->rollBack(); $err[]='Kesalahan sistem: '.$e->getMessage(); }
    }
    $_SESSION['flash_error']=implode(' ',$err);
    header('Location: '.base_url('admin/data_umkm.php?aksi='.$aksi.($id?'&id='.$id:''))); exit;
}

// LOAD EDIT
$edit_data=null;
if ($aksi==='edit' && $id>0) {
    $s=$db->prepare('SELECT u.*,d.omset,d.lama_usaha,d.kepemilikan_tempat,d.kebutuhan_bantuan FROM umkm u LEFT JOIN umkm_data d ON d.umkm_id=u.id WHERE u.id=?');
    $s->execute([$id]); $edit_data=$s->fetch();
    if (!$edit_data){ header('Location: '.base_url('admin/data_umkm.php')); exit; }
    $edit_data['tahun_berdiri']=2026-(int)($edit_data['lama_usaha']??0);
}

// LIST
$fs=$_GET['status']??''; $fk=$_GET['kelurahan']??''; $q=trim($_GET['q']??'');
$page=max(1,(int)($_GET['page']??1)); $per=20;
$w=[]; $p=[];
if ($fs){$w[]='u.status=?';$p[]=$fs;}
if ($fk){$w[]='u.kelurahan=?';$p[]=$fk;}
if ($q){$w[]='(u.nama_umkm LIKE ? OR u.pemilik LIKE ? OR u.nib LIKE ?)';$p[]="%$q%";$p[]="%$q%";$p[]="%$q%";}
$wsql=$w?'WHERE '.implode(' AND ',$w):'';
$ts=$db->prepare("SELECT COUNT(*) FROM umkm u $wsql"); $ts->execute($p); $total=(int)$ts->fetchColumn();
$tp=max(1,(int)ceil($total/$per)); $off=($page-1)*$per;
$ls=$db->prepare("SELECT u.id,u.nama_umkm,u.pemilik,u.kelurahan,u.jenis_usaha,u.status,u.nib,u.kode_kbli,u.jenis_kelamin,u.jumlah_karyawan,u.created_at,d.omset,d.kebutuhan_bantuan FROM umkm u LEFT JOIN umkm_data d ON d.umkm_id=u.id $wsql ORDER BY u.created_at DESC LIMIT ? OFFSET ?");
$ls->execute(array_merge($p,[$per,$off])); $list=$ls->fetchAll();

$page_title='Data UMKM';
require_once __DIR__ . '/../includes/header.php';
if (!empty($_SESSION['flash_success'])){echo '<div class="alert alert-success" data-auto-dismiss>'.htmlspecialchars($_SESSION['flash_success']).'</div>';unset($_SESSION['flash_success']);}
if (!empty($_SESSION['flash_error'])){echo '<div class="alert alert-danger" data-auto-dismiss>'.htmlspecialchars($_SESSION['flash_error']).'</div>';unset($_SESSION['flash_error']);}
?>
<?php if(in_array($aksi,['tambah','edit'])): ?>
<div class="page-header"><h1><?=$aksi==='tambah'?'Tambah UMKM':'Edit UMKM'?></h1></div>
<div class="card" style="max-width:900px;"><div class="card-body">
<form method="POST" action="<?=$base?>/admin/data_umkm.php?aksi=<?=$aksi?><?=$id?'&id='.$id:''?>" novalidate>
    <h3 style="font-size:.95rem;font-weight:700;color:var(--clr-primary);margin-bottom:1rem;padding-bottom:.5rem;border-bottom:1px solid var(--clr-border);">Identitas Usaha</h3>
    <div class="form-grid">
        <div class="form-group"><label class="form-label">Nama Usaha <span class="req">*</span></label><input type="text" name="nama_umkm" class="form-control" required value="<?=htmlspecialchars($edit_data['nama_umkm']??'')?>"></div>
        <div class="form-group"><label class="form-label">Kelurahan <span class="req">*</span></label>
            <select name="kelurahan" class="form-control" required>
                <?php foreach($kelurahan_valid as $kv):?><option value="<?=htmlspecialchars($kv)?>" <?=($edit_data['kelurahan']??'')===$kv?'selected':''?>><?=htmlspecialchars($kv)?></option><?php endforeach;?>
            </select></div>
    </div>
    <div class="form-grid">
        <div class="form-group"><label class="form-label">Jenis Usaha <span class="req">*</span></label><input type="text" name="jenis_usaha" class="form-control" required value="<?=htmlspecialchars($edit_data['jenis_usaha']??'')?>"></div>
        <div class="form-group"><label class="form-label">Alamat Usaha</label><input type="text" name="alamat" class="form-control" value="<?=htmlspecialchars($edit_data['alamat']??'')?>"></div>
    </div>
    <div class="form-grid">
        <div class="form-group"><label class="form-label">Kode KBLI</label><input type="text" name="kode_kbli" class="form-control" value="<?=htmlspecialchars($edit_data['kode_kbli']??'')?>"></div>
        <div class="form-group"><label class="form-label">NIB</label><input type="text" name="nib" class="form-control" value="<?=htmlspecialchars($edit_data['nib']??'')?>"></div>
    </div>
    <div class="form-grid">
        <div class="form-group"><label class="form-label">Kode Kecamatan</label><input type="text" name="kode_kecamatan" class="form-control" value="<?=htmlspecialchars($edit_data['kode_kecamatan']??'')?>"></div>
        <div class="form-group"><label class="form-label">Kode Kelurahan</label><input type="text" name="kode_kelurahan" class="form-control" value="<?=htmlspecialchars($edit_data['kode_kelurahan']??'')?>"></div>
    </div>
    <div class="form-grid">
        <div class="form-group"><label class="form-label">Kode Bentuk Usaha</label><input type="text" name="kode_bentuk_usaha" class="form-control" value="<?=htmlspecialchars($edit_data['kode_bentuk_usaha']??'')?>"></div>
        <div class="form-group"><label class="form-label">Kode Tipe Usaha</label><input type="text" name="kode_tipe_usaha" class="form-control" value="<?=htmlspecialchars($edit_data['kode_tipe_usaha']??'')?>"></div>
    </div>
    <h3 style="font-size:.95rem;font-weight:700;color:var(--clr-primary);margin:1.5rem 0 1rem;padding-bottom:.5rem;border-bottom:1px solid var(--clr-border);">Identitas Pengusaha</h3>
    <div class="form-grid">
        <div class="form-group"><label class="form-label">Nama Pemilik <span class="req">*</span></label><input type="text" name="pemilik" class="form-control" required value="<?=htmlspecialchars($edit_data['pemilik']??'')?>"></div>
        <div class="form-group"><label class="form-label">Tanggal Lahir</label><input type="date" name="tanggal_lahir" class="form-control" value="<?=htmlspecialchars($edit_data['tanggal_lahir']??'')?>"></div>
    </div>
    <div class="form-grid">
        <div class="form-group"><label class="form-label">Jenis Kelamin</label>
            <select name="jenis_kelamin" class="form-control">
                <option value="">-- Pilih --</option>
                <option value="L" <?=($edit_data['jenis_kelamin']??'')==='L'?'selected':''?>>Laki-laki</option>
                <option value="P" <?=($edit_data['jenis_kelamin']??'')==='P'?'selected':''?>>Perempuan</option>
            </select></div>
        <div class="form-group"><label class="form-label">Penyandang Disabilitas</label>
            <select name="disabilitas_pengusaha" class="form-control">
                <option value="Tidak" <?=($edit_data['disabilitas_pengusaha']??'Tidak')==='Tidak'?'selected':''?>>Tidak</option>
                <option value="Ya" <?=($edit_data['disabilitas_pengusaha']??'')==='Ya'?'selected':''?>>Ya</option>
            </select></div>
    </div>
    <div class="form-grid">
        <div class="form-group"><label class="form-label">Alamat Pengusaha</label><input type="text" name="alamat_pengusaha" class="form-control" value="<?=htmlspecialchars($edit_data['alamat_pengusaha']??'')?>"></div>
        <div class="form-group"><label class="form-label">Kode Pendidikan</label>
            <select name="kode_pendidikan" class="form-control">
                <option value="">-- Pilih --</option>
                <?php foreach($kode_pendidikan_map as $kp=>$lp):?>
                <option value="<?=$kp?>" <?=($edit_data['kode_pendidikan']??'')===$kp?'selected':''?>><?=$lp?></option>
                <?php endforeach;?>
            </select></div>
    </div>
    <h3 style="font-size:.95rem;font-weight:700;color:var(--clr-primary);margin:1.5rem 0 1rem;padding-bottom:.5rem;border-bottom:1px solid var(--clr-border);">Ketenagakerjaan & Modal</h3>
    <div class="form-grid">
        <div class="form-group"><label class="form-label">Jumlah Karyawan</label><input type="number" name="jumlah_karyawan" class="form-control" min="0" value="<?=(int)($edit_data['jumlah_karyawan']??0)?>"></div>
        <div class="form-group"><label class="form-label">Karyawan Disabilitas</label><input type="number" name="jumlah_karyawan_disabilitas" class="form-control" min="0" value="<?=(int)($edit_data['jumlah_karyawan_disabilitas']??0)?>"></div>
    </div>
    <div class="form-grid">
        <div class="form-group"><label class="form-label">Modal Awal Sendiri (Rp)</label><input type="number" name="modal_awal_sendiri" class="form-control" min="0" value="<?=htmlspecialchars($edit_data['modal_awal_sendiri']??'')?>"></div>
        <div class="form-group"><label class="form-label">Modal Awal Aset (Rp)</label><input type="number" name="modal_awal_aset" class="form-control" min="0" value="<?=htmlspecialchars($edit_data['modal_awal_aset']??'')?>"></div>
    </div>
    <h3 style="font-size:.95rem;font-weight:700;color:var(--clr-primary);margin:1.5rem 0 1rem;padding-bottom:.5rem;border-bottom:1px solid var(--clr-border);">Kriteria Analisis (C1-C4)</h3>
    <div class="form-grid">
        <div class="form-group"><label class="form-label">Omset/Bulan (Rp) — C1 <span class="req">*</span></label><input type="number" name="omset" class="form-control" required min="1" value="<?=htmlspecialchars($edit_data['omset']??'')?>"><span class="form-hint">Jika dari Excel (per tahun), bagi 12 terlebih dahulu.</span></div>
        <div class="form-group"><label class="form-label">Tahun Berdiri — C2 <span class="req">*</span></label><input type="number" name="tahun_berdiri" class="form-control" required min="1900" max="2026" value="<?=htmlspecialchars($edit_data['tahun_berdiri']??'')?>"></div>
    </div>
    <div class="form-grid">
        <div class="form-group"><label class="form-label">Status Tempat — C3 <span class="req">*</span></label>
            <select name="kepemilikan_tempat" class="form-control" required>
                <option value="0" <?=(isset($edit_data['kepemilikan_tempat'])&&$edit_data['kepemilikan_tempat']==0)?'selected':''?>>Sewa (0)</option>
                <option value="1" <?=(isset($edit_data['kepemilikan_tempat'])&&$edit_data['kepemilikan_tempat']==1)?'selected':''?>>Milik Sendiri (1)</option>
            </select></div>
        <div class="form-group"><label class="form-label">Kondisi Usaha — C4 <span class="req">*</span></label>
            <select name="kebutuhan_bantuan" class="form-control" required>
                <option value="3" <?=($edit_data['kebutuhan_bantuan']??'')==3?'selected':''?>>Turun — paling prioritas (3)</option>
                <option value="2" <?=($edit_data['kebutuhan_bantuan']??'')==2?'selected':''?>>Tetap (2)</option>
                <option value="1" <?=($edit_data['kebutuhan_bantuan']??'')==1?'selected':''?>>Naik (1)</option>
            </select></div>
    </div>
    <div class="form-group"><label class="form-label">Status Verifikasi</label>
        <select name="status" class="form-control">
            <option value="pending"  <?=($edit_data['status']??'')==='pending' ?'selected':''?>>Pending</option>
            <option value="approved" <?=($edit_data['status']??'')==='approved'?'selected':''?>>Approved</option>
            <option value="rejected" <?=($edit_data['status']??'')==='rejected'?'selected':''?>>Rejected</option>
        </select></div>
    <div style="display:flex;gap:1rem;"><button type="submit" class="btn btn-primary">Simpan</button><a href="<?=$base?>/admin/data_umkm.php" class="btn btn-outline">Batal</a></div>
</form></div></div>
<?php else: ?>
<div class="page-header" style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:1rem;">
    <div><h1>Data UMKM</h1><p>Total <?=$total?> data &mdash; Halaman <?=$page?>/<?=$tp?></p></div>
    <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
        <a href="<?=$base?>/admin/import_umkm.php" class="btn btn-accent">Import Excel</a>
        <a href="<?=$base?>/admin/data_umkm.php?aksi=tambah" class="btn btn-primary">+ Tambah</a>
    </div>
</div>
<form method="GET" class="card mb-3"><div class="card-body" style="display:flex;gap:.75rem;flex-wrap:wrap;padding:1rem;">
    <input type="text" name="q" class="form-control" placeholder="Cari nama/pemilik/NIB..." style="max-width:220px;" value="<?=htmlspecialchars($q)?>">
    <select name="status" class="form-control" style="max-width:160px;"><option value="">Semua Status</option><option value="pending" <?=$fs==='pending'?'selected':''?>>Pending</option><option value="approved" <?=$fs==='approved'?'selected':''?>>Approved</option><option value="rejected" <?=$fs==='rejected'?'selected':''?>>Rejected</option></select>
    <select name="kelurahan" class="form-control" style="max-width:180px;"><option value="">Semua Kelurahan</option><?php foreach($kelurahan_valid as $kv):?><option value="<?=htmlspecialchars($kv)?>" <?=$fk===$kv?'selected':''?>><?=htmlspecialchars($kv)?></option><?php endforeach;?></select>
    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    <a href="<?=$base?>/admin/data_umkm.php" class="btn btn-outline btn-sm">Reset</a>
</div></form>
<div class="card"><div class="table-wrap"><table style="font-size:.82rem;">
    <thead><tr><th>#</th><th>Nama Usaha</th><th>Pemilik</th><th>L/P</th><th>Kelurahan</th><th>NIB</th><th>Karyawan</th><th>Omset/Bln</th><th>Kondisi</th><th>Status</th><th>Tgl Daftar</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach($list as $i=>$u):?>
    <tr>
        <td><?=($page-1)*$per+$i+1?></td>
        <td><strong><?=htmlspecialchars($u['nama_umkm'])?></strong><?php if($u['kode_kbli']):?><br><small style="color:var(--clr-ink-muted);">KBLI: <?=htmlspecialchars($u['kode_kbli'])?></small><?php endif;?></td>
        <td><?=htmlspecialchars($u['pemilik'])?></td>
        <td><?=htmlspecialchars($u['jenis_kelamin']??'-')?></td>
        <td><?=htmlspecialchars($u['kelurahan'])?></td>
        <td style="font-size:.75rem;"><?=htmlspecialchars($u['nib']??'-')?></td>
        <td><?=(int)($u['jumlah_karyawan']??0)?></td>
        <td>Rp <?=number_format($u['omset']??0,0,',','.')?></td>
        <td><span class="badge badge-<?=($u['kebutuhan_bantuan']??0)==3?'rejected':(($u['kebutuhan_bantuan']??0)==2?'pending':'approved')?>"><?=$kondisi_label[$u['kebutuhan_bantuan']??0]??'-'?></span></td>
        <td><span class="badge badge-<?=htmlspecialchars($u['status'])?>"><?=ucfirst($u['status'])?></span></td>
        <td style="font-size:.75rem;"><?=date('d M Y',strtotime($u['created_at']))?></td>
        <td style="white-space:nowrap;">
            <a href="<?=$base?>/admin/data_umkm.php?aksi=edit&id=<?=$u['id']?>" class="btn btn-outline btn-sm">Edit</a>
            <form method="POST" action="<?=$base?>/admin/data_umkm.php?aksi=hapus&id=<?=$u['id']?>" style="display:inline;" onsubmit="return confirm('Hapus UMKM ini?')">
                <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
            </form>
        </td>
    </tr>
    <?php endforeach;?>
    <?php if(empty($list)):?><tr><td colspan="12" class="text-center text-muted" style="padding:2rem;">Tidak ada data.</td></tr><?php endif;?>
    </tbody>
</table></div></div>
<?= render_pagination($page, $tp, ['status'=>$fs,'kelurahan'=>$fk,'q'=>$q]) ?>
<?php endif;?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
