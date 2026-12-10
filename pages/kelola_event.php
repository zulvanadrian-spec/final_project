<?php
require_once __DIR__ . '/../autoload.php';

use pbo_FP\Core\Database;
use pbo_FP\Models\Event;

session_start();

if (!isset($_SESSION['id_rekruter']) || $_SESSION['role'] !== 'rekruter') {
    header("Location: login.php");
    exit;
}

$halaman = 'event';
$daftarEvent = Event::milikRekruter($_SESSION['id_rekruter']);

// Hitung jumlah divisi & jumlah pendaftar per event
$db = Database::getConnection();
$jumlahDivisiPerEvent = $db->query("SELECT id_event, COUNT(*) FROM divisi GROUP BY id_event")->fetchAll(\PDO::FETCH_KEY_PAIR);
$jumlahPendaftarPerEvent = $db->query("
    SELECT d.id_event, COUNT(p.id_pendaftaran) 
    FROM divisi d 
    LEFT JOIN pendaftaran p ON p.id_divisi = d.id_divisi 
    GROUP BY d.id_event
")->fetchAll(\PDO::FETCH_KEY_PAIR);

$error  = $_SESSION['error'] ?? null;
$sukses = $_SESSION['sukses'] ?? null;
unset($_SESSION['error'], $_SESSION['sukses']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Event - Sylvara</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/pendaftaran.css">
    <link rel="stylesheet" href="../assets/css/kelola-event.css?v=2">
</head>

<body>
    <?php include __DIR__ . '/../includes/navbar-rekruter.php'; ?>

    <main class="halaman-pendaftaran halaman-kelola">
        <section class="isi-dashboard">

            <div class="kepala-halaman">
                <div>
                    <h1>Kelola Event</h1>
                    <p>Event yang kamu kelola beserta divisi dan jumlah pendaftarnya.</p>
                </div>
                <button type="button" class="btn-tambah-event" id="btnBukaModal">+ Tambah Event</button>
            </div>

            <?php if ($sukses): ?>
                <div style="background: #dcfce7; color: #15803d; padding: 12px 16px; border-radius: 12px; margin-bottom: 16px; font-size: 14px; font-weight: 600;">
                    <?= htmlspecialchars($sukses) ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div style="background: #fee2e2; color: #b91c1c; padding: 12px 16px; border-radius: 12px; margin-bottom: 16px; font-size: 14px; font-weight: 600;">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <div class="filter-kelola">
                <input type="search" id="cari" placeholder="Cari nama event">
                <select id="f-status">
                    <option value="">Semua status</option>
                    <option value="buka">Open Recruitment</option>
                    <option value="tutup">Direncanakan / Selesai</option>
                </select>
            </div>

            <div class="tabel-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Event</th>
                            <th>Tanggal event</th>
                            <th>Status</th>
                            <th>Divisi</th>
                            <th>Pendaftar</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="isi-tabel">
                        <?php if (empty($daftarEvent)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 24px; color: #64748b;">
                                    Belum ada event. Tambahkan event baru lewat tombol "+ Tambah Event".
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($daftarEvent as $e): ?>
                                <?php
                                    $idEv       = (int) $e->getIdEvent();
                                    $statusRaw  = $e->getStatusEvent();
                                    $isOpen     = ($statusRaw === 'open_recruitment');
                                    $dataStatus = $isOpen ? 'buka' : 'tutup';
                                    $jmlDiv     = (int) ($jumlahDivisiPerEvent[$idEv] ?? 0);
                                    $jmlPend    = (int) ($jumlahPendaftarPerEvent[$idEv] ?? 0);
                                ?>
                                <tr data-status="<?= $dataStatus ?>" data-nama="<?= htmlspecialchars($e->getNamaEvent()) ?>" data-pendaftar="<?= $jmlPend ?>">
                                    <td><span class="utama"><?= htmlspecialchars($e->getNamaEvent()) ?></span></td>
                                    <td><?= htmlspecialchars($e->getTanggalEvent()) ?></td>
                                    <td>
                                        <span class="status <?= $isOpen ? 'buka' : 'tutup' ?>">
                                            <?= htmlspecialchars($statusRaw) ?>
                                        </span>
                                    </td>
                                    <td><?= $jmlDiv ?> divisi</td>
                                    <td><?= $jmlPend ?> orang</td>
                                    <td class="sel-aksi">
                                        <a href="kelola_divisi.php?id=<?= $idEv ?>" class="aksi aksi-detail">Divisi</a>
                                        <a href="edit_event.php?id=<?= $idEv ?>" class="aksi aksi-detail">Ubah</a>
                                        <form action="../proses/proses_event.php" method="POST" style="display:inline" onsubmit="return confirm('Hapus event ini?')">
                                            <input type="hidden" name="aksi" value="hapus">
                                            <input type="hidden" name="id_event" value="<?= $idEv ?>">
                                            <button type="submit" class="aksi aksi-hapus">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- MODAL TAMBAH EVENT -->
            <div class="modal-overlay" id="modalTambahEvent">
                <form class="panel-form" id="formTambahEvent" action="../proses/proses_event.php" method="POST">
                    <input type="hidden" name="aksi" value="tambah">
                    <div class="modal-kepala">
                        <h2>Tambah Event Baru</h2>
                        <button type="button" class="btn-tutup-modal" id="btnTutupModal" aria-label="Tutup">&times;</button>
                    </div>

                    <div class="kolom">
                        <label for="nama_event">Nama Event</label>
                        <input type="text" id="nama_event" name="nama_event" placeholder="Contoh: Seminar Nasional Teknologi" required>
                    </div>

                    <div class="dua-kolom">
                        <div class="kolom">
                            <label for="tanggal_event">Tanggal Event</label>
                            <input type="date" id="tanggal_event" name="tanggal_event" required>
                        </div>
                        <div class="kolom">
                            <label for="status_event">Status Awal</label>
                            <select id="status_event" name="status_event">
                                <option value="direncanakan">Direncanakan</option>
                                <option value="open_recruitment">Open Recruitment</option>
                                <option value="selesai">Selesai</option>
                            </select>
                        </div>
                    </div>

                    <!-- BAGIAN DIVISI YANG DIBUTUHKAN -->
                    <div class="bagian-divisi-form">
                        <div class="divisi-form-kepala">
                            <label>Divisi yang Dibutuhkan</label>
                            <button type="button" class="btn-tambah-divisi" id="btnTambahBarisDivisi">+ Tambah Divisi</button>
                        </div>

                        <div class="daftar-input-divisi" id="daftarInputDivisi">
                            <div class="baris-input-divisi">
                                <input type="text" name="nama_divisi[]" placeholder="Nama divisi (misal: Acara)" required>
                                <input type="number" name="kuota[]" min="1" value="5" placeholder="Kuota" title="Jumlah kuota" required>
                                <button type="button" class="btn-hapus-baris" title="Hapus divisi" disabled>&times;</button>
                            </div>
                        </div>
                    </div>

                    <div class="aksi-form">
                        <button type="button" class="btn-batal" id="btnBatalModal">Batal</button>
                        <button type="submit" class="btn-simpan">Simpan Event</button>
                    </div>
                </form>
            </div>

        </section>
    </main>

    <script src="../assets/js/dashboard.js"></script>
    <script>
        const modal = document.getElementById('modalTambahEvent');
        const btnBuka = document.getElementById('btnBukaModal');
        const btnTutup = document.getElementById('btnTutupModal');
        const btnBatal = document.getElementById('btnBatalModal');
        const daftarDivisi = document.getElementById('daftarInputDivisi');
        const btnTambahDivisi = document.getElementById('btnTambahBarisDivisi');

        const tutupModal = () => modal.classList.remove('is-open');

        btnBuka.addEventListener('click', () => modal.classList.add('is-open'));
        btnTutup.addEventListener('click', tutupModal);
        btnBatal.addEventListener('click', tutupModal);
        modal.addEventListener('click', (e) => {
            if (e.target === modal) tutupModal();
        });

        const perbaruiTombolHapus = () => {
            const semuaBaris = daftarDivisi.querySelectorAll('.baris-input-divisi');
            semuaBaris.forEach((baris) => {
                const btnHapus = baris.querySelector('.btn-hapus-baris');
                btnHapus.disabled = semuaBaris.length === 1;
            });
        };

        btnTambahDivisi.addEventListener('click', () => {
            const baris = document.createElement('div');
            baris.className = 'baris-input-divisi';
            baris.innerHTML = `
                <input type="text" name="nama_divisi[]" placeholder="Nama divisi (misal: Publikasi)" required>
                <input type="number" name="kuota[]" min="1" value="5" placeholder="Kuota" title="Jumlah kuota" required>
                <button type="button" class="btn-hapus-baris" title="Hapus divisi">&times;</button>
            `;
            daftarDivisi.appendChild(baris);
            baris.querySelector('input[type="text"]').focus();
            perbaruiTombolHapus();
        });

        daftarDivisi.addEventListener('click', (e) => {
            const btnHapus = e.target.closest('.btn-hapus-baris');
            if (!btnHapus || btnHapus.disabled) return;
            btnHapus.closest('.baris-input-divisi').remove();
            perbaruiTombolHapus();
        });
    </script>
</body>
</html>