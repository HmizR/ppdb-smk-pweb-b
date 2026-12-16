<?php
session_start();
include("../config/database.php");

$pesan = "";

if (isset($_POST['login'])) {
    $email = mysqli_real_escape_string($db, $_POST['email']);
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE email='$email'";
    $query = mysqli_query($db, $sql);
    $user = mysqli_fetch_assoc($query);

    if ($user && password_verify($password, $user['password']) && (!isset($user['status_user']) || $user['status_user'] == 'aktif')) {
        session_regenerate_id(true);
        $_SESSION['id_user'] = $user['id_user'];
        $_SESSION['user'] = $user['nama'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        if ($user['role'] == 'siswa') {
            header('Location: ../siswa/dashboard.php');
        } else {
            header('Location: ../admin/dashboard.php');
        }
        exit;
    } else {
        $pesan = "Email atau password salah.";
    }
}
?>
<!DOCTYPE html>
<html lang="id"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="Login calon siswa PPDB Online SMK Nusantara.">
<title>Login Siswa | PPDB Online SMK Nusantara</title><link rel="stylesheet" href="../auth.css">
</head><body>
<header class="auth-header">
  <a class="brand" href="../index.php"><span class="brand-logo">⌂</span><span>SMK<br><b>Nusantara</b></span></a>
  <a class="back-link" href="../index.php">← Kembali ke Beranda</a>
</header>
<main class="auth-layout">
  <section class="welcome-panel">
    <div class="welcome-content">
      <span class="tag">PPDB ONLINE 2026/2027</span>
      <h1>Selamat Datang<br>Calon Siswa!</h1>
      <p>Masuk ke akun PPDB Online SMK Nusantara untuk melanjutkan proses pendaftaran dan memantau status seleksi.</p>
      <div class="welcome-points">
        <div><span>✓</span> Pantau status pendaftaran</div>
        <div><span>✓</span> Perbarui biodata dan dokumen</div>
        <div><span>✓</span> Lihat informasi hasil seleksi</div>
      </div>
    </div>
    <div class="decor-circle circle-one"></div><div class="decor-circle circle-two"></div>
    <div class="school-illustration" aria-hidden="true"><div class="ill-cloud"></div><div class="ill-roof"></div>
      <div class="ill-building"><div class="ill-sign">SMK NUSANTARA</div><div class="ill-windows"><i></i><i></i><i></i></div><div class="ill-door"></div></div><div class="ill-ground"></div>
    </div>
  </section>
  <section class="form-panel"><div class="form-card">
    <div class="form-brand-mark">SN</div><p class="form-eyebrow">PORTAL PESERTA DIDIK</p>
    <h2>Login Siswa</h2><p class="form-intro">Silakan masuk menggunakan email dan password yang telah didaftarkan.</p>
    <?php if (isset($_GET['status']) && $_GET['status'] == 'sukses'): ?><p class="form-intro">Registrasi berhasil. Silakan login.</p><?php endif; ?>
    <?php if ($pesan != ""): ?><p class="form-intro"><?php echo $pesan; ?></p><?php endif; ?>
    <form action="login.php" method="post">
      <label for="email">Email</label><input id="email" name="email" type="email" placeholder="nama@email.com" autocomplete="username" required>
      <label for="password">Password</label><input id="password" name="password" type="password" placeholder="Masukkan password" autocomplete="current-password" required>
      <div class="form-options"><label class="remember"><input type="checkbox" name="remember"><span>Ingat saya</span></label><a href="#" class="text-link" onclick="return false;">Lupa password?</a></div>
      <button class="submit-button" type="submit" name="login">Masuk ke Akun <span>→</span></button>
    </form>
    <div class="form-divider"><span>Belum memiliki akun?</span></div>
    <a class="outline-button" href="register.php">Registrasi Siswa</a>
    <p class="back-home"><a href="../index.php">← Kembali ke halaman utama</a></p>
  </div><p class="copyright">© 2026 SMK Nusantara · PPDB Online</p></section>
</main></body></html>
