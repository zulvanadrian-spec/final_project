<?php
require_once __DIR__ . '/../autoload.php';

use pbo_FP\Models\Event;

session_start();

if (!isset($_SESSION['id_rekruter']) || $_SESSION['role'] !== 'rekruter') {
    header("Location: login.php");
    exit;
}

$id_event = (int) ($_GET['id'] ?? 0);
$event = Event::cari($id_event);

if (!$event || !Event::milikRekruterIni($id_event, $_SESSION['id_rekruter'])) {
    header("Location: kelola_event.php");
    exit;
}

$halaman = 'event';
$statusSaatIni = $event->getStatusEvent();

$error  = $_SESSION['error'] ?? null;
$sukses = $_SESSION['sukses'] ?? null;
unset($_SESSION['error'], $_SESSION['sukses']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ubah Event - Sylvara</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/pendaftaran.css">
    <link rel="stylesheet" href="../assets/css/kelola-event.css">
    <link rel="stylesheet" href="../assets/css/kelola-divisi.css?v=3">
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar-rekruter.php'; ?>

    <main class="halaman-pendaftaran halaman-kelola halaman-divisi">
        <section class="isi-dashboard">

            <div class="kepala-halaman">
                <div>
                    <h1>Ubah Event</h1>
                    <p>Perbarui informasi dasar dan status rekrutmen event.</p>
                </div>
            </div>

            <?php if ($sukses): ?>
                <div class="info-sukses">
                    <?= htmlspecialchars($sukses) ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="info-galat">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form class="panel-form" action="../proses/proses_event.php" method="POST">
                <input type="hidden" name="aksi" value="ubah">
                <input type="hidden" name="id_event" value="<?= $id_event ?>">
                <h2>Detail Event</h2>

                <div class="dua-kolom">
                    <div class="kolom">
                        <label for="nama_event">Nama Event</label>
                        <input type="text" id="nama_event" name="nama_event" value="<?= htmlspecialchars($event->getNamaEvent()) ?>" required>
                    </div>
                    <div class="kolom">
                        <label for="tanggal_event">Tanggal Event</label>
                        <input type="date" id="tanggal_event" name="tanggal_event" value="<?= htmlspecialchars($event->getTanggalEvent()) ?>" required>
                    </div>
                </div>

                <div class="kolom">
                    <label for="status_event">Status Event</label>
                    <select id="status_event" name="status_event">
                        <option value="direncanakan" <?= $statusSaatIni === 'direncanakan' ? 'selected' : '' ?>>Direncanakan</option>
                        <option value="open_recruitment" <?= $statusSaatIni === 'open_recruitment' ? 'selected' : '' ?>>Open Recruitment</option>
                        <option value="selesai" <?= $statusSaatIni === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                    </select>
                </div>

                <div class="aksi-form">
                    <a href="kelola_event.php" class="btn-batal-form">Batal</a>
                    <button type="submit" class="btn-simpan">Simpan Perubahan</button>
                </div>
            </form>

            <div class="baris-kembali-bawah">
                <a href="kelola_event.php" class="kembali">&larr; Kembali</a>
            </div>

        </section>
    </main>

    <script src="../assets/js/dashboard.js"></script>
</body>
</html>