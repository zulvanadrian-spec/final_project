// ===== Filter Pencarian & Status Event =====
const isiTabel = document.getElementById("isi-tabel");
const cari = document.getElementById("cari");
const fStatus = document.getElementById("f-status");

function saring() {
  if (!isiTabel || !cari || !fStatus) return;

  const kata = cari.value.trim().toLowerCase();
  const statusDipilih = fStatus.value;
  const baris = isiTabel.querySelectorAll("tr[data-status]");
  let tampil = 0;

  baris.forEach((b) => {
    const nama = (b.dataset.nama || "").toLowerCase();
    const status = b.dataset.status || "";
    const cocok =
      nama.includes(kata) && (!statusDipilih || status === statusDipilih);

    b.style.display = cocok ? "" : "none";
    if (cocok) tampil++;
  });

  let barisKosong = document.getElementById("baris-filter-kosong");
  if (tampil === 0 && baris.length > 0) {
    if (!barisKosong) {
      barisKosong = document.createElement("tr");
      barisKosong.id = "baris-filter-kosong";
      barisKosong.innerHTML = `
        <td colspan="6" style="text-align: center; padding: 24px; color: #64748b;">
          Tidak ada event yang cocok dengan pencarian atau filter.
        </td>
      `;
      isiTabel.appendChild(barisKosong);
    }
  } else if (barisKosong) {
    barisKosong.remove();
  }
}

if (cari && fStatus) {
  cari.addEventListener("input", saring);
  fStatus.addEventListener("change", saring);
  saring();
}

// ===== Modal Tambah Event & Baris Divisi Dinamis =====
const modal = document.getElementById("modalTambahEvent");
const btnBuka = document.getElementById("btnBukaModal");
const btnTutup = document.getElementById("btnTutupModal");
const btnBatal = document.getElementById("btnBatalModal");
const daftarDivisi = document.getElementById("daftarInputDivisi");
const btnTambahDivisi = document.getElementById("btnTambahBarisDivisi");

if (modal) {
  const tutupModal = () => modal.classList.remove("is-open");

  if (btnBuka) {
    btnBuka.addEventListener("click", () => modal.classList.add("is-open"));
  }
  if (btnTutup) btnTutup.addEventListener("click", tutupModal);
  if (btnBatal) btnBatal.addEventListener("click", tutupModal);
  modal.addEventListener("click", (e) => {
    if (e.target === modal) tutupModal();
  });
}

if (daftarDivisi) {
  const perbaruiTombolHapus = () => {
    const semuaBaris = daftarDivisi.querySelectorAll(".baris-input-divisi");
    semuaBaris.forEach((baris) => {
      const btnHapus = baris.querySelector(".btn-hapus-baris");
      if (btnHapus) btnHapus.disabled = semuaBaris.length === 1;
    });
  };

  if (btnTambahDivisi) {
    btnTambahDivisi.addEventListener("click", () => {
      const baris = document.createElement("div");
      baris.className = "baris-input-divisi";
      baris.innerHTML = `
        <input type="text" name="nama_divisi[]" placeholder="Nama divisi (misal: Publikasi)" required>
        <input type="number" name="kuota[]" min="1" value="5" placeholder="Kuota" title="Jumlah kuota" required>
        <button type="button" class="btn-hapus-baris" title="Hapus divisi">&times;</button>
      `;
      daftarDivisi.appendChild(baris);
      baris.querySelector('input[type="text"]').focus();
      perbaruiTombolHapus();
    });
  }

  daftarDivisi.addEventListener("click", (e) => {
    const btnHapus = e.target.closest(".btn-hapus-baris");
    if (!btnHapus || btnHapus.disabled) return;
    btnHapus.closest(".baris-input-divisi").remove();
    perbaruiTombolHapus();
  });
}