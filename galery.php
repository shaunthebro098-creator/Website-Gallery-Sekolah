<?php
// galery.php
session_start();
require_once "koneksi.php";

if (!isset($koneksi) || !$koneksi) {
    die("Koneksi database tidak tersedia.");
}

// Query Mengambil Data Kategori, Post, Galeri, dan Foto
 $sql = "
    SELECT 
        k.id AS kategori_id,
        k.judul AS kategori_judul,
        p.id AS post_id,
        p.judul AS post_judul,
        g.id AS galery_id,
        f.id AS foto_id,
        f.file,
        f.judul AS foto_judul
    FROM kategori k
    LEFT JOIN posts p ON p.kategori_id = k.id
    LEFT JOIN galery g ON g.post_id = p.id
    LEFT JOIN foto f ON f.galery_id = g.id
    ORDER BY k.id ASC, p.id ASC, g.id ASC, f.id ASC
";

 $q = mysqli_query($koneksi, $sql);
if (!$q) {
    die("Gagal mengambil data galeri: " . mysqli_error($koneksi));
}

// Grouping data berdasarkan kategori
 $galeri_per_kategori = [];

while ($row = mysqli_fetch_assoc($q)) {
    if (empty($row['foto_id'])) continue;

    $kat_id = $row['kategori_id'];

    if (!isset($galeri_per_kategori[$kat_id])) {
        $galeri_per_kategori[$kat_id] = [
            'judul' => $row['kategori_judul'],
            'items' => []
        ];
    }

    $galeri_per_kategori[$kat_id]['items'][] = [
        'foto_id'    => $row['foto_id'],
        'file'       => $row['file'],
        'foto_judul' => $row['foto_judul'],
        'post_judul' => $row['post_judul']
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Galeri Kegiatan Sekolah</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- Google Fonts: Playfair Display (Elegan) & Inter (Bersih) -->
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Konfigurasi Tailwind untuk warna Maroon -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        maroon: {
                            50: '#fdf2f2',
                            100: '#fce4e4',
                            200: '#f9cccc',
                            300: '#f4a0a0',
                            400: '#e86868',
                            500: '#d14040',
                            600: '#b82e2e',
                            700: '#9f1239',
                            800: '#7f1d1d',
                            900: '#6b1414',
                            950: '#3d0808',
                        }
                    }
                }
            }
        }
    </script>

    <style>
        :root {
            /* Warna Asli (Background Tidak Diubah) */
            --maroon-900: #6b1414;
            --maroon-800: #7f1d1d;
            --maroon-700: #9f1239;
            
            --bg-body: #fff5f5; /* Soft Pinkish White (Asli) */
            --bg-card: #ffffff;
            
            /* Font Colors (DIUBAH JADI HITAM) */
            --text-main: #000000; /* Hitam Pekat */
            --text-muted: #1f2937; /* Dark Gray */
            
            --border-soft: rgba(0, 0, 0, 0.08); /* Border Hitam Transparan */
        }

        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background-color: var(--bg-body);
            color: var(--text-main);
            margin: 0;
            /* DIPERBAIKI: Padding top disesuaikan agar konten tidak tertutup navbar baru yang lebih tinggi */
            padding-top: 90px; 
        }

        /* ================= ANIMATIONS ================= */
        @keyframes fadeInDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes scaleIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }

        @keyframes modalIn {
            from { opacity: 0; transform: scale(0.9); filter: blur(10px); }
            to { opacity: 1; transform: scale(1); filter: blur(0); }
        }

        /* Animation Classes */
        .animate-fade-down { animation: fadeInDown 0.8s ease-out forwards; }
        .animate-fade-up { animation: fadeInUp 0.8s ease-out forwards; }
        .animate-scale { animation: scaleIn 0.8s ease-out forwards; }
        
        .stagger-1 { animation-delay: 0.1s; }
        .stagger-2 { animation-delay: 0.2s; }
        .stagger-3 { animation-delay: 0.3s; }

        /* ================= COMPONENT STYLES ================= */
        
        /* Navbar Maroon Solid */
        .navbar {
            background: linear-gradient(135deg, var(--maroon-800), var(--maroon-900));
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 4px 20px rgba(107, 20, 20, 0.4);
        }

        /* Gallery Grid */
        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 2rem;
        }

        /* Photo Card */
        .photo-card {
            background: var(--bg-card);
            border-radius: 1rem;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            aspect-ratio: 4/3;
            cursor: pointer;
        }

        .photo-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.15);
        }

        .photo-card img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s ease;
        }

        .photo-card:hover img {
            transform: scale(1.05);
        }

        .photo-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(to top, rgba(0, 0, 0, 0.85), transparent);
            opacity: 0;
            transition: opacity 0.3s ease;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            padding: 1.5rem;
        }

        .photo-card:hover .photo-overlay {
            opacity: 1;
        }

        /* Modal */
        .modal-overlay {
            background: rgba(0, 0, 0, 0.85);
            backdrop-filter: blur(8px);
        }

        .modal-content {
            animation: modalIn 0.4s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
        }

    </style>
