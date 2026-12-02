<?php
require_once __DIR__ . '/../autoload.php';

use pbo_FP\Core\Database;

session_start();

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'mahasiswa') {
    header("Location: login.php");
    exit;
}

$halaman = 'profil';
$db = Database::getConnection();

$stmt = $db->prepare("
    SELECT u.nama_user, u.email, m.nim, m.tanggal_lahir, m.jenis_kelamin, m.no_hp, m.prodi, m.angkatan 
    FROM user u 
    JOIN mahasiswa m ON m.id_user = u.id_user 
    WHERE u.id_user = ?
");
$stmt->execute([$_SESSION['id_user']]);
$profil = $stmt->fetch(\PDO::FETCH_ASSOC);

$gender  = $profil['jenis_kelamin'] ?? 'laki-laki';
$nama    = $profil['nama_user'] ?? 'Mahasiswa';
$inisial = strtoupper(substr($nama, 0, 2));

$error  = $_SESSION['error'] ?? null;
$sukses = $_SESSION['sukses'] ?? null;
unset($_SESSION['error'], $_SESSION['sukses']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil - Sylvara</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/profil.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <main class="halaman-profil">
        <section class="isi-dashboard">
            <div class="profil-container">

                <!-- Kartu Header Identitas -->
                <div class="profil-banner">
                    <div class="profil-avatar"><?= htmlspecialchars($inisial) ?></div>
                    <div class="profil-ringkas">
                        <span class="label-akun">AKUN MAHASISWA</span>
                        <h1><?= htmlspecialchars($nama) ?></h1>
                        <p><?= htmlspecialchars($profil['email'] ?? '') ?></p>
                        <div class="profil-badges">
                            <?php if (!empty($profil['nim'])): ?>
                                <span class="badge-info">NIM: <?= htmlspecialchars($profil['nim']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($profil['prodi'])): ?>
                                <span class="badge-info"><?= htmlspecialchars($profil['prodi']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($profil['angkatan'])): ?>
                                <span class="badge-info">Angkatan <?= htmlspecialchars($profil['angkatan']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Form Edit Profil -->
                <form action="../proses/proses_profile.php" method="post" class="profil-form" id="form-profil">

                    <?php if ($sukses): ?>
                        <div class="alert-profil alert-sukses">
                            <?= htmlspecialchars($sukses) ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                        <div class="alert-profil alert-error">
                            <?= htmlspecialchars($error) ?>
                        </div>
                    <?php endif; ?>

                    <div class="grup-bagian">
                        <div class="judul-bagian">
                            <h2>Data Pribadi</h2>
                            <p>Informasi identitas dasar yang digunakan saat mendaftar kepanitiaan.</p>
                        </div>

                        <div class="grid-dua">
                            <div class="kolom">
                                <label for="nama">Nama lengkap</label>
                                <input type="text" id="nama" name="nama" value="<?= htmlspecialchars($profil['nama_user'] ?? '') ?>" required>
                            </div>

                            <div class="kolom">
                                <label for="lahir">Tanggal lahir</label>
                                <input type="date" id="lahir" name="lahir" value="<?= htmlspecialchars($profil['tanggal_lahir'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="kolom">
                            <span class="label-teks">Jenis kelamin</span>
                            <div class="pilihan">
                                <label class="opsi">
                                    <input type="radio" name="gender" value="laki-laki" <?= $gender === 'laki-laki' ? 'checked' : '' ?>>
                                    <span><i class="titik"></i>Laki-laki</span>
                                </label>
                                <label class="opsi">
                                    <input type="radio" name="gender" value="perempuan" <?= $gender === 'perempuan' ? 'checked' : '' ?>>
                                    <span><i class="titik"></i>Perempuan</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="grup-bagian">
                        <div class="judul-bagian">
                            <h2>Detail Kontak</h2>
                            <p>Pastikan nomor WhatsApp dan email aktif agar panitia mudah menghubungi kamu.</p>
                        </div>

                        <div class="grid-dua">
                            <div class="kolom">
                                <label for="hp">Nomor HP / WhatsApp</label>
                                <input type="tel" id="hp" name="hp" placeholder="+62 812 3456 7890" value="<?= htmlspecialchars($profil['no_hp'] ?? '') ?>">
                            </div>

                            <div class="kolom">
                                <label for="email">Email</label>
                                <input type="email" id="email" name="email" value="<?= htmlspecialchars($profil['email'] ?? '') ?>" required>
                            </div>
                        </div>
                    </div>

                    <div class="grup-bagian">
                        <div class="judul-bagian">
                            <h2>Detail Akademik</h2>
                            <p>Data kemahasiswaan untuk verifikasi peserta kepanitiaan kampus.</p>
                        </div>

                        <div class="grid-dua">
                            <div class="kolom">
                                <label for="nim">NIM</label>
                                <input type="text" id="nim" name="nim" value="<?= htmlspecialchars($profil['nim'] ?? '') ?>" required>
                            </div>

                            <div class="kolom">
                                <label for="angkatan">Angkatan</label>
                                <input type="text" id="angkatan" name="angkatan" placeholder="Contoh: 2024" value="<?= htmlspecialchars($profil['angkatan'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="kolom">
                            <label for="prodi">Program studi</label>
                            <input type="text" id="prodi" name="prodi" placeholder="Contoh: Teknik Informatika" value="<?= htmlspecialchars($profil['prodi'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="aksi-form">
                        <button type="submit" class="btn-simpan" id="btn-simpan">Simpan Perubahan</button>
                    </div>
                </form>

            </div>
        </section>
    </main>

    <script>
        document.addEventListener("DOMContentLoaded", () => {
            const form = document.getElementById("form-profil");
            const btn = document.getElementById("btn-simpan");

            if (form && btn) {
                form.addEventListener("submit", () => {
                    btn.textContent = "Menyimpan...";
                    btn.style.opacity = "0.85";
                });
            }
        });
    </script>
</body>
</html>