<?php
require_once __DIR__ . '/../autoload.php';

use pbo_FP\Core\Database;
use pbo_FP\Models\Admin;

session_start();

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$halaman = 'dashboard';
$db = Database::getConnection();

$semuaAkun = Admin::semuaAkun();
$pengajuanMenunggu = Admin::pengajuanMenunggu();

$totalAkun = count($semuaAkun);
$totalMahasiswa = 0;
$totalRekruter = 0;
$totalAdmin = 0;

foreach ($semuaAkun as $ak) {
    if (!empty($ak['is_mahasiswa']))
        $totalMahasiswa++;
    if (!empty($ak['is_rekruter']))
        $totalRekruter++;
    if ($ak['role'] === 'admin')
        $totalAdmin++;
}
$jmlMenungguVerif = count($pengajuanMenunggu);

// Statistik event & pendaftaran di seluruh sistem
$totalEvent = (int) $db->query("SELECT COUNT(*) FROM event")->fetchColumn();
$eventBuka = (int) $db->query("SELECT COUNT(*) FROM event WHERE status_event = 'open_recruitment'")->fetchColumn();
$totalPendaftaran = (int) $db->query("SELECT COUNT(*) FROM pendaftaran")->fetchColumn();
$belumDiperiksa = (int) $db->query("SELECT COUNT(*) FROM pendaftaran WHERE status_pendaftaran = 'menunggu'")->fetchColumn();

// Perhitungan persentase & segmen SVG Donut Chart (r = 42 -> keliling = 263.89)
$totalPeran = $totalMahasiswa + $totalRekruter + $totalAdmin;
$kelilingDonut = 263.89;
$lenMhs = $totalPeran > 0 ? ($totalMahasiswa / $totalPeran) * $kelilingDonut : 0;
$lenRek = $totalPeran > 0 ? ($totalRekruter / $totalPeran) * $kelilingDonut : 0;
$lenAdm = $totalPeran > 0 ? ($totalAdmin / $totalPeran) * $kelilingDonut : 0;

$persenMhs = $totalPeran > 0 ? round(($totalMahasiswa / $totalPeran) * 100) : 0;
$persenRek = $totalPeran > 0 ? round(($totalRekruter / $totalPeran) * 100) : 0;
$persenAdm = $totalPeran > 0 ? max(0, 100 - $persenMhs - $persenRek) : 0;

$persenEventBuka = $totalEvent > 0 ? round(($eventBuka / $totalEvent) * 100) : 0;
$persenBelumDiperiksa = $totalPendaftaran > 0 ? round(($belumDiperiksa / $totalPendaftaran) * 100) : 0;

