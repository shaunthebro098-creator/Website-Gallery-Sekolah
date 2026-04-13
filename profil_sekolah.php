<?php
// profil_sekolah.php
// VERSI FIX: OTOMATIS MEMBUAT TABEL DAN MENGISI DATA JIKA BELUM ADA

session_start();
require_once "koneksi.php";

// Pastikan koneksi ada
if (!isset($koneksi) || !$koneksi) {
    die("Koneksi database tidak tersedia.");
}

// Hanya admin yang boleh akses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

 $nama_admin = isset($_SESSION['username']) ? $_SESSION['username'] : 'Administrator';

// Helper aman
function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

// =========================
// 1. SETUP DATABASE OTOMATIS (Jika Tabel Belum Ada)
// =========================
 $table_exists = false;

// Cek apakah tabel 'profil_sekolah' ada
 $cek_tabel = mysqli_query($koneksi, "SHOW TABLES LIKE 'profil_sekolah'");
if ($cek_tabel && mysqli_num_rows($cek_tabel) > 0) {
    $table_exists = true;
}

// Jika tabel tidak ada, buat SEKARANG
if (!$table_exists) {
    // Query Membuat Tabel
    $sql_create = "CREATE TABLE profil_sekolah (
        id INT AUTO_INCREMENT PRIMARY KEY,
        isi_profil TEXT,
        visi TEXT,
        misi TEXT,
        tujuan TEXT
    )";
    
    if (mysqli_query($koneksi, $sql_create)) {
        // Tabel berhasil dibuat, sekarang ISI DATA DEFAULT-nya
        $sql_insert = "INSERT INTO profil_sekolah (isi_profil, visi, misi, tujuan) VALUES (?, ?, ?, ?)";
        
        $default_profil = "SMK Tadika Pertiwi adalah lembaga pendidikan yang berdedikasi mencetak generasi unggul dan berkarakter. Kami menyediakan lingkungan belajar yang kondusif, fasilitas modern, dan tenaga pengajar profesional. Dengan kurikulum yang berbasis teknologi dan industri, kami siap mengantarkan siswa menuju masa depan yang cerah.";
        
        $default_visi   = "Menjadi SMK unggulan berbasis teknologi dan berkarakter profetis.";
        
        $default_misi   = "1. Melaksanakan pembelajaran dan bimbingan secara efektif.\n2. Menumbuhkan semangat keunggulan secara intensif.\n3. Mendorong dan membantu setiap siswa untuk mengenali potensi dirinya.\n4. Mengembangkan kehidupan dan budaya sekolah yang sehat.";
        
        $default_tujuan = "Mencetak lulusan yang kompeten, produktif, siap kerja, dan berwirausaha.";
        
        $stmt = mysqli_prepare($koneksi, $sql_insert);
        mysqli_stmt_bind_param($stmt, "ssss", $default_profil, $default_visi, $default_misi, $default_tujuan);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        
        $table_exists = true;
    }
}

