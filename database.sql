-- ============================================================
-- SIPRIMA - Sistem Prioritas Penerima Bantuan UMKM
-- Kecamatan Kemang, Kabupaten Bogor
-- Skema Database + Seed Data
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS  if0_42432147_siprima CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE siprima;

-- ------------------------------------------------------------
-- Tabel: users
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    nama       VARCHAR(100)  NOT NULL,
    email      VARCHAR(100)  NOT NULL UNIQUE,
    password   VARCHAR(255)  NOT NULL,
    role       ENUM('admin','pemerintah','pelaku') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabel: umkm
-- Data identitas UMKM lengkap sesuai format data pemerintah
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS umkm (
    id                           INT AUTO_INCREMENT PRIMARY KEY,
    user_id                      INT          NULL,
    -- Identitas Usaha
    nama_umkm                    VARCHAR(150) NOT NULL,
    kode_kbli                    VARCHAR(20)  NULL  COMMENT 'Kode Klasifikasi Baku Lapangan Usaha',
    kode_kecamatan               VARCHAR(10)  NULL,
    kelurahan                    VARCHAR(60)  NOT NULL,
    kode_kelurahan               VARCHAR(10)  NULL,
    jenis_usaha                  VARCHAR(100) NOT NULL COMMENT 'Nama/deskripsi jenis usaha',
    alamat                       TEXT         NOT NULL COMMENT 'Alamat usaha',
    kode_bentuk_usaha            VARCHAR(10)  NULL  COMMENT '1=Perseorangan,2=CV,3=PT,dll',
    kode_tipe_usaha              VARCHAR(10)  NULL  COMMENT '1=Mikro,2=Kecil,3=Menengah',
    nib                          VARCHAR(30)  NULL  COMMENT 'Nomor Induk Berusaha',
    -- Identitas Pengusaha
    pemilik                      VARCHAR(100) NOT NULL COMMENT 'Nama pengusaha',
    tanggal_lahir                DATE         NULL,
    jenis_kelamin                ENUM('L','P') NULL,
    disabilitas_pengusaha        ENUM('Ya','Tidak') NULL DEFAULT 'Tidak',
    alamat_pengusaha             TEXT         NULL,
    kode_pendidikan              VARCHAR(5)   NULL  COMMENT '1=SD,2=SMP,3=SMA,4=D3,5=S1,6=S2+',
    -- Ketenagakerjaan
    jumlah_karyawan              INT          NULL DEFAULT 0,
    jumlah_karyawan_disabilitas  INT          NULL DEFAULT 0,
    -- Modal
    modal_awal_sendiri           DOUBLE       NULL,
    modal_awal_aset              DOUBLE       NULL,
    -- Status & metadata
    status                       ENUM('pending','approved','rejected') DEFAULT 'pending',
    created_at                   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabel: umkm_data
-- Data kuantitatif UMKM sebagai input 4 kriteria TOPSIS
-- omset              = omset per bulan (Rp)          — C1
-- lama_usaha         = usia usaha dalam tahun         — C2
-- kepemilikan_tempat = 1=Milik Sendiri, 0=Sewa        — C3
-- kebutuhan_bantuan  = 3=Turun, 2=Tetap, 1=Naik       — C4
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS umkm_data (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    umkm_id            INT     NOT NULL,
    omset              DOUBLE  NOT NULL COMMENT 'Omset per bulan (Rp)',
    lama_usaha         INT     NOT NULL COMMENT 'Lama usaha dalam tahun',
    kepemilikan_tempat TINYINT NOT NULL COMMENT '1=Milik Sendiri, 0=Sewa',
    kebutuhan_bantuan  TINYINT NOT NULL COMMENT '3=Turun, 2=Tetap, 1=Naik',
    FOREIGN KEY (umkm_id) REFERENCES umkm(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabel: kriteria
-- Definisi 4 kriteria TOPSIS (bobot & tipe sudah ditetapkan, jangan diubah)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS kriteria (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    kode          VARCHAR(5)  NOT NULL,
    nama_kriteria VARCHAR(80) NOT NULL,
    bobot         DOUBLE      NOT NULL,
    tipe          ENUM('benefit','cost') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabel: hasil_clustering
-- Output SOM+KMeans: cluster (0/1/2) dan label segmen
-- Riwayat disimpan (tidak ditimpa); gunakan created_at terbaru
-- run_id = UUID per sesi analisis
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS hasil_clustering (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    umkm_id    INT         NOT NULL,
    cluster    INT         NOT NULL COMMENT '0, 1, atau 2',
    label      VARCHAR(20) NOT NULL COMMENT 'Mikro/Kecil/Menengah',
    run_id     VARCHAR(36) NULL    COMMENT 'UUID sesi analisis',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (umkm_id) REFERENCES umkm(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabel: hasil_topsis
-- Output TOPSIS per segmen: skor Vi dan ranking
-- run_id sama dengan hasil_clustering sesi yang sama
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS hasil_topsis (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    umkm_id    INT    NOT NULL,
    skor_vi    DOUBLE NOT NULL COMMENT 'Skor kedekatan relatif 0-1',
    ranking    INT    NOT NULL COMMENT 'Peringkat dalam segmen',
    run_id     VARCHAR(36) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (umkm_id) REFERENCES umkm(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabel: metrik_analisis
-- Metrik evaluasi SOM per run (Silhouette, DBI, QE)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS metrik_analisis (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    run_id             VARCHAR(36) NOT NULL,
    silhouette         DOUBLE NULL,
    davies_bouldin     DOUBLE NULL,
    quantization_error DOUBLE NULL,
    jumlah_umkm        INT    NULL,
    created_at         TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabel: bantuan
-- Riwayat bantuan yang diberikan kepada UMKM
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS bantuan (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    umkm_id       INT          NOT NULL,
    jenis_bantuan VARCHAR(150) NOT NULL COMMENT 'cth: Modal Usaha, Peralatan, Pelatihan',
    nominal       DOUBLE       NULL     COMMENT 'Nilai bantuan dalam Rp (NULL jika non-uang)',
    keterangan    TEXT         NULL,
    tanggal       DATE         NOT NULL,
    diberikan_oleh INT         NULL     COMMENT 'user_id admin yang mencatat',
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (umkm_id) REFERENCES umkm(id) ON DELETE CASCADE,
    FOREIGN KEY (diberikan_oleh) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabel: pesan
-- Chat antara pelaku UMKM dan admin
-- is_read: 0=belum dibaca, 1=sudah dibaca
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pesan (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    dari_user_id INT  NOT NULL,
    ke_user_id   INT  NOT NULL,
    isi          TEXT NOT NULL,
    is_read      TINYINT DEFAULT 0,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (dari_user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (ke_user_id)   REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_dari (dari_user_id),
    INDEX idx_ke   (ke_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Seed: 4 kriteria final (bobot & tipe tidak boleh diubah)
INSERT INTO kriteria (kode, nama_kriteria, bobot, tipe) VALUES
('C1', 'Omset Usaha (per bulan)',   0.2143, 'cost'),
('C2', 'Lama Usaha (tahun)',        0.2857, 'cost'),
('C3', 'Kepemilikan Tempat Usaha',  0.1429, 'cost'),
('C4', 'Kebutuhan Bantuan',         0.3571, 'benefit');

-- Seed: 3 user contoh
-- Semua akun menggunakan password: "password"
-- Hash dibuat dengan password_hash('password', PASSWORD_BCRYPT)
-- GANTI password ini setelah setup dengan query UPDATE users SET password=... 
INSERT INTO users (nama, email, password, role) VALUES
(
    'Administrator SIPRIMA',
    'admin@siprima.id',
    '$2y$10$p49A6q9AbApxHM2Hs7LVGuuZMmvKJqX9F9/N/i9rwpDh06oZI8jse',
    'admin'
),
(
    'Dinas Koperasi Kemang',
    'pemkab@siprima.id',
    '$2y$10$NXnHGFMXucNMGw7wfCViyOxvJynEIkDuV9h5MbP4Cw7a3GFqPFVwe',
    'pemerintah'
),
(
    'Budi Santoso',
    'pelaku@siprima.id',
    '$2y$10$Sgbe5pHl.akHzKP6NXDPF.DVcaC7oSped5LoHTVPUP2yBiL/5rAK6',
    'pelaku'
);

-- Seed: 29 UMKM contoh (approved) + 1 pending
INSERT INTO umkm (nama_umkm, pemilik, kelurahan, jenis_usaha, alamat, status) VALUES
('Warung Nasi Ibu Sri',     'Sri Wahyuni',    'Kemang',        'Kuliner',         'Jl. Raya Kemang No.12',        'approved'),
('Toko Sembako Maju',       'Ahmad Fauzi',    'Kemang',        'Perdagangan',     'Jl. Kemang Raya No.45',        'approved'),
('Bengkel Motor Jaya',      'Joko Susilo',    'Tegal',         'Otomotif',        'Jl. Tegal Utama No.3',         'approved'),
('Laundry Bersih',          'Dewi Rahayu',    'Tegal',         'Jasa',            'Jl. Tegal Selatan No.7',       'approved'),
('Konveksi Indah',          'Siti Nurhaliza', 'Pabuaran',      'Manufaktur',      'Jl. Pabuaran Indah No.2',      'approved'),
('Toko Bangunan Kuat',      'Hendra Wijaya',  'Pabuaran',      'Perdagangan',     'Jl. Pabuaran Raya No.18',      'approved'),
('Salon Cantik',            'Rina Melati',    'Semplak Barat', 'Jasa Kecantikan', 'Jl. Semplak Barat No.5',       'approved'),
('Warung Bakso Pak Min',    'Sukarmin',       'Semplak Barat', 'Kuliner',         'Jl. Semplak Indah No.9',       'approved'),
('Percetakan Cepat',        'Bambang Eko',    'Jampang',       'Jasa Percetakan', 'Jl. Jampang Raya No.22',       'approved'),
('Toko HP & Aksesoris',     'Yuli Astuti',    'Jampang',       'Elektronik',      'Jl. Jampang No.14',            'approved'),
('Budidaya Ikan Mas',       'Darto Suwito',   'Parakanjaya',   'Perikanan',       'Jl. Parakanjaya Dalam No.1',   'approved'),
('Kerajinan Bambu',         'Neni Suryani',   'Parakanjaya',   'Kerajinan',       'Jl. Parakanjaya No.8',         'approved'),
('Warung Kopi Pak Dede',    'Dede Kurniawan', 'Pondok Udik',   'Kuliner',         'Jl. Pondok Udik No.3',         'approved'),
('Ternak Ayam Kampung',     'Tatang Sobari',  'Pondok Udik',   'Peternakan',      'Jl. Pondok Udik Dalam No.6',   'approved'),
('Toko Pakaian Mode',       'Lina Marlina',   'Bojong',        'Fashion',         'Jl. Bojong Raya No.11',        'approved'),
('Jasa Fotografi',          'Rudi Hermawan',  'Bojong',        'Jasa Kreatif',    'Jl. Bojong No.4',              'approved'),
('Toko Kelontong Murah',    'Wati Sobariah',  'Atang Senjaya', 'Perdagangan',     'Jl. Atang Senjaya No.7',       'approved'),
('Kebun Sayur Organik',     'Asep Saepudin',  'Atang Senjaya', 'Pertanian',       'Jl. Atang Senjaya Dalam No.2', 'approved'),
('Warung Pecel Lele',       'Miswan',         'Kemang',        'Kuliner',         'Jl. Kemang Baru No.3',         'approved'),
('Jasa Jahit Pakaian',      'Sumiati',        'Tegal',         'Jasa Konveksi',   'Jl. Tegal Barat No.15',        'approved'),
('Apotek Sehat',            'dr. Hasan',      'Pabuaran',      'Kesehatan',       'Jl. Pabuaran Sehat No.1',      'approved'),
('Toko Buah Segar',         'Ujang Kosasih',  'Semplak Barat', 'Perdagangan',     'Jl. Semplak No.20',            'approved'),
('Bengkel Las',             'Agus Purnomo',   'Jampang',       'Manufaktur',      'Jl. Jampang Industri No.5',    'approved'),
('Minimarket Berkah',       'Haji Rohman',    'Parakanjaya',   'Perdagangan',     'Jl. Parakanjaya Utama No.3',   'approved'),
('Warung Nasi Padang',      'Arif Rahman',    'Pondok Udik',   'Kuliner',         'Jl. Pondok Udik No.12',        'approved'),
('Studio Musik Kreasi',     'Benny Santoso',  'Bojong',        'Jasa Kreatif',    'Jl. Bojong Seni No.1',         'approved'),
('Toko Sembako Lengkap',    'Sarwono',        'Atang Senjaya', 'Perdagangan',     'Jl. Atang Senjaya No.15',      'approved'),
('Catering Ibu Yayah',      'Yayah Rokayah',  'Kemang',        'Kuliner',         'Jl. Kemang Permai No.8',       'approved'),
('Budidaya Jamur Tiram',    'Wahyu Saputra',  'Tegal',         'Pertanian',       'Jl. Tegal Hijau No.6',         'approved'),
('Kios Pulsa & PPOB',       'Fitri Handayani','Pabuaran',      'Jasa Digital',    'Jl. Pabuaran No.33',           'pending');

-- Seed: umkm_data untuk 29 UMKM approved (id 1-29)
-- omset = per bulan (Rp), lama_usaha = tahun (2026 - tahun berdiri)
-- kepemilikan_tempat: 1=Milik Sendiri, 0=Sewa
-- kebutuhan_bantuan:  3=Turun(paling butuh bantuan), 2=Tetap, 1=Naik
INSERT INTO umkm_data (umkm_id, omset, lama_usaha, kepemilikan_tempat, kebutuhan_bantuan) VALUES
(1,   3500000,  8, 0, 2),
(2,   8000000, 12, 1, 1),
(3,   6000000, 15, 1, 2),
(4,   2000000,  4, 0, 3),
(5,   4500000,  7, 0, 2),
(6,  15000000, 20, 1, 1),
(7,   1800000,  3, 0, 3),
(8,   2500000,  5, 0, 3),
(9,   7000000, 10, 1, 2),
(10,  4000000,  6, 0, 2),
(11,  5000000,  9, 1, 2),
(12,  1500000,  4, 0, 3),
(13,  2200000,  6, 0, 3),
(14,  3000000,  8, 1, 2),
(15,  5500000,  7, 0, 1),
(16,  2800000,  3, 0, 3),
(17,  6500000, 11, 1, 1),
(18,  1200000,  2, 0, 3),
(19,  3200000,  5, 0, 2),
(20,  1600000,  3, 0, 3),
(21, 12000000, 18, 1, 1),
(22,  4200000,  6, 0, 2),
(23,  8500000, 14, 1, 1),
(24, 20000000, 22, 1, 1),
(25,  2700000,  4, 0, 3),
(26,  3800000,  5, 0, 2),
(27,  9000000, 13, 1, 1),
(28, 18000000, 16, 1, 1),
(29,  3100000,  6, 0, 3);