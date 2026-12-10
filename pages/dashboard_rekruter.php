<?php
require_once __DIR__ . '/../autoload.php';

use pbo_FP\Core\Database;
use pbo_FP\Models\Event;
use pbo_FP\Models\Pendaftaran;

session_start();

if (!isset($_SESSION['id_user'], $_SESSION['id_rekruter']) || $_SESSION['role'] !== 'rekruter') {
    header("Location: login.php");
    exit;
}

$halaman     = 'dashboard';
$id_user     = $_SESSION['id_user'];
$id_rekruter = $_SESSION['id_rekruter'];

$eventSaya      = Event::milikRekruter($id_rekruter);
$semuaPendaftar = Pendaftaran::untukRekruter($id_user);

// Hitung ringkasan statistik
$jumlahEventAktif = 0;
foreach ($eventSaya as $ev) {
    if ($ev->getStatusEvent() === 'open_recruitment') {
        $jumlahEventAktif++;
    }
}

$totalPendaftar = count($semuaPendaftar);
$perluDiperiksa = [];
$jumlahDiterima = 0;

foreach ($semuaPendaftar as $p) {
    if ($p['status_pendaftaran'] === 'menunggu') {
        $perluDiperiksa[] = $p;
    } elseif ($p['status_pendaftaran'] === 'diterima') {
        $jumlahDiterima++;
    }
}

$jumlahMenunggu = count($perluDiperiksa);
$perluDiperiksaTerbaru = array_slice($perluDiperiksa, 0, 5);
$eventSayaTerbaru = array_slice($eventSaya, 0, 5);

// Hitung jumlah divisi & jumlah pendaftar per event untuk bagian "Event saya"
$db = Database::getConnection();
$stmtDiv = $db->query("SELECT id_event, COUNT(*) FROM divisi GROUP BY id_event");
$jumlahDivisiPerEvent = $stmtDiv->fetchAll(\PDO::FETCH_KEY_PAIR);

