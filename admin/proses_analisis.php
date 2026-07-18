<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../lib/topsis.php';
siprima_session_start();
wajib_role('admin');
$db   = getDB();
$base = defined('BASE_URL') ? BASE_URL : '';
$pesan_sukses = ''; $pesan_error = ''; $metrik = null; $hasil_per_segmen = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi']??'') === 'jalankan') {
    $run_id = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',mt_rand(0,0xffff),mt_rand(0,0xffff),mt_rand(0,0xffff),mt_rand(0,0x0fff)|0x4000,mt_rand(0,0x3fff)|0x8000,mt_rand(0,0xffff),mt_rand(0,0xffff),mt_rand(0,0xffff));
    $python_bin = null;
    foreach (['python3','python','py'] as $py) {
        $test = shell_exec(escapeshellcmd($py) . ' --version 2>&1');
        if ($test && str_contains($test, 'Python')) { $python_bin = $py; break; }
    }
    if (!$python_bin) {
        $pesan_error = 'Interpreter Python tidak ditemukan. Pastikan Python 3 sudah terinstall dan ada di PATH.';
    } else {
        $script_path = realpath(__DIR__ . '/../python/som_pipeline.py');
        $cmd = sprintf('%s %s %s %s %s %s %s 2>&1',
            escapeshellcmd($python_bin), escapeshellarg($script_path), escapeshellarg($run_id),
            escapeshellarg(DB_HOST), escapeshellarg(DB_NAME), escapeshellarg(DB_USER), escapeshellarg(DB_PASS));
        $output_raw = shell_exec($cmd);
        if ($output_raw === null) {
            $pesan_error = 'shell_exec() mengembalikan null. Pastikan shell_exec() tidak dinonaktifkan di php.ini.';
        } else {
            $lines = explode("\n", trim($output_raw));
            $json_line = '';
            foreach (array_reverse($lines) as $line) { $line = trim($line); if (str_starts_with($line, '{')) { $json_line = $line; break; } }
            $som_result = $json_line ? json_decode($json_line, true) : null;
            if (!$som_result || ($som_result['status']??'') !== 'success') {
                $pesan_error = 'Pipeline SOM gagal: ' . htmlspecialchars(substr($som_result['pesan'] ?? $output_raw, 0, 500));
            } else {
                $stmt = $db->prepare("SELECT hc.umkm_id, hc.label, d.omset, d.lama_usaha, d.kepemilikan_tempat, d.kebutuhan_bantuan FROM hasil_clustering hc JOIN umkm_data d ON d.umkm_id=hc.umkm_id WHERE hc.run_id=? ORDER BY hc.label, hc.umkm_id");
                $stmt->execute([$run_id]);
                $segmen_data = [];
                foreach ($stmt->fetchAll() as $row) $segmen_data[$row['label']][] = $row;
                $db->beginTransaction();
                try {
                    foreach ($segmen_data as $label => $umkm_list) {
                        $hasil_topsis = hitungTOPSIS($umkm_list);
                        $ins = $db->prepare('INSERT INTO hasil_topsis (umkm_id, skor_vi, ranking, run_id) VALUES (?,?,?,?)');
                        foreach ($hasil_topsis as $ht) $ins->execute([$ht['umkm_id'],$ht['skor_vi'],$ht['ranking'],$run_id]);
                        $hasil_per_segmen[$label] = $hasil_topsis;
                    }
                    $db->commit();
                    $metrik = ['run_id'=>$run_id,'jumlah_umkm'=>$som_result['jumlah_umkm'],'silhouette'=>$som_result['silhouette'],'davies_bouldin'=>$som_result['davies_bouldin'],'quantization_error'=>$som_result['quantization_error'],'distribusi'=>$som_result['distribusi']];
                    $pesan_sukses = 'Analisis SOM + TOPSIS berhasil dijalankan!';
                } catch (PDOException $e) { $db->rollBack(); error_log('[SIPRIMA] '.$e->getMessage()); $pesan_error = 'Gagal menyimpan hasil: '.htmlspecialchars($e->getMessage()); }
            }
        }
    }
}

