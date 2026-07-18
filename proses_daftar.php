<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/auth.php';
siprima_session_start();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: '.base_url('daftar_umkm.php')); exit; }

$f   = fn($k) => trim($_POST[$k] ?? '');
$kelurahan_valid = ['Tegal','Kemang','Pabuaran','Semplak Barat','Jampang','Parakanjaya','Pondok Udik','Bojong','Atang Senjaya'];

// Akun
$nama_pemilik = $f('nama_pemilik');
$email        = $f('email');
$password     = $_POST['password']            ?? '';
$pw_konfirm   = $_POST['password_konfirmasi'] ?? '';
// Identitas pengusaha
$tgl_lahir    = $f('tanggal_lahir') ?: null;
$jk           = in_array($f('jenis_kelamin'),['L','P']) ? $f('jenis_kelamin') : null;
$disabilitas  = in_array($f('disabilitas_pengusaha'),['Ya','Tidak']) ? $f('disabilitas_pengusaha') : 'Tidak';
$alamat_p     = $f('alamat_pengusaha') ?: null;
$kode_pend    = $f('kode_pendidikan') ?: null;
// Identitas usaha
$nama_umkm    = $f('nama_umkm');
$nib          = $f('nib') ?: null;
$kelurahan    = $f('kelurahan');
$jenis_usaha  = $f('jenis_usaha');
$alamat       = $f('alamat');
$kode_bentuk  = $f('kode_bentuk_usaha') ?: null;
$kode_tipe    = $f('kode_tipe_usaha') ?: null;
// Karyawan & modal
$jml_kar      = (int)($_POST['jumlah_karyawan'] ?? 0);
$jml_dis      = (int)($_POST['jumlah_karyawan_disabilitas'] ?? 0);
$modal_s      = $_POST['modal_awal_sendiri'] !== '' ? (float)$_POST['modal_awal_sendiri'] : null;
$modal_a      = $_POST['modal_awal_aset']    !== '' ? (float)$_POST['modal_awal_aset']    : null;
// Kriteria
$omset_raw    = trim($_POST['omset'] ?? '');
$tahun        = (int)($_POST['tahun_berdiri'] ?? 0);
$kepemilikan  = $_POST['kepemilikan_tempat'] ?? '';
$kebutuhan    = $_POST['kebutuhan_bantuan']  ?? '';

$errors = [];
if (!$nama_pemilik)                                  $errors[] = 'Nama lengkap wajib diisi.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL))       $errors[] = 'Format email tidak valid.';
if (strlen($password) < 8)                           $errors[] = 'Password minimal 8 karakter.';
if ($password !== $pw_konfirm)                        $errors[] = 'Konfirmasi password tidak cocok.';
if (!$tgl_lahir)                                     $errors[] = 'Tanggal lahir wajib diisi.';
if (!$jk)                                            $errors[] = 'Jenis kelamin wajib dipilih.';
if (!$alamat_p)                                      $errors[] = 'Alamat tempat tinggal wajib diisi.';
if (!$kode_pend)                                     $errors[] = 'Pendidikan terakhir wajib dipilih.';
if (!$nama_umkm)                                     $errors[] = 'Nama usaha wajib diisi.';
if (!in_array($kelurahan, $kelurahan_valid, true))   $errors[] = 'Pilih kelurahan yang valid.';
if (!$jenis_usaha)                                   $errors[] = 'Jenis usaha wajib diisi.';
if (!$alamat)                                        $errors[] = 'Alamat usaha wajib diisi.';
if (!is_numeric($omset_raw) || (float)$omset_raw<=0) $errors[] = 'Omset harus berupa angka lebih dari 0.';
if ($tahun < 1900 || $tahun > 2026)                  $errors[] = 'Tahun berdiri tidak valid.';
if (!in_array($kepemilikan, ['0','1'], true))        $errors[] = 'Status tempat usaha wajib dipilih.';
if (!in_array($kebutuhan,   ['1','2','3'], true))    $errors[] = 'Kondisi usaha wajib dipilih.';

if ($errors) {
    $_SESSION['flash_error'] = implode(' ', $errors);
    header('Location: '.base_url('daftar_umkm.php')); exit;
}

$db = getDB();
$cek = $db->prepare('SELECT id FROM users WHERE email=? LIMIT 1');
$cek->execute([$email]);
if ($cek->fetch()) {
    $_SESSION['flash_error'] = 'Email sudah terdaftar. Gunakan email lain atau masuk ke akun yang ada.';
    header('Location: '.base_url('daftar_umkm.php')); exit;
}

$omset      = (float)$omset_raw;
$lama_usaha = max(0, 2026 - $tahun);
$kep        = (int)$kepemilikan;
$keb        = (int)$kebutuhan;
$hash       = password_hash($password, PASSWORD_BCRYPT);

try {
    $db->beginTransaction();
    // 1. Buat akun
    $db->prepare('INSERT INTO users (nama,email,password,role) VALUES (?,?,?,?)')->execute([$nama_pemilik,$email,$hash,'pelaku']);
    $user_id = (int)$db->lastInsertId();
    // 2. Simpan UMKM
    $db->prepare("INSERT INTO umkm (user_id,nama_umkm,kode_bentuk_usaha,kode_tipe_usaha,nib,kelurahan,jenis_usaha,alamat,pemilik,tanggal_lahir,jenis_kelamin,disabilitas_pengusaha,alamat_pengusaha,kode_pendidikan,jumlah_karyawan,jumlah_karyawan_disabilitas,modal_awal_sendiri,modal_awal_aset,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'pending')")->execute([$user_id,$nama_umkm,$kode_bentuk,$kode_tipe,$nib,$kelurahan,$jenis_usaha,$alamat,$nama_pemilik,$tgl_lahir,$jk,$disabilitas,$alamat_p,$kode_pend,$jml_kar,$jml_dis,$modal_s,$modal_a]);
    $umkm_id = (int)$db->lastInsertId();
    // 3. Simpan kriteria
    $db->prepare('INSERT INTO umkm_data (umkm_id,omset,lama_usaha,kepemilikan_tempat,kebutuhan_bantuan) VALUES (?,?,?,?,?)')->execute([$umkm_id,$omset,$lama_usaha,$kep,$keb]);
    $db->commit();
    // Login otomatis
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user_id;
    $_SESSION['nama']    = $nama_pemilik;
    $_SESSION['email']   = $email;
    $_SESSION['role']    = 'pelaku';
    $_SESSION['flash_success'] = 'Pendaftaran berhasil! Data usaha Anda sedang menunggu verifikasi admin.';
    header('Location: '.base_url('pelaku/dashboard.php')); exit;
} catch (PDOException $e) {
    $db->rollBack();
    error_log('[SIPRIMA] proses_daftar: '.$e->getMessage());
    $_SESSION['flash_error'] = 'Terjadi kesalahan sistem. Silakan coba lagi.';
    header('Location: '.base_url('daftar_umkm.php')); exit;
}
