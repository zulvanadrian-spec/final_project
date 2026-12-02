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

// Helper format tanggal Indonesia ringkas
function formatTanggalSingkat(string $tanggal): string {
    $bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
    ];
    $ts = strtotime($tanggal);
    if (!$ts) return $tanggal;
    return date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sylvara</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <style>
        /* Override khusus konsep baru Dashboard Mahasiswa */
        body {
            background-color: #f4f6fb !important;
            color: #0f172a;
        }

        .halaman-dashboard {
            background: transparent !important;
            padding: 28px 20px 56px !important;
        }

        .isi-dashboard {
            max-width: 1200px !important;
            margin: 0 auto !important;
            display: flex;
            flex-direction: column;
            gap: 24px;
        }

        /* 1. HERO BANNER FULL-WIDTH */
        .hero-mahasiswa {
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, #121a41 0%, #1c2863 65%, #24337a 100%);
            border-radius: 20px;
            padding: 32px 36px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            color: #ffffff;
            box-shadow: 0 14px 30px -12px rgba(18, 26, 65, 0.35);
        }

        .hero-mahasiswa::after {
            content: "";
            position: absolute;
            right: -60px;
            top: -60px;
            width: 260px;
            height: 260px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(212, 175, 55, 0.22) 0%, transparent 70%);
            pointer-events: none;
        }

        .hero-konten {
            max-width: 620px;
            position: relative;
            z-index: 1;
        }

        .hero-badge {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #D4AF37;
            background: rgba(212, 175, 55, 0.14);
            border: 1px solid rgba(212, 175, 55, 0.35);
            padding: 5px 12px;
            border-radius: 999px;
            margin-bottom: 12px;
        }

        .hero-konten h1 {
            margin: 0 0 8px;
            font-size: 28px;
            font-weight: 700;
            line-height: 1.25;
            color: #ffffff;
        }

        .hero-konten h1 span {
            color: #f3d266;
        }

        .hero-konten p {
            margin: 0 0 22px;
            font-size: 14.5px;
            line-height: 1.6;
            color: #cbd5e1;
        }

        .hero-aksi {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .btn-hero-gold {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #D4AF37;
            color: #121a41;
            font-weight: 700;
            font-size: 14px;
            padding: 11px 20px;
            border-radius: 999px;
            text-decoration: none;
            transition: transform 0.18s ease, background 0.18s ease;
        }

        .btn-hero-gold:hover {
            background: #e3bf46;
            transform: translateY(-1px);
        }

        .btn-hero-outline {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.08);
            color: #ffffff;
            font-weight: 600;
            font-size: 14px;
            padding: 11px 20px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.25);
            text-decoration: none;
            transition: background 0.18s ease, border-color 0.18s ease;
        }

        .btn-hero-outline:hover {
            background: rgba(255, 255, 255, 0.16);
            border-color: rgba(255, 255, 255, 0.45);
        }

        .hero-ilustrasi {
            position: relative;
            z-index: 1;
            flex-shrink: 0;
            padding-right: 16px;
        }

        .hero-ilustrasi img {
            width: 115px;
            height: auto;
            filter: drop-shadow(0 10px 18px rgba(0, 0, 0, 0.25));
        }

        /* 2. EMPAT KARTU KPI MANDIRI */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
        }

        .kpi-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 18px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
            transition: transform 0.18s ease, box-shadow 0.18s ease;
        }

        .kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -10px rgba(15, 23, 42, 0.12);
        }

        .kpi-card.total { border-top: 3px solid #121a41; }
        .kpi-card.menunggu { border-top: 3px solid #d97706; }
        .kpi-card.diterima { border-top: 3px solid #16a34a; }
        .kpi-card.ditolak { border-top: 3px solid #dc2626; }

        .kpi-info span {
            display: block;
            font-size: 12.5px;
            font-weight: 600;
            color: #64748b;
            margin-bottom: 4px;
        }

        .kpi-info strong {
            display: block;
            font-size: 28px;
            font-weight: 800;
            line-height: 1.1;
            color: #0f172a;
        }

        .kpi-card.menunggu .kpi-info strong { color: #b45309; }
        .kpi-card.diterima .kpi-info strong { color: #15803d; }
        .kpi-card.ditolak .kpi-info strong { color: #b91c1c; }

        .kpi-ikon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .kpi-card.total .kpi-ikon { background: #eef2ff; color: #121a41; }
        .kpi-card.menunggu .kpi-ikon { background: #fef3c7; color: #d97706; }
        .kpi-card.diterima .kpi-ikon { background: #dcfce7; color: #16a34a; }
        .kpi-card.ditolak .kpi-ikon { background: #fee2e2; color: #dc2626; }

        /* 3. WORKSPACE UTAMA: KATALOG EVENT (KIRI) & TIMELINE RIWAYAT (KANAN) */
        .workspace-grid {
            display: grid;
            grid-template-columns: 1.75fr 1fr;
            gap: 24px;
            align-items: start;
        }

        .section-header {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
        }

        .section-header h2 {
            margin: 0;
            font-size: 18px;
            font-weight: 700;
            color: #121a41;
        }

        .section-header p {
            margin: 3px 0 0;
            font-size: 13px;
            color: #64748b;
        }

        .btn-semua-event {
            font-size: 13px;
            font-weight: 600;
            color: #121a41;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            padding: 7px 14px;
            border-radius: 999px;
            text-decoration: none;
            white-space: nowrap;
            transition: all 0.18s ease;
        }

        .btn-semua-event:hover {
            background: #121a41;
            color: #ffffff;
            border-color: #121a41;
        }

        /* Grid 3 Kartu Vertikal untuk Event */
        .event-cards-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
        }

        .event-tile {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 18px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        }

        .event-tile:hover {
            transform: translateY(-3px);
            border-color: #cbd5e1;
            box-shadow: 0 12px 24px -12px rgba(18, 26, 65, 0.18);
        }

        .event-tile-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 14px;
        }

        .event-monogram {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: #121a41;
            color: #D4AF37;
            font-weight: 800;
            font-size: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            letter-spacing: 0.04em;
        }

        .pill-status-event {
            font-size: 11px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 999px;
        }

        .pill-status-event.buka {
            background: #dcfce7;
            color: #15803d;
        }

        .pill-status-event.rencana {
            background: #fef3c7;
            color: #b45309;
        }

        .pill-status-event.lainnya {
            background: #f1f5f9;
            color: #475569;
        }

        .event-tile h3 {
            margin: 0 0 10px;
            font-size: 16px;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.35;
        }

        .event-tanggal-row {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 12.5px;
            color: #64748b;
            margin-bottom: 18px;
        }

        .event-tanggal-row.mendesak {
            color: #b45309;
            font-weight: 700;
        }

        .btn-daftar-tile {
            margin-top: auto;
            display: block;
            width: 100%;
            text-align: center;
            background: #f8fafc;
            color: #121a41;
            border: 1.5px solid #121a41;
            font-weight: 700;
            font-size: 13px;
            padding: 9px 12px;
            border-radius: 10px;
            text-decoration: none;
            transition: all 0.18s ease;
        }

        .event-tile:hover .btn-daftar-tile,
        .btn-daftar-tile:hover {
            background: #121a41;
            color: #ffffff;
        }

        /* Panel Timeline Pendaftaran Terbaru (Kanan) */
        .timeline-panel {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            padding: 20px 22px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
        }

        .timeline-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 18px;
            padding-bottom: 12px;
            border-bottom: 1px solid #f1f5f9;
        }

        .timeline-header h3 {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
            color: #121a41;
        }

        .timeline-header a {
            font-size: 13px;
            font-weight: 700;
            color: #b45309;
            text-decoration: none;
        }

        .timeline-header a:hover {
            text-decoration: underline;
        }

        .timeline-list {
            position: relative;
            padding-left: 22px;
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .timeline-list::before {
            content: "";
            position: absolute;
            left: 5px;
            top: 6px;
            bottom: 6px;
            width: 2px;
            background: #e2e8f0;
        }

        .timeline-item {
            position: relative;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
        }

        .timeline-dot {
            position: absolute;
            left: -22px;
            top: 5px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            border: 2px solid #ffffff;
            box-shadow: 0 0 0 2px #cbd5e1;
            background: #94a3b8;
        }

        .timeline-item.diterima .timeline-dot {
            background: #16a34a;
            box-shadow: 0 0 0 3px #dcfce7;
        }

        .timeline-item.ditolak .timeline-dot {
            background: #dc2626;
            box-shadow: 0 0 0 3px #fee2e2;
        }

        .timeline-item.menunggu .timeline-dot {
            background: #d97706;
            box-shadow: 0 0 0 3px #fef3c7;
        }

        .timeline-info strong {
            display: block;
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 2px;
        }

        .timeline-info span {
            display: block;
            font-size: 12.5px;
            color: #64748b;
        }

        .timeline-badge {
            font-size: 11.5px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 999px;
            white-space: nowrap;
        }

        .timeline-item.diterima .timeline-badge {
            background: #dcfce7;
            color: #15803d;
        }

        .timeline-item.ditolak .timeline-badge {
            background: #fee2e2;
            color: #b91c1c;
        }

        .timeline-item.menunggu .timeline-badge {
            background: #fef3c7;
            color: #b45309;
        }

        .kotak-kosong {
            background: #ffffff;
            border: 1px dashed #cbd5e1;
            border-radius: 14px;
            padding: 24px;
            text-align: center;
            font-size: 13.5px;
            color: #64748b;
        }

        /* RESPONSIVE */
        @media (max-width: 1024px) {
            .workspace-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .hero-mahasiswa {
                padding: 24px 22px;
            }
            .hero-ilustrasi {
                display: none;
            }
            .kpi-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .event-cards-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <main class="halaman-dashboard">
        <section class="isi-dashboard">

            <!-- 1. HERO BANNER -->
            <div class="hero-mahasiswa">
                <div class="hero-konten">
                    <span class="hero-badge">PORTAL KEPANITIAAN KAMPUS</span>
                    <h1>Halo, <span id="namaUser"><?= htmlspecialchars($_SESSION['nama_user']) ?></span>!</h1>
                    <p>
                        Siap berkontribusi di kepanitiaan kampus? Pantau progres seleksimu
                        atau temukan divisi yang paling cocok untukmu hari ini.
                    </p>
                    <div class="hero-aksi">
                        <a href="events.php" class="btn-hero-gold">Jelajahi Semua Event</a>
                        <a href="pendaftaran.php" class="btn-hero-outline">Cek Status Seleksi</a>
                    </div>
                </div>
                <div class="hero-ilustrasi">
                    <img src="../assets/images/bintang.png" alt="Kegiatan kepanitiaan">
                </div>
            </div>

            <!-- 2. EMPAT KARTU KPI MANDIRI -->
            <div class="kpi-grid">
                <div class="kpi-card total">
                    <div class="kpi-info">
                        <span>Total Daftar</span>
                        <strong class="kpi-angka"><?= $totalPendaftaran ?></strong>
                    </div>
                    <div class="kpi-ikon" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                            <polyline points="14 2 14 8 20 8"/>
                            <line x1="16" y1="13" x2="8" y2="13"/>
                            <line x1="16" y1="17" x2="8" y2="17"/>
                        </svg>
                    </div>
                </div>

                <div class="kpi-card menunggu">
                    <div class="kpi-info">
                        <span>Menunggu</span>
                        <strong class="kpi-angka"><?= $jumlahMenunggu ?></strong>
                    </div>
                    <div class="kpi-ikon" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/>
                            <polyline points="12 6 12 12 16 14"/>
                        </svg>
                    </div>
                </div>

                <div class="kpi-card diterima">
                    <div class="kpi-info">
                        <span>Diterima</span>
                        <strong class="kpi-angka"><?= $jumlahDiterima ?></strong>
                    </div>
                    <div class="kpi-ikon" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                            <polyline points="22 4 12 14.01 9 11.01"/>
                        </svg>
                    </div>
                </div>

                <div class="kpi-card ditolak">
                    <div class="kpi-info">
                        <span>Ditolak</span>
                        <strong class="kpi-angka"><?= $jumlahDitolak ?></strong>
                    </div>
                    <div class="kpi-ikon" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="15" y1="9" x2="9" y2="15"/>
                            <line x1="9" y1="9" x2="15" y2="15"/>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- 3. WORKSPACE UTAMA -->
            <div class="workspace-grid">

                <!-- KIRI: KATALOG EVENT 3 KOLOM -->
                <div>
                    <div class="section-header">
                        <div>
                            <h2>Event yang sedang buka</h2>
                            <p>Pendaftaran kepanitiaan aktif yang bisa kamu ikuti</p>
                        </div>
                        <a href="events.php" class="btn-semua-event">Semua event &rarr;</a>
                    </div>

                    <?php if (empty($eventTerbaru)): ?>
                        <div class="kotak-kosong">Belum ada event tersedia saat ini.</div>
                    <?php else: ?>
                        <div class="event-cards-grid">
                            <?php foreach ($eventTerbaru as $e): ?>
                                <?php
                                    $namaEv = $e->getNamaEvent();
                                    $inisial = strtoupper(substr($namaEv, 0, 2));
                                    $rawStatus = strtolower($e->getStatusEvent());

                                    if ($rawStatus === 'open_recruitment') {
                                        $labelStatus = 'Open Recruitment';
                                        $kelasStatus = 'buka';
                                    } elseif ($rawStatus === 'direncanakan') {
                                        $labelStatus = 'Direncanakan';
                                        $kelasStatus = 'rencana';
                                    } else {
                                        $labelStatus = ucwords(str_replace('_', ' ', $rawStatus));
                                        $kelasStatus = 'lainnya';
                                    }

                                    $tglMentah = $e->getTanggalEvent();
                                ?>
                                <article class="event-tile">
                                    <div>
                                        <div class="event-tile-top">
                                            <div class="event-monogram"><?= htmlspecialchars($inisial) ?></div>
                                            <span class="pill-status-event <?= $kelasStatus ?>">
                                                <?= htmlspecialchars($labelStatus) ?>
                                            </span>
                                        </div>
                                        <h3><?= htmlspecialchars($namaEv) ?></h3>
                                        <div class="event-tanggal-row" data-tanggal="<?= htmlspecialchars($tglMentah) ?>">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                                                <line x1="16" y1="2" x2="16" y2="6"/>
                                                <line x1="8" y1="2" x2="8" y2="6"/>
                                                <line x1="3" y1="10" x2="21" y2="10"/>
                                            </svg>
                                            <span><?= htmlspecialchars(formatTanggalSingkat($tglMentah)) ?></span>
                                        </div>
                                    </div>
                                    <a href="detail_event.php?id=<?= (int) $e->getIdEvent() ?>" class="btn-daftar-tile">
                                        Daftar &rarr;
                                    </a>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- KANAN: VERTICAL TIMELINE PENDAFTARAN TERBARU -->
                <aside class="timeline-panel">
                    <div class="timeline-header">
                        <h3>Pendaftaran Terbaru</h3>
                        <a href="pendaftaran.php">Riwayat</a>
                    </div>

                    <?php if (empty($pendaftaranTerbaru)): ?>
                        <p class="teks-kosong" style="margin: 0; font-size: 13.5px; color: #64748b;">
                            Kamu belum pernah mendaftar ke kepanitiaan mana pun.
                        </p>
                    <?php else: ?>
                        <div class="timeline-list">
                            <?php foreach ($pendaftaranTerbaru as $s): ?>
                                <?php
                                    $st = strtolower($s['status_pendaftaran']);
                                ?>
                                <div class="timeline-item <?= htmlspecialchars($st) ?>">
                                    <span class="timeline-dot" aria-hidden="true"></span>
                                    <div class="timeline-info">
                                        <strong><?= htmlspecialchars($s['nama_event']) ?></strong>
                                        <span>Divisi <?= htmlspecialchars($s['nama_divisi']) ?></span>
                                    </div>
                                    <span class="timeline-badge">
                                        <?= htmlspecialchars(ucfirst($st)) ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </aside>

            </div>

        </section>
    </main>

    <!-- 1. Untuk memanggil file eksternal (tombol hamburger, dll) -->
    <script src="../assets/js/dashboard.js"></script>

    <!-- 2. Animasi counter KPI & penanda tanggal event dekat -->
    <script>
        document.addEventListener("DOMContentLoaded", () => {
            // 1. Animasi Counter Angka pada 4 Kartu KPI (0 -> angka asli)
            const angkaRingkasan = document.querySelectorAll(".kpi-angka");

            angkaRingkasan.forEach((el) => {
                const target = parseInt(el.textContent.trim(), 10);
                if (isNaN(target) || target === 0) return;

                let mulai = 0;
                const durasi = 700;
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
            const elemenTanggal = document.querySelectorAll(".event-tanggal-row[data-tanggal]");
            const hariIni = new Date();
            hariIni.setHours(0, 0, 0, 0);

            elemenTanggal.forEach((el) => {
                const teksTanggal = el.dataset.tanggal.trim();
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