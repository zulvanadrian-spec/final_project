<?php
require_once __DIR__ . '/../autoload.php';

use pbo_FP\Core\Database;
use pbo_FP\Models\Event;
use pbo_FP\Models\Divisi;

session_start();

if (!isset($_SESSION['id_rekruter']) || $_SESSION['role'] !== 'rekruter') {
    header("Location: login.php");
    exit;
}

$halaman = 'laporan';
$id_rekruter = (int) $_SESSION['id_rekruter'];
$eventSaya = Event::milikRekruter($id_rekruter);

// Tentukan event yang dipilih dari ?id_event=... (default: event pertama milik rekruter)
$selectedEvent = null;
$idEventDipilih = (int) ($_GET['id_event'] ?? 0);

foreach ($eventSaya as $ev) {
    if ((int) $ev->getIdEvent() === $idEventDipilih) {
        $selectedEvent = $ev;
        break;
    }
}
if (!$selectedEvent && !empty($eventSaya)) {
    $selectedEvent = $eventSaya[0];
    $idEventDipilih = (int) $selectedEvent->getIdEvent();
}

$db = Database::getConnection();
$daftarDivisi = [];
$pendaftarEvent = [];

$totalPendaftar = 0;
$totalMenunggu  = 0;
$totalDiterima  = 0;
$totalDitolak   = 0;
$totalKuota     = 0;

$rekapDivisi = [];