// =========================
// 2. HANDLE SIMPAN & HAPUS
// =========================
 $msg_success = "";
 $msg_error   = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    if (!$table_exists) {
        $msg_error = "Gagal inisialisasi database.";
    } else {
        
        $action = $_POST['action'];

        // --- SIMPAN PROFIL ---
        if ($action === 'simpan_profil') {
            $isi_profil = trim($_POST['isi_profil'] ?? '');
            
            $sql = "UPDATE profil_sekolah SET isi_profil=? WHERE id=1";
            $stmt = mysqli_prepare($koneksi, $sql);
            mysqli_stmt_bind_param($stmt, "s", $isi_profil);
            
            if (mysqli_stmt_execute($stmt)) {
                $msg_success = "Profil Sekolah berhasil disimpan.";
            } else {
                $msg_error = "Gagal menyimpan profil: " . e(mysqli_error($koneksi));
            }
            mysqli_stmt_close($stmt);

        // --- SIMPAN VISI MISI ---
        } elseif ($action === 'simpan_visi') {
            $visi   = trim($_POST['visi'] ?? '');
            $misi   = trim($_POST['misi'] ?? '');
            $tujuan = trim($_POST['tujuan'] ?? '');

            $sql = "UPDATE profil_sekolah SET visi=?, misi=?, tujuan=? WHERE id=1";
            $stmt = mysqli_prepare($koneksi, $sql);
            mysqli_stmt_bind_param($stmt, "sss", $visi, $misi, $tujuan);

            if (mysqli_stmt_execute($stmt)) {
                $msg_success = "Visi & Misi berhasil disimpan.";
            } else {
                $msg_error = "Gagal menyimpan visi misi: " . e(mysqli_error($koneksi));
            }
            mysqli_stmt_close($stmt);

        // --- HAPUS PROFIL ---
        } elseif ($action === 'hapus_profil') {
            $sql = "UPDATE profil_sekolah SET isi_profil = '' WHERE id=1";
            if (mysqli_query($koneksi, $sql)) {
                $msg_success = "Isi Profil Sekolah telah dihapus (dikosongkan).";
            } else {
                $msg_error = "Gagal menghapus data.";
            }

        // --- HAPUS VISI MISI ---
        } elseif ($action === 'hapus_visi') {
            $sql = "UPDATE profil_sekolah SET visi='', misi='', tujuan='' WHERE id=1";
            if (mysqli_query($koneksi, $sql)) {
                $msg_success = "Visi, Misi, dan Tujuan telah dihapus (dikosongkan).";
            } else {
                $msg_error = "Gagal menghapus data.";
            }
        }
    }
}

// =========================
// 3. AMBIL DATA SAAT INI
// =========================
 $data = [
    'isi_profil' => '',
    'visi'       => '',
    'misi'       => '',
    'tujuan'     => ''
];