$riwayat = $db->query('SELECT * FROM metrik_analisis ORDER BY created_at DESC LIMIT 10')->fetchAll();
$jumlah_approved = $db->query("SELECT COUNT(*) FROM umkm WHERE status='approved'")->fetchColumn();
$page_title = 'Proses Analisis';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header"><h1>Proses Analisis SOM + TOPSIS</h1><p>Jalankan pipeline segmentasi dan prioritas penerima bantuan UMKM.</p></div>
<?php if ($pesan_sukses): ?><div class="alert alert-success"><?= htmlspecialchars($pesan_sukses) ?></div><?php endif; ?>
<?php if ($pesan_error):  ?><div class="alert alert-danger"><?= $pesan_error ?></div><?php endif; ?>

<div class="card mb-3">
    <div class="card-header"><h2>Jalankan Analisis Baru</h2></div>
    <div class="card-body">
        <p>Data UMKM aktif (approved): <strong><?= $jumlah_approved ?> UMKM</strong></p>
        <?php if ($jumlah_approved < 6): ?><div class="alert alert-warning">Dibutuhkan minimal 6 UMKM approved. Saat ini hanya ada <?= $jumlah_approved ?>.</div><?php endif; ?>
        <div style="margin-top:1rem;"><strong>Pipeline:</strong>
            <ol style="margin:.5rem 0 1rem 1.5rem;color:var(--clr-ink-muted);font-size:.9rem;">
                <li>Preprocessing (validasi, log-transform, Min-Max normalisasi)</li>
                <li>SOM 5x5 (~1000 iterasi, neighbourhood Gaussian)</li>
                <li>Evaluasi: Silhouette, Davies-Bouldin, Quantization Error</li>
                <li>TOPSIS per segmen - skor Vi + ranking prioritas</li>
            </ol>
        </div>
        <form method="POST" onsubmit="document.getElementById('btnAnalisis').disabled=true;document.getElementById('loadingMsg').style.display='flex';">
            <input type="hidden" name="aksi" value="jalankan">
            <button type="submit" id="btnAnalisis" class="btn btn-accent btn-lg" <?= $jumlah_approved<6?'disabled':'' ?>>Jalankan Analisis</button>
        </form>
        <div id="loadingMsg" style="display:none;align-items:center;gap:1rem;margin-top:1rem;color:var(--clr-primary);">
            <div class="spinner"></div><span>Sedang memproses... Harap tunggu (15-60 detik).</span>
        </div>
    </div>
</div>

<?php if ($metrik): ?>
<div class="card mb-3">
    <div class="card-header"><h2>Metrik Evaluasi SOM</h2></div>
    <div class="card-body">
        <p class="text-muted mb-2" style="font-size:.85rem;">Run ID: <code><?= htmlspecialchars($metrik['run_id']) ?></code> | Jumlah data: <strong><?= $metrik['jumlah_umkm'] ?> UMKM</strong></p>
        <div class="metrik-grid">
            <div class="metrik-card"><div class="metrik-value"><?= number_format($metrik['silhouette'],4) ?></div><div class="metrik-label">Silhouette Index</div><div class="metrik-hint">Mendekati 1 = cluster baik</div></div>
            <div class="metrik-card"><div class="metrik-value"><?= number_format($metrik['davies_bouldin'],4) ?></div><div class="metrik-label">Davies-Bouldin</div><div class="metrik-hint">Mendekati 0 = lebih baik</div></div>
            <div class="metrik-card"><div class="metrik-value"><?= number_format($metrik['quantization_error'],4) ?></div><div class="metrik-label">Quantization Error</div><div class="metrik-hint">Lebih kecil lebih baik</div></div>
        </div>
        <h3 style="font-size:.95rem;font-weight:600;margin:1.5rem 0 .75rem;">Distribusi Segmen</h3>
        <div style="display:flex;gap:1rem;flex-wrap:wrap;">
            <?php foreach ($metrik['distribusi'] as $seg=>$jml): ?>
            <div class="metrik-card" style="min-width:140px;"><div class="metrik-value"><?= $jml ?></div><div class="metrik-label"><span class="seg-<?= strtolower(htmlspecialchars($seg)) ?>"><?= htmlspecialchars($seg) ?></span></div></div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php foreach ($hasil_per_segmen as $label => $ranking): ?>
