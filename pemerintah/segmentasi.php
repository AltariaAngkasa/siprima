<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
siprima_session_start();
wajib_role(['pemerintah','admin']);
$db   = getDB();
$base = defined('BASE_URL') ? BASE_URL : '';

$last_run = $db->query(
    'SELECT run_id, created_at, jumlah_umkm, silhouette, davies_bouldin, quantization_error FROM metrik_analisis ORDER BY created_at DESC LIMIT 1'
)->fetch();

$segmen_stats = [];
$chart_data   = ['labels'=>[], 'counts'=>[], 'avg_vi'=>[]];

if ($last_run) {
    $run_id = $last_run['run_id'];
    foreach (['Mikro','Kecil','Menengah'] as $seg) {
        $stmt = $db->prepare(
            "SELECT COUNT(*) as jumlah, AVG(d.omset) as avg_omset, AVG(d.lama_usaha) as avg_lama,
                    AVG(d.kepemilikan_tempat) as avg_kepemilikan, AVG(d.kebutuhan_bantuan) as avg_kebutuhan,
                    AVG(ht.skor_vi) as avg_vi
             FROM hasil_clustering hc
             JOIN umkm_data d ON d.umkm_id=hc.umkm_id
             JOIN hasil_topsis ht ON ht.umkm_id=hc.umkm_id AND ht.run_id=hc.run_id
             WHERE hc.run_id=? AND hc.label=?"
        );
        $stmt->execute([$run_id, $seg]);
        $row = $stmt->fetch();

        $ks = $db->prepare("SELECT d.kebutuhan_bantuan, COUNT(*) as cnt FROM hasil_clustering hc JOIN umkm_data d ON d.umkm_id=hc.umkm_id WHERE hc.run_id=? AND hc.label=? GROUP BY d.kebutuhan_bantuan");
        $ks->execute([$run_id, $seg]);
        $kdist = [1=>0, 2=>0, 3=>0];
        foreach ($ks->fetchAll() as $kd) $kdist[(int)$kd['kebutuhan_bantuan']] = (int)$kd['cnt'];

        $kel_s = $db->prepare("SELECT u.kelurahan, COUNT(*) as cnt FROM hasil_clustering hc JOIN umkm u ON u.id=hc.umkm_id WHERE hc.run_id=? AND hc.label=? GROUP BY u.kelurahan ORDER BY cnt DESC LIMIT 3");
        $kel_s->execute([$run_id, $seg]);

        $segmen_stats[$seg] = [
            'jumlah'          => (int)($row['jumlah'] ?? 0),
            'avg_omset'       => (float)($row['avg_omset'] ?? 0),
            'avg_lama'        => (float)($row['avg_lama'] ?? 0),
            'avg_kepemilikan' => (float)($row['avg_kepemilikan'] ?? 0),
            'avg_vi'          => (float)($row['avg_vi'] ?? 0),
            'kondisi_dist'    => $kdist,
            'top_kelurahan'   => $kel_s->fetchAll(),
        ];
        $chart_data['labels'][] = $seg;
        $chart_data['counts'][] = (int)($row['jumlah'] ?? 0);
        $chart_data['avg_vi'][] = round((float)($row['avg_vi'] ?? 0), 4);
    }
}

