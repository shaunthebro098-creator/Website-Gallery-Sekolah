<?php
// data_foto_galery.php
// Manajemen Galeri + Thumbnail Foto Inline
// Versi: support status "slider" untuk homepage slider + Animasi Kedatangan

session_start();
require_once 'koneksi.php';

// Pastikan koneksi ada
if (!isset($koneksi) || !$koneksi) {
    die("Koneksi database tidak tersedia.");
}

// Hanya admin yang boleh akses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

 $nama_admin = $_SESSION['username'] ?? 'Administrator';

function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

// ====== SESUAIKAN PATH FOTO DI SINI ======
 $FOTO_BASE_URL  = "uploads/"; // contoh: "uploads/", "assets/foto/", "upload/foto/"
 $FOTO_BASE_DISK = __DIR__ . "/" . $FOTO_BASE_URL;

// Ambil aksi
 $act = $_GET['act'] ?? 'list';

/* =========================================================
   HAPUS FOTO (INLINE)
   URL: data_foto_galery.php?hapus_foto=IDFOTO
   ========================================================= */
if (isset($_GET['hapus_foto'])) {
    $foto_id = (int)$_GET['hapus_foto'];

    if ($foto_id > 0) {
        // ambil nama file dulu
        $q = mysqli_query($koneksi, "SELECT id, file FROM foto WHERE id = $foto_id LIMIT 1");
        $row = $q ? mysqli_fetch_assoc($q) : null;

        if ($row) {
            // hapus dari DB
            mysqli_query($koneksi, "DELETE FROM foto WHERE id = $foto_id");

            // hapus file fisik jika ada (opsional)
            $file_path = $FOTO_BASE_DISK . ($row['file'] ?? '');
            if (!empty($row['file']) && is_file($file_path)) {
                @unlink($file_path);
            }
        }
    }

    header("Location: data_foto_galery.php");
    exit;
}

/* =========================================================
   AMBIL LIST POSTS untuk dropdown
   ========================================================= */
 $posts_list = [];
 $q_posts = mysqli_query(
    $koneksi,
    "SELECT id, judul 
     FROM posts 
     ORDER BY created_at DESC"
);
if ($q_posts) {
    while ($row = mysqli_fetch_assoc($q_posts)) {
        $posts_list[] = $row;
    }
}

/* =========================================================
   CREATE GALERI
   ========================================================= */
if ($act === 'create' && isset($_POST['simpan'])) {
    $post_id  = ($_POST['post_id'] ?? '') !== '' ? (int)$_POST['post_id'] : 0;
    $position = ($_POST['position'] ?? '') !== '' ? (int)$_POST['position'] : null;
    $status   = trim($_POST['status'] ?? 'active');

    if ($post_id <= 0) {
        echo "<script>alert('Judul Post wajib dipilih.'); window.location='data_foto_galery.php?act=create';</script>";
        exit;
    }

    // opsional: 1 post = 1 galeri
    $cek = mysqli_query($koneksi, "SELECT id FROM galery WHERE post_id = $post_id LIMIT 1");
    if ($cek && mysqli_num_rows($cek) > 0) {
        echo "<script>alert('Galeri untuk post ini sudah ada.'); window.location='data_foto_galery.php';</script>";
        exit;
    }

    // whitelist status
    $allowed_status = ['active', 'slider', 'draft', 'hidden'];
    if (!in_array(strtolower($status), $allowed_status, true)) {
        $status = 'active';
    }

    $status_sql = mysqli_real_escape_string($koneksi, $status);

    $sql = "INSERT INTO galery (post_id, position, status) VALUES ($post_id, ";
    $sql .= ($position === null) ? "NULL" : $position;
    $sql .= ", '$status_sql')";

    $ok = mysqli_query($koneksi, $sql);

    if ($ok) {
        echo "<script>alert('Galeri berhasil ditambahkan'); window.location='data_foto_galery.php';</script>";
    } else {
        echo "<script>alert('Gagal menambahkan galeri: " . e(mysqli_error($koneksi)) . "'); window.location='data_foto_galery.php?act=create';</script>";
    }
    exit;
}

/* =========================================================
   UPDATE GALERI
   ========================================================= */
