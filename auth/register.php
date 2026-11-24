<?php ob_start(); ?>
<!DOCTYPE html>
<html lang="id"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="Registrasi akun calon siswa PPDB Online SMK Nusantara.">
<title>Registrasi Siswa | PPDB Online SMK Nusantara</title><link rel="stylesheet" href="../auth.css">
</head><body>
<header class="auth-header">
  <a class="brand" href="../index.php"><span class="brand-logo">⌂</span><span>SMK<br><b>Nusantara</b></span></a>
  <a class="back-link" href="../index.php">← Kembali ke Beranda</a>
</header>
<main class="auth-layout register-layout">
  <section class="welcome-panel">
    <div class="welcome-content">
      <span class="tag">PPDB ONLINE 2026/2027</span>
      <h1>Mulai Langkah<br>Menuju Masa Depan!</h1>
      <p>Buat akun calon siswa untuk memulai pendaftaran di SMK Nusantara. Pastikan data yang dimasukkan benar dan aktif.</p>
      <div class="welcome-points"><div><span>1</span> Buat akun menggunakan email aktif</div><div><span>2</span> Lengkapi biodata calon siswa</div><div><span>3</span> Lanjutkan proses pendaftaran</div></div>
    </div>
    <div class="decor-circle circle-one"></div><div class="decor-circle circle-two"></div>
    <div class="school-illustration" aria-hidden="true"><div class="ill-cloud"></div><div class="ill-roof"></div>
      <div class="ill-building"><div class="ill-sign">SMK NUSANTARA</div><div class="ill-windows"><i></i><i></i><i></i></div><div class="ill-door"></div></div><div class="ill-ground"></div>
    </div>
  </section>
  <section class="form-panel"><div class="form-card register-card">
    <div class="form-brand-mark">SN</div><p class="form-eyebrow">PORTAL PESERTA DIDIK</p>
    <h2>Registrasi Siswa</h2><p class="form-intro">Isi data berikut untuk membuat akun PPDB Online.</p>
    <?php
    require_once __DIR__ . '/../config/database.php';
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $nama = trim($_POST['fullname'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $nisn = trim($_POST['nisn'] ?? '');
        $gender = $_POST['jenis_kelamin'] ?? '';
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[0-9]{10}$/', $nisn)
            || !in_array($gender, ['L', 'P'], true) || !preg_match('/^[0-9+() -]{9,18}$/', $phone)
            || strlen($password) < 8 || $password !== $confirmPassword) {
            $error = 'Periksa kembali data. Password minimal 8 karakter dan harus sama dengan konfirmasi.';
        } else {
            try {
                $pdo->beginTransaction();
                $insertUser = $pdo->prepare('INSERT INTO users (nama, email, password) VALUES (:nama, :email, :password)');
                $insertUser->execute([
                    'nama' => $nama,
                    'email' => $email,
                    'password' => password_hash($password, PASSWORD_DEFAULT),
                ]);
                $userId = (int) $pdo->lastInsertId();
                $insertStudent = $pdo->prepare('INSERT INTO siswa (id_user, nisn, nama_lengkap, jenis_kelamin, no_hp) VALUES (:id_user, :nisn, :nama, :gender, :phone)');
                $insertStudent->execute([
                    'id_user' => $userId,
                    'nisn' => $nisn,
                    'nama' => $nama,
                    'gender' => $gender,
                    'phone' => $phone,
                ]);
                $pdo->commit();
                session_start();
                $_SESSION['flash'] = 'Registrasi berhasil. Silakan login menggunakan akun Anda.';
                header('Location: login.php');
                exit;
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                if ($exception->getCode() === '23000') {
                    $error = 'Email atau NISN sudah terdaftar.';
                } else {
                    error_log('Registrasi gagal: ' . $exception->getMessage());
                    $error = 'Registrasi belum berhasil. Silakan coba kembali.';
                }
            }
        }
    }
    ?>
    <?php if ($error !== ''): ?><p class="form-intro" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <form action="register.php" method="post">
      <div class="field-grid">
        <div class="field full"><label for="fullname">Nama Lengkap</label><input id="fullname" name="fullname" type="text" placeholder="Masukkan nama sesuai identitas" autocomplete="name" required></div>
        <div class="field"><label for="email">Email Aktif</label><input id="email" name="email" type="email" placeholder="nama@email.com" autocomplete="email" required></div>
        <div class="field"><label for="phone">Nomor HP / WhatsApp</label><input id="phone" name="phone" type="tel" placeholder="08xxxxxxxxxx" autocomplete="tel" pattern="[0-9+() -]{9,18}" required></div>
        <div class="field full"><label for="nisn">NISN</label><input id="nisn" name="nisn" type="text" inputmode="numeric" placeholder="Masukkan 10 digit NISN" pattern="[0-9]{10}" maxlength="10" required><small class="field-hint">NISN terdiri dari 10 digit angka.</small></div>
        <div class="field full"><label for="jenis_kelamin">Jenis Kelamin</label><select id="jenis_kelamin" name="jenis_kelamin" required><option value="">Pilih jenis kelamin</option><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></div>
        <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" placeholder="Minimal 8 karakter" minlength="8" autocomplete="new-password" required></div>
        <div class="field"><label for="confirm-password">Konfirmasi Password</label><input id="confirm-password" name="confirm_password" type="password" placeholder="Ulangi password" minlength="8" autocomplete="new-password" required></div>
      </div>
      <label class="terms"><input type="checkbox" required><span>Saya menyatakan data yang diisi benar dan bersedia mengikuti ketentuan PPDB SMK Nusantara.</span></label>
      <button class="submit-button" type="submit">Buat Akun <span>→</span></button>
    </form>
    <div class="form-divider"><span>Sudah memiliki akun?</span></div>
    <a class="outline-button" href="login.php">Login Siswa</a>
    <p class="back-home"><a href="../index.php">← Kembali ke halaman utama</a></p>
  </div><p class="copyright">© 2026 SMK Nusantara · PPDB Online</p></section>
</main></body></html>
