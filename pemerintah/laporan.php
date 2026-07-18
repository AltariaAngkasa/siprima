<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
siprima_session_start();
wajib_role(['pemerintah','admin']);
$db   = getDB();
$base = defined('BASE_URL') ? BASE_URL : '';

$segmen_list  = ['Mikro','Kecil','Menengah'];
$limit_opts   = [10=>10, 20=>20, 50=>50, 100=>100, 9999=>'Semua'];

// Limit per segmen dari GET, default 20
$limit_seg = [];
foreach ($segmen_list as $seg) {
    $key = 'limit_'.strtolower($seg);
    $val = (int)($_GET[$key] ?? 20);
    $limit_seg[$seg] = array_key_exists($val, $limit_opts) ? $val : 20;
}

$last_run = $db->query(
    'SELECT run_id, created_at, jumlah_umkm, silhouette, davies_bouldin, quantization_error
     FROM metrik_analisis ORDER BY created_at DESC LIMIT 1'
)->fetch();

$ranking_data  = [];
$ranking_total = [];
if ($last_run) {
    foreach ($segmen_list as $seg) {
        // Total per segmen
        $ct = $db->prepare("SELECT COUNT(*) FROM hasil_topsis ht JOIN hasil_clustering hc ON hc.umkm_id=ht.umkm_id AND hc.run_id=ht.run_id WHERE ht.run_id=? AND hc.label=?");
        $ct->execute([$last_run['run_id'], $seg]);
        $ranking_total[$seg] = (int)$ct->fetchColumn();

        $lim = $limit_seg[$seg] === 9999 ? 99999 : $limit_seg[$seg];
        $stmt = $db->prepare(
            "SELECT ht.ranking, ht.skor_vi, u.id AS umkm_id, u.nama_umkm, u.pemilik,
                    u.kelurahan, u.jenis_usaha, d.omset, d.lama_usaha,
                    d.kepemilikan_tempat, d.kebutuhan_bantuan
             FROM hasil_topsis ht
             JOIN hasil_clustering hc ON hc.umkm_id=ht.umkm_id AND hc.run_id=ht.run_id
             JOIN umkm u  ON u.id=ht.umkm_id
             JOIN umkm_data d ON d.umkm_id=ht.umkm_id
             WHERE ht.run_id=? AND hc.label=?
             ORDER BY ht.ranking ASC
             LIMIT ?"
        );
        $stmt->execute([$last_run['run_id'], $seg, $lim]);
        $ranking_data[$seg] = $stmt->fetchAll();
    }
}

// ============================================================
// EKSPOR CSV — ikuti limit yang dipilih
// ============================================================
if (isset($_GET['export']) && $_GET['export'] === 'csv' && $last_run) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan_siprima_'.date('Ymd_His').'.csv"');
    $out = fopen('php://output','w');
    fputs($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Segmen','Ranking','Nama Usaha','Pemilik','Kelurahan','Jenis Usaha','Omset/Bln','Lama Usaha (th)','Kepemilikan','Kondisi','Skor Vi']);
    $kl=[1=>'Naik',2=>'Tetap',3=>'Turun']; $kp=[1=>'Milik Sendiri',0=>'Sewa'];
    foreach ($segmen_list as $seg) {
        foreach ($ranking_data[$seg] ?? [] as $r) {
            fputcsv($out, [
                $seg, $r['ranking'], $r['nama_umkm'], $r['pemilik'], $r['kelurahan'],
                $r['jenis_usaha'], $r['omset'], $r['lama_usaha'],
                $kp[(int)$r['kepemilikan_tempat']] ?? '-',
                $kl[(int)$r['kebutuhan_bantuan']] ?? '-',
                number_format($r['skor_vi'],6,'.','')
            ]);
        }
    }
    fclose($out); exit;
}

$page_title   = 'Laporan Prioritas';
$kondisi_label = [3=>'Turun',2=>'Tetap',1=>'Naik'];
require_once __DIR__ . '/../includes/header.php';
?>

