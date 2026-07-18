<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
siprima_session_start();
wajib_role(['pemerintah','admin']);
$db   = getDB();
$base = defined('BASE_URL') ? BASE_URL : '';

$filter_status    = $_GET['status']    ?? '';
$filter_kelurahan = $_GET['kelurahan'] ?? '';
$search           = trim($_GET['q']    ?? '');
$page             = max(1,(int)($_GET['page'] ?? 1));
$per_page         = 25;
$kelurahan_valid  = ['Tegal','Kemang','Pabuaran','Semplak Barat','Jampang','Parakanjaya','Pondok Udik','Bojong','Atang Senjaya'];
$kondisi_label    = [3=>'Turun',2=>'Tetap',1=>'Naik'];
$pend_map         = ['1'=>'SD','2'=>'SMP','3'=>'SMA','4'=>'D3','5'=>'S1','6'=>'S2+'];

$where=[]; $params=[];
if ($filter_status)    { $where[]='u.status=?';    $params[]=$filter_status; }
if ($filter_kelurahan) { $where[]='u.kelurahan=?'; $params[]=$filter_kelurahan; }
if ($search)           { $where[]='(u.nama_umkm LIKE ? OR u.pemilik LIKE ? OR u.nib LIKE ?)'; $params[]="%$search%"; $params[]="%$search%"; $params[]="%$search%"; }
$wsql = $where ? 'WHERE '.implode(' AND ',$where) : '';

$ts = $db->prepare("SELECT COUNT(*) FROM umkm u $wsql");
$ts->execute($params);
$total       = (int)$ts->fetchColumn();
$total_pages = max(1,(int)ceil($total/$per_page));
$offset      = ($page-1)*$per_page;

$stmt = $db->prepare(
    "SELECT u.id, u.nama_umkm, u.kode_kbli, u.nib, u.pemilik, u.kelurahan,
            u.jenis_usaha, u.alamat, u.kode_bentuk_usaha, u.kode_tipe_usaha,
            u.tanggal_lahir, u.jenis_kelamin, u.disabilitas_pengusaha,
            u.alamat_pengusaha, u.kode_pendidikan,
            u.jumlah_karyawan, u.jumlah_karyawan_disabilitas,
            u.modal_awal_sendiri, u.modal_awal_aset,
            u.status, u.created_at,
            d.omset, d.lama_usaha, d.kepemilikan_tempat, d.kebutuhan_bantuan,
            (SELECT hc.label FROM hasil_clustering hc
             JOIN metrik_analisis ma ON ma.run_id=hc.run_id
             WHERE hc.umkm_id=u.id ORDER BY ma.created_at DESC LIMIT 1) AS segmen,
            (SELECT ht.ranking FROM hasil_topsis ht
             JOIN metrik_analisis ma ON ma.run_id=ht.run_id
             WHERE ht.umkm_id=u.id ORDER BY ma.created_at DESC LIMIT 1) AS ranking
     FROM umkm u LEFT JOIN umkm_data d ON d.umkm_id=u.id
     $wsql ORDER BY u.status ASC, u.kelurahan ASC, u.nama_umkm ASC
     LIMIT ? OFFSET ?"
);
$stmt->execute(array_merge($params,[$per_page,$offset]));
$list = $stmt->fetchAll();

$ringkasan = [];
foreach ($db->query("SELECT status, COUNT(*) as c FROM umkm GROUP BY status")->fetchAll() as $r) {
    $ringkasan[$r['status']] = $r['c'];
}

// CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $stmt2 = $db->prepare("SELECT u.*, d.omset, d.lama_usaha, d.kepemilikan_tempat, d.kebutuhan_bantuan FROM umkm u LEFT JOIN umkm_data d ON d.umkm_id=u.id $wsql ORDER BY u.kelurahan, u.nama_umkm");
    $stmt2->execute($params); $all = $stmt2->fetchAll();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="data_umkm_'.date('Ymd_His').'.csv"');
    $out = fopen('php://output','w');
    fputs($out, "\xEF\xBB\xBF");
    fputcsv($out, ['ID','Nama Usaha','KBLI','NIB','Pemilik','L/P','Tgl Lahir','Disabilitas','Pendidikan','Kelurahan','Jenis Usaha','Alamat','Bentuk Usaha','Tipe Usaha','Karyawan','Karyawan Disabilitas','Modal Sendiri','Modal Aset','Omset/Bln','Lama Usaha','Kepemilikan','Kondisi','Status','Tgl Daftar']);
    $kl=[1=>'Naik',2=>'Tetap',3=>'Turun']; $kp=[1=>'Milik Sendiri',0=>'Sewa'];
    foreach ($all as $r) {
        fputcsv($out, [$r['id'],$r['nama_umkm'],$r['kode_kbli'],$r['nib'],$r['pemilik'],$r['jenis_kelamin'],$r['tanggal_lahir'],$r['disabilitas_pengusaha'],$pend_map[$r['kode_pendidikan']??'']??'-',$r['kelurahan'],$r['jenis_usaha'],$r['alamat'],$r['kode_bentuk_usaha'],$r['kode_tipe_usaha'],$r['jumlah_karyawan'],$r['jumlah_karyawan_disabilitas'],$r['modal_awal_sendiri'],$r['modal_awal_aset'],$r['omset'],$r['lama_usaha'],$kp[(int)($r['kepemilikan_tempat']??0)]??'-',$kl[(int)($r['kebutuhan_bantuan']??0)]??'-',ucfirst($r['status']),$r['created_at']]);
    }
    fclose($out); exit;
}

$page_title = 'Data UMKM';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header" style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:1rem;">
    <div><h1>Data UMKM Kecamatan Kemang</h1><p>Read-only. Pengelolaan data dilakukan oleh admin.</p></div>
    <a href="?<?= http_build_query(array_merge($_GET,['export'=>'csv'])) ?>" class="btn btn-accent">Ekspor CSV</a>
</div>

<div class="stats-grid" style="margin-bottom:1.5rem;">
    <div class="stat-card"><div class="stat-value"><?= $total ?></div><div class="stat-label">Tampil<?= ($filter_status||$filter_kelurahan||$search) ? ' (filter)' : '' ?></div></div>
    <div class="stat-card"><div class="stat-value" style="color:#198754;"><?= $ringkasan['approved']??0 ?></div><div class="stat-label">Disetujui</div></div>
    <div class="stat-card"><div class="stat-value" style="color:#856404;"><?= $ringkasan['pending']??0 ?></div><div class="stat-label">Pending</div></div>
    <div class="stat-card"><div class="stat-value" style="color:#c0392b;"><?= $ringkasan['rejected']??0 ?></div><div class="stat-label">Ditolak</div></div>
</div>

<form method="GET" class="card mb-3">
    <div class="card-body" style="display:flex;gap:.75rem;flex-wrap:wrap;padding:1rem;align-items:flex-end;">
        <div>
            <label class="form-label" style="font-size:.8rem;margin-bottom:.3rem;">Cari</label>
            <input type="text" name="q" class="form-control" placeholder="Nama/pemilik/NIB..." style="max-width:200px;" value="<?= htmlspecialchars($search) ?>">
        </div>
        <div>
            <label class="form-label" style="font-size:.8rem;margin-bottom:.3rem;">Status</label>
            <select name="status" class="form-control" style="max-width:160px;">
                <option value="">Semua</option>
                <option value="approved" <?= $filter_status==='approved'?'selected':'' ?>>Disetujui</option>
                <option value="pending"  <?= $filter_status==='pending' ?'selected':'' ?>>Pending</option>
                <option value="rejected" <?= $filter_status==='rejected'?'selected':'' ?>>Ditolak</option>
            </select>
        </div>
        <div>
            <label class="form-label" style="font-size:.8rem;margin-bottom:.3rem;">Kelurahan</label>
            <select name="kelurahan" class="form-control" style="max-width:180px;">
                <option value="">Semua</option>
                <?php foreach($kelurahan_valid as $kv): ?>
                <option value="<?= htmlspecialchars($kv) ?>" <?= $filter_kelurahan===$kv?'selected':'' ?>><?= htmlspecialchars($kv) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <a href="<?= $base ?>/pemerintah/data_umkm.php" class="btn btn-outline btn-sm">Reset</a>
        <span style="margin-left:auto;font-size:.8rem;color:var(--clr-ink-muted);">Hal <?= $page ?>/<?= $total_pages ?> &mdash; <?= $total ?> data</span>
    </div>
