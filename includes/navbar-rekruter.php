<header class="navbar">
    <div class="navbar__inner">
        <a href="dashboard_rekruter.php" class="navbar__brand">
            <img src="../assets/images/logo_sylvara.png" alt="Logo Sylvara" class="navbar__logo">
        </a>

        <button class="navbar__toggle" type="button" aria-label="Buka menu" aria-expanded="false"
            aria-controls="navbar-menu">
            <svg class="icon-open" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"
                    fill="none" />
            </svg>
            <svg class="icon-close" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"
                    fill="none" />
            </svg>
        </button>

        <div class="navbar__menu" id="navbar-menu">
            <nav aria-label="Menu rekruter">
                <ul class="navbar__links">
                    <li><a href="dashboard_rekruter.php" class="<?= ($halaman ?? '') === 'dashboard' ? 'is-active' : '' ?>">Dashboard</a></li>
                    <li><a href="kelola_event.php" class="<?= ($halaman ?? '') === 'event' ? 'is-active' : '' ?>">Event</a></li>
                    <li><a href="pendaftar.php" class="<?= ($halaman ?? '') === 'pendaftar' ? 'is-active' : '' ?>">Pendaftar</a></li>
                    <li><a href="laporan.php" class="<?= ($halaman ?? '') === 'laporan' ? 'is-active' : '' ?>">Laporan</a></li>
                </ul>
            </nav>

            <div class="navbar__user">
                <div class="navbar__profile">
                    <div class="navbar__profile-text">
                        <span class="navbar__name"><?= htmlspecialchars($_SESSION['nama_user'] ?? 'Rekruter') ?></span>
                    </div>
                </div>
                <a href="../proses/proses_logout.php" class="navbar__logout">Keluar</a>
            </div>
        </div>
    </div>
</header>
<div class="navbar__backdrop" id="navbar-backdrop"></div>

<script>
(function () {
  const toggle = document.querySelector('.navbar__toggle');
  const menu = document.getElementById('navbar-menu');
  const backdrop = document.getElementById('navbar-backdrop');
  if (!toggle || !menu) return;

  function setOpen(open) {
    menu.classList.toggle('is-open', open);
    if (backdrop) backdrop.classList.toggle('is-open', open);
    document.body.style.overflow = open ? 'hidden' : '';
    toggle.setAttribute('aria-expanded', String(open));
    toggle.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
  }

  toggle.addEventListener('click', function (e) {
    e.stopPropagation();
    setOpen(toggle.getAttribute('aria-expanded') !== 'true');
  });

  if (backdrop) {
    backdrop.addEventListener('click', function () {
      setOpen(false);
    });
  }

  menu.addEventListener('click', function (e) {
    if (e.target.closest('a')) setOpen(false);
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      setOpen(false);
      toggle.focus();
    }
  });

  window.matchMedia('(min-width: 900px)').addEventListener('change', function (e) {
    if (e.matches) setOpen(false);
  });
})();
</script>