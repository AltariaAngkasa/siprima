<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../vendor/autoload.php';
siprima_session_start();
wajib_role('admin');

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as XlsDate;

$db   = getDB();
$base = defined('BASE_URL') ? BASE_URL : '';
$user = user_info();

$preview  = [];
$errors   = [];
$imported = 0;

// Map nama kelurahan (lowercase) ke nama resmi
$map_kelurahan = [
    'tegal'         => 'Tegal',
    'kemang'        => 'Kemang',
    'pabuaran'      => 'Pabuaran',
    'semplak barat' => 'Semplak Barat',
    'jampang'       => 'Jampang',
    'parakanjaya'   => 'Parakanjaya',
    'pondok udik'   => 'Pondok Udik',
    'bojong'        => 'Bojong',
    'atang senjaya' => 'Atang Senjaya',
];
$kelurahan_valid = array_values($map_kelurahan);

// Map kode perkembangan usaha -> kebutuhan_bantuan
$map_perk = [
    '1'=>1,'naik'=>1,'berkembang'=>1,
    '2'=>2,'tetap'=>2,'stabil'=>2,
    '3'=>3,'turun'=>3,'menurun'=>3,
];

// Map kode tempat usaha -> kepemilikan_tempat (1=Milik,0=Sewa)
$map_tempat = [
    '1'=>1,'milik'=>1,'milik sendiri'=>1,
    '2'=>0,'sewa'=>0,'kontrak'=>0,'0'=>0,
];

// ============================================================
// RESET data dummy
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi_import'] ?? '') === 'reset') {
    try {
        $db->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach (['hasil_topsis','hasil_clustering','metrik_analisis','umkm_data','bantuan'] as $t) {
            $db->exec("TRUNCATE TABLE $t");
        }
        $db->exec('DELETE FROM umkm');
        $db->exec('ALTER TABLE umkm AUTO_INCREMENT = 1');
        $db->exec('SET FOREIGN_KEY_CHECKS = 1');
        $_SESSION['flash_success'] = 'Semua data UMKM berhasil dihapus. Silakan import data baru.';
        header('Location: ' . base_url('admin/import_umkm.php')); exit;
    } catch (PDOException $e) {
        $errors[] = 'Gagal reset: ' . $e->getMessage();
    }
}