<div class="card mb-3">
    <div class="card-header">
        <h2>Ranking TOPSIS - Segmen <span class="seg-<?= strtolower(htmlspecialchars($label)) ?>"><?= htmlspecialchars($label) ?></span></h2>
        <span class="badge badge-<?= strtolower(htmlspecialchars($label)) ?>"><?= count($ranking) ?> UMKM</span>
    </div>
    <div class="table-wrap"><table>
        <thead><tr><th>Rank</th><th>UMKM</th><th>Kelurahan</th><th>C1 Omset</th><th>C2 Lama</th><th>C3 Tempat</th><th>C4 Kondisi</th><th>D+</th><th>D-</th><th>Vi</th></tr></thead>
        <tbody>
        <?php
        $ids = array_column($ranking,'umkm_id');
        $ph  = implode(',',array_fill(0,count($ids),'?'));
        $ns  = $db->prepare("SELECT u.id,u.nama_umkm,u.kelurahan,d.omset,d.lama_usaha,d.kepemilikan_tempat,d.kebutuhan_bantuan FROM umkm u JOIN umkm_data d ON d.umkm_id=u.id WHERE u.id IN ($ph)");
        $ns->execute($ids); $nm_map=[];
        foreach($ns->fetchAll() as $nm) $nm_map[$nm['id']]=$nm;
        $kl=[3=>'Turun',2=>'Tetap',1=>'Naik'];
        foreach($ranking as $r):
            $nm=$nm_map[$r['umkm_id']]??[];
        ?>
        <tr class="<?= $r['ranking']<=3?'rank-top rank-'.$r['ranking']:'' ?>">
            <td><strong>#<?= $r['ranking'] ?></strong></td>
            <td><?= htmlspecialchars($nm['nama_umkm']??'ID:'.$r['umkm_id']) ?></td>
            <td><?= htmlspecialchars($nm['kelurahan']??'-') ?></td>
            <td>Rp <?= number_format($nm['omset']??0,0,',','.') ?></td>
            <td><?= $nm['lama_usaha']??'-' ?> th</td>
            <td><?= $nm['kepemilikan_tempat']?'Milik':'Sewa' ?></td>
            <td><span class="badge badge-<?= ($nm['kebutuhan_bantuan']??0)==3?'rejected':(($nm['kebutuhan_bantuan']??0)==2?'pending':'approved') ?>"><?= $kl[$nm['kebutuhan_bantuan']??0]??'-' ?></span></td>
            <td><?= number_format($r['detail']['D_plus'],4) ?></td>
            <td><?= number_format($r['detail']['D_minus'],4) ?></td>
            <td><span class="vi-bar" style="width:<?= round($r['skor_vi']*80) ?>px;"></span><strong><?= number_format($r['skor_vi'],4) ?></strong></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
<?php endforeach; ?>
<?php endif; ?>

<div class="card">
    <div class="card-header"><h2>Riwayat Analisis</h2></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Run ID</th><th>Waktu</th><th>UMKM</th><th>Silhouette</th><th>DBI</th><th>QE</th></tr></thead>
        <tbody>
        <?php foreach($riwayat as $r): ?>
        <tr>
            <td><code style="font-size:.75rem;"><?= htmlspecialchars(substr($r['run_id'],0,8)) ?>...</code></td>
            <td style="font-size:.85rem;"><?= htmlspecialchars($r['created_at']) ?></td>
            <td><?= $r['jumlah_umkm'] ?></td>
            <td><?= number_format($r['silhouette'],4) ?></td>
            <td><?= number_format($r['davies_bouldin'],4) ?></td>
            <td><?= number_format($r['quantization_error'],4) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($riwayat)): ?><tr><td colspan="6" class="text-center text-muted" style="padding:2rem;">Belum ada riwayat.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
