<?php
include 'koneksi.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Kategori - Gallery Sekolah</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
    <div class="container mt-4">
        <h3 class="fw-bold mb-4">Manajemen Kategori Galeri</h3>

        <?php
        // Tambah kategori
        if (isset($_POST['tambah'])) {
            $judul = $_POST['judul'];
            mysqli_query($conn, "INSERT INTO kategori (judul) VALUES ('$judul')");
            echo '<div class="alert alert-success">Kategori berhasil ditambahkan!</div>';
        }

        // Hapus kategori
        if (isset($_GET['hapus'])) {
            $id = $_GET['hapus'];
            mysqli_query($conn, "DELETE FROM kategori WHERE id=$id");
            echo '<div class="alert alert-danger">Kategori berhasil dihapus!</div>';
        }

        $q = mysqli_query($conn, "SELECT * FROM kategori ORDER BY id DESC");
        ?>

        <div class="card mb-4">
            <div class="card-body">
                <form method="POST">
                    <label class="fw-semibold">Kategori Baru</label>
                    <input type="text" name="judul" class="form-control mb-2" placeholder="Nama kategori" required>
                    <button type="submit" name="tambah" class="btn btn-primary">Tambah</button>
                </form>
            </div>
        </div>

        <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th width="60">No</th>
                    <th>Nama Kategori</th>
                    <th width="140">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; while ($d = mysqli_fetch_assoc($q)) : ?>
                <tr>
                    <td><?= $no++; ?></td>
                    <td><?= $d['judul']; ?></td>
                    <td>
                        <a href="?hapus=<?= $d['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus kategori ini?')">Hapus</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</body>
</html>