</form>

<div class="card">
    <div class="table-wrap">
        <table style="font-size:.8rem;">
            <thead><tr>
                <th>#</th><th>Nama Usaha</th><th>Pemilik</th><th>L/P</th>
                <th>Kelurahan</th><th>NIB</th><th>KBLI</th><th>Karyawan</th>
                <th>Omset/Bln</th><th>Lama</th><th>Tempat</th><th>Kondisi</th>
                <th>Segmen</th><th>Rank</th><th>Status</th><th>Tgl Daftar</th>
            </tr></thead>
            <tbody>
            <?php foreach ($list as $i => $u): ?>
            <tr>
                <td style="color:var(--clr-ink-muted);"><?= ($page-1)*$per_page+$i+1 ?></td>
                <td>
                    <strong><?= htmlspecialchars($u['nama_umkm']) ?></strong>
                    <?php if($u['alamat']): ?><br><small style="color:var(--clr-ink-muted);"><?= htmlspecialchars($u['alamat']) ?></small><?php endif; ?>
                </td>
                <td>
                    <?= htmlspecialchars($u['pemilik']) ?>
                    <?php if($u['kode_pendidikan']): ?><br><small style="color:var(--clr-ink-muted);"><?= $pend_map[$u['kode_pendidikan']]??'' ?></small><?php endif; ?>
                </td>
                <td><?= htmlspecialchars($u['jenis_kelamin']??'-') ?></td>
                <td><?= htmlspecialchars($u['kelurahan']) ?></td>
                <td style="font-size:.72rem;"><?= htmlspecialchars($u['nib']??'-') ?></td>
                <td style="font-size:.72rem;"><?= htmlspecialchars($u['kode_kbli']??'-') ?></td>
                <td>
                    <?= (int)($u['jumlah_karyawan']??0) ?>
                    <?php if(($u['jumlah_karyawan_disabilitas']??0)>0): ?>
                    <br><small style="color:var(--clr-ink-muted);"><?= (int)$u['jumlah_karyawan_disabilitas'] ?> dis.</small>
                    <?php endif; ?>
                </td>
                <td>Rp <?= number_format($u['omset']??0,0,',','.') ?></td>
                <td><?= (int)($u['lama_usaha']??0) ?> th</td>
                <td><?= isset($u['kepemilikan_tempat']) ? ($u['kepemilikan_tempat'] ? 'Milik' : 'Sewa') : '-' ?></td>
                <td>
                    <?php if(isset($u['kebutuhan_bantuan'])&&$u['kebutuhan_bantuan']): ?>
                    <span class="badge badge-<?= $u['kebutuhan_bantuan']==3?'rejected':($u['kebutuhan_bantuan']==2?'pending':'approved') ?>">
                        <?= $kondisi_label[$u['kebutuhan_bantuan']]??'-' ?>
                    </span>
                    <?php else: ?>-<?php endif; ?>
                </td>
                <td>
                    <?php if($u['segmen']): ?>
                    <span class="badge badge-<?= strtolower($u['segmen']) ?>"><?= htmlspecialchars($u['segmen']) ?></span>
                    <?php else: ?><span style="color:var(--clr-ink-muted);font-size:.72rem;">Belum</span><?php endif; ?>
                </td>
                <td style="text-align:center;"><?= $u['ranking'] ? '<strong>#'.$u['ranking'].'</strong>' : '-' ?></td>
                <td><span class="badge badge-<?= htmlspecialchars($u['status']) ?>"><?= ucfirst($u['status']) ?></span></td>
                <td style="white-space:nowrap;"><?= date('d M Y',strtotime($u['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($list)): ?>
            <tr><td colspan="16" class="text-center text-muted" style="padding:2rem;">Tidak ada data.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= render_pagination($page, $total_pages, ['status'=>$filter_status,'kelurahan'=>$filter_kelurahan,'q'=>$search]) ?>

<div class="alert alert-info" style="margin-top:1.5rem;font-size:.85rem;">Data bersifat read-only. Untuk pengelolaan data, hubungi administrator.</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>