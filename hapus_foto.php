<?php
session_start();
require_once "koneksi.php";

// Pastikan hanya admin yang bisa menghapus
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: galery.php");
    exit;
}

// Pastikan ada id foto
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: galery.php?msg=invalid_id");
    exit;
}

$foto_id = intval($_GET['id']);

// Ambil data foto untuk mengetahui file fisik
$q = mysqli_query($koneksi, "SELECT file FROM foto WHERE id = $foto_id LIMIT 1");

if (!$q || mysqli_num_rows($q) === 0) {
    header("Location: galery.php?msg=foto_not_found");
    exit;
}

$data = mysqli_fetch_assoc($q);
$file_path = __DIR__ . "/uploads/" . $data['file'];

// Hapus record dari database
$del = mysqli_query($koneksi, "DELETE FROM foto WHERE id = $foto_id");

if ($del) {
    // Hapus juga file fisik jika ada
    if (is_file($file_path)) {
        unlink($file_path);
    }
    header("Location: galery.php?msg=delete_success");
    exit;
} else {
    header("Location: galery.php?msg=delete_failed");
    exit;
}
?>
