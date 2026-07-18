<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/auth.php';
siprima_session_start();
if (sudah_login() && get_role()==='pelaku') {
    header('Location: '.base_url('pelaku/dashboard.php')); exit;
}
$kelurahan_valid = ['Tegal','Kemang','Pabuaran','Semplak Barat','Jampang','Parakanjaya','Pondok Udik','Bojong','Atang Senjaya'];
$page_title = 'Daftar UMKM';
require_once __DIR__ . '/includes/header.php';
if (!empty($_SESSION['flash_success'])){echo '<div class="alert alert-success" data-auto-dismiss>'.htmlspecialchars($_SESSION['flash_success']).'</div>';unset($_SESSION['flash_success']);}
if (!empty($_SESSION['flash_error'])){echo '<div class="alert alert-danger" data-auto-dismiss>'.htmlspecialchars($_SESSION['flash_error']).'</div>';unset($_SESSION['flash_error']);}
?>
<div class="page-header">
    <h1>Daftarkan UMKM Anda</h1>
    <p>Isi formulir berikut untuk mendaftarkan usaha sekaligus membuat akun pelaku.</p>
</div>
<div class="card" style="max-width:860px;">
<div class="card-header"><h2>Formulir Pendaftaran</h2></div>
<div class="card-body">
<form method="POST" action="<?= BASE_URL ?>/proses_daftar.php" novalidate>

    <h3 style="font-size:.95rem;font-weight:700;color:var(--clr-primary);margin-bottom:1rem;padding-bottom:.5rem;border-bottom:1px solid var(--clr-border);">Akun Login</h3>
    <div class="form-grid">
        <div class="form-group"><label class="form-label" for="nama_pemilik">Nama Lengkap <span class="req">*</span></label>
            <input type="text" id="nama_pemilik" name="nama_pemilik" class="form-control" required maxlength="100" placeholder="Nama sesuai KTP"></div>
        <div class="form-group"><label class="form-label" for="email">Email <span class="req">*</span></label>
            <input type="email" id="email" name="email" class="form-control" required placeholder="email@contoh.com" autocomplete="email"></div>
    </div>
    <div class="form-grid">
        <div class="form-group"><label class="form-label" for="password">Password <span class="req">*</span></label>
            <input type="password" id="password" name="password" class="form-control" required minlength="8" placeholder="Minimal 8 karakter">
            <div id="pw-hint" style="font-size:.8rem;margin-top:.35rem;color:#856404;display:flex;align-items:center;gap:.35rem;">
                <span id="pw-hint-icon" style="font-size:1rem;">&#9888;</span>
                <span id="pw-hint-text">Password minimal 8 karakter</span>
            </div></div>
        <div class="form-group"><label class="form-label" for="password_konfirmasi">Konfirmasi Password <span class="req">*</span></label>
            <input type="password" id="password_konfirmasi" name="password_konfirmasi" class="form-control" required placeholder="Ulangi password">
            <div id="pw-match" style="font-size:.8rem;margin-top:.35rem;display:none;"></div></div>
    </div>

    <h3 style="font-size:.95rem;font-weight:700;color:var(--clr-primary);margin:1.5rem 0 1rem;padding-bottom:.5rem;border-bottom:1px solid var(--clr-border);">Identitas Pengusaha</h3>
    <div class="form-grid">
        <div class="form-group"><label class="form-label" for="tanggal_lahir">Tanggal Lahir <span class="req">*</span></label>
            <input type="date" id="tanggal_lahir" name="tanggal_lahir" class="form-control" required></div>
        <div class="form-group"><label class="form-label" for="jenis_kelamin">Jenis Kelamin <span class="req">*</span></label>
            <select id="jenis_kelamin" name="jenis_kelamin" class="form-control" required>
                <option value="">-- Pilih --</option>
                <option value="L">Laki-laki</option>
                <option value="P">Perempuan</option>
            </select></div>
    </div>
    <div class="form-grid">
        <div class="form-group"><label class="form-label" for="disabilitas">Penyandang Disabilitas <span class="req">*</span></label>
            <select id="disabilitas" name="disabilitas_pengusaha" class="form-control" required>
                <option value="Tidak">Tidak</option>
                <option value="Ya">Ya</option>
            </select></div>
        <div class="form-group"><label class="form-label" for="kode_pendidikan">Pendidikan Terakhir <span class="req">*</span></label>
            <select id="kode_pendidikan" name="kode_pendidikan" class="form-control" required>
                <option value="">-- Pilih --</option>
                <option value="1">SD</option>
                <option value="2">SMP</option>
                <option value="3">SMA/SMK</option>
                <option value="4">D3</option>
                <option value="5">S1</option>
                <option value="6">S2 / S3</option>
            </select></div>
    </div>
    <div class="form-group"><label class="form-label" for="alamat_pengusaha">Alamat Tempat Tinggal <span class="req">*</span></label>
        <textarea id="alamat_pengusaha" name="alamat_pengusaha" class="form-control" required placeholder="Alamat lengkap tempat tinggal"></textarea></div>

    <h3 style="font-size:.95rem;font-weight:700;color:var(--clr-primary);margin:1.5rem 0 1rem;padding-bottom:.5rem;border-bottom:1px solid var(--clr-border);">Identitas Usaha</h3>
    <div class="form-grid">
        <div class="form-group"><label class="form-label" for="nama_umkm">Nama Usaha <span class="req">*</span></label>
            <input type="text" id="nama_umkm" name="nama_umkm" class="form-control" required maxlength="150" placeholder="cth. Warung Nasi Bu Sari"></div>
        <div class="form-group"><label class="form-label" for="nib">NIB (Nomor Induk Berusaha)</label>
            <input type="text" id="nib" name="nib" class="form-control" maxlength="30" placeholder="Opsional"></div>
    </div>
    <div class="form-grid">
        <div class="form-group"><label class="form-label" for="kelurahan">Kelurahan <span class="req">*</span></label>
            <select id="kelurahan" name="kelurahan" class="form-control" required>
                <option value="">-- Pilih Kelurahan --</option>
                <?php foreach($kelurahan_valid as $kv): ?>
                <option value="<?= htmlspecialchars($kv) ?>"><?= htmlspecialchars($kv) ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="form-group"><label class="form-label" for="jenis_usaha">Jenis Usaha <span class="req">*</span></label>
            <input type="text" id="jenis_usaha" name="jenis_usaha" class="form-control" required maxlength="100" placeholder="cth. Kuliner, Perdagangan, Jasa"></div>
    </div>
    <div class="form-group"><label class="form-label" for="alamat">Alamat Usaha <span class="req">*</span></label>
        <textarea id="alamat" name="alamat" class="form-control" required placeholder="Alamat lengkap tempat usaha"></textarea></div>
    <div class="form-grid">
        <div class="form-group"><label class="form-label" for="kode_bentuk_usaha">Bentuk Usaha</label>
            <select id="kode_bentuk_usaha" name="kode_bentuk_usaha" class="form-control">
                <option value="">-- Pilih --</option>
                <option value="1">Perseorangan</option>
                <option value="2">CV</option>
                <option value="3">PT</option>
                <option value="4">Koperasi</option>
                <option value="5">Lainnya</option>
            </select></div>
        <div class="form-group"><label class="form-label" for="kode_tipe_usaha">Tipe Usaha</label>
            <select id="kode_tipe_usaha" name="kode_tipe_usaha" class="form-control">
                <option value="">-- Pilih --</option>
                <option value="1">Mikro</option>
                <option value="2">Kecil</option>
                <option value="3">Menengah</option>
            </select></div>
    </div>

    <h3 style="font-size:.95rem;font-weight:700;color:var(--clr-primary);margin:1.5rem 0 1rem;padding-bottom:.5rem;border-bottom:1px solid var(--clr-border);">Ketenagakerjaan & Modal</h3>
    <div class="form-grid">
        <div class="form-group"><label class="form-label" for="jumlah_karyawan">Jumlah Karyawan <span class="req">*</span></label>
            <input type="number" id="jumlah_karyawan" name="jumlah_karyawan" class="form-control" required min="0" value="0"></div>
        <div class="form-group"><label class="form-label" for="jumlah_karyawan_disabilitas">Karyawan Disabilitas</label>
            <input type="number" id="jumlah_karyawan_disabilitas" name="jumlah_karyawan_disabilitas" class="form-control" min="0" value="0"></div>
    </div>
    <div class="form-grid">
        <div class="form-group"><label class="form-label" for="modal_awal_sendiri">Modal Awal Sendiri (Rp)</label>
            <input type="number" id="modal_awal_sendiri" name="modal_awal_sendiri" class="form-control" min="0" placeholder="Opsional"></div>
        <div class="form-group"><label class="form-label" for="modal_awal_aset">Modal Awal Aset (Rp)</label>
            <input type="number" id="modal_awal_aset" name="modal_awal_aset" class="form-control" min="0" placeholder="Opsional"></div>
    </div>

    <h3 style="font-size:.95rem;font-weight:700;color:var(--clr-primary);margin:1.5rem 0 1rem;padding-bottom:.5rem;border-bottom:1px solid var(--clr-border);">Data Kriteria Penilaian</h3>
    <div class="form-grid">
        <div class="form-group"><label class="form-label" for="omset">Omset per Bulan (Rp) <span class="req">*</span></label>
            <input type="number" id="omset" name="omset" class="form-control" required min="1" placeholder="cth. 5000000">
            <span class="form-hint">Rata-rata omset per bulan dalam rupiah.</span></div>
        <div class="form-group"><label class="form-label" for="tahun_berdiri">Tahun Berdiri <span class="req">*</span></label>
            <input type="number" id="tahun_berdiri" name="tahun_berdiri" class="form-control" required min="1900" max="2026" placeholder="cth. 2018"></div>
    </div>
    <div class="form-grid">
        <div class="form-group"><label class="form-label" for="kepemilikan_tempat">Status Tempat Usaha <span class="req">*</span></label>
            <select id="kepemilikan_tempat" name="kepemilikan_tempat" class="form-control" required>
                <option value="">-- Pilih --</option>
                <option value="1">Milik Sendiri</option>
                <option value="0">Sewa</option>
            </select></div>
        <div class="form-group"><label class="form-label" for="kebutuhan_bantuan">Kondisi Usaha Saat Ini <span class="req">*</span></label>
            <select id="kebutuhan_bantuan" name="kebutuhan_bantuan" class="form-control" required>
                <option value="">-- Pilih --</option>
                <option value="3">Turun (omset/pelanggan berkurang)</option>
                <option value="2">Tetap (stabil)</option>
                <option value="1">Naik (sedang berkembang)</option>
            </select></div>
    </div>

    <div style="margin-top:1.5rem;display:flex;gap:1rem;flex-wrap:wrap;">
        <button type="submit" class="btn btn-primary btn-lg">Daftar Sekarang</button>
        <a href="<?= BASE_URL ?>/index.php" class="btn btn-outline">Batal</a>
    </div>
    <p style="margin-top:1rem;font-size:.85rem;color:var(--clr-ink-muted);">Sudah punya akun? <a href="<?= BASE_URL ?>/login.php">Masuk di sini</a></p>
