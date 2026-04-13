<?php
session_start();
require_once "koneksi.php";

if (!isset($koneksi) || !$koneksi) {
    die("Koneksi database tidak tersedia.");
}

 $page = $_GET['page'] ?? 'profil';

if ($page === 'visi-misi') {
    $judul_profile_db = 'Visi & Misi';
    $judul_halaman    = 'Visi & Misi';
    $title_tag        = 'Visi & Misi - SMK Tadika Pertiwi';
} else {
    $judul_profile_db = 'Profil';
    $judul_halaman    = 'Profil Sekolah';
    $title_tag        = 'Profil Sekolah - SMK Tadika Pertiwi';
}

 $stmt = mysqli_prepare($koneksi, "SELECT isi, created_at FROM profile WHERE judul = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $judul_profile_db);
mysqli_stmt_execute($stmt);
 $result = mysqli_stmt_get_result($stmt);
 $data   = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Foto gedung sekolah di-embed langsung sebagai base64 agar selalu muncul
 $gedung_base64 = 'data:image/jpeg;base64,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';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($title_tag); ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap');

:root {
    --maroon: #7f1d1d;
    --maroon-dark: #6b1414;
    --maroon-light: #991b1b;
    --maroon-soft: #fef2f2;
    --maroon-medium: #fecaca;

    --text-main: #1f2937;
    --text-muted: #6b7280;
    --text-light: #9ca3af;

    --radius-sm: 8px;
    --radius-md: 12px;
    --radius-lg: 16px;
    --radius-xl: 24px;
    
    --shadow-sm: 0 2px 8px rgba(127,29,29,0.08);
    --shadow-md: 0 8px 20px rgba(127,29,29,0.12);
    --shadow-lg: 0 18px 40px rgba(127,29,29,0.18);
    --shadow-xl: 0 25px 50px rgba(127,29,29,0.25);
}

* { 
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: 'Inter', system-ui, -apple-system, sans-serif;
    background: linear-gradient(135deg, #ffffff 0%, #fffbfb 25%, #fff5f5 50%, #fef2f2 75%, #fef2f2 100%);
    background-attachment: fixed;
    color: var(--text-main);
    font-size: 15px;
    line-height: 1.7;
    overflow-x: hidden;
}

a { 
    text-decoration: none; 
    color: inherit;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

/* ================= ANIMATIONS ================= */
@keyframes fadeInDown { from { opacity: 0; transform: translateY(-30px); } to { opacity: 1; transform: translateY(0); } }
@keyframes fadeInUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
@keyframes fadeInLeft { from { opacity: 0; transform: translateX(-30px); } to { opacity: 1; transform: translateX(0); } }
@keyframes fadeInRight { from { opacity: 0; transform: translateX(30px); } to { opacity: 1; transform: translateX(0); } }
@keyframes scaleIn { from { opacity: 0; transform: scale(0.9); } to { opacity: 1; transform: scale(1); } }
@keyframes slideInFromTop { from { opacity: 0; transform: translateY(-100%); } to { opacity: 1; transform: translateY(0); } }
@keyframes shine { to { background-position: 200% center; } }
@keyframes gradient { 0% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } 100% { background-position: 0% 50%; } }
@keyframes pulse { 0%, 100% { opacity: 1; transform: scale(1); } 50% { opacity: 0.8; transform: scale(1.05); } }

.animate-fadeInDown { animation: fadeInDown 0.6s ease-out forwards; }
.animate-fadeInUp { animation: fadeInUp 0.6s ease-out forwards; }
.animate-fadeInLeft { animation: fadeInLeft 0.6s ease-out forwards; }
.animate-fadeInRight { animation: fadeInRight 0.6s ease-out forwards; }
.animate-scaleIn { animation: scaleIn 0.5s ease-out forwards; }

.delay-100 { animation-delay: 0.1s; opacity: 0; }
.delay-200 { animation-delay: 0.2s; opacity: 0; }
.delay-300 { animation-delay: 0.3s; opacity: 0; }
.delay-400 { animation-delay: 0.4s; opacity: 0; }
.delay-500 { animation-delay: 0.5s; opacity: 0; }

/* ================= HEADER ================= */
.site-header {
    background: linear-gradient(135deg, #6b1414, #7f1d1d, #991b1b, #7f1d1d);
    background-size: 300% 300%;
    animation: gradient 8s ease infinite;
    color: #ffffff;
    position: sticky;
    top: 0;
    z-index: 1000;
    box-shadow: 0 8px 32px rgba(127,29,29,0.4);
    backdrop-filter: blur(10px);
    border-bottom: 2px solid rgba(255,255,255,0.1);
    animation: slideInFromTop 0.8s ease-out;
}

.site-header-inner {
    max-width: 1200px;
    margin: auto;
    padding: 16px 24px;
}

.top-bar {
    display: flex;
    align-items: center;
    gap: 20px;
    animation: fadeInDown 0.8s ease-out 0.2s backwards;
}

.logo-wrap {
    display: flex;
    align-items: center;
    gap: 20px;
    cursor: pointer;
    transition: transform 0.3s ease;
}

.logo-wrap:hover { transform: translateX(5px); }

.logo-box {
    width: 85px;
    height: 85px;
    border-radius: 50%;
    background: linear-gradient(135deg, #ffffff, #fef2f2);
    overflow: hidden;
    box-shadow: 0 0 30px rgba(255,255,255,0.6), 0 0 60px rgba(255,255,255,0.4), inset 0 0 20px rgba(127,29,29,0.1);
    border: 3px solid rgba(255,255,255,0.3);
    position: relative;
    flex-shrink: 0;
}

.logo-box img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    position: relative;
    z-index: 1;
}

.school-text { flex: 1; }
.school-text span { display: block; line-height: 1.4; }

.school-text span:first-child {
    font-size: 24px;
    font-weight: 800;
    letter-spacing: -0.5px;
    text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
    background: linear-gradient(90deg, #ffffff, #fecaca, #ffffff);
    background-size: 200% auto;
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    animation: shine 4s linear infinite;
}

.school-text span:nth-child(2) { font-size: 14px; color: #fecaca; font-weight: 500; margin-top: 2px; }
.school-text span:nth-child(3) { font-size: 13px; color: rgba(255,255,255,0.8); font-weight: 400; }

.top-right {
    margin-left: auto;
    text-align: right;
    background: rgba(255,255,255,0.15);
    backdrop-filter: blur(10px);
    padding: 10px 16px;
    border-radius: var(--radius-md);
    border: 1px solid rgba(255,255,255,0.2);
    box-shadow: var(--shadow-sm);
}

.top-right i { margin-right: 6px; color: #fecaca; }
.top-right span { font-size: 11px; display: block; color: rgba(255,255,255,0.9); margin-bottom: 3px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600; }
.top-right strong { font-size: 13px; font-weight: 700; }

/* ================= NAVBAR ================= */
.navbar {
    margin-top: 14px;
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    padding-top: 14px;
    border-top: 1px solid rgba(255,255,255,0.15);
    animation: fadeInUp 0.8s ease-out 0.4s backwards;
}

.navbar > a, .nav-dropdown > a {
    padding: 10px 20px;
    border-radius: 12px;
    font-weight: 600;
    font-size: 14px;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
    background: rgba(255,255,255,0.08);
    border: 1px solid rgba(255,255,255,0.1);
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.navbar > a::before, .nav-dropdown > a::before {
    content: '';
    position: absolute;
    top: 0; left: -100%; width: 100%; height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.5s;
}

.navbar > a:hover::before, .nav-dropdown > a:hover::before { left: 100%; }

.navbar > a:hover, .nav-dropdown > a:hover {
    background: rgba(255,255,255,0.25);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(0,0,0,0.15);
    border-color: rgba(255,255,255,0.3);
}

.navbar > a i, .nav-dropdown > a i { font-size: 12px; }

.nav-dropdown { position: relative; }

.nav-dropdown-menu {
    position: absolute;
    top: calc(100% + 8px);
    left: 0;
    min-width: 220px;
    background: linear-gradient(135deg, #7f1d1d, #6b1414);
    border-radius: var(--radius-md);
    display: none;
    box-shadow: 0 20px 60px rgba(127,29,29,0.5);
    border: 1px solid rgba(255,255,255,0.15);
    overflow: hidden;
    backdrop-filter: blur(10px);
    animation: scaleIn 0.3s ease-out;
}

.nav-dropdown:hover .nav-dropdown-menu { display: block; }

.nav-dropdown-menu::before {
    content: '';
    position: absolute;
    top: -6px; left: 20px; width: 12px; height: 12px;
    background: #7f1d1d;
    transform: rotate(45deg);
    border-left: 1px solid rgba(255,255,255,0.15);
    border-top: 1px solid rgba(255,255,255,0.15);
}

.nav-dropdown-menu a {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 18px;
    color: #ffffff;
    font-weight: 500;
    font-size: 13px;
    transition: all 0.3s ease;
    border-bottom: 1px solid rgba(255,255,255,0.1);
}

.nav-dropdown-menu a:last-child { border-bottom: none; }
.nav-dropdown-menu a i { width: 20px; text-align: center; color: #fecaca; }
.nav-dropdown-menu a:hover { background: rgba(255,255,255,0.15); padding-left: 24px; }

/* ================= CONTENT ================= */
.page-container {
    max-width: 1000px;
    margin: 40px auto 60px;
    padding: 0 24px;
}

.breadcrumb {
    font-size: 13px;
    color: var(--text-muted);
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 8px;
    animation: fadeInLeft 0.6s ease-out 0.5s backwards;
    background: rgba(255,255,255,0.7);
    backdrop-filter: blur(10px);
    padding: 12px 20px;
    border-radius: var(--radius-md);
    border: 1px solid rgba(127,29,29,0.1);
    box-shadow: var(--shadow-sm);
}

.breadcrumb i { color: var(--maroon); font-size: 11px; }
.breadcrumb a { color: var(--maroon); font-weight: 600; padding: 4px 8px; border-radius: 6px; transition: all 0.3s ease; }
.breadcrumb a:hover { background: var(--maroon-soft); transform: translateX(2px); }
.breadcrumb span { color: var(--text-light); }

.page-card {
    background: #ffffff;
    border-radius: var(--radius-xl);
    padding: 48px;
    box-shadow: var(--shadow-xl);
    border: 1px solid rgba(127,29,29,0.08);
    position: relative;
    overflow: hidden;
    animation: scaleIn 0.6s ease-out 0.6s backwards;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

.page-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0; height: 6px;
    background: linear-gradient(90deg, var(--maroon-dark), var(--maroon), var(--maroon-light));
    background-size: 200% auto;
    animation: gradient 3s ease infinite;
    z-index: 2;
}

.page-card::after {
    content: '';
    position: absolute;
    top: 0; right: 0; width: 300px; height: 300px;
    background: radial-gradient(circle, rgba(127,29,29,0.03) 0%, transparent 70%);
    border-radius: 50%;
    pointer-events: none;
}

.page-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 30px 60px rgba(127,29,29,0.2);
}

/* ================= FULL IMAGE DI DALAM CARD ================= */
.card-full-image {
    width: calc(100% + 96px);
    margin-left: -48px;
    margin-top: -48px;
    margin-bottom: 30px;
    position: relative;
    display: block;
    border-radius: 0;
    background: #1a1a1a;
    height: auto;
    line-height: 0;
}

.card-full-image img {
    width: 100%;
    height: auto;
    display: block;
    object-fit: contain;
    object-position: center center;
    transition: transform 6s ease;
    max-height: 420px;
    background: #f0f0f0;
}

.card-full-image:hover img {
    transform: scale(1.02);
}

/* Label overlay di pojok kiri bawah foto */
.card-full-image .img-label {
    position: absolute;
    bottom: 0; left: 0;
    background: linear-gradient(90deg, rgba(107,20,20,0.85), transparent);
    color: #fff;
    padding: 10px 24px 10px 16px;
    font-size: 13px;
    font-weight: 600;
    letter-spacing: 0.5px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.card-full-image .img-label i { font-size: 12px; color: #fecaca; }

/* Garis bawah foto sebagai separator */
.card-full-image::after {
    content: '';
    position: absolute;
    bottom: 0; left: 0; right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--maroon-dark), var(--maroon), var(--maroon-light));
    pointer-events: none;
}
/* ================= END FULL IMAGE DI DALAM CARD ================= */

.page-title-wrapper {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 20px;
    padding-bottom: 20px;
    border-bottom: 2px solid var(--maroon-soft);
}

.page-title-icon {
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, var(--maroon), var(--maroon-light));
    border-radius: var(--radius-md);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    font-size: 28px;
    box-shadow: var(--shadow-md);
    animation: pulse 2s ease-in-out infinite;
}

.page-title {
    font-family: 'Playfair Display', serif;
    font-size: 32px;
    font-weight: 800;
    background: linear-gradient(135deg, var(--maroon-dark), var(--maroon), var(--maroon-light));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    line-height: 1.2;
    margin: 0;
}

.page-meta {
    display: flex;
    align-items: center;
    gap: 20px;
    font-size: 13px;
    color: var(--text-muted);
    margin-bottom: 32px;
    padding: 12px 20px;
    background: var(--maroon-soft);
    border-radius: var(--radius-md);
    border-left: 4px solid var(--maroon);
}

.page-meta i { color: var(--maroon); margin-right: 6px; }
.page-meta span { display: flex; align-items: center; gap: 4px; }

.page-content {
    font-size: 16px;
    line-height: 2;
    color: var(--text-main);
    animation: fadeInUp 0.6s ease-out 0.8s backwards;
}

.page-content p { margin-bottom: 20px; text-align: justify; }
.page-content strong { color: var(--maroon); font-weight: 700; }
.page-content em { color: var(--text-muted); font-style: italic; }

/* Empty State */
.empty-state {
    text-align: center;
    padding: 60px 20px;
    animation: fadeInUp 0.6s ease-out 0.8s backwards;
}

.empty-state-icon {
    width: 120px;
    height: 120px;
    background: linear-gradient(135deg, var(--maroon-soft), #ffffff);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 24px;
    box-shadow: var(--shadow-md);
}

.empty-state-icon i { font-size: 48px; color: var(--maroon); }
.empty-state h3 { font-size: 20px; color: var(--text-main); margin-bottom: 12px; font-weight: 700; }
.empty-state p { color: var(--text-muted); font-size: 14px; }

/* ================= FOOTER ================= */
.site-footer {
    background: linear-gradient(135deg, #ffffff, #fffbfb);
    border-top: 2px solid var(--maroon-soft);
    padding: 32px 0;
    margin-top: 60px;
    box-shadow: 0 -8px 32px rgba(127,29,29,0.08);
    animation: fadeInUp 0.6s ease-out 1s backwards;
}

.site-footer-inner { max-width: 1200px; margin: auto; padding: 0 24px; }

.footer-content {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 40px;
    margin-bottom: 32px;
}

.footer-section h4 { font-size: 16px; font-weight: 700; color: var(--maroon); margin-bottom: 16px; display: flex; align-items: center; gap: 8px; }
.footer-section h4 i { font-size: 18px; }
.footer-section p, .footer-section ul { font-size: 13px; color: var(--text-muted); line-height: 1.8; }
.footer-section ul { list-style: none; }
.footer-section ul li { margin-bottom: 10px; padding-left: 20px; position: relative; }
.footer-section ul li::before { content: '\f054'; font-family: 'Font Awesome 6 Free'; font-weight: 900; position: absolute; left: 0; color: var(--maroon); font-size: 10px; }

.footer-bottom {
    padding-top: 24px;
    border-top: 1px solid rgba(127,29,29,0.1);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
    font-size: 13px;
}

.footer-bottom-left { display: flex; align-items: center; gap: 12px; color: var(--maroon); font-weight: 600; }
.footer-bottom-left i { font-size: 16px; }
.footer-bottom-right { color: var(--text-muted); }
.footer-bottom-right span { margin: 0 8px; color: var(--maroon); }

/* ================= RESPONSIVE ================= */
@media (max-width: 768px) {
    .top-bar { flex-direction: column; align-items: flex-start; }
    .top-right { margin-left: 0; width: 100%; }
    .logo-box { width: 70px; height: 70px; }
    .school-text span:first-child { font-size: 20px; }
    .school-text span:nth-child(2) { font-size: 13px; }
    .navbar { flex-direction: column; gap: 6px; }
    .navbar > a, .nav-dropdown > a { width: 100%; }
    
    .page-card { padding: 28px 20px; }
    .card-full-image {
        width: calc(100% + 40px);
        margin-left: -20px;
        margin-top: -28px;
        height: auto;
    }
    .card-full-image img {
        max-height: 220px;
        object-fit: contain;
    }
    
    .page-title { font-size: 24px; }
    .footer-content { grid-template-columns: 1fr; }
    .footer-bottom { flex-direction: column; text-align: center; }
}

/* ================= SCROLL TO TOP BUTTON ================= */
.scroll-to-top {
    position: fixed;
    bottom: 30px; right: 30px;
    width: 50px; height: 50px;
    background: linear-gradient(135deg, var(--maroon), var(--maroon-light));
    color: white;
    border: none;
    border-radius: 50%;
    cursor: pointer;
    display: none;
    align-items: center;
    justify-content: center;
    box-shadow: var(--shadow-lg);
    transition: all 0.3s ease;
    z-index: 999;
    animation: fadeInUp 0.4s ease-out;
}

.scroll-to-top:hover { transform: translateY(-5px); box-shadow: 0 30px 60px rgba(127,29,29,0.3); }
.scroll-to-top i { font-size: 20px; }
.scroll-to-top.show { display: flex; }
</style>
</head>

<body>

<!-- Scroll to Top Button -->
<button class="scroll-to-top" onclick="window.scrollTo({top: 0, behavior: 'smooth'})">
    <i class="fas fa-arrow-up"></i>
</button>

<header class="site-header">
    <div class="site-header-inner">
        <div class="top-bar">
            <a href="index.php" class="logo-wrap">
                <div class="logo-box">
                    <img src="uploads/logoTPkuning.png" alt="Logo SMK Tadika Pertiwi">
                </div>
                <div class="school-text">
                    <span>SMK TADIKA PERTIWI</span>
                    <span><i class="fas fa-briefcase"></i> Bisnis Manajemen • <i class="fas fa-laptop-code"></i> Teknik Informatika</span>
                    <span><i class="fas fa-map-marker-alt"></i> Depok</span>
                </div>
            </a>
            <div class="top-right">
                <span><i class="fas fa-calendar-alt"></i> Tahun Pelajaran</span>
                <strong><?= date('Y'); ?>/<?= date('Y')+1; ?></strong>
            </div>
        </div>

        <nav class="navbar">
            <a href="index.php"><i class="fas fa-home"></i> Beranda</a>
            <div class="nav-dropdown">
                <a href="#"><i class="fas fa-info-circle"></i> Profil <i class="fas fa-chevron-down"></i></a>
                <div class="nav-dropdown-menu">
                    <a href="profil.php?page=profil"><i class="fas fa-school"></i> Profil Sekolah</a>
                    <a href="profil.php?page=visi-misi"><i class="fas fa-bullseye"></i> Visi & Misi</a>
                </div>
            </div>
            <a href="galery.php"><i class="fas fa-images"></i> Galeri</a>
            <a href="peta_sekolah.php"><i class="fas fa-map-marked-alt"></i> Peta Sekolah</a>
        </nav>
    </div>
</header>

<div class="page-container">
    <div class="breadcrumb">
        <i class="fas fa-home"></i>
        <a href="index.php">Beranda</a> 
        <i class="fas fa-chevron-right"></i>
        <span><?= htmlspecialchars($judul_halaman); ?></span>
    </div>

    <div class="page-card">
        
        <!-- ========================================== -->
        <!-- 1. JUDUL HALAMAN (DIPISAHKAN DI ATAS)      -->
        <!-- ========================================== -->
        <div class="page-title-wrapper">
            <div class="page-title-icon">
                <?php if ($page === 'visi-misi'): ?>
                    <i class="fas fa-bullseye"></i>
                <?php else: ?>
                    <i class="fas fa-school"></i>
                <?php endif; ?>
            </div>
            <h1 class="page-title"><?= htmlspecialchars($judul_halaman); ?></h1>
        </div>

        <!-- ========================================== -->
        <!-- 2. FOTO GEDUNG FULL — HANYA MUNCUL DI PROFIL SEKOLAH -->
        <!-- ========================================== -->
        <?php if ($page !== 'visi-misi'): ?>
        <div class="card-full-image">
            <img src="<?= $gedung_base64; ?>" alt="Gedung SMK Tadika Pertiwi">
            <div class="img-label">
                <i class="fas fa-school"></i> Gedung SMK Tadika Pertiwi
            </div>
        </div>
        <?php endif; ?>
        <!-- ========================================== -->

        <!-- ========================================== -->
        <!-- 3. META & KONTEN PENJELASAN (DI BAWAH FOTO)-->
        <!-- ========================================== -->
        <?php if ($data): ?>
            <div class="page-meta">
                <span><i class="fas fa-clock"></i> Diperbarui: <?= htmlspecialchars(date('d F Y', strtotime($data['created_at']))); ?></span>
                <span><i class="fas fa-user-shield"></i> Admin</span>
            </div>
            <div class="page-content">
                <?= nl2br(htmlspecialchars($data['isi'])); ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon"><i class="fas fa-file-excel"></i></div>
                <h3>Konten Belum Tersedia</h3>
                <p>Mohon maaf, konten untuk halaman ini sedang dalam proses pengembangan.</p>
            </div>
        <?php endif; ?>
        <!-- ========================================== -->

</div>

<footer class="site-footer">
    <div class="site-footer-inner">
        <div class="footer-content">
            <div class="footer-section">
                <h4><i class="fas fa-school"></i> SMK Tadika Pertiwi</h4>
                <p>Lembaga pendidikan menengah kejuruan yang berkomitmen menghasilkan lulusan berkualitas di bidang Bisnis Manajemen dan Teknik Informatika.</p>
            </div>
            <div class="footer-section">
                <h4><i class="fas fa-link"></i> Tautan Cepat</h4>
                <ul>
                    <li><a href="index.php">Beranda</a></li>
                    <li><a href="profil.php?page=profil">Profil Sekolah</a></li>
                    <li><a href="profil.php?page=visi-misi">Visi & Misi</a></li>
                    <li><a href="galery.php">Galeri</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h4><i class="fas fa-address-card"></i> Kontak</h4>
                <p><i class="fas fa-map-marker-alt"></i> Depok, Jawa Barat<br><i class="fas fa-envelope"></i> info@smktadikapertiwi.sch.id<br><i class="fas fa-phone"></i> (021) xxxx-xxxx</p>
            </div>
        </div>
        <div class="footer-bottom">
            <div class="footer-bottom-left"><i class="fas fa-copyright"></i> <?= date('Y'); ?> SMK Tadika Pertiwi</div>
            <div class="footer-bottom-right">Website Resmi Sekolah <span>•</span> Developed with <i class="fas fa-heart" style="color: var(--maroon);"></i></div>
        </div>
    </div>
</footer>

<script>
window.addEventListener('scroll', function() {
    const scrollBtn = document.querySelector('.scroll-to-top');
    if (window.pageYOffset > 300) { scrollBtn.classList.add('show'); } 
    else { scrollBtn.classList.remove('show'); }
});

document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) { target.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
    });
});

const observerOptions = { threshold: 0.1, rootMargin: '0px 0px -50px 0px' };
const observer = new IntersectionObserver(function(entries) {
    entries.forEach(entry => {
        if (entry.isIntersecting) { entry.target.style.opacity = '1'; entry.target.style.transform = 'translateY(0)'; }
    });
}, observerOptions);

document.querySelectorAll('.page-card, .breadcrumb').forEach(el => { observer.observe(el); });
</script>

</body>
</html>