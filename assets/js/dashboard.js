document.addEventListener("DOMContentLoaded", () => {
  // 1. Animasi Counter Angka pada 4 Kotak Ringkasan (0 -> angka asli)
  const angkaRingkasan = document.querySelectorAll(".ringkas-item strong");

  angkaRingkasan.forEach((el) => {
    const target = parseInt(el.textContent.trim(), 10);
    if (isNaN(target) || target === 0) return;

    let mulai = 0;
    const durasi = 800;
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
  const elemenBatas = document.querySelectorAll(".baris-event .batas");
  const hariIni = new Date();
  hariIni.setHours(0, 0, 0, 0);

  elemenBatas.forEach((el) => {
    const teksTanggal = el.textContent.trim();
    const tanggalEvent = new Date(teksTanggal);

    if (!isNaN(tanggalEvent.getTime())) {
      const selisihHari = Math.ceil((tanggalEvent - hariIni) / (1000 * 60 * 60 * 24));
      if (selisihHari >= 0 && selisihHari <= 7) {
        el.classList.add("mendesak");
        el.title = `Segera berlangsung (${selisihHari === 0 ? "Hari ini" : selisihHari + " hari lagi"})`;
      }
    }
  });

  // 3. Kunci scroll & geseran jari (touchmove) saat menu burger (.navbar__menu.is-open) terbuka
  const menuBurger = document.querySelector(".navbar__menu");
  if (menuBurger) {
    const sinkronScrollMenu = () => {
      const terbuka = menuBurger.classList.contains("is-open");
      document.documentElement.classList.toggle("menu-terbuka", terbuka);
      document.body.classList.toggle("menu-terbuka", terbuka);
    };

    const observer = new MutationObserver(sinkronScrollMenu);
    observer.observe(menuBurger, { attributes: true, attributeFilter: ["class"] });
    sinkronScrollMenu();

    document.addEventListener(
      "touchmove",
      (e) => {
        if (menuBurger.classList.contains("is-open") && !menuBurger.contains(e.target)) {
          e.preventDefault();
        }
      },
      { passive: false }
    );

    window.addEventListener("resize", () => {
      if (window.innerWidth >= 900) {
        document.documentElement.classList.remove("menu-terbuka");
        document.body.classList.remove("menu-terbuka");
      }
    });
  }
});