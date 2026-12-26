# 🌿 Sylvara — Aplikasi  Pendaftaran Kepanitiaan Event Kampus

**Sylvara**
adalah aplikasi web berbasis PHP (OOP) dan MySQL yang dirancang untuk memusatkan seluruh proses rekrutmen kepanitiaan event kampus—mulai dari pengajuan akun rekruter oleh organisasi/panitia, publikasi event beserta kuota divisi, pendaftaran mahasiswa, hingga proses seleksi dan pencatatan hasil review secara terstruktur.

## ✨ Fitur Utama & Lokasi Halaman (`pages/`)

### 1. Umum / Autentikasi
* **Login Pengguna:** `pages/login.php`
* **Registrasi Akun Baru:** `pages/register.php`
* **Pengaturan Profil Mandiri:** `pages/profil.php` (validasi keunikan `email` dan `nim` di level aplikasi & database).

### 2. Mahasiswa
* Melihat daftar event kampus yang sedang membuka pendaftaran (*Open Recruitment*) dan mendaftar ke divisi pilihan (proteksi anti-duplikat per divisi menggunakan `UNIQUE KEY`).
* Memantau status pendaftaran (`menunggu`, `diterima`, `ditolak`) beserta catatan hasil review dari rekruter.
* Mengajukan diri menjadi **Rekruter** dengan melampirkan berkas SK.
* **Lokasi Halaman:** `pages/dashboard_mahasiswa.php` *(serta `pages/profil.php` untuk data akademik)*

### 3. Rekruter
* Mengelola data **Event** (tambah, edit, atur status `open_recruitment` / lainnya).
* Mengelola **Divisi** dan kuota masing-masing divisi pada setiap event.
* Meninjau daftar mahasiswa yang mendaftar dan memberikan keputusan seleksi beserta catatan review.
* **Lokasi Halaman:** `pages/dashboard_rekruter.php` *(sesuaikan dengan nama file manajemen event & review di folder `pages/`)*

### 4. Admin
* **Dashboard Analitik:** `pages/dashboard_admin.php` — Memantau total event, event aktif, jumlah pendaftaran, antrean review, komposisi akun (Donut Chart), dan 5 akun terbaru terdaftar (`ORDER BY id_user DESC LIMIT 5`).
* **Verifikasi Pengajuan Rekruter:** `pages/verifikasi.php` — Meninjau berkas lampiran SK (PDF/gambar), menyetujui atau menolak pengajuan dengan catatan.
* **Kelola Akun Pengguna:** `pages/kelola_akun.php` — Melihat, mengedit data login akun (`nama_user`, `email`, reset password), serta menghapus akun dari ketiga role.

## 🛠️ Teknologi yang Digunakan
* **Backend:** PHP 8+ (Object-Oriented Programming, PDO, Namespace & Autoloading)
* **Database:** MySQL / MariaDB (Engine `InnoDB`, `utf8mb4_unicode_ci`)
* **Frontend:** HTML5, CSS3 (Custom Responsive Bento Grid UI), JavaScript (Vanilla)
* **Keamanan:** Password hashing menggunakan `bcrypt` (`password_hash` / `password_verify`), Prepared Statements PDO, & Transaksi Database (`COMMIT` / `ROLLBACK`).

## 🗄️ Struktur Database (3NF)
Basis data **Sylvara** dirancang hingga tahap Normalisasi Ketiga (3NF) dengan **9 tabel utama** yang saling berelasi menggunakan `InnoDB`:

1. `user` — Data login inti seluruh pengguna (`admin`, `rekruter`, `mahasiswa`).

2. `admin` — Entitas khusus peran admin (`1:1` dengan `user`).

3. `mahasiswa` — Data akademik mahasiswa (`nim` bersifat `UNIQUE`, `1:1` dengan `user`).

4. `rekruter` — Data rekruter aktif yang telah disetujui (`1:1` dengan `user`).

5. `pengajuan_rekruter` — Riwayat pengajuan dan lampiran berkas SK untuk diverifikasi admin.

6. `event` — Daftar event kepanitiaan yang dikelola oleh rekruter.

