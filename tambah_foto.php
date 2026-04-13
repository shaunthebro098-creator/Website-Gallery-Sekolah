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
        $gq  = mysqli_query($koneksi, "SELECT id FROM galery WHERE post_id = $post_id LIMIT 1");
        $gal = $gq ? mysqli_fetch_assoc($gq) : null;

        if ($gal) {
            $galery_id = $gal['id'];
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
    <title>Tambah Foto ke Galeri</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Inter', sans-serif;
            /* BACKGROUND MERAH SOFT (Pinkish White) */
            background-color: #fff1f2; 
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #ffe4e6; }
        ::-webkit-scrollbar-thumb { background: #fca5a5; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #f87171; }

        /* Input Focus Ring - MAROON ACCENT */
        .input-focus:focus {
            outline: none;
            border-color: #be123c; /* Rose-700 */
            box-shadow: 0 0 0 3px rgba(190, 18, 60, 0.15);
        }

        /* ================= ANIMASI KEDATANGAN ================= */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes scaleIn {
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
        .anim-scale { animation-name: scaleIn; }

        /* Durasi Animasi */
        .duration-700 { animation-duration: 0.7s; }
        .duration-1000 { animation-duration: 1.0s; }

        /* Delays (Penundaan) */
        .delay-100 { animation-delay: 0.1s; }
        .delay-200 { animation-delay: 0.2s; }

        /* Styling File Input Upload Area */
        .upload-area {
            transition: all 0.3s ease;
        }
        .upload-area:hover {
            background-color: #ffe4e6;
            border-color: #be123c;
        }
    </style>
</head>
<body class="text-gray-800 min-h-screen flex flex-col">

<!-- NAVBAR (Maroon & White) -->
<nav class="sticky top-0 z-50 bg-white/90 backdrop-blur-md border-b border-rose-100 shadow-sm">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-gradient-to-br from-rose-900 to-red-600 rounded-lg flex items-center justify-center text-white shadow-lg shadow-red-500/30">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                </div>
                <div>
                    <h1 class="text-lg font-bold text-gray-900 leading-tight">Upload Foto</h1>
                    <p class="text-xs text-gray-500">Tambah dokumentasi galeri sekolah</p>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <a href="dashboard_admin.php" class="px-3 py-2 rounded-lg text-sm font-medium text-gray-600 hover:bg-gray-100 transition">Dashboard</a>
                <a href="index.php" class="px-3 py-2 rounded-lg text-sm font-medium text-white bg-rose-800 hover:bg-rose-900 shadow-md transition">Lihat Web</a>
            </div>
        </div>
    </div>
</nav>

<main class="flex-grow flex items-center justify-center px-4 py-12 w-full">

    <section class="w-full max-w-lg animate-on-scroll anim-scale duration-700">
        <div class="bg-white border border-rose-100 rounded-2xl shadow-xl overflow-hidden">
            <div class="px-8 py-6 border-b border-rose-50 bg-rose-50/30">
                <h2 class="text-2xl font-bold text-gray-900 text-center">Tambah Foto Baru</h2>
                <p class="text-center text-sm text-rose-800/70 mt-2">Unggah foto kegiatan ke album galeri.</p>
            </div>
            
            <div class="p-8">
                <form method="POST" enctype="multipart/form-data" class="space-y-6">
                    
                    <!-- Pilih Post -->
                    <div class="animate-on-scroll anim-fade-up duration-700 delay-100">
                        <label for="post_id" class="block text-sm font-medium text-gray-700 mb-2">Pilih Post / Artikel <span class="text-rose-600">*</span></label>
                        <div class="relative">
                            <select id="post_id" name="post_id" required
                                    class="input-focus w-full bg-white border border-gray-300 text-gray-900 rounded-lg px-4 py-3 appearance-none cursor-pointer shadow-sm transition-colors">
                                <option value="" class="text-gray-400">-- Pilih Post --</option>
                                <?php 
                                mysqli_data_seek($posts_q, 0);
                                while ($p = mysqli_fetch_assoc($posts_q)) { 
                                ?>
                                    <option value="<?php echo $p['id']; ?>">
                                        <?php echo htmlspecialchars($p['judul']); ?>
                                    </option>
                                <?php } ?>
                            </select>
                            <div class="absolute inset-y-0 right-0 flex items-center px-3 pointer-events-none text-gray-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                            </div>
                        </div>
                    </div>

                    <!-- Judul Foto -->
                    <div class="animate-on-scroll anim-fade-up duration-700 delay-200">
                        <label for="judul_foto" class="block text-sm font-medium text-gray-700 mb-2">Judul Foto / Keterangan <span class="text-rose-600">*</span></label>
                        <input type="text" id="judul_foto" name="judul_foto" required placeholder="Misal: Upacara Bendera Hari Senin"
                               class="input-focus w-full bg-white border border-gray-300 text-gray-900 rounded-lg px-4 py-3 shadow-sm placeholder-gray-400 transition-colors">
                    </div>

                    <!-- Upload File -->
                    <div class="animate-on-scroll anim-fade-up duration-700 delay-300">
                        <label for="foto" class="block text-sm font-medium text-gray-700 mb-2">File Foto (JPG/PNG) <span class="text-rose-600">*</span></label>
                        <div class="upload-area mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-dashed border-rose-200 rounded-xl hover:border-rose-400 hover:bg-rose-50 transition cursor-pointer group relative">
                            <input type="file" name="foto" id="foto" accept="image/*" required class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">
                            <div class="text-center">
                                <svg class="mx-auto h-12 w-12 text-rose-300 group-hover:text-rose-600 transition" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                    <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-8m0-12h.01M12 12h4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <div class="mt-2 flex text-sm text-gray-500 justify-center">
                                    <span class="font-medium text-rose-700">Klik untuk upload</span>
                                    <span class="pl-1">atau drag and drop</span>
                                </div>
                                <p class="text-xs text-gray-400 mt-1">PNG, JPG, GIF, WEBP (Max 2MB)</p>
                            </div>
                        </div>
                    </div>

                    <!-- Buttons -->
                    <div class="animate-on-scroll anim-fade-up duration-700 delay-500 pt-4 flex items-center gap-4">
                        <button type="submit" name="upload" class="flex-1 flex justify-center items-center gap-2 bg-gradient-to-r from-rose-700 to-red-600 hover:from-rose-600 hover:to-red-500 text-white text-sm font-bold py-3 px-4 rounded-lg shadow-lg hover:shadow-rose-500/30 transition-all transform active:scale-95 border border-rose-800/20">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12m0 0l4-4m4 4v12m-4-8h18"></path></svg>
                            Upload Foto Sekarang
                        </button>
                        <a href="index.php" class="px-6 py-3 rounded-lg text-sm font-medium text-gray-600 bg-white border border-gray-300 text-center hover:bg-gray-50 transition">
                            Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </section>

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
                // Pastikan animasi berjalan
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