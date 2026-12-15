<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../autoload.php';

use pbo_FP\Core\AlgoritmaHelper;
use pbo_FP\Models\Admin;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi   = $_POST['aksi'] ?? '';
    $idUser = (int) ($_POST['id_user'] ?? 0);

    if ($aksi === 'edit' && $idUser > 0) {
        $namaUser     = $_POST['nama_user'] ?? '';
        $email        = $_POST['email'] ?? '';
        $passwordBaru = $_POST['password_baru'] ?? null;

        $hasil = Admin::editAkun($idUser, $namaUser, $email, $passwordBaru);

        // Perbarui session jika admin mengedit akunnya sendiri
        if ($hasil['sukses'] && $idUser === (int) ($_SESSION['id_user'] ?? 0)) {
            $_SESSION['nama_user'] = trim($namaUser);
            $_SESSION['email']     = trim($email);
        }

        $_SESSION['flash_akun'] = [
            'tipe'  => $hasil['sukses'] ? 'sukses' : 'error',
            'pesan' => $hasil['pesan'],
        ];
    } elseif ($aksi === 'hapus' && $idUser > 0) {
        if ($idUser === (int) ($_SESSION['id_user'] ?? 0)) {
            $_SESSION['flash_akun'] = [
                'tipe'  => 'error',
                'pesan' => 'Akun yang sedang digunakan tidak dapat dihapus.',
            ];
        } else {
            try {
                Admin::hapusAkun($idUser);
                $_SESSION['flash_akun'] = [
                    'tipe'  => 'sukses',
                    'pesan' => 'Akun beserta seluruh data terkait berhasil dihapus.',
                ];
            } catch (\Throwable $e) {
                $_SESSION['flash_akun'] = [
                    'tipe'  => 'error',
                    'pesan' => 'Gagal menghapus akun: ' . $e->getMessage(),
                ];
            }
        }
    }

    header('Location: kelola_akun.php');
    exit;
}

$flash = $_SESSION['flash_akun'] ?? null;
unset($_SESSION['flash_akun']);

$halaman   = 'akun';
$semuaAkun = Admin::semuaAkun();

