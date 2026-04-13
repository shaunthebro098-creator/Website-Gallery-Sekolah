<?php
// edit_foto.php
session_start();
require_once "koneksi.php";

// opsional: batasi hanya admin
if (empty($_SESSION['login']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    // kalau mau bebas diakses, hapus block ini
    header("Location: galery.php");
    exit;
}

if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
    header("Location: galery.php?msg=invalid_id");
    exit;
}

$id = (int)$_GET['id'];

// ambil data foto
$q = mysqli_query($koneksi, "
    SELECT f.*, g.id AS galery_id, p.judul AS post_judul
    FROM foto f
    LEFT JOIN galery g ON f.galery_id = g.id
    LEFT JOIN posts p  ON g.post_id = p.id
    WHERE f.id = $id
    LIMIT 1
");

$foto = mysqli_fetch_assoc($q);
if (!$foto) {
    header("Location: galery.php?msg=foto_not_found");
    exit;
}

$err = '';

if (isset($_POST['simpan'])) {
    $judul_baru = trim($_POST['judul']);
    $judul_baru = mysqli_real_escape_string($koneksi, $judul_baru);

    // default: pakai file lama
    $nama_file_baru = $foto['file'];

    // jika user upload file baru
    if (!empty($_FILES['file_baru']['name'])) {
        $upload_dir = __DIR__ . '/uploads/';
        $tmp_name   = $_FILES['file_baru']['tmp_name'];
        $orig_name  = basename($_FILES['file_baru']['name']);

        // ambil ekstensi
        $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif','webp'];

        if (!in_array($ext, $allowed)) {
            $err = "Tipe file tidak diperbolehkan. Gunakan jpg, jpeg, png, gif, atau webp.";
        } else {
            // bikin nama unik
            $nama_file_baru = date('YmdHis') . '_' . uniqid() . '.' . $ext;
            $dest = $upload_dir . $nama_file_baru;

            if (!move_uploaded_file($tmp_name, $dest)) {
                $err = "Gagal mengupload file baru.";
            } else {
                // hapus file lama kalau ada
                if (!empty($foto['file'])) {
                    $old_path = $upload_dir . $foto['file'];
                    if (is_file($old_path)) {
                        @unlink($old_path);
                    }
                }
            }
        }
    }

    if ($err === '') {
        // update ke database
        $stmt = mysqli_prepare($koneksi, "
            UPDATE foto
            SET judul = ?, file = ?
            WHERE id = ?
        ");
        mysqli_stmt_bind_param($stmt, "ssi", $judul_baru, $nama_file_baru, $id);
        $ok = mysqli_stmt_execute($stmt);

        if ($ok) {
            mysqli_stmt_close($stmt);
            header("Location: galery.php?msg=edit_success");
            exit;
        } else {
            $err = "Gagal update data foto: " . mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Foto Galeri</title>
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
            max-width:700px;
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
        .form-field input[type="text"],
        .form-field input[type="file"],
        .form-field textarea {
            width:100%;
            padding:8px;
            font-size:14px;
            border-radius:6px;
            border:1px solid #d1d5db;
            background:#f9fafb;
        }
        .preview-img {
            max-width:200px;
            border-radius:6px;
            margin-top:6px;
            border:1px solid #e5e7eb;
        }
        .help-text {
            font-size:12px;
            color:#6b7280;
            margin-top:2px;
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
        .btn-cancel {
            background:#6b7280;
            color:white;
            border:none;
            padding:8px 14px;
            border-radius:6px;
            font-size:14px;
            cursor:pointer;
            text-decoration:none;
            margin-left:6px;
        }
        .error {
            background:#fee2e2;
            color:#b91c1c;
            padding:8px 10px;
            border-radius:6px;
            font-size:13px;
            margin-bottom:12px;
        }
        .info-post {
            font-size:13px;
            color:#4b5563;
            margin-bottom:10px;
        }
    </style>
</head>
<body>

<div class="top-menu">
    <a href="index.php">Beranda</a>
    <a href="galery.php">Galeri</a>
</div>

<h2>Edit Foto Galeri</h2>

<div class="container">

    <?php if ($err !== ''): ?>
        <div class="error"><?= htmlspecialchars($err); ?></div>
    <?php endif; ?>

    <div class="info-post">
        ID Foto: <b><?= (int)$foto['id']; ?></b><br>
        Judul Post Terkait:
        <b><?= !empty($foto['post_judul']) ? htmlspecialchars($foto['post_judul']) : '-'; ?></b>
    </div>

    <form method="POST" enctype="multipart/form-data">
        <div class="form-field">
            <label>Judul Foto</label>
            <input type="text" name="judul" value="<?php echo htmlspecialchars($foto['judul']); ?>" required>
        </div>

        <div class="form-field">
            <label>File Foto (opsional, isi jika ingin ganti)</label>
            <input type="file" name="file_baru" accept="image/*">
            <div class="help-text">Biarkan kosong jika tidak ingin mengganti file.</div>
            <?php if (!empty($foto['file'])): ?>
                <img src="uploads/<?= htmlspecialchars($foto['file']); ?>" class="preview-img" alt="Preview">
            <?php endif; ?>
        </div>

        <div class="form-actions">
            <button type="submit" name="simpan" class="btn-submit">Simpan Perubahan</button>
            <a href="galery.php" class="btn-cancel">Batal</a>
        </div>
    </form>
</div>

</body>
</html>
