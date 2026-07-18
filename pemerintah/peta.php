<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
siprima_session_start();
wajib_role(['pemerintah','admin']);
$db   = getDB();
$base = defined('BASE_URL') ? BASE_URL : '';

$last_run = $db->query(
    'SELECT run_id FROM metrik_analisis ORDER BY created_at DESC LIMIT 1'
)->fetchColumn();

$peta_data = [];
if ($last_run) {
    $stmt = $db->prepare(
        "SELECT u.kelurahan, u.nama_umkm, u.pemilik, u.jenis_usaha,
                hc.label AS segmen, ht.skor_vi, ht.ranking,
                d.omset, d.kebutuhan_bantuan
         FROM hasil_topsis ht
         JOIN hasil_clustering hc ON hc.umkm_id=ht.umkm_id AND hc.run_id=ht.run_id
         JOIN umkm u ON u.id=ht.umkm_id
         JOIN umkm_data d ON d.umkm_id=ht.umkm_id
         WHERE ht.run_id=?
         ORDER BY u.kelurahan, hc.label, ht.ranking ASC"
    );
    $stmt->execute([$last_run]);
    foreach ($stmt->fetchAll() as $row) {
        $peta_data[$row['kelurahan']][] = $row;
    }
}
$peta_json  = json_encode($peta_data, JSON_UNESCAPED_UNICODE);
$page_title = 'Peta Sebaran';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>Peta Sebaran UMKM</h1>
    <p>Klik wilayah untuk melihat daftar UMKM dan prioritas penerima bantuan.</p>
</div>
<?php if (!$last_run): ?>
<div class="alert alert-warning">Belum ada analisis. Peta hanya menampilkan sebaran tanpa prioritas.</div>
<?php endif; ?>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;align-items:start;">
        <div>
        <div id="grid-kelurahan" class="kel-grid" aria-label="Grid kelurahan Kecamatan Kemang"></div>
    </div>
    <div>
        <div id="detailPanel" class="detail-panel" style="display:block;" aria-live="polite">
            <div class="detail-header"><h3 id="detailNama">Pilih kelurahan di peta</h3></div>
            <div id="detailBody" style="padding:1.5rem;color:var(--clr-ink-muted);">Klik wilayah pada peta untuk melihat detail UMKM dan ranking prioritas.</div>
        </div>
    </div>
</div>
<script src="<?= $base ?>/assets/peta.js"></script>
<script>
const PETA_PRIORITAS = <?= $peta_json ?>;
const kondisiLabel   = {3:'Turun', 2:'Tetap', 1:'Naik'};
const segClr         = {Mikro:'badge-mikro', Kecil:'badge-kecil', Menengah:'badge-menengah'};
function tampilkanDetailKelurahan(nama) {
    document.getElementById('detailNama').textContent = nama;
    const panel    = document.getElementById('detailBody');
    const umkmList = PETA_PRIORITAS[nama] || [];
    if (!umkmList.length) {
        panel.innerHTML = '<p style="padding:1rem;color:var(--clr-ink-muted);">Tidak ada data untuk kelurahan ini.</p>';
        return;
    }
    const segmen = {};
    umkmList.forEach(u => { if (!segmen[u.segmen]) segmen[u.segmen]=[]; segmen[u.segmen].push(u); });
    let html = '';
    ['Mikro','Kecil','Menengah'].forEach(seg => {
        if (!segmen[seg]||!segmen[seg].length) return;
        html += '<h4 style="font-size:.85rem;font-weight:600;margin:.75rem 0 .5rem;">Segmen <span class="badge '+segClr[seg]+'">'+seg+'</span></h4>';
        html += '<table style="width:100%;font-size:.8rem;border-collapse:collapse;"><thead><tr style="background:#f0ede3;"><th style="padding:.3rem .5rem;">Rank</th><th>Nama Usaha</th><th>Skor Vi</th><th>Kondisi</th></tr></thead><tbody>';
        segmen[seg].slice(0,10).forEach(u => {
            html += '<tr style="border-bottom:1px solid #e0dccc;"><td style="padding:.3rem .5rem;"><strong>#'+u.ranking+'</strong></td><td>'+esc(u.nama_umkm)+'</td><td>'+parseFloat(u.skor_vi).toFixed(4)+'</td><td>'+(kondisiLabel[u.kebutuhan_bantuan]||'-')+'</td></tr>';
        });
        html += '</tbody></table>';
        if (segmen[seg].length>10) html += '<p style="font-size:.75rem;color:var(--clr-ink-muted);margin:.3rem .5rem;">+'+(segmen[seg].length-10)+' lainnya</p>';
    });
    panel.innerHTML = html;
}
function esc(str) { return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>