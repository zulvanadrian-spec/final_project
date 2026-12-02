<?php
require_once __DIR__ . '/../autoload.php';
session_start();

$step = $_GET['step'] ?? 'email';
$error = $_SESSION['error'] ?? null;
$sukses = $_SESSION['sukses'] ?? null;
unset($_SESSION['error'], $_SESSION['sukses']);

$resetData = $_SESSION['reset_pwd'] ?? null;

// Guard alur step agar tidak loncat tanpa proses sebelumnya
if ($step === 'verifikasi' && (!$resetData || empty($resetData['email']))) {
    header("Location: lupa_password.php");
    exit;
}

if ($step === 'reset' && (!$resetData || empty($resetData['verified']))) {
    header("Location: lupa_password.php");
    exit;
}

$sisaDetikKirimUlang = 0;
if ($resetData && isset($resetData['resend_after'])) {
    $sisaDetikKirimUlang = max(0, $resetData['resend_after'] - time());
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - Sylvara</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/login.css">
    <style>
        .langkah-reset {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 20px;
            font-size: 12px;
            font-weight: 600;
            color: #94a3b8;
        }

        .langkah-reset .item {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .langkah-reset .angka {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #e2e8f0;
            color: #475569;
            font-size: 11px;
            font-weight: 700;
        }

        .langkah-reset .item.aktif {
            color: #121a41;
        }

        .langkah-reset .item.aktif .angka {
            background: #121a41;
            color: #D4AF37;
        }

        .langkah-reset .item.selesai {
            color: #15803d;
        }

        .langkah-reset .item.selesai .angka {
            background: #dcfce7;
            color: #15803d;
        }

        .langkah-reset .garis {
            flex: 1;
            height: 2px;
            background: #e2e8f0;
        }

        .otp-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 8px;
            margin-top: 6px;
        }

        .otp-box {
            width: 100%;
            height: 48px;
            text-align: center;
            font-size: 20px;
            font-weight: 700;
            color: #121a41;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            background: #f8fafc;
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .otp-box:focus {
            border-color: #D4AF37;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.22);
        }

        .baris-ulang {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 12px;
            font-size: 13px;
            color: #64748b;
        }

        .btn-ulang {
            background: none;
            border: none;
            padding: 0;
            font: inherit;
            font-weight: 700;
            color: #121a41;
            cursor: pointer;
            text-decoration: underline;
        }

        .btn-ulang:disabled {
            color: #94a3b8;
            text-decoration: none;
            cursor: not-allowed;
        }
    </style>
</head>

<body>
    <main class="login-halaman">
        <div class="login-kartu">

            <div class="login-sisi">
                <h2>Pemulihan Akun</h2>
                <p>Ikuti langkah verifikasi singkat untuk mengatur ulang password akun Sylvara kamu dengan aman.</p>
            </div>

            <div class="login-form">
                <div class="langkah-reset" aria-label="Tahapan reset password">
                    <span class="item <?= $step === 'email' ? 'aktif' : 'selesai' ?>">
                        <span class="angka">1</span> Email
                    </span>
                    <span class="garis"></span>
                    <span class="item <?= $step === 'verifikasi' ? 'aktif' : ($step === 'reset' ? 'selesai' : '') ?>">
                        <span class="angka">2</span> Verifikasi
                    </span>
                    <span class="garis"></span>
                    <span class="item <?= $step === 'reset' ? 'aktif' : '' ?>">
                        <span class="angka">3</span> Password Baru
                    </span>
                </div>

                <?php if ($error): ?>
                    <div class="alert-getar"
                        style="background: #fee2e2; color: #b91c1c; padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 14px;">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <?php if ($sukses): ?>
                    <div
                        style="background: #dcfce7; color: #15803d; padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 14px;">
                        <?= htmlspecialchars($sukses) ?>
                    </div>
                <?php endif; ?>

                <?php if ($step === 'email'): ?>
                    <h1>Lupa Password</h1>
                    <p class="sub">Masukkan email terdaftar untuk menerima kode verifikasi 6 digit.</p>

                    <form action="../proses/proses_lupa_password.php" method="post" id="formStepEmail">
                        <input type="hidden" name="aksi" value="kirim_otp">

                        <div class="kolom">
                            <label for="email">Email Terdaftar</label>
                            <input type="email" id="email" name="email" placeholder="nama@email.com" required autofocus>
                        </div>

                        <button type="submit" class="btn-submit" id="btnSubmit">Kirim Kode Verifikasi</button>
                    </form>

                <?php elseif ($step === 'verifikasi'): ?>
                    <h1>Verifikasi Kode</h1>
                    <p class="sub">
                        Masukkan 6 digit kode verifikasi yang dikirim ke
                        <strong><?= htmlspecialchars($resetData['email']) ?></strong>.
                    </p>

                    <form action="../proses/proses_lupa_password.php" method="post" id="formOtp">
                        <input type="hidden" name="aksi" value="verifikasi_otp">
                        <input type="hidden" name="kode_otp" id="kode_otp">

                        <div class="kolom">
                            <label>Kode Verifikasi (6 Digit)</label>
                            <div class="otp-grid" id="otpGrid">
                                <input type="text" inputmode="numeric" maxlength="1" class="otp-box" required autofocus>
                                <input type="text" inputmode="numeric" maxlength="1" class="otp-box" required>
                                <input type="text" inputmode="numeric" maxlength="1" class="otp-box" required>
                                <input type="text" inputmode="numeric" maxlength="1" class="otp-box" required>
                                <input type="text" inputmode="numeric" maxlength="1" class="otp-box" required>
                                <input type="text" inputmode="numeric" maxlength="1" class="otp-box" required>
                            </div>
                        </div>

                        <button type="submit" class="btn-submit" id="btnSubmit">Verifikasi Kode</button>
                    </form>

                    <div class="baris-ulang">
                        <a href="lupa_password.php" style="color: #64748b; text-decoration: none;">Ganti email</a>
                        <form action="../proses/proses_lupa_password.php" method="post" style="display: inline;">
                            <input type="hidden" name="aksi" value="kirim_otp">
                            <input type="hidden" name="email" value="<?= htmlspecialchars($resetData['email']) ?>">
                            <button type="submit" class="btn-ulang" id="btnKirimUlang" <?= $sisaDetikKirimUlang > 0 ? 'disabled' : '' ?>>
                                <?= $sisaDetikKirimUlang > 0 ? "Kirim ulang ({$sisaDetikKirimUlang}d)" : 'Kirim ulang kode' ?>
                            </button>
                        </form>
                    </div>

                <?php elseif ($step === 'reset'): ?>
                    <h1>Buat Password Baru</h1>
                    <p class="sub">Silakan buat password baru untuk akun
                        <strong><?= htmlspecialchars($resetData['email']) ?></strong>.
                    </p>

                    <form action="../proses/proses_lupa_password.php" method="post" id="formResetPwd">
                        <input type="hidden" name="aksi" value="simpan_password">

                        <div class="kolom">
                            <label for="password_baru">Password Baru</label>
                            <div class="input-password">
                                <input type="password" id="password_baru" name="password_baru" minlength="6"
                                    placeholder="Minimal 6 karakter" required autofocus>
                                <button type="button" class="lihat" data-target="password_baru">Lihat</button>
                            </div>
                        </div>

                        <div class="kolom">
                            <label for="konfirmasi_password">Konfirmasi Password Baru</label>
                            <div class="input-password">
                                <input type="password" id="konfirmasi_password" name="konfirmasi_password" minlength="6"
                                    placeholder="Ulangi password baru" required>
                                <button type="button" class="lihat" data-target="konfirmasi_password">Lihat</button>
                            </div>
                        </div>

                        <button type="submit" class="btn-submit" id="btnSubmit">Simpan Password Baru</button>
                    </form>
                <?php endif; ?>

                <p class="pindah">Ingat password kamu? <a href="login.php">Kembali ke Login</a></p>
            </div>

        </div>
    </main>

    <script>
        document.addEventListener("DOMContentLoaded", () => {
            // 1. Auto-focus & paste handler untuk 6 kotak OTP
            const otpBoxes = [...document.querySelectorAll(".otp-box")];
            const hiddenOtp = document.getElementById("kode_otp");
            const formOtp = document.getElementById("formOtp");

            if (otpBoxes.length > 0 && formOtp) {
                const gabungOtp = () => {
                    hiddenOtp.value = otpBoxes.map(b => b.value).join("");
                };

                otpBoxes.forEach((box, idx) => {
                    box.addEventListener("input", (e) => {
                        box.value = box.value.replace(/\D/g, "").slice(0, 1);
                        gabungOtp();
                        if (box.value && idx < otpBoxes.length - 1) {
                            otpBoxes[idx + 1].focus();
                        }
                    });

                    box.addEventListener("keydown", (e) => {
                        if (e.key === "Backspace" && !box.value && idx > 0) {
                            otpBoxes[idx - 1].focus();
                        }
                    });

                    box.addEventListener("paste", (e) => {
                        e.preventDefault();
                        const pasted = (e.clipboardData.getData("text") || "").replace(/\D/g, "").slice(0, 6);
                        pasted.split("").forEach((digit, i) => {
                            if (otpBoxes[i]) otpBoxes[i].value = digit;
                        });
                        gabungOtp();
                        const nextIdx = Math.min(pasted.length, otpBoxes.length - 1);
                        otpBoxes[nextIdx].focus();
                    });
                });

                formOtp.addEventListener("submit", () => {
                    gabungOtp();
                });
            }

            // 2. Hitung mundur tombol kirim ulang OTP
            const btnUlang = document.getElementById("btnKirimUlang");
            let sisa = <?= (int) $sisaDetikKirimUlang ?>;
            if (btnUlang && sisa > 0) {
                const timer = setInterval(() => {
                    sisa--;
                    if (sisa <= 0) {
                        clearInterval(timer);
                        btnUlang.disabled = false;
                        btnUlang.textContent = "Kirim ulang kode";
                    } else {
                        btnUlang.textContent = `Kirim ulang (${sisa}d)`;
                    }
                }, 1000);
            }

            // 3. Toggle Lihat / Sembunyi pada form password baru
            document.querySelectorAll(".lihat[data-target]").forEach(btn => {
                btn.addEventListener("click", () => {
                    const input = document.getElementById(btn.dataset.target);
                    if (!input) return;
                    const tersembunyi = input.type === "password";
                    input.type = tersembunyi ? "text" : "password";
                    btn.textContent = tersembunyi ? "Sembunyi" : "Lihat";
                    input.focus();
                });
            });
        });
    </script>
</body>

</html>