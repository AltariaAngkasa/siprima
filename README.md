# SIPRIMA
## Sistem Prioritas Penerima Bantuan UMKM
### Kecamatan Kemang, Kabupaten Bogor

Sistem Penunjang Keputusan (SPK) berbasis web menggunakan metode hybrid **SOM → TOPSIS**.
Dibangun dengan PHP native 8.x + MySQL, tanpa framework.

---

## Persyaratan Sistem

| Komponen | Versi Minimum |
|---|---|
| PHP | 8.0 |
| MySQL | 5.7 / MariaDB 10.4 |
| Python | 3.8 |
| Web Server | Apache (XAMPP/Laragon) |

### Library Python yang dibutuhkan
```
pip install minisom scikit-learn mysql-connector-python numpy
```

---

## Cara Setup

### 1. Clone / Salin Proyek
Salin folder `siprima/` ke `htdocs/` (XAMPP) atau `www/` (Laragon):
```
C:\xampp\htdocs\siprima\
```
atau
```
C:\laragon\www\siprima\
```

### 2. Import Database
Buka phpMyAdmin atau MySQL client, lalu jalankan:
```sql
source /path/to/siprima/database.sql
```
Atau impor file `database.sql` melalui tab **Import** di phpMyAdmin.

### 3. Konfigurasi Koneksi
Edit file `config/koneksi.php` sesuai lingkungan lokal:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'siprima');
define('DB_USER', 'root');
define('DB_PASS', '');        // isi password MySQL bila ada
```

### 4. Install Library Python
Buka terminal/command prompt:
```
pip install minisom scikit-learn mysql-connector-python numpy
```

### 5. Jalankan
Akses di browser: `http://localhost/siprima/`

---

## Kredensial Demo

| Email | Password | Role |
|---|---|---|
| admin@siprima.id | password | Admin |
| pemkab@siprima.id | password | Pemerintah |
| pelaku@siprima.id | password | Pelaku Usaha |

> **Catatan:** Ganti password setelah setup production dengan query:
> ```sql
> UPDATE users SET password = '$2y$12$...' WHERE email = 'admin@siprima.id';
> ```
> Hash dibuat dengan `password_hash('PasswordBaru', PASSWORD_BCRYPT)`

---

## Alur Penggunaan

```
Guest → Peta (data agregat)
  ↓
Pelaku → Daftar UMKM → Submit (status: pending)
  ↓
Admin → Verifikasi → Terima/Tolak
  ↓
Admin → Proses Analisis → SOM + TOPSIS → Simpan hasil
  ↓
Pemerintah → Laporan → Peta → Segmentasi → Ekspor CSV
```

---

## Penjelasan Pipeline SOM → TOPSIS

### 1. Preprocessing
- **Validasi**: Hapus baris dengan omset ≤ 0 atau kode kondisi tidak valid (harus 1/2/3)
- **Log-transform C1**: `omset_log = log(1 + omset)` — mengatasi distribusi omset yang sangat skewed
- **Min-Max normalisasi**: Semua fitur dinormalisasi ke rentang [0, 1]

### 2. SOM (Self-Organizing Map)
- Grid **5×5** = 25 neuron
- Input: 4 fitur (C1–C4 yang sudah dinormalisasi)
- Neighbourhood function: **Gaussian**, σ = 1.5
- Learning rate: 0.5
- Iterasi: max(1000, 10 × jumlah data)
- Algoritma: competitive learning (MiniSom)

### 3. Two-Level Clustering
- **KMeans(k=3)** dijalankan pada **codebook** (bobot 25 neuron, bukan data asli)
- Tiap data point → cari BMU (Best Matching Unit) → ambil cluster BMU-nya
- Label segmen ditentukan dari **rata-rata omset log** tiap cluster:
  - Omset terkecil → **Mikro** (prioritas bantuan tertinggi)
  - Omset tengah → **Kecil**
  - Omset terbesar → **Menengah**

