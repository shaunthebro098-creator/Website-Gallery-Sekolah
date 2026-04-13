<?php
require_once "koneksi.php";

// pastikan koneksi ada
if (!isset($koneksi) || !$koneksi) {
    die("Koneksi database tidak tersedia.");
}

// ambil aksi dari URL
$act = isset($_GET['act']) ? $_GET['act'] : 'list';

// ====== HAPUS PAGE ======
if ($act === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);

    $del = mysqli_query($koneksi, "DELETE FROM pages WHERE id = $id");
    if ($del) {
        echo "<script>alert('Halaman berhasil dihapus'); window.location='manajemen_page.php';</script>";
    } else {
        echo "<script>alert('Gagal menghapus halaman: " . mysqli_error($koneksi) . "'); window.location='manajemen_page.php';</script>";
    }
    exit;
}

// fungsi sederhana untuk membuat slug
function buat_slug($text) {
    // lowercase
    $text = strtolower($text);
    // ganti non huruf/angka dengan -
    $text = preg_replace('~[^a-z0-9]+~', '-', $text);
    // rapikan -
    $text = trim($text, '-');
    if ($text === '') {
        $text = 'page-' . time();
    }
    return $text;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Page / Halaman</title>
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
        }
        table th {
            background:#f9fafb;
        }
        a.btn {
            display:inline-block;
            padding:6px 10px;
            font-size:13px;
            text-decoration:none;
            border-radius:5px;
        }
        .btn-add {
            background:#2563eb;
            color:white;
        }
        .btn-edit {
            background:#10b981;
            color:white;
        }
        .btn-del {
            background:#ef4444;
            color:white;
        }
        .btn-back {
            background:#111827;
            color:#e5e7eb;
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
        .form-field select,
        .form-field textarea {
            width:100%;
            padding:8px;
            font-size:14px;
            border-radius:6px;
            border:1px solid #d1d5db;
        }
        .form-field textarea {
            resize:vertical;
            min-height:150px;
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
        .help-text {
            font-size:11px;
            color:#6b7280;
            margin-top:2px;
        }
    </style>
</head>
<body>

<div class="top-menu">
    <a href="index.php">Dashboard</a>
    <a href="manajemen_page.php">Manajemen Page</a>
    <a href="posts.php">Posts</a>
    <a href="kategori_galery.php">Kategori Galery</a>
    <a href="tambah_foto.php">Tambah Foto</a>
</div>

<?php
// ====== TAMBAH PAGE ======
if ($act === 'add') {

    if (isset($_POST['simpan'])) {
        $judul  = mysqli_real_escape_string($koneksi, trim($_POST['judul']));
        $slug   = mysqli_real_escape_string($koneksi, trim($_POST['slug']));
        $isi    = mysqli_real_escape_string($koneksi, trim($_POST['isi']));
        $status = mysqli_real_escape_string($koneksi, trim($_POST['status']));

        if ($judul === '') {
            echo "<script>alert('Judul halaman tidak boleh kosong');</script>";
        } else {
            if ($slug === '') {
                $slug = buat_slug($judul);
            } else {
                $slug = buat_slug($slug);
            }

            $stmt = mysqli_prepare($koneksi, "
                INSERT INTO pages (judul, slug, isi, status)
                VALUES (?, ?, ?, ?)
            ");
            if (!$stmt) {
                echo "<script>alert('Gagal prepare statement: " . mysqli_error($koneksi) . "');</script>";
            } else {
                mysqli_stmt_bind_param($stmt, "ssss", $judul, $slug, $isi, $status);
                $ok = mysqli_stmt_execute($stmt);

                if ($ok) {
                    echo "<script>alert('Halaman baru berhasil ditambahkan'); window.location='manajemen_page.php';</script>";
                    exit;
                } else {
                    echo "<script>alert('Gagal menambah halaman: " . mysqli_stmt_error($stmt) . "');</script>";
                }
                mysqli_stmt_close($stmt);
            }
        }
    }
    ?>

    <h2>Tambah Page / Halaman</h2>
    <div class="container">
        <a href="index.php" class="btn btn-back">← Kembali ke Dashboard</a>
        <form method="POST" style="margin-top:10px;">
            <div class="form-field">
                <label>Judul Halaman <span style="color:red;">*</span></label>
                <input type="text" name="judul" required placeholder="Misal: Profil Sekolah">
            </div>

            <div class="form-field">
                <label>Slug (URL) <span style="font-weight:normal;">(opsional)</span></label>
                <input type="text" name="slug" placeholder="Misal: profil-sekolah">
                <div class="help-text">Jika dikosongkan, slug akan dibuat otomatis dari judul.</div>
            </div>

            <div class="form-field">
                <label>Isi Halaman</label>
                <textarea name="isi" placeholder="Tulis konten halaman di sini..."></textarea>
            </div>

            <div class="form-field">
                <label>Status</label>
                <select name="status">
                    <option value="">-- Pilih Status --</option>
                    <option value="draft">Draft</option>
                    <option value="publish">Publish</option>
                    <option value="arsip">Arsip</option>
                </select>
            </div>

            <div class="form-actions">
                <button type="submit" name="simpan" class="btn-submit">Simpan</button>
                <a href="manajemen_page.php" class="btn-cancel">Batal</a>
            </div>
        </form>
    </div>

    <?php

// ====== EDIT PAGE ======
} elseif ($act === 'edit' && isset($_GET['id'])) {

    $id = intval($_GET['id']);
    $q  = mysqli_query($koneksi, "SELECT * FROM pages WHERE id = $id LIMIT 1");
    $data = $q ? mysqli_fetch_assoc($q) : null;

    if (!$data) {
        echo "<h2 style='text-align:center;'>Halaman tidak ditemukan.</h2>";
    } else {

        if (isset($_POST['update'])) {
            $judul  = mysqli_real_escape_string($koneksi, trim($_POST['judul']));
            $slug   = mysqli_real_escape_string($koneksi, trim($_POST['slug']));
            $isi    = mysqli_real_escape_string($koneksi, trim($_POST['isi']));
            $status = mysqli_real_escape_string($koneksi, trim($_POST['status']));

            if ($judul === '') {
                echo "<script>alert('Judul halaman tidak boleh kosong');</script>";
            } else {
                if ($slug === '') {
                    $slug = buat_slug($judul);
                } else {
                    $slug = buat_slug($slug);
                }

                $stmt = mysqli_prepare($koneksi, "
                    UPDATE pages
                    SET judul = ?, slug = ?, isi = ?, status = ?
                    WHERE id = ?
                ");
                if (!$stmt) {
                    echo "<script>alert('Gagal prepare statement: " . mysqli_error($koneksi) . "');</script>";
                } else {
                    mysqli_stmt_bind_param($stmt, "ssssi", $judul, $slug, $isi, $status, $id);
                    $ok = mysqli_stmt_execute($stmt);

                    if ($ok) {
                        echo "<script>alert('Halaman berhasil diupdate'); window.location='manajemen_page.php';</script>";
                        exit;
                    } else {
                        echo "<script>alert('Gagal update halaman: " . mysqli_stmt_error($stmt) . "');</script>";
                    }
                    mysqli_stmt_close($stmt);
                }
            }
        }
        ?>

        <h2>Edit Page / Halaman</h2>
        <div class="container">
            <a href="index.php" class="btn btn-back">← Kembali ke Dashboard</a>
            <form method="POST" style="margin-top:10px;">
                <div class="form-field">
                    <label>Judul Halaman <span style="color:red;">*</span></label>
                    <input type="text" name="judul" required
                           value="<?php echo htmlspecialchars($data['judul']); ?>">
                </div>

                <div class="form-field">
                    <label>Slug (URL) <span style="font-weight:normal;">(opsional)</span></label>
                    <input type="text" name="slug"
                           value="<?php echo htmlspecialchars($data['slug']); ?>">
                    <div class="help-text">Slug digunakan sebagai bagian dari URL halaman.</div>
                </div>

                <div class="form-field">
                    <label>Isi Halaman</label>
                    <textarea name="isi"><?php echo htmlspecialchars($data['isi']); ?></textarea>
                </div>

                <div class="form-field">
                    <label>Status</label>
                    <select name="status">
                        <option value="" <?php echo $data['status']=='' ? 'selected':''; ?>>-- Pilih Status --</option>
                        <option value="draft"   <?php echo $data['status']=='draft'   ? 'selected':''; ?>>Draft</option>
                        <option value="publish" <?php echo $data['status']=='publish' ? 'selected':''; ?>>Publish</option>
                        <option value="arsip"   <?php echo $data['status']=='arsip'   ? 'selected':''; ?>>Arsip</option>
                    </select>
                </div>

                <div class="form-actions">
                    <button type="submit" name="update" class="btn-submit">Update</button>
                    <a href="manajemen_page.php" class="btn-cancel">Batal</a>
                </div>
            </form>
        </div>

        <?php
    }

// ====== LIST SEMUA PAGE ======
} else {

    $list_q = mysqli_query($koneksi, "SELECT * FROM pages ORDER BY created_at DESC");
    ?>

    <h2>Manajemen Page / Halaman</h2>
    <div class="container">
        <div style="margin-bottom:10px;display:flex;justify-content:space-between;align-items:center;">
            <a href="index.php" class="btn btn-back">← Kembali ke Dashboard</a>
            <a href="manajemen_page.php?act=add" class="btn btn-add">+ Tambah Halaman</a>
        </div>

        <table>
            <thead>
            <tr>
                <th width="50">ID</th>
                <th>Judul</th>
                <th width="150">Slug</th>
                <th width="90">Status</th>
                <th width="160">Created At</th>
                <th width="150">Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$list_q || mysqli_num_rows($list_q) == 0): ?>
                <tr>
                    <td colspan="6" style="text-align:center;">Belum ada halaman.</td>
                </tr>
            <?php else: ?>
                <?php while ($row = mysqli_fetch_assoc($list_q)): ?>
                    <tr>
                        <td style="text-align:center;"><?php echo $row['id']; ?></td>
                        <td><?php echo htmlspecialchars($row['judul']); ?></td>
                        <td><?php echo htmlspecialchars($row['slug']); ?></td>
                        <td style="text-align:center;"><?php echo htmlspecialchars($row['status']); ?></td>
                        <td style="font-size:12px;"><?php echo $row['created_at']; ?></td>
                        <td style="text-align:center;">
                            <a href="manajemen_page.php?act=edit&id=<?php echo $row['id']; ?>"
                               class="btn btn-edit">Edit</a>
                            <a href="manajemen_page.php?act=delete&id=<?php echo $row['id']; ?>"
                               class="btn btn-del"
                               onclick="return confirm('Yakin ingin menghapus halaman ini?');">
                                Hapus
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php
}
?>

</body>
</html>
