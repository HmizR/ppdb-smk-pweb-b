<?php
include_once __DIR__ . '/../includes/student_layout.php';
require_student();

$siswa = get_student($db, $_SESSION['id_user']);
if (!$siswa) {
    die('Data siswa tidak ditemukan. Silakan hubungi administrator.');
}

$idSiswa = (int) $siswa['id_siswa'];
$registration = get_registration($db, $idSiswa);
$message = '';

if (isset($_POST['buat_pendaftaran']) && !$registration) {
    $idJurusan = (int) ($_POST['id_jurusan'] ?? 0);
    $majorQuery = mysqli_query($db, "SELECT id_jurusan FROM jurusan WHERE id_jurusan='$idJurusan' LIMIT 1");
    if ($idJurusan < 1 || !$majorQuery || mysqli_num_rows($majorQuery) == 0) {
        $message = 'Silakan pilih jurusan yang tersedia.';
    } else {
        $tahun = '2026/2027';
        $sql = "INSERT INTO pendaftaran (id_siswa, id_jurusan, tahun_ajaran, status)
                VALUES ('$idSiswa', '$idJurusan', '$tahun', 'draft')";
        if (mysqli_query($db, $sql)) {
            header('Location: dashboard.php');
            exit;
        }
        $message = 'Pendaftaran belum dapat dibuat. Periksa apakah siswa sudah memiliki pendaftaran tahun ini.';
    }
}

$registration = get_registration($db, $idSiswa);
$documents = [];
if ($registration) {
    $idPendaftaran = (int) $registration['id_pendaftaran'];
    $query = mysqli_query($db, "SELECT jenis_berkas FROM berkas WHERE id_pendaftaran='$idPendaftaran'");
    if ($query) {
        while ($row = mysqli_fetch_assoc($query)) {
            $documents[$row['jenis_berkas']] = true;
        }
    }
}

$requiredDocuments = ['pas_foto', 'kk', 'akta', 'rapor'];
$uploadedCount = count(array_intersect($requiredDocuments, array_keys($documents)));
$percent = (int) round(($uploadedCount / count($requiredDocuments)) * 100);
if ($registration && $registration['status'] != 'draft') {
    $percent = 100;
}

student_header('Dashboard Siswa', 'dashboard');
?>
<h2>Selamat datang, <?= student_escape($_SESSION['user']) ?>!</h2>
<p class="muted">Pantau kelengkapan dokumen dan progres pendaftaran PPDB Anda.</p>
<?php if ($message != ''): ?><div class="alert alert-error"><?= student_escape($message) ?></div><?php endif; ?>
<div class="stat-grid">
 <div class="stat-card"><small>Nomor Pendaftaran</small><strong style="font-size:15px"><?= student_escape($registration['id_pendaftaran'] ?? 'Belum dibuat') ?></strong></div>
 <div class="stat-card"><small>Status Pendaftaran</small><strong style="font-size:15px"><?= student_escape(strtoupper($registration['status'] ?? 'Belum dibuat')) ?></strong></div>
 <div class="stat-card"><small>Dokumen Lengkap</small><strong><?= $uploadedCount ?>/4</strong></div>
</div>
<b style="font-size:12px">Progres kelengkapan dokumen</b><div class="progress-track"><span style="width:<?= $percent ?>%"></span></div>
<div class="module-list">
 <div class="module-card"><span class="module-icon">▤</span><div><b>Pendaftaran</b><small><?= student_escape($registration['nama_jurusan'] ?? 'Pilih jurusan untuk memulai') ?></small><a href="<?= $registration ? 'bukti-pendaftaran.php' : '#mulai-daftar' ?>"><?= $registration ? 'Lihat pendaftaran →' : 'Buat pendaftaran →' ?></a></div></div>
 <div class="module-card"><span class="module-icon">▧</span><div><b>Upload Dokumen</b><small><?= $uploadedCount ?> dari 4 jenis dokumen diunggah</small><a href="dokumen.php">Kelola Dokumen →</a></div></div>
 <div class="module-card"><span class="module-icon">✓</span><div><b>Kirim Pendaftaran</b><small><?= student_escape($registration['status'] ?? 'Belum dibuat') ?></small><a href="kirim-pendaftaran.php">Periksa & Kirim →</a></div></div>
 <div class="module-card"><span class="module-icon">▣</span><div><b>Bukti Pendaftaran</b><small>Simpan bukti pendaftaran Anda</small><a href="bukti-pendaftaran.php">Lihat Bukti →</a></div></div>
</div>
<?php if (!$registration): ?>
<div id="mulai-daftar" class="upload-card">
 <h2>Mulai Pendaftaran</h2>
 <p class="muted">Pilih jurusan terlebih dahulu agar dokumen dapat diunggah ke pendaftaran Anda.</p>
 <form method="post" action="dashboard.php">
  <div class="form-field"><label for="id_jurusan">Jurusan</label><select id="id_jurusan" name="id_jurusan" required><option value="">Pilih jurusan</option>
  <?php
  $majorList = mysqli_query($db, 'SELECT id_jurusan, nama_jurusan FROM jurusan ORDER BY nama_jurusan');
  if ($majorList) {
      while ($major = mysqli_fetch_assoc($majorList)) {
          echo '<option value="' . (int) $major['id_jurusan'] . '">' . student_escape($major['nama_jurusan']) . '</option>';
      }
  }
  ?>
  </select></div>
  <div class="form-actions"><button class="btn-primary" type="submit" name="buat_pendaftaran">Buat Pendaftaran</button></div>
 </form>
</div>
<?php else: ?>
<div class="alert alert-info" style="margin-top:18px">Pendaftaran Anda untuk jurusan <b><?= student_escape($registration['nama_jurusan'] ?? '-') ?></b> · Tahun ajaran 2026/2027.</div>
<?php endif; ?>
<?php student_footer(); ?>
