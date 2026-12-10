<?php

namespace pbo_FP\Core;

class AlgoritmaHelper
{
    /**
     * =========================================================================
     * IMPLEMENTASI DAA 1: DIVIDE AND CONQUER — MERGE SORT
     * =========================================================================
     * Mengurutkan daftar akun berdasarkan kolom ('nama_user', 'role', 'id_user').
     *
     * Analisis Kompleksitas:
     * - Relasi Rekurensi : T(n) = 2T(n/2) + Theta(n)
     * - Master Theorem   : Kasus 2 (a = 2, b = 2, f(n) = Theta(n))
     * - Best Case        : Omega(n log n)
     * - Average Case     : Theta(n log n)
     * - Worst Case       : O(n log n)
     * - Space Complexity : O(n) untuk array bantu saat proses penggabungan (merge)
     */
    public static function mergeSortAkun(array $data, string $kolom = 'nama_user', string $arah = 'asc'): array
    {
        $jumlah = count($data);

        // Base case: array dengan 0 atau 1 elemen sudah terurut -> O(1)
        if ($jumlah <= 1) {
            return $data;
        }

        // Tahap DIVIDE: bagi array menjadi dua sub-array sama besar -> O(n)
        $tengah = intdiv($jumlah, 2);
        $kiri   = array_slice($data, 0, $tengah);
        $kanan  = array_slice($data, $tengah);

        // Tahap CONQUER: urutkan masing-masing bagian secara rekursif -> 2T(n/2)
        $kiriTerurut  = self::mergeSortAkun($kiri, $kolom, $arah);
        $kananTerurut = self::mergeSortAkun($kanan, $kolom, $arah);

        // Tahap COMBINE: gabungkan dua sub-array terurut -> Theta(n)
        return self::mergeAkun($kiriTerurut, $kananTerurut, $kolom, $arah);
    }

    private static function mergeAkun(array $kiri, array $kanan, string $kolom, string $arah): array
    {
        $hasil  = [];
        $i      = 0;
        $j      = 0;
        $nKiri  = count($kiri);
        $nKanan = count($kanan);

        while ($i < $nKiri && $j < $nKanan) {
            $valKiri  = $kiri[$i][$kolom] ?? '';
            $valKanan = $kanan[$j][$kolom] ?? '';

            if ($kolom === 'id_user') {
                $banding = (int) $valKiri <=> (int) $valKanan;
            } else {
                $banding = strcasecmp((string) $valKiri, (string) $valKanan);
            }

            $ambilKiri = ($arah === 'desc') ? ($banding >= 0) : ($banding <= 0);

            if ($ambilKiri) {
                $hasil[] = $kiri[$i];
                $i++;
            } else {
                $hasil[] = $kanan[$j];
                $j++;
            }
        }

        while ($i < $nKiri) {
            $hasil[] = $kiri[$i++];
        }

        while ($j < $nKanan) {
            $hasil[] = $kanan[$j++];
        }

        return $hasil;
    }

    /**
     * =========================================================================
     * IMPLEMENTASI DAA 2: DYNAMIC PROGRAMMING — LEVENSHTEIN EDIT DISTANCE
     * =========================================================================
     * Menghitung jarak perubahan minimum (insert, delete, substitute) antara
     * dua string menggunakan tabel memoization bawah-ke-atas.
     *
     * Analisis Kompleksitas (m = panjang string 1, n = panjang string 2):
     * - Time Complexity  : Theta(m * n) pada seluruh kasus (Best, Average, Worst)
     * - Space Complexity : O(m * n) untuk matriks tabel DP ukuran (m+1) x (n+1)
     */
    public static function hitungLevenshteinDP(string $str1, string $str2): int
    {
        $s1 = strtolower(trim($str1));
        $s2 = strtolower(trim($str2));
        $m  = strlen($s1);
        $n  = strlen($s2);

        // Inisialisasi tabel DP (m + 1) x (n + 1)
        $dp = [];
        for ($i = 0; $i <= $m; $i++) {
            $dp[$i][0] = $i;
        }
        for ($j = 0; $j <= $n; $j++) {
            $dp[0][$j] = $j;
        }

        // Pengisian sub-masalah secara bottom-up -> Theta (m * n)
        for ($i = 1; $i <= $m; $i++) {
            for ($j = 1; $j <= $n; $j++) {
                $biayaSubstitusi = ($s1[$i - 1] === $s2[$j - 1]) ? 0 : 1;

                $dp[$i][$j] = min(
                    $dp[$i - 1][$j] + 1,                  // Operasi Hapus (Deletion)
                    $dp[$i][$j - 1] + 1,                  // Operasi Sisip (Insertion)
                    $dp[$i - 1][$j - 1] + $biayaSubstitusi // Operasi Ganti (Substitution)
                );
            }
        }

        return $dp[$m][$n];
    }

    /**
     * Mencari akun dengan kemiripan nama terdekat menggunakan Levenshtein DP.
     * Kompleksitas Total: O(k * m * n), dengan k = jumlah akun terdaftar.
     */
    public static function cariSaranAkunDP(array $daftarAkun, string $kataKunci, int $batasJarak = 4): ?array
    {
        $kandidatTerbaik = null;
        $jarakMinimum    = PHP_INT_MAX;

        foreach ($daftarAkun as $akun) {
            $jarak = self::hitungLevenshteinDP($kataKunci, $akun['nama_user']);
            if ($jarak < $jarakMinimum && $jarak <= $batasJarak) {
                $jarakMinimum    = $jarak;
                $kandidatTerbaik = $akun;
                $kandidatTerbaik['edit_distance'] = $jarak;
            }
        }

        return $kandidatTerbaik;
    }
}