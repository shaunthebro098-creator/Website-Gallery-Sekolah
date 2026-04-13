<?php
// posts_manage.php
session_start();
require_once "koneksi.php";

// 1. CEK KONEKSI
if (!isset($koneksi) || !$koneksi) {
    die("Koneksi database gagal. Periksa file koneksi.php");
}

// 2. CEK AKSES ADMIN
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// 3. VARIABEL UMUM
 $nama_admin = isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin';
 $petugas_id = isset($_SESSION['petugas_id']) ? (int)$_SESSION['petugas_id'] : 0;
if ($petugas_id === 0) $petugas_id = 1; // Fallback ID

// Helper XSS Protection
function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

// Ambil parameter aksi
 $act = isset($_GET['act']) ? $_GET['act'] : 'list';

// 4. AMBIL DATA KATEGORI
 $kategori_list = [];
 $sql_kat = "SELECT id, judul FROM kategori ORDER BY judul ASC";
 $query_kat = mysqli_query($koneksi, $sql_kat);
if ($query_kat) {
    while ($kat = mysqli_fetch_assoc($query_kat)) {
        $kategori_list[] = $kat;
    }
}

// ==========================================
// 5. HANDLE PROSES SIMPAN (CREATE)
// ==========================================
if ($act === 'create' && isset($_POST['simpan'])) {
    $judul       = trim($_POST['judul'] ?? '');
    $kategori_id = trim($_POST['kategori_id'] ?? '');
    $isi         = trim($_POST['isi'] ?? '');
    $status      = trim($_POST['status'] ?? 'draft');

    // Validasi status hanya boleh draft atau publish
    if (!in_array($status, ['draft', 'publish'])) {
        $status = 'draft';
    }

    if (empty($judul)) {
        echo "<script>alert('Judul wajib diisi!'); window.history.back();</script>";
        exit;
    }

    // Sanitasi Input
    $judul_safe   = mysqli_real_escape_string($koneksi, $judul);
    $isi_safe     = mysqli_real_escape_string($koneksi, $isi);
    $status_safe  = mysqli_real_escape_string($koneksi, $status);
    
    // Logika Kategori
    if (!empty($kategori_id) && is_numeric($kategori_id)) {
        $kat_value = (int)$kategori_id;
    } else {
        $kat_value = "NULL"; 
    }

    // Query Manual
    $sql = "INSERT INTO posts (judul, kategori_id, isi, petugas_id, status, created_at) 
            VALUES ('$judul_safe', $kat_value, '$isi_safe', $petugas_id, '$status_safe', NOW())";
    
    $execute = mysqli_query($koneksi, $sql);

    if ($execute) {
        $pesan = ($status_safe === 'draft') ? 'Post disimpan sebagai Draft.' : 'Post berhasil dipublish!';
        echo "<script>alert('Berhasil! $pesan'); window.location='posts_manage.php';</script>";
    } else {
        echo "<script>alert('Gagal menyimpan: " . mysqli_error($koneksi) . "'); window.history.back();</script>";
    }
    exit;
}

// ==========================================
// 6. HANDLE PROSES UPDATE (EDIT)
// ==========================================
if ($act === 'edit' && isset($_GET['id']) && isset($_POST['update'])) {
    $id          = (int)$_GET['id'];
    $judul       = trim($_POST['judul'] ?? '');
    $kategori_id = trim($_POST['kategori_id'] ?? '');
    $isi         = trim($_POST['isi'] ?? '');
    $status      = trim($_POST['status'] ?? 'draft');

    // Validasi status hanya boleh draft atau publish
    if (!in_array($status, ['draft', 'publish'])) {
        $status = 'draft';
    }

    if (empty($judul)) {
        echo "<script>alert('Judul wajib diisi!'); window.history.back();</script>";
        exit;
    }

    // Sanitasi
    $judul_safe   = mysqli_real_escape_string($koneksi, $judul);
    $isi_safe     = mysqli_real_escape_string($koneksi, $isi);
    $status_safe  = mysqli_real_escape_string($koneksi, $status);

    // Logika Kategori
    if (!empty($kategori_id) && is_numeric($kategori_id)) {
        $kat_value = (int)$kategori_id;
    } else {
        $kat_value = "NULL";
    }

    $sql = "UPDATE posts SET judul='$judul_safe', kategori_id=$kat_value, isi='$isi_safe', status='$status_safe' WHERE id=$id";
    
    $execute = mysqli_query($koneksi, $sql);

    if ($execute) {
        $pesan = ($status_safe === 'draft') ? 'Post disimpan sebagai Draft.' : 'Post berhasil dipublish!';
        echo "<script>alert('Berhasil! $pesan'); window.location='posts_manage.php';</script>";
    } else {
        echo "<script>alert('Gagal update: " . mysqli_error($koneksi) . "'); window.history.back();</script>";
    }
    exit;
}

