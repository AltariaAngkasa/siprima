-- ============================================================
-- migrate_kolom_baru.sql
-- Jalankan di phpMyAdmin pada database siprima
-- Menambah kolom baru ke tabel umkm sesuai data pemerintah
-- ============================================================

USE siprima;

-- 1. Tambah kolom baru ke tabel umkm
ALTER TABLE umkm
    ADD COLUMN kode_kbli          VARCHAR(20)  NULL AFTER nama_umkm,
    ADD COLUMN nib                VARCHAR(30)  NULL AFTER kode_kbli,
    ADD COLUMN kode_kecamatan     VARCHAR(20)  NULL AFTER kelurahan,
    ADD COLUMN kode_kelurahan     VARCHAR(100) NULL AFTER kode_kecamatan,
    ADD COLUMN kode_bentuk_usaha  VARCHAR(10)  NULL COMMENT '1=Perseorangan, 2=CV, dll',
    ADD COLUMN kode_tipe_usaha    VARCHAR(10)  NULL COMMENT '1=Mikro, 2=Kecil, 3=Menengah',
    ADD COLUMN tanggal_lahir      DATE         NULL,
    ADD COLUMN jenis_kelamin      ENUM('L','P') NULL,
    ADD COLUMN disabilitas_pengusaha ENUM('Ya','Tidak') NULL DEFAULT 'Tidak',
    ADD COLUMN alamat_pengusaha   TEXT         NULL,
    ADD COLUMN kode_pendidikan    VARCHAR(5)   NULL COMMENT '1=SD,2=SMP,3=SMA,4=D3,5=S1,6=S2+',
    ADD COLUMN modal_awal_sendiri DOUBLE       NULL,
    ADD COLUMN modal_awal_aset   DOUBLE       NULL,
    ADD COLUMN jumlah_karyawan    INT          NULL DEFAULT 0,
    ADD COLUMN jumlah_karyawan_disabilitas INT NULL DEFAULT 0;

-- 2. Ubah omset di umkm_data menjadi per bulan (data lama sudah per bulan, tidak perlu diubah)
-- Catatan: import Excel akan membagi omset_per_tahun / 12 sebelum disimpan

-- 3. Hapus semua data dummy (seed) — HATI-HATI: ini menghapus semua data UMKM
-- Jalankan hanya jika ingin reset data
-- SET FOREIGN_KEY_CHECKS = 0;
-- TRUNCATE TABLE hasil_topsis;
-- TRUNCATE TABLE hasil_clustering;
-- TRUNCATE TABLE metrik_analisis;
-- TRUNCATE TABLE umkm_data;
-- TRUNCATE TABLE bantuan;
-- TRUNCATE TABLE umkm;
-- DELETE FROM users WHERE role = 'pelaku';
-- SET FOREIGN_KEY_CHECKS = 1;