if ($table_exists) {
    $q = mysqli_query($koneksi, "SELECT * FROM profil_sekolah LIMIT 1");
    if ($q && mysqli_num_rows($q) > 0) {
        $data = mysqli_fetch_assoc($q);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Profil Sekolah - Admin</title>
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

        @keyframes slideInRight {
            from { opacity: 0; transform: translateX(20px); }
            to { opacity: 1; transform: translateX(0); }
        }

        /* Class untuk elemen yang akan dianimasikan */
        .animate-on-scroll {
            opacity: 0; /* Awalnya tersembunyi */
            animation-fill-mode: forwards;
            animation-timing-function: cubic-bezier(0.25, 1, 0.5, 1); /* Easing halus */
        }

        .anim-fade-up { animation-name: fadeInUp; }
        .anim-slide-right { animation-name: slideInRight; }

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
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-gradient-to-br from-red-900 to-rose-700 rounded-lg flex items-center justify-center text-white shadow-lg">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                </div>
                <div>
                    <h1 class="text-lg font-bold text-gray-900 leading-tight">Profil Sekolah</h1>
                    <p class="text-xs text-gray-500">Kelola Identitas, Visi, Misi, dan Tujuan</p>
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
                    <a href="index.php" target="_blank" class="px-3 py-2 rounded-lg text-sm font-medium text-white bg-rose-800 hover:bg-rose-900 shadow-md transition">Lihat Web</a>
                </div>
            </div>
        </div>
    </div>
</nav>

<main class="flex-grow max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full">

    <!-- NOTIFIKASI ERROR -->
    <?php if ($msg_error): ?>
        <div class="mb-6 rounded-xl border border-red-200 bg-red-50 text-red-800 px-4 py-3 text-sm shadow-sm flex items-start gap-3 animate-on-scroll anim-fade-up duration-700">
            <svg class="w-5 h-5 text-red-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <div>
                <div class="font-semibold mb-1">Terjadi kesalahan:</div>
                <span><?= e($msg_error) ?></span>
            </div>
        </div>
    <?php endif; ?>

    <!-- NOTIFIKASI SUKSES -->
    <?php if ($msg_success): ?>
        <div class="mb-6 rounded-xl border border-green-200 bg-green-50 text-green-800 px-4 py-3 text-sm shadow-sm flex items-center gap-3 animate-on-scroll anim-fade-up duration-700">
            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span class="font-medium"><?= e($msg_success) ?></span>
        </div>
    <?php endif; ?>

    <!-- MAIN CONTAINER WITH TABS -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden animate-on-scroll anim-fade-up duration-700 delay-100">
        
        <!-- CUSTOM TABS -->
        <div class="flex border-b border-gray-200 bg-gray-50/50">
            <button onclick="switchTab('tab-profil')" id="btn-tab-profil" class="flex-1 py-4 px-6 text-sm font-bold text-center transition-all duration-200 border-b-2 border-rose-700 text-rose-700 bg-white">
                <span class="flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"></path></svg>
                    Profil Sekolah
                </span>
            </button>
            <button onclick="switchTab('tab-visi')" id="btn-tab-visi" class="flex-1 py-4 px-6 text-sm font-bold text-center transition-all duration-200 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:bg-gray-50">
                <span class="flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                    Visi & Misi
                </span>
            </button>
        </div>

        <!-- CONTENT: TAB PROFIL -->
        <div id="tab-profil" class="p-6 md:p-8 animate-on-scroll anim-slide-right duration-1000 delay-100">
            <div class="max-w-4xl mx-auto">
                <div class="mb-6">
                    <h2 class="text-2xl font-bold text-gray-900">Edit Profil Singkat</h2>
                    <p class="text-sm text-gray-500 mt-1">Bagian ini akan tampil di halaman depan (Hero Section).</p>
                </div>

                <form method="POST" class="space-y-6">
                    <input type="hidden" name="action" value="simpan_profil">
                    
                    <div>
                        <label for="isi_profil" class="block text-sm font-medium text-gray-700 mb-2">Isi Profil / Sambutan</label>
                        <div class="relative">
                            <textarea id="isi_profil" name="isi_profil" rows="12" required
                                class="input-focus w-full px-4 py-3 rounded-xl bg-gray-50 border border-gray-300 text-gray-800 text-base leading-relaxed shadow-inner transition resize-none"
                                placeholder="Tuliskan sejarah singkat, sambutan kepala sekolah, atau deskripsi umum sekolah..."><?= e($data['isi_profil']) ?></textarea>
                            <div class="absolute bottom-3 right-3 text-xs text-gray-400 pointer-events-none select-none bg-white/80 px-2 rounded backdrop-blur">
                                Min. 50 kata
                            </div>
                        </div>
                    </div>

                    <div class="flex gap-4 pt-4 justify-end border-t border-gray-100 mt-8">
                        <button type="button" onclick="confirmDelete('profil')" 
                            class="px-5 py-2.5 rounded-lg text-sm font-medium border border-red-200 text-red-600 hover:bg-red-50 transition flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            Hapus Konten
                        </button>
                        <button type="submit" 
                            class="px-6 py-2.5 rounded-lg text-sm font-bold bg-rose-800 text-white hover:bg-rose-900 shadow-md hover:shadow-lg transition-all transform active:scale-95 flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path></svg>
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- CONTENT: TAB VISI MISI (SPLIT LAYOUT) -->
        <div id="tab-visi" class="p-6 md:p-8 hidden animate-on-scroll anim-slide-right duration-1000 delay-100">
            <div class="max-w-6xl mx-auto">
                <div class="mb-6">
                    <h2 class="text-2xl font-bold text-gray-900">Edit Visi, Misi & Tujuan</h2>
                    <p class="text-sm text-gray-500 mt-1">Informasi strategis sekolah untuk publik.</p>
                </div>

                <form method="POST" class="space-y-8">
                    <input type="hidden" name="action" value="simpan_visi">

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                        <!-- KOLOM KIRI: VISI -->
                        <div class="lg:col-span-5 space-y-4">
                            <div class="bg-rose-50/50 border border-rose-100 rounded-xl p-5 h-full">
                                <label for="visi" class="block text-xs font-bold text-rose-800 mb-2 uppercase tracking-wider flex items-center gap-2">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                                    Visi
                                </label>
                                <textarea id="visi" name="visi" rows="6"
                                    class="input-focus w-full px-4 py-3 rounded-xl bg-white border border-gray-300 text-gray-800 text-sm leading-relaxed shadow-sm transition resize-none"
                                    placeholder="Menjadi SMK unggulan..."><?= e($data['visi']) ?></textarea>
                            </div>
                        </div>

                        <!-- KOLOM KANAN: MISI & TUJUAN -->
                        <div class="lg:col-span-7 space-y-6">
                            <!-- MISI -->
                            <div>
                                <label for="misi" class="block text-xs font-bold text-rose-800 mb-2 uppercase tracking-wider flex items-center gap-2">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-3M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                                    Misi
                                </label>
                                <div class="relative">
                                    <textarea id="misi" name="misi" rows="5"
                                        class="input-focus w-full px-4 py-3 rounded-xl bg-gray-50 border border-gray-300 text-gray-800 text-sm leading-relaxed shadow-inner transition resize-none"
                                        placeholder="1. Melaksanakan pembelajaran...&#10;2. Menumbuhkan semangat..."><?= e($data['misi']) ?></textarea>
                                    <div class="absolute bottom-3 right-3 text-xs text-gray-400 pointer-events-none select-none bg-white/80 px-2 rounded backdrop-blur">
                                        Gunakan Enter untuk poin baru
                                    </div>
                                </div>
                            </div>

                            <!-- TUJUAN -->
                            <div>
                                <label for="tujuan" class="block text-xs font-bold text-rose-800 mb-2 uppercase tracking-wider flex items-center gap-2">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21v-8a2 2 0 012-2h14a2 2 0 012 2v8"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 11l7-7 7 7M5 19l7-7 7 7"></path></svg>
                                    Tujuan
                                </label>
                                <textarea id="tujuan" name="tujuan" rows="5"
                                    class="input-focus w-full px-4 py-3 rounded-xl bg-gray-50 border border-gray-300 text-gray-800 text-sm leading-relaxed shadow-inner transition resize-none"
                                    placeholder="Mencetak lulusan yang kompeten..."><?= e($data['tujuan']) ?></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="flex gap-4 pt-4 justify-end border-t border-gray-100 mt-8">
                        <button type="button" onclick="confirmDelete('visi')" 
                            class="px-5 py-2.5 rounded-lg text-sm font-medium border border-red-200 text-red-600 hover:bg-red-50 transition flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            Hapus Konten
                        </button>
                        <button type="submit" 
                            class="px-6 py-2.5 rounded-lg text-sm font-bold bg-rose-800 text-white hover:bg-rose-900 shadow-md hover:shadow-lg transition-all transform active:scale-95 flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path></svg>
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>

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

<!-- SCRIPT JS TABS & ACTIONS -->
<script>
    function switchTab(tabName) {
        // Hide contents
        document.getElementById('tab-profil').classList.add('hidden');
        document.getElementById('tab-visi').classList.add('hidden');
        
        const btnProfil = document.getElementById('btn-tab-profil');
        const btnVisi = document.getElementById('btn-tab-visi');
        
        // Reset styles
        const inactiveClass = "border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:bg-gray-50";
        const activeClass = "border-b-2 border-rose-700 text-rose-700 bg-white shadow-sm";
        
        btnProfil.className = "flex-1 py-4 px-6 text-sm font-bold text-center transition-all duration-200 " + inactiveClass;
        btnVisi.className = "flex-1 py-4 px-6 text-sm font-bold text-center transition-all duration-200 " + inactiveClass;

        if (tabName === 'tab-profil') {
            document.getElementById('tab-profil').classList.remove('hidden');
            btnProfil.className = "flex-1 py-4 px-6 text-sm font-bold text-center transition-all duration-200 " + activeClass;
        } else {
            document.getElementById('tab-visi').classList.remove('hidden');
            btnVisi.className = "flex-1 py-4 px-6 text-sm font-bold text-center transition-all duration-200 " + activeClass;
        }
    }

    function confirmDelete(type) {
        var msg = type === 'profil' 
            ? "Apakah Anda yakin ingin menghapus isi Profil Sekolah?" 
            : "Apakah Anda yakin ingin menghapus Visi, Misi, dan Tujuan?";
        
        if (confirm(msg)) {
            var form = document.createElement('form');
            form.method = 'POST';
            form.action = '';
            
            var inputAction = document.createElement('input');
            inputAction.type = 'hidden';
            inputAction.name = 'action';
            inputAction.value = type === 'profil' ? 'hapus_profil' : 'hapus_visi';
            
            form.appendChild(inputAction);
            document.body.appendChild(form);
            form.submit();
        }
    }
</script>

</body>
</html>