// ==========================================
// HANDLE TOGGLE STATUS (DRAFT <-> PUBLISH)  [BARU]
// ==========================================
if ($act === 'toggle_status' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];

    // Ambil status saat ini
    $sql_cek = "SELECT status FROM posts WHERE id=$id";
    $q_cek   = mysqli_query($koneksi, $sql_cek);

    if ($q_cek && mysqli_num_rows($q_cek) > 0) {
        $row_cek       = mysqli_fetch_assoc($q_cek);
        $status_lama   = $row_cek['status'];
        $status_baru   = ($status_lama === 'publish') ? 'draft' : 'publish';
        $pesan_status  = ($status_baru === 'publish') ? 'dipublish' : 'dijadikan Draft';

        $sql_toggle = "UPDATE posts SET status='$status_baru' WHERE id=$id";
        if (mysqli_query($koneksi, $sql_toggle)) {
            echo "<script>alert('Berhasil! Post telah $pesan_status.'); window.location='posts_manage.php';</script>";
        } else {
            echo "<script>alert('Gagal mengubah status.'); window.location='posts_manage.php';</script>";
        }
    } else {
        echo "<script>alert('Post tidak ditemukan.'); window.location='posts_manage.php';</script>";
    }
    exit;
}

// ==========================================
// 7. HANDLE PROSES HAPUS (DELETE)
// ==========================================
if ($act === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $sql = "DELETE FROM posts WHERE id=$id";
    
    if (mysqli_query($koneksi, $sql)) {
        echo "<script>alert('Post berhasil dihapus.'); window.location='posts_manage.php';</script>";
    } else {
        echo "<script>alert('Gagal menghapus data.'); window.location='posts_manage.php';</script>";
    }
    exit;
}

// ==========================================
// 8. AMBIL DATA UNTUK EDIT
// ==========================================
 $data_edit = null;
if ($act === 'edit' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $sql = "SELECT * FROM posts WHERE id=$id";
    $query = mysqli_query($koneksi, $sql);
    
    if ($query && mysqli_num_rows($query) > 0) {
        $data_edit = mysqli_fetch_assoc($query);
    } else {
        echo "<script>alert('Data post tidak ditemukan!'); window.location='posts_manage.php';</script>";
        exit;
    }
}

// ==========================================
// 9. AMBIL DATA LIST (VIEW)  — TAMPILKAN SEMUA STATUS
// ==========================================
 $list_post        = [];
 $total_publish    = 0;   // [BARU] Counter publish
 $total_draft      = 0;   // [BARU] Counter draft

// Filter status dari GET (opsional)  [BARU]
$filter_status = isset($_GET['filter_status']) ? $_GET['filter_status'] : 'all';
$where_status  = '';
if ($filter_status === 'publish') {
    $where_status = "WHERE p.status = 'publish'";
} elseif ($filter_status === 'draft') {
    $where_status = "WHERE p.status = 'draft'";
}

