<?php
session_start();
require_once "koneksi.php";

// optional: kalau koneksi mau dicek
if (!isset($koneksi) || !$koneksi) {
    // die("Koneksi database tidak tersedia.");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Peta Lokasi Sekolah - SMK Tadika Pertiwi</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Poppins:wght@600;700;800&display=swap');

/* ================= ROOT WARNA ================= */
:root{
    --maroon-dark:#6b1414;
    --maroon:#7f1d1d;
    --maroon-light:#991b1b;
    --maroon-lighter:#b91c1c;

    --bg-main:#ffffff;
    --bg-soft:#fff5f5;
    --bg-gradient-start:#ffffff;
    --bg-gradient-mid:#fffbfb;
    --bg-gradient-end:#fef2f2;

    --card:#ffffff;
    --card-soft:#fffafa;

    --text-main:#1f2937;
    --text-muted:#6b7280;
    --text-light:#9ca3af;

    --border:#fee2e2;
    --border-medium:#fecaca;
    --accent:#7f1d1d;

    --shadow-sm: 0 2px 8px rgba(127,29,29,0.08);
    --shadow-md: 0 8px 20px rgba(127,29,29,0.12);
    --shadow-lg: 0 18px 40px rgba(127,29,29,0.18);
    --shadow-xl: 0 25px 50px rgba(127,29,29,0.25);

    --radius-sm: 8px;
    --radius-md: 12px;
    --radius-lg: 16px;
    --radius-xl: 24px;
    --radius-2xl: 32px;
}

/* ================= ANIMATIONS ================= */
@keyframes fadeInDown {
    from {
        opacity: 0;
        transform: translateY(-30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes fadeInLeft {
    from {
        opacity: 0;
        transform: translateX(-30px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

@keyframes fadeInRight {
    from {
        opacity: 0;
        transform: translateX(30px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

@keyframes scaleIn {
    from {
        opacity: 0;
        transform: scale(0.9);
    }
    to {
        opacity: 1;
        transform: scale(1);
    }
}

@keyframes slideInTop {
    from {
        opacity: 0;
        transform: translateY(-100%);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes gradient {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}

@keyframes float {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-10px); }
}

@keyframes pulse {
    0%, 100% {
        opacity: 1;
        transform: scale(1);
    }
    50% {
        opacity: 0.9;
        transform: scale(1.05);
    }
}

@keyframes shimmer {
    0% { background-position: -1000px 0; }
    100% { background-position: 1000px 0; }
}

@keyframes rotate {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

@keyframes bounce {
    0%, 100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-10px);
    }
}

.animate-fadeInDown {
    animation: fadeInDown 0.6s ease-out forwards;
}

.animate-fadeInUp {
    animation: fadeInUp 0.6s ease-out forwards;
}

.animate-fadeInLeft {
    animation: fadeInLeft 0.6s ease-out forwards;
}

.animate-fadeInRight {
    animation: fadeInRight 0.6s ease-out forwards;
}

.animate-scaleIn {
    animation: scaleIn 0.5s ease-out forwards;
}

.delay-100 { animation-delay: 0.1s; opacity: 0; }
.delay-200 { animation-delay: 0.2s; opacity: 0; }
.delay-300 { animation-delay: 0.3s; opacity: 0; }
.delay-400 { animation-delay: 0.4s; opacity: 0; }
.delay-500 { animation-delay: 0.5s; opacity: 0; }
.delay-600 { animation-delay: 0.6s; opacity: 0; }
.delay-700 { animation-delay: 0.7s; opacity: 0; }

/* ================= BASE ================= */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body{
    font-family: 'Inter', system-ui, -apple-system, sans-serif;
    background: linear-gradient(
        135deg,
        var(--bg-gradient-start) 0%,
        var(--bg-gradient-mid) 50%,
        var(--bg-gradient-end) 100%
    );
    background-attachment: fixed;
    color: var(--text-main);
    overflow-x: hidden;
}

/* ================= TOP MENU ================= */
.top-menu{
    padding: 16px 24px;
    background: linear-gradient(
        135deg,
        var(--maroon-dark),
        var(--maroon),
        var(--maroon-light),
        var(--maroon-lighter)
    );
    background-size: 300% 300%;
    animation: gradient 8s ease infinite;
    color: #ffffff;
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: sticky;
    top: 0;
    z-index: 1000;
    box-shadow: 0 8px 32px rgba(127,29,29,0.4);
    backdrop-filter: blur(10px);
    border-bottom: 2px solid rgba(255,255,255,0.1);
    animation: slideInTop 0.8s ease-out;
}

.top-menu-left{
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    align-items: center;
}

.top-menu-left a{
    color: #ffffff;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
    padding: 10px 20px;
    border-radius: var(--radius-md);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
    background: rgba(255,255,255,0.1);
    border: 1px solid rgba(255,255,255,0.15);
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.top-menu-left a::before{
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
    transition: left 0.5s;
}

.top-menu-left a:hover::before{
    left: 100%;
}

.top-menu-left a:hover{
    background: rgba(255,255,255,0.25);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(0,0,0,0.2);
    border-color: rgba(255,255,255,0.3);
}

.top-menu-left a i {
    font-size: 12px;
}

.top-menu-right{
    font-size: 13px;
    background: rgba(255,255,255,0.15);
    backdrop-filter: blur(10px);
    padding: 10px 18px;
    border-radius: var(--radius-md);
    border: 1px solid rgba(255,255,255,0.2);
    display: flex;
    align-items: center;
    gap: 8px;
    animation: fadeInRight 0.8s ease-out 0.2s backwards;
}

.top-menu-right i {
    color: #fecaca;
    font-size: 14px;
}

/* ================= PAGE HEADER ================= */
.page-header{
    max-width: 1100px;
    margin: 40px auto 20px;
    padding: 0 24px;
    animation: fadeInDown 0.8s ease-out 0.3s backwards;
}

.header-content {
    background: linear-gradient(135deg, rgba(255,255,255,0.95), rgba(255,255,255,0.85));
    backdrop-filter: blur(20px);
    border-radius: var(--radius-xl);
    padding: 36px 40px;
    box-shadow: var(--shadow-xl);
    border: 1px solid rgba(127,29,29,0.1);
    position: relative;
    overflow: hidden;
}

.header-content::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 5px;
    background: linear-gradient(90deg, var(--maroon-dark), var(--maroon), var(--maroon-light));
    background-size: 200% auto;
    animation: gradient 3s ease infinite;
}

.header-content::after {
    content: '';
    position: absolute;
    top: -50px;
    right: -50px;
    width: 200px;
    height: 200px;
    background: radial-gradient(circle, rgba(127,29,29,0.05) 0%, transparent 70%);
    border-radius: 50%;
    animation: pulse 4s ease-in-out infinite;
}

.header-top {
    display: flex;
    align-items: center;
    gap: 20px;
    margin-bottom: 16px;
}

.header-icon {
    width: 70px;
    height: 70px;
    background: linear-gradient(135deg, var(--maroon), var(--maroon-light));
    border-radius: var(--radius-lg);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    font-size: 32px;
    box-shadow: var(--shadow-md);
    animation: float 3s ease-in-out infinite;
    position: relative;
    z-index: 1;
}

.page-header h1{
    margin: 0;
    font-family: 'Poppins', sans-serif;
    font-size: 32px;
    font-weight: 800;
    background: linear-gradient(135deg, var(--maroon-dark), var(--maroon), var(--maroon-light));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    line-height: 1.2;
}

.page-header p{
    margin: 8px 0 0;
    font-size: 15px;
    color: var(--text-muted);
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 500;
}

.page-header p i {
    color: var(--maroon);
    font-size: 16px;
}

/* ================= CONTENT ================= */
.wrapper{
    max-width: 1100px;
    margin: 24px auto 60px;
    padding: 0 24px;
}

.card{
    background: rgba(255,255,255,0.95);
    backdrop-filter: blur(20px);
    border-radius: var(--radius-2xl);
    box-shadow: var(--shadow-xl);
    padding: 40px;
    border: 1px solid rgba(127,29,29,0.08);
    position: relative;
    overflow: hidden;
    animation: scaleIn 0.6s ease-out 0.5s backwards;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

.card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 6px;
    background: linear-gradient(90deg, var(--maroon-dark), var(--maroon), var(--maroon-light));
    background-size: 200% auto;
    animation: gradient 3s ease infinite;
}

.card:hover {
    transform: translateY(-4px);
    box-shadow: 0 30px 60px rgba(127,29,29,0.2);
}

.card-header {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 24px;
    padding-bottom: 20px;
    border-bottom: 2px solid var(--border);
}

.card-header-icon {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, var(--maroon), var(--maroon-light));
    border-radius: var(--radius-md);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    font-size: 22px;
    box-shadow: var(--shadow-md);
    animation: pulse 2s ease-in-out infinite;
}

.card h2{
    margin: 0;
    font-size: 20px;
    font-weight: 700;
    color: var(--maroon);
}

.card p{
    margin: 0 0 24px;
    font-size: 15px;
    line-height: 1.8;
    color: var(--text-main);
}

/* ================= MAP ================= */
.map-wrapper {
    position: relative;
    animation: fadeInUp 0.6s ease-out 0.7s backwards;
}

.map-container{
    border-radius: var(--radius-lg);
    overflow: hidden;
    border: 3px solid var(--border-medium);
    background: var(--card-soft);
    box-shadow: var(--shadow-lg);
    position: relative;
    transition: all 0.3s ease;
}

.map-container:hover {
    transform: scale(1.01);
    box-shadow: 0 25px 50px rgba(127,29,29,0.25);
    border-color: var(--maroon);
}

.map-container::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    border: 2px solid var(--maroon);
    border-radius: var(--radius-lg);
    opacity: 0;
    transition: opacity 0.3s ease;
    pointer-events: none;
    z-index: 10;
}

.map-container:hover::before {
    opacity: 0.5;
}

.map-container iframe{
    display: block;
    width: 100%;
    height: 500px;
    border: 0;
}

.map-controls {
    display: flex;
    gap: 12px;
    margin-top: 16px;
    flex-wrap: wrap;
}

.map-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 24px;
    background: linear-gradient(135deg, var(--maroon), var(--maroon-light));
    color: #ffffff;
    text-decoration: none;
    border-radius: var(--radius-md);
    font-weight: 600;
    font-size: 14px;
    box-shadow: var(--shadow-md);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    border: none;
    cursor: pointer;
    position: relative;
    overflow: hidden;
}

.map-btn::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 0;
    height: 0;
    border-radius: 50%;
    background: rgba(255,255,255,0.3);
    transform: translate(-50%, -50%);
    transition: width 0.6s, height 0.6s;
}

.map-btn:active::before {
    width: 300px;
    height: 300px;
}

.map-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(127,29,29,0.3);
}

.map-btn i {
    font-size: 16px;
}

.map-btn.secondary {
    background: linear-gradient(135deg, #6b7280, #4b5563);
}

/* ================= INFO ================= */
.info-section {
    margin-top: 32px;
    animation: fadeInUp 0.6s ease-out 0.8s backwards;
}

.info-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 20px;
    margin-bottom: 24px;
}

.info-card {
    background: linear-gradient(135deg, var(--card), var(--card-soft));
    border-radius: var(--radius-lg);
    padding: 24px;
    border: 2px solid var(--border);
    box-shadow: var(--shadow-sm);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.info-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 4px;
    height: 100%;
    background: linear-gradient(180deg, var(--maroon), var(--maroon-light));
}

.info-card:hover {
    transform: translateY(-4px);
    box-shadow: var(--shadow-md);
    border-color: var(--maroon);
}

.info-card-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 12px;
}

.info-card-icon {
    width: 40px;
    height: 40px;
    background: linear-gradient(135deg, var(--maroon), var(--maroon-light));
    border-radius: var(--radius-sm);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    font-size: 18px;
}

.info-card h3 {
    font-size: 16px;
    font-weight: 700;
    color: var(--maroon);
    margin: 0;
}

.info-card p {
    font-size: 14px;
    color: var(--text-main);
    margin: 0;
    line-height: 1.6;
}

.note{
    margin-top: 24px;
    padding: 16px 20px;
    font-size: 13px;
    color: var(--text-muted);
    background: linear-gradient(135deg, #fef3c7, #fef9c3);
    border-left: 4px solid #f59e0b;
    border-radius: var(--radius-md);
    display: flex;
    align-items: flex-start;
    gap: 12px;
    box-shadow: var(--shadow-sm);
}

.note i {
    color: #f59e0b;
    font-size: 16px;
    margin-top: 2px;
    flex-shrink: 0;
}

.note code {
    background: rgba(245,158,11,0.15);
    padding: 2px 6px;
    border-radius: 4px;
    font-family: 'Courier New', monospace;
    font-size: 12px;
    color: #92400e;
}

.back-links{
    margin-top: 28px;
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    padding-top: 24px;
    border-top: 2px solid var(--border);
}

.back-links a{
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: #ffffff;
    background: linear-gradient(135deg, var(--maroon), var(--maroon-light));
    text-decoration: none;
    font-weight: 600;
    font-size: 14px;
    padding: 12px 24px;
    border-radius: var(--radius-md);
    box-shadow: var(--shadow-md);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}

.back-links a::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
    transition: left 0.5s;
}

.back-links a:hover::before {
    left: 100%;
}

.back-links a:hover{
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(127,29,29,0.3);
}

.back-links a i {
    font-size: 14px;
}

/* ================= FOOTER ================= */
.site-footer {
    background: linear-gradient(135deg, #ffffff, #fffbfb);
    border-top: 2px solid var(--border);
    padding: 32px 0;
    margin-top: 40px;
    box-shadow: 0 -8px 32px rgba(127,29,29,0.08);
    animation: fadeInUp 0.6s ease-out 1s backwards;
}

.site-footer-inner {
    max-width: 1100px;
    margin: auto;
    padding: 0 24px;
}

.footer-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
}

.footer-left {
    display: flex;
    align-items: center;
    gap: 12px;
    color: var(--maroon);
    font-weight: 600;
    font-size: 14px;
}

.footer-left i {
    font-size: 18px;
}

.footer-right {
    color: var(--text-muted);
    font-size: 13px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.footer-right i {
    color: var(--maroon);
}

/* ================= SCROLL TO TOP ================= */
.scroll-to-top {
    position: fixed;
    bottom: 30px;
    right: 30px;
    width: 50px;
    height: 50px;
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

.scroll-to-top:hover {
    transform: translateY(-5px);
    box-shadow: 0 30px 60px rgba(127,29,29,0.3);
}

.scroll-to-top i {
    font-size: 20px;
}

.scroll-to-top.show {
    display: flex;
}

/* ================= RESPONSIVE ================= */
@media (max-width: 768px) {
    .top-menu {
        flex-direction: column;
        gap: 12px;
        padding: 16px;
    }

    .top-menu-left {
        width: 100%;
        justify-content: center;
    }

    .top-menu-right {
        width: 100%;
        justify-content: center;
    }

    .page-header {
        margin: 24px auto 16px;
    }

    .header-content {
        padding: 24px 20px;
    }

    .header-top {
        flex-direction: column;
        align-items: flex-start;
    }

    .page-header h1 {
        font-size: 24px;
    }

    .card {
        padding: 24px 20px;
    }

    .map-container iframe {
        height: 350px;
    }

    .info-cards {
        grid-template-columns: 1fr;
    }

    .back-links {
        flex-direction: column;
    }

    .back-links a {
        width: 100%;
        justify-content: center;
    }

    .footer-content {
        flex-direction: column;
        text-align: center;
    }
}

/* ================= LOADING SKELETON ================= */
@keyframes shimmerLoading {
    0% {
        background-position: -1000px 0;
    }
    100% {
        background-position: 1000px 0;
    }
}

.loading-skeleton {
    background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
    background-size: 1000px 100%;
    animation: shimmerLoading 2s infinite;
}
</style>
</head>

<body>

<!-- Scroll to Top Button -->
<button class="scroll-to-top" onclick="window.scrollTo({top: 0, behavior: 'smooth'})">
    <i class="fas fa-arrow-up"></i>
</button>

<div class="top-menu">
    <div class="top-menu-left">
        <a href="index.php">
            <i class="fas fa-home"></i> Beranda
        </a>

        <?php if (!empty($_SESSION['login']) && isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <a href="posts.php">
                <i class="fas fa-newspaper"></i> Posts
            </a>
            <a href="dashboard_admin.php">
                <i class="fas fa-tachometer-alt"></i> Dashboard Admin
            </a>
        <?php endif; ?>
    </div>

    <div class="top-menu-right">
        <i class="fas fa-user-circle"></i>
        <?php if (!empty($_SESSION['login'])): ?>
            Hai, <strong><?= htmlspecialchars($_SESSION['username']) ?></strong>
            <span style="opacity: 0.8;">(<?= htmlspecialchars($_SESSION['role']) ?>)</span>
        <?php else: ?>
            <strong>Pengunjung</strong>
        <?php endif; ?>
    </div>
</div>

<div class="page-header">
    <div class="header-content">
        <div class="header-top">
            <div class="header-icon">
                <i class="fas fa-map-marked-alt"></i>
            </div>
            <div>
                <h1>Peta Lokasi SMK Tadika Pertiwi</h1>
                <p>
                    <i class="fas fa-map-marker-alt"></i>
                    Jl. H. Jaeran No.1, Cinere, Depok – Jawa Barat
                </p>
            </div>
        </div>
    </div>
</div>

<div class="wrapper">
    <div class="card">
        <div class="card-header">
            <div class="card-header-icon">
                <i class="fas fa-globe"></i>
            </div>
            <h2>Lokasi Sekolah di Google Maps</h2>
        </div>

        <p>
            Berikut adalah tampilan peta lokasi SMK Tadika Pertiwi. 
            Anda dapat melakukan zoom in/zoom out, menggeser peta, 
            atau membuka peta dalam aplikasi Google Maps untuk mendapatkan rute perjalanan.
        </p>

        <div class="map-wrapper">
            <div class="map-container">
                <iframe
                    src="https://www.google.com/maps?q=SMK+Tadika+Pertiwi+Jl.H.Jaeran+No.1+Cinere+Depok&hl=id&z=17&output=embed"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                    title="Peta Lokasi SMK Tadika Pertiwi">
                </iframe>
            </div>

            <div class="map-controls">
                <a href="https://www.google.com/maps?q=SMK+Tadika+Pertiwi+Jl.H.Jaeran+No.1+Cinere+Depok" 
                   target="_blank" 
                   class="map-btn">
                    <i class="fas fa-external-link-alt"></i>
                    Buka di Google Maps
                </a>
                <a href="https://www.google.com/maps/dir/?api=1&destination=SMK+Tadika+Pertiwi+Jl.H.Jaeran+No.1+Cinere+Depok" 
                   target="_blank" 
                   class="map-btn secondary">
                    <i class="fas fa-route"></i>
                    Dapatkan Rute
                </a>
            </div>
        </div>

        <div class="info-section">
            <div class="info-cards">
                <div class="info-card">
                    <div class="info-card-header">
                        <div class="info-card-icon">
                            <i class="fas fa-building"></i>
                        </div>
                        <h3>Alamat Lengkap</h3>
                    </div>
                    <p>Jl. H. Jaeran No.1, Cinere, Kota Depok, Jawa Barat 16514</p>
                </div>

                <div class="info-card">
                    <div class="info-card-header">
                        <div class="info-card-icon">
                            <i class="fas fa-phone-alt"></i>
                        </div>
                        <h3>Kontak</h3>
                    </div>
                    <p>Telepon: (021) xxxx-xxxx<br>Email: info@smktadikapertiwi.sch.id</p>
                </div>

                <div class="info-card">
                    <div class="info-card-header">
                        <div class="info-card-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <h3>Jam Operasional</h3>
                    </div>
                    <p>Senin - Jumat: 07.00 - 16.00 WIB<br>Sabtu: 07.00 - 13.00 WIB</p>
                </div>
            </div>

            <div class="note">
                <i class="fas fa-info-circle"></i>
                <div>
                    <strong>Catatan untuk Admin:</strong> Jika lokasi pada peta masih kurang tepat, 
                    Anda dapat menyesuaikan URL parameter <code>src</code> pada iframe di file 
                    <code>peta_sekolah.php</code> dengan koordinat yang lebih akurat.
                </div>
            </div>

            <div class="back-links">
                <a href="index.php">
                    <i class="fas fa-arrow-left"></i> Kembali ke Beranda
                </a>
                <?php if (!empty($_SESSION['login']) && isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                    <a href="dashboard_admin.php">
                        <i class="fas fa-tachometer-alt"></i> Kembali ke Dashboard Admin
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<footer class="site-footer">
    <div class="site-footer-inner">
        <div class="footer-content">
            <div class="footer-left">
                <i class="fas fa-copyright"></i>
                <?= date('Y'); ?> SMK Tadika Pertiwi
            </div>
            <div class="footer-right">
                Website Resmi Sekolah
                <i class="fas fa-circle" style="font-size: 4px;"></i>
                Developed with <i class="fas fa-heart"></i>
            </div>
        </div>
    </div>
</footer>

<script>
// Scroll to Top Button
window.addEventListener('scroll', function() {
    const scrollBtn = document.querySelector('.scroll-to-top');
    if (window.pageYOffset > 300) {
        scrollBtn.classList.add('show');
    } else {
        scrollBtn.classList.remove('show');
    }
});

// Smooth scroll for all anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});

// Add loading effect to iframe
const iframe = document.querySelector('.map-container iframe');
const mapContainer = document.querySelector('.map-container');

if (iframe) {
    iframe.addEventListener('load', function() {
        mapContainer.style.opacity = '1';
    });
}

// Intersection Observer for animations
const observerOptions = {
    threshold: 0.1,
    rootMargin: '0px 0px -50px 0px'
};

const observer = new IntersectionObserver(function(entries) {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
        }
    });
}, observerOptions);

// Observe animated elements
document.querySelectorAll('.info-card').forEach(card => {
    observer.observe(card);
});

// Add ripple effect to buttons
document.querySelectorAll('.map-btn, .back-links a').forEach(button => {
    button.addEventListener('click', function(e) {
        const ripple = document.createElement('span');
        const rect = this.getBoundingClientRect();
        const size = Math.max(rect.width, rect.height);
        const x = e.clientX - rect.left - size / 2;
        const y = e.clientY - rect.top - size / 2;
        
        ripple.style.width = ripple.style.height = size + 'px';
        ripple.style.left = x + 'px';
        ripple.style.top = y + 'px';
        ripple.classList.add('ripple');
        
        this.appendChild(ripple);
        
        setTimeout(() => {
            ripple.remove();
        }, 600);
    });
});
</script>

</body>
</html>