#!/usr/bin/env python3
"""
python/som_pipeline.py
======================
Pipeline SOM + KMeans untuk segmentasi UMKM.
Dipanggil dari PHP via shell_exec().

Alur:
  1. Baca data UMKM approved dari MySQL
  2. Preprocessing: validasi, log-transform C1, Min-Max normalisasi
  3. SOM 5x5 (MiniSom) - competitive learning, neighbourhood Gaussian
  4. Two-level clustering: KMeans(k=3) pada bobot neuron (codebook)
  5. Label segmen: Mikro/Kecil/Menengah berdasar rata-rata omset centroid
  6. Evaluasi: Silhouette Index, Davies-Bouldin Index, Quantization Error
  7. Tulis hasil ke tabel hasil_clustering & metrik_analisis di MySQL

KONFIGURASI PARAMETER (hasil tuning - lihat Bab V):
  - Grid          : 5x5 (25 neuron)  -> grid terkecil dgn Silhouette & DBI terbaik
  - Sigma         : 1.0              -> QE terkecil di antara konfigurasi terbaik
  - Learning rate : 0.5              -> QE terkecil di antara konfigurasi terbaik
  - Epoch         : 20               -> titik konvergensi QE (0.0356)

Dependensi:
  pip install minisom scikit-learn mysql-connector-python numpy

Argumen CLI:
  python som_pipeline.py <run_id> <db_host> <db_name> <db_user> <db_pass>
"""

import sys
import json
import logging

logging.basicConfig(
    stream=sys.stderr,
    level=logging.INFO,
    format='[SOM] %(levelname)s %(message)s'
)
log = logging.getLogger(__name__)

# ===================================================================
# KONFIGURASI - hasil tuning parameter (Bab V)
# ===================================================================
SOM_GRID      = 5      # grid 5x5 = 25 neuron
SOM_SIGMA     = 1.0    # radius neighbourhood
SOM_LR        = 0.5    # learning rate awal
SOM_EPOCHS    = 20     # 20 epoch; 1 epoch = seluruh data diproses sekali
K_CLUSTER     = 3      # Mikro / Kecil / Menengah
RANDOM_SEED   = 42     # reprodusibilitas
MIN_DATA      = 6      # minimal data untuk clustering

# -------------------------------------------------------------------
# Baca argumen dari CLI (dikirim oleh proses_analisis.php)
# -------------------------------------------------------------------
if len(sys.argv) < 6:
    print(json.dumps({
        'status': 'error',
        'pesan': 'Argumen tidak lengkap. Butuh: run_id db_host db_name db_user db_pass'
    }))
    sys.exit(1)

RUN_ID   = sys.argv[1]
DB_HOST  = sys.argv[2]
DB_NAME  = sys.argv[3]
DB_USER  = sys.argv[4]
DB_PASS  = sys.argv[5]

# -------------------------------------------------------------------
# Import library (dengan pesan error yang ramah bila tidak terinstall)
# -------------------------------------------------------------------
try:
    import numpy as np
except ImportError:
    print(json.dumps({'status':'error','pesan':'Library numpy tidak terinstall. Jalankan: pip install numpy'}))
    sys.exit(1)

try:
    from minisom import MiniSom
except ImportError:
    print(json.dumps({'status':'error','pesan':'Library minisom tidak terinstall. Jalankan: pip install minisom'}))
    sys.exit(1)

try:
    from sklearn.cluster import KMeans
    from sklearn.metrics import silhouette_score, davies_bouldin_score
    from sklearn.preprocessing import MinMaxScaler
except ImportError:
    print(json.dumps({'status':'error','pesan':'Library scikit-learn tidak terinstall. Jalankan: pip install scikit-learn'}))
    sys.exit(1)

try:
    import mysql.connector
except ImportError:
    print(json.dumps({'status':'error','pesan':'Library mysql-connector-python tidak terinstall. Jalankan: pip install mysql-connector-python'}))
    sys.exit(1)