if ($selectedEvent) {
    $daftarDivisi = Divisi::byEvent($idEventDipilih);

    // Ambil semua pendaftar + catatan review terakhir untuk event terpilih
    $stmt = $db->prepare("
        SELECT 
            p.id_pendaftaran, p.id_divisi, p.tanggal_pendaftaran, p.status_pendaftaran,
            u.nama_user, m.nim, d.nama_divisi,
            (SELECT rv.catatan FROM review rv WHERE rv.id_pendaftaran = p.id_pendaftaran ORDER BY rv.id_review DESC LIMIT 1) AS catatan
        FROM pendaftaran p
        JOIN mahasiswa m ON m.id_mahasiswa = p.id_mahasiswa
        JOIN user u ON u.id_user = m.id_user
        JOIN divisi d ON d.id_divisi = p.id_divisi
        WHERE d.id_event = ?
        ORDER BY p.tanggal_pendaftaran DESC, p.id_pendaftaran DESC
    ");
    $stmt->execute([$idEventDipilih]);
    $pendaftarEvent = $stmt->fetchAll(\PDO::FETCH_ASSOC);

    // Siapkan bucket per divisi
    foreach ($daftarDivisi as $d) {
        $idDiv = (int) $d->getIdDivisi();
        $kuota = (int) $d->getKuota();
        $totalKuota += $kuota;

        $rekapDivisi[$idDiv] = [
            'nama_divisi' => $d->getNamaDivisi(),
            'kuota'       => $kuota,
            'total'       => 0,
            'diterima'    => 0,
            'ditolak'     => 0,
            'menunggu'    => 0,
        ];
    }

    // Hitung statistik keseluruhan & per divisi
    foreach ($pendaftarEvent as $p) {
        $totalPendaftar++;
        $st    = $p['status_pendaftaran'];
        $idDiv = (int) $p['id_divisi'];

        if ($st === 'diterima') {
            $totalDiterima++;
        } elseif ($st === 'ditolak') {
            $totalDitolak++;
        } else {
            $totalMenunggu++;
        }

        if (isset($rekapDivisi[$idDiv])) {
            $rekapDivisi[$idDiv]['total']++;
            if (isset($rekapDivisi[$idDiv][$st])) {
                $rekapDivisi[$idDiv][$st]++;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - Sylvara</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/pendaftaran.css">
    <link rel="stylesheet" href="../assets/css/laporan.css">
    <style>
        /* =========================================================
           PENYELARASAN GAYA LAPORAN SYLVARA
           ========================================================= */
        .halaman-laporan .isi-dashboard {
            max-width: 1140px;
            margin: 0 auto;
        }

        /* Header & Tombol Ekspor */
        .kepala-laporan {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 24px;
        }

        .aksi-laporan {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .btn-unduh,
        .btn-cetak {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 13.5px;
            font-weight: 700;
            padding: 10px 20px;
            border-radius: 999px;
            cursor: pointer;
            transition: transform 0.2s ease, background 0.2s ease, border-color 0.2s ease;
        }

        .btn-unduh {
            background: #D4AF37;
            color: #0b102b;
            border: 1.5px solid #D4AF37;
            box-shadow: 0 6px 16px rgba(4, 0, 53, 0.22);
        }

        .btn-unduh:hover {
            background: #e6c149;
            border-color: #e6c149;
            transform: translateY(-2px);
        }

        .btn-cetak {
            background: rgba(11, 16, 43, 0.45);
            color: #FAF8F5;
            border: 1.5px solid rgba(255, 255, 255, 0.35);
            backdrop-filter: blur(8px);
        }

        .btn-cetak:hover {
            border-color: #D4AF37;
            background: rgba(11, 16, 43, 0.7);
            transform: translateY(-2px);
        }

        /* Empty State Card dengan Tombol */
        .empty-event-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 18px;
            padding: 24px 28px !important;
            border-radius: 18px !important;
        }

        .empty-event-info strong {
            display: block;
            font-size: 16px;
            font-weight: 700;
            color: #121a41;
            margin-bottom: 4px;
        }

        .empty-event-info p {
            margin: 0;
            font-size: 14px;
            color: #64748b;
            line-height: 1.5;
        }

        .btn-kelola-event {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #121a41;
            color: #f3d266 !important;
            font-size: 13.5px;
            font-weight: 700;
            padding: 11px 22px;
            border-radius: 999px;
            text-decoration: none !important;
            border: 1.5px solid #121a41;
            white-space: nowrap;
            transition: transform 0.2s ease, background 0.2s ease, color 0.2s ease;
        }

        .btn-kelola-event:hover {
            background: #D4AF37;
            border-color: #D4AF37;
            color: #0b102b !important;
            transform: translateY(-2px);
        }

        /* Bar Filter Event & Info Jadwal */
        .toolbar-event-laporan {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 14px;
            background: rgba(11, 16, 43, 0.52);
            border: 1px solid rgba(255, 255, 255, 0.16);
            backdrop-filter: blur(10px);
            padding: 14px 20px;
            border-radius: 16px;
            margin-bottom: 22px;
        }

        .filter-laporan {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 0 !important;
        }

        .filter-laporan label {
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #f3d266;
        }

        .filter-laporan select {
            background: #ffffff;
            color: #121a41;
            font-size: 14px;
            font-weight: 600;
            padding: 9px 16px;
            border-radius: 999px;
            border: 1.5px solid rgba(212, 175, 55, 0.6);
            min-width: 240px;
            cursor: pointer;
            outline: none;
        }

        .info-event {
            margin: 0 !important;
            font-size: 13.5px;
            color: rgba(250, 248, 245, 0.9) !important;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }

        .badge-status-event {
            font-size: 12px;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 999px;
        }

        .badge-status-event.buka {
            background: #dcfce7;
            color: #15803d;
        }

        .badge-status-event.tutup {
            background: #fef3c7;
            color: #b45309;
        }

        /* Kartu Ringkasan KPI */
        .halaman-laporan .ringkasan {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px;
            margin-bottom: 28px;
        }

        .halaman-laporan .ringkas-item {
            background: rgba(255, 255, 255, 0.96);
            border-radius: 16px;
            padding: 20px 22px;
            box-shadow: 0 12px 28px rgba(4, 0, 53, 0.12);
        }

        /* Panel Tabel */
        .halaman-laporan .panel-dash {
            background: rgba(250, 248, 245, 0.97);
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 16px 36px rgba(4, 0, 53, 0.14);
        }

        .table-scroll {
            width: 100%;
            overflow-x: auto;
        }

        .halaman-laporan .tabel-mini {
            width: 100%;
            border-collapse: collapse;
        }

        .halaman-laporan .tabel-mini thead th {
            background: #f1f5f9;
            color: #475569;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            padding: 14px 18px;
            border-bottom: 1px solid #e2e8f0;
        }

        .halaman-laporan .tabel-mini tbody td {
            padding: 14px 18px;
            border-bottom: 1px solid #e2e8f0;
            color: #121a41;
            font-size: 14px;
            vertical-align: middle;
        }

        .halaman-laporan .tabel-mini tbody tr:last-child td {
            border-bottom: none;
        }

        .halaman-laporan .tabel-mini tfoot td {
            background: #f8fafc;
            font-weight: 700;
            color: #121a41;
            padding: 14px 18px;
            border-top: 2px solid #cbd5e1;
        }

        /* Progress Bar Kuota Divisi */
        .teks-bar {
            display: block;
            font-size: 12.5px;
            color: #475569;
            margin-bottom: 6px;
        }

        .bar {
            width: 100%;
            height: 7px;
            background: #e2e8f0;
            border-radius: 999px;
            overflow: hidden;
        }

        .bar span {
            display: block;
            height: 100%;
            background: linear-gradient(90deg, #121a41, #D4AF37);
            border-radius: 999px;
        }

        /* Pill Status Pendaftar */
        .pill-status {
            display: inline-block;
            font-size: 12px;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 999px;
        }

        .pill-status.diterima {
            background: #ecfdf5;
            color: #15803d;
            border: 1px solid #bbf7d0;
        }

        .pill-status.menunggu {
            background: #fffbeb;
            color: #b45309;
            border: 1px solid #fde68a;
        }

        .pill-status.ditolak {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }

        /* Responsif Mobile */
        @media (max-width: 768px) {
            .halaman-laporan .ringkasan {
                grid-template-columns: repeat(2, 1fr);
            }

            .filter-laporan {
                width: 100%;
            }

            .filter-laporan select {
                flex: 1;
                min-width: 0;
            }
        }

        /* Tampilan Bersih Saat Dicetak / Simpan PDF */
        @media print {
            body {
                background: #ffffff !important;
                color: #000000 !important;
            }

            .navbar,
            .aksi-laporan,
            .filter-laporan {
                display: none !important;
            }

            .halaman-dashboard {
                padding: 0 !important;
            }

            .kepala-laporan h1,
            .bagian-kepala h2 {
                color: #121a41 !important;
            }

            .kepala-laporan p,
            .info-event {
                color: #334155 !important;
            }

            .toolbar-event-laporan {
                background: #f8fafc !important;
                border: 1px solid #cbd5e1 !important;
            }

            .ringkas-item,
            .panel-dash {
                box-shadow: none !important;
                border: 1px solid #cbd5e1 !important;
            }
        }
    </style>
</head>

<body>
    <?php include __DIR__ . '/../includes/navbar-rekruter.php'; ?>

    <main class="halaman-dashboard halaman-laporan">
        <section class="isi-dashboard">

            <div class="kepala-laporan">
                <div>
                    <h1>Laporan pendaftaran</h1>
                    <p>Rekap pendaftar per event dan divisi.</p>
                </div>
                <?php if ($selectedEvent): ?>
                <div class="aksi-laporan">
                    <button type="button" class="btn-unduh" id="unduh-csv">&darr; Unduh Excel (CSV)</button>
                    <button type="button" class="btn-cetak" onclick="window.print()">Cetak / PDF</button>
                </div>
                <?php endif; ?>
            </div>

            <?php if (empty($eventSaya)): ?>
                <div class="panel-dash empty-event-card">
                    <div class="empty-event-info">
                        <strong>Kamu belum memiliki event</strong>
                        <p>Buat event terlebih dahulu untuk mulai membuka pendaftaran dan melihat rekap pendaftar per divisi.</p>
                    </div>
                    <a href="kelola_event.php" class="btn-kelola-event">+ Kelola Event &rarr;</a>
                </div>
            <?php else: ?>

                <div class="toolbar-event-laporan">
                    <form class="filter-laporan" method="GET" action="laporan.php">
                        <label for="f-event">Event</label>
                        <select id="f-event" name="id_event" onchange="this.form.submit()">
                            <?php foreach ($eventSaya as $ev): ?>
                                <option value="<?= (int) $ev->getIdEvent() ?>" <?= (int) $ev->getIdEvent() === $idEventDipilih ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($ev->getNamaEvent()) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>

                    <?php
                        $rawStatus = strtolower($selectedEvent->getStatusEvent());
                        $isOpen    = ($rawStatus === 'open_recruitment');
                        $labelStatus = $isOpen ? 'Open Recruitment' : ucwords(str_replace('_', ' ', $rawStatus));
                    ?>
                    <p class="info-event">
                        <span>Pelaksanaan <strong><?= htmlspecialchars($selectedEvent->getTanggalEvent()) ?></strong></span>
                        <span>&middot;</span>
                        <span class="badge-status-event <?= $isOpen ? 'buka' : 'tutup' ?>">
                            <?= htmlspecialchars($labelStatus) ?>
                        </span>
                    </p>
                </div>

                <div class="ringkasan">
                    <div class="ringkas-item">
                        <strong><?= $totalPendaftar ?></strong>
                        <span>Total pendaftar</span>
                    </div>
                    <div class="ringkas-item">
                        <strong class="warna-menunggu"><?= $totalMenunggu ?></strong>
                        <span>Menunggu</span>
                    </div>
                    <div class="ringkas-item">
                        <strong class="warna-diterima"><?= $totalDiterima ?></strong>
                        <span>Diterima</span>
                    </div>
                    <div class="ringkas-item">
                        <strong class="warna-ditolak"><?= $totalDitolak ?></strong>
                        <span>Ditolak</span>
                    </div>
                </div>

                <div class="bagian-dash">
                    <div class="bagian-kepala">
                        <h2>Rekap per divisi</h2>
                    </div>

                    <div class="panel-dash">
                        <div class="table-scroll">
                            <table class="tabel-mini">
                                <thead>
                                    <tr>
                                        <th>Divisi</th>
                                        <th>Pendaftar</th>
                                        <th class="angka">Diterima</th>
                                        <th class="angka">Ditolak</th>
                                        <th class="angka">Menunggu</th>
                                        <th class="angka">Sisa kuota</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($rekapDivisi)): ?>
                                        <tr>
                                            <td colspan="6" style="text-align: center; padding: 20px; color: #64748b;">Belum ada divisi pada event ini.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($rekapDivisi as $rd): ?>
                                            <?php
                                                $sisaKuota = max(0, $rd['kuota'] - $rd['diterima']);
                                                $persen    = $rd['kuota'] > 0 ? min(100, round(($rd['diterima'] / $rd['kuota']) * 100)) : 0;
                                            ?>
                                            <tr>
                                                <td><strong><?= htmlspecialchars($rd['nama_divisi']) ?></strong></td>
                                                <td>
                                                    <span class="teks-bar"><?= $rd['diterima'] ?> diterima dari <?= $rd['kuota'] ?> kuota (<?= $rd['total'] ?> pendaftar)</span>
                                                    <div class="bar"><span style="width: <?= $persen ?>%"></span></div>
                                                </td>
                                                <td class="angka"><?= $rd['diterima'] ?></td>
                                                <td class="angka"><?= $rd['ditolak'] ?></td>
                                                <td class="angka"><?= $rd['menunggu'] ?></td>
                                                <td class="angka"><strong><?= $sisaKuota ?></strong></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                                <?php if (!empty($rekapDivisi)): ?>
                                <tfoot>
                                    <?php
                                        $totalSisa   = max(0, $totalKuota - $totalDiterima);
                                        $totalPersen = $totalKuota > 0 ? min(100, round(($totalDiterima / $totalKuota) * 100)) : 0;
                                    ?>
                                    <tr>
                                        <td>Total</td>
                                        <td>
                                            <span class="teks-bar"><?= $totalDiterima ?> dari <?= $totalKuota ?> kuota terisi</span>
                                            <div class="bar"><span style="width: <?= $totalPersen ?>%"></span></div>
                                        </td>
                                        <td class="angka"><?= $totalDiterima ?></td>
                                        <td class="angka"><?= $totalDitolak ?></td>
                                        <td class="angka"><?= $totalMenunggu ?></td>
                                        <td class="angka"><?= $totalSisa ?></td>
                                    </tr>
                                </tfoot>
                                <?php endif; ?>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="bagian-dash">
                    <div class="bagian-kepala">
                        <h2>Daftar pendaftar</h2>
                    </div>

                    <div class="panel-dash">
                        <div class="table-scroll">
                            <table class="tabel-mini" id="tabel-pendaftar-laporan">
                                <thead>
                                    <tr>
                                        <th>Mahasiswa</th>
                                        <th>Divisi</th>
                                        <th>Tanggal daftar</th>
                                        <th>Status</th>
                                        <th>Catatan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($pendaftarEvent)): ?>
                                        <tr>
                                            <td colspan="5" style="text-align: center; padding: 20px; color: #64748b;">Belum ada pendaftar untuk event ini.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($pendaftarEvent as $p): ?>
                                            <?php $st = strtolower($p['status_pendaftaran']); ?>
                                            <tr>
                                                <td>
                                                    <span class="utama"><?= htmlspecialchars($p['nama_user']) ?></span>
                                                    <span class="sub">NIM <?= htmlspecialchars($p['nim']) ?></span>
                                                </td>
                                                <td><?= htmlspecialchars($p['nama_divisi']) ?></td>
                                                <td><?= htmlspecialchars($p['tanggal_pendaftaran'] ?? '-') ?></td>
                                                <td>
                                                    <span class="pill-status <?= htmlspecialchars($st) ?>">
                                                        <?= ucfirst(htmlspecialchars($st)) ?>
                                                    </span>
                                                </td>
                                                <td class="catatan-lap"><?= htmlspecialchars(($p['catatan'] ?? '') !== '' ? $p['catatan'] : '-') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            <?php endif; ?>

        </section>
    </main>

    <script src="../assets/js/dashboard.js"></script>
    <script>
        // Export daftar pendaftar event terpilih ke file CSV (Excel)
        document.getElementById('unduh-csv')?.addEventListener('click', function () {
            const rows = document.querySelectorAll('#tabel-pendaftar-laporan tr');
            if (!rows.length) return;
            const csv = [];
            rows.forEach(row => {
                const cols = Array.from(row.querySelectorAll('th, td')).map(col => {
                    const text = col.innerText.replace(/\s+/g, ' ').trim().replace(/"/g, '""');
                    return `"${text}"`;
                });
                csv.push(cols.join(','));
            });
            const blob = new Blob([csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'laporan-pendaftar.csv';
            a.click();
            URL.revokeObjectURL(url);
        });
    </script>
</body>

</html>