if ($act === 'list') {
    // Hitung total per status  [BARU]
    $q_count = mysqli_query($koneksi, "SELECT status, COUNT(*) as total FROM posts GROUP BY status");
    if ($q_count) {
        while ($rc = mysqli_fetch_assoc($q_count)) {
            if ($rc['status'] === 'publish') $total_publish = (int)$rc['total'];
            if ($rc['status'] === 'draft')   $total_draft   = (int)$rc['total'];
        }
    }

    $sql = "SELECT 
                p.*, 
                k.judul as nama_kategori, 
                pt.username as nama_petugas
            FROM posts p
            LEFT JOIN kategori k ON p.kategori_id = k.id
            LEFT JOIN petugas pt ON p.petugas_id = pt.id
            $where_status
            ORDER BY p.created_at DESC";
    $query = mysqli_query($koneksi, $sql);
    if ($query) {
        while ($row = mysqli_fetch_assoc($query)) {
            $list_post[] = $row;
        }
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Post - SMK Tadika Pertiwi</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; }
        
        /* Glassmorphism Style */
        .glass-panel {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.6);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }

        /* Smooth Transition */
        .smooth-trans {
            transition: all 0.2s ease-in-out;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #881337; border-radius: 4px; }

        /* =========================================
           ANIMASI KEDATANGAN (ENTRANCE ANIMATION)
           ========================================= */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-enter {
            opacity: 0; /* Mulai dari tersembunyi */
            animation: fadeInUp 0.6s ease-out forwards;
        }

        /* Delay untuk efek berurutan (Staggered) */
        .delay-1 { animation-delay: 0.1s; }
        .delay-2 { animation-delay: 0.2s; }
        .delay-3 { animation-delay: 0.3s; }
        .delay-4 { animation-delay: 0.4s; }
        .delay-5 { animation-delay: 0.5s; }

    </style>
</head>
<body class="text-gray-700">

    <!-- HEADER (Delay 1) -->
    <header class="bg-gradient-to-r from-rose-900 to-rose-700 text-white shadow-md sticky top-0 z-50 animate-enter delay-1">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <div class="flex items-center gap-3">
                    <div class="bg-white/10 p-2 rounded-lg">
                        <i class="fas fa-newspaper text-xl"></i>
                    </div>
                    <div>
                        <h1 class="font-bold text-lg tracking-wide">Manajemen Post</h1>
                        <p class="text-xs text-rose-200">SMK Tadika Pertiwi</p>
                    </div>
                </div>
                
                <div class="flex items-center gap-3">
                    <span class="hidden md:inline text-sm font-medium bg-white/10 px-3 py-1 rounded-full">
                        <i class="fas fa-user-shield mr-2"></i><?= e($nama_admin) ?>
                    </span>
                    <a href="dashboard_admin.php" class="smooth-trans hover:bg-white/20 px-3 py-1.5 rounded text-sm font-medium">
                        <i class="fas fa-arrow-left"></i> Dashboard
                    </a>
                    <a href="logout.php" class="smooth-trans hover:bg-red-900/50 px-3 py-1.5 rounded text-sm font-medium">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <!-- INFO PANEL (Delay 2) -->
        <section class="mb-8 animate-enter delay-2">
            <div class="glass-panel rounded-2xl p-6 flex flex-col md:flex-row justify-between items-center gap-4">
                <div class="flex items-center gap-4">
                    <div class="bg-rose-100 text-rose-700 p-3 rounded-xl">
                        <i class="fas fa-layer-group text-2xl"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-800">Daftar Berita & Informasi</h2>
                        <p class="text-sm text-gray-500">Kelola konten website sekolah dengan mudah.</p>
                        <!-- [BARU] Statistik singkat -->
                        <?php if ($act === 'list'): ?>
                        <div class="flex items-center gap-3 mt-2">
                            <span class="text-xs font-semibold text-green-600 bg-green-50 px-2 py-0.5 rounded-full border border-green-200">
                                <i class="fas fa-check-circle mr-1"></i>Publish: <?= $total_publish ?>
                            </span>
                            <span class="text-xs font-semibold text-yellow-600 bg-yellow-50 px-2 py-0.5 rounded-full border border-yellow-200">
                                <i class="fas fa-clock mr-1"></i>Draft: <?= $total_draft ?>
                            </span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <a href="posts_manage.php?act=create" class="smooth-trans bg-rose-600 hover:bg-rose-700 text-white px-5 py-2.5 rounded-lg font-semibold shadow-sm flex items-center gap-2">
                    <i class="fas fa-plus"></i> Tambah Post
                </a>
            </div>
        </section>

        <!-- FORM CREATE / EDIT (Delay 3) -->
        <?php if ($act === 'create' || ($act === 'edit' && $data_edit)): ?>
            <section class="glass-panel rounded-2xl p-6 md:p-8 mb-8 shadow-sm animate-enter delay-3">
                <div class="flex items-center gap-3 mb-6 border-b border-gray-100 pb-4">
                    <i class="fas fa-<?= $act === 'create' ? 'plus-circle' : 'edit' ?> text-rose-600 text-xl"></i>
                    <h3 class="text-xl font-bold text-gray-800">
                        <?= $act === 'create' ? 'Tambah Post Baru' : 'Edit Post' ?>
                    </h3>
                </div>

                <!-- [BARU] Info banner status saat edit -->
                <?php if ($act === 'edit' && $data_edit): ?>
                    <?php if ($data_edit['status'] === 'draft'): ?>
                    <div class="mb-5 flex items-center gap-3 bg-yellow-50 border border-yellow-200 text-yellow-700 px-4 py-3 rounded-lg text-sm">
                        <i class="fas fa-exclamation-triangle"></i>
                        <span>Post ini berstatus <strong>Draft</strong> — tidak tampil di halaman publik. Ubah status ke <strong>Publish</strong> agar tampil.</span>
                    </div>
                    <?php else: ?>
                    <div class="mb-5 flex items-center gap-3 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg text-sm">
                        <i class="fas fa-check-circle"></i>
                        <span>Post ini berstatus <strong>Publish</strong> — sedang tampil di halaman publik.</span>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>

                <form method="POST" action="posts_manage.php?act=<?= $act ?><?php if($act === 'edit') echo '&id=' . (int)$_GET['id']; ?>" class="space-y-5">
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Judul Post</label>
                        <input type="text" name="judul" required value="<?= $act === 'edit' ? e($data_edit['judul']) : '' ?>" 
                               class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:border-rose-500 focus:ring-2 focus:ring-rose-200 outline-none transition-colors"
                               placeholder="Contoh: Pelaksanaan Ujian Semester Ganjil">
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Kategori</label>
                            <select name="kategori_id" class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:border-rose-500 focus:ring-2 focus:ring-rose-200 outline-none bg-white">
                                <option value="">-- Pilih Kategori (Opsional) --</option>
                                <?php foreach ($kategori_list as $k): ?>
                                    <option value="<?= (int)$k['id'] ?>" 
                                        <?= ($act === 'edit' && (int)$data_edit['kategori_id'] === (int)$k['id']) ? 'selected' : '' ?>>
                                        <?= e($k['judul']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Status</label>
                            <select name="status" class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:border-rose-500 focus:ring-2 focus:ring-rose-200 outline-none bg-white"
                                    onchange="previewStatusInfo(this.value)">
                                <!-- [DIREVISI] Default draft agar tersimpan dengan benar -->
                                <option value="draft" <?= ($act === 'create' || ($act === 'edit' && $data_edit['status'] === 'draft')) ? 'selected' : '' ?>>
                                    Draft (Disimpan tapi tidak tampil)
                                </option>
                                <option value="publish" <?= ($act === 'edit' && $data_edit['status'] === 'publish') ? 'selected' : '' ?>>
                                    Publish (Tampil di Web)
                                </option>
                            </select>
                            <!-- [BARU] Preview info status -->
                            <p id="status-info" class="mt-1.5 text-xs text-gray-500 italic">
                                <?php
                                    $init_status = ($act === 'edit') ? $data_edit['status'] : 'draft';
                                    echo $init_status === 'draft'
                                        ? '<i class="fas fa-clock mr-1 text-yellow-500"></i>Post tidak akan tampil ke pengunjung website.'
                                        : '<i class="fas fa-globe mr-1 text-green-500"></i>Post akan langsung tampil ke pengunjung website.';
                                ?>
                            </p>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Isi Konten</label>
                        <textarea name="isi" rows="10" required
                                  class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:border-rose-500 focus:ring-2 focus:ring-rose-200 outline-none resize-y"
                                  placeholder="Tulis isi berita lengkap di sini..."><?= $act === 'edit' ? e($data_edit['isi']) : '' ?></textarea>
                    </div>

                    <div class="flex items-center gap-3 pt-2">
                        <button type="submit" name="<?= $act === 'create' ? 'simpan' : 'update' ?>" 
                                class="smooth-trans bg-rose-600 hover:bg-rose-700 text-white px-6 py-2.5 rounded-lg font-bold shadow-md flex items-center gap-2">
                            <i class="fas fa-save"></i> <?= $act === 'create' ? 'Simpan Post' : 'Update Post' ?>
                        </button>
                        <a href="posts_manage.php" class="smooth-trans bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2.5 rounded-lg font-bold flex items-center gap-2">
                            <i class="fas fa-times"></i> Batal
                        </a>
                    </div>
                </form>
            </section>

        <!-- LIST POST (Delay 3) -->
        <?php else: ?>
            <!-- [BARU] Tab Filter Status -->
            <section class="mb-4 animate-enter delay-3">
                <div class="flex items-center gap-2 flex-wrap">
                    <a href="posts_manage.php?act=list&filter_status=all"
                       class="smooth-trans px-4 py-2 rounded-lg text-sm font-semibold border 
                              <?= $filter_status === 'all' ? 'bg-rose-600 text-white border-rose-600 shadow' : 'bg-white text-gray-600 border-gray-200 hover:border-rose-400 hover:text-rose-600' ?>">
                        <i class="fas fa-list mr-1"></i> Semua
                        <span class="ml-1 text-xs opacity-80">(<?= $total_publish + $total_draft ?>)</span>
                    </a>
                    <a href="posts_manage.php?act=list&filter_status=publish"
                       class="smooth-trans px-4 py-2 rounded-lg text-sm font-semibold border
                              <?= $filter_status === 'publish' ? 'bg-green-600 text-white border-green-600 shadow' : 'bg-white text-gray-600 border-gray-200 hover:border-green-400 hover:text-green-600' ?>">
                        <i class="fas fa-check-circle mr-1"></i> Publish
                        <span class="ml-1 text-xs opacity-80">(<?= $total_publish ?>)</span>
                    </a>
                    <a href="posts_manage.php?act=list&filter_status=draft"
                       class="smooth-trans px-4 py-2 rounded-lg text-sm font-semibold border
                              <?= $filter_status === 'draft' ? 'bg-yellow-500 text-white border-yellow-500 shadow' : 'bg-white text-gray-600 border-gray-200 hover:border-yellow-400 hover:text-yellow-600' ?>">
                        <i class="fas fa-clock mr-1"></i> Draft
                        <span class="ml-1 text-xs opacity-80">(<?= $total_draft ?>)</span>
                    </a>
                </div>
            </section>

            <section class="glass-panel rounded-2xl shadow-sm overflow-hidden animate-enter delay-4">
                <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center">
                    <h3 class="font-bold text-gray-800">Data Post</h3>
                    <span class="text-xs font-semibold text-rose-600 bg-rose-50 px-3 py-1 rounded-full border border-rose-100">
                        Total: <?= count($list_post) ?> Item
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-100 text-gray-600 uppercase text-xs font-bold tracking-wider">
                            <tr>
                                <th class="px-6 py-4">No</th>
                                <th class="px-6 py-4">Judul Post</th>
                                <th class="px-6 py-4">Kategori</th>
                                <th class="px-6 py-4">Penulis</th>
                                <th class="px-6 py-4">Status</th>
                                <th class="px-6 py-4">Tanggal</th>
                                <th class="px-6 py-4 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php if (empty($list_post)): ?>
                                <tr>
                                    <td colspan="7" class="px-6 py-10 text-center text-gray-400">
                                        <i class="fas fa-inbox text-3xl mb-2 opacity-50"></i>
                                        <p>Belum ada data post<?= $filter_status !== 'all' ? ' dengan status ' . e($filter_status) : '' ?>.</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php $no = 1; foreach ($list_post as $row): ?>
                                <!-- [REVISI] Baris draft diberi latar beda agar mudah dibedakan -->
                                <tr class="<?= $row['status'] === 'draft' ? 'bg-yellow-50/40 hover:bg-yellow-50' : 'hover:bg-rose-50/50' ?> transition-colors">
                                    <td class="px-6 py-4 font-medium text-gray-500"><?= $no++ ?></td>
                                    <td class="px-6 py-4">
                                        <div class="font-bold text-gray-800 mb-1 flex items-center gap-2">
                                            <?= e($row['judul']) ?>
                                            <!-- [BARU] Label Draft kecil di samping judul -->
                                            <?php if ($row['status'] === 'draft'): ?>
                                                <span class="text-xs font-normal bg-yellow-100 text-yellow-600 px-1.5 py-0.5 rounded border border-yellow-200">Draft</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-xs text-gray-400 truncate max-w-xs"><?= e(substr(strip_tags($row['isi']), 0, 50)) ?>...</div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="px-2 py-1 bg-gray-100 text-gray-600 rounded text-xs font-semibold border border-gray-200">
                                            <?= e($row['nama_kategori'] ?? 'Umum') ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        <?= e($row['nama_petugas'] ?? 'Admin') ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php if ($row['status'] === 'publish'): ?>
                                            <!-- [BARU] Badge publish bisa diklik untuk toggle ke draft -->
                                            <a href="posts_manage.php?act=toggle_status&id=<?= (int)$row['id'] ?>"
                                               onclick="return confirm('Ubah status post ini menjadi Draft? Post tidak akan tampil di web.')"
                                               title="Klik untuk jadikan Draft"
                                               class="smooth-trans inline-flex items-center gap-1 px-2 py-1 bg-green-100 text-green-700 rounded text-xs font-bold border border-green-200 hover:bg-green-600 hover:text-white cursor-pointer">
                                                <i class="fas fa-check-circle"></i> Publish
                                                <i class="fas fa-exchange-alt ml-1 opacity-60"></i>
                                            </a>
                                        <?php else: ?>
                                            <!-- [BARU] Badge draft bisa diklik untuk toggle ke publish -->
                                            <a href="posts_manage.php?act=toggle_status&id=<?= (int)$row['id'] ?>"
                                               onclick="return confirm('Publish post ini? Post akan tampil di halaman web.')"
                                               title="Klik untuk Publish"
                                               class="smooth-trans inline-flex items-center gap-1 px-2 py-1 bg-yellow-100 text-yellow-700 rounded text-xs font-bold border border-yellow-200 hover:bg-yellow-500 hover:text-white cursor-pointer">
                                                <i class="fas fa-clock"></i> Draft
                                                <i class="fas fa-exchange-alt ml-1 opacity-60"></i>
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 text-xs text-gray-500">
                                        <?= date('d M Y', strtotime($row['created_at'])) ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center justify-center gap-2">
                                            <a href="posts_manage.php?act=edit&id=<?= (int)$row['id'] ?>" 
                                               class="w-8 h-8 flex items-center justify-center rounded bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white smooth-trans" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="posts_manage.php?act=delete&id=<?= (int)$row['id'] ?>" 
                                               onclick="return confirm('Yakin ingin menghapus post ini?')" 
                                               class="w-8 h-8 flex items-center justify-center rounded bg-red-50 text-red-600 hover:bg-red-600 hover:text-white smooth-trans" title="Hapus">
                                                <i class="fas fa-trash"></i>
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

    <footer class="text-center py-6 text-sm text-gray-400 animate-enter delay-5">
        &copy; <?= date('Y') ?> SMK Tadika Pertiwi. All rights reserved.
    </footer>

    <!-- [BARU] Script preview info status di form -->
    <script>
        function previewStatusInfo(val) {
            const el = document.getElementById('status-info');
            if (!el) return;
            if (val === 'draft') {
                el.innerHTML = '<i class="fas fa-clock mr-1 text-yellow-500"></i>Post tidak akan tampil ke pengunjung website.';
            } else {
                el.innerHTML = '<i class="fas fa-globe mr-1 text-green-500"></i>Post akan langsung tampil ke pengunjung website.';
            }
        }
    </script>

</body>
</html>