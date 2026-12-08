<?php

namespace pbo_FP\Models;

use pbo_FP\Core\Database;

class Admin extends User
{
    private $id_admin;

    public function __construct($id_user, $nama_user, $email, $password, $id_admin)
    {
        parent::__construct($id_user, $nama_user, 'admin', $email, $password);
        $this->id_admin = $id_admin;
    }

    public function getIdAdmin()
    {
        return $this->id_admin;
    }

    // Implementasi Polymorphism khusus Admin
    public function getDashboardUrl(): string
    {
        return 'dashboard_admin.php';
    }

    public function simpanSession(): void
    {
        $_SESSION['id_user']   = $this->id_user;
        $_SESSION['nama_user'] = $this->nama_user;
        $_SESSION['email']     = $this->email;
        $_SESSION['role']      = 'admin';
        $_SESSION['id_admin']  = $this->id_admin;
    }

    public static function semuaAkun()
    {
        $db = Database::getConnection();
        $stmt = $db->query(
            "SELECT u.id_user, u.nama_user, u.email,
                CASE WHEN a.id_admin IS NOT NULL THEN 'admin'
                    WHEN p.id_rekruter IS NOT NULL THEN 'rekruter'
                    WHEN m.id_mahasiswa IS NOT NULL THEN 'mahasiswa'
                    WHEN pp.status_pengajuan = 'menunggu' THEN 'calon_rekruter'
                    ELSE '-' END AS role,
                (m.id_mahasiswa IS NOT NULL) AS is_mahasiswa,
                (p.id_rekruter IS NOT NULL) AS is_rekruter,
                pp.status_pengajuan
            FROM user u
            LEFT JOIN admin a ON a.id_user = u.id_user
            LEFT JOIN rekruter p ON p.id_user = u.id_user
            LEFT JOIN mahasiswa m ON m.id_user = u.id_user
            LEFT JOIN pengajuan_rekruter pp ON pp.id_user = u.id_user
            ORDER BY u.id_user DESC"
        );
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public static function pengajuanMenunggu()
    {
        $db = Database::getConnection();
        $stmt = $db->query(
            "SELECT pp.id_pengajuan, pp.program_studi, pp.tanggal_pengajuan, pp.berkas, u.nama_user, u.email
            FROM pengajuan_rekruter pp
            JOIN user u ON u.id_user = pp.id_user
            WHERE pp.status_pengajuan = 'menunggu'
            ORDER BY pp.tanggal_pengajuan ASC"
        );
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public static function putuskanPengajuan($id_pengajuan, $keputusan, $catatan = null)
    {
        $db = Database::getConnection();

        try {
            $db->beginTransaction();
            $stmt = $db->prepare(
                "SELECT pp.id_user, pp.program_studi, pp.berkas, u.email, u.nama_user
                FROM pengajuan_rekruter pp
                JOIN user u ON u.id_user = pp.id_user
                WHERE pp.id_pengajuan = ? AND pp.status_pengajuan = 'menunggu' FOR UPDATE"
            );

            $stmt->execute([$id_pengajuan]);
            $calon = $stmt->fetch(\PDO::FETCH_ASSOC);

            if (!$calon) {
                $db->rollBack();
                return false;
            }

            $id_user = $calon['id_user'];

            $stmt = $db->prepare("UPDATE pengajuan_rekruter SET status_pengajuan = ?, catatan = ? WHERE id_pengajuan = ?");
            $stmt->execute([$keputusan, $catatan, $id_pengajuan]);

            if ($keputusan === 'disetujui') {
                $stmt = $db->prepare(
                    "INSERT INTO rekruter (id_user, nama_rekruter, program_studi, email_rekruter)
                    SELECT ?, ?, ?, ?
                    WHERE NOT EXISTS (SELECT 1 FROM rekruter WHERE id_user = ?)"
                );
                $stmt->execute([
                    $id_user,
                    $calon['nama_user'],
                    $calon['program_studi'],
                    $calon['email'],
                    $id_user
                ]);

                $stmtRole = $db->prepare("UPDATE user SET role = 'rekruter' WHERE id_user = ?");
                $stmtRole->execute([$id_user]);
            }

            $db->commit();

            if (!empty($calon['berkas'])) {
                $pathBerkas = __DIR__ . '/../uploads/' . basename($calon['berkas']);
                if (file_exists($pathBerkas)) {
                    unlink($pathBerkas);
                }
            }

            return $calon;
        } catch (\PDOException $e) {
            $db->rollBack();
            throw $e;
        }
    }

    public static function editAkun(int $id_user, string $nama_user, string $email, ?string $passwordBaru = null): array
    {
        $db        = Database::getConnection();
        $nama_user = trim($nama_user);
        $email     = trim($email);

        if ($nama_user === '' || $email === '') {
            return ['sukses' => false, 'pesan' => 'Nama dan email wajib diisi.'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['sukses' => false, 'pesan' => 'Format email tidak valid.'];
        }

        $cekEmail = $db->prepare("SELECT COUNT(*) FROM `user` WHERE email = ? AND id_user != ?");
        $cekEmail->execute([$email, $id_user]);
        if ((int) $cekEmail->fetchColumn() > 0) {
            return ['sukses' => false, 'pesan' => 'Email tersebut sudah digunakan oleh akun lain.'];
        }

        try {
            $db->beginTransaction();

            if ($passwordBaru !== null && trim($passwordBaru) !== '') {
                $hash = password_hash(trim($passwordBaru), PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE `user` SET nama_user = ?, email = ?, password = ? WHERE id_user = ?");
                $stmt->execute([$nama_user, $email, $hash, $id_user]);
            } else {
                $stmt = $db->prepare("UPDATE `user` SET nama_user = ?, email = ? WHERE id_user = ?");
                $stmt->execute([$nama_user, $email, $id_user]);
            }

            $stmtRek = $db->prepare("UPDATE rekruter SET nama_rekruter = ?, email_rekruter = ? WHERE id_user = ?");
            $stmtRek->execute([$nama_user, $email, $id_user]);

            $db->commit();
            return ['sukses' => true, 'pesan' => 'Data akun berhasil diperbarui.'];
        } catch (\PDOException $e) {
            $db->rollBack();
            return ['sukses' => false, 'pesan' => 'Gagal memperbarui akun: ' . $e->getMessage()];
        }
    }

    public static function hapusAkun(int $id_user): bool
    {
        $db = Database::getConnection();

        try {
            $stmtBerkas = $db->prepare("SELECT berkas FROM pengajuan_rekruter WHERE id_user = ? AND berkas IS NOT NULL");
            $stmtBerkas->execute([$id_user]);
            $daftarBerkas = $stmtBerkas->fetchAll(\PDO::FETCH_COLUMN);

            $db->beginTransaction();

            $db->prepare("
                DELETE FROM review WHERE id_pendaftaran IN (
                    SELECT p.id_pendaftaran FROM pendaftaran p
                    JOIN mahasiswa m ON p.id_mahasiswa = m.id_mahasiswa
                    WHERE m.id_user = ?
                )
            ")->execute([$id_user]);

            $db->prepare("
                DELETE FROM review WHERE id_pendaftaran IN (
                    SELECT p.id_pendaftaran FROM pendaftaran p
                    JOIN divisi d ON p.id_divisi = d.id_divisi
                    JOIN event e ON d.id_event = e.id_event
                    JOIN rekruter r ON e.id_rekruter = r.id_rekruter
                    WHERE r.id_user = ?
                )
            ")->execute([$id_user]);

            $db->prepare("
                DELETE FROM pendaftaran WHERE id_mahasiswa IN (
                    SELECT id_mahasiswa FROM mahasiswa WHERE id_user = ?
                )
            ")->execute([$id_user]);

            $db->prepare("
                DELETE FROM pendaftaran WHERE id_divisi IN (
                    SELECT d.id_divisi FROM divisi d
                    JOIN event e ON d.id_event = e.id_event
                    JOIN rekruter r ON e.id_rekruter = r.id_rekruter
                    WHERE r.id_user = ?
                )
            ")->execute([$id_user]);

            $db->prepare("
                DELETE FROM divisi WHERE id_event IN (
                    SELECT e.id_event FROM event e
                    JOIN rekruter r ON e.id_rekruter = r.id_rekruter
                    WHERE r.id_user = ?
                )
            ")->execute([$id_user]);

            $db->prepare("
                DELETE FROM event WHERE id_rekruter IN (
                    SELECT id_rekruter FROM rekruter WHERE id_user = ?
                )
            ")->execute([$id_user]);

            $db->prepare("DELETE FROM pengajuan_rekruter WHERE id_user = ?")->execute([$id_user]);
            $db->prepare("DELETE FROM mahasiswa WHERE id_user = ?")->execute([$id_user]);
            $db->prepare("DELETE FROM rekruter WHERE id_user = ?")->execute([$id_user]);
            $db->prepare("DELETE FROM admin WHERE id_user = ?")->execute([$id_user]);
            $db->prepare("DELETE FROM `user` WHERE id_user = ?")->execute([$id_user]);

            $db->commit();

            foreach ($daftarBerkas as $file) {
                $pathBerkas = __DIR__ . '/../uploads/' . basename($file);
                if (file_exists($pathBerkas)) {
                    unlink($pathBerkas);
                }
            }

            return true;
        } catch (\PDOException $e) {
            $db->rollBack();
            throw $e;
        }
    }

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