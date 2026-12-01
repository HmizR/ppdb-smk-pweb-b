<?php
include_once __DIR__ . '/../includes/student_layout.php';
require_student();

$documentId = (int) ($_GET['id'] ?? 0);
$userId = (int) $_SESSION['id_user'];
$sql = "SELECT b.nama_file FROM berkas b
        JOIN pendaftaran p ON b.id_pendaftaran=p.id_pendaftaran
        JOIN siswa s ON p.id_siswa=s.id_siswa
        WHERE b.id_berkas='$documentId' AND b.jenis_berkas='pas_foto'
        AND s.id_user='$userId' LIMIT 1";
$query = mysqli_query($db, $sql);
$document = $query ? mysqli_fetch_assoc($query) : false;

if (!$document) {
    http_response_code(404);
    exit('Foto tidak ditemukan.');
}

$filename = basename($document['nama_file']);
$extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
$mime = $extension == 'png' ? 'image/png' : ($extension == 'jpg' || $extension == 'jpeg' ? 'image/jpeg' : '');
$path = __DIR__ . '/../storage/dokumen/' . $filename;

if ($mime == '' || !is_file($path)) {
    http_response_code(404);
    exit('File foto tidak tersedia.');
}

header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: inline; filename="foto-pendaftar"');
readfile($path);
exit;
?>