if ($act === 'edit' && isset($_POST['update'])) {
    $id       = (int)($_POST['id'] ?? 0);
    $post_id  = ($_POST['post_id'] ?? '') !== '' ? (int)$_POST['post_id'] : 0;
    $position = ($_POST['position'] ?? '') !== '' ? (int)$_POST['position'] : null;
    $status   = trim($_POST['status'] ?? 'active');

    if ($id <= 0 || $post_id <= 0) {
        echo "<script>alert('Data tidak valid.'); window.location='data_foto_galery.php';</script>";
        exit;
    }

    // cegah post dipakai galeri lain
    $cek = mysqli_query($koneksi, "SELECT id FROM galery WHERE post_id = $post_id AND id <> $id LIMIT 1");
    if ($cek && mysqli_num_rows($cek) > 0) {
        echo "<script>alert('Post ini sudah dipakai galeri lain.'); window.location='data_foto_galery.php?act=edit&id=$id';</script>";
        exit;
    }

    // whitelist status
    $allowed_status = ['active', 'slider', 'draft', 'hidden'];
    if (!in_array(strtolower($status), $allowed_status, true)) {
        $status = 'active';
    }

    $status_sql = mysqli_real_escape_string($koneksi, $status);

    $sql = "UPDATE galery SET 
                post_id = $post_id,
                position = " . (($position === null) ? "NULL" : $position) . ",
                status = '$status_sql'
            WHERE id = $id";

    $ok = mysqli_query($koneksi, $sql);

    if ($ok) {
        echo "<script>alert('Galeri berhasil diupdate'); window.location='data_foto_galery.php';</script>";
    } else {
        echo "<script>alert('Gagal update galeri: " . e(mysqli_error($koneksi)) . "'); window.location='data_foto_galery.php?act=edit&id=$id';</script>";
    }
    exit;
}

/* =========================================================
   DELETE GALERI
   ========================================================= */
if ($act === 'delete' && isset($_GET['id'])) {
    $hapus_id = (int)$_GET['id'];

    if ($hapus_id > 0) {
        // kalau FK foto ON DELETE CASCADE, data foto ikut terhapus
        mysqli_query($koneksi, "DELETE FROM galery WHERE id = $hapus_id");
    }

    echo "<script>alert('Galeri berhasil dihapus'); window.location='data_foto_galery.php';</script>";
    exit;
}

/* =========================================================
   AMBIL DATA GALERI UNTUK EDIT
   ========================================================= */
 $edit_row = null;
if ($act === 'edit' && isset($_GET['id'])) {
    $edit_id = (int)$_GET['id'];

    $q_edit = mysqli_query(
        $koneksi,
        "SELECT g.*, p.judul AS judul_post
         FROM galery g
         LEFT JOIN posts p ON p.id = g.post_id
         WHERE g.id = $edit_id
         LIMIT 1"
    );

    if ($q_edit && mysqli_num_rows($q_edit) === 1) {
        $edit_row = mysqli_fetch_assoc($q_edit);
    } else {
        echo "<script>alert('Data galeri tidak ditemukan.'); window.location='data_foto_galery.php';</script>";
        exit;
    }
}

/* =========================================================
   LIST GALERI
   ========================================================= */
 $galeri = [];
 $q_gal = mysqli_query(
    $koneksi,
    "SELECT 
        g.*,
        p.judul AS judul_post
     FROM galery g
     LEFT JOIN posts p ON p.id = g.post_id
     ORDER BY 
        CASE WHEN g.position IS NULL THEN 999999 ELSE g.position END ASC,
        g.id DESC"
);

if ($q_gal) {
    while ($row = mysqli_fetch_assoc($q_gal)) {
        $galeri[] = $row;
    }
}

/* =========================================================
   AMBIL FOTO UNTUK SEMUA GALERI (GROUPING)
   ========================================================= */
 $foto_by_galeri = [];