$stmtPend = $db->query("
    SELECT d.id_event, COUNT(p.id_pendaftaran) 
    FROM divisi d 
    LEFT JOIN pendaftaran p ON p.id_divisi = d.id_divisi 
    GROUP BY d.id_event
");
$jumlahPendaftarPerEvent = $stmtPend->fetchAll(\PDO::FETCH_KEY_PAIR);

// Helper format tanggal Indonesia ringkas
function formatTanggalSingkat(string $tanggal): string
{
    $bulan = [
        1 => 'Jan',
        'Feb',
        'Mar',
        'Apr',
        'Mei',
        'Jun',
        'Jul',
        'Agu',
        'Sep',
        'Okt',
        'Nov',
        'Des'
    ];
    $ts = strtotime($tanggal);
    if (!$ts)
        return $tanggal;
    return date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Rekruter - Sylvara</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=2">
    <link rel="stylesheet" href="../assets/css/dashboard-rekruter.css?v=2">
</head>

<body>
    <div class="cursor-glow" id="cursorGlow" aria-hidden="true"></div>

    <?php include __DIR__ . '/../includes/navbar-rekruter.php'; ?>

    <main class="halaman-dashboard">
        <div class="editorial-shell">

            <div class="editorial-topbar">
                <div class="live-status-pill">
                    <span class="pulse-dot" aria-hidden="true"></span>
                    <span id="sapaanWaktu">Portal Rekruter Aktif</span>
                </div>
            </div>

            <div class="editorial-grid">

                <!-- KOLOM KIRI: SAPAAN, AKSI & STATISTIK REKRUTER -->
                <aside class="kolom-ringkasan">
                    <span class="editorial-eyebrow">HALAMAN UTAMA REKRUTER</span>
                    <h1 class="editorial-title">
                        Halo, <span id="namaUser"><?= htmlspecialchars($_SESSION['nama_user']) ?></span>!
                    </h1>
                    <p class="editorial-desc">
                        Ringkasan event dan pendaftar yang kamu kelola. Pantau kandidat baru
                        atau atur kuota divisi kepanitiaanmu dari sini.
                    </p>

                    <div class="editorial-cta-row">
                        <a href="kelola_event.php" class="btn-editorial-primary">+ Kelola &amp; Buat Event &rarr;</a>
                        <a href="pendaftar.php" class="btn-editorial-secondary">Semua Pendaftar</a>
                    </div>

                    <div class="kpi-hint">
                        <span>Ringkasan Rekrutmen</span>
                        <span>Data real-time</span>
                    </div>

                    <div class="kpi-strip">
                        <a href="kelola_event.php" class="kpi-mini">
                            <strong class="kpi-angka"><?= $jumlahEventAktif ?></strong>
                            <span>Event Aktif</span>
                        </a>
                        <a href="pendaftar.php" class="kpi-mini">
                            <strong class="kpi-angka"><?= $totalPendaftar ?></strong>
                            <span>Pendaftar</span>
                        </a>
                        <a href="pendaftar.php" class="kpi-mini menunggu">
                            <strong class="kpi-angka"><?= $jumlahMenunggu ?></strong>
                            <span>Diperiksa</span>
                        </a>
                        <a href="pendaftar.php" class="kpi-mini diterima">
                            <strong class="kpi-angka"><?= $jumlahDiterima ?></strong>
                            <span>Diterima</span>
                        </a>
                    </div>

                    <?php
                    $persenDiterima = $totalPendaftar > 0 ? round(($jumlahDiterima / $totalPendaftar) * 100) : 0;
                    $persenMenunggu = $totalPendaftar > 0 ? round(($jumlahMenunggu / $totalPendaftar) * 100) : 0;
                    ?>
                    <div class="journey-meter">
                        <div class="journey-meter-top">
                            <span>Rasio Penerimaan Kandidat</span>
                            <strong><?= $persenDiterima ?>% Diterima</strong>
                        </div>
                        <div class="journey-track" title="Hijau: Diterima | Kuning: Menunggu Pemeriksaan">
                            <div class="journey-fill-diterima" style="width: <?= $persenDiterima ?>%;"></div>
                            <div class="journey-fill-menunggu" style="width: <?= $persenMenunggu ?>%;"></div>
                        </div>
                    </div>
                </aside>

                <!-- KOLOM KANAN: KANVAS EDITORIAL CREAM -->
                <div class="kolom-editorial">

                    <!-- BAGIAN 1: PERLU DIPERIKSA -->
                    <section class="editorial-block">
                        <div class="block-head">
                            <span class="block-label">Perlu Diperiksa (<?= $jumlahMenunggu ?>)</span>
                            <a href="pendaftar.php" class="block-link">Lihat semua pendaftar &rarr;</a>
                        </div>

                        <?php if (empty($perluDiperiksaTerbaru)): ?>
                            <p class="empty-inline">Tidak ada pendaftaran yang menunggu pemeriksaan saat ini.</p>
                        <?php else: ?>
                            <div class="editorial-rows">
                                <?php foreach ($perluDiperiksaTerbaru as $p): ?>
                                    <?php
                                    $namaMhs = $p['nama_user'];
                                    $inisialMhs = strtoupper(substr($namaMhs, 0, 2));
                                    $tglDaftar = !empty($p['tanggal_pendaftaran'])
                                        ? formatTanggalSingkat($p['tanggal_pendaftaran'])
                                        : '-';
                                    ?>
                                    <div class="item-wrap">
                                        <div class="item-row">
                                            <div class="item-row-left">
                                                <div class="item-code"><?= htmlspecialchars($inisialMhs) ?></div>
                                                <div class="item-meta">
                                                    <h3>
                                                        <?= htmlspecialchars($namaMhs) ?>
                                                        <span class="chevron-hint" aria-hidden="true">&#9662;</span>
                                                    </h3>
                                                    <div class="item-submeta">
                                                        <span>NIM <?= htmlspecialchars($p['nim']) ?></span>
                                                        <span>&bull;</span>
                                                        <span><?= htmlspecialchars($p['nama_event']) ?></span>
                                                        <span>&bull;</span>
                                                        <strong>Divisi <?= htmlspecialchars($p['nama_divisi']) ?></strong>
                                                    </div>
                                                </div>
                                            </div>
                                            <a href="periksa_pendaftaran.php?id=<?= (int) $p['id_pendaftaran'] ?>"
                                                class="btn-row-action" onclick="event.stopPropagation();">
                                                Periksa &rarr;
                                            </a>
                                        </div>

                                        <div class="item-drawer">
                                            <div class="item-drawer-box">
                                                <span>Tanggal daftar:
                                                    <strong><?= htmlspecialchars($tglDaftar) ?></strong></span>
                                                <span class="info-chip">Menunggu Seleksi</span>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>

                    <!-- BAGIAN 2: EVENT SAYA -->
                    <section class="editorial-block">
                        <div class="block-head">
                            <span class="block-label">Event Saya (<?= count($eventSaya) ?>)</span>
                            <a href="kelola_event.php" class="block-link">Kelola semua event &rarr;</a>
                        </div>

                        <?php if (!empty($eventSayaTerbaru)): ?>
                            <div class="filter-pills" id="eventFilterPills">
                                <button type="button" class="filter-pill-btn active" data-event-filter="all">Semua</button>
                                <button type="button" class="filter-pill-btn" data-event-filter="open_recruitment">Open
                                    Recruitment</button>
                                <button type="button" class="filter-pill-btn" data-event-filter="non_aktif">Tutup /
                                    Lainnya</button>
                            </div>
                        <?php endif; ?>

                        <?php if (empty($eventSayaTerbaru)): ?>
                            <p class="empty-inline">
                                Kamu belum membuat event apa pun. <a href="kelola_event.php">Buat event sekarang</a>.
                            </p>
                        <?php else: ?>
                            <div class="editorial-rows" id="eventSayaList">
                                <?php foreach ($eventSayaTerbaru as $ev): ?>
                                    <?php
                                    $idEv = (int) $ev->getIdEvent();
                                    $namaEv = $ev->getNamaEvent();
                                    $inisial = strtoupper(substr($namaEv, 0, 2));
                                    $rawStatus = strtolower($ev->getStatusEvent());
                                    $isOpen = ($rawStatus === 'open_recruitment');
                                    $filterKey = $isOpen ? 'open_recruitment' : 'non_aktif';
                                    $jmlDivisi = (int) ($jumlahDivisiPerEvent[$idEv] ?? 0);
                                    $jmlDaftar = (int) ($jumlahPendaftarPerEvent[$idEv] ?? 0);
                                    $tglMentah = $ev->getTanggalEvent();
                                    ?>
                                    <div class="item-wrap event-item-wrap" data-event-status="<?= $filterKey ?>">
                                        <div class="item-row">
                                            <div class="item-row-left">
                                                <div class="item-code"><?= htmlspecialchars($inisial) ?></div>
                                                <div class="item-meta">
                                                    <h3>
                                                        <?= htmlspecialchars($namaEv) ?>
                                                        <span class="chevron-hint" aria-hidden="true">&#9662;</span>
                                                    </h3>
                                                    <div class="item-submeta">
                                                        <span class="status-dot-tag <?= $isOpen ? 'buka' : 'tutup' ?>">
                                                            <?= $isOpen ? 'Open Recruitment' : ucwords(str_replace('_', ' ', $rawStatus)) ?>
                                                        </span>
                                                        <span>&bull;</span>
                                                        <span><?= htmlspecialchars(formatTanggalSingkat($tglMentah)) ?></span>
                                                        <span>&bull;</span>
                                                        <span><?= $jmlDivisi ?> divisi &middot; <?= $jmlDaftar ?>
                                                            pendaftar</span>
                                                    </div>
                                                </div>
                                            </div>
                                            <a href="kelola_divisi.php?id=<?= $idEv ?>" class="btn-row-action"
                                                onclick="event.stopPropagation();">
                                                Kelola &rarr;
                                            </a>
                                        </div>

                                        <div class="item-drawer">
                                            <div class="item-drawer-box">
                                                <span>Total <strong><?= $jmlDivisi ?> divisi</strong> dibuka dengan
                                                    <strong><?= $jmlDaftar ?> pendaftar</strong> masuk.</span>
                                                <span class="info-chip" data-countdown="<?= htmlspecialchars($tglMentah) ?>">Cek
                                                    Jadwal</span>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <p class="empty-inline" id="eventFilterEmpty" style="display: none;">
                                Tidak ada event dengan kategori status tersebut.
                            </p>
                        <?php endif; ?>
                    </section>

                </div>

            </div>
        </div>
    </main>

    <script src="../assets/js/dashboard.js?v=2"></script>
    <script>
        document.addEventListener("DOMContentLoaded", () => {
            // 1. Sapaan Waktu Dinamis di Topbar
            const sapaanEl = document.getElementById("sapaanWaktu");
            if (sapaanEl) {
                const jam = new Date().getHours();
                let salam = "Selamat Malam";
                if (jam >= 4 && jam < 11) salam = "Selamat Pagi";
                else if (jam >= 11 && jam < 15) salam = "Selamat Siang";
                else if (jam >= 15 && jam < 18) salam = "Selamat Sore";
                sapaanEl.textContent = `${salam} • Panel Rekruter`;
            }

            // 2. Ambient Cursor Glow (Desktop)
            const glow = document.getElementById("cursorGlow");
            if (glow && window.matchMedia("(pointer: fine)").matches) {
                window.addEventListener("mousemove", (e) => {
                    glow.style.left = `${e.clientX}px`;
                    glow.style.top = `${e.clientY}px`;
                }, { passive: true });
            }

            // 3. Animasi Counter Angka pada KPI
            document.querySelectorAll(".kpi-angka").forEach((el) => {
                const target = parseInt(el.textContent.trim(), 10);
                if (isNaN(target) || target === 0) return;

                let mulai = 0;
                const durasi = 650;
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

            // 4. Laci Detail Interaktif saat Baris Diklik
            document.querySelectorAll(".item-wrap").forEach((wrap) => {
                const row = wrap.querySelector(".item-row");
                if (row) {
                    row.addEventListener("click", () => {
                        wrap.classList.toggle("is-expanded");
                    });
                }
            });

            // 5. Filter Pill untuk Event Saya
            const eventFilterBtns = document.querySelectorAll(".filter-pill-btn[data-event-filter]");
            const eventWraps = document.querySelectorAll(".event-item-wrap");
            const eventEmpty = document.getElementById("eventFilterEmpty");

            eventFilterBtns.forEach((btn) => {
                btn.addEventListener("click", () => {
                    const kategori = btn.dataset.eventFilter;
                    eventFilterBtns.forEach((b) => b.classList.remove("active"));
                    btn.classList.add("active");

                    let jumlahTampil = 0;
                    eventWraps.forEach((wrap) => {
                        const cocok = kategori === "all" || wrap.dataset.eventStatus === kategori;
                        wrap.style.display = cocok ? "" : "none";
                        if (cocok) jumlahTampil++;
                    });

                    if (eventEmpty) {
                        eventEmpty.style.display = (eventWraps.length > 0 && jumlahTampil === 0) ? "block" : "none";
                    }
                });
            });

            // 6. Hitung Mundur Hari H Event
            const hariIni = new Date();
            hariIni.setHours(0, 0, 0, 0);

            document.querySelectorAll(".info-chip[data-countdown]").forEach((chip) => {
                const tanggalEvent = new Date(chip.dataset.countdown.trim());
                if (!isNaN(tanggalEvent.getTime())) {
                    const selisihHari = Math.ceil((tanggalEvent - hariIni) / (1000 * 60 * 60 * 24));
                    if (selisihHari > 0) {
                        chip.textContent = `H-${selisihHari} menuju acara`;
                    } else if (selisihHari === 0) {
                        chip.textContent = "Berlangsung hari ini";
                    } else {
                        chip.textContent = "Acara telah lewat";
                    }
                }
            });
        });
    </script>
</body>

</html>