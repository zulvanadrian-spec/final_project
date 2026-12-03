<?php
require_once __DIR__ . '/../autoload.php';

use pbo_FP\Models\Pendaftaran;

session_start();

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'rekruter') {
    header("Location: login.php");
    exit;
}

$halaman = 'pendaftar';
$daftar = Pendaftaran::untukRekruter($_SESSION['id_user']);
$jml = array_count_values(array_map(fn($r) => strtolower($r['status_pendaftaran']), $daftar));

// Kumpulkan daftar unik Event & Divisi untuk dropdown filter
$listEvent = [];
$listDivisi = [];
foreach ($daftar as $row) {
    $listEvent[$row['nama_event']] = true;
    $listDivisi[$row['nama_divisi']] = true;
}

function formatTanggalIndo($datetime)
{
    if (!$datetime)
        return ['tanggal' => '-', 'jam' => ''];
    $ts = strtotime($datetime);
    if (!$ts)
        return ['tanggal' => $datetime, 'jam' => ''];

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
    return [
        'tanggal' => date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts),
        'jam' => date('H:i', $ts) . ' WIB'
    ];
}

$error = $_SESSION['error'] ?? null;
$sukses = $_SESSION['sukses'] ?? null;
unset($_SESSION['error'], $_SESSION['sukses']);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftar - Sylvara</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/pendaftaran.css">
    <link rel="stylesheet" href="../assets/css/pendaftar.css">

</head>

