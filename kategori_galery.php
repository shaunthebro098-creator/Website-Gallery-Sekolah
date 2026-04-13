<?php
require_once "koneksi.php";

// pastikan variabel koneksi ada
if (!isset($koneksi) || !$koneksi) {
    die("Koneksi database tidak tersedia.");
}

// ambil aksi dari URL
 $act = isset($_GET['act']) ? $_GET['act'] : 'list';

// ====== HAPUS KATEGORI ======
if ($act === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);

    $del = mysqli_query($koneksi, "DELETE FROM kategori WHERE id = $id");
    if ($del) {
        echo "<script>alert('Kategori berhasil dihapus'); window.location='kategori_galery.php';</script>";
    } else {
        echo "<script>alert('Gagal menghapus kategori: " . mysqli_error($koneksi) . "'); window.location='kategori_galery.php';</script>";
    }
    exit;
}

// ====== SIMPAN KATEGORI BARU ======
if (isset($_POST['simpan'])) {
    $judul = mysqli_real_escape_string($koneksi, trim($_POST['judul']));

    if ($judul !== '') {
        $ins = mysqli_query($koneksi, "INSERT INTO kategori (judul) VALUES ('$judul')");
        if ($ins) {
            echo "<script>alert('Kategori berhasil ditambahkan'); window.location='kategori_galery.php';</script>";
        } else {
            echo "<script>alert('Gagal menambahkan kategori: " . mysqli_error($koneksi) . "'); window.history.back();</script>";
        }
    } else {
        echo "<script>alert('Judul kategori tidak boleh kosong.'); window.history.back();</script>";
    }
    exit;
}

