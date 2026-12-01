<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

include_once __DIR__ . '/../config/database.php';

function student_escape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function require_student($loginPath = '../auth/login.php')
{
    if (!isset($_SESSION['id_user']) || !isset($_SESSION['role']) || $_SESSION['role'] != 'siswa') {
        header('Location: ' . $loginPath);
        exit;
    }
}

function get_student($db, $userId)
{
    $userId = (int) $userId;
    $query = mysqli_query($db, "SELECT * FROM siswa WHERE id_user='$userId' LIMIT 1");
    return $query ? mysqli_fetch_assoc($query) : false;
}

function get_registration($db, $studentId)
{
    $studentId = (int) $studentId;
    $sql = "SELECT p.*, j.nama_jurusan FROM pendaftaran p
            LEFT JOIN jurusan j ON p.id_jurusan=j.id_jurusan
            WHERE p.id_siswa='$studentId'
            ORDER BY p.id_pendaftaran DESC LIMIT 1";
    $query = mysqli_query($db, $sql);
    return $query ? mysqli_fetch_assoc($query) : false;
}

function student_header($title, $active, $folder = '')
{
    $name = $_SESSION['user'] ?? 'Siswa';
    $logout = $folder == '' ? '../auth/logout.php' : 'auth/logout.php';
    $receipt = 'bukti-pendaftaran.php';
    ?>
    <!DOCTYPE html><html lang="id"><head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= student_escape($title) ?> | PPDB Online SMK Nusantara</title>
    <link rel="stylesheet" href="<?= student_escape($folder) ?>auth.css">
    </head><body>
    <header class="auth-header">
      <a class="brand" href="<?= student_escape($folder) ?>dashboard.php"><span class="brand-logo">⌂</span><span>SMK<br><b>Nusantara</b></span></a>
      <a class="back-link" href="<?= student_escape($logout) ?>">Keluar</a>
    </header>
    <main class="student-shell">
      <div class="student-top"><div><h1><?= student_escape($title) ?></h1><p>PPDB Online SMK Nusantara · Tahun Ajaran 2026/2027</p></div><p>Halo, <b><?= student_escape($name) ?></b></p></div>
      <div class="student-layout">
        <aside class="student-sidebar"><nav class="student-nav">
          <a class="<?= $active == 'dashboard' ? 'active' : '' ?>" href="<?= student_escape($folder) ?>dashboard.php">▦ Dashboard</a>
          <a class="<?= $active == 'dokumen' ? 'active' : '' ?>" href="<?= student_escape($folder) ?>dokumen.php">▧ Upload Dokumen</a>
          <a class="<?= $active == 'kirim' ? 'active' : '' ?>" href="<?= student_escape($folder) ?>kirim-pendaftaran.php">▤ Kirim Pendaftaran</a>
          <a class="<?= $active == 'bukti' ? 'active' : '' ?>" href="<?= student_escape($receipt) ?>">✓ Bukti Pendaftaran</a>
          <a class="nav-logout" href="<?= student_escape($logout) ?>">↪ Keluar</a>
        </nav></aside>
        <section class="student-main-card">
    <?php
}

function student_footer()
{
    echo '</section></div></main></body></html>';
}
?>
