<?php
require_once __DIR__ . '/../autoload.php';

use pbo_FP\Core\Database;
use pbo_FP\Models\User;

session_start();

function kembali($tujuan, $kunci, $pesan)
{
    $_SESSION[$kunci] = $pesan;
    header("Location: ../pages/$tujuan");
    exit;
}

// Fungsi polimorfik: menerima objek turunan User (Admin, Mahasiswa, atau Rekruter)
function selesaikanLogin(User $pengguna): void
{
    $pengguna->simpanSession();
    header("Location: ../pages/" . $pengguna->getDashboardUrl());
    exit;
}

// 1. Pastikan hanya diakses lewat form (POST)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../pages/login.php");
    exit;
}

// 2. Tangkap dan validasi input form
$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    kembali('login.php', 'error', 'Email dan password wajib diisi.');
}

// 3. Autentikasi secara polimorfik (mengembalikan objek Admin / Mahasiswa / Rekruter)
$pengguna = User::autentikasi($email, $password);

if ($pengguna !== null) {
    selesaikanLogin($pengguna);
}

// 4. Jika autentikasi mengembalikan null, cek penyebab spesifik untuk pesan error
$db = Database::getConnection();
$stmt = $db->prepare("SELECT id_user, password, role FROM user WHERE email = ?");
$stmt->execute([$email]);
$userData = $stmt->fetch(\PDO::FETCH_ASSOC);

if (!$userData) {
    kembali('login.php', 'error', 'Email tidak terdaftar.');
}

if (!password_verify($password, $userData['password'])) {
    kembali('login.php', 'error', 'Password salah.');
}

// Cek status pengajuan jika akun rekruter belum di-ACC admin atau ditolak
$stmtPengajuan = $db->prepare("SELECT status_pengajuan, catatan FROM pengajuan_rekruter WHERE id_user = ?");
$stmtPengajuan->execute([$userData['id_user']]);
$pengajuan = $stmtPengajuan->fetch(\PDO::FETCH_ASSOC);

if ($pengajuan) {
    if ($pengajuan['status_pengajuan'] === 'menunggu') {
        kembali('login.php', 'error', 'Akun rekruter kamu masih menunggu persetujuan admin.');
    }

    $alasan = trim($pengajuan['catatan'] ?? '');
    $pesanTolak = 'Pengajuan akun rekruter kamu ditolak.';
    if ($alasan !== '') {
        $pesanTolak .= ' Alasan: ' . $alasan;
    }
    kembali('login.php', 'error', $pesanTolak);
}

kembali('login.php', 'error', 'Akun tidak memiliki role yang valid.');