// ====== UPDATE KATEGORI ======
if (isset($_POST['update']) && isset($_GET['id'])) {
    $id    = intval($_GET['id']);
    $judul = mysqli_real_escape_string($koneksi, trim($_POST['judul']));

    if ($judul !== '') {
        $upd = mysqli_query($koneksi, "UPDATE kategori SET judul = '$judul' WHERE id = $id");
        if ($upd) {
            echo "<script>alert('Kategori berhasil diperbarui'); window.location='kategori_galery.php';</script>";
        } else {
            echo "<script>alert('Gagal memperbarui kategori: " . mysqli_error($koneksi) . "'); window.history.back();</script>";
        }
    } else {
        echo "<script>alert('Judul kategori tidak boleh kosong.'); window.history.back();</script>";
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Kategori - Admin</title>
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
            border-color: #be123c; /* Rose-700 */
            box-shadow: 0 0 0 3px rgba(190, 18, 60, 0.1);
        }

        /* ================= ANIMASI KEDATANGAN ================= */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes fadeInScale {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }

        /* Class untuk elemen yang akan dianimasikan */
        .animate-on-scroll {
            opacity: 0; /* Awalnya tersembunyi */
            animation-fill-mode: forwards;
            animation-timing-function: cubic-bezier(0.25, 1, 0.5, 1); /* Easing halus */
        }

        .anim-fade-up { animation-name: fadeInUp; }
        .anim-scale { animation-name: fadeInScale; }

        /* Durasi Animasi */
        .duration-700 { animation-duration: 0.7s; }
        .duration-1000 { animation-duration: 1.0s; }

        /* Delays (Penundaan) */
        .delay-100 { animation-delay: 0.1s; }
        .delay-200 { animation-delay: 0.2s; }
        .delay-300 { animation-delay: 0.3s; }

    </style>
</head>
<body class="text-gray-800 min-h-screen flex flex-col">

<!-- NAVBAR HEADER -->
<nav class="sticky top-0 z-50 bg-white/80 backdrop-blur-md border-b border-gray-200 shadow-sm">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-gradient-to-br from-red-900 to-rose-700 rounded-lg flex items-center justify-center text-white shadow-lg">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path></svg>
                </div>
                <div>
                    <h1 class="text-lg font-bold text-gray-900 leading-tight">Kategori Galeri</h1>
                    <p class="text-xs text-gray-500">Kelola label untuk foto-foto sekolah</p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a href="dashboard_admin.php" class="px-3 py-2 rounded-lg text-sm font-medium text-gray-600 hover:bg-gray-100 transition">Dashboard</a>
                <a href="posts.php" class="px-3 py-2 rounded-lg text-sm font-medium text-rose-700 bg-rose-50 hover:bg-rose-100 transition">Posts</a>
            </div>
        </div>
    </div>
</nav>

<main class="flex-grow max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10 w-full">

    <?php
    // ====== TAMBAH KATEGORI ======
    if ($act === 'add') {
    ?>

    <section class="max-w-lg mx-auto">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden animate-on-scroll anim-scale duration-700">
            <div class="px-6 py-5 border-b border-gray-100 bg-gray-50/50">
                <h2 class="text-xl font-bold text-gray-900">Tambah Kategori Baru</h2>
                <p class="text-sm text-gray-500 mt-1">Buat label baru untuk mengelompokkan foto galeri.</p>
            </div>
            <div class="p-6">
                <form method="POST" action="kategori_galery.php?act=add">
                    <div class="mb-5">
                        <label for="judul" class="block text-sm font-medium text-gray-700 mb-2">Judul Kategori</label>
                        <input type="text" id="judul" name="judul" required placeholder="Contoh: Kegiatan Sekolah, Lomba, Upacara"
                               class="input-focus w-full bg-white border border-gray-300 rounded-lg px-4 py-2.5 text-gray-900 shadow-sm transition-colors placeholder-gray-400">
                    </div>
                    
                    <div class="flex items-center justify-end gap-3 pt-2">
                        <a href="kategori_galery.php" class="px-5 py-2.5 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition">
                            Batal
                        </a>
                        <button type="submit" name="simpan"
                                class="px-5 py-2.5 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-rose-800 hover:bg-rose-900 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-rose-800 transition-all transform active:scale-95">
                            Simpan Kategori
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <?php
    // ====== EDIT KATEGORI ======
    } elseif ($act === 'edit' && isset($_GET['id'])) {

        $id = intval($_GET['id']);
        $q  = mysqli_query($koneksi, "SELECT * FROM kategori WHERE id = $id LIMIT 1");
        $data = $q ? mysqli_fetch_assoc($q) : null;

        if (!$data) {
            echo "<div class='text-center py-10 text-gray-500 font-medium'>Kategori tidak ditemukan.</div>";
        } else {
    ?>

    <section class="max-w-lg mx-auto">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden animate-on-scroll anim-scale duration-700">
            <div class="px-6 py-5 border-b border-gray-100 bg-gray-50/50">
                <h2 class="text-xl font-bold text-gray-900">Edit Kategori</h2>
                <p class="text-sm text-gray-500 mt-1">Perbarui nama label kategori yang ada.</p>
            </div>
            <div class="p-6">
                <form method="POST" action="kategori_galery.php?act=edit&id=<?php echo $id; ?>">
                    <div class="mb-5">
                        <label for="judul" class="block text-sm font-medium text-gray-700 mb-2">Judul Kategori</label>
                        <input type="text" id="judul" name="judul" required
                               value="<?php echo htmlspecialchars($data['judul']); ?>"
                               class="input-focus w-full bg-white border border-gray-300 rounded-lg px-4 py-2.5 text-gray-900 shadow-sm transition-colors placeholder-gray-400">
                    </div>
                    
                    <div class="flex items-center justify-end gap-3 pt-2">
                        <a href="kategori_galery.php" class="px-5 py-2.5 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition">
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
    
    // ====== LIST KATEGORI ======
    } else {
        
        $list_q = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY id ASC");
    ?>

    <section class="animate-on-scroll anim-fade-up duration-700">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Daftar Kategori</h2>
                    <p class="text-sm text-gray-500 mt-1">Kelola seluruh label untuk foto galeri.</p>
                </div>
                <a href="kategori_galery.php?act=add" class="inline-flex items-center justify-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-rose-800 hover:bg-rose-900 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-rose-800 transition transform hover:-translate-y-0.5">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Tambah Kategori
                </a>
            </div>
            
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider w-20">ID</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Judul Kategori</th>
                            <th scope="col" class="px-6 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider w-48">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (!$list_q || mysqli_num_rows($list_q) == 0): ?>
                            <tr>
                                <td colspan="3" class="px-6 py-10 text-center text-gray-400">
                                    <svg class="mx-auto h-12 w-12 text-gray-300 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                                    <p>Belum ada kategori.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $index = 0; while ($row = mysqli_fetch_assoc($list_q)): ?>
                                <tr class="hover:bg-gray-50 transition-colors animate-on-scroll anim-fade-up duration-700" style="animation-delay: <?= (100 + ($index * 50)) ?>ms;">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-500 font-mono">
                                        #<?= $row['id'] ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-semibold">
                                        <div class="flex items-center gap-3">
                                            <div class="h-8 w-8 rounded-full bg-rose-100 text-rose-700 flex items-center justify-center font-bold text-xs border border-rose-200">
                                                <?= strtoupper(substr($row['judul'], 0, 1)) ?>
                                            </div>
                                            <span><?= htmlspecialchars($row['judul']) ?></span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                        <div class="flex items-center justify-center gap-2">
                                            <a href="kategori_galery.php?act=edit&id=<?= $row['id'] ?>" 
                                               class="text-indigo-600 hover:text-indigo-900 bg-indigo-50 hover:bg-indigo-100 px-3 py-1.5 rounded-md transition flex items-center gap-1">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                                Edit
                                            </a>
                                            <a href="kategori_galery.php?act=delete&id=<?= $row['id'] ?>" 
                                               class="text-rose-600 hover:text-rose-900 bg-rose-50 hover:bg-rose-100 px-3 py-1.5 rounded-md transition flex items-center gap-1"
                                               onclick="return confirm('Yakin ingin menghapus kategori ini?');">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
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
document.addEventListener('DOMContentLoaded', function() {
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -20px 0px'
    };

    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                // Tambahkan class untuk memicu animasi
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