$kebijakan = [
    'Mikro' => [
        'warna'     => '#e74c3c',
        'deskripsi' => 'UMKM dengan omset paling rendah, baru berdiri, umumnya menyewa tempat, dan kondisi usaha sedang menurun. Kelompok ini paling membutuhkan bantuan segera.',
        'kebijakan' => [
            'Prioritas utama dalam distribusi bantuan modal kerja dan hibah.',
            'Pendampingan intensif: pelatihan manajemen keuangan dasar.',
            'Akses ke program KUR (Kredit Usaha Rakyat) dengan plafon kecil.',
            'Fasilitasi kepemilikan tempat usaha (program sewa bersubsidi).',
        ],
    ],
    'Kecil' => [
        'warna'     => '#f39c12',
        'deskripsi' => 'UMKM skala menengah bawah dengan omset dan stabilitas usaha moderat. Membutuhkan dukungan untuk bertumbuh dan mencegah penurunan lebih lanjut.',
        'kebijakan' => [
            'Bantuan peralatan produksi dan digitalisasi usaha.',
            'Pelatihan pemasaran digital dan perluasan jaringan.',
            'Fasilitasi akses pembiayaan menengah melalui koperasi.',
            'Program mentoring dari UMKM segmen Menengah.',
        ],
    ],
    'Menengah' => [
        'warna'     => '#2ecc71',
        'deskripsi' => 'UMKM yang relatif stabil atau berkembang, omset lebih tinggi, usaha sudah berdiri lama, dan umumnya memiliki tempat usaha sendiri.',
        'kebijakan' => [
            'Dukungan ekspor dan sertifikasi produk (BPOM, Halal).',
            'Akses ke program inkubasi bisnis dan pameran.',
            'Fasilitasi kemitraan dengan perusahaan besar (CSR).',
            'Mendorong formalisasi usaha (PT/CV) untuk naik kelas.',
        ],
    ],
];

$page_title = 'Segmentasi UMKM';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>Segmentasi UMKM</h1>
    <p>Komposisi dan karakteristik 3 segmen hasil SOM sebagai dasar arah kebijakan bantuan.</p>
</div>

<?php if (!$last_run): ?>
<div class="card"><div class="card-body text-center" style="padding:3rem;"><h2 style="color:var(--clr-primary);">Belum ada analisis</h2><p class="text-muted">Admin perlu menjalankan analisis SOM + TOPSIS terlebih dahulu.</p></div></div>
<?php else: ?>

<div class="card mb-3"><div class="card-body" style="display:flex;gap:2rem;flex-wrap:wrap;">
    <div><div class="text-muted" style="font-size:.8rem;">Waktu analisis</div><strong><?= htmlspecialchars($last_run['created_at']) ?></strong></div>
    <div><div class="text-muted" style="font-size:.8rem;">Jumlah UMKM</div><strong><?= $last_run['jumlah_umkm'] ?></strong></div>
    <div><div class="text-muted" style="font-size:.8rem;">Silhouette</div><strong><?= number_format($last_run['silhouette'],4) ?></strong></div>
    <div><div class="text-muted" style="font-size:.8rem;">Davies-Bouldin</div><strong><?= number_format($last_run['davies_bouldin'],4) ?></strong></div>
    <div><div class="text-muted" style="font-size:.8rem;">Quantization Error</div><strong><?= number_format($last_run['quantization_error'],4) ?></strong></div>
</div></div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-bottom:2rem;">
    <div class="card"><div class="card-header"><h2>Distribusi UMKM per Segmen</h2></div>
        <div class="card-body"><canvas id="chartJumlah" height="200"></canvas></div></div>
    <div class="card"><div class="card-header"><h2>Rata-rata Skor Vi per Segmen</h2></div>
        <div class="card-body"><canvas id="chartVi" height="200"></canvas></div></div>
</div>

<?php foreach (['Mikro','Kecil','Menengah'] as $seg):
    $s   = $segmen_stats[$seg] ?? ['jumlah'=>0,'avg_omset'=>0,'avg_lama'=>0,'avg_kepemilikan'=>0,'avg_vi'=>0,'kondisi_dist'=>[1=>0,2=>0,3=>0],'top_kelurahan'=>[]];
    $keb = $kebijakan[$seg];
