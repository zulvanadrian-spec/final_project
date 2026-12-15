<?php

session_start();

$tujuan = [
    'mahasiswa' => 'pages/dashboard_mahasiswa.php',
    'rekruter' => 'pages/dashboard_rekruter.php',
    'admin' => 'pages/dashboard_admin.php',
];

if (isset($_SESSION['role']) && isset($tujuan[$_SESSION['role']])) {
    header("Location: " . $tujuan[$_SESSION['role']]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SYLVARA</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/lobby.css?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
</head>

<body>
    <header class="navbar">
        <a href="index.php" class="logo">
            <img src="assets/images/logo_sylvara.png" alt="logo">
        </a>

        <div class="auth">
            <a href="pages/login.php" class="btn-login">Login</a>
            <a href="pages/register.php" class="btn-daftar">Daftar</a>
        </div>
    </header>

    <main>
        <section class="hero">
            <div class="hero-isi">
                <h1>
                    <span class="blok-judul">Cari kepanitiaan.</span><br>
                    Raih pengalaman.<br>
                    Mulai dari sini.
                </h1>
                <p>
                    Tidak perlu bingung cari info open recruitment acara kampus. Temukan
                    berbagai rekruter dan divisi kepanitiaan yang cocok denganmu di Sylvara.
                </p>
                <a href="pages/register.php" class="btn-hero">Mulai Sekarang &rarr;</a>
            </div>

            <div class="hero-gambar">
                <img src="assets/images/nunjuk.png" alt="Tim Kepanitiaan Sylvara">
            </div>
        </section>

        <section class="tentang" id="tentang">
            <div class="tentang-wadah">
                <div class="tentang-judul">
                    <span class="label">Tentang Kami</span>
                    <h2>Wadah mahasiswa untuk berkarya dan berkembang</h2>
                </div>

                <div class="tentang-isi">
                    <p>
                        Sylvara adalah platform rekrutmen kepanitiaan kampus. Kami
                        mempertemukan mahasiswa yang ingin berkontribusi dengan acara-acara
                        yang membutuhkan tim terbaik.
                    </p>
                    <hr>
                    <p>
                        Dari pendaftaran sampai seleksi, semuanya dibuat lebih mudah dan
                        transparan, supaya kamu bisa fokus membangun pengalaman, relasi, dan
                        kemampuan baru.
                    </p>
                </div>
            </div>
        </section>

       <section class="nyeret-showcase" aria-label="Ilustrasi Ajakan Kepanitiaan">
            <div class="nyeret-track" id="nyeretTrack">
                <div class="nyeret-bubble" id="nyeretBubble" role="status">
                    <span class="nyeret-bubble-tag">TIM SYLVARA</span>
                    <p id="nyeretQuote">"Ayo bangun, jangan cuma jadi penonton acara kampus!"</p>
                </div>

                <div class="nyeret-figure" id="nyeretFigure" title="Klik atau tap untuk menarik lebih kencang!">
                    <img src="assets/images/nyeret.png" alt="Ilustrasi kepanitiaan Sylvara" class="img-nyeret">
                    <div class="nyeret-shadow" aria-hidden="true"></div>
                </div>

            </div>
        </section>

        <section class="section-divisi">
            <div class="divisi-header">
                <span class="divisi-eyebrow">BUKAN HANYA MENJADI PENONTON</span>
                <h2 class="divisi-title">Event terbaik kampus dimulai dari orang-orang di baliknya.</h2>
                <p class="divisi-subtitle">
                    Gabung ke kepanitiaan, coba peran baru, dan membuat sesuatu yang akan dikenang bareng teman-teman
                    kampusmu.
                </p>
            </div>

            <div class="divisi-grid">
                <!-- Kartu 1: Kreatif & Publikasi (Ikon Pen Design) -->
                <div class="divisi-card">
                    <div class="divisi-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 19l7-7 3 3-7 7-3-3z" />
                            <path d="M18 13l-1.5-7.5L2 2l3.5 14.5L13 18l5-5z" />
                            <path d="M2 2l7.586 7.586" />
                            <circle cx="11" cy="11" r="2" />
                        </svg>
                    </div>
                    <h3>Kreatif &amp; Publikasi</h3>
                    <p>Rancang konsep visual, konten, dan cerita yang membuat orang tertarik untuk datang.</p>
                </div>

                <!-- Kartu 2: Acara & Operasional (Ikon Kalender Agenda) -->
                <div class="divisi-card">
                    <div class="divisi-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2" />
                            <line x1="16" y1="2" x2="16" y2="6" />
                            <line x1="8" y1="2" x2="8" y2="6" />
                            <line x1="3" y1="10" x2="21" y2="10" />
                            <path d="m9 16 2 2 4-4" />
                        </svg>
                    </div>
                    <h3>Acara &amp; Operasional</h3>
                    <p>Atur jalannya acara, koordinasi lapangan, dan pastikan semua momen lancar.</p>
                </div>

                <!-- Kartu 3: Relasi & Sponsorship (Ikon Relasi / Koneksi) -->
                <div class="divisi-card">
                    <div class="divisi-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                            <circle cx="9" cy="7" r="4" />
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                        </svg>
                    </div>
                    <h3>Relasi &amp; Sponsorship</h3>
                    <p>Bangun koneksi, kerja sama, dan dukungan untuk mewujudkan ide besar.</p>
                </div>
            </div>
        </section>
    </main>

    <script>
        document.addEventListener("DOMContentLoaded", () => {
            const cards = document.querySelectorAll(".divisi-card");

            // 1. Scroll Reveal
            const targetElemen = document.querySelectorAll(
                ".tentang-judul, .tentang-isi, .divisi-header, .divisi-card"
            );

            targetElemen.forEach((el) => {
                el.classList.add("reveal-item");
                if (el.classList.contains("divisi-card")) {
                    const urutanKartu = Array.from(cards).indexOf(el);
                    el.style.transitionDelay = `${urutanKartu * 0.18}s`;
                }
            });

            const observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add("sudah-muncul");
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.12 });

            targetElemen.forEach((el) => observer.observe(el));

            // 2. Efek Parallax & Bayangan Navbar saat di-scroll
            const navbar = document.querySelector(".navbar");
            const heroIsi = document.querySelector(".hero-isi");

            window.addEventListener("scroll", () => {
                const scrollY = window.scrollY;

                if (scrollY > 30) {
                    navbar.style.boxShadow = "0 6px 24px rgba(4, 0, 53, 0.2)";
                } else {
                    navbar.style.boxShadow = "none";
                }

                if (heroIsi && window.innerWidth > 900 && scrollY < 600) {
                    heroIsi.style.transform = `translateY(${scrollY * 0.22}px)`;
                    heroIsi.style.opacity = `${1 - scrollY / 550}`;
                } else if (heroIsi && window.innerWidth <= 900) {
                    heroIsi.style.transform = "none";
                    heroIsi.style.opacity = "1";
                }
            });

            // 3. Interaksi Mobile: Auto-Highlight & Touch Tilt
            const isMobile = window.matchMedia("(max-width: 768px)").matches;

            if (isMobile) {
                const mobileCardObserver = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add("kartu-aktif-mobile");
                        } else {
                            entry.target.classList.remove("kartu-aktif-mobile");
                        }
                    });
                }, {
                    rootMargin: "-25% 0px -25% 0px",
                    threshold: 0.3
                });

                cards.forEach((card) => {
                    mobileCardObserver.observe(card);

                    card.addEventListener("touchmove", (e) => {
                        const touch = e.touches[0];
                        const rect = card.getBoundingClientRect();
                        const x = touch.clientX - rect.left;
                        const y = touch.clientY - rect.top;
                        const rotateX = ((y - rect.height / 2) / (rect.height / 2)) * -5;
                        const rotateY = ((x - rect.width / 2) / (rect.width / 2)) * 5;

                        card.style.transform = `perspective(800px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) scale(1.02)`;
                    }, { passive: true });

                    card.addEventListener("touchend", () => {
                        card.style.transform = "";
                    });
                });
            }

            // 4. Animasi Tarik Menyamping (Scroll-Driven Pull) & Klik Interaktif pada nyeret.png
            const nyeretShowcase = document.querySelector(".nyeret-showcase");
            const nyeretTrack = document.getElementById("nyeretTrack");
            const nyeretFigure = document.getElementById("nyeretFigure");
            const nyeretBubble = document.getElementById("nyeretBubble");
            const nyeretQuote = document.getElementById("nyeretQuote");

            if (nyeretShowcase && nyeretTrack) {
                let currentX = 0;
                let targetX = 0;

                const updateTargetScroll = () => {
                    const rect = nyeretShowcase.getBoundingClientRect();
                    const windowH = window.innerHeight;
                    // Progres 0 saat masuk dari bawah layar, 1 saat keluar ke atas layar
                    const rawProgress = (windowH - rect.top) / (windowH + rect.height);
                    const progress = Math.max(0, Math.min(1, rawProgress));

                    // Jarak geser horizontal disesuaikan untuk layar desktop vs mobile
                    const jarakMax = window.innerWidth <= 768 ? 22 : 65;
                    targetX = (progress - 0.5) * 2 * jarakMax;
                };

                const animateNyeret = () => {
                    // Lerp agar gerakan terasa halus dan punya bobot tarikan
                    currentX += (targetX - currentX) * 0.1;
                    const rotasiHalus = currentX * 0.015;
                    nyeretTrack.style.transform = `translate3d(${currentX.toFixed(2)}px, 0, 0) rotate(${rotasiHalus.toFixed(2)}deg)`;
                    requestAnimationFrame(animateNyeret);
                };

                window.addEventListener("scroll", updateTargetScroll, { passive: true });
                window.addEventListener("resize", updateTargetScroll);
                updateTargetScroll();
                requestAnimationFrame(animateNyeret);
            }

            if (nyeretFigure && nyeretQuote && nyeretBubble) {
                const daftarKutipan = [
                    "\"Ayo bangun, jangan cuma jadi penonton acara kampus!\"",
                    "\"Kuota divisi terbatas, ayo daftar sebelum ditutup!\"",
                    "\"Belum punya pengalaman? Sans aja, kita belajar bareng!\"",
                    "\"Satu klik daftar bisa jadi awal relasi terbaikmu di kampus.\""
                ];
                let indeksKutipan = 0;

                nyeretFigure.addEventListener("click", () => {
                    // Picu animasi sentakan tarik ke kanan
                    nyeretFigure.classList.remove("is-tugged");
                    void nyeretFigure.offsetWidth; // reset reflow animasi
                    nyeretFigure.classList.add("is-tugged");

                    // Ganti teks balon dialog dengan efek pop
                    indeksKutipan = (indeksKutipan + 1) % daftarKutipan.length;
                    nyeretQuote.textContent = daftarKutipan[indeksKutipan];

                    nyeretBubble.classList.remove("pop");
                    void nyeretBubble.offsetWidth;
                    nyeretBubble.classList.add("pop");
                    setTimeout(() => nyeretBubble.classList.remove("pop"), 380);
                });
            }

        });
    </script>
</body>

</html>