// ============================================================
// PROSES FILE UPLOAD
// ============================================================
function resolve_kelurahan(string $input, array $map, array $valid): string {
    $lc = strtolower(trim($input));
    if (isset($map[$lc])) return $map[$lc];
    foreach ($valid as $v) {
        if (stripos($lc, strtolower($v)) !== false) return $v;
        if (stripos(strtolower($v), $lc) !== false) return $v;
    }
    return 'Kemang';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file_excel'])
    && in_array($_POST['aksi_import'] ?? '', ['preview','import'])) {

    $file = $_FILES['file_excel'];
    $aksi = $_POST['aksi_import'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Gagal upload. Kode error: ' . $file['error'];
    } else {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx','xls','csv'])) {
            $errors[] = 'Format file harus .xlsx, .xls, atau .csv';
        } else {
            try {
                $spreadsheet = IOFactory::load($file['tmp_name']);
                $sheet       = $spreadsheet->getActiveSheet();
                $rows        = $sheet->toArray(null, true, true, false);

                if (count($rows) < 2) {
                    $errors[] = 'File kosong atau hanya berisi header.';
                } else {
                    // Baris 0 = header
                    $header = array_map(fn($h) => strtoupper(trim((string)$h)), $rows[0]);
                    $col    = array_flip($header); // nama => index

                    if (!isset($col['NAMA UKM'])) $errors[] = 'Kolom NAMA UKM tidak ditemukan.';

                    if (empty($errors)) {
                        $get = function(array $row, string $name) use ($col): ?string {
                            if (!isset($col[$name])) return null;
                            $v = $row[$col[$name]] ?? null;
                            return $v !== null && $v !== '' ? trim((string)$v) : null;
                        };

                        $skipped      = 0;
                        $skipped_rows = [];
                        $rows_data    = array_slice($rows, 1);

                        foreach ($rows_data as $ridx => $row) {
                            // Cek apakah seluruh baris kosong
                            $row_vals = array_filter(array_map('trim', array_map('strval', $row)));
                            if (empty($row_vals)) { $skipped++; continue; }

                            $nama_umkm = $get($row, 'NAMA UKM');
                            if (!$nama_umkm) {
                                $skipped++;
                                if (count($skipped_rows) < 50)
                                    $skipped_rows[] = 'Baris ' . ($ridx + 2) . ': NAMA UKM kosong';
                                continue;
                            }

                            // Kelurahan
                            $kel_raw   = $get($row, 'KODE KELURAHAN') ?? '';
                            $kelurahan = resolve_kelurahan($kel_raw, $map_kelurahan, $kelurahan_valid);

                            // Omset: per tahun -> per bulan
                            $omset_raw   = $get($row, 'OMSET PER TAHUN') ?? $get($row, 'MODAL AWAL (OMSET)') ?? '0';
                            $omset_tahun = (float)preg_replace('/[^0-9.]/', '', $omset_raw);
                            $omset_bulan = round($omset_tahun / 12);

                            // Tahun berdiri & lama usaha
                            $tahun_raw   = (int)($get($row, 'TAHUN BERDIRI') ?? 0);
                            $lama_usaha  = $tahun_raw > 1900 ? max(0, 2026 - $tahun_raw) : 0;

                            // Kepemilikan tempat
                            $tempat_raw  = strtolower($get($row, 'KODE STATUS TEMPAT USAHA') ?? '');
                            $kepemilikan = $map_tempat[$tempat_raw] ?? 0;

                            // Perkembangan usaha
                            $perk_raw  = strtolower($get($row, 'KODE PERKEMBANGAN USAHA') ?? '');
                            $kebutuhan = $map_perk[$perk_raw] ?? 2;

                            // Jenis kelamin
                            $jk_raw = strtoupper($get($row, 'L/P') ?? '');
                            $jk     = in_array($jk_raw, ['L','P']) ? $jk_raw : null;

                            // Disabilitas pengusaha
                            $dis_raw = strtolower($get($row, 'APAKAH PENGUSAHA PENYANDANG DISABILITAS (Ya/Tidak)') ?? 'tidak');
                            $disabilitas = in_array($dis_raw, ['ya','yes','1']) ? 'Ya' : 'Tidak';

                            // Tanggal lahir
                            $tgl_raw = $get($row, 'TANGGAL LAHIR');
                            $tgl_lahir = null;
                            if ($tgl_raw) {
                                if (is_numeric($tgl_raw)) {
                                    try { $tgl_lahir = XlsDate::excelToDateTimeObject((float)$tgl_raw)->format('Y-m-d'); }
                                    catch (Exception $e) {}
                                } else {
                                    $dt = date_create($tgl_raw);
                                    if ($dt) $tgl_lahir = date_format($dt, 'Y-m-d');
                                }
                            }

                            // Modal
                            $modal_s = $get($row, 'MODAL AWAL (SENDIRI)');
                            $modal_a = $get($row, 'MODAL AWAL (ASET)');
                            $modal_s = $modal_s ? (float)preg_replace('/[^0-9.]/', '', $modal_s) : null;
                            $modal_a = $modal_a ? (float)preg_replace('/[^0-9.]/', '', $modal_a) : null;

                            // Truncate kode fields agar tidak melebihi batas kolom
                            $trunc = fn(?string $v, int $max) => $v !== null ? substr($v, 0, $max) : null;

                            $rec = [
                                'nama_umkm'                   => $trunc($nama_umkm, 150),
                                'kode_kbli'                   => $trunc($get($row, 'KODE KBLI'), 20),
                                'kode_kecamatan'              => $trunc($get($row, 'KODE KECAMATAN'), 20),
                                'kelurahan'                   => $kelurahan,
                                'kode_kelurahan'              => $trunc($kel_raw, 50),
                                'jenis_usaha'                 => $get($row, 'KODE KBLI') ? 'KBLI-'.($get($row,'KODE KBLI')) : 'Usaha',
                                'alamat'                      => $get($row, 'ALAMAT USAHA') ?? '',
                                'kode_bentuk_usaha'           => $get($row, 'KODE BENTUK USAHA'),
                                'kode_tipe_usaha'             => $get($row, 'KODE TIPE USAHA'),
                                'nib'                         => $get($row, 'NIB'),
                                'pemilik'                     => $get($row, 'NAMA PENGUSAHA') ?? $nama_umkm,
                                'tanggal_lahir'               => $tgl_lahir,
                                'jenis_kelamin'               => $jk,
                                'disabilitas_pengusaha'       => $disabilitas,
                                'alamat_pengusaha'            => $get($row, 'ALAMAT PENGUSAHA'),
                                'kode_pendidikan'             => $get($row, 'KODE PENDIDIKAN'),
                                'jumlah_karyawan'             => (int)($get($row, 'TOTAL JUMLAH KARYAWAN') ?? 0),
                                'jumlah_karyawan_disabilitas' => (int)($get($row, 'TOTAL JUMLAH KARYAWAN DISABILITAS') ?? 0),
                                'modal_awal_sendiri'          => $modal_s,
                                'modal_awal_aset'             => $modal_a,
                                'omset_bulan'                 => $omset_bulan,
                                'omset_tahun'                 => $omset_tahun,
                                'lama_usaha'                  => $lama_usaha,
                                'tahun_berdiri'               => $tahun_raw,
                                'kepemilikan'                 => $kepemilikan,
                                'kebutuhan'                   => $kebutuhan,
                            ];

                            if ($aksi === 'preview') {
                                $preview[] = $rec;
                            } else {
                                try {
                                    $db->beginTransaction();
                                    $db->prepare(
                                        'INSERT INTO umkm (nama_umkm,kode_kbli,kode_kecamatan,kelurahan,kode_kelurahan,
                                          jenis_usaha,alamat,kode_bentuk_usaha,kode_tipe_usaha,nib,pemilik,
                                          tanggal_lahir,jenis_kelamin,disabilitas_pengusaha,alamat_pengusaha,
                                          kode_pendidikan,jumlah_karyawan,jumlah_karyawan_disabilitas,
                                          modal_awal_sendiri,modal_awal_aset,status)
                                         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,\'approved\')'
                                    )->execute([
                                        $rec['nama_umkm'],$rec['kode_kbli'],$rec['kode_kecamatan'],
                                        $rec['kelurahan'],$rec['kode_kelurahan'],$rec['jenis_usaha'],
                                        $rec['alamat'],$rec['kode_bentuk_usaha'],$rec['kode_tipe_usaha'],
                                        $rec['nib'],$rec['pemilik'],$rec['tanggal_lahir'],
                                        $rec['jenis_kelamin'],$rec['disabilitas_pengusaha'],
                                        $rec['alamat_pengusaha'],$rec['kode_pendidikan'],
                                        $rec['jumlah_karyawan'],$rec['jumlah_karyawan_disabilitas'],
                                        $rec['modal_awal_sendiri'],$rec['modal_awal_aset'],
                                    ]);
                                    $new_id = (int)$db->lastInsertId();
                                    $db->prepare(
                                        'INSERT INTO umkm_data (umkm_id,omset,lama_usaha,kepemilikan_tempat,kebutuhan_bantuan)
                                         VALUES (?,?,?,?,?)'
                                    )->execute([$new_id,$rec['omset_bulan'],$rec['lama_usaha'],$rec['kepemilikan'],$rec['kebutuhan']]);
                                    $db->commit();
                                    $imported++;
                                } catch (PDOException $e) {
                                    $db->rollBack();
                                    if (count($errors) < 50)
                                        $errors[] = 'Baris ' . ($ridx+2) . " ({$nama_umkm}): " . $e->getMessage();
                                }
                            }
                        }

                        if ($aksi === 'import') {
                            $msg = "Import selesai: {$imported} UMKM berhasil diimpor, {$skipped} baris dilewati dari total " . count($rows_data) . " baris data.";
                            if (!empty($errors)) $msg .= ' ' . count($errors) . ' baris gagal (lihat log error di bawah).';
                            $_SESSION['flash_success'] = $msg;
                            $_SESSION['import_skipped'] = array_slice($skipped_rows, 0, 20);
                            $_SESSION['import_errors']  = array_slice($errors, 0, 20);
                            header('Location: ' . base_url('admin/import_umkm.php')); exit;
                        }
                    }
                }
            } catch (Exception $e) {
                $errors[] = 'Gagal membaca file: ' . $e->getMessage();
            }
        }
    }
}

