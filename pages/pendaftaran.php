<?php
require_once __DIR__ . '/../autoload.php';

use pbo_FP\Models\Pendaftaran;

session_start();

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'mahasiswa') {
    header("Location: login.php");
    exit;
}

$halaman = 'pendaftaran';
$daftarStatus = Pendaftaran::untukMahasiswa($_SESSION['id_user']);

// Hitung jumlah per status untuk badge filter
$totalSemua    = count($daftarStatus);
$totalMenunggu = 0;
$totalDiterima = 0;
$totalDitolak  = 0;

foreach ($daftarStatus as $item) {
    $stItem = strtolower($item['status_pendaftaran']);
    if ($stItem === 'menunggu') $totalMenunggu++;
    elseif ($stItem === 'diterima') $totalDiterima++;
    elseif ($stItem === 'ditolak') $totalDitolak++;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Saya - Sylvara</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/pendaftaran.css">
</head>

<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <main class="halaman-pendaftaran">
        <section class="isi-dashboard">

            <!-- Header Halaman -->
            <div class="kepala-pendaftaran">
                <div class="kepala-teks">
                    <span class="label-atas">STATUS REKRUTMEN</span>
                    <h1>Riwayat Pendaftaran Saya</h1>
                    <p>Pantau perkembangan seleksi kepanitiaan dan catatan evaluasi dari panitia event.</p>
                </div>
                <a href="events.php" class="btn-cari-event">+ Daftar Event Lain</a>
            </div>

            <!-- Tab Filter Status Interaktif -->
            <div class="filter-status-wrap" role="tablist" aria-label="Filter status pendaftaran">
                <button type="button" class="tab-status is-active" data-filter="semua">
                    Semua <span class="hitung"><?= $totalSemua ?></span>
                </button>
                <button type="button" class="tab-status" data-filter="menunggu">
                    Menunggu <span class="hitung"><?= $totalMenunggu ?></span>
                </button>
                <button type="button" class="tab-status" data-filter="diterima">
                    Diterima <span class="hitung"><?= $totalDiterima ?></span>
                </button>
                <button type="button" class="tab-status" data-filter="ditolak">
                    Ditolak <span class="hitung"><?= $totalDitolak ?></span>
                </button>
            </div>

            <!-- Tabel / Kartu Riwayat -->
            <div class="tabel-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Event</th>
                            <th>Divisi</th>
                            <th>Tanggal Daftar</th>
                            <th>Status</th>
                            <th>Catatan Panitia</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-pendaftaran">
                        <?php if (empty($daftarStatus)): ?>
                            <tr class="baris-kosong-awal">
                                <td colspan="6" class="sel-kosong">
                                    <div class="kosong-box">
                                        <strong>Belum ada riwayat pendaftaran</strong>
                                        <p>Kamu belum mendaftar ke kepanitiaan event mana pun saat ini.</p>
                                        <a href="events.php" class="btn-cari-event">Jelajahi Event</a>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($daftarStatus as $s): ?>
                                <?php
                                    $st = strtolower($s['status_pendaftaran']);
                                    $catatan = trim($s['catatan'] ?? '');
                                    $inisial = strtoupper(substr($s['nama_event'], 0, 2));
                                ?>
                                <tr class="baris-data <?= $st === 'ditolak' ? 'ditolak' : '' ?>" data-status="<?= htmlspecialchars($st) ?>">
                                    <td data-label="Event">
                                        <div class="info-event-sel">
                                            <div class="inisial-event"><?= htmlspecialchars($inisial) ?></div>
                                            <div>
                                                <span class="utama"><?= htmlspecialchars($s['nama_event']) ?></span>
                                                <?php if (!empty($s['tanggal_event'])): ?>
                                                    <span class="sub">Pelaksanaan: <?= htmlspecialchars($s['tanggal_event']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td data-label="Divisi">
                                        <span class="badge-divisi"><?= htmlspecialchars($s['nama_divisi']) ?></span>
                                    </td>
                                    <td data-label="Tanggal Daftar" class="teks-tanggal">
                                        <?= htmlspecialchars($s['tanggal_pendaftaran']) ?>
                                    </td>
                                    <td data-label="Status">
                                        <span class="status <?= htmlspecialchars($st) ?>">
                                            <?= htmlspecialchars(ucfirst($st)) ?>
                                        </span>
                                    </td>
                                    <td data-label="Catatan" class="catatan <?= $catatan === '' ? 'kosong-catatan' : '' ?>">
                                        <?= $catatan !== '' ? htmlspecialchars($catatan) : 'Belum ada catatan' ?>
                                    </td>
                                    <td data-label="Aksi" class="sel-aksi">
                                        <?php if (!empty($s['id_event'])): ?>
                                            <a href="detail_event.php?id=<?= (int) $s['id_event'] ?>" class="aksi aksi-detail">Lihat Event</a>
                                        <?php else: ?>
                                            <span class="strip-kosong">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <!-- Pesan jika hasil filter kosong -->
                <div id="pesan-filter-kosong" class="kosong-box" hidden>
                    <strong>Tidak ada pendaftaran dengan status ini</strong>
                    <p>Coba pilih kategori status lainnya di atas.</p>
                </div>
            </div>

        </section>
    </main>

    <script>
        document.addEventListener("DOMContentLoaded", () => {
            const tabs = document.querySelectorAll(".tab-status");
            const barisData = document.querySelectorAll(".baris-data");
            const pesanKosong = document.getElementById("pesan-filter-kosong");

            tabs.forEach((tab) => {
                tab.addEventListener("click", () => {
                    tabs.forEach((t) => t.classList.remove("is-active"));
                    tab.classList.add("is-active");

                    const filter = tab.dataset.filter;
                    let jumlahTampil = 0;

                    barisData.forEach((baris, idx) => {
                        const cocok = filter === "semua" || baris.dataset.status === filter;
                        baris.style.display = cocok ? "" : "none";
                        if (cocok) {
                            baris.style.animationDelay = `${idx * 0.05}s`;
                            jumlahTampil++;
                        }
                    });

                    if (pesanKosong && barisData.length > 0) {
                        pesanKosong.hidden = jumlahTampil !== 0;
                    }
                });
            });
        });
    </script>
</body>

</html>