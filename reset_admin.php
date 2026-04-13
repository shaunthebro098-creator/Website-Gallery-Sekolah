<?php
require_once 'koneksi.php';

// password baru yang kamu mau
$password_baru = 'admin123';

// buat hash baru
$hash_baru = password_hash($password_baru, PASSWORD_DEFAULT);

// update ke tabel petugas untuk username admin
$sql = "UPDATE petugas SET password='$hash_baru' WHERE username='admin' LIMIT 1";
if (mysqli_query($koneksi, $sql)) {
    echo "Password admin berhasil di-reset ke: <b>$password_baru</b>";
} else {
    echo "Gagal update: " . mysqli_error($koneksi);
}
