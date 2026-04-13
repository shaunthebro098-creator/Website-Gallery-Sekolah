<?php
// konfigurasi database
$host     = "localhost";
$user     = "root";
$password = "";
$dbname   = "web_gallery"; // sesuaikan dengan nama database kamu

// buat koneksi
$koneksi = mysqli_connect($host, $user, $password, $dbname);

// cek koneksi
if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