// 5 akun terbaru & maksimal 3 pratinjau pengajuan menunggu
$akunTerbaru = $akunTerbaru = $db->query("
    SELECT id_user, nama_user, email, role
    FROM user
    ORDER BY id_user DESC
    LIMIT 5
")->fetchAll(\PDO::FETCH_ASSOC);
$previewPengajuan = array_slice($pengajuanMenunggu, 0, 3);

// Daftar seluruh event beserta nama rekruter, jumlah divisi, dan jumlah pendaftar
$daftarEventSistem = $db->query("
    SELECT 
        e.id_event, e.nama_event, e.tanggal_event, e.status_event,
        u.nama_user AS nama_rekruter,
        (SELECT COUNT(*) FROM divisi d WHERE d.id_event = e.id_event) AS jml_divisi,
        (SELECT COUNT(*) FROM pendaftaran p JOIN divisi d2 ON d2.id_divisi = p.id_divisi WHERE d2.id_event = e.id_event) AS jml_pendaftar
    FROM event e
    JOIN rekruter r ON r.id_rekruter = e.id_rekruter
    JOIN user u ON u.id_user = r.id_user
    ORDER BY e.id_event DESC
")->fetchAll(\PDO::FETCH_ASSOC);

function formatTanggalAdmin(string $tanggal): string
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
    <title>Dashboard Admin - Sylvara</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/pendaftaran.css">
    <link rel="stylesheet" href="../assets/css/dashboard-admin.css?v=4">
</head>

<body>
    <div class="cursor-glow" id="cursorGlow" aria-hidden="true"></div>

    <?php include __DIR__ . '/../includes/navbar-admin.php'; ?>

    <main class="halaman-dashboard halaman-dash-admin">
        <section class="isi-dashboard">

            <!-- BARIS 1 (ASIMETRIS 7:5): HERO + KPI TERPADU (KIRI) & VERIFIKASI PANITIA (KANAN) -->
            <div class="bento-hero-grid">

                <!-- KIRI: SAPAAN, AKSI & 4 METRIK RINGKAS -->
                <div class="hero-command-box">
                    <div class="hero-top-meta">
                        <span class="system-pill">
                            <span class="live-dot"></span>
                            ADMIN CONTROL CENTER
                        </span>
                        <span class="sapaan-waktu" id="sapaanWaktu">Sistem Aktif</span>
                    </div>

                    <h1>Halo, <span><?= htmlspecialchars($_SESSION['nama_user'] ?? 'Admin') ?></span></h1>
                    <p>Pantau komposisi akun, otorisasi rekruter, dan aktivitas seluruh kepanitiaan kampus dari satu
                        panel.</p>

                    <div class="command-actions">
                        <a href="kelola_akun.php" class="btn-glass-ghost">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                <circle cx="9" cy="7" r="4" />
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                            </svg>
                            Kelola Akun
                        </a>
                        <a href="verifikasi.php" class="btn-gold-solid">
                            Verifikasi Rekruter
                            <?php if ($jmlMenungguVerif > 0): ?>
                                <span class="notif-count"><?= $jmlMenungguVerif ?></span>
                            <?php endif; ?>
                        </a>
                    </div>

                    <!-- 4 METRIK TELEMETRI MENYATU DI BAWAH SAPAAN -->
                    <div class="inline-telemetry-strip">
                        <div class="mini-metric">
                            <span class="metric-label">Total Event</span>
                            <strong class="metric-val kpi-counter"><?= $totalEvent ?></strong>
                            <small>Terdaftar</small>
                        </div>

                        <div class="mini-metric">
                            <span class="metric-label">Event Buka</span>
                            <strong class="metric-val warna-diterima kpi-counter"><?= $eventBuka ?></strong>
                            <small><?= $persenEventBuka ?>% aktif</small>
                        </div>

                        <div class="mini-metric">
                            <span class="metric-label">Pendaftaran</span>
                            <strong class="metric-val kpi-counter"><?= $totalPendaftaran ?></strong>
                            <small>Lamaran masuk</small>
                        </div>

                        <div class="mini-metric">
                            <span class="metric-label">Antrean Review</span>
                            <strong class="metric-val warna-menunggu kpi-counter"><?= $belumDiperiksa ?></strong>
                            <small><?= $persenBelumDiperiksa ?>% menunggu</small>
                        </div>
                    </div>
                </div>

                <!-- KANAN: SPOTLIGHT VERIFIKASI PANITIA (PRIORITAS UTAMA) -->
                <div class="bento-card card-verif-spotlight <?= $jmlMenungguVerif > 0 ? 'has-pending' : '' ?>">
                    <div>
                        <div class="bento-card-head">
                            <div>
                                <span class="eyebrow-muted">OTORISASI REKRUTER</span>
                                <h2>Verifikasi Rekruter</h2>
                            </div>
                            <span class="verif-counter-pill <?= $jmlMenungguVerif > 0 ? 'is-urgent' : 'is-clear' ?>">
                                <?php if ($jmlMenungguVerif > 0): ?>
                                    <span class="pulse-amber"></span>
                                    <?= $jmlMenungguVerif ?> Menunggu
                                <?php else: ?>
                                    Terverifikasi
                                <?php endif; ?>
                            </span>
                        </div>

                        <?php if ($jmlMenungguVerif > 0): ?>
                            <div class="verif-queue-list">
                                <?php foreach ($previewPengajuan as $pj): ?>
                                    <?php $inisialPj = strtoupper(substr($pj['nama_user'], 0, 2)); ?>
                                    <div class="verif-queue-item">
                                        <div class="queue-avatar"><?= htmlspecialchars($inisialPj) ?></div>
                                        <div class="queue-meta">
                                            <strong><?= htmlspecialchars($pj['nama_user']) ?></strong>
                                            <span><?= htmlspecialchars($pj['email']) ?></span>
                                        </div>
                                        <a href="verifikasi.php" class="btn-review-chip">Tinjau &rarr;</a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="verif-empty-modern">
                                <div class="check-ring" aria-hidden="true">
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="20 6 9 17 4 12" />
                                    </svg>
                                </div>
                                <div>
                                    <strong>Tidak ada antrean tertunda</strong>
                                    <p>Seluruh permohonan rekruter telah selesai diproses.</p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="verif-card-footer">
                        <span>Periksa kelengkapan berkas panitia sebelum menyetujui akses.</span>
                        <a href="verifikasi.php">Buka Panel &rarr;</a>
                    </div>
                </div>

            </div>

            <!-- BARIS 2 (ASIMETRIS 4:8): KOMPOSISI AKUN (KIRI RAMPING) & TABEL EVENT (KANAN LEBAR) -->
            <div class="bento-mid-grid">

                <!-- KIRI (4 KOLOM): DONUT CHART KOMPOSISI AKUN -->
                <div class="bento-card card-dark-glass">
                    <div class="bento-card-head">
                        <div>
                            <span class="eyebrow-gold">DISTRIBUSI PENGGUNA</span>
                            <h2>Komposisi Akun</h2>
                        </div>
                        <a href="kelola_akun.php" class="link-arrow-gold">Detail &rarr;</a>
                    </div>

                    <div class="donut-vertical-layout">
                        <div class="donut-wrapper">
                            <svg class="donut-svg" viewBox="0 0 100 100" aria-hidden="true">
                                <circle class="donut-track" cx="50" cy="50" r="42" />
                                <?php if ($totalPeran > 0): ?>
                                    <circle class="donut-seg seg-mhs" cx="50" cy="50" r="42"
                                        stroke-dasharray="<?= round($lenMhs, 2) ?> <?= $kelilingDonut ?>"
                                        stroke-dashoffset="0" />
                                    <circle class="donut-seg seg-rek" cx="50" cy="50" r="42"
                                        stroke-dasharray="<?= round($lenRek, 2) ?> <?= $kelilingDonut ?>"
                                        stroke-dashoffset="-<?= round($lenMhs, 2) ?>" />
                                    <circle class="donut-seg seg-adm" cx="50" cy="50" r="42"
                                        stroke-dasharray="<?= round($lenAdm, 2) ?> <?= $kelilingDonut ?>"
                                        stroke-dashoffset="-<?= round($lenMhs + $lenRek, 2) ?>" />
                                <?php endif; ?>
                            </svg>
                            <div class="donut-center">
                                <strong class="kpi-counter"><?= $totalAkun ?></strong>
                                <span>Total Akun</span>
                            </div>
                        </div>

                        <div class="donut-legend">
                            <div class="legend-row">
                                <div class="legend-label">
                                    <span class="dot-ind dot-mhs"></span>
                                    <span>Mahasiswa</span>
                                </div>
                                <div class="legend-val">
                                    <strong class="kpi-counter"><?= $totalMahasiswa ?></strong>
                                    <small><?= $persenMhs ?>%</small>
                                </div>
                            </div>

                            <div class="legend-row">
                                <div class="legend-label">
                                    <span class="dot-ind dot-rek"></span>
                                    <span>Rekruter</span>
                                </div>
                                <div class="legend-val">
                                    <strong class="kpi-counter"><?= $totalRekruter ?></strong>
                                    <small><?= $persenRek ?>%</small>
                                </div>
                            </div>

                            <div class="legend-row">
                                <div class="legend-label">
                                    <span class="dot-ind dot-adm"></span>
                                    <span>Admin</span>
                                </div>
                                <div class="legend-val">
                                    <strong class="kpi-counter"><?= $totalAdmin ?></strong>
                                    <small><?= $persenAdm ?>%</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- KANAN (8 KOLOM): EVENT DI SELURUH SISTEM -->
                <div class="bento-card panel-editorial-cream">
                    <div class="panel-head-clean">
                        <div>
                            <h2>Event di Seluruh Sistem</h2>
                            <small>Monitoring status rekrutmen & kuota divisi lintas panitia</small>
                        </div>

                        <div class="event-filter-group" id="adminEventFilter">
                            <button type="button" class="filter-chip active" data-filter="all">Semua</button>
                            <button type="button" class="filter-chip" data-filter="open_recruitment">Buka</button>
                            <button type="button" class="filter-chip" data-filter="other">Lainnya</button>
                        </div>
                    </div>

                    <div class="table-scroll">
                        <table class="tabel-modern" id="tabelEventSistem">
                            <thead>
                                <tr>
                                    <th>Event &amp; Rekruter</th>
                                    <th>Tanggal</th>
                                    <th>Status</th>
                                    <th>Divisi</th>
                                    <th>Pendaftar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($daftarEventSistem)): ?>
                                    <tr>
                                        <td colspan="5" class="empty-note">Belum ada event di sistem.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($daftarEventSistem as $ev): ?>
                                        <?php
                                        $rawSt = strtolower($ev['status_event']);
                                        $isOpen = ($rawSt === 'open_recruitment');
                                        $filterKey = $isOpen ? 'open_recruitment' : 'other';
                                        $labelSt = $isOpen ? 'Open Recruitment' : ucwords(str_replace('_', ' ', $rawSt));
                                        ?>
                                        <tr data-status="<?= $filterKey ?>">
                                            <td>
                                                <span class="ev-title"><?= htmlspecialchars($ev['nama_event']) ?></span>
                                                <span class="ev-recruiter">oleh
                                                    <?= htmlspecialchars($ev['nama_rekruter']) ?></span>
                                            </td>
                                            <td class="td-date">
                                                <?= htmlspecialchars(formatTanggalAdmin($ev['tanggal_event'])) ?>
                                            </td>
                                            <td>
                                                <span class="status-pill-modern <?= $isOpen ? 'is-open' : 'is-draft' ?>">
                                                    <span class="status-dot"></span>
                                                    <?= htmlspecialchars($labelSt) ?>
                                                </span>
                                            </td>
                                            <td><span class="count-chip"><?= (int) $ev['jml_divisi'] ?></span></td>
                                            <td><span class="count-chip chip-gold"><?= (int) $ev['jml_pendaftar'] ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>

            <!-- BARIS 3 (FULL 12 KOLOM): RIBBON HORIZONTAL AKUN TERBARU -->
            <div class="bento-card panel-editorial-cream">
                <div class="panel-head-clean">
                    <div>
                        <h2>Akun Terbaru Terdaftar</h2>
                        <small>5 pengguna terakhir yang bergabung ke ekosistem Sylvara</small>
                    </div>
                    <a href="kelola_akun.php" class="btn-outline-pill">Kelola Semua Akun &rarr;</a>
                </div>

                <?php if (empty($akunTerbaru)): ?>
                    <p class="empty-note">Belum ada akun terdaftar.</p>
                <?php else: ?>
                    <div class="user-ribbon-grid">
                        <?php foreach ($akunTerbaru as $ak): ?>
                            <?php
                            $role = $ak['role'] ?? 'mahasiswa';
                            if ($role === 'admin') {
                                $badgeClass = 'peran-admin';
                            } elseif ($role === 'rekruter') {
                                $badgeClass = 'peran-panitia';
                            } elseif ($role === 'calon_rekruter') {
                                $badgeClass = 'peran-calon';
                            } else {
                                $badgeClass = 'peran-mahasiswa';
                            }
                            $inisialUser = strtoupper(substr($ak['nama_user'] ?? 'US', 0, 2));
                            ?>
                            <div class="user-ribbon-card">
                                <div class="ribbon-card-top">
                                    <div class="user-avatar-chip <?= $badgeClass ?>">
                                        <?= htmlspecialchars($inisialUser) ?>
                                    </div>
                                    <span class="peran-badge <?= $badgeClass ?>">
                                        <?= htmlspecialchars(ucwords(str_replace('_', ' ', $role))) ?>
                                    </span>
                                </div>
                                <strong class="ribbon-name" title="<?= htmlspecialchars($ak['nama_user'] ?? '') ?>">
                                    <?= htmlspecialchars($ak['nama_user'] ?? '') ?>
                                </strong>
                                <span class="ribbon-email" title="<?= htmlspecialchars($ak['email'] ?? '') ?>">
                                    <?= htmlspecialchars($ak['email'] ?? '') ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        </section>
    </main>

    <script src="../assets/js/dashboard.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", () => {
            // 1. Sapaan Waktu Dinamis
            const sapaanEl = document.getElementById("sapaanWaktu");
            if (sapaanEl) {
                const jam = new Date().getHours();
                let salam = "Selamat Malam";
                if (jam >= 4 && jam < 11) salam = "Selamat Pagi";
                else if (jam >= 11 && jam < 15) salam = "Selamat Siang";
                else if (jam >= 15 && jam < 18) salam = "Selamat Sore";
                sapaanEl.textContent = salam;
            }

            // 2. Ambient Cursor Glow (Desktop)
            const glow = document.getElementById("cursorGlow");
            if (glow && window.matchMedia("(pointer: fine)").matches) {
                window.addEventListener("mousemove", (e) => {
                    glow.style.left = `${e.clientX}px`;
                    glow.style.top = `${e.clientY}px`;
                }, { passive: true });
            }

            // 3. Animasi Counter Angka KPI
            document.querySelectorAll(".kpi-counter").forEach((el) => {
                const target = parseInt(el.textContent.trim(), 10);
                if (isNaN(target) || target === 0) return;

                let current = 0;
                const stepTime = Math.max(Math.floor(650 / target), 25);
                el.textContent = "0";

                const timer = setInterval(() => {
                    current += 1;
                    el.textContent = current;
                    if (current >= target) {
                        el.textContent = target;
                        clearInterval(timer);
                    }
                }, stepTime);
            });

            // 4. Filter Status Event di Tabel Sistem
            const filterBtns = document.querySelectorAll("#adminEventFilter .filter-chip");
            const eventRows = document.querySelectorAll("#tabelEventSistem tbody tr[data-status]");

            filterBtns.forEach((btn) => {
                btn.addEventListener("click", () => {
                    const kategori = btn.dataset.filter;
                    filterBtns.forEach((b) => b.classList.remove("active"));
                    btn.classList.add("active");

                    eventRows.forEach((row) => {
                        const cocok = kategori === "all" || row.dataset.status === kategori;
                        row.style.display = cocok ? "" : "none";
                    });
                });
            });
        });
    </script>
</body>

</html>