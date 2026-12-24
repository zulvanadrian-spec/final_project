<?php
require_once __DIR__ . '/../autoload.php';

use pbo_FP\Core\Database;
use pbo_FP\Models\Event;

session_start();

function kembali($kunci, $pesan) {
    $_SESSION[$kunci] = $pesan;
    header("Location: ../pages/kelola_event.php");
    exit;
}

function validasiEvent($nama, $tanggal, $status) {
    $tgl = DateTime::createFromFormat('Y-m-d', $tanggal);

    if ($nama === '' || strlen($nama) > 150) return 'Nama event wajib diisi (maksimal 150 karakter).';
    if (!$tgl || $tgl->format('Y-m-d') !== $tanggal) return 'Tanggal tidak valid.';
    if (!in_array($status, ['direncanakan', 'open_recruitment', 'selesai'], true)) return 'Status tidak valid.';

    return null;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST'
    || !isset($_SESSION['id_user'], $_SESSION['id_rekruter'])
    || ($_SESSION['role'] ?? '') !== 'rekruter') {
    header("Location: ../pages/login.php");
    exit;
}

$aksi = $_POST['aksi'] ?? '';

if ($aksi === 'tambah') {
    $nama    = trim($_POST['nama_event'] ?? '');
    $tanggal = $_POST['tanggal_event'] ?? '';
    $status  = $_POST['status_event'] ?? '';

    $pesan = validasiEvent($nama, $tanggal, $status);
    if ($pesan) {
        kembali('error', $pesan);
    }

    // Kumpulkan daftar divisi yang valid dari form
    $rawNamaDivisi = $_POST['nama_divisi'] ?? [];
    $rawKuota      = $_POST['kuota'] ?? [];
    $daftarDivisi  = [];

    foreach ($rawNamaDivisi as $i => $namaDiv) {
        $namaDiv = trim($namaDiv);
        $kuota   = (int) ($rawKuota[$i] ?? 0);

        if ($namaDiv === '') continue;
        if (strlen($namaDiv) > 100) {
            kembali('error', 'Nama divisi maksimal 100 karakter.');
        }
        if ($kuota < 1) {
            kembali('error', 'Kuota setiap divisi minimal 1 orang.');
        }

        $daftarDivisi[] = [
            'nama'  => $namaDiv,
            'kuota' => $kuota,
        ];
    }

    if (empty($daftarDivisi)) {
        kembali('error', 'Minimal masukkan 1 divisi yang dibutuhkan.');
    }

    $db = Database::getConnection();

    try {
        $db->beginTransaction();

        if (!Event::tambahEvent($_SESSION['id_rekruter'], $nama, $tanggal, $status)) {
            $db->rollBack();
            kembali('error', 'Gagal menyimpan event.');
        }

        $idEventBaru = (int) $db->lastInsertId();
        $stmtDivisi  = $db->prepare("INSERT INTO divisi (id_event, nama_divisi, kuota) VALUES (?, ?, ?)");

        foreach ($daftarDivisi as $div) {
            $stmtDivisi->execute([$idEventBaru, $div['nama'], $div['kuota']]);
        }

        $db->commit();
        kembali('sukses', 'Event beserta ' . count($daftarDivisi) . ' divisi berhasil ditambahkan.');
    } catch (\Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        kembali('error', 'Terjadi kesalahan saat menyimpan event dan divisi.');
    }
}

if ($aksi === 'ubah') {
    $id_event = (int) ($_POST['id_event'] ?? 0);
    $nama     = trim($_POST['nama_event'] ?? '');
    $tanggal  = $_POST['tanggal_event'] ?? '';
    $status   = $_POST['status_event'] ?? '';

    $pesan = validasiEvent($nama, $tanggal, $status);
    if ($pesan) {
        kembali('error', $pesan);
    }

    if (Event::ubahEvent($id_event, $_SESSION['id_rekruter'], $nama, $tanggal, $status)) {
        kembali('sukses', 'Event berhasil diubah.');
    }
    kembali('error', 'Event tidak ditemukan.');
}

if ($aksi === 'hapus') {
    $id_event    = (int) ($_POST['id_event'] ?? 0);
    $id_rekruter = (int) $_SESSION['id_rekruter'];

    // 1. Pastikan event memang ada dan milik rekruter ini
    if (!Event::milikRekruterIni($id_event, $id_rekruter)) {
        kembali('error', 'Event tidak ditemukan.');
    }

    // 2. Cek langsung apakah masih ada pendaftar di divisi mana pun
    $db = Database::getConnection();
    $stmtCek = $db->prepare("
        SELECT COUNT(*)
        FROM pendaftaran p
        JOIN divisi d ON d.id_divisi = p.id_divisi
        WHERE d.id_event = ?
    ");
    $stmtCek->execute([$id_event]);

    if ((int) $stmtCek->fetchColumn() > 0) {
        kembali('error', 'Event tidak bisa dihapus karena sudah ada pendaftar.');
    }

    try {
        if (Event::hapusEvent($id_event, $id_rekruter)) {
            kembali('sukses', 'Event berhasil dihapus.');
        }
        kembali('error', 'Event gagal dihapus.');
    } catch (\PDOException $e) {
        if ((string) $e->getCode() === '23000') {
            kembali('error', 'Event tidak bisa dihapus karena sudah ada pendaftar.');
        }
        throw $e;
    }
}

kembali('error', 'Aksi tidak dikenal.');