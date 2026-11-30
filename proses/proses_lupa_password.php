<?php
require_once __DIR__ . '/../autoload.php';

use pbo_FP\Models\User;
use pbo_FP\Core\Mailer;

session_start();

function kembali($tujuan, $kunci, $pesan) {
    $_SESSION[$kunci] = $pesan;
    header("Location: ../pages/$tujuan");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../pages/lupa_password.php");
    exit;
}

$aksi = $_POST['aksi'] ?? '';

// ==================================================
// 1. KIRIM / KIRIM ULANG KODE OTP KE EMAIL
// ==================================================
if ($aksi === 'kirim_otp') {
    $email = trim($_POST['email'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        kembali('lupa_password.php', 'error', 'Masukkan alamat email yang valid.');
    }

    $userData = User::cariByEmail($email);
    if (!$userData) {
        kembali('lupa_password.php', 'error', 'Email tersebut tidak terdaftar di sistem.');
    }

    $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

    try {
        Mailer::kirimOtpReset($email, $userData['nama_user'], $otp);
    } catch (\Throwable $e) {
        kembali('lupa_password.php', 'error', 'Gagal mengirim email verifikasi: ' . $e->getMessage());
    }

    $_SESSION['reset_pwd'] = [
        'email'        => $email,
        'otp'          => $otp,
        'expired'      => time() + 600,
        'resend_after' => time() + 60,
        'verified'     => false
    ];

    kembali('lupa_password.php?step=verifikasi', 'sukses', 'Kode verifikasi 6 digit telah dikirim ke email kamu. Cek kotak masuk atau folder spam.');
}

// ==================================================
// 2. VERIFIKASI KODE OTP 6 DIGIT
// ==================================================
if ($aksi === 'verifikasi_otp') {
    $resetData = $_SESSION['reset_pwd'] ?? null;
    if (!$resetData) {
        kembali('lupa_password.php', 'error', 'Sesi verifikasi berakhir. Silakan ulangi dari awal.');
    }

    if (time() > $resetData['expired']) {
        unset($_SESSION['reset_pwd']);
        kembali('lupa_password.php', 'error', 'Kode verifikasi sudah kedaluwarsa. Silakan minta kode baru.');
    }

    $kodeInput = preg_replace('/\D/', '', $_POST['kode_otp'] ?? '');
    if (strlen($kodeInput) !== 6) {
        kembali('lupa_password.php?step=verifikasi', 'error', 'Masukkan 6 digit kode verifikasi dengan lengkap.');
    }

    if (!hash_equals($resetData['otp'], $kodeInput)) {
        kembali('lupa_password.php?step=verifikasi', 'error', 'Kode verifikasi salah. Silakan periksa kembali.');
    }

    $_SESSION['reset_pwd']['verified'] = true;
    kembali('lupa_password.php?step=reset', 'sukses', 'Kode terverifikasi. Silakan buat password baru.');
}

// ==================================================
// 3. SIMPAN PASSWORD BARU KE DATABASE
// ==================================================
if ($aksi === 'simpan_password') {
    $resetData = $_SESSION['reset_pwd'] ?? null;
    if (!$resetData || empty($resetData['verified'])) {
        kembali('lupa_password.php', 'error', 'Akses tidak valid. Silakan verifikasi email terlebih dahulu.');
    }

    $passwordBaru       = $_POST['password_baru'] ?? '';
    $konfirmasiPassword = $_POST['konfirmasi_password'] ?? '';

    if (strlen($passwordBaru) < 6) {
        kembali('lupa_password.php?step=reset', 'error', 'Password baru minimal terdiri dari 6 karakter.');
    }

    if ($passwordBaru !== $konfirmasiPassword) {
        kembali('lupa_password.php?step=reset', 'error', 'Konfirmasi password baru tidak cocok.');
    }

    $berhasil = User::ubahPassword($resetData['email'], $passwordBaru);
    if (!$berhasil) {
        kembali('lupa_password.php?step=reset', 'error', 'Gagal memperbarui password. Silakan coba lagi.');
    }

    unset($_SESSION['reset_pwd']);
    kembali('login.php', 'sukses', 'Password berhasil diubah. Silakan masuk dengan password baru.');
}

header("Location: ../pages/lupa_password.php");
exit;