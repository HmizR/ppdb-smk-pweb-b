<?php
include_once __DIR__ . '/../includes/student_layout.php';
require_student();

$siswa = get_student($db, $_SESSION['id_user']);
$registration = $siswa ? get_registration($db, (int) $siswa['id_siswa']) : false;
$message = '';
$errors = [];
$required = ['pas_foto', 'kk', 'akta', 'rapor'];
$uploaded = [];

if (!$registration) {
    $errors[] = 'Buat pendaftaran melalui dashboard terlebih dahulu.';
} else {
    $idPendaftaran = (int) $registration['id_pendaftaran'];
    $query = mysqli_query($db, "SELECT jenis_berkas FROM berkas WHERE id_pendaftaran='$idPendaftaran'");
    if ($query) {
        while ($row = mysqli_fetch_assoc($query)) $uploaded[] = $row['jenis_berkas'];
    }

    if (isset($_POST['kirim'])) {
        $missing = array_diff($required, $uploaded);
        if ($registration['status'] != 'draft') {
            $message = 'Pendaftaran ini sudah dikirim. Status saat ini: ' . $registration['status'] . '.';
        } elseif ($missing) {
            $errors[] = 'Unggah pas foto, Kartu Keluarga, akta kelahiran, dan rapor sebelum mengirim.';
        } else {
            $statusSql = "UPDATE pendaftaran SET status='menunggu', tanggal_kirim=NOW() WHERE id_pendaftaran='$idPendaftaran' AND status='draft'";
            if (mysqli_query($db, $statusSql)) {
                $catatan = mysqli_real_escape_string($db, 'Dikirim oleh siswa');
                mysqli_query($db, "INSERT INTO riwayat_status (id_pendaftaran, status_sebelumnya, status_baru, catatan, id_admin)
                                   VALUES ('$idPendaftaran', 'draft', 'menunggu', '$catatan', NULL)");
                header('Location: bukti-pendaftaran.php');
                exit;
            }
            $errors[] = 'Pendaftaran gagal dikirim. Silakan coba kembali.';
        }
    }
}

student_header('Periksa & Kirim Pendaftaran', 'kirim');
if ($message != '') echo '<div class="alert alert-info">' . student_escape($message) . '</div>';
if ($errors) {
    echo '<div class="alert alert-error">';
    foreach ($errors as $error) echo '<p>' . student_escape($error) . '</p>';
    echo '</div>';
}
?>
<h2>Finalisasi Pendaftaran</h2>
<p class="muted">Pastikan dokumen persyaratan sudah lengkap sebelum mengirim pendaftaran.</p>
<?php if ($registration): ?>
<div class="alert alert-info">ID pendaftaran: <b><?= (int) $registration['id_pendaftaran'] ?></b> · Jurusan: <b><?= student_escape($registration['nama_jurusan'] ?? '-') ?></b> · Tahun ajaran: <b><?= student_escape($registration['tahun_ajaran']) ?></b></div>
<h3 style="font-size:14px;color:#153b70">Checklist dokumen</h3>
<div class="check-list">
<?php
$labels = ['pas_foto' => 'Pas foto', 'kk' => 'Kartu Keluarga', 'akta' => 'Akta Kelahiran', 'rapor' => 'Rapor'];
foreach ($labels as $key => $label): $complete = in_array($key, $uploaded, true);
?>
<div class="check-item"><span class="check <?= $complete ? '' : 'missing' ?>"><?= $complete ? '✓' : '!' ?></span><?= student_escape($label) ?> — <?= $complete ? 'Lengkap' : 'Belum diunggah' ?></div>
<?php endforeach; ?>
</div>
<?php if ($registration['status'] == 'draft'): ?>
<form method="post" action="kirim-pendaftaran.php"><div class="form-actions"><button class="btn-primary" type="submit" name="kirim" <?= count(array_intersect($required, $uploaded)) == count($required) ? '' : 'disabled style="opacity:.5;cursor:not-allowed"' ?>>Kirim Pendaftaran</button><a class="btn-secondary" href="dashboard.php">Kembali</a></div></form>
<?php else: ?><div class="alert alert-success">Status saat ini: <b><?= student_escape(strtoupper($registration['status'])) ?></b>.</div><?php endif; ?>
<?php endif; ?>
<?php student_footer(); ?>