<body>
    <?php include __DIR__ . '/../includes/navbar-rekruter.php'; ?>

    <main class="halaman-pendaftaran halaman-pendaftar">
        <section class="isi-dashboard">

            <div class="kepala-halaman">
                <h1>Daftar Pendaftar</h1>
                <p>Periksa dan kelola seluruh mahasiswa yang mendaftar ke event kamu.</p>
            </div>

            <?php if ($sukses): ?>
                <div
                    style="background: #dcfce7; color: #15803d; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; font-size: 14px;">
                    <?= htmlspecialchars($sukses) ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div
                    style="background: #fee2e2; color: #b91c1c; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; font-size: 14px;">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <div class="stat-bar">
                <span class="stat-chip">Total <strong>
                        <?= count($daftar) ?>
                    </strong></span>
                <span class="stat-chip">Menunggu <strong>
                        <?= $jml['menunggu'] ?? 0 ?>
                    </strong></span>
                <span class="stat-chip">Diterima <strong>
                        <?= $jml['diterima'] ?? 0 ?>
                    </strong></span>
                <span class="stat-chip">Ditolak <strong>
                        <?= $jml['ditolak'] ?? 0 ?>
                    </strong></span>
            </div>

            <div class="filter-pendaftar">
                <input type="search" id="cari" placeholder="Cari nama atau NIM">

                <select id="f-event">
                    <option value="">Semua event</option>
                    <?php foreach (array_keys($listEvent) as $namaEv): ?>
                        <option value="<?= htmlspecialchars($namaEv) ?>"><?= htmlspecialchars($namaEv) ?></option>
                    <?php endforeach; ?>
                </select>

                <select id="f-divisi">
                    <option value="">Semua divisi</option>
                    <?php foreach (array_keys($listDivisi) as $namaDiv): ?>
                        <option value="<?= htmlspecialchars($namaDiv) ?>"><?= htmlspecialchars($namaDiv) ?></option>
                    <?php endforeach; ?>
                </select>

                <select id="f-status">
                    <option value="">Semua status</option>
                    <option value="menunggu">Menunggu</option>
                    <option value="diterima">Diterima</option>
                    <option value="ditolak">Ditolak</option>
                </select>
            </div>

            <p class="jumlah" id="jumlah"></p>

            <div class="tabel-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Mahasiswa</th>
                            <th>Event &amp; Divisi</th>
                            <th>Kontak WA</th>
                            <th>Tanggal Daftar</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="isi-tabel">
                        <?php if (empty($daftar)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 24px; color: #64748b;">
                                    Belum ada pendaftar untuk event yang kamu kelola.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($daftar as $p): ?>
                                <?php
                                $idPend = (int) $p['id_pendaftaran'];
                                $status = $p['status_pendaftaran'];
                                $noHp = trim($p['no_hp'] ?? '');
                                $msg = rawurlencode("Halo {$p['nama_user']}, terkait pendaftaran anda sebagai divisi {$p['nama_divisi']} pada event {$p['nama_event']}.");
                                $waLink = $noHp !== '' ? 'https://wa.me/' . preg_replace('/^0/', '62', ltrim($noHp, '+')) . '?text=' . $msg : '';
                                $tgl = formatTanggalIndo($p['tanggal_pendaftaran'] ?? null);
                                ?>
                                <tr class="<?= $status === 'ditolak' ? 'ditolak' : '' ?>"
                                    data-event="<?= htmlspecialchars($p['nama_event']) ?>"
                                    data-divisi="<?= htmlspecialchars($p['nama_divisi']) ?>"
                                    data-status="<?= htmlspecialchars($status) ?>">
                                    <td>
                                        <span class="utama"><?= htmlspecialchars($p['nama_user']) ?></span>
                                        <span class="sub">NIM <?= htmlspecialchars($p['nim']) ?></span>
                                    </td>
                                    <td>
                                        <span class="utama"><?= htmlspecialchars($p['nama_event']) ?></span>
                                        <span class="pill-divisi"><?= htmlspecialchars($p['nama_divisi']) ?></span>
                                    </td>
                                    <td>
                                        <?php if ($noHp !== ''): ?>
                                            <a href="<?= htmlspecialchars($waLink) ?>" target="_blank" rel="noopener noreferrer"
                                                class="btn-wa" title="Hubungi via WhatsApp">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"
                                                    aria-hidden="true">
                                                    <path
                                                        d="M12.03 2C6.51 2 2.02 6.48 2.02 12c0 1.76.46 3.48 1.34 5L2 22l5.15-1.35A9.96 9.96 0 0 0 12.03 22c5.52 0 10-4.48 10-10S17.55 2 12.03 2zm5.82 14.12c-.25.7-1.44 1.33-1.98 1.41-.51.08-1.15.11-1.86-.12-.43-.14-.98-.32-1.69-.63-2.98-1.29-4.92-4.3-5.07-4.5-.15-.2-1.21-1.61-1.21-3.07 0-1.46.77-2.18 1.04-2.48.27-.3.59-.37.79-.37h.57c.18 0 .43-.07.67.51.25.59.84 2.06.92 2.21.07.15.12.32.02.52-.1.2-.15.32-.3.5-.15.17-.31.39-.45.52-.15.15-.3.31-.13.61.17.3.77 1.27 1.65 2.05 1.13 1.01 2.09 1.32 2.39 1.47.3.15.47.12.64-.07.17-.2.74-.86.94-1.16.2-.3.4-.25.67-.15.27.1 1.73.82 2.03.96.3.15.5.22.57.35.08.13.08.73-.17 1.43z" />
                                                </svg>
                                                <?= htmlspecialchars($noHp) ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="kontak-kosong">Belum diisi</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="utama"><?= htmlspecialchars($tgl['tanggal']) ?></span>
                                        <?php if ($tgl['jam'] !== ''): ?>
                                            <span class="sub"><?= htmlspecialchars($tgl['jam']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status <?= htmlspecialchars($status) ?>">
                                            <?= ucfirst(htmlspecialchars($status)) ?>
                                        </span>
                                    </td>
                                    <td class="sel-aksi">
                                        <?php if ($status === 'menunggu'): ?>
                                            <a href="periksa_pendaftaran.php?id=<?= $idPend ?>"
                                                class="aksi aksi-periksa">Periksa</a>
                                        <?php else: ?>
                                            <a href="periksa_pendaftaran.php?id=<?= $idPend ?>" class="aksi aksi-detail">Detail</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <p class="kosong" id="kosong" hidden>Tidak ada pendaftar yang cocok dengan filter.</p>

        </section>
    </main>

    <script src="../assets/js/dashboard.js"></script>
    <script src="../assets/js/pendaftar.js"></script>
</body>

</html>