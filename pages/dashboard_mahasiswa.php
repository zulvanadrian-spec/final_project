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

// Ambil maksimal 6 pendaftaran terbaru & 4 event terbaru
$pendaftaranTerbaru = array_slice($daftarStatus, 0, 6);
$eventTerbaru       = array_slice($semuaEvent, 0, 4);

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
                linear-gradient(
                    180deg,
                    #040035 0%,
                    #121a41 28%,
                    #3b4876 52%,
                    #b9c2d8 74%,
                    #FAF8F5 92%
                ) !important;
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
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 26px;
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
            0% { box-shadow: 0 0 0 0 rgba(74, 222, 128, 0.65); }
            70% { box-shadow: 0 0 0 7px rgba(74, 222, 128, 0); }
            100% { box-shadow: 0 0 0 0 rgba(74, 222, 128, 0); }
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
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: #D4AF37;
            margin-bottom: 12px;
        }

        .editorial-title {
            font-family: 'Playfair Display', Georgia, serif !important;
            font-size: 42px;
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

        /* KPI Strip Interaktif */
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
            padding: 14px 10px;
            text-align: center;
            cursor: pointer;
            user-select: none;
            transition: transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1),
                        border-color 0.2s ease,
                        background 0.2s ease;
        }

        .kpi-mini:hover {
            transform: translateY(-3px);
            background: rgba(11, 16, 43, 0.75);
            border-color: rgba(212, 175, 55, 0.6);
        }

        .kpi-mini:active {
            transform: scale(0.96);
        }

        .kpi-mini.is-selected {
            background: rgba(11, 16, 43, 0.85);
            border-color: #D4AF37;
            box-shadow: 0 8px 20px rgba(4, 0, 53, 0.25);
        }

        .kpi-mini strong {
            display: block;
            font-size: 22px;
            font-weight: 800;
            line-height: 1.15;
            color: #ffffff;
            margin-bottom: 4px;
        }

        .kpi-mini.menunggu strong { color: #fbbf24; }
        .kpi-mini.diterima strong { color: #4ade80; }
        .kpi-mini.ditolak strong  { color: #f87171; }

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

        /* --- KOLOM KANAN: KANVAS EDITORIAL CREAM YANG MENYATU DENGAN GRADASI BAWAH --- */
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

        /* Pill Filter Tab untuk Event */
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

        /* DAFTAR EVENT BERGAYA BARIS EDITORIAL */
        .event-rows {
            display: flex;
            flex-direction: column;
        }

        .event-item-wrap {
            border-bottom: 1px solid rgba(18, 26, 65, 0.08);
            border-radius: 12px;
            transition: background 0.2s ease;
        }

        .event-item-wrap:last-child {
            border-bottom: none;
        }

        .event-item-wrap:hover,
        .event-item-wrap.is-expanded {
            background: rgba(18, 26, 65, 0.04);
        }

        .event-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 14px 10px;
            cursor: pointer;
        }

        .event-row-left {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
        }

        .event-code {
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

        .event-item-wrap:hover .event-code,
        .event-item-wrap.is-expanded .event-code {
            background: #121a41;
            color: #f3d266;
        }

        .event-meta h3 {
            margin: 0 0 4px;
            font-size: 15.5px;
            font-weight: 700;
            color: #121a41;
            text-transform: capitalize;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .chevron-hint {
            font-size: 11px;
            color: #94a3b8;
            transition: transform 0.25s ease;
        }

        .event-item-wrap.is-expanded .chevron-hint {
            transform: rotate(180deg);
            color: #121a41;
        }

        .event-submeta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            font-size: 12.5px;
            color: #64748b;
        }

        .event-tanggal-row.mendesak {
            color: #b45309;
            font-weight: 700;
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

        .status-dot-tag.buka { color: #15803d; }
        .status-dot-tag.buka::before { background: #16a34a; }

        .status-dot-tag.rencana { color: #b45309; }
        .status-dot-tag.rencana::before { background: #d97706; }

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

        /* Laci Pratinjau Event */
        .event-drawer {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.35s cubic-bezier(0.22, 1, 0.36, 1), padding 0.3s ease;
            padding: 0 12px 0 62px;
        }

        .event-item-wrap.is-expanded .event-drawer {
            max-height: 160px;
            padding: 0 12px 14px 62px;
        }

        .event-drawer-box {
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

        .countdown-chip {
            font-size: 11.5px;
            font-weight: 700;
            color: #b45309;
            background: #fffbeb;
            border: 1px solid #fde68a;
            padding: 4px 10px;
            border-radius: 6px;
        }

        /* RIWAYAT PENDAFTARAN TERBARU + STEPPER INTERAKTIF */
        .active-filter-tag {
            display: none;
            align-items: center;
            gap: 6px;
            font-size: 11.5px;
            font-weight: 700;
            color: #f3d266;
            background: #121a41;
            padding: 3px 10px;
            border-radius: 999px;
            cursor: pointer;
        }

        .active-filter-tag.show {
            display: inline-flex;
        }

        .riwayat-strip {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .riwayat-item-wrap {
            border-radius: 10px;
            padding: 8px 10px;
            cursor: pointer;
            transition: background 0.2s ease;
        }

        .riwayat-item-wrap:hover,
        .riwayat-item-wrap.is-expanded {
            background: rgba(18, 26, 65, 0.04);
        }

        .riwayat-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .riwayat-kiri {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .riwayat-titik {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #94a3b8;
            flex-shrink: 0;
        }

        .riwayat-item-wrap.diterima .riwayat-titik {
            background: #16a34a;
            box-shadow: 0 0 0 4px #dcfce7;
        }

        .riwayat-item-wrap.menunggu .riwayat-titik {
            background: #d97706;
            box-shadow: 0 0 0 4px #fef3c7;
        }

        .riwayat-item-wrap.ditolak .riwayat-titik {
            background: #dc2626;
            box-shadow: 0 0 0 4px #fee2e2;
        }

        .riwayat-teks strong {
            display: block;
            font-size: 14.5px;
            font-weight: 700;
            color: #121a41;
        }

        .riwayat-teks span {
            font-size: 12.5px;
            color: #64748b;
        }

        .riwayat-pill {
            font-size: 11.5px;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 999px;
            border: 1px solid #cbd5e1;
            color: #475569;
            background: #ffffff;
            white-space: nowrap;
        }

        .riwayat-item-wrap.diterima .riwayat-pill {
            color: #15803d;
            border-color: #bbf7d0;
            background: #ecfdf5;
        }

        .riwayat-item-wrap.menunggu .riwayat-pill {
            color: #b45309;
            border-color: #fde68a;
            background: #fffbeb;
        }

        .riwayat-item-wrap.ditolak .riwayat-pill {
            color: #b91c1c;
            border-color: #fecaca;
            background: #fef2f2;
        }

        /* Stepper Progres 3 Tahap */
        .riwayat-stepper {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.32s ease, margin-top 0.25s ease;
            padding-left: 22px;
        }

        .riwayat-item-wrap.is-expanded .riwayat-stepper {
            max-height: 90px;
            margin-top: 10px;
        }

        .stepper-line {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            padding-top: 10px;
            border-top: 1px dashed rgba(18, 26, 65, 0.14);
            font-size: 11.5px;
        }

        .step-node {
            color: #94a3b8;
        }

        .step-node.done {
            color: #15803d;
            font-weight: 700;
        }

        .step-node.active-wait {
            color: #b45309;
            font-weight: 700;
        }

        .step-node.rejected {
            color: #b91c1c;
            font-weight: 700;
        }

        .empty-inline {
            font-size: 13.5px;
            color: #64748b;
            margin: 0;
            padding: 8px 0;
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

            .event-row {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }

            .event-drawer,
            .event-item-wrap.is-expanded .event-drawer {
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

    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <main class="halaman-dashboard">
        <div class="editorial-shell">

            <div class="editorial-topbar">
                <div class="editorial-breadcrumb">
                    Sylvara &nbsp;/&nbsp; <span>Dashboard Mahasiswa</span>
                </div>
                <div class="live-status-pill">
                    <span class="pulse-dot" aria-hidden="true"></span>
                    <span id="sapaanWaktu">Portal Aktif</span>
                </div>
            </div>

            <div class="editorial-grid">

                <!-- KOLOM KIRI: SAPAAN, AKSI & KPI INTERAKTIF -->
                <aside class="kolom-ringkasan">
                    <span class="editorial-eyebrow">PORTAL KEPANITIAAN KAMPUS</span>
                    <h1 class="editorial-title">
                        Halo, <span id="namaUser"><?= htmlspecialchars($_SESSION['nama_user']) ?></span>!
                    </h1>
                    <p class="editorial-desc">
                        Siap berkontribusi di kepanitiaan kampus? Klik angka statistik di bawah
                        untuk memfilter progres seleksimu secara langsung.
                    </p>

                    <div class="editorial-cta-row">
                        <a href="events.php" class="btn-editorial-primary">Jelajahi Semua Event &rarr;</a>
                        <a href="pendaftaran.php" class="btn-editorial-secondary">Cek Status Seleksi</a>
                    </div>

                    <div class="kpi-hint">
                        <span>Ringkasan Pendaftaran</span>
                        <span>Klik untuk filter &darr;</span>
                    </div>

                    <div class="kpi-strip" id="kpiStrip">
                        <div class="kpi-mini total is-selected" role="button" tabindex="0" data-filter="all">
                            <strong class="kpi-angka"><?= $totalPendaftaran ?></strong>
                            <span>Total</span>
                        </div>
                        <div class="kpi-mini menunggu" role="button" tabindex="0" data-filter="menunggu">
                            <strong class="kpi-angka"><?= $jumlahMenunggu ?></strong>
                            <span>Menunggu</span>
                        </div>
                        <div class="kpi-mini diterima" role="button" tabindex="0" data-filter="diterima">
                            <strong class="kpi-angka"><?= $jumlahDiterima ?></strong>
                            <span>Diterima</span>
                        </div>
                        <div class="kpi-mini ditolak" role="button" tabindex="0" data-filter="ditolak">
                            <strong class="kpi-angka"><?= $jumlahDitolak ?></strong>
                            <span>Ditolak</span>
                        </div>
                    </div>

                    <?php
                        $persenDiterima = $totalPendaftaran > 0 ? round(($jumlahDiterima / $totalPendaftaran) * 100) : 0;
                        $persenMenunggu = $totalPendaftaran > 0 ? round(($jumlahMenunggu / $totalPendaftaran) * 100) : 0;
                    ?>
                    <div class="journey-meter">
                        <div class="journey-meter-top">
                            <span>Rasio Kelulusan Kepanitiaan</span>
                            <strong><?= $persenDiterima ?>% Diterima</strong>
                        </div>
                        <div class="journey-track" title="Hijau: Diterima | Kuning: Menunggu">
                            <div class="journey-fill-diterima" style="width: <?= $persenDiterima ?>%;"></div>
                            <div class="journey-fill-menunggu" style="width: <?= $persenMenunggu ?>%;"></div>
                        </div>
                    </div>
                </aside>

                <!-- KOLOM KANAN: KANVAS EDITORIAL CREAM -->
                <div class="kolom-editorial">

                    <!-- BAGIAN 1: DAFTAR EVENT TERBUKA -->
                    <section class="editorial-block">
                        <div class="block-head">
                            <span class="block-label">Event yang Sedang Buka</span>
                            <a href="events.php" class="block-link">Semua event &rarr;</a>
                        </div>

                        <?php if (!empty($eventTerbaru)): ?>
                            <div class="filter-pills" id="eventFilterPills">
                                <button type="button" class="filter-pill-btn active" data-event-filter="all">Semua</button>
                                <button type="button" class="filter-pill-btn" data-event-filter="open_recruitment">Open Recruitment</button>
                                <button type="button" class="filter-pill-btn" data-event-filter="direncanakan">Direncanakan</button>
                            </div>
                        <?php endif; ?>

                        <?php if (empty($eventTerbaru)): ?>
                            <p class="empty-inline">Belum ada event tersedia saat ini.</p>
                        <?php else: ?>
                            <div class="event-rows" id="eventRowsList">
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
                                        $deskripsiEv = method_exists($e, 'getDeskripsi') ? trim((string) $e->getDeskripsi()) : '';
                                    ?>
                                    <div class="event-item-wrap" data-event-status="<?= htmlspecialchars($rawStatus) ?>">
                                        <div class="event-row">
                                            <div class="event-row-left">
                                                <div class="event-code"><?= htmlspecialchars($inisial) ?></div>
                                                <div class="event-meta">
                                                    <h3>
                                                        <?= htmlspecialchars($namaEv) ?>
                                                        <span class="chevron-hint" aria-hidden="true">&#9662;</span>
                                                    </h3>
                                                    <div class="event-submeta">
                                                        <span class="status-dot-tag <?= $kelasStatus ?>">
                                                            <?= htmlspecialchars($labelStatus) ?>
                                                        </span>
                                                        <span>&bull;</span>
                                                        <span class="event-tanggal-row" data-tanggal="<?= htmlspecialchars($tglMentah) ?>">
                                                            <?= htmlspecialchars(formatTanggalSingkat($tglMentah)) ?>
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                            <a href="detail_event.php?id=<?= (int) $e->getIdEvent() ?>" class="btn-row-action" onclick="event.stopPropagation();">
                                                Daftar &rarr;
                                            </a>
                                        </div>

                                        <div class="event-drawer">
                                            <div class="event-drawer-box">
                                                <span>
                                                    <?= $deskripsiEv !== ''
                                                        ? htmlspecialchars(mb_strimwidth($deskripsiEv, 0, 115, '...'))
                                                        : 'Klik tombol Daftar untuk melihat daftar divisi dan kuota yang tersedia.' ?>
                                                </span>
                                                <span class="countdown-chip" data-countdown="<?= htmlspecialchars($tglMentah) ?>">
                                                    Cek Jadwal
                                                </span>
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

                    <!-- BAGIAN 2: PENDAFTARAN TERBARU -->
                    <section class="editorial-block">
                        <div class="block-head">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <span class="block-label">Pendaftaran Terbaru</span>
                                <span class="active-filter-tag" id="resetFilterTag" title="Klik untuk menampilkan semua">
                                    Filter: <span id="activeFilterName">Semua</span> &times;
                                </span>
                            </div>
                            <a href="pendaftaran.php" class="block-link">Riwayat &rarr;</a>
                        </div>

                        <?php if (empty($pendaftaranTerbaru)): ?>
                            <p class="empty-inline">Kamu belum pernah mendaftar ke kepanitiaan mana pun.</p>
                        <?php else: ?>
                            <div class="riwayat-strip" id="riwayatStrip">
                                <?php foreach ($pendaftaranTerbaru as $s): ?>
                                    <?php $st = strtolower($s['status_pendaftaran']); ?>
                                    <div class="riwayat-item-wrap <?= htmlspecialchars($st) ?>" data-status="<?= htmlspecialchars($st) ?>">
                                        <div class="riwayat-row">
                                            <div class="riwayat-kiri">
                                                <span class="riwayat-titik" aria-hidden="true"></span>
                                                <div class="riwayat-teks">
                                                    <strong><?= htmlspecialchars($s['nama_event']) ?></strong>
                                                    <span>Divisi <?= htmlspecialchars($s['nama_divisi']) ?> &bull; <small style="opacity:0.75;">klik detail</small></span>
                                                </div>
                                            </div>
                                            <span class="riwayat-pill">
                                                <?= htmlspecialchars(ucfirst($st)) ?>
                                            </span>
                                        </div>

                                        <div class="riwayat-stepper">
                                            <div class="stepper-line">
                                                <div class="step-node done">&#10003; Terkirim</div>
                                                <div class="step-node <?= $st === 'menunggu' ? 'active-wait' : 'done' ?>">
                                                    <?= $st === 'menunggu' ? '&#9679; Review Panitia' : '&#10003; Selesai Review' ?>
                                                </div>
                                                <div class="step-node <?= $st === 'diterima' ? 'done' : ($st === 'ditolak' ? 'rejected' : '') ?>">
                                                    <?php
                                                        if ($st === 'diterima') echo '&#10003; Diterima';
                                                        elseif ($st === 'ditolak') echo '&#10005; Belum Lolos';
                                                        else echo '&#9675; Menunggu Hasil';
                                                    ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <p class="empty-inline" id="riwayatFilterEmpty" style="display: none;">
                                Belum ada riwayat pendaftaran dengan status ini.
                            </p>
                        <?php endif; ?>
                    </section>

                </div>

            </div>
        </div>
    </main>

    <!-- 1. File eksternal (tombol hamburger, dll) -->
    <script src="../assets/js/dashboard.js"></script>

    <!-- 2. Interaktivitas Dashboard -->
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
                sapaanEl.textContent = `${salam} • Siap Berkarya`;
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

            // 4. Filter Interaktif Pendaftaran via Klik KPI
            const kpiCards = document.querySelectorAll(".kpi-mini[data-filter]");
            const riwayatItems = document.querySelectorAll(".riwayat-item-wrap");
            const riwayatEmpty = document.getElementById("riwayatFilterEmpty");
            const resetTag = document.getElementById("resetFilterTag");
            const activeFilterName = document.getElementById("activeFilterName");

            function terapkanFilterRiwayat(statusFilter) {
                kpiCards.forEach((c) => {
                    c.classList.toggle("is-selected", c.dataset.filter === statusFilter);
                });

                let tampil = 0;
                riwayatItems.forEach((item) => {
                    const cocok = statusFilter === "all" || item.dataset.status === statusFilter;
                    item.style.display = cocok ? "" : "none";
                    if (cocok) tampil++;
                });

                if (riwayatEmpty) {
                    riwayatEmpty.style.display = (riwayatItems.length > 0 && tampil === 0) ? "block" : "none";
                }

                if (resetTag && activeFilterName) {
                    if (statusFilter === "all") {
                        resetTag.classList.remove("show");
                    } else {
                        activeFilterName.textContent = statusFilter.charAt(0).toUpperCase() + statusFilter.slice(1);
                        resetTag.classList.add("show");
                    }
                }
            }

            kpiCards.forEach((card) => {
                card.addEventListener("click", () => {
                    const pilihan = card.dataset.filter;
                    const sudahAktif = card.classList.contains("is-selected") && pilihan !== "all";
                    terapkanFilterRiwayat(sudahAktif ? "all" : pilihan);
                });

                card.addEventListener("keydown", (e) => {
                    if (e.key === "Enter" || e.key === " ") {
                        e.preventDefault();
                        card.click();
                    }
                });
            });

            if (resetTag) {
                resetTag.addEventListener("click", () => terapkanFilterRiwayat("all"));
            }

            // 5. Expand/Collapse Stepper pada Baris Riwayat
            riwayatItems.forEach((item) => {
                item.addEventListener("click", () => {
                    item.classList.toggle("is-expanded");
                });
            });

            // 6. Tab Filter & Laci Pratinjau pada Baris Event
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

            eventWraps.forEach((wrap) => {
                const row = wrap.querySelector(".event-row");
                if (row) {
                    row.addEventListener("click", () => {
                        wrap.classList.toggle("is-expanded");
                    });
                }
            });

            // 7. Penanda Tanggal & Hitung Mundur Hari H
            const hariIni = new Date();
            hariIni.setHours(0, 0, 0, 0);

            document.querySelectorAll(".event-tanggal-row[data-tanggal]").forEach((el) => {
                const tanggalEvent = new Date(el.dataset.tanggal.trim());
                if (!isNaN(tanggalEvent.getTime())) {
                    const selisihHari = Math.ceil((tanggalEvent - hariIni) / (1000 * 60 * 60 * 24));
                    if (selisihHari >= 0 && selisihHari <= 7) {
                        el.classList.add("mendesak");
                    }
                }
            });

            document.querySelectorAll(".countdown-chip[data-countdown]").forEach((chip) => {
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