if (!empty($galeri)) {
    $ids = array_map(fn($g) => (int)$g['id'], $galeri);
    $in  = implode(',', $ids);

    $q_foto = mysqli_query(
        $koneksi,
        "SELECT id, galery_id, file, judul
         FROM foto
         WHERE galery_id IN ($in)
         ORDER BY id ASC"
    );

    if ($q_foto) {
        while ($f = mysqli_fetch_assoc($q_foto)) {
            $gid = (int)$f['galery_id'];
            if (!isset($foto_by_galeri[$gid])) $foto_by_galeri[$gid] = [];
            $foto_by_galeri[$gid][] = $f;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Foto & Galeri - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

        /* Input Focus Ring */
        .input-focus:focus {
            outline: none;
            border-color: #be123c; /* Rose-700 */
            box-shadow: 0 0 0 3px rgba(190, 18, 60, 0.1);
        }

        /* ================= ANIMASI KEDATANGAN ================= */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes fadeInLeft {
            from { opacity: 0; transform: translateX(-20px); }
            to { opacity: 1; transform: translateX(0); }
        }

        /* Class untuk elemen yang akan dianimasikan */
        .animate-on-scroll {
            opacity: 0; /* Awalnya tersembunyi */
            animation-fill-mode: forwards;
            animation-timing-function: cubic-bezier(0.25, 1, 0.5, 1); /* Easing halus */
        }

        .anim-fade-up { animation-name: fadeInUp; }
        .anim-fade-left { animation-name: fadeInLeft; }

        /* Durasi Animasi */
        .duration-700 { animation-duration: 0.7s; }
        .duration-1000 { animation-duration: 1.0s; }

        /* Delays (Penundaan) */
        .delay-100 { animation-delay: 0.1s; }
        .delay-200 { animation-delay: 0.2s; }
        .delay-300 { animation-delay: 0.3s; }

        /* Animasi Thumbnail Hover */
        .thumb-container:hover .delete-btn {
            opacity: 1;
            transform: scale(1);
        }
        .delete-btn {
            opacity: 0;
            transform: scale(0.8);
            transition: all 0.2s ease;
        }
    </style>
</head>

<body class="text-gray-800 min-h-screen flex flex-col">

<!-- NAVBAR HEADER -->
<nav class="sticky top-0 z-50 bg-white/80 backdrop-blur-md border-b border-gray-200 shadow-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-gradient-to-br from-red-900 to-rose-700 rounded-lg flex items-center justify-center text-white shadow-lg">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                </div>
                <div>
                    <h1 class="text-lg font-bold text-gray-900 leading-tight">Manajemen Galeri</h1>
                    <p class="text-xs text-gray-500">Kelola album dan foto dokumentasi</p>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <div class="hidden md:flex flex-col items-end text-right">
                    <span class="text-sm font-semibold text-gray-900"><?= e($nama_admin) ?></span>
                    <span class="text-xs text-rose-700 font-medium">Administrator</span>
                </div>
                
                <div class="h-8 w-px bg-gray-300 mx-2"></div>

                <div class="flex gap-2">
                    <a href="dashboard_admin.php" class="px-3 py-2 rounded-lg text-sm font-medium text-gray-600 hover:bg-gray-100 transition">Dashboard</a>
                    <a href="index.php" target="_blank" class="px-3 py-2 rounded-lg text-sm font-medium text-rose-700 bg-rose-50 hover:bg-rose-100 transition">Lihat Web</a>
                    <a href="logout.php" class="px-3 py-2 rounded-lg text-sm font-medium text-white bg-rose-800 hover:bg-rose-900 shadow-md transition">Logout</a>
                </div>
            </div>
        </div>
    </div>
</nav>

<main class="flex-grow max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full">

    <!-- INFO / FORM CARD -->
    <section class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden mb-8 animate-on-scroll anim-fade-up duration-700">
        <div class="px-6 py-5 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold text-gray-900">
                    <?php
                        if ($act === 'create') echo 'Tambah Album Galeri Baru';
                        elseif ($act === 'edit') echo 'Edit Konfigurasi Album';
                        else echo 'Daftar Album Galeri';
                    ?>
                </h2>
                <?php if ($act === 'list'): ?>
                    <p class="text-sm text-gray-500 mt-1">Kelola album berdasarkan postingan berita atau agenda.</p>
                <?php endif; ?>
            </div>
            
            <?php if ($act === 'list'): ?>
                <a href="data_foto_galery.php?act=create" class="inline-flex items-center justify-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-rose-800 hover:bg-rose-900 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-rose-800 transition transform hover:-translate-y-0.5">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Tambah Galeri
                </a>
            <?php else: ?>
                <a href="data_foto_galery.php" class="text-sm text-gray-500 hover:text-rose-700 font-medium flex items-center gap-1 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    Kembali ke Daftar
                </a>
            <?php endif; ?>
        </div>

        <div class="p-6 bg-gray-50/50">
            <!-- FORM CREATE / EDIT -->
            <?php if ($act === 'create' || ($act === 'edit' && $edit_row)): ?>
                <form method="POST" class="grid grid-cols-1 md:grid-cols-12 gap-6">
                    <?php if ($act === 'edit'): ?>
                        <input type="hidden" name="id" value="<?= (int)$edit_row['id'] ?>">
                    <?php endif; ?>

                    <!-- Dropdown Post -->
                    <div class="md:col-span-5">
                        <label for="post_id" class="block text-sm font-medium text-gray-700 mb-1">Judul Post / Berita</label>
                        <select id="post_id" name="post_id" required class="input-focus w-full bg-white border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-900 shadow-sm transition-colors">
                            <option value="">-- Pilih Judul Post --</option>
                            <?php foreach ($posts_list as $p): ?>
                                <option value="<?= (int)$p['id'] ?>" 
                                    <?= (($act === 'edit' && (int)$edit_row['post_id'] === (int)$p['id'])) ? 'selected' : '' ?>>
                                    <?= e($p['judul']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="text-xs text-gray-500 mt-1">Post ini akan menjadi judul album.</p>
                    </div>

                    <!-- Position -->
                    <div class="md:col-span-3">
                        <label for="position" class="block text-sm font-medium text-gray-700 mb-1">Posisi Urutan</label>
                        <input type="number" id="position" name="position"
                               class="input-focus w-full bg-white border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-900 shadow-sm placeholder-gray-400"
                               placeholder="Opsional"
                               value="<?= ($act === 'edit') ? e($edit_row['position']) : '' ?>">
                        <p class="text-xs text-gray-500 mt-1">Angka kecil = urutan atas.</p>
                    </div>

                    <!-- Status -->
                    <div class="md:col-span-4">
                        <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Status Tampilan</label>
                        <select id="status" name="status" class="input-focus w-full bg-white border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-900 shadow-sm appearance-none">
                            <option value="active" <?= (($act === 'edit' && strtolower($edit_row['status']) === 'active') || $act === 'create') ? 'selected' : '' ?>>Active (Tampil di Galeri)</option>
                            <option value="slider" <?= ($act === 'edit' && strtolower($edit_row['status']) === 'slider') ? 'selected' : '' ?>>Slider (Tampil di Homepage)</option>
                            <option value="draft" <?= ($act === 'edit' && strtolower($edit_row['status']) === 'draft') ? 'selected' : '' ?>>Draft (Disembunyikan)</option>
                            <option value="hidden" <?= ($act === 'edit' && strtolower($edit_row['status']) === 'hidden') ? 'selected' : '' ?>>Hidden (Arsip)</option>
                        </select>
                        <p class="text-xs text-gray-500 mt-1">Pilih 'slider' untuk tampil di beranda.</p>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="md:col-span-12 flex items-center justify-end gap-3 pt-2 border-t border-gray-200 mt-2">
                        <button type="submit" name="<?= $act === 'create' ? 'simpan' : 'update' ?>"
                                class="inline-flex items-center px-6 py-2.5 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-rose-800 hover:bg-rose-900 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-rose-800 transition-all transform active:scale-95">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path></svg>
                            <?= $act === 'create' ? 'Buat Album' : 'Simpan Perubahan' ?>
                        </button>
                        <a href="data_foto_galery.php" class="px-6 py-2.5 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 text-center transition">
                            Batal
                        </a>
                    </div>
                </form>
            <?php endif; ?>
            
            <?php if ($act === 'list'): ?>
                <div class="bg-blue-50 border border-blue-100 rounded-lg p-4 flex items-start gap-3">
                    <svg class="w-5 h-5 text-blue-600 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <div class="text-sm text-blue-800">
                        <span class="font-semibold">Tips Cepat:</span> Gunakan tombol <strong>"+ Tambah Foto"</strong> di dalam setiap baris tabel untuk mengunggah gambar ke album tersebut. Gunakan status <strong>"slider"</strong> agar muncul di halaman depan.
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- DATA TABLE -->
    <?php if ($act === 'list'): ?>
    <section class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden animate-on-scroll anim-fade-up duration-1000 delay-100">
        <div class="px-6 py-5 border-b border-gray-100 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-900">Album & Foto</h3>
            <div class="bg-gray-100 text-gray-600 text-xs font-semibold px-3 py-1 rounded-full">
                <?= count($galeri) ?> Album
            </div>
        </div>
        
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Info Album</th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Posisi & Status</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Koleksi Foto</th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (empty($galeri)): ?>
                        <tr>
                            <td colspan="4" class="px-6 py-10 text-center text-gray-400">
                                <svg class="mx-auto h-12 w-12 text-gray-300 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                <p>Belum ada data galeri.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($galeri as $g):
                            $gid = (int)$g['id'];
                            $status = strtolower(trim((string)$g['status']));
                            $foto_list = $foto_by_galeri[$gid] ?? [];
                        ?>
                        <tr class="hover:bg-gray-50 transition-colors animate-on-scroll anim-fade-left duration-700" style="animation-delay: <?= (100 + (array_search($g, $galeri) * 50)) ?>ms;">
                            <!-- Kolom Info -->
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-10 w-10">
                                        <div class="h-10 w-10 rounded-lg bg-rose-100 flex items-center justify-center text-rose-800 font-bold text-xs border border-rose-200">
                                            <?= substr(e($g['judul_post']), 0, 2) ?>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-bold text-gray-900"><?= e($g['judul_post'] ?: '(Tanpa Judul)') ?></div>
                                        <div class="text-xs text-gray-500">ID: <?= $gid ?> &bull; Post ID: <?= (int)$g['post_id'] ?></div>
                                    </div>
                                </div>
                            </td>

                            <!-- Kolom Status -->
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <div class="mb-1">
                                    <?php if ($status === 'active'): ?>
                                        <span class="px-2.5 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800 border border-green-200">
                                            Active
                                        </span>
                                    <?php elseif ($status === 'slider'): ?>
                                        <span class="px-2.5 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full bg-cyan-100 text-cyan-800 border border-cyan-200 shadow-sm shadow-cyan-200">
                                            Slider
                                        </span>
                                    <?php elseif ($status === 'draft'): ?>
                                        <span class="px-2.5 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800 border border-yellow-200">
                                            Draft
                                        </span>
                                    <?php else: ?>
                                        <span class="px-2.5 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-600 border border-gray-200">
                                            Hidden
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-xs text-gray-400 font-mono">Pos: <?= e($g['position'] ?? '-') ?></div>
                            </td>

                            <!-- Kolom Foto Grid -->
                            <td class="px-6 py-4">
                                <div class="flex flex-wrap gap-2">
                                    <?php if (empty($foto_list)): ?>
                                        <div class="text-xs text-gray-400 italic py-2">Kosong</div>
                                    <?php else: ?>
                                        <?php foreach ($foto_list as $f): ?>
                                            <div class="thumb-container relative group w-12 h-12">
                                                <img src="<?= e($FOTO_BASE_URL . $f['file']) ?>" 
                                                     alt="thumb" 
                                                     class="w-full h-full object-cover rounded-md border border-gray-200 shadow-sm">
                                                <a href="data_foto_galery.php?hapus_foto=<?= (int)$f['id'] ?>" 
                                                   onclick="return confirm('Hapus foto ini?')"
                                                   class="delete-btn absolute -top-1.5 -right-1.5 w-5 h-5 bg-rose-600 text-white rounded-full flex items-center justify-center shadow-md hover:bg-rose-700 cursor-pointer z-10"
                                                   title="Hapus Foto">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                                </a>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                                <a href="tambah_foto.php?galery_id=<?= $gid ?>" 
                                   class="inline-flex items-center mt-2 text-xs font-medium text-rose-700 hover:text-rose-900 transition">
                                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                                    Tambah Foto
                                </a>
                            </td>

                            <!-- Kolom Aksi -->
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                <div class="flex flex-col gap-2 items-center justify-center">
                                    <a href="data_foto_galery.php?act=edit&id=<?= $gid ?>" 
                                       class="text-indigo-600 hover:text-indigo-900 flex items-center gap-1 transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                        Edit
                                    </a>
                                    <a href="data_foto_galery.php?act=delete&id=<?= $gid ?>" 
                                       class="text-rose-600 hover:text-rose-900 flex items-center gap-1 transition"
                                       onclick="return confirm('Yakin ingin menghapus album ini beserta isinya?')">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        Hapus
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
    <?php endif; ?>

</main>

<!-- SCRIPT OBSERVER ANIMATION -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -20px 0px'
    };

    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                // Tambahkan class untuk memicu animasi (jika belum dianimasikan)
                // Karena kita menggunakan CSS animation dengan 'forwards', sekali jalan tidak perlu diulang.
                // Namun kita pastikan style playState tidak tersendat.
                entry.target.style.animationPlayState = 'running';
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);

    // Observe semua elemen dengan class animate-on-scroll
    const animatedElements = document.querySelectorAll('.animate-on-scroll');
    animatedElements.forEach(el => observer.observe(el));
});
</script>

</body>
</html>