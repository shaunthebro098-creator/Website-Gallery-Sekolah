<?php
include "koneksi.php";
// posts.php
// ambil aksi dari URL
$act = isset($_GET['act']) ? $_GET['act'] : 'list';

/* =============== AMBIL DAFTAR KATEGORI UNTUK DROPDOWN =============== */
$kategori_list = [];
$kat_q = mysqli_query($koneksi, "SELECT id, judul FROM kategori ORDER BY judul ASC");
if ($kat_q) {
    while ($row = mysqli_fetch_assoc($kat_q)) {
        $kategori_list[] = $row;
    }
}

// ====== HAPUS POST ======
if ($act === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);

    $del = mysqli_query($koneksi, "DELETE FROM posts WHERE id = $id");
    if ($del) {
        echo "<script>alert('Post berhasil dihapus'); window.location='posts.php';</script>";
    } else {
        echo "<script>alert('Gagal menghapus post: " . mysqli_error($koneksi) . "'); window.location='posts.php';</script>";
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Posts - Admin</title>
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
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

        /* Input Focus Ring */
        .input-focus:focus {
            outline: none;
            border-color: #be123c;
            box-shadow: 0 0 0 3px rgba(190, 18, 60, 0.1);
        }

        /* ================= ANIMASI ================= */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        @keyframes fadeInScale {
            from { opacity: 0; transform: scale(0.95); }
            to   { opacity: 1; transform: scale(1); }
        }

        .animate-on-scroll {
            opacity: 0;
            animation-fill-mode: forwards;
            animation-timing-function: cubic-bezier(0.25, 1, 0.5, 1);
        }
        .anim-fade-up   { animation-name: fadeInUp; }
        .anim-scale     { animation-name: fadeInScale; }
        .duration-700   { animation-duration: 0.7s; }

        /* Badge status */
        .badge-publish { background:#dcfce7; color:#15803d; border:1px solid #bbf7d0; }
        .badge-draft   { background:#fef9c3; color:#a16207; border:1px solid #fef08a; }
        .badge-arsip   { background:#f1f5f9; color:#64748b; border:1px solid #e2e8f0; }
        .badge-default { background:#f1f5f9; color:#64748b; border:1px solid #e2e8f0; }
    </style>
</head>
<body class="text-gray-800 min-h-screen flex flex-col">

<!-- NAVBAR HEADER -->
<nav class="sticky top-0 z-50 bg-white/80 backdrop-blur-md border-b border-gray-200 shadow-sm">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-gradient-to-br from-red-900 to-rose-700 rounded-lg flex items-center justify-center text-white shadow-lg">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/>
                    </svg>
                </div>
                <div>
                    <h1 class="text-lg font-bold text-gray-900 leading-tight">Manajemen Posts</h1>
                    <p class="text-xs text-gray-500">Kelola artikel dan konten sekolah</p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a href="dashboard_admin.php" class="px-3 py-2 rounded-lg text-sm font-medium text-gray-600 hover:bg-gray-100 transition">Dashboard</a>
                <a href="kategori_galery.php" class="px-3 py-2 rounded-lg text-sm font-medium text-gray-600 hover:bg-gray-100 transition">Kategori</a>
                <a href="tambah_foto.php" class="px-3 py-2 rounded-lg text-sm font-medium text-rose-700 bg-rose-50 hover:bg-rose-100 transition">Tambah Foto</a>
            </div>
        </div>
    </div>
</nav>

<main class="flex-grow max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10 w-full">

<?php
// ====== TAMBAH POST BARU ======
if ($act === 'add') {

    if (isset($_POST['simpan'])) {
        $judul       = mysqli_real_escape_string($koneksi, trim($_POST['judul']));
        $kategori_id = $_POST['kategori_id'] !== '' ? intval($_POST['kategori_id']) : null;
        $isi         = $_POST['isi'] !== '' ? mysqli_real_escape_string($koneksi, trim($_POST['isi'])) : null;
        $petugas_id  = $_POST['petugas_id'] !== '' ? intval($_POST['petugas_id']) : null;
        $status      = $_POST['status'] !== '' ? mysqli_real_escape_string($koneksi, trim($_POST['status'])) : null;

        if ($judul === '') {
            echo "<script>alert('Judul tidak boleh kosong');</script>";
        } else {
            $stmt = mysqli_prepare($koneksi, "
                INSERT INTO posts (judul, kategori_id, isi, petugas_id, status)
                VALUES (?, ?, ?, ?, ?)
            ");
            mysqli_stmt_bind_param($stmt, "sisis", $judul, $kategori_id, $isi, $petugas_id, $status);
            $ok = mysqli_stmt_execute($stmt);
            if ($ok) {
                echo "<script>alert('Post berhasil ditambahkan'); window.location='posts.php';</script>";
                exit;
            } else {
                echo "<script>alert('Gagal menambah post: " . mysqli_stmt_error($stmt) . "');</script>";
            }
            mysqli_stmt_close($stmt);
        }
    }
?>

    <section class="max-w-2xl mx-auto">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden animate-on-scroll anim-scale duration-700">
            <div class="px-6 py-5 border-b border-gray-100 bg-gray-50/50">
                <h2 class="text-xl font-bold text-gray-900">Tambah Post Baru</h2>
                <p class="text-sm text-gray-500 mt-1">Buat artikel atau konten baru untuk halaman sekolah.</p>
            </div>
            <div class="p-6">
                <form method="POST" action="posts.php?act=add">

                    <!-- Judul -->
                    <div class="mb-5">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Judul <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="judul" required
                               placeholder="Masukkan judul post..."
                               class="input-focus w-full bg-white border border-gray-300 rounded-lg px-4 py-2.5 text-gray-900 shadow-sm transition-colors placeholder-gray-400">
                    </div>

                    <!-- Kategori -->
                    <div class="mb-5">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Kategori <span class="text-gray-400 font-normal">(opsional)</span></label>
                        <select name="kategori_id"
                                class="input-focus w-full bg-white border border-gray-300 rounded-lg px-4 py-2.5 text-gray-900 shadow-sm transition-colors">
                            <option value="">-- Tanpa Kategori --</option>
                            <?php foreach ($kategori_list as $kat): ?>
                                <option value="<?php echo $kat['id']; ?>">
                                    <?php echo htmlspecialchars($kat['judul']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="text-xs text-gray-400 mt-1.5">Dipakai juga untuk Agenda &amp; Galeri (Berita, Lomba, Ujian, dll).</p>
                    </div>

                    <!-- Isi -->
                    <div class="mb-5">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Isi / Konten <span class="text-gray-400 font-normal">(opsional)</span></label>
                        <textarea name="isi" rows="6"
                                  placeholder="Tulis isi artikel di sini..."
                                  class="input-focus w-full bg-white border border-gray-300 rounded-lg px-4 py-2.5 text-gray-900 shadow-sm transition-colors placeholder-gray-400 resize-y"></textarea>
                    </div>

                    <!-- ID Petugas -->
                    <div class="mb-5">
                        <label class="block text-sm font-medium text-gray-700 mb-2">ID Petugas <span class="text-gray-400 font-normal">(opsional)</span></label>
                        <input type="number" name="petugas_id"
                               placeholder="Contoh: 1"
                               class="input-focus w-full bg-white border border-gray-300 rounded-lg px-4 py-2.5 text-gray-900 shadow-sm transition-colors placeholder-gray-400">
                        <p class="text-xs text-gray-400 mt-1.5">Bisa diisi otomatis dari session jika sudah pakai login admin.</p>
                    </div>

                    <!-- Status -->
                    <div class="mb-5">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                        <select name="status"
                                class="input-focus w-full bg-white border border-gray-300 rounded-lg px-4 py-2.5 text-gray-900 shadow-sm transition-colors">
                            <option value="">-- Pilih Status --</option>
                            <option value="draft">Draft</option>
                            <option value="publish">Publish</option>
                            <option value="arsip">Arsip</option>
                        </select>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-2">
                        <a href="posts.php" class="px-5 py-2.5 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition">
                            Batal
                        </a>
                        <button type="submit" name="simpan"
                                class="px-5 py-2.5 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-rose-800 hover:bg-rose-900 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-rose-800 transition-all transform active:scale-95">
                            Simpan Post
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>

<?php
// ====== EDIT POST ======
} elseif ($act === 'edit' && isset($_GET['id'])) {

    $id = intval($_GET['id']);
    $q  = mysqli_query($koneksi, "SELECT * FROM posts WHERE id = $id LIMIT 1");
    $data = mysqli_fetch_assoc($q);

    if (!$data) {
        echo "<div class='text-center py-10 text-gray-500 font-medium'>Post tidak ditemukan.</div>";
    } else {

        if (isset($_POST['update'])) {
            $judul       = mysqli_real_escape_string($koneksi, trim($_POST['judul']));
            $kategori_id = $_POST['kategori_id'] !== '' ? intval($_POST['kategori_id']) : null;
            $isi         = $_POST['isi'] !== '' ? mysqli_real_escape_string($koneksi, trim($_POST['isi'])) : null;
            $petugas_id  = $_POST['petugas_id'] !== '' ? intval($_POST['petugas_id']) : null;
            $status      = $_POST['status'] !== '' ? mysqli_real_escape_string($koneksi, trim($_POST['status'])) : null;

            if ($judul === '') {
                echo "<script>alert('Judul tidak boleh kosong');</script>";
            } else {
                $stmt = mysqli_prepare($koneksi, "
                    UPDATE posts
                    SET judul = ?, kategori_id = ?, isi = ?, petugas_id = ?, status = ?
                    WHERE id = ?
                ");
                mysqli_stmt_bind_param($stmt, "sisisi", $judul, $kategori_id, $isi, $petugas_id, $status, $id);
                $ok = mysqli_stmt_execute($stmt);
                if ($ok) {
                    echo "<script>alert('Post berhasil diupdate'); window.location='posts.php';</script>";
                    exit;
                } else {
                    echo "<script>alert('Gagal update post: " . mysqli_stmt_error($stmt) . "');</script>";
                }
                mysqli_stmt_close($stmt);
            }
        }
?>

    <section class="max-w-2xl mx-auto">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden animate-on-scroll anim-scale duration-700">
            <div class="px-6 py-5 border-b border-gray-100 bg-gray-50/50">
                <h2 class="text-xl font-bold text-gray-900">Edit Post</h2>
                <p class="text-sm text-gray-500 mt-1">Perbarui isi dan informasi post yang ada.</p>
            </div>
            <div class="p-6">
                <form method="POST" action="posts.php?act=edit&id=<?php echo $id; ?>">

                    <!-- Judul -->
                    <div class="mb-5">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Judul <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="judul" required
                               value="<?php echo htmlspecialchars($data['judul']); ?>"
                               class="input-focus w-full bg-white border border-gray-300 rounded-lg px-4 py-2.5 text-gray-900 shadow-sm transition-colors placeholder-gray-400">
                    </div>

                    <!-- Kategori -->
                    <div class="mb-5">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Kategori <span class="text-gray-400 font-normal">(opsional)</span></label>
                        <select name="kategori_id"
                                class="input-focus w-full bg-white border border-gray-300 rounded-lg px-4 py-2.5 text-gray-900 shadow-sm transition-colors">
                            <option value="">-- Tanpa Kategori --</option>
                            <?php foreach ($kategori_list as $kat): ?>
                                <option value="<?php echo $kat['id']; ?>"
                                    <?php echo ($data['kategori_id'] == $kat['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($kat['judul']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="text-xs text-gray-400 mt-1.5">Kategori mempengaruhi tampilan Berita, Agenda, dan Galeri di halaman depan.</p>
                    </div>

                    <!-- Isi -->
                    <div class="mb-5">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Isi / Konten <span class="text-gray-400 font-normal">(opsional)</span></label>
                        <textarea name="isi" rows="6"
                                  class="input-focus w-full bg-white border border-gray-300 rounded-lg px-4 py-2.5 text-gray-900 shadow-sm transition-colors placeholder-gray-400 resize-y"><?php echo htmlspecialchars($data['isi']); ?></textarea>
                    </div>

                    <!-- ID Petugas -->
                    <div class="mb-5">
                        <label class="block text-sm font-medium text-gray-700 mb-2">ID Petugas <span class="text-gray-400 font-normal">(opsional)</span></label>
                        <input type="number" name="petugas_id"
                               value="<?php echo htmlspecialchars($data['petugas_id']); ?>"
                               class="input-focus w-full bg-white border border-gray-300 rounded-lg px-4 py-2.5 text-gray-900 shadow-sm transition-colors placeholder-gray-400">
                    </div>

                    <!-- Status -->
                    <div class="mb-5">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                        <select name="status"
                                class="input-focus w-full bg-white border border-gray-300 rounded-lg px-4 py-2.5 text-gray-900 shadow-sm transition-colors">
                            <option value=""    <?php echo $data['status']==''        ? 'selected':''; ?>>-- Pilih Status --</option>
                            <option value="draft"   <?php echo $data['status']=='draft'   ? 'selected':''; ?>>Draft</option>
                            <option value="publish" <?php echo $data['status']=='publish' ? 'selected':''; ?>>Publish</option>
                            <option value="arsip"   <?php echo $data['status']=='arsip'   ? 'selected':''; ?>>Arsip</option>
                        </select>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-2">
                        <a href="posts.php" class="px-5 py-2.5 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition">
                            Batal
                        </a>
                        <button type="submit" name="update"
                                class="px-5 py-2.5 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-rose-800 hover:bg-rose-900 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-rose-800 transition-all transform active:scale-95">
                            Update Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>

<?php
    }

// ====== LIST SEMUA POST ======
} else {

    $list_q = mysqli_query($koneksi, "
        SELECT p.*, k.judul AS kategori_nama
        FROM posts p
        LEFT JOIN kategori k ON p.kategori_id = k.id
        ORDER BY p.created_at DESC
    ");
?>

    <section class="animate-on-scroll anim-fade-up duration-700">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">

            <!-- Header tabel -->
            <div class="px-6 py-5 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Daftar Posts</h2>
                    <p class="text-sm text-gray-500 mt-1">Kelola seluruh artikel dan konten halaman sekolah.</p>
                </div>
                <a href="posts.php?act=add"
                   class="inline-flex items-center justify-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-rose-800 hover:bg-rose-900 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-rose-800 transition transform hover:-translate-y-0.5">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Tambah Post Baru
                </a>
            </div>

            <!-- Tabel -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider w-14">ID</th>
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Judul</th>
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider w-40">Kategori</th>
                            <th class="px-5 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider w-24">Status</th>
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider w-40">Dibuat</th>
                            <th class="px-5 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider w-32">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (!$list_q || mysqli_num_rows($list_q) == 0): ?>
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-gray-400">
                                    <svg class="mx-auto h-12 w-12 text-gray-300 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/>
                                    </svg>
                                    <p>Belum ada post.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $index = 0; while ($row = mysqli_fetch_assoc($list_q)): ?>
                                <tr class="hover:bg-gray-50 transition-colors animate-on-scroll anim-fade-up duration-700"
                                    style="animation-delay: <?= (100 + ($index * 50)) ?>ms;">

                                    <!-- ID -->
                                    <td class="px-5 py-4 whitespace-nowrap text-sm font-mono text-gray-400">
                                        #<?= $row['id'] ?>
                                    </td>

                                    <!-- Judul -->
                                    <td class="px-5 py-4 text-sm text-gray-900 font-semibold max-w-xs">
                                        <div class="flex items-center gap-3">
                                            <div class="h-8 w-8 rounded-full bg-rose-100 text-rose-700 flex items-center justify-center font-bold text-xs border border-rose-200 flex-shrink-0">
                                                <?= strtoupper(substr($row['judul'], 0, 1)) ?>
                                            </div>
                                            <span class="truncate"><?= htmlspecialchars($row['judul']) ?></span>
                                        </div>
                                    </td>

                                    <!-- Kategori -->
                                    <td class="px-5 py-4 whitespace-nowrap text-sm text-gray-600">
                                        <?php if (!empty($row['kategori_nama'])): ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-indigo-50 text-indigo-700 border border-indigo-100">
                                                <?= htmlspecialchars($row['kategori_nama']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-gray-400">—</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Status -->
                                    <td class="px-5 py-4 whitespace-nowrap text-center">
                                        <?php
                                        $s = $row['status'];
                                        $cls = match($s) {
                                            'publish' => 'badge-publish',
                                            'draft'   => 'badge-draft',
                                            'arsip'   => 'badge-arsip',
                                            default   => 'badge-default',
                                        };
                                        ?>
                                        <span class="<?= $cls ?> inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold capitalize">
                                            <?= htmlspecialchars($s ?: '—') ?>
                                        </span>
                                    </td>

                                    <!-- Dibuat -->
                                    <td class="px-5 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?= $row['created_at'] ?>
                                    </td>

                                    <!-- Aksi -->
                                    <td class="px-5 py-4 whitespace-nowrap text-center text-sm font-medium">
                                        <div class="flex items-center justify-center gap-2">
                                            <a href="posts.php?act=edit&id=<?= $row['id'] ?>"
                                               class="text-indigo-600 hover:text-indigo-900 bg-indigo-50 hover:bg-indigo-100 px-3 py-1.5 rounded-md transition flex items-center gap-1">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                          d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                                Edit
                                            </a>
                                            <a href="posts.php?act=delete&id=<?= $row['id'] ?>"
                                               class="text-rose-600 hover:text-rose-900 bg-rose-50 hover:bg-rose-100 px-3 py-1.5 rounded-md transition flex items-center gap-1"
                                               onclick="return confirm('Yakin ingin menghapus post ini?');">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                          d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                                Hapus
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php $index++; endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

<?php
}
?>

</main>

<!-- SCRIPT OBSERVER ANIMATION -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const observer = new IntersectionObserver(function (entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.animationPlayState = 'running';
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1, rootMargin: '0px 0px -20px 0px' });

    document.querySelectorAll('.animate-on-scroll').forEach(el => observer.observe(el));
});
</script>

</body>
</html>