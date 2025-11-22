<?php
// ========= CONFIG EXAMPLE =========
// Copy file ini menjadi "config.php"
// lalu isi sesuai environment lokal kamu.

// Host database (biasanya "localhost")
$host = "localhost";
// Username MySQL
$user = "root";
// Password MySQL (biarkan kosong jika tidak pakai password)
$pass = "";
// Nama database
$db   = "toko_db";

// Koneksi
$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>