$kondisi_label = [1=>'Naik', 2=>'Tetap', 3=>'Turun'];
$page_title = 'Import Data UMKM';
require_once __DIR__ . '/../includes/header.php';
if (!empty($_SESSION['flash_success'])) {
    echo '<div class="alert alert-success">'.htmlspecialchars($_SESSION['flash_success']).'</div>';
    // Tampilkan detail skip/error setelah import
    if (!empty($_SESSION['import_skipped'])) {
        echo '<div class="alert alert-warning" style="font-size:.82rem;"><strong>Baris yang dilewati (contoh):</strong><ul style="margin:.4rem 0 0 1rem;">';
        foreach ($_SESSION['import_skipped'] as $s) echo '<li>'.htmlspecialchars($s).'</li>';
        echo '</ul></div>';
        unset($_SESSION['import_skipped']);
    }
    if (!empty($_SESSION['import_errors'])) {
        echo '<div class="alert alert-danger" style="font-size:.82rem;"><strong>Baris yang gagal diimpor:</strong><ul style="margin:.4rem 0 0 1rem;">';
        foreach ($_SESSION['import_errors'] as $e) echo '<li>'.htmlspecialchars($e).'</li>';
        echo '</ul></div>';
        unset($_SESSION['import_errors']);
    }
    unset($_SESSION['flash_success']);
}
?>

