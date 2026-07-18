<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../lib/topsis.php';
siprima_session_start();
wajib_role('admin');
$db   = getDB();
$base = defined('BASE_URL') ? BASE_URL : '';
$user = user_info();

// ============================================================
// POST: Catat bantuan satu UMKM
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'tambah') {
    $umkm_id    = (int)($_POST['umkm_id']     ?? 0);
    $jenis      = trim($_POST['jenis_bantuan'] ?? '');
    $nominal    = ($_POST['nominal'] ?? '') !== '' ? (float)$_POST['nominal'] : null;
    $keterangan = trim($_POST['keterangan']    ?? '');
    $tanggal    = $_POST['tanggal']            ?? '';
    $err = [];
    if (!$umkm_id) $err[] = 'Pilih UMKM penerima.';
    if (!$jenis)   $err[] = 'Jenis bantuan wajib diisi.';
    if (!$tanggal) $err[] = 'Tanggal wajib diisi.';
    if (!$err) {
        $db->prepare('INSERT INTO bantuan (umkm_id,jenis_bantuan,nominal,keterangan,tanggal,diberikan_oleh) VALUES (?,?,?,?,?,?)')
           ->execute([$umkm_id,$jenis,$nominal,$keterangan?:null,$tanggal,$user['id']]);
        // Notifikasi ke pelaku
        $ui = $db->prepare('SELECT nama_umkm, user_id FROM umkm WHERE id=?');
        $ui->execute([$umkm_id]); $ui = $ui->fetch();
        if ($ui && $ui['user_id']) {
            $notif = "Selamat! Usaha Anda ({$ui['nama_umkm']}) mendapatkan bantuan:\nJenis: {$jenis}"
                   . ($nominal ? "\nNominal: Rp ".number_format($nominal,0,',','.') : '')
                   . "\nTanggal: ".date('d M Y',strtotime($tanggal))
                   . ($keterangan ? "\nKeterangan: {$keterangan}" : '');
            $db->prepare('INSERT INTO pesan (dari_user_id,ke_user_id,isi) VALUES (?,?,?)')
               ->execute([$user['id'],$ui['user_id'],$notif]);
        }
        $_SESSION['flash_success'] = 'Bantuan berhasil dicatat dan notifikasi dikirim.';
    } else {
        $_SESSION['flash_error'] = implode(' ',$err);
    }
    header('Location: '.base_url('admin/bantuan.php')); exit;
}

// ============================================================
// POST: Blast bantuan ke seluruh segmen
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'blast') {
    $segmen     = $_POST['segmen']         ?? '';
    $jenis      = trim($_POST['jenis_bantuan'] ?? '');
    $nominal    = ($_POST['nominal'] ?? '') !== '' ? (float)$_POST['nominal'] : null;
    $keterangan = trim($_POST['keterangan'] ?? '');
    $tanggal    = $_POST['tanggal']        ?? '';
    $err = [];
    if (!in_array($segmen, ['Mikro','Kecil','Menengah'])) $err[] = 'Segmen tidak valid.';
    if (!$jenis)   $err[] = 'Jenis bantuan wajib diisi.';
    if (!$tanggal) $err[] = 'Tanggal wajib diisi.';
    if (!$err) {
        // Ambil run_id terbaru
        $run_id = $db->query('SELECT run_id FROM metrik_analisis ORDER BY created_at DESC LIMIT 1')->fetchColumn();
        if ($run_id) {
            $list = $db->prepare(
                "SELECT u.id AS umkm_id, u.nama_umkm, u.user_id
                 FROM hasil_clustering hc
                 JOIN umkm u ON u.id=hc.umkm_id
                 WHERE hc.run_id=? AND hc.label=? AND u.status='approved'"
            );
            $list->execute([$run_id, $segmen]);
            $targets = $list->fetchAll();
            $count = 0;
            foreach ($targets as $t) {
                $db->prepare('INSERT INTO bantuan (umkm_id,jenis_bantuan,nominal,keterangan,tanggal,diberikan_oleh) VALUES (?,?,?,?,?,?)')
                   ->execute([$t['umkm_id'],$jenis,$nominal,$keterangan?:null,$tanggal,$user['id']]);
                if ($t['user_id']) {
                    $notif = "Selamat! Usaha Anda ({$t['nama_umkm']}) mendapatkan bantuan program segmen {$segmen}:\nJenis: {$jenis}"
                           . ($nominal ? "\nNominal: Rp ".number_format($nominal,0,',','.') : '')
                           . "\nTanggal: ".date('d M Y',strtotime($tanggal))
                           . ($keterangan ? "\nKeterangan: {$keterangan}" : '');
                    $db->prepare('INSERT INTO pesan (dari_user_id,ke_user_id,isi) VALUES (?,?,?)')
                       ->execute([$user['id'],$t['user_id'],$notif]);
                }
                $count++;
            }
            $_SESSION['flash_success'] = "Blast berhasil! {$count} UMKM segmen {$segmen} dicatat dan dinotifikasi.";
        } else {
            $_SESSION['flash_error'] = 'Belum ada analisis SOM. Jalankan analisis terlebih dahulu.';
        }
    } else {
        $_SESSION['flash_error'] = implode(' ',$err);
    }
    header('Location: '.base_url('admin/bantuan.php')); exit;
}

