<?php
$file_env = __DIR__ . '/../.env';

if (!file_exists($file_env)) {
    die('File .env belum tersedia. Salin .env.example menjadi .env dan isi konfigurasi database.');
}

$env = parse_ini_file($file_env);

if ($env === false) {
    die('File .env tidak dapat dibaca. Periksa format isinya.');
}

$server = $env['DB_HOST'] ?? 'localhost';
$port = (int) ($env['DB_PORT'] ?? 3306);
$nama_database = $env['DB_NAME'] ?? '';
$user = $env['DB_USER'] ?? '';
$password = $env['DB_PASS'] ?? '';

$db = mysqli_connect($server, $user, $password, $nama_database, $port);

if (!$db) {
    die('Gagal terhubung dengan database: ' . mysqli_connect_error());
}

mysqli_set_charset($db, 'utf8mb4');
?>
