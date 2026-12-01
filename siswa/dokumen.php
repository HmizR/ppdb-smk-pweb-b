<?php
include_once __DIR__ . '/../includes/student_layout.php';
require_student();

$siswa = get_student($db, $_SESSION['id_user']);
$registration = $siswa ? get_registration($db, (int) $siswa['id_siswa']) : false;
$errors = [];
$message = '';
$types = [
    'pas_foto' => 'Pas Foto',
    'kk' => 'Kartu Keluarga',
    'akta' => 'Akta Kelahiran',
    'rapor' => 'Rapor',
];
$uploadDir = __DIR__ . '/../storage/dokumen';
$maxBytes = 2 * 1024 * 1024;

if (!$registration) {
    $errors[] = 'Buat pendaftaran dan pilih jurusan melalui dashboard terlebih dahulu.';
} elseif (isset($_POST['upload_dokumen'])) {
    $kind = $_POST['jenis_dokumen'] ?? '';
    if (!isset($types[$kind])) {
        $errors[] = 'Jenis dokumen tidak valid.';
    } elseif ($registration['status'] != 'draft') {
        $errors[] = 'Dokumen tidak dapat diubah setelah pendaftaran dikirim.';
    } elseif (!isset($_FILES['file_dokumen']) || $_FILES['file_dokumen']['error'] != UPLOAD_ERR_OK) {
        $errors[] = 'Pilih file yang berhasil diunggah.';
    } elseif ($_FILES['file_dokumen']['size'] <= 0 || $_FILES['file_dokumen']['size'] > $maxBytes) {
        $errors[] = 'Ukuran file maksimal 2 MB.';
    } else {
        $file = $_FILES['file_dokumen'];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'application/pdf' => 'pdf',
        ];

        if ($kind == 'pas_foto' && !in_array($mime, ['image/jpeg', 'image/png'], true)) {
            $errors[] = 'Pas foto harus berformat JPG atau PNG.';
        } elseif (!isset($allowed[$mime])) {
            $errors[] = 'File harus berformat PDF, JPG, atau PNG.';
        } elseif ($kind == 'pas_foto' && !getimagesize($file['tmp_name'])) {
            $errors[] = 'File foto tidak valid.';
        } else {
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $storedName = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
            $destination = $uploadDir . DIRECTORY_SEPARATOR . $storedName;
            $idPendaftaran = (int) $registration['id_pendaftaran'];
            $kindSql = mysqli_real_escape_string($db, $kind);
            $oldQuery = mysqli_query($db, "SELECT id_berkas, nama_file FROM berkas WHERE id_pendaftaran='$idPendaftaran' AND jenis_berkas='$kindSql' LIMIT 1");
            $oldDocument = $oldQuery ? mysqli_fetch_assoc($oldQuery) : false;

            if (move_uploaded_file($file['tmp_name'], $destination)) {
                $storedSql = mysqli_real_escape_string($db, $storedName);
                if ($oldDocument) {
                    $oldId = (int) $oldDocument['id_berkas'];
                    $saved = mysqli_query($db, "UPDATE berkas SET nama_file='$storedSql' WHERE id_berkas='$oldId'");
                } else {
                    $saved = mysqli_query($db, "INSERT INTO berkas (id_pendaftaran, jenis_berkas, nama_file) VALUES ('$idPendaftaran', '$kindSql', '$storedSql')");
                }

                if ($saved) {
                    if ($oldDocument) {
                        $oldPath = $uploadDir . DIRECTORY_SEPARATOR . basename($oldDocument['nama_file']);
                        if (is_file($oldPath)) unlink($oldPath);
                    }
                    $message = $types[$kind] . ' berhasil diunggah.';
                } else {
                    unlink($destination);
                    $errors[] = 'File gagal disimpan ke database.';
                }
            } else {
                $errors[] = 'File gagal dipindahkan ke folder storage/dokumen.';
            }
        }
    }
}

$documents = [];
if ($registration) {
    $idPendaftaran = (int) $registration['id_pendaftaran'];
    $list = mysqli_query($db, "SELECT * FROM berkas WHERE id_pendaftaran='$idPendaftaran'");
    if ($list) {
        while ($row = mysqli_fetch_assoc($list)) {
            $documents[$row['jenis_berkas']] = $row;
        }
    }
}

