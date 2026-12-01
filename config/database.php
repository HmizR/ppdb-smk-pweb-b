<?php
$server = "localhost";
$user = "root";
$password = "";
$nama_database = "db_ppdb_smk";
$port = 3306;

$db = mysqli_connect($server, $user, $password, $nama_database, $port);

if (!$db) {
    die("Gagal terhubung dengan database: " . mysqli_connect_error());
}

mysqli_set_charset($db, "utf8mb4");
?>