</form>
</div></div>
<script>
const pwInput=document.getElementById('password');
const pwKonfirm=document.getElementById('password_konfirmasi');
const pwHint=document.getElementById('pw-hint');
const pwHintIcon=document.getElementById('pw-hint-icon');
const pwHintText=document.getElementById('pw-hint-text');
const pwMatch=document.getElementById('pw-match');
function cekPassword(){
    const len=pwInput.value.length;
    if(len===0){pwHint.style.color='#856404';pwHintIcon.innerHTML='&#9888;';pwHintText.textContent='Password minimal 8 karakter';pwHint.style.display='flex';}
    else if(len<8){pwHint.style.color='#c0392b';pwHintIcon.innerHTML='&#10005;';pwHintText.textContent='Password minimal 8 karakter ('+len+'/8)';pwHint.style.display='flex';}
    else{pwHint.style.color='#198754';pwHintIcon.innerHTML='&#10003;';pwHintText.textContent='Password sudah memenuhi syarat';pwHint.style.display='flex';clearTimeout(pwInput._t);pwInput._t=setTimeout(()=>{pwHint.style.transition='opacity .4s';pwHint.style.opacity='0';setTimeout(()=>{pwHint.style.display='none';pwHint.style.opacity='1';pwHint.style.transition='';},400);},1500);}
    cekKonfirmasi();
}
function cekKonfirmasi(){
    if(!pwKonfirm.value){pwMatch.style.display='none';return;}
    if(pwInput.value===pwKonfirm.value){pwMatch.style.display='flex';pwMatch.style.color='#198754';pwMatch.innerHTML='&#10003; Password cocok';}
    else{pwMatch.style.display='flex';pwMatch.style.color='#c0392b';pwMatch.innerHTML='&#10005; Password tidak cocok';}
}
pwInput.addEventListener('input',cekPassword);
pwKonfirm.addEventListener('input',cekKonfirmasi);
pwInput.addEventListener('focus',()=>{if(pwInput.value.length===0)pwHint.style.display='flex';});
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
