<?php
/**
 * lib/topsis.php
 * Implementasi TOPSIS (Technique for Order of Preference by
 * Similarity to Ideal Solution) dalam PHP native.
 *
 * Kriteria (urutan kolom wajib konsisten):
 *   C1 omset              bobot=0.2143  tipe=cost
 *   C2 lama_usaha         bobot=0.2857  tipe=cost
 *   C3 kepemilikan_tempat bobot=0.1429  tipe=cost
 *   C4 kebutuhan_bantuan  bobot=0.3571  tipe=benefit
 *
 * Catatan penting:
 *  - Fungsi ini dipanggil PER SEGMEN (cluster), bukan untuk seluruh data,
 *    sesuai alur hybrid SOM -> TOPSIS.
 *  - UMKM dengan profil kriteria identik akan memperoleh nilai Vi yang sama,
 *    sehingga diberi PERINGKAT YANG SAMA (competition ranking: 1, 2, 2, 4).
 */

/** Toleransi pembanding nilai Vi untuk mendeteksi peringkat seri */
const TOPSIS_TOLERANSI = 1e-9;

function hitungTOPSIS(array $data): array {
    if (empty($data)) return [];

    // PERBAIKAN PENTING:
    // Reindeks kunci array menjadi 0..n-1. Tanpa ini, data hasil array_filter()
    // (yang mempertahankan kunci asli, mis. [1, 3, 7]) akan menyebabkan
    // "Undefined array key" dan hasil perhitungan yang salah.
    $data = array_values($data);
    $n = count($data);

    // STEP 0: Definisi kriteria — tidak boleh diubah
    $kriteria = [
        ['kolom'=>'omset',              'bobot'=>0.2143, 'tipe'=>'cost'],
        ['kolom'=>'lama_usaha',         'bobot'=>0.2857, 'tipe'=>'cost'],
        ['kolom'=>'kepemilikan_tempat', 'bobot'=>0.1429, 'tipe'=>'cost'],
        ['kolom'=>'kebutuhan_bantuan',  'bobot'=>0.3571, 'tipe'=>'benefit'],
    ];
    $m = count($kriteria);

    // PERBAIKAN: validasi kolom wajib ada.
    // Tanpa ini, salah ketik nama kolom akan diam-diam menjadi nilai 0
    // dan menghasilkan perangkingan yang keliru tanpa pesan error apa pun.
    foreach ($kriteria as $k) {
        if (!array_key_exists($k['kolom'], $data[0])) {
            throw new InvalidArgumentException(
                "Kolom kriteria '{$k['kolom']}' tidak ditemukan pada data."
            );
        }
    }
    if (!array_key_exists('umkm_id', $data[0])) {
        throw new InvalidArgumentException("Kolom 'umkm_id' tidak ditemukan pada data.");
    }

    // PERBAIKAN: kasus satu alternatif.
    // Bila hanya ada 1 UMKM, solusi ideal positif dan negatif bernilai sama,
    // sehingga D+ = D- = 0 dan rumus Vi menjadi 0/0. Secara logis, satu-satunya
    // alternatif dalam segmen adalah prioritas tertinggi, sehingga Vi = 1.
    if ($n === 1) {
        $X0 = [];
        foreach ($kriteria as $j => $k) $X0[$j] = (float)$data[0][$k['kolom']];
        return [[
            'umkm_id' => (int)$data[0]['umkm_id'],
            'skor_vi' => 1.0,
            'ranking' => 1,
            'detail'  => [
                'X' => $X0, 'R' => array_fill(0,$m,0.0), 'V' => array_fill(0,$m,0.0),
                'D_plus' => 0.0, 'D_minus' => 0.0, 'Vi' => 1.0,
                'catatan' => 'Alternatif tunggal dalam segmen — otomatis prioritas tertinggi.',
            ],
        ]];
    }

    // STEP 1: Bangun matriks keputusan X[i][j]
    $X = [];
    for ($i = 0; $i < $n; $i++) {
        foreach ($kriteria as $j => $k) {
            $X[$i][$j] = (float)$data[$i][$k['kolom']];
        }
    }

    // STEP 2: Normalisasi vektor R[i][j] = X[i][j] / sqrt(sum X[i][j]^2)
    $R = [];
    for ($j = 0; $j < $m; $j++) {
        $sum_sq = 0.0;
        for ($i = 0; $i < $n; $i++) $sum_sq += $X[$i][$j] ** 2;
        // Bila seluruh nilai kolom = 0 (mis. semua anggota segmen menyewa
        // sehingga C3 = 0), pembagi diset 1 agar tidak terjadi pembagian nol.
        // Kolom tersebut otomatis tidak berkontribusi pada jarak.
        $akar = $sum_sq > 0 ? sqrt($sum_sq) : 1.0;
        for ($i = 0; $i < $n; $i++) $R[$i][$j] = $X[$i][$j] / $akar;
    }

    // STEP 3: Matriks terbobot V[i][j] = W[j] * R[i][j]
    $V = [];
    for ($i = 0; $i < $n; $i++) {
        for ($j = 0; $j < $m; $j++) {
            $V[$i][$j] = $kriteria[$j]['bobot'] * $R[$i][$j];
        }
    }

    // STEP 4: Solusi ideal positif A+ dan negatif A-
    // cost:    A+[j] = min, A-[j] = max
    // benefit: A+[j] = max, A-[j] = min
    $Aplus = []; $Aminus = [];
    for ($j = 0; $j < $m; $j++) {
        $kolom = array_column($V, $j);
        if ($kriteria[$j]['tipe'] === 'cost') {
            $Aplus[$j]  = min($kolom);
            $Aminus[$j] = max($kolom);
        } else {
            $Aplus[$j]  = max($kolom);
            $Aminus[$j] = min($kolom);
        }
    }

    // STEP 5: Jarak Euclidean D+ dan D-
    $Dplus = []; $Dminus = [];
    for ($i = 0; $i < $n; $i++) {
        $sp = 0.0; $sm = 0.0;
        for ($j = 0; $j < $m; $j++) {
            $sp += ($V[$i][$j] - $Aplus[$j])  ** 2;
            $sm += ($V[$i][$j] - $Aminus[$j]) ** 2;
        }
        $Dplus[$i]  = sqrt($sp);
        $Dminus[$i] = sqrt($sm);
    }

    // STEP 6: Skor Vi = D- / (D+ + D-)
    $Vi = [];
    for ($i = 0; $i < $n; $i++) {
        $denom = $Dplus[$i] + $Dminus[$i];
        // denom = 0 hanya terjadi bila seluruh alternatif berprofil identik;
        // dalam kondisi tersebut semuanya setara sehingga Vi diberi nilai sama.
        $Vi[$i] = $denom > 0 ? $Dminus[$i] / $denom : 1.0;
    }

    // STEP 7: Ranking menurun berdasarkan Vi.
    // PERBAIKAN: UMKM dengan Vi identik memperoleh peringkat yang SAMA
    // (competition ranking: 1, 2, 2, 4) — sesuai prinsip bahwa UMKM dengan
    // kondisi setara berhak atas prioritas yang setara.
    $indeks = range(0, $n - 1);
    usort($indeks, fn($a, $b) => $Vi[$b] <=> $Vi[$a]);

    $hasil = [];
    $rankSekarang = 0;
    $viSebelumnya = null;
    foreach ($indeks as $urutan => $i) {
        if ($viSebelumnya === null || abs($Vi[$i] - $viSebelumnya) > TOPSIS_TOLERANSI) {
            $rankSekarang = $urutan + 1;   // peringkat baru
            $viSebelumnya = $Vi[$i];
        }
        // bila Vi sama dengan sebelumnya, $rankSekarang tidak berubah (seri)

        $hasil[] = [
            'umkm_id' => (int)$data[$i]['umkm_id'],
            'skor_vi' => round($Vi[$i], 6),
            'ranking' => $rankSekarang,
            'detail'  => [
                'X'       => array_map('floatval', $X[$i]),
                'R'       => array_map(fn($v) => round($v, 6), $R[$i]),
                'V'       => array_map(fn($v) => round($v, 6), $V[$i]),
                'D_plus'  => round($Dplus[$i],  6),
                'D_minus' => round($Dminus[$i], 6),
                'Vi'      => round($Vi[$i],     6),
            ],
        ];
    }
    return $hasil;
}