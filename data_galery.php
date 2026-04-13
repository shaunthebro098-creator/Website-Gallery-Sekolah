<?php
require_once "koneksi.php";

if (!isset($koneksi) || !$koneksi) {
    die("Koneksi database tidak tersedia.");
}

// ambil aksi
$act = isset($_GET['act']) ? $_GET['act'] : 'list';

// ====== HAPUS FOTO ======
if ($act === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // ambil data foto untuk tahu nama file
    $q = mysqli_query($koneksi, "SELECT file FROM foto WHERE foto_id = $id LIMIT 1");
    $foto = $q ? mysqli_fetch_assoc($q) : null;

    if ($foto) {
        $file_path = __DIR__ . '/uploads/' . $foto['file'];

        // hapus record di database
        $del = mysqli_query($koneksi, "DELETE FROM foto WHERE foto_id = $id");

        if ($del) {
            // hapus file fisik kalau ada
            if (is_file($file_path)) {
                @unlink($file_path);
            }
            echo "<script>alert('Foto berhasil dihapus'); window.location='data_galery.php';</script>";
            exit;
        } else {
            echo "<script>alert('Gagal menghapus foto: " . mysqli_error($koneksi) . "'); window.location='data_galery.php';</script>";
            exit;
        }
    } else {
        echo "<script>alert('Foto tidak ditemukan.'); window.location='data_galery.php';</script>";
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Foto / Galery</title>
    <style>
        body {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background:#f3f4f6;
            margin:0;
        }
        .top-menu {
            padding:10px 16px;
            background:#111827;
            color:#e5e7eb;
        }
        .top-menu a {
            color:#e5e7eb;
            text-decoration:none;
            margin-right:12px;
            font-size:14px;
        }
        h2 {
            text-align:center;
            margin-top:16px;
        }
        .container {
            max-width:980px;
            margin:16px auto 40px;
            background:#ffffff;
            padding:16px 18px 20px;
            border-radius:10px;
            box-shadow:0 2px 8px rgba(0,0,0,0.08);
        }
        table {
            width:100%;
            border-collapse:collapse;
            font-size:13px;
        }
        table th, table td {
            border:1px solid #e5e7eb;
            padding:8px;
            vertical-align:middle;
        }
        table th {
            background:#f9fafb;
        }
        a.btn {
            display:inline-block;
            padding:5px 9px;
            font-size:12px;
            text-decoration:none;
            border-radius:5px;
        }
        .btn-del {
            background:#ef4444;
            color:white;
        }
        .btn-del:hover {
            filter:brightness(0.95);
        }
        .btn-back {
            background:#111827;
            color:#e5e7eb;
        }
        .thumb {
            width:80px;
            height:60px;
            object-fit:cover;
            border-radius:4px;
            border:1px solid #e5e7eb;
        }
        .badge {
            display:inline-block;
            padding:2px 7px;
            border-radius:999px;
            font-size:11px;
        }
        .badge-active {
            background:#dcfce7;
            color:#166534;
        }
        .badge-other {
            background:#fee2e2;
            color:#b91c1c;
        }
    </style>
</head>
<body>

<div class="top-menu">
    <a href="index.php">Dashboard</a>
    <a href="data_galery.php">Data Foto / Galery</a>
    <a href="tambah_foto.php">Tambah Foto</a>
    <a href="kategori_galery.php">Kategori Galery</a>
    <a href="posts.php">Posts</a>
</div>

<h2>Data Foto / Galery</h2>

<div class="container">
    <div style="margin-bottom:10px;display:flex;justify-content:space-between;align-items:center;">
        <a href="index.php" class="btn btn-back">← Kembali ke Dashboard</a>
        <a href="tambah_foto.php" class="btn" style="background:#10b981;color:#fff;">+ Tambah Foto Baru</a>
    </div>

    <?php
    // ambil semua foto + info galeri + judul post
    $sql = "
        SELECT 
            f.foto_id,
            f.file,
            f.judul AS judul_foto,
            g.galery_id,
            g.status,
            p.id AS post_id,
            p.judul AS judul_post
        FROM foto f
        LEFT JOIN galery g ON f.galery_id = g.galery_id
        LEFT JOIN posts  p ON g.post_id   = p.id
        ORDER BY f.foto_id DESC
    ";
    $list_q = mysqli_query($koneksi, $sql);
    ?>

    <table>
        <thead>
        <tr>
            <th width="70">ID Foto</th>
            <th width="100">Preview</th>
            <th>Judul Foto</th>
            <th>Post / Artikel</th>
            <th width="80">ID Galery</th>
            <th width="80">Status</th>
            <th width="120">Aksi</th>
        </tr>
        </thead>
        <tbody>
        <?php if (!$list_q || mysqli_num_rows($list_q) == 0): ?>
            <tr>
                <td colspan="7" style="text-align:center;">Belum ada foto di galeri.</td>
            </tr>
        <?php else: ?>
            <?php while ($row = mysqli_fetch_assoc($list_q)): ?>
                <tr>
                    <td style="text-align:center;"><?php echo $row['foto_id']; ?></td>
                    <td style="text-align:center;">
                        <?php if (!empty($row['file']) && is_file(__DIR__ . '/uploads/' . $row['file'])): ?>
                            <img src="uploads/<?php echo htmlspecialchars($row['file']); ?>"
                                 alt="<?php echo htmlspecialchars($row['judul_foto']); ?>"
                                 class="thumb">
                        <?php else: ?>
                            <span style="font-size:11px;color:#9ca3af;">(tidak ada gambar)</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($row['judul_foto']); ?></td>
                    <td>
                        <?php
                        if ($row['judul_post']) {
                            echo htmlspecialchars($row['judul_post']) . " <br><span style='font-size:11px;color:#6b7280;'>ID Post: " . $row['post_id'] . "</span>";
                        } else {
                            echo "<span style='font-size:12px;color:#9ca3af;'>Tidak terhubung ke post</span>";
                        }
                        ?>
                    </td>
                    <td style="text-align:center;"><?php echo $row['galery_id']; ?></td>
                    <td style="text-align:center;">
                        <?php
                        $status = strtolower((string)$row['status']);
                        if ($status === 'active') {
                            echo '<span class="badge badge-active">Active</span>';
                        } elseif ($status === '') {
                            echo '<span style="font-size:11px;color:#9ca3af;">-</span>';
                        } else {
                            echo '<span class="badge badge-other">'.htmlspecialchars($row['status']).'</span>';
                        }
                        ?>
                    </td>
                    <td style="text-align:center;">
                        <a href="data_galery.php?act=delete&id=<?php echo $row['foto_id']; ?>"
                           class="btn btn-del"
                           onclick="return confirm('Yakin ingin menghapus foto ini?');">
                            Hapus
                        </a>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>