</head>
<body>

    <!-- NAVIGATION BAR (DIRUBAH: BACKGROUND MERAH MAROON) -->
    <nav class="navbar fixed w-full z-50 top-0 left-0">
        <!-- DIPERBAIKI: Tinggi navbar diperbesar menjadi 90px agar muat logo yang besar -->
        <div class="max-w-7xl mx-auto px-6 h-[90px] flex items-center justify-between">
            <div class="flex items-center gap-5">
                <!-- DIPERBAIKI: Logo dibuat sangat besar (80px) agar seimbang dengan navbar -->
                <div class="w-20 h-20 rounded-full overflow-hidden border-[3px] border-white/50 shadow-xl bg-white flex-shrink-0">
                    <!-- Pastikan file logoSMK.png ada di folder uploads -->
                    <img src="uploads/logoSMK.png" alt="Logo Sekolah" class="w-full h-full object-cover">
                </div>
                <div>
                    <!-- DIPERBAIKI: Judul Sekolah dibuat besar (30px) menyesuaikan logo -->
                    <h1 class="text-3xl font-bold text-white leading-none" style="font-family: 'Playfair Display', serif;">SMK Tadika Pertiwi</h1>
                    <!-- DIPERBAIKI: Subtitle dibuat sedikit lebih besar -->
                    <p class="text-sm text-white/80 uppercase tracking-widest font-semibold mt-1">Galeri Sekolah</p>
                </div>
            </div>

            <div class="hidden md:flex items-center gap-6 text-base font-medium">
                <!-- DIUBAH: Menu Putih agar terlihat di atas background Maroon -->
                <a href="index.php" class="text-white/90 hover:text-white transition">Beranda</a>
                <a href="galery.php" class="text-white font-bold relative after:content-[''] after:absolute after:-bottom-1 after:left-0 after:w-full after:h-0.5 after:bg-white">Galeri</a>
                <?php if (!empty($_SESSION['login']) && $_SESSION['role']==='admin'): ?>
                    <a href="dashboard_admin.php" class="text-white/90 hover:text-white transition">Dashboard</a>
                <?php endif; ?>
            </div>

            <div class="md:hidden">
                <!-- Mobile Menu Icon -->
                <button class="text-white hover:text-white/80">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>
            </div>
        </div>
    </nav>

    <!-- MAIN CONTENT -->
    <main class="max-w-7xl mx-auto px-6 py-12">
        
        <!-- HEADER SECTION -->
        <header class="text-center mb-16 animate-fade-down">
            <!-- DIUBAH: Judul Utama Hitam Pekat -->
            <h2 class="text-4xl md:text-5xl font-bold text-gray-900 mb-4" style="font-family: 'Playfair Display', serif;">
                Jejak Prestasi & Kreativitas
            </h2>
            <!-- DIUBAH: Deskripsi Hitam Agak Pudar -->
            <p class="text-gray-800 text-lg max-w-2xl mx-auto leading-relaxed">
                Kumpulan dokumentasi visual kegiatan belajar mengajar, ekstrakurikuler, dan prestasi membanggakan siswa SMK Tadika Pertiwi.
            </p>
        </header>

        <!-- GALLERY GRID -->
        <div class="gallery-grid">
            <?php 
            $index = 0;
            if (empty($galeri_per_kategori)): 
            ?>
                <div class="col-span-full text-center py-20 text-gray-400 bg-white rounded-2xl border border-dashed border-gray-200 animate-fade-up">
                    <div class="text-6xl mb-4 opacity-50">📷</div>
                    <p class="text-lg font-medium">Belum ada foto galeri.</p>
                </div>
            <?php else: ?>
                <?php foreach ($galeri_per_kategori as $kat): 
                    $index++;
                    // Calculate stagger delay dynamically based on loop index
                    $delay_class = $index % 3 == 0 ? 'stagger-1' : ($index % 3 == 1 ? 'stagger-2' : 'stagger-3');
                ?>
                
                <!-- Category Section -->
                <div class="col-span-full mb-12 animate-fade-up <?php echo $delay_class; ?>">
                    <div class="flex items-center gap-4 mb-6 border-b border-gray-200 pb-2">
                        <span class="bg-maroon-700 text-white text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider shadow-sm">
                            <?= htmlspecialchars($kat['judul']) ?>
                        </span>
                        <!-- DIUBAH: Nama kategori ditambahkan di samping badge dengan warna HITAM -->
                        <span class="text-black font-semibold text-base tracking-wide">
                            <?= htmlspecialchars($kat['judul']) ?>
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-6">
                        <?php foreach ($kat['items'] as $foto): ?>
                            <?php $path="uploads/".$foto['file']; ?>
                            <article class="photo-card animate-scale" onclick="openModal('<?= $path ?>', '<?= htmlspecialchars($foto['foto_judul']) ?>')">
                                <img src="<?= $path ?>" alt="<?= htmlspecialchars($foto['foto_judul']) ?>" loading="lazy">
                                
                                <div class="photo-overlay text-white">
                                    <!-- Overlay tetap putih agar kontras dengan foto -->
                                    <h3 class="text-lg font-bold leading-tight"><?= htmlspecialchars($foto['foto_judul']) ?></h3>
                                    <?php if ($foto['post_judul']): ?>
                                        <p class="text-sm opacity-90 mt-1 bg-white/20 inline-block px-2 py-1 rounded text-xs backdrop-blur-sm">
                                            <?= htmlspecialchars($foto['post_judul']) ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </main>

    <!-- FOOTER -->
    <footer class="bg-white border-t border-gray-100 py-8 mt-12">
        <div class="max-w-7xl mx-auto px-6 text-center">
            <!-- DIUBAH: Footer Hitam -->
            <p class="text-sm text-gray-900">
                &copy; <?= date('Y') ?> SMK Tadika Pertiwi. All Rights Reserved.
            </p>
        </div>
    </footer>

    <!-- MODAL OVERLAY -->
    <div id="imageModal" class="modal-overlay fixed inset-0 z-[100] hidden items-center justify-center p-4 opacity-0 transition-opacity duration-300" onclick="closeModal(event)">
        
        <!-- Modal Content -->
        <div class="relative max-w-5xl w-full">
            <!-- Close Button -->
            <button onclick="closeModal(event)" class="absolute -top-12 -right-4 bg-white/10 hover:bg-white/30 text-white w-10 h-10 rounded-full flex items-center justify-center transition z-50 backdrop-blur-md">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>

            <div class="bg-white rounded-2xl shadow-2xl overflow-hidden modal-content ring-1 ring-black/5">
                <img id="modalImage" src="" alt="Full Screen" class="w-full max-h-[80vh] object-contain">
                
                <div class="bg-gradient-to-r from-gray-900 to-gray-800 p-6 text-center">
                    <h3 id="modalCaption" class="text-white font-medium text-lg"></h3>
                </div>
            </div>
        </div>
    </div>

    <!-- SCRIPTS (DIPERBAIKI: Error Double Declaration variabel caption) -->
    <script>
        // Modal Logic
        function openModal(src, captionText) {
            const modal = document.getElementById('imageModal');
            const img = document.getElementById('modalImage');
            const captionEl = document.getElementById('modalCaption');
            
            img.src = src;
            captionEl.textContent = captionText; // Diperbaiki: dari caption menjadi captionText
            
            modal.classList.remove('hidden');
            // Small timeout to allow display block to apply before opacity transition
            requestAnimationFrame(() => {
                modal.classList.remove('opacity-0');
            });
        }

        function closeModal(event) {
            // Close only if background is clicked
            if (event.target.id === 'imageModal') {
                const modal = document.getElementById('imageModal');
                modal.classList.add('opacity-0');
                setTimeout(() => {
                    modal.classList.add('hidden');
                }, 300);
            }
        }

        // Keyboard Accessibility
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeModal({target: document.getElementById('imageModal')});
        });
    </script>
</body>
</html>