<?php
// dashboard_admin.php
session_start();

// Hanya admin yang boleh akses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

 $nama_admin = isset($_SESSION['username']) ? $_SESSION['username'] : 'Administrator';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Admin - Galeri Sekolah</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- Tailwind CSS (CDN) -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Google Fonts: Poppins (Modern Sans) & Playfair Display (Elegan) -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

    <style>
        /* Konfigurasi Font */
        body { font-family: 'Poppins', sans-serif; }
        h1, h2, h3, .font-serif { font-family: 'Playfair Display', serif; }

        /* ================= KEYFRAME ANIMATIONS ================= */
        
        /* Animasi Header Turun */
        @keyframes slideDownFade {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Animasi Konten Naik (Fade In Up) */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(40px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Kelas Utilitas Animasi */
        .animate-header {
            animation: slideDownFade 0.8s cubic-bezier(0.2, 0.8, 0.2, 1) forwards;
        }

        .animate-card {
            opacity: 0; /* Mulai tersembunyi */
            animation: fadeInUp 0.6s cubic-bezier(0.2, 0.8, 0.2, 1) forwards;
        }

        /* ================= CUSTOM STYLES ================= */
        
        /* Background Pattern Halus */
        .bg-pattern {
            background-color: #f9fafb; /* gray-50 */
            background-image: radial-gradient(#e11d48 0.5px, transparent 0.5px), radial-gradient(#e11d48 0.5px, #f9fafb 0.5px);
            background-size: 20px 20px;
            background-position: 0 0, 10px 10px;
            opacity: 1;
        }

        /* Card Hover Effect */
        .menu-card {
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        }
        .menu-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
        }

        /* Glass Effect untuk elemen tertentu */
        .glass-panel {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.5);
        }
    </style>
</head>
<!-- BACKGROUND UTAMA: Pattern Halus -->
<body class="bg-pattern text-gray-800 min-h-screen">

<!-- HEADER BAR -->
<!-- Menggunakan sticky top, backdrop blur, dan animasi masuk -->
<header class="sticky top-0 z-50 bg-rose-900/90 backdrop-blur-md text-white shadow-xl border-b border-rose-800 animate-header">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl md:text-3xl font-bold tracking-wide text-white drop-shadow-md">
                Dashboard Admin
            </h1>
            <p class="text-sm text-rose-200 mt-1 font-light">
                SMK Tadika Pertiwi &mdash; Panel Pengelolaan Konten
            </p>
        </div>
        <div class="flex flex-col md:items-end gap-3 text-sm">
            <div class="text-rose-100">
                Selamat datang, <span class="font-bold text-white border-b border-rose-400 pb-0.5"><?= htmlspecialchars($nama_admin) ?></span>
            </div>
            <div class="flex gap-2">
                <a href="index.php" target="_blank"
                   class="inline-flex items-center bg-white/10 hover:bg-white/20 text-white px-4 py-2 rounded-lg text-sm font-medium transition border border-white/10 backdrop-blur-sm">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                    Lihat Website
                </a>
                <a href="logout.php"
                   class="inline-flex items-center bg-red-800/80 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition border border-red-700 shadow-sm">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" /></svg>
                    Logout
                </a>
            </div>
        </div>
    </div>
</header>

<!-- KONTEN UTAMA -->
<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

    <!-- Info Ringkas Card -->
    <section class="mb-10 animate-card" style="animation-delay: 0.1s;">
        <div class="glass-panel rounded-2xl p-6 md:p-8 shadow-sm border border-rose-100 relative overflow-hidden">
            <!-- Dekorasi lingkaran latar -->
            <div class="absolute -right-10 -top-10 w-40 h-40 bg-rose-100 rounded-full opacity-50 blur-2xl pointer-events-none"></div>
            
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 relative z-10">
                <div>
                    <h2 class="text-2xl font-bold text-gray-900 mb-2">Ringkasan Aktivitas</h2>
                    <p class="text-gray-600 max-w-2xl leading-relaxed">
                        Selamat datang di panel kontrol. Gunakan menu di bawah ini untuk mengelola seluruh konten website sekolah, mulai dari profil, berita, hingga galeri foto terbaru.
                    </p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <div class="px-4 py-2 bg-rose-900 text-white rounded-lg text-xs font-bold shadow-md flex items-center">
                        <span class="w-2 h-2 bg-green-400 rounded-full mr-2 animate-pulse"></span>
                        STATUS: ONLINE
                    </div>
                    <div class="px-4 py-2 bg-white border border-gray-200 text-gray-600 rounded-lg text-xs font-bold shadow-sm">
                        <?= date('l, d F Y') ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

<!-- GRID MENU -->
<section>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">

        <!-- 1. Manajemen Admin -->
        <!-- Delay: 0.2s -->
        <a href="data_petugas.php" class="menu-card animate-card group bg-white rounded-2xl p-6 shadow-sm border border-gray-100 hover:border-rose-200 hover:shadow-rose-900/5 relative overflow-hidden" style="animation-delay: 0.2s;">
            <div class="absolute top-0 right-0 p-4 opacity-10 group-hover:opacity-20 transition transform group-hover:scale-110">
                <svg class="w-16 h-16 text-rose-900" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"></path></svg>
            </div>
            <div class="flex items-start justify-between mb-4">
                <div class="w-12 h-12 rounded-xl bg-rose-50 flex items-center justify-center text-rose-900 mb-3 group-hover:bg-rose-900 group-hover:text-white transition-colors duration-300">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                </div>
                <span class="text-[10px] font-bold tracking-widest text-rose-500 uppercase">System</span>
            </div>
            <h3 class="text-lg font-bold text-gray-800 group-hover:text-rose-900 transition">Manajemen Admin</h3>
            <p class="text-sm text-gray-500 mt-2 leading-relaxed">
                Atur akses login, tambah petugas baru, atau hapus akun yang tidak aktif.
            </p>
            <div class="mt-4 flex items-center text-xs font-bold text-rose-600 uppercase tracking-wide opacity-0 group-hover:opacity-100 transform translate-x-[-10px] group-hover:translate-x-0 transition-all duration-300">
                Buka Kelola <span class="ml-1">&rarr;</span>
            </div>
        </a>

        <!-- 2. Data Galeri -->
        <!-- Delay: 0.3s -->
        <a href="data_foto_galery.php" class="menu-card animate-card group bg-white rounded-2xl p-6 shadow-sm border border-gray-100 hover:border-rose-200 hover:shadow-rose-900/5 relative overflow-hidden" style="animation-delay: 0.3s;">
            <div class="absolute top-0 right-0 p-4 opacity-10 group-hover:opacity-20 transition transform group-hover:scale-110">
                <svg class="w-16 h-16 text-rose-900" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4 3a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V5a2 2 0 00-2-2H4zm12 12H4l4-8 3 6 2-4 3 6z" clip-rule="evenodd"></path></svg>
            </div>
            <div class="flex items-start justify-between mb-4">
                <div class="w-12 h-12 rounded-xl bg-rose-50 flex items-center justify-center text-rose-900 mb-3 group-hover:bg-rose-900 group-hover:text-white transition-colors duration-300">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                </div>
                <span class="text-[10px] font-bold tracking-widest text-rose-500 uppercase">Media</span>
            </div>
            <h3 class="text-lg font-bold text-gray-800 group-hover:text-rose-900 transition">Data Galeri</h3>
            <p class="text-sm text-gray-500 mt-2 leading-relaxed">
                Lihat dan kelola seluruh album foto yang telah diunggah ke sistem.
            </p>
            <div class="mt-4 flex items-center text-xs font-bold text-rose-600 uppercase tracking-wide opacity-0 group-hover:opacity-100 transform translate-x-[-10px] group-hover:translate-x-0 transition-all duration-300">
                Buka Galeri <span class="ml-1">&rarr;</span>
            </div>
        </a>

        <!-- 3. Kategori Galeri -->
        <!-- Delay: 0.4s -->
        <a href="kategori_galery.php" class="menu-card animate-card group bg-white rounded-2xl p-6 shadow-sm border border-gray-100 hover:border-rose-200 hover:shadow-rose-900/5 relative overflow-hidden" style="animation-delay: 0.4s;">
            <div class="absolute top-0 right-0 p-4 opacity-10 group-hover:opacity-20 transition transform group-hover:scale-110">
                <svg class="w-16 h-16 text-rose-900" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M17.707 9.293a1 1 0 010 1.414l-7 7a1 1 0 01-1.414 0l-7-7A.997.997 0 012 10V5a3 3 0 013-3h5c.256 0 .512.098.707.293l7 7zM5 6a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"></path></svg>
            </div>
            <div class="flex items-start justify-between mb-4">
                <div class="w-12 h-12 rounded-xl bg-rose-50 flex items-center justify-center text-rose-900 mb-3 group-hover:bg-rose-900 group-hover:text-white transition-colors duration-300">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path></svg>
                </div>
                <span class="text-[10px] font-bold tracking-widest text-rose-500 uppercase">Organize</span>
            </div>
            <h3 class="text-lg font-bold text-gray-800 group-hover:text-rose-900 transition">Kategori</h3>
            <p class="text-sm text-gray-500 mt-2 leading-relaxed">
                Buat atau edit kategori kegiatan seperti Ujian, Lomba, atau Hari Besar.
            </p>
            <div class="mt-4 flex items-center text-xs font-bold text-rose-600 uppercase tracking-wide opacity-0 group-hover:opacity-100 transform translate-x-[-10px] group-hover:translate-x-0 transition-all duration-300">
                Atur Label <span class="ml-1">&rarr;</span>
            </div>
        </a>

        <!-- 4. Agenda Sekolah -->
        <!-- Delay: 0.5s -->
        <a href="posts_agenda.php" class="menu-card animate-card group bg-white rounded-2xl p-6 shadow-sm border border-gray-100 hover:border-rose-200 hover:shadow-rose-900/5 relative overflow-hidden" style="animation-delay: 0.5s;">
            <div class="absolute top-0 right-0 p-4 opacity-10 group-hover:opacity-20 transition transform group-hover:scale-110">
                <svg class="w-16 h-16 text-rose-900" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"></path></svg>
            </div>
            <div class="flex items-start justify-between mb-4">
                <div class="w-12 h-12 rounded-xl bg-rose-50 flex items-center justify-center text-rose-900 mb-3 group-hover:bg-rose-900 group-hover:text-white transition-colors duration-300">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                </div>
                <span class="text-[10px] font-bold tracking-widest text-rose-500 uppercase">Schedule</span>
            </div>
            <h3 class="text-lg font-bold text-gray-800 group-hover:text-rose-900 transition">Agenda Sekolah</h3>
            <p class="text-sm text-gray-500 mt-2 leading-relaxed">
                Kelola jadwal kegiatan, rapat, ujian, dan event sekolah mendatang.
            </p>
            <div class="mt-4 flex items-center text-xs font-bold text-rose-600 uppercase tracking-wide opacity-0 group-hover:opacity-100 transform translate-x-[-10px] group-hover:translate-x-0 transition-all duration-300">
                Kelola Agenda <span class="ml-1">&rarr;</span>
            </div>
        </a>

        <!-- 5. Berita / Informasi -->
        <!-- Delay: 0.6s -->
        <a href="posts_manage.php" class="menu-card animate-card group bg-white rounded-2xl p-6 shadow-sm border border-gray-100 hover:border-rose-200 hover:shadow-rose-900/5 relative overflow-hidden" style="animation-delay: 0.6s;">
            <div class="absolute top-0 right-0 p-4 opacity-10 group-hover:opacity-20 transition transform group-hover:scale-110">
                <svg class="w-16 h-16 text-rose-900" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M2 5a2 2 0 012-2h8a2 2 0 012 2v10a2 2 0 002 2H4a2 2 0 01-2-2V5zm3 1h6v4H5V6zm6 6H5v2h6v-2z" clip-rule="evenodd"></path><path d="M15 7h1a2 2 0 012 2v5.5a1.5 1.5 0 01-3 0V9a1 1 0 00-1-1h-1v4.5a1.5 1.5 0 01-3 0V7z"></path></svg>
            </div>
            <div class="flex items-start justify-between mb-4">
                <div class="w-12 h-12 rounded-xl bg-rose-50 flex items-center justify-center text-rose-900 mb-3 group-hover:bg-rose-900 group-hover:text-white transition-colors duration-300">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"></path></svg>
                </div>
                <span class="text-[10px] font-bold tracking-widest text-rose-500 uppercase">Content</span>
            </div>
            <h3 class="text-lg font-bold text-gray-800 group-hover:text-rose-900 transition">Berita & Info</h3>
            <p class="text-sm text-gray-500 mt-2 leading-relaxed">
                Posting berita terbaru, artikel, dan pengumuman untuk sivitas akademika.
            </p>
            <div class="mt-4 flex items-center text-xs font-bold text-rose-600 uppercase tracking-wide opacity-0 group-hover:opacity-100 transform translate-x-[-10px] group-hover:translate-x-0 transition-all duration-300">
                Tulis Berita <span class="ml-1">&rarr;</span>
            </div>
        </a>

        <!-- 6. Profil & Visi Misi -->
        <!-- Delay: 0.7s -->
        <a href="profil_sekolah.php" class="menu-card animate-card group bg-white rounded-2xl p-6 shadow-sm border-2 border-rose-100 hover:border-rose-400 hover:shadow-rose-900/10 relative overflow-hidden" style="animation-delay: 0.7s;">
            <div class="absolute top-0 right-0 w-24 h-24 bg-rose-50 rounded-bl-full -mr-4 -mt-4 opacity-60 group-hover:scale-110 transition-transform duration-500"></div>
            
            <div class="flex items-start justify-between mb-4 relative z-10">
                <div class="w-12 h-12 rounded-xl bg-rose-100 flex items-center justify-center text-rose-800 mb-3 group-hover:bg-rose-800 group-hover:text-white transition-colors duration-300">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                </div>
                <span class="text-[10px] font-bold tracking-widest text-rose-500 uppercase">Identity</span>
            </div>
            <h3 class="text-lg font-bold text-gray-800 group-hover:text-rose-900 transition relative z-10">Profil Sekolah</h3>
            <p class="text-sm text-gray-500 mt-2 leading-relaxed relative z-10">
                Update sejarah, visi, misi, tujuan, dan data kepala sekolah.
            </p>
            <div class="mt-4 flex items-center text-xs font-bold text-rose-600 uppercase tracking-wide opacity-0 group-hover:opacity-100 transform translate-x-[-10px] group-hover:translate-x-0 transition-all duration-300 relative z-10">
                Edit Profil <span class="ml-1">&rarr;</span>
            </div>
        </a>

        <!-- 7. Tambah Foto -->
        <!-- Delay: 0.8s -->
        <a href="tambah_foto.php" class="menu-card animate-card group bg-white rounded-2xl p-6 shadow-sm border-2 border-blue-100 hover:border-blue-400 hover:shadow-blue-900/10 relative overflow-hidden" style="animation-delay: 0.8s;">
            <div class="absolute top-0 right-0 w-24 h-24 bg-blue-50 rounded-bl-full -mr-4 -mt-4 opacity-60 group-hover:scale-110 transition-transform duration-500"></div>
            
            <div class="flex items-start justify-between mb-4 relative z-10">
                <div class="w-12 h-12 rounded-xl bg-blue-100 flex items-center justify-center text-blue-800 mb-3 group-hover:bg-blue-800 group-hover:text-white transition-colors duration-300">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                </div>
                <span class="text-[10px] font-bold tracking-widest text-blue-500 uppercase">Upload</span>
            </div>
            <h3 class="text-lg font-bold text-gray-800 group-hover:text-blue-900 transition relative z-10">Tambah Foto</h3>
            <p class="text-sm text-gray-500 mt-2 leading-relaxed relative z-10">
                Upload dokumentasi kegiatan baru ke dalam album galeri.
            </p>
            <div class="mt-4 flex items-center text-xs font-bold text-blue-600 uppercase tracking-wide opacity-0 group-hover:opacity-100 transform translate-x-[-10px] group-hover:translate-x-0 transition-all duration-300 relative z-10">
                Upload Now <span class="ml-1">&rarr;</span>
            </div>
        </a>

        <!-- 8. Hapus / Kelola Foto -->
        <!-- Delay: 0.9s -->
        <a href="data_foto_galery.php" class="menu-card animate-card group bg-white rounded-2xl p-6 shadow-sm border-2 border-red-100 hover:border-red-400 hover:shadow-red-900/10 relative overflow-hidden" style="animation-delay: 0.9s;">
            <div class="absolute top-0 right-0 w-24 h-24 bg-red-50 rounded-bl-full -mr-4 -mt-4 opacity-60 group-hover:scale-110 transition-transform duration-500"></div>
            
            <div class="flex items-start justify-between mb-4 relative z-10">
                <div class="w-12 h-12 rounded-xl bg-red-100 flex items-center justify-center text-red-800 mb-3 group-hover:bg-red-800 group-hover:text-white transition-colors duration-300">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                </div>
                <span class="text-[10px] font-bold tracking-widest text-red-500 uppercase">Delete</span>
            </div>
            <h3 class="text-lg font-bold text-gray-800 group-hover:text-red-900 transition relative z-10">Hapus Foto</h3>
            <p class="text-sm text-gray-500 mt-2 leading-relaxed relative z-10">
                Akses cepat untuk membersihkan galeri dari foto yang tidak perlu.
            </p>
            <div class="mt-4 flex items-center text-xs font-bold text-red-600 uppercase tracking-wide opacity-0 group-hover:opacity-100 transform translate-x-[-10px] group-hover:translate-x-0 transition-all duration-300 relative z-10">
                Kelola Foto <span class="ml-1">&rarr;</span>
            </div>
        </a>

    </div>
</section>

</main>

<!-- FOOTER -->
<footer class="mt-16 border-t border-gray-200 bg-white/50 backdrop-blur-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex flex-col md:flex-row justify-between items-center text-sm text-gray-500 gap-4">
            <span>&copy; <?= date('Y') ?> SMK Tadika Pertiwi.</span>
            <span class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></span>
                Dashboard v2.0 • Elegance Theme
            </span>
        </div>
    </div>
</footer>

</body>
</html>