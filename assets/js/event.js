const kartu = document.querySelectorAll(".event");
const cari = document.getElementById("cari");
const status = document.getElementById("status");
const kosong = document.getElementById("kosong");

function saring() {
  const kata = cari.value.trim().toLowerCase();
  let tampil = 0;

  kartu.forEach((k) => {
    const cocokKata = k.textContent.toLowerCase().includes(kata);
    const cocokStatus = status.value === "semua" || k.dataset.status === status.value;
    const lihat = cocokKata && cocokStatus;

    k.hidden = !lihat;
    if (lihat) tampil++;
  });

  kosong.hidden = tampil !== 0;
}

cari.addEventListener("input", saring);
status.addEventListener("change", saring);

document.addEventListener("DOMContentLoaded", () => {
  const kartu = document.querySelectorAll(".event");
  const cari = document.getElementById("cari");
  const status = document.getElementById("status");
  const kosong = document.getElementById("kosong");

  function saring() {
    const kata = cari.value.trim().toLowerCase();
    let tampil = 0;

    kartu.forEach((k) => {
      const cocokKata = k.textContent.toLowerCase().includes(kata);
      const cocokStatus = status.value === "semua" || k.dataset.status === status.value;
      const lihat = cocokKata && cocokStatus;

      k.hidden = !lihat;
      if (lihat) {
        // Hilangkan delay agar hasil filter langsung tampil responsif
        k.style.animationDelay = "0s";
        tampil++;
      }
    });

    kosong.hidden = tampil !== 0;
  }

  if (cari && status) {
    cari.addEventListener("input", saring);
    status.addEventListener("change", saring);
  }

  // Interaksi Mobile: Auto-Highlight kartu saat di-scroll ke tengah layar HP
  if (window.matchMedia("(max-width: 800px)").matches) {
    const observerMobile = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add("kartu-aktif-mobile");
        } else {
          entry.target.classList.remove("kartu-aktif-mobile");
        }
      });
    }, {
      rootMargin: "-25% 0px -25% 0px",
      threshold: 0.35
    });

    kartu.forEach((k) => {
      if (!k.classList.contains("tutup")) {
        observerMobile.observe(k);
      }
    });
  }
});