// Penerapan Divide & Conquer (Merge Sort O(n log n)) berdasarkan pilihan urutan
$urut = $_GET['urut'] ?? 'terbaru';
switch ($urut) {
    case 'nama_asc':
        $semuaAkun = AlgoritmaHelper::mergeSortAkun($semuaAkun, 'nama_user', 'asc');
        break;
    case 'nama_desc':
        $semuaAkun = AlgoritmaHelper::mergeSortAkun($semuaAkun, 'nama_user', 'desc');
        break;
    case 'peran_asc':
        $semuaAkun = AlgoritmaHelper::mergeSortAkun($semuaAkun, 'role', 'asc');
        break;
    case 'id_asc':
        $semuaAkun = AlgoritmaHelper::mergeSortAkun($semuaAkun, 'id_user', 'asc');
        break;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Akun - Sylvara</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/pendaftaran.css">
    <link rel="stylesheet" href="../assets/css/kelola-event.css">
    <link rel="stylesheet" href="../assets/css/kelola-akun.css?v=3">
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar-admin.php'; ?>

    <main class="halaman-pendaftaran halaman-kelola halaman-akun">
        <section class="isi-dashboard">

            <div class="kepala-halaman">
                <div>
                    <h1>Kelola Akun</h1>
                    <p>Perbarui informasi pengguna, atur ulang kata sandi, atau hapus akun dari sistem.</p>
                </div>
            </div>

            <?php if ($flash): ?>
                <div class="alert-akun <?= $flash['tipe'] === 'sukses' ? 'is-sukses' : 'is-error' ?>">
                    <span><?= htmlspecialchars($flash['pesan']) ?></span>
                </div>
            <?php endif; ?>

            <div class="filter-kelola">
                <input type="search" id="cari" placeholder="Cari nama atau email">
                <select id="f-peran">
                    <option value="">Semua peran</option>
                    <option value="mahasiswa">Mahasiswa</option>
                    <option value="rekruter">Rekruter</option>
                    <option value="calon_rekruter">Menunggu Verifikasi</option>
                    <option value="admin">Admin</option>
                </select>
                <select id="urutkan" aria-label="Urutkan akun">
                    <option value="terbaru" <?= $urut === 'terbaru' ? 'selected' : '' ?>>Urutkan: Terbaru</option>
                    <option value="id_asc" <?= $urut === 'id_asc' ? 'selected' : '' ?>>ID Terlama </option>
                    <option value="nama_asc" <?= $urut === 'nama_asc' ? 'selected' : '' ?>>Nama A - Z </option>
                    <option value="nama_desc" <?= $urut === 'nama_desc' ? 'selected' : '' ?>>Nama Z - A </option>
                    <option value="peran_asc" <?= $urut === 'peran_asc' ? 'selected' : '' ?>>Peran A - Z </option>
                </select>
            </div>

            <p class="jumlah" id="jumlah"></p>

            <div class="tabel-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Pengguna</th>
                            <th>Peran</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="isi-tabel">
                        <?php foreach ($semuaAkun as $ak): ?>
                            <?php
                                $idU   = (int) $ak['id_user'];
                                $role  = $ak['role'];
                                $isMe  = ($idU === (int) $_SESSION['id_user']);

                                if ($role === 'admin') {
                                    $labelRole = 'Admin';
                                    $badge     = 'peran-admin';
                                    $statusTxt = 'Aktif';
                                    $statusCls = 'aktif';
                                } elseif ($role === 'rekruter') {
                                    $labelRole = 'Rekruter';
                                    $badge     = 'peran-panitia';
                                    $statusTxt = 'Aktif';
                                    $statusCls = 'aktif';
                                } elseif ($role === 'mahasiswa') {
                                    $labelRole = 'Mahasiswa';
                                    $badge     = 'peran-mahasiswa';
                                    $statusTxt = 'Aktif';
                                    $statusCls = 'aktif';
                                } else {
                                    $labelRole = 'Calon Rekruter';
                                    $badge     = 'peran-panitia';
                                    $stPeng    = $ak['status_pengajuan'] ?? 'menunggu';
                                    $statusTxt = $stPeng === 'ditolak' ? 'Ditolak' : 'Menunggu verifikasi';
                                    $statusCls = $stPeng === 'ditolak' ? 'nonaktif' : 'menunggu';
                                }
                            ?>
                            <tr data-nama="<?= htmlspecialchars($ak['nama_user']) ?>"
                                data-email="<?= htmlspecialchars($ak['email']) ?>"
                                data-peran="<?= htmlspecialchars($role) ?>">
                                <td>#<?= $idU ?></td>
                                <td>
                                    <span class="utama">
                                        <?= htmlspecialchars($ak['nama_user']) ?>
                                        <?php if ($isMe): ?><span class="penanda">kamu</span><?php endif; ?>
                                    </span>
                                    <span class="sub"><?= htmlspecialchars($ak['email']) ?></span>
                                </td>
                                <td><span class="peran-badge <?= $badge ?>"><?= $labelRole ?></span></td>
                                <td><span class="status <?= $statusCls ?>"><?= $statusTxt ?></span></td>
                                <td class="sel-aksi">
                                    <div class="grup-tombol-aksi">
                                        <?php if ($statusCls === 'menunggu'): ?>
                                            <a href="verifikasi.php" class="aksi aksi-periksa">Periksa SK</a>
                                        <?php endif; ?>

                                        <button type="button"
                                                class="btn-aksi-tbl btn-aksi-edit"
                                                data-id="<?= $idU ?>"
                                                data-nama="<?= htmlspecialchars($ak['nama_user'], ENT_QUOTES) ?>"
                                                data-email="<?= htmlspecialchars($ak['email'], ENT_QUOTES) ?>">
                                            Edit
                                        </button>

                                        <?php if (!$isMe): ?>
                                            <button type="button"
                                                    class="btn-aksi-tbl btn-aksi-hapus"
                                                    data-id="<?= $idU ?>"
                                                    data-nama="<?= htmlspecialchars($ak['nama_user'], ENT_QUOTES) ?>"
                                                    data-email="<?= htmlspecialchars($ak['email'], ENT_QUOTES) ?>">
                                                Hapus
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <p class="kosong" id="kosong" hidden>Tidak ada akun yang cocok.</p>

            <div class="baris-kembali-bawah">
                <a href="dashboard_admin.php" class="kembali">&larr; Kembali ke Dashboard</a>
            </div>

        </section>
    </main>

    <!-- MODAL EDIT AKUN -->
    <div class="modal-backdrop-akun" id="modalEdit" hidden>
        <div class="modal-box-akun" role="dialog" aria-modal="true" aria-labelledby="judulModalEdit">
            <h3 id="judulModalEdit">Edit Data Akun</h3>
            <p class="modal-sub">Perbarui nama pengguna, alamat email, atau atur kata sandi baru.</p>

            <form method="POST" action="kelola_akun.php">
                <input type="hidden" name="aksi" value="edit">
                <input type="hidden" name="id_user" id="editIdUser">

                <div class="field-modal">
                    <label for="editNamaUser">Nama Lengkap</label>
                    <input type="text" id="editNamaUser" name="nama_user" required>
                </div>

                <div class="field-modal">
                    <label for="editEmailUser">Email</label>
                    <input type="email" id="editEmailUser" name="email" required>
                </div>

                <div class="field-modal">
                    <label for="editPasswordBaru">Password Baru (Opsional)</label>
                    <input type="password" id="editPasswordBaru" name="password_baru" placeholder="Kosongkan jika tidak diubah">
                    <small>Isi hanya jika pengguna meminta reset kata sandi.</small>
                </div>

                <div class="modal-footer-akun">
                    <button type="button" class="btn-modal-batal" data-tutup-modal>Batal</button>
                    <button type="submit" class="btn-modal-simpan">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL KONFIRMASI HAPUS AKUN -->
    <div class="modal-backdrop-akun" id="modalHapus" hidden>
        <div class="modal-box-akun" role="dialog" aria-modal="true" aria-labelledby="judulModalHapus">
            <h3 id="judulModalHapus">Hapus Akun Permanen?</h3>
            <p class="modal-sub" id="teksKonfirmasiHapus">
                Akun ini beserta seluruh riwayat event, divisi, pendaftaran, dan pengajuan terkait akan dihapus secara permanen.
            </p>

            <form method="POST" action="kelola_akun.php">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id_user" id="hapusIdUser">

                <div class="modal-footer-akun">
                    <button type="button" class="btn-modal-batal" data-tutup-modal>Batal</button>
                    <button type="submit" class="btn-modal-danger">Ya, Hapus Akun</button>
                </div>
            </form>
        </div>
    </div>

    <script src="../assets/js/dashboard.js"></script>
    <script>
        const cari    = document.getElementById('cari');
        const fPeran  = document.getElementById('f-peran');
        const urutkan = document.getElementById('urutkan');
        const baris   = [...document.querySelectorAll('#isi-tabel tr')];
        const jumlah  = document.getElementById('jumlah');
        const kosong  = document.getElementById('kosong');

        urutkan.addEventListener('change', () => {
            window.location.href = `kelola_akun.php?urut=${encodeURIComponent(urutkan.value)}`;
        });

        /**
         * Dynamic Programming: Levenshtein Edit Distance
         * Kompleksitas Waktu : Theta(m * n)
         * Kompleksitas Ruang : O(m * n)
         */
        function levenshteinDP(a, b) {
            const m = a.length;
            const n = b.length;
            const dp = Array.from({ length: m + 1 }, () => new Array(n + 1).fill(0));

            for (let i = 0; i <= m; i++) dp[i][0] = i;
            for (let j = 0; j <= n; j++) dp[0][j] = j;

            for (let i = 1; i <= m; i++) {
                for (let j = 1; j <= n; j++) {
                    const cost = a[i - 1] === b[j - 1] ? 0 : 1;
                    dp[i][j] = Math.min(
                        dp[i - 1][j] + 1,       // Hapus
                        dp[i][j - 1] + 1,       // Sisip
                        dp[i - 1][j - 1] + cost // Ganti
                    );
                }
            }
            return dp[m][n];
        }

        // Linear Search O(n) + Saran Koreksi Typo berbasis Dynamic Programming
        function saring() {
            const kata = cari.value.trim().toLowerCase();
            let tampil = 0;

            baris.forEach(tr => {
                const cocok = (tr.dataset.nama + ' ' + tr.dataset.email).toLowerCase().includes(kata) &&
                              (!fPeran.value || tr.dataset.peran === fPeran.value);
                tr.hidden = !cocok;
                if (cocok) tampil++;
            });

            jumlah.textContent = `Menampilkan ${tampil} dari ${baris.length} akun`;

            if (tampil === 0 && kata.length >= 3) {
                let saranTerdekat = null;
                let jarakMin = Infinity;

                baris.forEach(tr => {
                    const namaAsli = tr.dataset.nama;
                    const jarak = levenshteinDP(kata, namaAsli.toLowerCase());
                    if (jarak < jarakMin && jarak <= 4) {
                        jarakMin = jarak;
                        saranTerdekat = namaAsli;
                    }
                });

                if (saranTerdekat) {
                    kosong.innerHTML = `Tidak ada akun yang cocok. Mungkin maksud Anda: <button type="button" id="btnSaranDP" style="background:none;border:none;color:#121a41;font-weight:800;text-decoration:underline;cursor:pointer;font-family:inherit;font-size:inherit;">${saranTerdekat}</button>?`;
                    document.getElementById('btnSaranDP').addEventListener('click', () => {
                        cari.value = saranTerdekat;
                        saring();
                    });
                } else {
                    kosong.textContent = 'Tidak ada akun yang cocok.';
                }
                kosong.hidden = false;
            } else {
                kosong.textContent = 'Tidak ada akun yang cocok.';
                kosong.hidden = tampil !== 0;
            }
        }

        cari.addEventListener('input', saring);
        fPeran.addEventListener('change', saring);
        saring();

        // Kontrol Modal Edit & Hapus
        const modalEdit  = document.getElementById('modalEdit');
        const modalHapus = document.getElementById('modalHapus');

        document.querySelectorAll('.btn-aksi-edit').forEach(btn => {
            btn.addEventListener('click', () => {
                document.getElementById('editIdUser').value       = btn.dataset.id;
                document.getElementById('editNamaUser').value     = btn.dataset.nama;
                document.getElementById('editEmailUser').value    = btn.dataset.email;
                document.getElementById('editPasswordBaru').value = '';
                modalEdit.hidden = false;
            });
        });

        document.querySelectorAll('.btn-aksi-hapus').forEach(btn => {
            btn.addEventListener('click', () => {
                document.getElementById('hapusIdUser').value = btn.dataset.id;
                document.getElementById('teksKonfirmasiHapus').innerHTML =
                    `Kamu akan menghapus akun <strong>${btn.dataset.nama}</strong> (${btn.dataset.email}). Seluruh data event, divisi, pendaftaran, dan pengajuan terkait akun ini juga akan ikut dihapus permanen.`;
                modalHapus.hidden = false;
            });
        });

        document.querySelectorAll('[data-tutup-modal]').forEach(btn => {
            btn.addEventListener('click', () => {
                modalEdit.hidden  = true;
                modalHapus.hidden = true;
            });
        });

        [modalEdit, modalHapus].forEach(modal => {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) modal.hidden = true;
            });
        });
    </script>
</body>
</html>