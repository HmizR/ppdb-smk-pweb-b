<aside class="student-sidebar">
  <nav class="student-nav">
    <a class="<?= $activePage === 'dashboard' ? 'active' : '' ?>" href="dashboard.php">▦ Dashboard</a>
    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
      <a class="<?= $activePage === 'users' ? 'active' : '' ?>" href="pengguna.php">♙ Manajemen Pengguna</a>
    <?php endif; ?>
    <a class="<?= $activePage === 'reports' ? 'active' : '' ?>" href="laporan.php">▤ Laporan Pendaftar</a>
    <a href="../index.php">⌂ Beranda</a>
    <a class="nav-logout" href="../auth/logout.php">↪ Keluar</a>
  </nav>
</aside>
