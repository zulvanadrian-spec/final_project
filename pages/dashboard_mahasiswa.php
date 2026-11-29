<?php
require_once __DIR__ . '/../autoload.php';

use pbo_FP\Models\Pendaftaran;
use pbo_FP\Models\Event;

session_start();

// Cek apakah user sudah login dan benar-benar mahasiswa
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'mahasiswa') {
    header("Location: login.php");
    exit;
}

$halaman = 'dashboard';
$daftarStatus = Pendaftaran::untukMahasiswa($_SESSION['id_user']);
$semuaEvent   = Event::semua();

// Hitung ringkasan status pendaftaran dari database
$totalPendaftaran = count($daftarStatus);
$jumlahMenunggu   = 0;
$jumlahDiterima   = 0;
$jumlahDitolak    = 0;

foreach ($daftarStatus as $s) {
    if ($s['status_pendaftaran'] === 'menunggu') $jumlahMenunggu++;
    elseif ($s['status_pendaftaran'] === 'diterima') $jumlahDiterima++;
    elseif ($s['status_pendaftaran'] === 'ditolak') $jumlahDitolak++;
}

// Ambil maksimal 3 pendaftaran terbaru & 3 event terbaru untuk ditampilkan di dashboard
$pendaftaranTerbaru = array_slice($daftarStatus, 0, 3);
$eventTerbaru       = array_slice($semuaEvent, 0, 3);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sylvara</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <main class="halaman-dashboard">
        <section class="isi-dashboard">

            <div class="bento-grid">
                <!-- KOLOM KIRI: Sambutan & Event Buka -->
                <div class="kolom-utama">

                    <div class="kontainer-sambutan">
                        <div class="sambutan-teks">
                            <span class="sapaan-badge">PORTAL KEPANITIAAN KAMPUS</span>
                            <h2>Halo, <span id="namaUser"><?= htmlspecialchars($_SESSION['nama_user']) ?></span>!</h2>
                            <p>
                                Siap berkontribusi di kepanitiaan kampus? Pantau progres seleksimu
                                atau temukan divisi yang paling cocok untukmu hari ini.
                            </p>
                            <div class="sambutan-aksi">
                                <a href="events.php" class="btn-utama-gold">Jelajahi Semua Event</a>
                                <a href="pendaftaran.php" class="btn-sekunder-outline">Cek Status Seleksi</a>
                            </div>
                        </div>
                        <div class="sambutan-gambar">
                            <img src="../images/bintang.png" alt="Kegiatan kepanitiaan">
                        </div>
                    </div>

                    <div class="bagian-dash">
                        <div class="bagian-kepala">
                            <div>
                                <h2>Event yang sedang buka</h2>
                                <small class="sub-kepala">Pendaftaran kepanitiaan aktif yang bisa kamu ikuti</small>
                            </div>
                            <a href="events.php" class="link-lihat">Semua event &rarr;</a>
                        </div>

                        <div class="panel-dash">
                            <?php if (empty($eventTerbaru)): ?>
                                <p class="teks-kosong">Belum ada event tersedia saat ini.</p>
                            <?php else: ?>
                                <?php foreach ($eventTerbaru as $e): ?>
                                    <?php 
                                        $namaEv = $e->getNamaEvent();
                                        $inisial = strtoupper(substr($namaEv, 0, 2));
                                    ?>
                                    <div class="baris-event">
                                        <div class="logo-mini"><?= htmlspecialchars($inisial) ?></div>
                                        <div class="baris-info">
                                            <strong><?= htmlspecialchars($namaEv) ?></strong>
                                            <small><?= htmlspecialchars($e->getStatusEvent()) ?></small>
                                        </div>
                                        <div class="event-kanan">
                                            <span class="batas"><?= htmlspecialchars($e->getTanggalEvent()) ?></span>
                                            <a href="detail_event.php?id=<?= (int) $e->getIdEvent() ?>" class="btn-mini">Daftar</a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>

                <!-- KOLOM KANAN: Statistik 2x2 & Feed Pendaftaran Terbaru -->
                <aside class="kolom-samping">

                    <div class="kartu-statistik">
                        <div class="kepala-samping">
                            <h3>Ringkasan Seleksi</h3>
                        </div>
                        <div class="ringkasan">
                            <div class="ringkas-item item-total">
                                <strong><?= $totalPendaftaran ?></strong>
                                <span>Total Daftar</span>
                            </div>
                            <div class="ringkas-item item-menunggu">
                                <strong class="warna-menunggu"><?= $jumlahMenunggu ?></strong>
                                <span>Menunggu</span>
                            </div>
                            <div class="ringkas-item item-diterima">
                                <strong class="warna-diterima"><?= $jumlahDiterima ?></strong>
                                <span>Diterima</span>
                            </div>
                            <div class="ringkas-item item-ditolak">
                                <strong class="warna-ditolak"><?= $jumlahDitolak ?></strong>
                                <span>Ditolak</span>
                            </div>
                        </div>
                    </div>

                    <div class="kartu-aktivitas">
                        <div class="kepala-samping">
                            <h3>Pendaftaran Terbaru</h3>
                            <a href="pendaftaran.php">Riwayat</a>
                        </div>

                        <?php if (empty($pendaftaranTerbaru)): ?>
                            <p class="teks-kosong">Kamu belum pernah mendaftar ke kepanitiaan mana pun.</p>
                        <?php else: ?>
                            <div class="feed-pendaftaran">
                                <?php foreach ($pendaftaranTerbaru as $s): ?>
                                    <?php 
                                        $st = strtolower($s['status_pendaftaran']);
                                        $kelasWarna = 'warna-' . $st;
                                    ?>
                                    <div class="feed-item">
                                        <div class="feed-info">
                                            <strong><?= htmlspecialchars($s['nama_event']) ?></strong>
                                            <span>Divisi <?= htmlspecialchars($s['nama_divisi']) ?></span>
                                        </div>
                                        <span class="status-mini <?= htmlspecialchars($kelasWarna) ?>">
                                            <?= htmlspecialchars(ucfirst($st)) ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                </aside>
            </div>

        </section>
    </main>

    <!-- 1. Untuk memanggil file eksternal (tombol hamburger, dll) -->
    <script src="../js/dashboard.js"></script>

    <!-- 2. Tag script terpisah untuk animasi khusus halaman dashboard -->
    <script>
        document.addEventListener("DOMContentLoaded", () => {
            // 1. Animasi Counter Angka pada 4 Kotak Ringkasan (0 -> angka asli)
            const angkaRingkasan = document.querySelectorAll(".ringkas-item strong");

            angkaRingkasan.forEach((el) => {
                const target = parseInt(el.textContent.trim(), 10);
                if (isNaN(target) || target === 0) return;

                let mulai = 0;
                const durasi = 800; // ms
                const langkahWaktu = Math.max(Math.floor(durasi / target), 25);

                el.textContent = "0";
                const timer = setInterval(() => {
                    mulai += 1;
                    el.textContent = mulai;
                    if (mulai >= target) {
                        el.textContent = target;
                        clearInterval(timer);
                    }
                }, langkahWaktu);
            });

            // 2. Sorot otomatis tanggal event yang sudah dekat (<= 7 hari lagi)
            const elemenBatas = document.querySelectorAll(".baris-event .batas");
            const hariIni = new Date();
            hariIni.setHours(0, 0, 0, 0);

            elemenBatas.forEach((el) => {
                const teksTanggal = el.textContent.trim();
                const tanggalEvent = new Date(teksTanggal);

                if (!isNaN(tanggalEvent.getTime())) {
                    const selisihHari = Math.ceil((tanggalEvent - hariIni) / (1000 * 60 * 60 * 24));
                    if (selisihHari >= 0 && selisihHari <= 7) {
                        el.classList.add("mendesak");
                        el.title = `Segera berlangsung (${selisihHari === 0 ? "Hari ini" : selisihHari + " hari lagi"})`;
                    }
                }
            });
        });
    </script>
</body>

</html>
</body>
</html>