// ============================================================
// POST: Hapus bantuan
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus') {
    $id = (int)($_POST['bantuan_id'] ?? 0);
    if ($id > 0) $db->prepare('DELETE FROM bantuan WHERE id=?')->execute([$id]);
    $_SESSION['flash_success'] = 'Data bantuan dihapus.';
    header('Location: '.base_url('admin/bantuan.php')); exit;
}

// ============================================================
// DATA: UMKM per segmen dari analisis terakhir
// ============================================================
$run_id = $db->query('SELECT run_id FROM metrik_analisis ORDER BY created_at DESC LIMIT 1')->fetchColumn();

// Limit per segmen — default 20, bisa diubah via GET
$limit_options = [10, 20, 50, 100, 999];
$limit_labels  = [10=>'10', 20=>'20', 50=>'50', 100=>'100', 999=>'Semua'];
$limit_seg = [];
foreach (['Mikro','Kecil','Menengah'] as $seg) {
    $key = 'limit_'.strtolower($seg);
    $val = (int)($_GET[$key] ?? 20);
    $limit_seg[$seg] = in_array($val, $limit_options) ? $val : 20;
}

$segmen_data  = ['Mikro'=>[],'Kecil'=>[],'Menengah'=>[]];
$segmen_total = ['Mikro'=>0, 'Kecil'=>0, 'Menengah'=>0];
if ($run_id) {
    foreach (['Mikro','Kecil','Menengah'] as $seg) {
        // Hitung total dulu
        $ct = $db->prepare("SELECT COUNT(*) FROM hasil_clustering hc JOIN umkm u ON u.id=hc.umkm_id WHERE hc.run_id=? AND hc.label=? AND u.status='approved'");
        $ct->execute([$run_id, $seg]);
        $segmen_total[$seg] = (int)$ct->fetchColumn();

        $lim = $limit_seg[$seg] === 999 ? 99999 : $limit_seg[$seg];
        $s = $db->prepare(
            "SELECT u.id, u.nama_umkm, u.kelurahan, u.pemilik, u.user_id,
                    d.omset, d.kebutuhan_bantuan, ht.ranking, ht.skor_vi
             FROM hasil_clustering hc
             JOIN umkm u  ON u.id=hc.umkm_id
             JOIN umkm_data d ON d.umkm_id=u.id
             LEFT JOIN hasil_topsis ht ON ht.umkm_id=u.id AND ht.run_id=hc.run_id
             WHERE hc.run_id=? AND hc.label=? AND u.status='approved'
             ORDER BY ht.ranking ASC
             LIMIT ?"
        );
        $s->execute([$run_id, $seg, $lim]);
        $segmen_data[$seg] = $s->fetchAll();
    }
}

// UMKM approved semua (untuk dropdown individual)
$umkm_list = $db->query(
    "SELECT u.id, u.nama_umkm, u.kelurahan FROM umkm u WHERE u.status='approved' ORDER BY u.nama_umkm"
)->fetchAll();

// Riwayat bantuan (10 terbaru)
$bantuan_list = $db->query(
    "SELECT b.*, u.nama_umkm, u.kelurahan, us.nama AS admin_nama
     FROM bantuan b
     JOIN umkm u ON u.id=b.umkm_id
     LEFT JOIN users us ON us.id=b.diberikan_oleh
     ORDER BY b.created_at DESC LIMIT 30"
)->fetchAll();