student_header('Upload Dokumen', 'dokumen');
if ($message != '') echo '<div class="alert alert-success">' . student_escape($message) . '</div>';
if ($errors) {
    echo '<div class="alert alert-error">';
    foreach ($errors as $error) echo '<p>' . student_escape($error) . '</p>';
    echo '</div>';
}
?>
<style>
.upload-card{border:1px solid #dce7f5;border-radius:14px;padding:18px;margin:16px 0;background:#fff}
.upload-grid{display:grid;grid-template-columns:150px 1fr;gap:20px;align-items:center}
.photo-preview{width:140px;height:180px;object-fit:cover;border:1px solid #d5e2f2;border-radius:12px;background:#f3f7fc}
.photo-placeholder{width:140px;height:180px;border:1px dashed #9bb6d8;border-radius:12px;display:grid;place-items:center;color:#64748b;background:#f5f8fc;text-align:center}
.upload-help{font-size:13px;color:#64748b;line-height:1.6}
.upload-form{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:12px}
.upload-form input[type=file]{max-width:100%}
@media(max-width:600px){.upload-grid{grid-template-columns:1fr}.photo-preview,.photo-placeholder{width:120px;height:155px}}
</style>
<h2>Foto dan Dokumen Persyaratan</h2>
<p class="muted">Unggah foto pendaftar serta dokumen persyaratan. Format foto JPG/PNG, sedangkan dokumen dapat berupa PDF/JPG/PNG. Maksimal 2 MB per file.</p>
<?php if ($registration && $registration['status'] != 'draft'): ?>
    <div class="alert alert-info">Pendaftaran telah dikirim. Penggantian foto dan dokumen dinonaktifkan.</div>
<?php endif; ?>

<?php foreach ($types as $key => $label): $doc = $documents[$key] ?? null; ?>
<div class="upload-card">
    <h3 style="margin:0 0 12px;font-size:17px;color:#173b70"><?= student_escape($label) ?></h3>
    <?php if ($key == 'pas_foto'): ?>
        <div class="upload-grid"><div>
            <?php if ($doc): ?><img class="photo-preview" src="lihat-foto.php?id=<?= (int) $doc['id_berkas'] ?>" alt="Foto pendaftar saat ini">
            <?php else: ?><div class="photo-placeholder">Preview<br>Foto Pendaftar</div><?php endif; ?>
        </div><div>
            <p class="upload-help">Ketentuan foto: foto formal terbaru, wajah terlihat jelas, format JPG/JPEG/PNG, maksimal 2 MB.</p>
            <?php if ($registration && $registration['status'] == 'draft'): ?>
            <form class="upload-form" method="post" enctype="multipart/form-data" action="dokumen.php">
                <input type="hidden" name="jenis_dokumen" value="pas_foto">
                <input type="file" name="file_dokumen" accept=".jpg,.jpeg,.png,image/jpeg,image/png" required data-preview-input>
                <button class="btn-primary" type="submit" name="upload_dokumen"><?= $doc ? 'Ganti Foto' : 'Upload Foto' ?></button>
            </form>
            <p class="upload-help" data-preview-message>Preview akan muncul setelah memilih foto.</p>
            <img data-live-preview class="photo-preview" alt="Preview foto baru" style="display:none;margin-top:10px">
            <?php endif; ?>
        </div></div>
    <?php else: ?>
        <p class="upload-help"><?= $doc ? 'File tersimpan: ' . student_escape($doc['nama_file']) : 'Belum diunggah.' ?></p>
        <?php if ($registration && $registration['status'] == 'draft'): ?>
        <form class="upload-form" method="post" enctype="multipart/form-data" action="dokumen.php">
            <input type="hidden" name="jenis_dokumen" value="<?= student_escape($key) ?>">
            <input type="file" name="file_dokumen" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required>
            <button class="btn-secondary" type="submit" name="upload_dokumen"><?= $doc ? 'Ganti Dokumen' : 'Upload Dokumen' ?></button>
        </form>
        <?php endif; ?>
    <?php endif; ?>
    <p class="upload-help">Status: <b><?= $doc ? 'Sudah diunggah' : 'Belum diunggah' ?></b></p>
</div>
<?php endforeach; ?>
<script>
document.querySelectorAll('[data-preview-input]').forEach(function(input){
    input.addEventListener('change', function(){
        const file = this.files && this.files[0];
        const preview = this.closest('form').parentElement.querySelector('[data-live-preview]');
        const message = this.closest('form').parentElement.querySelector('[data-preview-message]');
        if (!file) return;
        if (!['image/jpeg','image/png'].includes(file.type)) { alert('Pilih foto JPG atau PNG.'); this.value=''; preview.style.display='none'; return; }
        if (file.size > 2 * 1024 * 1024) { alert('Ukuran foto maksimal 2 MB.'); this.value=''; preview.style.display='none'; return; }
        if (preview.dataset.objectUrl) URL.revokeObjectURL(preview.dataset.objectUrl);
        const url = URL.createObjectURL(file);
        preview.src = url; preview.dataset.objectUrl = url; preview.style.display='block';
        message.textContent = 'Preview: ' + file.name + ' (' + Math.round(file.size/1024) + ' KB). Tekan Upload/Ganti Foto untuk menyimpan.';
    });
});
</script>
<?php student_footer(); ?>