<div class="page-header">
    <h1>Import Data UMKM dari Excel</h1>
    <p>Upload file .xlsx atau .xls dari data mentah pemerintah. Semua data yang diimpor otomatis berstatus <strong>approved</strong>.</p>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger">
    <strong>Terjadi kesalahan:</strong>
    <ul style="margin:.5rem 0 0 1rem;">
        <?php foreach ($errors as $err): ?><li><?= htmlspecialchars($err) ?></li><?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;align-items:start;">

    <!-- Form upload -->
    <div>
        <div class="card mb-3">
            <div class="card-header"><h2>Upload File</h2></div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label class="form-label">Pilih File <span class="req">*</span></label>
                        <input type="file" name="file_excel" class="form-control" accept=".xlsx,.xls,.csv" required>
                        <div class="form-hint">Format: .xlsx, .xls. Baris pertama harus berisi nama kolom.</div>
                    </div>
                    <div style="display:flex;gap:.75rem;flex-wrap:wrap;">
                        <button type="submit" name="aksi_import" value="preview" class="btn btn-outline">Preview Data</button>
                        <?php if (!empty($preview)): ?>
                        <button type="submit" name="aksi_import" value="import" class="btn btn-primary"
                                onclick="return confirm('Import <?= count($preview) ?> data UMKM ke database?')">
                            Import <?= count($preview) ?> Data
                        </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Reset data dummy -->
        <div class="card" style="border-left:4px solid var(--clr-danger);">
            <div class="card-header"><h2 style="color:var(--clr-danger);">Reset Data UMKM</h2></div>
            <div class="card-body">
                <p style="font-size:.85rem;color:var(--clr-ink-muted);margin-bottom:1rem;">
                    Hapus semua data UMKM (termasuk analisis, bantuan) sebelum import data riil.
                    Aksi ini <strong>tidak dapat dibatalkan</strong>.
                </p>
                <form method="POST" onsubmit="return confirm('PERHATIAN: Semua data UMKM, analisis, bantuan akan dihapus permanen. Lanjutkan?');">
                    <input type="hidden" name="aksi_import" value="reset">
                    <button type="submit" class="btn btn-danger">Hapus Semua Data UMKM</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Kolom yang diharapkan -->
    <div class="card">
        <div class="card-header"><h2>Format Kolom Excel</h2></div>
        <div class="card-body" style="padding:1rem;">
            <table style="width:100%;font-size:.78rem;border-collapse:collapse;">
                <thead><tr style="background:var(--clr-bg);">
                    <th style="padding:.4rem .6rem;text-align:left;">Nama Kolom</th>
                    <th style="padding:.4rem .6rem;text-align:left;">Keterangan</th>
                </tr></thead>
                <tbody>
                <?php
                $cols = [
                    ['NAMA UKM','Wajib — nama usaha'],
                    ['NAMA PENGUSAHA','Wajib — nama pemilik'],
                    ['TAHUN BERDIRI','Untuk hitung lama usaha (C2)'],
                    ['OMSET PER TAHUN','Dibagi 12 otomatis -> omset/bln (C1)'],
                    ['KODE STATUS TEMPAT USAHA','1=Milik, 2=Sewa (C3)'],
                    ['KODE PERKEMBANGAN USAHA','1=Naik, 2=Tetap, 3=Turun (C4)'],
                    ['ALAMAT USAHA','Alamat tempat usaha'],
                    ['KODE KELURAHAN','Nama/kode kelurahan'],
                    ['KODE KECAMATAN','Opsional'],
                    ['KODE KBLI','Opsional — kode lapangan usaha'],
                    ['KODE BENTUK USAHA','Opsional'],
                    ['KODE TIPE USAHA','Opsional'],
                    ['NIB','Nomor Induk Berusaha'],
                    ['TANGGAL LAHIR','Format DD/MM/YYYY atau serial Excel'],
                    ['L/P','L atau P'],
                    ['APAKAH PENGUSAHA PENYANDANG DISABILITAS (Ya/Tidak)','Ya atau Tidak'],
                    ['ALAMAT PENGUSAHA','Alamat tempat tinggal'],
                    ['KODE PENDIDIKAN','Opsional'],
                    ['TOTAL JUMLAH KARYAWAN','Opsional'],
                    ['TOTAL JUMLAH KARYAWAN DISABILITAS','Opsional'],
                    ['MODAL AWAL (SENDIRI)','Opsional'],
                    ['MODAL AWAL (ASET)','Opsional'],
                ];
                foreach ($cols as [$k,$v]):
                ?>
                <tr style="border-bottom:1px solid var(--clr-border);">
                    <td style="padding:.35rem .6rem;"><code style="font-size:.72rem;"><?= htmlspecialchars($k) ?></code></td>
                    <td style="padding:.35rem .6rem;color:var(--clr-ink-muted);"><?= htmlspecialchars($v) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Preview tabel -->
