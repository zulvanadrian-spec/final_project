<?php
require_once __DIR__ . '/../autoload.php';

use pbo_FP\Core\Database;
use pbo_FP\Models\Event;
use pbo_FP\Models\Pendaftaran;

session_start();

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'rekruter') {
    header("Location: login.php");
    exit;
}

$halaman = 'dashboard';
$id_user = $_SESSION['id_user'];

$eventSaya = Event::milikRekruter($id_user);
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
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <style>
        /* =========================================================
           EDITORIAL SPLIT LAYOUT + GRADASI BIRU KE CREAM SYLVARA
           ========================================================= */
        body {
            background-color: #FAF8F5 !important;
            background-image:
                radial-gradient(2px 2px at 12% 14%, rgba(255, 255, 255, 0.85), transparent),
                radial-gradient(1.5px 1.5px at 28% 8%, rgba(212, 175, 55, 0.9), transparent),
                radial-gradient(2px 2px at 45% 18%, rgba(255, 255, 255, 0.7), transparent),
                radial-gradient(1.5px 1.5px at 67% 10%, rgba(255, 255, 255, 0.8), transparent),
                radial-gradient(2px 2px at 84% 16%, rgba(212, 175, 55, 0.85), transparent),
                radial-gradient(1.5px 1.5px at 92% 7%, rgba(255, 255, 255, 0.75), transparent),
                linear-gradient(180deg,
                    #040035 0%,
                    #121a41 28%,
                    #3b4876 52%,
                    #b9c2d8 74%,
                    #FAF8F5 92%) !important;
            background-repeat: no-repeat !important;
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Ambient Spotlight yang Mengikuti Kursor */
        .cursor-glow {
            position: fixed;
            top: 0;
            left: 0;
            width: 480px;
            height: 480px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(212, 175, 55, 0.1) 0%, transparent 70%);
            transform: translate(-50%, -50%);
            pointer-events: none;
            z-index: 0;
        }

        /* Header / Navbar (Wadah kapsul mengikuti dashboard.css) */
        .navbar {
            background: rgba(6, 10, 38, 0.84) !important;
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
            box-shadow: none !important;
        }

        /* Wadah Utama */
        .halaman-dashboard {
            position: relative;
            z-index: 1;
            background: transparent !important;
            padding: 28px 24px 72px !important;
        }

        .editorial-shell {
            max-width: 1180px;
            margin: 0 auto;
        }

        /* Breadcrumb & Status Aktif */
        .editorial-topbar {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            width: 100%;
            margin-bottom: 28px;
        }

        .editorial-breadcrumb {
            font-size: 12.5px;
            color: rgba(203, 213, 225, 0.72);
            letter-spacing: 0.02em;
        }

        .editorial-breadcrumb span {
            color: #f3d266;
            font-weight: 600;
        }

        .live-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            color: rgba(250, 248, 245, 0.85);
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.14);
            padding: 5px 12px;
            border-radius: 999px;
        }

        .pulse-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #4ade80;
            box-shadow: 0 0 0 0 rgba(74, 222, 128, 0.6);
            animation: pulseRing 2s infinite;
        }

        @keyframes pulseRing {
            0% {
                box-shadow: 0 0 0 0 rgba(74, 222, 128, 0.65);
            }

            70% {
                box-shadow: 0 0 0 7px rgba(74, 222, 128, 0);
            }

            100% {
                box-shadow: 0 0 0 0 rgba(74, 222, 128, 0);
            }
        }

        /* =========================================================
           GRID UTAMA 2 KOLOM
           ========================================================= */
        .editorial-grid {
            display: grid;
            grid-template-columns: 0.92fr 1.18fr;
            gap: 48px;
            align-items: start;
        }

        /* --- KOLOM KIRI: SAPAAN DI ATAS LANGIT BIRU NAVY --- */
        .kolom-ringkasan {
            position: sticky;
            top: 96px;
            display: flex;
            flex-direction: column;
            color: #FAF8F5;
        }

        .editorial-eyebrow {
            display: block;
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: #D4AF37;
            margin-top: 6px;
            margin-bottom: 12px;
        }

        .editorial-title {
            font-family: 'Playfair Display', Georgia, serif !important;
            font-size: 40px;
            font-weight: 700;
            line-height: 1.15;
            color: #ffffff;
            margin: 0 0 14px;
            text-shadow: 0 2px 14px rgba(4, 0, 53, 0.35);
        }

        .editorial-title span {
            color: #f3d266;
        }

        .editorial-desc {
            font-size: 15px;
            line-height: 1.65;
            color: rgba(241, 245, 249, 0.88);
            margin: 0 0 26px;
        }

        .editorial-cta-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
            padding-bottom: 26px;
            margin-bottom: 22px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.18);
        }

        .btn-editorial-primary {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #D4AF37;
            color: #0b102b;
            font-weight: 700;
            font-size: 14px;
            padding: 12px 22px;
            border-radius: 999px;
            text-decoration: none;
            box-shadow: 0 8px 20px rgba(4, 0, 53, 0.25);
            transition: transform 0.22s cubic-bezier(0.34, 1.56, 0.64, 1), background 0.2s ease;
        }

        .btn-editorial-primary:hover {
            background: #e6c149;
            transform: translateY(-2px) scale(1.02);
        }

        .btn-editorial-secondary {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(11, 16, 43, 0.32);
            color: #FAF8F5;
            font-weight: 600;
            font-size: 14px;
            padding: 11px 20px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.32);
            text-decoration: none;
            transition: border-color 0.2s ease, background 0.2s ease, transform 0.2s ease;
        }

        .btn-editorial-secondary:hover {
            border-color: #D4AF37;
            background: rgba(11, 16, 43, 0.52);
            transform: translateY(-2px);
        }

        /* KPI Strip */
        .kpi-hint {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 11.5px;
            color: rgba(241, 245, 249, 0.78);
            margin-bottom: 10px;
        }

        .kpi-strip {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
        }

        .kpi-mini {
            background: rgba(11, 16, 43, 0.56);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.16);
            border-radius: 12px;
            padding: 14px 8px;
            text-align: center;
            text-decoration: none;
            transition: transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1),
                border-color 0.2s ease,
                background 0.2s ease;
        }

        .kpi-mini:hover {
            transform: translateY(-3px);
            background: rgba(11, 16, 43, 0.78);
            border-color: rgba(212, 175, 55, 0.65);
        }

        .kpi-mini strong {
            display: block;
            font-size: 22px;
            font-weight: 800;
            line-height: 1.15;
            color: #ffffff;
            margin-bottom: 4px;
        }

        .kpi-mini.menunggu strong {
            color: #fbbf24;
        }

        .kpi-mini.diterima strong {
            color: #4ade80;
        }

        .kpi-mini span {
            display: block;
            font-size: 11px;
            font-weight: 500;
            color: rgba(226, 232, 240, 0.88);
        }

        /* Journey Progress Bar */
        .journey-meter {
            margin-top: 16px;
            padding: 14px 16px;
            border-radius: 12px;
            background: rgba(11, 16, 43, 0.56);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.16);
        }

        .journey-meter-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 12px;
            color: rgba(241, 245, 249, 0.88);
            margin-bottom: 8px;
        }

        .journey-meter-top strong {
            color: #f3d266;
            font-weight: 700;
        }

        .journey-track {
            width: 100%;
            height: 6px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.15);
            overflow: hidden;
            display: flex;
        }

        .journey-fill-diterima {
            height: 100%;
            background: #4ade80;
            transition: width 0.8s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .journey-fill-menunggu {
            height: 100%;
            background: #fbbf24;
            transition: width 0.8s cubic-bezier(0.22, 1, 0.36, 1);
        }

        /* --- KOLOM KANAN: KANVAS EDITORIAL CREAM --- */
        .kolom-editorial {
            display: flex;
            flex-direction: column;
            background: rgba(250, 248, 245, 0.94);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(255, 255, 255, 0.7);
            border-radius: 22px;
            padding: 30px 32px;
            color: #121a41;
            box-shadow: 0 22px 48px rgba(4, 0, 53, 0.16);
        }

        .editorial-block {
            padding: 0 0 26px;
            margin-bottom: 26px;
            border-bottom: 1px solid rgba(18, 26, 65, 0.1);
        }

        .editorial-block:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .block-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 14px;
        }

        .block-label {
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #64748b;
        }

        .block-link {
            font-size: 13px;
            font-weight: 700;
            color: #b45309;
            text-decoration: none;
        }

        .block-link:hover {
            text-decoration: underline;
        }

        /* Pill Filter Tab untuk Event Saya */
        .filter-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 14px;
        }

        .filter-pill-btn {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            color: #475569;
            font-size: 12px;
            font-weight: 600;
            padding: 5px 14px;
            border-radius: 999px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .filter-pill-btn:hover {
            border-color: #121a41;
            color: #121a41;
        }

        .filter-pill-btn.active {
            background: #121a41;
            border-color: #121a41;
            color: #f3d266;
        }

        /* BARIS EDITORIAL (PERLU DIPERIKSA & EVENT SAYA) */
        .editorial-rows {
            display: flex;
            flex-direction: column;
        }

        .item-wrap {
            border-bottom: 1px solid rgba(18, 26, 65, 0.08);
            border-radius: 12px;
            transition: background 0.2s ease;
        }

        .item-wrap:last-child {
            border-bottom: none;
        }

        .item-wrap:hover,
        .item-wrap.is-expanded {
            background: rgba(18, 26, 65, 0.04);
        }

        .item-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 14px 10px;
            cursor: pointer;
        }

        .item-row-left {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
        }

        .item-code {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: #ffffff;
            border: 1.5px solid #D4AF37;
            color: #121a41;
            font-size: 12px;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: all 0.25s ease;
        }

        .item-wrap:hover .item-code,
        .item-wrap.is-expanded .item-code {
            background: #121a41;
            color: #f3d266;
        }

        .item-meta h3 {
            margin: 0 0 4px;
            font-size: 15.5px;
            font-weight: 700;
            color: #121a41;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .chevron-hint {
            font-size: 11px;
            color: #94a3b8;
            transition: transform 0.25s ease;
        }

        .item-wrap.is-expanded .chevron-hint {
            transform: rotate(180deg);
            color: #121a41;
        }

        .item-submeta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            font-size: 12.5px;
            color: #64748b;
        }

        .status-dot-tag {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-dot-tag::before {
            content: "";
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #94a3b8;
        }

        .status-dot-tag.buka {
            color: #15803d;
        }

        .status-dot-tag.buka::before {
            background: #16a34a;
        }

        .status-dot-tag.tutup {
            color: #b45309;
        }

        .status-dot-tag.tutup::before {
            background: #d97706;
        }

        .btn-row-action {
            padding: 8px 16px;
            border-radius: 999px;
            border: 1.5px solid #121a41;
            color: #121a41;
            font-size: 12.5px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
            transition: all 0.2s ease;
        }

        .btn-row-action:hover {
            background: #121a41;
            color: #f3d266;
        }

        /* Laci Pratinjau Detail */
        .item-drawer {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.35s cubic-bezier(0.22, 1, 0.36, 1), padding 0.3s ease;
            padding: 0 12px 0 62px;
        }

        .item-wrap.is-expanded .item-drawer {
            max-height: 140px;
            padding: 0 12px 14px 62px;
        }

        .item-drawer-box {
            padding-top: 10px;
            border-top: 1px dashed rgba(18, 26, 65, 0.14);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            font-size: 13px;
            color: #475569;
        }

        .info-chip {
            font-size: 11.5px;
            font-weight: 700;
            color: #b45309;
            background: #fffbeb;
            border: 1px solid #fde68a;
            padding: 4px 10px;
            border-radius: 6px;
        }

        .empty-inline {
            font-size: 13.5px;
            color: #64748b;
            margin: 0;
            padding: 6px 0;
        }

        .empty-inline a {
            color: #b45309;
            font-weight: 700;
            text-decoration: underline;
        }

        /* =========================================================
           RESPONSIVE TABLET & MOBILE
           ========================================================= */
        @media (max-width: 900px) {
            .cursor-glow {
                display: none;
            }

            .editorial-grid {
                grid-template-columns: 1fr;
                gap: 32px;
            }

            .kolom-ringkasan {
                position: static;
            }

            .editorial-title {
                font-size: 32px;
            }

            .kolom-editorial {
                padding: 24px 20px;
            }
        }

        @media (max-width: 540px) {
            .halaman-dashboard {
                padding: 20px 14px 48px !important;
            }

            .editorial-title {
                font-size: 28px;
            }

            .editorial-cta-row {
                flex-direction: column;
                align-items: stretch;
            }

            .btn-editorial-primary,
            .btn-editorial-secondary {
                justify-content: center;
            }

            .item-row {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }

            .item-drawer,
            .item-wrap.is-expanded .item-drawer {
                padding-left: 12px;
            }

            .btn-row-action {
                align-self: flex-start;
            }
        }
    </style>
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
                    <span class="editorial-eyebrow">PANEL MANAJEMEN REKRUTER</span>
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

    <script src="../assets/js/dashboard.js"></script>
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