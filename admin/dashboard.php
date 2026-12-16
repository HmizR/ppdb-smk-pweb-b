<?php
include_once __DIR__ . '/../includes/roles.php';
require_role(['admin', 'panitia', 'verifikator']);
include_once __DIR__ . '/../config/database.php';

$count = mysqli_query($db, 'SELECT COUNT(*) AS jumlah FROM users');
$jumlah = $count ? mysqli_fetch_assoc($count)['jumlah'] : 0;
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Dashboard Admin | PPDB</title><link rel="stylesheet" href="../siswa/auth.css"></head><body>
<header class="auth-header"><a class="brand" href="dashboard.php"><span class="brand-logo">⌂</span><span>SMK<br><b>Nusantara</b></span></a><a class="back-link" href="../auth/logout.php">Keluar</a></header>
<main class="student-shell"><div class="student-top"><div><h1>Dashboard <?= htmlspecialchars(ucfirst($_SESSION['role']), ENT_QUOTES, 'UTF-8') ?></h1><p>PPDB Online SMK Nusantara · Manajemen sistem</p></div><p>Halo, <b><?= htmlspecialchars($_SESSION['user'], ENT_QUOTES, 'UTF-8') ?></b></p></div><div class="student-layout"><?php $activePage = 'dashboard'; include __DIR__ . '/../includes/admin_sidebar.php'; ?><section class="student-main-card"><h2>Ringkasan</h2><div class="stat-grid"><div class="stat-card"><small>Total akun pengguna</small><strong><?= (int) $jumlah ?></strong></div><div class="stat-card"><small>Role aktif</small><strong style="font-size:15px"><?= htmlspecialchars($_SESSION['role'], ENT_QUOTES, 'UTF-8') ?></strong></div></div><a class="btn-primary" href="laporan.php">Laporan Pendaftar</a><?php if ($_SESSION['role'] == 'admin'): ?> <a class="btn-secondary" href="pengguna.php">Kelola Pengguna</a><?php endif; ?></section></div></main></body></html>
