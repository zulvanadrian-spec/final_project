<?php
require_once __DIR__ . '/../autoload.php';

use pbo_FP\Core\Database;
use pbo_FP\Models\Event;
use pbo_FP\Models\Divisi;

session_start();

if (!isset($_SESSION['id_user'], $_SESSION['id_rekruter']) || $_SESSION['role'] !== 'rekruter') {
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
$daftarDivisi = Divisi::byEvent($id_event);

// Hitung jumlah pendaftar terisi per divisi (yang tidak ditolak)
$db = Database::getConnection();
$stmtTerisi = $db->prepare("
    SELECT id_divisi, COUNT(*) 
    FROM pendaftaran 
    WHERE status_pendaftaran <> 'ditolak' 
    GROUP BY id_divisi
");
$stmtTerisi->execute();
$terisiPerDivisi = $stmtTerisi->fetchAll(\PDO::FETCH_KEY_PAIR);

$error = $_SESSION['error'] ?? null;
$sukses = $_SESSION['sukses'] ?? null;
unset($_SESSION['error'], $_SESSION['sukses']);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Divisi - Sylvara</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/pendaftaran.css">
    <link rel="stylesheet" href="../assets/css/kelola-event.css">
    <link rel="stylesheet" href="../assets/css/kelola-divisi.css?v=2">
</head>

<body>
    <?php include __DIR__ . '/../includes/navbar-rekruter.php'; ?>

    <main class="halaman-pendaftaran halaman-kelola halaman-divisi">
        <section class="isi-dashboard">

            <div class="kepala-halaman">
                <div>
                    <h1>Kelola Divisi</h1>
                    <p><?= htmlspecialchars($event->getNamaEvent()) ?></p>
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

            <div class="tabel-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Nama Divisi</th>
                            <th>Kuota</th>
                            <th>Terisi</th>
                            <th>Simpan Perubahan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($daftarDivisi)): ?>
                            <tr>
                                <td colspan="4" class="kosong">
                                    Belum ada divisi untuk event ini. Tambahkan lewat formulir di bawah.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($daftarDivisi as $d): ?>
                                <?php
                                $idDiv = (int) $d->getIdDivisi();
                                $kuota = (int) $d->getKuota();
                                $terisi = (int) ($terisiPerDivisi[$idDiv] ?? 0);
                                ?>
                                <tr>
                                    <form action="../proses/proses_divisi.php" method="POST">
                                        <input type="hidden" name="id_event" value="<?= $id_event ?>">
                                        <input type="hidden" name="id_divisi" value="<?= $idDiv ?>">
                                        <td data-label="Nama Divisi">
                                            <input type="text" class="input-tabel input-tabel-nama" name="nama_divisi"
                                                value="<?= htmlspecialchars($d->getNamaDivisi()) ?>" required>
                                        </td>
                                        <td data-label="Kuota">
                                            <input type="number" class="input-tabel input-tabel-kuota" name="kuota" min="1"
                                                value="<?= $kuota ?>" required>
                                        </td>
                                        <td data-label="Terisi">
                                            <span class="badge-terisi"><?= $terisi ?> dari <?= $kuota ?></span>
                                        </td>
                                        <td class="sel-aksi" data-label="Aksi">
                                            <button type="submit" name="aksi" value="ubah"
                                                class="aksi aksi-detail">Simpan</button>
                                            <button type="submit" name="aksi" value="hapus" class="aksi aksi-hapus"
                                                formnovalidate
                                                onclick="return confirm('Yakin ingin menghapus divisi ini?')">Hapus</button>
                                        </td>
                                    </form>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <form class="panel-form" action="../proses/proses_divisi.php" method="POST">
                <input type="hidden" name="aksi" value="tambah">
                <input type="hidden" name="id_event" value="<?= $id_event ?>">
                <h2>Tambah Divisi Baru</h2>

                <div class="dua-kolom">
                    <div class="kolom">
                        <label for="nama_divisi">Nama Divisi</label>
                        <input type="text" id="nama_divisi" name="nama_divisi" placeholder="Contoh: Acara / Humas"
                            required>
                    </div>
                    <div class="kolom">
                        <label for="kuota">Kuota (orang)</label>
                        <input type="number" id="kuota" name="kuota" min="1" placeholder="Contoh: 10" required>
                    </div>
                </div>

                <div class="aksi-form">
                    <button type="submit" class="btn-simpan">+ Tambah Divisi</button>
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