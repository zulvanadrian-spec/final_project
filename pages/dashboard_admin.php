<?php
require_once __DIR__ . '/../autoload.php';

use pbo_FP\Core\Database;
use pbo_FP\Models\Admin;

session_start();

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$halaman = 'dashboard';$db = Database::getConnection();

$semuaAkun = Admin::semuaAkun();$pengajuanMenunggu = Admin::pengajuanMenunggu();

$totalAkun      = count($semuaAkun);
$totalMahasiswa = 0;
$totalRekruter  = 0;
$totalAdmin     = 0;

foreach ($semuaAkun as $ak) {
    if (!empty($ak['is_mahasiswa'])) $totalMahasiswa++;
    if (!empty($ak['is_rekruter'])) $totalRekruter++;
    if ($ak['role'] === 'admin') $totalAdmin++;
}
$jmlMenungguVerif = count($pengajuanMenunggu);

// Statistik event & pendaftaran di seluruh sistem
$totalEvent       = (int) $db->query("SELECT COUNT(*) FROM event")->fetchColumn();
$eventBuka        = (int) $db->query("SELECT COUNT(*) FROM event WHERE status_event = 'open_recruitment'")->fetchColumn();
$totalPendaftaran = (int) $db->query("SELECT COUNT(*) FROM pendaftaran")->fetchColumn();
$belumDiperiksa   = (int) $db->query("SELECT COUNT(*) FROM pendaftaran WHERE status_pendaftaran = 'menunggu'")->fetchColumn();

// Perhitungan persentase & segmen SVG Donut Chart (r = 42 -> keliling = 263.89)
$totalPeran    = $totalMahasiswa + $totalRekruter + $totalAdmin;
$kelilingDonut = 263.89;
$lenMhs = $totalPeran > 0 ? ($totalMahasiswa / $totalPeran) * $kelilingDonut : 0;
$lenRek = $totalPeran > 0 ? ($totalRekruter / $totalPeran) * $kelilingDonut : 0;
$lenAdm = $totalPeran > 0 ? ($totalAdmin / $totalPeran) * $kelilingDonut : 0;

$persenMhs = $totalPeran > 0 ? round(($totalMahasiswa / $totalPeran) * 100) : 0;
$persenRek = $totalPeran > 0 ? round(($totalRekruter / $totalPeran) * 100) : 0;
$persenAdm = $totalPeran > 0 ? max(0, 100 - $persenMhs - $persenRek) : 0;
$persenMhs = $totalAkun > 0 ? round(($totalMahasiswa / $totalAkun) * 100) : 0;
$persenRek = $totalAkun > 0 ? round(($totalRekruter / $totalAkun) * 100) : 0;
$persenAdm = $totalAkun > 0 ? max(0, 100 - $persenMhs -$persenRek) : 0;

$persenEventBuka      = $totalEvent > 0 ? round(($eventBuka / $totalEvent) * 100) : 0;
$persenBelumDiperiksa = $totalPendaftaran > 0 ? round(($belumDiperiksa / $totalPendaftaran) * 100) : 0;

// 5 akun terbaru & maksimal 3 pratinjau pengajuan menunggu
$akunTerbaru       = array_slice(array_reverse($semuaAkun), 0, 5);
$previewPengajuan  = array_slice($pengajuanMenunggu, 0, 3);

