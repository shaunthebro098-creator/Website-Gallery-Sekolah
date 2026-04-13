<?php
require_once "koneksi.php";

// pastikan koneksi ada
if (!isset($koneksi) || !$koneksi) {
    die("Koneksi database tidak tersedia.");
}

// Ambil daftar posts untuk dropdown
$posts_q = mysqli_query($koneksi, "SELECT id, judul FROM posts ORDER BY created_at DESC");
if (!$posts_q) {
    die("Error mengambil daftar posts: " . mysqli_error($koneksi));
}

// simpan dulu ke array
$posts = [];
while ($row = mysqli_fetch_assoc($posts_q)) {
    $posts[] = $row;
}

// Proses upload saat form disubmit
if (isset($_POST['upload'])) {

    $post_id    = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    $judul_foto = mysqli_real_escape_string($koneksi, trim($_POST['judul_foto']));

    if ($post_id <= 0) {
        echo "<script>alert('Silakan pilih post/artikel terlebih dahulu.');</script>";
    } elseif ($judul_foto === '') {
        echo "<script>alert('Judul foto tidak boleh kosong.');</script>";
    } elseif (!isset($_FILES['foto']) || $_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
        echo "<script>alert('Terjadi kesalahan saat upload file.');</script>";
    } else {

        // ===== CEK / BUAT GALERI UNTUK POST INI =====
        $gq  = mysqli_query($koneksi, "SELECT galery_id FROM galery WHERE post_id = $post_id LIMIT 1");
        $gal = $gq ? mysqli_fetch_assoc($gq) : null;

        if ($gal) {
            $galery_id = $gal['galery_id'];
        } else {
            $ins_gal = mysqli_query(
                $koneksi,
                "INSERT INTO galery (post_id, position, status) VALUES ($post_id, 1, 'active')"
            );
            if (!$ins_gal) {
                echo "<script>alert('Gagal membuat galeri: " . mysqli_error($koneksi) . "');</script>";
                exit;
            }
            $galery_id = mysqli_insert_id($koneksi);
        }

        // ===== PROSES FILE UPLOAD =====
        $tmp  = $_FILES['foto']['tmp_name'];
        $name = basename($_FILES['foto']['name']);
        $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        // Validasi ekstensi
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (!in_array($ext, $allowed_ext)) {
            echo "<script>alert('Tipe file tidak diperbolehkan. Gunakan JPG/PNG/GIF/WEBP.');</script>";
            exit;
        }

        // Nama file baru unik
        $nama_baru = uniqid("foto_") . "." . $ext;

        // Pastikan folder uploads ada
        $upload_dir = __DIR__ . "/uploads/";
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        $dest = $upload_dir . $nama_baru;

        if (!move_uploaded_file($tmp, $dest)) {
            echo "<script>alert('Gagal memindahkan file ke folder uploads.');</script>";
            exit;
        }

        // ===== SIMPAN DATA KE TABEL FOTO =====
        $stmt = mysqli_prepare($koneksi, "INSERT INTO foto (galery_id, file, judul) VALUES (?, ?, ?)");
        if (!$stmt) {
            echo "<script>alert('Gagal prepare statement: " . mysqli_error($koneksi) . "');</script>";
            @unlink($dest);
            exit;
        }

        mysqli_stmt_bind_param($stmt, "iss", $galery_id, $nama_baru, $judul_foto);
        $ok = mysqli_stmt_execute($stmt);

        if ($ok) {
            echo "<script>alert('Upload foto berhasil!'); window.location='index.php';</script>";
            exit;
        } else {
            echo "<script>alert('Gagal menyimpan ke database: " . mysqli_stmt_error($stmt) . "');</script>";
            @unlink($dest);
        }

        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Foto ke Galery</title>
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
            max-width:520px;
            margin:16px auto 40px;
            background:#ffffff;
            padding:16px 18px 20px;
            border-radius:10px;
            box-shadow:0 2px 8px rgba(0,0,0,0.08);
        }
        .form-field {
            margin-bottom:12px;
        }
        .form-field label {
            display:block;
            margin-bottom:4px;
            font-size:14px;
        }
        .form-field select,
        .form-field input[type="text"],
        .form-field input[type="file"] {
            width:100%;
            padding:8px;
            font-size:14px;
            border-radius:6px;
            border:1px solid #d1d5db;
        }
        .form-actions {
            margin-top:12px;
        }
        .btn-submit {
            background:#10b981;
            color:white;
            border:none;
            padding:8px 16px;
            border-radius:6px;
            font-size:14px;
            cursor:pointer;
        }
        .btn-back {
            background:#6b7280;
            color:white;
            text-decoration:none;
            padding:8px 14px;
            border-radius:6px;
            font-size:14px;
            margin-left:6px;
        }
    </style>
</head>
<body>

<div class="top-menu">
    <a href="index.php">Dashboard</a>
    <a href="tambah_foto.php">Tambah Foto</a>
    <a href="kategori_galery.php">Kategori Galery</a>
    <a href="posts.php">Posts</a>
</div>

<h2>Tambah Foto ke Galery</h2>

<div class="container">
    <form method="POST" enctype="multipart/form-data">
        <div class="form-field">
            <label>Pilih Post / Artikel <span style="color:red;">*</span></label>
            <select name="post_id" required>
                <?php if (count($posts) == 0): ?>
                    <option value="">-- Belum ada post. Tambahkan dulu di menu Posts. --</option>
                <?php else: ?>
                    <option value="">-- Pilih Post --</option>
                    <?php foreach ($posts as $p): ?>
                        <option value="<?php echo $p['id']; ?>">
                            <?php echo htmlspecialchars($p['judul']); ?>
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
        </div>

        <div class="form-field">
            <label>Judul Foto <span style="color:red;">*</span></label>
            <input type="text" name="judul_foto" required placeholder="Misal: Upacara Bendera Hari Senin">
        </div>

        <div class="form-field">
            <label>Pilih File Foto <span style="color:red;">*</span></label>
            <input type="file" name="foto" accept="image/*" required>
        </div>

        <div class="form-actions">
            <button type="submit" name="upload" class="btn-submit">Upload Foto</button>
            <a href="index.php" class="btn-back">Kembali ke Dashboard</a>
        </div>
    </form>
</div>

</body>
</html>
