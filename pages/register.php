<?php
require_once __DIR__ . '/../autoload.php';
session_start();

// pesan error dari proses_register.php (kalau ada), tampil sekali lalu dihapus
$error = $_SESSION['error'] ?? null;
unset($_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - Rekruterin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/login.css">
</head>

<body>
    <main class="login-halaman">
        <div class="login-kartu">

            <div class="login-sisi">
                <h2>Mulai perjalananmu bersama kami</h2>
                <p>Buat akun untuk mendaftar ke berbagai kepanitiaan kampus dan memantau status pendaftaranmu di satu
                    tempat.</p>
            </div>

            <form class="login-form" id="form-daftar" action="../proses/proses_register.php" method="post"
                enctype="multipart/form-data">
                <h1>Daftar</h1>
                <p class="sub">Isi data dirimu dengan benar.</p>

                <?php if ($error): ?>
                    <div
                        style="background: #fee2e2; color: #b91c1c; padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 14px;">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <fieldset class="peran">
                    <legend>Pilih Peran Akun</legend>
                    <p class="peran-petunjuk">Klik salah satu kartu di bawah sesuai tujuan pendaftaranmu.</p>

                    <div class="peran-grid">
                        <label class="peran-opsi">
                            <input type="radio" name="peran" value="mahasiswa" checked>
                            <span class="peran-card">
                                <span class="peran-header">
                                    <strong>Mahasiswa</strong>
                                    <span class="radio-dot"></span>
                                </span>
                                <small>Untuk mendaftar sebagai anggota/panitia kegiatan</small>
                            </span>
                        </label>

                        <label class="peran-opsi">
                            <input type="radio" name="peran" value="rekruter">
                            <span class="peran-card">
                                <span class="peran-header">
                                    <strong>Rekruter</strong>
                                    <span class="radio-dot"></span>
                                </span>
                                <small>Untuk membuat event sekaligus membuka rekruitmen kepanitiaan (butuh ACC admin)</small>
                            </span>
                        </label>
                    </div>
                </fieldset>

                <div class="kolom">
                    <label for="nama">Nama lengkap</label>
                    <input type="text" id="nama" name="nama" placeholder="Nama sesuai KTM" required>
                </div>

                <div class="dua-kolom">
                    <div class="kolom" id="kolom-nim">
                        <label for="nim">NIM</label>
                        <input type="text" id="nim" name="nim" placeholder="Nomor induk" required>
                    </div>
                    <div class="kolom">
                        <label for="prodi">Program studi</label>
                        <input type="text" id="prodi" name="prodi" placeholder="Contoh: Informatika" required>
                    </div>
                </div>

                <div class="kolom" id="kolom-no-hp">
                    <label for="no_hp">Nomor HP / WhatsApp</label>
                    <input type="tel" id="no_hp" name="no_hp" placeholder="Contoh: 081234567890" required>
                </div>

                <div class="kolom">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="nama@email.com" required>
                </div>

                <div class="kolom">
                    <label for="password">Password</label>
                    <div class="input-password">
                        <input type="password" id="password" name="password" placeholder="Minimal 8 karakter"
                            minlength="8" required>
                        <button type="button" class="lihat" id="lihat" aria-label="Tampilkan password">Lihat</button>
                    </div>
                </div>

                <div class="kolom">
                    <label for="konfirmasi">Ulangi password</label>
                    <input type="password" id="konfirmasi" name="konfirmasi" placeholder="Ketik ulang password"
                        required>
                    <p class="pesan-error" id="pesan-error"></p>
                </div>

                <div class="kolom" id="kolom-berkas" hidden>
                    <label for="berkas">Bukti verifikasi rekruter</label>
                    <input type="file" id="berkas" name="berkas" accept="image/png,image/jpeg,application/pdf">
                    <p class="petunjuk" style="font-size: xx-small">Unggah SK kepanitiaan atau surat tugas (PNG, JPG, atau PDF, maksimal 2 MB).
                        Akunmu aktif setelah admin memeriksanya.</p>
                    <p class="pesan-error" id="error-berkas" hidden></p>
                </div>

                <button type="submit" class="btn-submit">Buat Akun</button>

                <p class="pindah">Sudah punya akun? <a href="login.php">Login di sini</a></p>
            </form>

        </div>
    </main>
    <script src="../assets/js/script.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", () => {
            const radioPeran = document.querySelectorAll('input[name="peran"]');
            const kolomNoHp = document.getElementById("kolom-no-hp");
            const inputNoHp = document.getElementById("no_hp");

            function aturKolomNoHp() {
                const terpilih = document.querySelector('input[name="peran"]:checked');
                const isMahasiswa = !terpilih || terpilih.value === "mahasiswa";
                kolomNoHp.hidden = !isMahasiswa;
                inputNoHp.required = isMahasiswa;
                if (!isMahasiswa) inputNoHp.value = "";
            }

            radioPeran.forEach((r) => r.addEventListener("change", aturKolomNoHp));
            aturKolomNoHp();
        });
    </script>
</body>

</html>