### 4. Evaluasi SOM
| Metrik | Interpretasi |
|---|---|
| **Silhouette Index** | Mendekati 1 = cluster terdefinisi baik |
| **Davies-Bouldin Index** | Mendekati 0 = pemisahan cluster lebih baik |
| **Quantization Error** | Kecil = representasi SOM lebih akurat |

### 5. TOPSIS (per segmen)

Kriteria yang digunakan:

| Kode | Nama | Bobot | Tipe |
|---|---|---|---|
| C1 | Omset Usaha/Bulan | 0.2143 | Cost |
| C2 | Lama Usaha | 0.2857 | Cost |
| C3 | Kepemilikan Tempat | 0.1429 | Cost |
| C4 | Kebutuhan Bantuan | 0.3571 | Benefit |

> **Cost**: nilai kecil = lebih prioritas  
> **Benefit**: nilai besar = lebih prioritas

**Langkah TOPSIS:**
1. Normalisasi vektor: `R[i][j] = X[i][j] / √(Σ X[i][j]²)`
2. Matriks terbobot: `V[i][j] = W[j] × R[i][j]`
3. Solusi ideal: A⁺ (min cost / max benefit), A⁻ (max cost / min benefit)
4. Jarak Euclidean: `D⁺[i] = √(Σ(V[i][j] - A⁺[j])²)`, idem D⁻
5. Skor Vi: `Vi = D⁻ / (D⁺ + D⁻)`
6. Ranking menurun berdasarkan Vi

---

## Struktur File

```
siprima/
├── config/
│   └── koneksi.php          # Koneksi PDO ke MySQL
├── includes/
│   ├── auth.php             # Cek session & role
│   ├── header.php           # Navigasi + pembuka HTML
│   └── footer.php           # Penutup HTML
├── assets/
│   ├── style.css            # Seluruh styling
│   └── app.js               # Interaksi peta & toast
├── lib/
│   └── topsis.php           # Fungsi TOPSIS PHP
├── python/
│   └── som_pipeline.py      # Pipeline SOM+KMeans (Python)
├── admin/
│   ├── dashboard.php        # Dashboard ringkasan
│   ├── verifikasi.php       # Antrian pending
│   ├── data_umkm.php        # CRUD data UMKM
│   └── proses_analisis.php  # Jalankan SOM+TOPSIS
├── pemerintah/
│   ├── laporan.php          # Ranking Vi per segmen
│   ├── peta.php             # Peta + detail prioritas
│   └── segmentasi.php       # Komposisi segmen + kebijakan
├── database.sql             # Skema + seed data
├── index.php                # Landing page + peta
├── login.php                # Form login multi-role
├── logout.php               # Hancurkan session
├── daftar_umkm.php          # Formulir pendaftaran
├── proses_daftar.php        # Simpan ke pending
└── README.md                # File ini
```

---

## Keamanan yang Diterapkan

- **SQL Injection**: Semua query menggunakan PDO prepared statements
- **Password**: Disimpan dengan `password_hash()` bcrypt, diverifikasi `password_verify()`
- **XSS**: Semua output user di-escape dengan `htmlspecialchars()`
- **Session**: Cek role di setiap halaman terproteksi, `session_regenerate_id()` setelah login
- **Akses kontrol**: Guest tidak dapat melihat ranking/prioritas dalam kondisi apapun
- **Riwayat**: Hasil analisis tidak ditimpa — setiap run memiliki UUID unik (`run_id`)

---

## Troubleshooting

**Koneksi database gagal**
→ Pastikan MySQL berjalan dan kredensial di `config/koneksi.php` benar.

**Python tidak ditemukan saat analisis**
→ Pastikan Python 3 ada di PATH. Coba jalankan `python --version` atau `python3 --version` di terminal.

**Library Python tidak terinstall**
→ Jalankan: `pip install minisom scikit-learn mysql-connector-python numpy`

**shell_exec() disabled**
→ Edit `php.ini`, hapus `shell_exec` dari daftar `disable_functions`, restart Apache.

**Data tidak cukup untuk analisis**
→ Dibutuhkan minimal 6 UMKM dengan status `approved`. Verifikasi data di menu Verifikasi.