conn = None
try:
    # ---------------------------------------------------------------
    # 1. Koneksi ke MySQL dan baca data UMKM approved
    # ---------------------------------------------------------------
    try:
        conn = mysql.connector.connect(
            host=DB_HOST, database=DB_NAME,
            user=DB_USER, password=DB_PASS,
            charset='utf8mb4'
        )
        cursor = conn.cursor(dictionary=True)
    except mysql.connector.Error as e:
        print(json.dumps({'status':'error','pesan': f'Koneksi database gagal: {e}'}))
        sys.exit(1)

    log.info('Membaca data UMKM approved dari database...')
    # PERBAIKAN: validasi lengkap semua kriteria agar tidak ada NULL/nilai invalid
    cursor.execute("""
        SELECT u.id   AS umkm_id,
               d.omset,
               d.lama_usaha,
               d.kepemilikan_tempat,
               d.kebutuhan_bantuan
        FROM   umkm u
        JOIN   umkm_data d ON d.umkm_id = u.id
        WHERE  u.status = 'approved'
          AND  d.omset IS NOT NULL              AND d.omset > 0
          AND  d.lama_usaha IS NOT NULL         AND d.lama_usaha >= 0
          AND  d.kepemilikan_tempat IS NOT NULL AND d.kepemilikan_tempat IN (0, 1)
          AND  d.kebutuhan_bantuan IS NOT NULL  AND d.kebutuhan_bantuan IN (1, 2, 3)
    """)
    rows = cursor.fetchall()

    if len(rows) < MIN_DATA:
        print(json.dumps({
            'status': 'error',
            'pesan': f'Data tidak cukup untuk clustering. Dibutuhkan minimal {MIN_DATA} UMKM approved yang valid, tersedia {len(rows)}.'
        }))
        conn.close()
        sys.exit(1)

    log.info(f'Data valid: {len(rows)} baris')

    # ---------------------------------------------------------------
    # 2. Preprocessing
    # ---------------------------------------------------------------
    umkm_ids = [r['umkm_id'] for r in rows]

    # Matriks fitur: [C1 omset, C2 lama_usaha, C3 kepemilikan_tempat, C4 kebutuhan_bantuan]
    X_raw = np.array([
        [r['omset'], r['lama_usaha'], r['kepemilikan_tempat'], r['kebutuhan_bantuan']]
        for r in rows
    ], dtype=float)

    # Simpan omset asli SEBELUM log-transform (untuk pelabelan segmen)
    omset_asli = X_raw[:, 0].copy()

    # Log-transform C1 (omset) karena distribusinya sangat skewed (menceng kanan).
    # log1p = log(1+x), aman untuk nilai 0.
    X_raw[:, 0] = np.log1p(X_raw[:, 0])

    # Min-Max normalisasi ke [0, 1] agar semua kriteria berkontribusi proporsional
    scaler = MinMaxScaler()
    X_norm = scaler.fit_transform(X_raw)

    log.info(f'Preprocessing selesai. Shape: {X_norm.shape}')

    # ---------------------------------------------------------------
    # 3. SOM 5x5 - Self-Organizing Map
    #    Parameter sesuai hasil tuning (Bab V).
    #    PENTING: use_epochs=True  -> angka SOM_EPOCHS dihitung sebagai EPOCH,
    #             bukan jumlah sampel. 20 epoch = 20 x N iterasi.
    #             random_order=True -> urutan data diacak tiap epoch agar
    #             tidak terjadi bias urutan penyajian data.
    # ---------------------------------------------------------------
    total_iterasi = SOM_EPOCHS * len(rows)
    log.info(f'Melatih SOM {SOM_GRID}x{SOM_GRID}, sigma={SOM_SIGMA}, lr={SOM_LR}, '
             f'{SOM_EPOCHS} epoch (= {total_iterasi} iterasi)...')

    som = MiniSom(
        x=SOM_GRID, y=SOM_GRID,
        input_len=4,
        sigma=SOM_SIGMA,
        learning_rate=SOM_LR,
        neighborhood_function='gaussian',
        random_seed=RANDOM_SEED
    )
    som.random_weights_init(X_norm)
    som.train(X_norm, SOM_EPOCHS, random_order=True, use_epochs=True)

    # Quantization Error: rata-rata jarak titik data ke BMU-nya
    qe = float(som.quantization_error(X_norm))
    log.info(f'Quantization Error: {qe:.4f}')

    # Bobot codebook semua neuron: shape (25, 4)
    codebook = som.get_weights().reshape(SOM_GRID * SOM_GRID, 4)

    # ---------------------------------------------------------------
    # 4. Two-level clustering: KMeans(k=3) pada codebook
    # ---------------------------------------------------------------
    log.info(f'Menjalankan KMeans k={K_CLUSTER} pada codebook...')
    kmeans = KMeans(n_clusters=K_CLUSTER, random_state=RANDOM_SEED, n_init=10)
    neuron_clusters = kmeans.fit_predict(codebook)

    # Tentukan cluster tiap data point via BMU-nya
    data_clusters = np.array([
        int(neuron_clusters[som.winner(x)[0] * SOM_GRID + som.winner(x)[1]])
        for x in X_norm
    ])

    # PERBAIKAN: penjagaan bila ada cluster yang tidak terisi data.
    # silhouette_score & davies_bouldin_score membutuhkan minimal 2 cluster terisi.
    cluster_terisi = sorted(set(data_clusters.tolist()))
    if len(cluster_terisi) < 2:
        print(json.dumps({
            'status': 'error',
            'pesan': f'Clustering gagal: hanya {len(cluster_terisi)} cluster yang terisi data. '
                     f'Data mungkin terlalu seragam atau terlalu sedikit.'
        }))
        conn.close()
        sys.exit(1)
    if len(cluster_terisi) < K_CLUSTER:
        log.warning(f'Hanya {len(cluster_terisi)} dari {K_CLUSTER} cluster yang terisi data.')

    # ---------------------------------------------------------------
    # 5. Labeling segmen berdasarkan rata-rata omset tiap cluster
    #    Diurutkan menaik: omset terkecil -> Mikro, tengah -> Kecil,
    #    terbesar -> Menengah. Hanya cluster yang TERISI yang diberi label.
    # ---------------------------------------------------------------
    mean_omset = {c: float(omset_asli[data_clusters == c].mean()) for c in cluster_terisi}
    urut = sorted(cluster_terisi, key=lambda c: mean_omset[c])
    nama_segmen = ['Mikro', 'Kecil', 'Menengah']
    label_map = {c: nama_segmen[i] for i, c in enumerate(urut)}

    log.info(f'Rata-rata omset per cluster: { {k: round(v) for k, v in mean_omset.items()} }')
    log.info(f'Label map: {label_map}')

    distribusi = {label_map[c]: int((data_clusters == c).sum()) for c in cluster_terisi}
    log.info(f'Distribusi: {distribusi}')

    # ---------------------------------------------------------------
    # 6. Evaluasi clustering
    # ---------------------------------------------------------------
    silhouette = float(silhouette_score(X_norm, data_clusters))
    dbi        = float(davies_bouldin_score(X_norm, data_clusters))
    log.info(f'Silhouette: {silhouette:.4f}, DBI: {dbi:.4f}, QE: {qe:.4f}')

    # ---------------------------------------------------------------
    # 7. Tulis hasil ke database (dalam satu transaksi)
    # ---------------------------------------------------------------
    log.info('Menyimpan hasil clustering ke database...')

    # PERBAIKAN: executemany jauh lebih cepat daripada execute per baris
    data_insert = [
        (uid, int(data_clusters[i]), label_map[int(data_clusters[i])], RUN_ID)
        for i, uid in enumerate(umkm_ids)
    ]
    cursor.executemany(
        "INSERT INTO hasil_clustering (umkm_id, cluster, label, run_id) VALUES (%s, %s, %s, %s)",
        data_insert
    )

    cursor.execute("""
        INSERT INTO metrik_analisis
            (run_id, silhouette, davies_bouldin, quantization_error, jumlah_umkm)
        VALUES (%s, %s, %s, %s, %s)
    """, (RUN_ID, silhouette, dbi, qe, len(rows)))

    conn.commit()
    cursor.close()
    conn.close()
    log.info('Selesai. Semua hasil tersimpan.')

    # ---------------------------------------------------------------
    # Output JSON ke stdout - dibaca oleh PHP
    # ---------------------------------------------------------------
    print(json.dumps({
        'status'            : 'success',
        'run_id'            : RUN_ID,
        'jumlah_umkm'       : len(rows),
        'epoch'             : SOM_EPOCHS,
        'total_iterasi'     : total_iterasi,
        'silhouette'        : round(silhouette, 4),
        'davies_bouldin'    : round(dbi, 4),
        'quantization_error': round(qe, 4),
        'distribusi'        : distribusi,
    }))

except Exception as e:
    # PERBAIKAN: rollback bila terjadi error di tengah proses penyimpanan,
    # agar tidak ada data setengah jadi di database.
    if conn is not None:
        try:
            conn.rollback()
            conn.close()
        except Exception:
            pass
    log.exception('Pipeline gagal')
    print(json.dumps({'status': 'error', 'pesan': f'Pipeline gagal: {e}'}))
    sys.exit(1)