?>
<div class="card mb-3">
    <div class="card-header" style="border-left:5px solid <?= $keb['warna'] ?>;">
        <h2>Segmen <span class="seg-<?= strtolower($seg) ?>"><?= $seg ?></span></h2>
        <span class="badge badge-<?= strtolower($seg) ?>"><?= $s['jumlah'] ?> UMKM</span>
    </div>
    <div class="card-body">
        <p class="mb-3"><?= htmlspecialchars($keb['deskripsi']) ?></p>
        <div class="metrik-grid" style="grid-template-columns:repeat(auto-fit,minmax(140px,1fr));">
            <div class="metrik-card"><div class="metrik-value">Rp <?= number_format($s['avg_omset']/1000,0,',','.')?>rb</div><div class="metrik-label">Rata-rata Omset/Bln</div></div>
            <div class="metrik-card"><div class="metrik-value"><?= number_format($s['avg_lama'],1) ?> th</div><div class="metrik-label">Rata-rata Lama Usaha</div></div>
                        
            <div class="metrik-card"><div class="metrik-value"><?= number_format($s['avg_vi'],4) ?></div><div class="metrik-label">Rata-rata Skor Vi</div></div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-top:1rem;">
            <div>
                <h4 style="font-size:.9rem;font-weight:600;margin-bottom:.5rem;">Distribusi Kondisi Usaha</h4>
                <div style="display:flex;flex-direction:column;gap:.4rem;">
                    <?php foreach ([1=>'Naik',2=>'Tetap',3=>'Turun'] as $kv=>$kn): $cnt=$s['kondisi_dist'][$kv]??0; $pct=$s['jumlah']>0?round($cnt/$s['jumlah']*100):0; ?>
                    <div style="display:flex;align-items:center;gap:.5rem;">
                        <span class="badge badge-<?= $kv===1?'approved':($kv===2?'pending':'rejected') ?>" style="min-width:40px;"><?= $kn ?></span>
                        <div style="flex:1;background:#e9ecef;border-radius:4px;height:14px;"><div style="background:<?= $kv===1?'#198754':($kv===2?'#856404':'#c0392b') ?>;height:100%;border-radius:4px;width:<?= $pct ?>%;"></div></div>
                        <span style="font-size:.8rem;min-width:24px;"><?= $cnt ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php if (!empty($s['top_kelurahan'])): ?>
            <div>
                <h4 style="font-size:.9rem;font-weight:600;margin-bottom:.5rem;">Kelurahan Terbanyak</h4>
                <ul style="font-size:.85rem;">
                    <?php foreach ($s['top_kelurahan'] as $k): ?>
                    <li style="padding:.2rem 0;"> <?= htmlspecialchars($k['kelurahan']) ?> (<?= $k['cnt'] ?> UMKM)</li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>
        </div>
        <div style="margin-top:1.5rem;background:var(--clr-bg);border-radius:var(--radius-md);padding:1rem;">
            <h4 style="font-size:.9rem;font-weight:600;margin-bottom:.75rem;">Rekomendasi Kebijakan</h4>
            <ul style="font-size:.85rem;display:flex;flex-direction:column;gap:.4rem;">
                <?php foreach ($keb['kebijakan'] as $k): ?>
                <li style="display:flex;gap:.5rem;align-items:flex-start;"><span style="color:var(--clr-accent);">-</span><?= htmlspecialchars($k) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>
<?php endforeach; ?>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
<?php if ($last_run): ?>
const chartData = <?= json_encode($chart_data) ?>;
new Chart(document.getElementById('chartJumlah'), {
    type: 'doughnut',
    data: { labels: chartData.labels, datasets: [{ data: chartData.counts, backgroundColor: ['#e74c3c','#f39c12','#2ecc71'], borderWidth: 2, borderColor: '#fff' }] },
    options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
});
new Chart(document.getElementById('chartVi'), {
    type: 'bar',
    data: { labels: chartData.labels, datasets: [{ label: 'Rata-rata Skor Vi', data: chartData.avg_vi, backgroundColor: ['#e74c3c','#f39c12','#2ecc71'], borderRadius: 6 }] },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, max: 1 } } }
});
<?php endif; ?>
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>