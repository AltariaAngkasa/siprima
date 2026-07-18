-- migrate_tambahan.sql
-- Jalankan file ini di database siprima yang sudah ada
-- untuk menambahkan fitur akun pelaku, bantuan, dan pesan

USE siprima;

-- 1. Tambah kolom user_id ke tabel umkm (relasi ke akun pelaku)
ALTER TABLE umkm ADD COLUMN IF NOT EXISTS user_id INT NULL AFTER id;
ALTER TABLE umkm ADD CONSTRAINT fk_umkm_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;

-- 2. Tabel riwayat bantuan
CREATE TABLE IF NOT EXISTS bantuan (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    umkm_id       INT          NOT NULL,
    jenis_bantuan VARCHAR(150) NOT NULL,
    nominal       DOUBLE       NULL,
    keterangan    TEXT         NULL,
    tanggal       DATE         NOT NULL,
    diberikan_oleh INT         NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (umkm_id) REFERENCES umkm(id) ON DELETE CASCADE,
    FOREIGN KEY (diberikan_oleh) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Tabel pesan / chat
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