$warna_segmen = ['Mikro'=>'#e74c3c','Kecil'=>'#f39c12','Menengah'=>'#2ecc71'];
$kondisi_label = [3=>'Turun',2=>'Tetap',1=>'Naik'];

$page_title = 'Manajemen Bantuan';
require_once __DIR__ . '/../includes/header.php';
if (!empty($_SESSION['flash_success'])) { echo '<div class="alert alert-success" data-auto-dismiss>'.htmlspecialchars($_SESSION['flash_success']).'</div>'; unset($_SESSION['flash_success']); }
if (!empty($_SESSION['flash_error']))   { echo '<div class="alert alert-danger"  data-auto-dismiss>'.htmlspecialchars($_SESSION['flash_error']).'</div>';   unset($_SESSION['flash_error']); }
?>

<div class="page-header">
    <h1>Manajemen Bantuan</h1>
    <p>Catat bantuan per UMKM atau blast ke seluruh segmen sekaligus. Notifikasi otomatis terkirim ke akun pelaku.</p>
</div>

<div style="display:grid;grid-template-columns:380px 1fr;gap:1.5rem;align-items:start;">

    <!-- ======================================================
         KOLOM KIRI: Form catat bantuan
         ====================================================== -->
    <div style="position:sticky;top:80px;">

        <!-- Form: Satu UMKM -->
        <div class="card mb-3" id="formSatu">
            <div class="card-header" style="background:linear-gradient(90deg,var(--clr-primary-dk),var(--clr-primary));">
                <h2 style="color:#fff;">Catat Bantuan</h2>
                <span style="font-size:.75rem;color:rgba(255,255,255,.7);">Satu UMKM</span>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= $base ?>/admin/bantuan.php" id="formBantuanSatu">
                    <input type="hidden" name="aksi" value="tambah">
                    <div class="form-group">
                        <label class="form-label">UMKM Penerima <span class="req">*</span></label>
                        <select name="umkm_id" id="selectUmkm" class="form-control" required>
                            <option value="">-- Pilih atau klik dari tabel --</option>
                            <?php foreach ($umkm_list as $u): ?>
                            <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['nama_umkm']) ?> &mdash; <?= htmlspecialchars($u['kelurahan']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div id="selectedInfo" style="margin-top:.4rem;font-size:.8rem;color:var(--clr-primary);font-weight:600;min-height:1.2em;"></div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jenis Bantuan <span class="req">*</span></label>
                        <input type="text" name="jenis_bantuan" id="jenisSatu" class="form-control" required placeholder="cth. Modal Usaha, Peralatan, Pelatihan">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nominal (Rp)</label>
                        <input type="number" name="nominal" class="form-control" min="0" placeholder="Kosongkan jika non-uang">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tanggal <span class="req">*</span></label>
                        <input type="date" name="tanggal" class="form-control" required value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Keterangan</label>
                        <textarea name="keterangan" class="form-control" rows="2" placeholder="Detail bantuan..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Simpan & Kirim Notifikasi</button>
                </form>
            </div>
        </div>

        <!-- Form: Blast satu segmen -->
        <div class="card">
            <div class="card-header" style="background:linear-gradient(90deg,#856404,#e0a53f);">
                <h2 style="color:#fff;">Blast per Segmen</h2>
                <span style="font-size:.75rem;color:rgba(255,255,255,.7);">Kirim ke semua UMKM satu segmen</span>
            </div>
            <div class="card-body">
                <?php if (!$run_id): ?>
                <div class="alert alert-warning" style="font-size:.85rem;">Jalankan analisis SOM terlebih dahulu untuk mengaktifkan fitur blast.</div>
                <?php else: ?>
                <form method="POST" action="<?= $base ?>/admin/bantuan.php" onsubmit="return konfirmasiBlast(this)">
                    <input type="hidden" name="aksi" value="blast">
                    <div class="form-group">
                        <label class="form-label">Segmen Target <span class="req">*</span></label>
                        <div style="display:flex;gap:.5rem;">
                            <?php foreach (['Mikro','Kecil','Menengah'] as $seg): ?>
                            <label style="flex:1;cursor:pointer;">
                                <input type="radio" name="segmen" value="<?= $seg ?>" style="display:none;" class="segmen-radio">
                                <div class="segmen-pill" style="--pill-color:<?= $warna_segmen[$seg] ?>;">
                                    <?= $seg ?>
                                    <small>(<?= count($segmen_data[$seg]) ?>)</small>
                                </div>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jenis Bantuan <span class="req">*</span></label>
                        <input type="text" name="jenis_bantuan" class="form-control" required placeholder="cth. Modal Kerja Kolektif">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nominal per UMKM (Rp)</label>
                        <input type="number" name="nominal" class="form-control" min="0" placeholder="Kosongkan jika non-uang">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tanggal <span class="req">*</span></label>
                        <input type="date" name="tanggal" class="form-control" required value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Keterangan</label>
                        <textarea name="keterangan" class="form-control" rows="2" placeholder="Program bantuan kolektif..."></textarea>
                    </div>
                    <button type="submit" class="btn w-100" style="background:var(--clr-accent);color:#fff;border-color:var(--clr-accent);">Blast & Notifikasi Semua</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ======================================================
         KOLOM KANAN: 3 tabel segmen + riwayat
         ====================================================== -->
    <div>
        <?php if (!$run_id): ?>
        <div class="alert alert-warning">Belum ada analisis SOM. Tabel segmen tidak tersedia. <a href="<?= $base ?>/admin/proses_analisis.php">Jalankan analisis</a></div>
        <?php endif; ?>

                <?php
        // Simpan GET params saat ini untuk dipakai di form limit
        $cur_get = array_filter($_GET, fn($k) => strpos($k,'limit_')===0, ARRAY_FILTER_USE_KEY);
        ?>
        <?php foreach (['Mikro','Kecil','Menengah'] as $seg):
            $rows  = $segmen_data[$seg];
            $warna = $warna_segmen[$seg];
            $total = $segmen_total[$seg];
            $lim   = $limit_seg[$seg];
            $key   = 'limit_'.strtolower($seg);
        ?>
        <div class="card mb-3">
            <div class="card-header" style="border-left:4px solid <?= $warna ?>;">
                <div>
                    <h2 style="color:<?= $warna ?>;">Segmen <?= $seg ?></h2>
                    <div style="font-size:.78rem;color:var(--clr-ink-muted);margin-top:.15rem;">
                        Menampilkan <?= count($rows) ?> dari <?= $total ?> UMKM &mdash; klik baris untuk pilih ke form
                    </div>
                </div>
                <div style="display:flex;align-items:center;gap:.5rem;">
                    <span class="badge badge-<?= strtolower($seg) ?>"><?= $total ?> UMKM</span>
                    <form method="GET" style="display:flex;align-items:center;gap:.35rem;margin:0;">
                        <?php foreach ($cur_get as $gk => $gv): ?>
                        <?php if ($gk !== $key): ?>
                        <input type="hidden" name="<?= htmlspecialchars($gk) ?>" value="<?= htmlspecialchars($gv) ?>">
                        <?php endif; ?>
                        <?php endforeach; ?>
                        <label style="font-size:.75rem;color:var(--clr-ink-muted);white-space:nowrap;">Tampil:</label>
                        <select name="<?= $key ?>" class="form-control" style="padding:.25rem .5rem;font-size:.78rem;height:auto;width:auto;" onchange="this.form.submit()">
                            <?php foreach ($limit_labels as $lv => $ll): ?>
                            <option value="<?= $lv ?>" <?= $lim===$lv?'selected':'' ?>><?= $ll ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
            </div>
            <?php if (empty($rows)): ?>
            <div class="card-body text-muted" style="font-size:.85rem;">
                <?= $run_id ? 'Tidak ada UMKM di segmen ini.' : 'Jalankan analisis untuk melihat data.' ?>
            </div>
                        <?php else: ?>
            <div class="table-wrap">
                <table style="font-size:.82rem;">
                    <thead>
                        <tr>
                            <th style="width:48px;">Rank</th>
                            <th>Nama Usaha</th>
                            <th>Kelurahan</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                    <tr class="segmen-row" style="cursor:pointer;"
                        data-id="<?= $r['id'] ?>"
                        data-nama="<?= htmlspecialchars($r['nama_umkm']) ?>"
                        data-kelurahan="<?= htmlspecialchars($r['kelurahan']) ?>"
                        title="Klik untuk pilih ke form bantuan"
                        onclick="pilihUmkm(<?= $r['id'] ?>, '<?= addslashes($r['nama_umkm']) ?>', '<?= addslashes($r['kelurahan']) ?>')">
                        <td style="text-align:center;"><strong>#<?= $r['ranking'] ?? '-' ?></strong></td>
                        <td><?= htmlspecialchars($r['nama_umkm']) ?></td>
                        <td style="color:var(--clr-ink-muted);font-size:.85rem;"><?= htmlspecialchars($r['kelurahan']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>

        <!-- Riwayat bantuan -->
        <div class="card">
            <div class="card-header">
                <h2>Riwayat Bantuan (30 Terbaru)</h2>
                <span style="font-size:.85rem;color:var(--clr-ink-muted);"><?= count($bantuan_list) ?> data</span>
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>#</th><th>UMKM</th><th>Kelurahan</th><th>Jenis</th><th>Nominal</th><th>Tanggal</th><th>Admin</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($bantuan_list as $i => $b): ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td><strong><?= htmlspecialchars($b['nama_umkm']) ?></strong></td>
                        <td><?= htmlspecialchars($b['kelurahan']) ?></td>
                        <td><?= htmlspecialchars($b['jenis_bantuan']) ?></td>
                        <td><?= $b['nominal'] ? 'Rp '.number_format($b['nominal'],0,',','.') : '-' ?></td>
                        <td><?= date('d M Y',strtotime($b['tanggal'])) ?></td>
                        <td style="font-size:.8rem;color:var(--clr-ink-muted);"><?= htmlspecialchars($b['admin_nama']??'Admin') ?></td>
                        <td>
                            <form method="POST" action="<?= $base ?>/admin/bantuan.php" style="display:inline;" onsubmit="return confirm('Hapus?')">
                                <input type="hidden" name="aksi" value="hapus">
                                <input type="hidden" name="bantuan_id" value="<?= $b['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($bantuan_list)): ?>
                    <tr><td colspan="8" class="text-center text-muted" style="padding:2rem;">Belum ada data bantuan.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<style>
.segmen-row:hover { background:#f0f8f5; }
.segmen-row.terpilih { background:#e8f5f0; outline:2px solid var(--clr-primary); }
.segmen-pill {
    text-align:center;
    padding:.5rem .4rem;
    border-radius:8px;
    border:2px solid var(--pill-color,#ccc);
    color:var(--pill-color,#333);
    font-weight:700;
    font-size:.8rem;
    transition:background .2s,color .2s;
}
.segmen-radio:checked + .segmen-pill {
    background:var(--pill-color,#ccc);
    color:#fff;
}
</style>

<script>
// Klik baris tabel -> isi form satu UMKM
function pilihUmkm(id, nama, kelurahan) {
    // Set dropdown
    const sel = document.getElementById('selectUmkm');
    sel.value = id;
    // Info terpilih
    document.getElementById('selectedInfo').textContent = nama + ' - ' + kelurahan;
    // Highlight baris
    document.querySelectorAll('.segmen-row').forEach(r => r.classList.remove('terpilih'));
    document.querySelectorAll('.segmen-row[data-id="'+id+'"]').forEach(r => r.classList.add('terpilih'));
    // Scroll ke form
    document.getElementById('formBantuanSatu').scrollIntoView({behavior:'smooth', block:'start'});
    // Fokus ke jenis bantuan
    setTimeout(() => document.getElementById('jenisSatu').focus(), 400);
}
// Konfirmasi sebelum blast
function konfirmasiBlast(form) {
    const seg = form.querySelector('input[name="segmen"]:checked');
    if (!seg) { alert('Pilih segmen terlebih dahulu.'); return false; }
    const jenis = form.querySelector('input[name="jenis_bantuan"]').value;
    if (!jenis) { alert('Jenis bantuan wajib diisi.'); return false; }
    return confirm('Blast bantuan "'+jenis+'" ke semua UMKM segmen '+seg.value+'? Notifikasi akan dikirim ke semua akun pelaku di segmen ini.');
}
// Pill segmen aktif saat radio dipilih
document.querySelectorAll('.segmen-radio').forEach(r => {
    r.addEventListener('change', () => {
        document.querySelectorAll('.segmen-pill').forEach(p => {
            p.style.background = '';
            p.style.color = '';
        });
        if (r.checked) {
            const pill = r.nextElementSibling;
            const color = getComputedStyle(pill).getPropertyValue('--pill-color').trim();
            pill.style.background = color;
            pill.style.color = '#fff';
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>