<!-- CSS khusus print / PDF -->
<style>
@media print {
    .navbar, .nav-menu, .no-print, .page-header .btn,
    form.limit-form, .pag-btn { display: none !important; }
    body { font-size: 11pt; }
    .card { box-shadow: none !important; border: 1px solid #ccc !important; break-inside: avoid; }
    .card-header { background: #f5f5f5 !important; color: #000 !important; }
    table { font-size: 9pt; }
    .main-content { padding: 0 !important; max-width: 100% !important; }
    .print-header { display: block !important; }
}
.print-header { display: none; }
</style>

<!-- Header khusus print -->
<div class="print-header" style="text-align:center;margin-bottom:1.5rem;border-bottom:2px solid #1b5e4a;padding-bottom:1rem;">
    <h1 style="font-size:16pt;margin:0;">LAPORAN PRIORITAS BANTUAN UMKM</h1>
    <p style="margin:.25rem 0 0;">Kecamatan Kemang, Kabupaten Bogor</p>
    <?php if($last_run): ?>
    <p style="font-size:9pt;color:#555;margin:.25rem 0 0;">Analisis: <?= htmlspecialchars($last_run['created_at']) ?> &mdash; <?= $last_run['jumlah_umkm'] ?> UMKM</p>
    <?php endif; ?>
    <p style="font-size:9pt;color:#555;margin:.25rem 0 0;">Dicetak: <?= date('d F Y, H:i') ?> WIB</p>
</div>

<div class="page-header" style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:1rem;">
    <div>
        <h1>Laporan Prioritas Bantuan UMKM</h1>
        <p>Ranking berdasarkan analisis SOM + TOPSIS.</p>
    </div>
    <?php if($last_run): ?>
    <div style="display:flex;gap:.5rem;flex-wrap:wrap;" class="no-print">
        <a href="?<?= http_build_query(array_merge($_GET,['export'=>'csv'])) ?>" class="btn btn-accent">Ekspor CSV</a>
        <button onclick="window.print()" class="btn btn-primary">Cetak / Simpan PDF</button>
    </div>
    <?php endif; ?>
</div>

<?php if(!$last_run): ?>
<div class="card">
    <div class="card-body text-center" style="padding:3rem;">
        <h2 style="color:var(--clr-primary);">Belum ada data analisis</h2>
        <p class="text-muted">Admin perlu menjalankan analisis SOM + TOPSIS terlebih dahulu.</p>
    </div>
</div>
<?php else: ?>

<!-- Info analisis -->
<div class="card mb-3">
    <div class="card-body" style="display:flex;gap:2rem;flex-wrap:wrap;align-items:center;">
        <div><div class="text-muted" style="font-size:.8rem;">Analisis terakhir</div><strong><?= htmlspecialchars($last_run['created_at']) ?></strong></div>
        <div><div class="text-muted" style="font-size:.8rem;">Jumlah UMKM</div><strong><?= $last_run['jumlah_umkm'] ?></strong></div>
        <div><div class="text-muted" style="font-size:.8rem;">Silhouette</div><strong><?= number_format($last_run['silhouette'],4) ?></strong></div>
        <div><div class="text-muted" style="font-size:.8rem;">Davies-Bouldin</div><strong><?= number_format($last_run['davies_bouldin'],4) ?></strong></div>
        <div><div class="text-muted" style="font-size:.8rem;">Quantization Error</div><strong><?= number_format($last_run['quantization_error'],4) ?></strong></div>
    </div>
</div>

<?php foreach($segmen_list as $seg):
    $rows  = $ranking_data[$seg] ?? [];
    $total = $ranking_total[$seg];
    $lim   = $limit_seg[$seg];
    $key   = 'limit_'.strtolower($seg);
?>
<div class="card mb-3">
    <div class="card-header">
        <div>
            <h2>Segmen <?= htmlspecialchars($seg) ?></h2>
            <div style="font-size:.78rem;color:var(--clr-ink-muted);margin-top:.15rem;">
                Menampilkan <?= count($rows) ?> dari <?= $total ?> UMKM
            </div>
        </div>
        <div style="display:flex;align-items:center;gap:.75rem;">
            <span class="badge badge-<?= strtolower($seg) ?>"><?= $total ?> UMKM</span>
            <!-- Dropdown limit: hidden saat print -->
            <form method="GET" class="no-print limit-form" style="display:flex;align-items:center;gap:.35rem;margin:0;">
                <?php foreach($_GET as $gk=>$gv): ?>
                <?php if($gk !== $key): ?>
                <input type="hidden" name="<?= htmlspecialchars($gk) ?>" value="<?= htmlspecialchars($gv) ?>">
                <?php endif; ?>
                <?php endforeach; ?>
                <label style="font-size:.75rem;color:var(--clr-ink-muted);white-space:nowrap;">Tampil:</label>
                <select name="<?= $key ?>" class="form-control" style="padding:.25rem .5rem;font-size:.78rem;height:auto;width:auto;" onchange="this.form.submit()">
                    <?php foreach($limit_opts as $lv=>$ll): ?>
                    <option value="<?= $lv ?>" <?= $lim===$lv?'selected':'' ?>><?= $ll ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>
    </div>
    <?php if(empty($rows)): ?>
    <div class="card-body text-muted">Tidak ada data.</div>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Rank</th><th>Nama Usaha</th><th>Pemilik</th><th>Kelurahan</th>
                    <th>Omset/Bln</th><th>Lama</th><th>Tempat</th><th>Kondisi</th><th>Skor Vi</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach($rows as $r): ?>
            <tr class="<?= $r['ranking']<=3?'rank-top rank-'.$r['ranking']:'' ?>">
                <td><strong>#<?= $r['ranking'] ?></strong></td>
                <td><?= htmlspecialchars($r['nama_umkm']) ?></td>
                <td><?= htmlspecialchars($r['pemilik']) ?></td>
                <td><?= htmlspecialchars($r['kelurahan']) ?></td>
                <td>Rp <?= number_format($r['omset'],0,',','.') ?></td>
                <td><?= (int)$r['lama_usaha'] ?> th</td>
                <td><?= $r['kepemilikan_tempat']?'Milik':'Sewa' ?></td>
                <td>
                    <span class="badge badge-<?= $r['kebutuhan_bantuan']==3?'rejected':($r['kebutuhan_bantuan']==2?'pending':'approved') ?>">
                        <?= $kondisi_label[$r['kebutuhan_bantuan']]??'-' ?>
                    </span>
                </td>
                <td>
                    <span class="vi-bar" style="width:<?= round($r['skor_vi']*80) ?>px;"></span>
                    <strong><?= number_format($r['skor_vi'],4) ?></strong>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<?php endforeach; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>