7. `divisi` — Daftar divisi dan kuota pada tiap event (`ON DELETE CASCADE`).

8. `pendaftaran` — Tabel transaksi penghubung mahasiswa dan divisi (`UNIQUE (id_mahasiswa, id_divisi)`).

9. `review` — Keputusan dan catatan hasil seleksi dari rekruter terhadap pendaftaran.

## 📁 Struktur Direktori Singkat
```text
pbo_FP/
├── assets/
│   ├── css/          # Styling (termasuk dashboard-admin.css, dashboard.css, style.css)
│   └── js/           # Script interaksi UI
├── Core/             # Koneksi database (Database.php)
├── includes/         # Komponen layout (navbar-admin.php, dll.)
├── Models/           # Class OOP (Admin, Mahasiswa, Rekruter, dll.)
├── pages/            # Halaman utama aplikasi (dashboard_admin.php, verifikasi.php, kelola_akun.php, profil.php, dll.)
├── proses/           # Endpoint pemrosesan form & transaksi database
├── autoload.php      # Autoloader class PHP
└── schema.sql        # Skema DDL & data awal database MySQL murni
```

## 🚀 Cara Instalasi di Lokal (Laragon / XAMPP)
1. **Clone repositori ini:**
   ```bash
   git clone https://github.com/username/nama-repo.git
   ```
2. **Pindahkan ke folder server lokal:**
   * Laragon: `C:\laragon\www\pbo_FP`
   * XAMPP: `C:\xampp\htdocs\pbo_FP`
3. **Import Database:**
   * Buka **phpMyAdmin** (`http://localhost/phpmyadmin`).
   * Buat database baru (misalnya `db_projek_akhir`).
   * Pilih tab **Import**, lalu unggah file `schema.sql` dan jalankan.
4. **Sesuaikan Konfigurasi Koneksi Database:**
   * Buka file `Core/Database.php`.
   * Sesuaikan `host`, `dbname`, `username`, dan `password` dengan environment lokal Anda.
5. **Jalankan Aplikasi:**
   * Nyalakan Apache & MySQL di Laragon/XAMPP.
   * Akses melalui browser di `http://localhost/pbo_FP`.

## 🧪 Langkah Pengujian (Smoke Test)
Setelah instalasi selesai, gunakan checklist singkat ini untuk memastikan seluruh alur utama berjalan dengan baik:

* [1] **Autentikasi & Validasi Data:** Coba registrasi (`pages/register.php`) atau ubah profil mahasiswa (`pages/profil.php`) menggunakan `email` atau `nim` yang sudah terdaftar — sistem harus menolak duplikasi.

* [2] **Peran Rekruter:** Login (`pages/login.php`) sebagai rekruter, buat 1 event baru beserta divisinya, lalu pastikan event muncul di daftar event dan dashboard.

* [3] **Peran Mahasiswa:** Login sebagai mahasiswa, daftar ke salah satu divisi event, lalu coba daftar ulang ke divisi yang sama — sistem harus memblokir pendaftaran ganda.

* [4] **Proses Seleksi:** Kembali ke akun rekruter, tinjau pendaftar tersebut dan berikan keputusan (`diterima` / `ditolak`) beserta catatan, lalu pastikan status ikut berubah di sisi mahasiswa.

* [5] **Peran Admin:** Login sebagai admin, buka `pages/verifikasi.php` untuk meninjau pengajuan rekruter berstatus `menunggu` (jika ada), coba edit/hapus 1 akun *dummy* di `pages/kelola_akun.php`, serta pastikan statistik **Komposisi Akun** dan **Akun Terbaru Terdaftar** di `pages/dashboard_admin.php` tampil sesuai data di database.

*(Catatan: Untuk keamanan, gunakan akun **dummy** khusus demo saat menguji penghapusan akun atau membagikan kredensial uji coba.)*

## 🌐 Demo Online
* **Live URL:** <https://sylvara.yipanel.my.id/>

## 📄 Lisensi
Proyek ini dibuat untuk keperluan akademik dan pembelajaran.