<?php if (!empty($preview)): ?>
<div class="card" style="margin-top:1.5rem;">
    <div class="card-header">
        <h2>Preview (<?= count($preview) ?> baris pertama)</h2>
        <span style="font-size:.8rem;color:var(--clr-ink-muted);">Periksa data sebelum klik Import</span>
    </div>
    <div class="table-wrap">
        <table style="font-size:.8rem;">
            <thead>
                <tr>
                    <th>#</th><th>Nama Usaha</th><th>Pemilik</th><th>Kelurahan</th>
                    <th>Omset/Bln</th><th>Omset/Thn</th><th>Lama</th>
                    <th>Tempat</th><th>Kondisi</th><th>NIB</th><th>Karyawan</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($preview as $i => $r): ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td><strong><?= htmlspecialchars($r['nama_umkm']) ?></strong></td>
                <td><?= htmlspecialchars($r['pemilik']) ?></td>
                <td><?= htmlspecialchars($r['kelurahan']) ?></td>
                <td>Rp <?= number_format($r['omset_bulan'],0,',','.') ?></td>
                <td style="color:var(--clr-ink-muted);font-size:.72rem;">Rp <?= number_format($r['omset_tahun'],0,',','.') ?></td>
                <td><?= $r['lama_usaha'] ?> th</td>
                <td><?= $r['kepemilikan'] ? 'Milik' : 'Sewa' ?></td>
                <td><span class="badge badge-<?= $r['kebutuhan']==3?'rejected':($r['kebutuhan']==2?'pending':'approved') ?>"><?= $kondisi_label[$r['kebutuhan']] ?></span></td>
                <td style="font-size:.72rem;"><?= htmlspecialchars($r['nib'] ?? '-') ?></td>
                <td><?= $r['jumlah_karyawan'] ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>