// Daftar seluruh event beserta nama rekruter, jumlah divisi, dan jumlah pendaftar
$daftarEventSistem =$db->query("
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

function formatTanggalAdmin(string $tanggal): string {$bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
    ];
    $ts = strtotime($tanggal);
    if (!$ts) return$tanggal;
    return date('d', $ts) . ' ' .$bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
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
    <link rel="stylesheet" href="../assets/css/dashboard-admin.css?v=3">
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar-admin.php'; ?>

    <main class="halaman-dashboard halaman-dash-admin">
        <section class="isi-dashboard">

            <!-- 1. TOP COMMAND HEADER -->
            <header class="admin-command-bar">
                <div class="command-title">
                    <span class="system-pill">
                        <span class="live-dot"></span>
                        ADMIN CONTROL CENTER
                    </span>
                    <h1>Halo, <?= htmlspecialchars($_SESSION['nama_user'] ?? 'Admin') ?></h1>
                    <p>Pantau komposisi akun, verifikasi rekruter, dan aktivitas event secara menyeluruh.</p>
                </div>

                <div class="command-actions">
                    <a href="kelola_akun.php" class="btn-glass-ghost">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                        Kelola Akun
                    </a>
                    <a href="verifikasi.php" class="btn-gold-solid">
                        Verifikasi Panitia
                        <?php if ($jmlMenungguVerif > 0): ?>
                            <span class="notif-count"><?= $jmlMenungguVerif ?></span>
                        <?php endif; ?>
                    </a>
                </div>
            </header>

            <!-- 2. BENTO ANALYTICS ROW: KOMPOSISI AKUN & ANTREAN VERIFIKASI -->
            <div class="bento-top-grid">

                <!-- KARTU KIRI: KOMPOSISI AKUN + DONUT CHART -->
                <div class="bento-card card-dark-glass">
                    <div class="bento-card-head">
                        <div>
                            <span class="eyebrow-gold">DISTRIBUSI PENGGUNA</span>
                            <h2>Komposisi Akun Sistem</h2>
                        </div>
                        <a href="kelola_akun.php" class="link-arrow-gold">Detail &rarr;</a>
                    </div>

                    <div class="donut-layout">
                        <div class="donut-wrapper">
                            <svg class="donut-svg" viewBox="0 0 100 100" aria-hidden="true">
                                <circle class="donut-track" cx="50" cy="50" r="42" />
                                <?php if ($totalAkun > 0): ?>
                                    <circle class="donut-seg seg-mhs" cx="50" cy="50" r="42"
                                        stroke-dasharray="<?= round($lenMhs, 2) ?> <?=$kelilingDonut ?>"
                                        stroke-dashoffset="0" />
                                    <circle class="donut-seg seg-rek" cx="50" cy="50" r="42"
                                        stroke-dasharray="<?= round($lenRek, 2) ?> <?=$kelilingDonut ?>"
                                        stroke-dashoffset="-<?= round($lenMhs, 2) ?>" />
                                    <circle class="donut-seg seg-adm" cx="50" cy="50" r="42"
                                        stroke-dasharray="<?= round($lenAdm, 2) ?> <?=$kelilingDonut ?>"
                                        stroke-dashoffset="-<?= round($lenMhs +$lenRek, 2) ?>" />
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

                <!-- KARTU KANAN: SOROTAN ANTREAN VERIFIKASI REKRUTER -->
                <div class="bento-card card-verif-spotlight <?= $jmlMenungguVerif > 0 ? 'has-pending' : '' ?>">
                    <div class="bento-card-head">
                        <div>
                            <span class="eyebrow-muted">OTORISASI REKRUTER</span>
                            <h2>Verifikasi Panitia</h2>
                        </div>
                        <span class="verif-counter-pill <?= $jmlMenungguVerif > 0 ? 'is-urgent' : 'is-clear' ?>">
                            <?php if ($jmlMenungguVerif > 0): ?>
                                <span class="pulse-amber"></span>
                                <?= $jmlMenungguVerif ?> Menunggu
                            <?php else: ?>
                                Semua Terverifikasi
                            <?php endif; ?>
                        </span>
                    </div>

                    <?php if ($jmlMenungguVerif > 0): ?>
                        <div class="verif-queue-list">
                            <?php foreach ($previewPengajuan as$pj): ?>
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
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                            </div>
                            <div>
                                <strong>Tidak ada antrean tertunda</strong>
                                <p>Seluruh permohonan rekruter telah selesai diproses.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

            </div>

            <!-- 3. FOUR-COLUMN SYSTEM TELEMETRY STRIP -->
            <div class="telemetry-grid">
                <div class="tele-card">
                    <div class="tele-top">
                        <span>Total Event</span>
                        <div class="tele-icon icon-navy" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                                <line x1="16" y1="2" x2="16" y2="6"/>
                                <line x1="8" y1="2" x2="8" y2="6"/>
                                <line x1="3" y1="10" x2="21" y2="10"/>
                            </svg>
                        </div>
                    </div>
                    <strong class="tele-num kpi-counter"><?= $totalEvent ?></strong>
                    <small class="tele-sub">Terdaftar di platform</small>
                </div>

                <div class="tele-card">
                    <div class="tele-top">
                        <span>Event Buka</span>
                        <div class="tele-icon icon-emerald" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
                            </svg>
                        </div>
                    </div>
                    <div class="tele-num-row">
                        <strong class="tele-num warna-diterima kpi-counter"><?= $eventBuka ?></strong>
                        <span class="tele-pct"><?= $persenEventBuka ?>% aktif</span>
                    </div>
                    <div class="mini-progress">
                        <div class="mini-progress-bar bar-emerald" style="width: <?= $persenEventBuka ?>%;"></div>
                    </div>
                </div>

                <div class="tele-card">
                    <div class="tele-top">
                        <span>Total Pendaftaran</span>
                        <div class="tele-icon icon-indigo" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                <polyline points="14 2 14 8 20 8"/>
                                <line x1="16" y1="13" x2="8" y2="13"/>
                                <line x1="16" y1="17" x2="8" y2="17"/>
                            </svg>
                        </div>
                    </div>
                    <strong class="tele-num kpi-counter"><?= $totalPendaftaran ?></strong>
                    <small class="tele-sub">Lamaran divisi masuk</small>
                </div>

                <div class="tele-card">
                    <div class="tele-top">
                        <span>Belum Diperiksa</span>
                        <div class="tele-icon icon-amber" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"/>
                                <polyline points="12 6 12 12 16 14"/>
                            </svg>
                        </div>
                    </div>
                    <div class="tele-num-row">
                        <strong class="tele-num warna-menunggu kpi-counter"><?= $belumDiperiksa ?></strong>
                        <span class="tele-pct"><?= $persenBelumDiperiksa ?>% antrean</span>
                    </div>
                    <div class="mini-progress">
                        <div class="mini-progress-bar bar-amber" style="width: <?= $persenBelumDiperiksa ?>%;"></div>
                    </div>
                </div>
            </div>

            <!-- 4. BOTTOM WORKSPACE: AKUN TERBARU (KIRI) & TABEL EVENT SISTEM (KANAN) -->
            <div class="bento-bottom-grid">

                <!-- KIRI: AKUN TERBARU -->
                <div class="bento-card panel-clean">
                    <div class="panel-head-clean">
                        <div>
                            <h2>Akun Terbaru</h2>
                            <small>5 pengguna terakhir di sistem</small>
                        </div>
                        <a href="kelola_akun.php" class="btn-outline-pill">Semua &rarr;</a>
                    </div>

                    <?php if (empty($akunTerbaru)): ?>
                        <p class="empty-note">Belum ada akun terdaftar.</p>
                    <?php else: ?>
                        <div class="user-feed-list">
                            <?php foreach ($akunTerbaru as$ak): ?>
                                <?php
                                    $role = $ak['role'];$badgeClass = $role === 'admin' ? 'peran-admin' : ($role === 'rekruter' ? 'peran-panitia' : 'peran-mahasiswa');
                                    $inisialUser = strtoupper(substr($ak['nama_user'], 0, 2));
                                ?>
                                <div class="user-feed-item">
                                    <div class="user-avatar-chip <?= $badgeClass ?>">
                                        <?= htmlspecialchars($inisialUser) ?>
                                    </div>
                                    <div class="user-feed-info">
                                        <strong><?= htmlspecialchars($ak['nama_user']) ?></strong>
                                        <span><?= htmlspecialchars($ak['email']) ?></span>
                                    </div>
                                    <span class="peran-badge <?= $badgeClass ?>">
                                        <?= ucfirst(htmlspecialchars($role)) ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- KANAN: EVENT DI SELURUH SISTEM -->
                <div class="bento-card panel-clean">
                    <div class="panel-head-clean">
                        <div>
                            <h2>Event di Seluruh Sistem</h2>
                            <small>Monitoring status rekrutmen & kuota pendaftar</small>
                        </div>
                        <span class="hanya-baca">Mode Baca</span>
                    </div>

                    <div class="table-scroll">
                        <table class="tabel-modern">
                            <thead>
                                <tr>
                                    <th>Event & Rekruter</th>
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
                                    <?php foreach ($daftarEventSistem as$ev): ?>
                                        <?php
                                            $rawSt = strtolower($ev['status_event']);
                                            $isOpen = ($rawSt === 'open_recruitment');
                                            $labelSt =$isOpen ? 'Open Recruitment' : ucwords(str_replace('_', ' ', $rawSt));
                                        ?>
                                        <tr>
                                            <td>
                                                <span class="ev-title"><?= htmlspecialchars($ev['nama_event']) ?></span>
                                                <span class="ev-recruiter">oleh <?= htmlspecialchars($ev['nama_rekruter']) ?></span>
                                            </td>
                                            <td class="td-date"><?= htmlspecialchars(formatTanggalAdmin($ev['tanggal_event'])) ?></td>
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

        </section>
    </main>

    <script src="../assets/js/dashboard.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", () => {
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
        });
    </script>
</body>
</html>