<?php
// index.php
// Modern Maroon-themed version
// Struktur HTML/ID/JS/PHP logic TIDAK DIUBAH (heroSliderTrack, heroSliderDots, imgModal, profilIntroShort/Full tetap sama).

session_start();

require_once "koneksi.php";

if (!isset($koneksi) || !$koneksi) {
    die("Koneksi database tidak tersedia.");
}

/* ----------------------
   Helper kecil (PHP)
   ---------------------- */
function safe_basename($file) {
    return basename((string)$file);
}
function upload_path($file) {
    return __DIR__ . '/uploads/' . safe_basename($file);
}
function upload_url_escaped($file) {
    return htmlspecialchars(safe_basename($file), ENT_QUOTES, 'UTF-8');
}

// CEK ADMIN LOGIN (tetap sama)
$isAdmin = (!empty($_SESSION['login']) && isset($_SESSION['role']) && $_SESSION['role'] === 'admin');

/* ========= AMBIL DATA DARI DATABASE ========= */

/* 1) Profile sekolah (opsional) */
$profil = null;
$profil_q = mysqli_query(
    $koneksi,
    "SELECT * FROM profile ORDER BY id ASC LIMIT 1"
);
if ($profil_q && mysqli_num_rows($profil_q) > 0) {
    $profil = mysqli_fetch_assoc($profil_q);
}

/* 2) Berita (posts) + cover foto (subquery untuk cover tetap dipertahankan) */
$berita = [];
$berita_q = mysqli_query(
    $koneksi,
    "SELECT 
        p.id,
        p.judul,
        p.isi,
        p.created_at,
        p.status,
        k.judul AS kategori,
        (
            SELECT f.file
            FROM galery g
            JOIN foto f ON f.galery_id = g.id
            WHERE g.post_id = p.id
            ORDER BY g.position ASC, f.id ASC
            LIMIT 1
        ) AS cover_file
     FROM posts p
     LEFT JOIN kategori k ON p.kategori_id = k.id
     -- FILTER: JANGAN TAMPILKAN AGENDA
     WHERE k.judul IS NULL
        OR k.judul NOT IN ('Hari Besar Nasional','Lomba-lomba','Ujian','Agenda')
     ORDER BY p.created_at DESC
     LIMIT 4"
);

if ($berita_q) {
    while ($row = mysqli_fetch_assoc($berita_q)) {
        $berita[] = $row;
    }
}

/* 3) Galeri foto: tetap struktur lama, namun kita isi statistik total foto */
$galeri_per_kategori = [];
$totalFotoGaleri     = 0;
/* Query sederhana untuk menghitung jumlah foto — kompatibel dengan struktur lama */
$count_foto_q = mysqli_query($koneksi, "SELECT COUNT(*) AS cnt FROM foto");
if ($count_foto_q) {
    $c = mysqli_fetch_assoc($count_foto_q);
    $totalFotoGaleri = isset($c['cnt']) ? (int)$c['cnt'] : 0;
}

/*
 4) Slider foto:
 - Mengambil foto dari galeri dengan status 'slider' (admin menandai)
 - Jika tidak ada, fallback ke galeri status 'active'
 - Sebelum menambahkan ke array slider_fotos, dicek apakah file benar-benar ada
   di folder uploads/ menggunakan upload_path() (yang memaksa basename).
*/
$slider_fotos = [];

$q_slider = mysqli_query(
    $koneksi,
    "SELECT 
        f.id AS foto_id,
        f.file,
        f.judul AS foto_judul,
        g.id AS galery_id,
        g.position,
        g.status,
        p.id AS post_id,
        p.judul AS post_judul
     FROM galery g
     JOIN foto f ON f.galery_id = g.id
     LEFT JOIN posts p ON g.post_id = p.id
     WHERE g.status = 'slider'
     ORDER BY 
        CASE WHEN g.position IS NULL THEN 999999 ELSE g.position END ASC,
        f.id ASC
     LIMIT 8"
);
if ($q_slider) {
    while ($row = mysqli_fetch_assoc($q_slider)) {
        $file = $row['file'] ?? '';
        $file_path = upload_path($file);

        // hanya ambil file yang benar-benar ada dan aman (basename)
        if (!empty($file) && is_file($file_path)) {
            $row['file'] = safe_basename($file); // simpan basename agar aman untuk output
            $slider_fotos[] = $row;
        }
    }
}

/* fallback ke 'active' jika tidak ditemukan foto slider */
if (empty($slider_fotos)) {
    $q_fallback = mysqli_query(
        $koneksi,
        "SELECT 
            f.id AS foto_id,
            f.file,
            f.judul AS foto_judul,
            g.id AS galery_id,
            g.position,
            g.status,
            p.id AS post_id,
            p.judul AS post_judul
         FROM galery g
         JOIN foto f ON f.galery_id = g.id
         LEFT JOIN posts p ON g.post_id = p.id
         WHERE g.status = 'active'
         ORDER BY 
            CASE WHEN g.position IS NULL THEN 999999 ELSE g.position END ASC,
            f.id ASC
         LIMIT 8"
    );

    if ($q_fallback) {
        while ($row = mysqli_fetch_assoc($q_fallback)) {
            $file = $row['file'] ?? '';
            $file_path = upload_path($file);

            if (!empty($file) && is_file($file_path)) {
                $row['file'] = safe_basename($file);
                $slider_fotos[] = $row;
            }
        }
    }
}

/* 4) Agenda sekolah (hanya publish, limit 3 untuk sidebar/hero) */
$agenda = [];
$agenda_q = mysqli_query(
    $koneksi,
    "SELECT 
        p.id,
        p.judul,
        p.isi,
        p.created_at,
        p.status,
        k.judul AS kategori
     FROM posts p
     LEFT JOIN kategori k ON p.kategori_id = k.id
     WHERE k.judul IN ('Hari Besar Nasional','Lomba-lomba','Ujian','Agenda')
       AND p.status = 'publish'
     ORDER BY p.created_at ASC
     LIMIT 3"
);
if ($agenda_q) {
    while ($row = mysqli_fetch_assoc($agenda_q)) {
        $agenda[] = $row;
    }
}

/* Kumpulkan ID agenda untuk mengecualikannya dari "Informasi Terkini" */
$agenda_ids = [];
if (!empty($agenda)) {
    foreach ($agenda as $ag) {
        $agenda_ids[] = (int)$ag['id'];
    }
}

/* 5) Informasi terkini (exclude agenda yang sudah ditampilkan) */
$info_terkini = [];
$where_info = "";
if (!empty($agenda_ids)) {
    $ids_str = implode(',', $agenda_ids);
    $where_info = "WHERE p.id NOT IN ($ids_str)";
}
$info_q = mysqli_query(
    $koneksi,
    "SELECT p.id, p.judul, p.created_at 
     FROM posts p
     $where_info
     ORDER BY p.created_at DESC
     LIMIT 10"
);
if ($info_q) {
    while ($row = mysqli_fetch_assoc($info_q)) {
        $info_terkini[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>SMK Tadika Pertiwi - Beranda</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Fonts: Inter + Poppins -->
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Poppins:wght@600;700;800;900&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Tailwind CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        :root{
            /* ===== THEME COLOR PREMIUM ===== */
            --bg-body: linear-gradient(135deg, #ffffff 0%, #fffbfb 25%, #fff5f5 50%, #fef2f2 100%);
            --accent-maroon: #800020;
            --accent-light: #9d174d;
            --accent-dark: #500724;
            --accent-gradient: linear-gradient(135deg, #500724 0%, #800020 50%, #9d174d 100%);
            
            --bg-glass: rgba(255, 255, 255, 0.90);
            --bg-glass-hover: rgba(255, 255, 255, 0.95);
            --text-main: #1f2937;
            --text-muted: #64748b;
            --text-light: #94a3b8;
            --glass-border: rgba(128, 0, 32, 0.1);
            --shadow-card: 0 10px 40px -10px rgba(128,0,32,0.12);
            --shadow-hover: 0 25px 60px -15px rgba(128,0,32,0.3);
            --shadow-xl: 0 30px 70px -20px rgba(128,0,32,0.4);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        html,body { 
            height:100%; 
            scroll-behavior: smooth;
        }

        body {
            background: linear-gradient(135deg, #ffffff 0%, #fffbfb 25%, #fff5f5 50%, #fef2f2 100%);
            background-attachment: fixed;
            color: var(--text-main);
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            overflow-x: hidden;
            position: relative;
        }

        /* Background Decorative Elements */
        body::before,
        body::after {
            content: '';
            position: fixed;
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
        }

        body::before {
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(128,0,32,0.03) 0%, transparent 70%);
            top: -200px;
            right: -200px;
            animation: float 20s ease-in-out infinite;
        }

        body::after {
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(157,23,77,0.04) 0%, transparent 70%);
            bottom: -100px;
            left: -100px;
            animation: float 15s ease-in-out infinite reverse;
        }

        /* ===== ANIMASI KEYFRAMES PREMIUM ===== */
        
        @keyframes fadeInDown {
            from { opacity: 0; transform: translateY(-40px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(40px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes scaleIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }

        @keyframes slideLeft {
            from { opacity: 0; transform: translateX(50px); }
            to { opacity: 1; transform: translateX(0); }
        }

        @keyframes slideRight {
            from { opacity: 0; transform: translateX(-50px); }
            to { opacity: 1; transform: translateX(0); }
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(5deg); }
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.9; transform: scale(1.05); }
        }

        @keyframes shimmer {
            0% { background-position: -1000px 0; }
            100% { background-position: 1000px 0; }
        }

        @keyframes gradient {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        /* ===== CLASS UTILITAS ANIMASI ===== */
        
        .anim-element {
            opacity: 0;
            animation-fill-mode: forwards;
        }

        .anim-fade-down { animation-name: fadeInDown; }
        .anim-fade-up { animation-name: fadeInUp; }
        .anim-fade-in { animation-name: fadeIn; }
        .anim-scale { animation-name: scaleIn; }
        .anim-slide-left { animation-name: slideLeft; }
        .anim-slide-right { animation-name: slideRight; }

        .duration-500 { animation-duration: 0.5s; }
        .duration-700 { animation-duration: 0.7s; }
        .duration-1000 { animation-duration: 1.0s; }
        .ease-quart { animation-timing-function: cubic-bezier(0.25, 1, 0.5, 1); }

        .delay-100 { animation-delay: 0.1s; }
        .delay-200 { animation-delay: 0.2s; }
        .delay-300 { animation-delay: 0.3s; }
        .delay-400 { animation-delay: 0.4s; }
        .delay-500 { animation-delay: 0.5s; }
        .delay-600 { animation-delay: 0.6s; }
        .delay-700 { animation-delay: 0.7s; }
        .delay-800 { animation-delay: 0.8s; }

        /* ===== GLASS MORPHISM CARD PREMIUM ===== */
        .glass-panel {
            background: var(--bg-glass);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            box-shadow: var(--shadow-card);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            z-index: 1;
        }

        .glass-panel::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--accent-dark), var(--accent-maroon), var(--accent-light));
            background-size: 200% auto;
            animation: gradient 3s ease infinite;
            border-radius: inherit;
        }

        .glass-panel:hover {
            box-shadow: var(--shadow-hover);
            transform: translateY(-6px);
            border-color: rgba(128, 0, 32, 0.2);
            background: var(--bg-glass-hover);
        }

        /* ===== HEADER & NAVBAR PREMIUM ===== */
        header {
            background: linear-gradient(135deg, var(--accent-dark) 0%, var(--accent-maroon) 50%, var(--accent-light) 100%);
            background-size: 300% 300%;
            animation: gradient 8s ease infinite;
            box-shadow: 0 8px 32px rgba(128, 0, 32, 0.3);
            position: sticky;
            top: 0;
            z-index: 1000;
            border-bottom: 2px solid rgba(255,255,255,0.1);
        }

        .header-container {
            animation: slideDown 0.8s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        /* ===== LOGO: NO ANIMATION ===== */
        .logo-container {
            transition: opacity 0.3s ease;
        }
        .logo-container:hover {
            opacity: 0.85;
        }
        .logo-box {
            /* Tidak ada animasi float maupun rotate */
        }

        /* ===== HEADER TOP ROW ===== */
        .header-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        /* ===== NAV: berderet ke BAWAH (column), rata kiri ===== */
        nav {
            border-top: 1px solid rgba(255,255,255,0.15);
            margin-top: 14px;
            padding-top: 14px;
        }

        /* Baris atas nav: link-link utama */
        .nav-links-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 4px;
        }

        nav a {
            color: rgba(255,255,255,0.92);
            position: relative;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-weight: 600;
        }

        nav a::before {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: -2px;
            left: 50%;
            background: linear-gradient(90deg, transparent, #fff, transparent);
            transition: all 0.4s ease;
            transform: translateX(-50%);
        }

        nav a:hover {
            color: #fff;
            text-shadow: 0 2px 10px rgba(0,0,0,0.3);
            transform: translateY(-2px);
        }

        nav a:hover::before {
            width: 90%;
        }

        /* Dropdown Premium */
        .nav-dropdown { position: relative; }
        
        .nav-dropdown-menu {
            position: absolute;
            top: calc(100% + 12px);
            left: 0;
            min-width: 240px;
            background: rgba(255,255,255,0.98);
            backdrop-filter: blur(20px);
            border-radius: 16px;
            display: none;
            box-shadow: 0 20px 60px rgba(0,0,0,0.2);
            border: 1px solid rgba(128,0,32,0.1);
            padding: 8px;
            overflow: hidden;
            z-index: 60;
            animation: slideDown 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        .nav-dropdown-menu::before {
            content: '';
            position: absolute;
            top: -8px;
            left: 24px;
            width: 0;
            height: 0;
            border-left: 8px solid transparent;
            border-right: 8px solid transparent;
            border-bottom: 8px solid rgba(255,255,255,0.98);
        }

        .nav-dropdown:hover .nav-dropdown-menu { 
            display: block;
        }
        
        .nav-dropdown-menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            color: #374151;
            font-size: 14px;
            font-weight: 600;
            border-radius: 10px;
            margin: 2px 0;
            transition: all 0.3s ease;
        }

        .nav-dropdown-menu a::before,
        .nav-dropdown-menu a::after {
            display: none;
        }

        .nav-dropdown-menu a:hover {
            background: linear-gradient(135deg, var(--accent-maroon), var(--accent-light));
            color: #fff;
            transform: translateX(6px);
            text-shadow: none;
        }

        .brand-title {
            font-family: 'Poppins', sans-serif;
            letter-spacing: 0.5px;
            color: #ffffff;
            text-shadow: 0 4px 12px rgba(0,0,0,0.3);
            background: linear-gradient(90deg, #ffffff, #fecaca, #ffffff);
            background-size: 200% auto;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: shimmer 3s linear infinite;
        }

        /* ===== HERO SLIDER PREMIUM ===== */
        .hero-section {
            position: relative;
            z-index: 1;
        }

        .hero-slider-container {
            border: 3px solid rgba(255,255,255,0.5);
            position: relative;
            overflow: hidden;
        }

        .hero-slider-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            border: 2px solid var(--accent-maroon);
            border-radius: inherit;
            opacity: 0;
            transition: opacity 0.3s ease;
            z-index: 10;
            pointer-events: none;
        }

        .hero-slider-container:hover::before {
            opacity: 0.4;
        }

        .hero-caption {
            background: linear-gradient(90deg, rgba(128,0,32,0.92), rgba(128,0,32,0.75));
            color: #ffffff;
            border: 1px solid rgba(255,255,255,0.25);
            backdrop-filter: blur(12px);
            box-shadow: 0 8px 32px rgba(0,0,0,0.3);
        }

        .hero-dot {
            width:12px;
            height:12px;
            border-radius:999px;
            background: rgba(255,255,255,0.4);
            transition: all 400ms cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            border: 2px solid transparent;
        }

        .hero-dot:hover {
            background: rgba(255,255,255,0.7);
            transform: scale(1.2);
        }

        .hero-dot.active {
            width:40px;
            border-radius: 99px;
            background: linear-gradient(90deg, #fff, rgba(255,255,255,0.9));
            box-shadow: 0 0 20px rgba(255,255,255,0.6);
            border-color: rgba(255,255,255,0.5);
        }

        /* ===== BERITA CARD PREMIUM ===== */
        .berita-card {
            background: #fff;
            border: 1px solid rgba(0,0,0,0.05);
            transition: all 0.5s cubic-bezier(0.25, 0.8, 0.25, 1);
            opacity: 0;
            position: relative;
            overflow: hidden;
        }

        .berita-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(180deg, var(--accent-dark), var(--accent-maroon), var(--accent-light));
            transform: scaleY(0);
            transform-origin: top;
            transition: transform 0.4s ease;
        }

        .berita-card:hover::before {
            transform: scaleY(1);
        }

        .berita-card:hover {
            transform: translateY(-12px) scale(1.02);
            box-shadow: 0 25px 50px -10px rgba(128,0,32,0.2);
            border-color: rgba(128,0,32,0.15);
        }
        
        .berita-card img {
            transition: transform 0.7s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        .berita-card:hover img {
            transform: scale(1.08) rotate(1deg);
        }

        .cat-label {
            font-size: 10px;
            padding: 0.35rem 0.75rem;
            border-radius:8px;
            background: linear-gradient(135deg, #fff1f2, #ffffff);
            color: var(--accent-maroon);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            border: 1px solid rgba(128,0,32,0.15);
            box-shadow: 0 2px 8px rgba(128,0,32,0.1);
        }

        /* ===== TYPOGRAPHY & UTILITIES PREMIUM ===== */
        .text-gradient {
            background: linear-gradient(135deg, var(--accent-dark), var(--accent-maroon), var(--accent-light));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .section-title-bar {
            height: 4px;
            width: 60px;
            background: linear-gradient(90deg, var(--accent-maroon), var(--accent-light));
            border-radius: 99px;
            box-shadow: 0 2px 8px rgba(128,0,32,0.3);
        }

        /* Scrollbar Premium */
        .custom-scrollbar::-webkit-scrollbar { 
            width: 8px;
        }
        
        .custom-scrollbar::-webkit-scrollbar-track { 
            background: rgba(0,0,0,0.03);
            border-radius: 10px;
        }
        
        .custom-scrollbar::-webkit-scrollbar-thumb { 
            background: linear-gradient(180deg, var(--accent-maroon), var(--accent-light));
            border-radius: 10px;
            border: 2px solid transparent;
            background-clip: padding-box;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(180deg, var(--accent-dark), var(--accent-maroon));
            background-clip: padding-box;
        }

        /* Color Utilities */
        .c-title { 
            color: #1e293b;
            font-weight: 700;
        }
        
        .c-text { 
            color: #475569;
        }
        
        .c-link { 
            color: var(--accent-maroon);
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .c-link:hover { 
            color: var(--accent-dark);
            text-shadow: 0 2px 8px rgba(128,0,32,0.2);
        }

        /* Button Premium */
        .btn-premium {
            position: relative;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .btn-premium::before {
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

        .btn-premium:active::before {
            width: 300px;
            height: 300px;
        }

        /* Stat Card */
        .stat-item {
            position: relative;
            transition: all 0.3s ease;
        }

        .stat-item::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 3px;
            background: linear-gradient(180deg, transparent, var(--accent-maroon), transparent);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .stat-item:hover::before {
            opacity: 1;
        }

        .stat-item:hover {
            transform: translateX(8px);
        }

        /* Info Card Premium */
        .info-item {
            transition: all 0.3s ease;
            border-radius: 12px;
            padding: 12px;
            margin: -12px;
        }

        .info-item:hover {
            background: linear-gradient(135deg, rgba(128,0,32,0.03), rgba(128,0,32,0.05));
            transform: translateX(6px);
        }

        /* Agenda Item Premium */
        .agenda-item {
            transition: all 0.3s ease;
            border-radius: 12px;
            padding: 12px;
            margin: -12px;
        }

        .agenda-item:hover {
            background: linear-gradient(90deg, rgba(128,0,32,0.04), transparent);
        }

        /* ===== SCROLL TO TOP BUTTON ===== */
        .scroll-to-top {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 55px;
            height: 55px;
            background: linear-gradient(135deg, var(--accent-maroon), var(--accent-light));
            color: white;
            border: none;
            border-radius: 50%;
            cursor: pointer;
            display: none;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 32px rgba(128,0,32,0.4);
            transition: all 0.3s ease;
            z-index: 999;
        }

        .scroll-to-top:hover {
            transform: translateY(-8px) scale(1.1);
            box-shadow: 0 15px 40px rgba(128,0,32,0.5);
        }

        .scroll-to-top.show {
            display: flex;
        }

        .scroll-to-top i {
            font-size: 22px;
            animation: bounce 2s infinite;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .hero-caption {
                left: 1rem !important;
                bottom: 1rem !important;
                right: 1rem;
                max-width: none !important;
            }

            .hero-dot {
                width: 8px;
                height: 8px;
            }

            .hero-dot.active {
                width: 24px;
            }

            .header-top {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>

</head>
<body>

<!-- Scroll to Top Button -->
<button class="scroll-to-top" onclick="window.scrollTo({top: 0, behavior: 'smooth'})">
    <i class="fas fa-arrow-up"></i>
</button>

<!-- HEADER -->
<header class="py-4 shadow-2xl">
    <div class="header-container max-w-6xl mx-auto px-4">

        <!-- BARIS 1: Logo + Info Sekolah -->
        <div class="header-top">
            <a href="#beranda" class="logo-container flex items-center gap-5">
                <!-- Logo: diperbesar, TIDAK ada animasi float/rotate -->
                <div class="logo-box w-20 h-20 md:w-24 md:h-24 rounded-full overflow-hidden border-4 border-white/40 shadow-2xl bg-white flex-shrink-0">
                    <img src="uploads/logoSMK.png" alt="Logo" class="w-full h-full object-cover">
                </div>
                <div>
                    <div class="brand-title text-2xl md:text-3xl font-black leading-tight">SMK TADIKA PERTIWI</div>
                    <!-- Jurusan di baris ke-1 -->
                    <div class="text-xs md:text-sm text-white/90 font-semibold tracking-wide flex items-center gap-2 mt-1">
                        <i class="fas fa-briefcase text-[10px]"></i> Bisnis Manajemen - Tehnik Informatika
                    </div>
                    <!-- Alamat di baris ke-2, terpisah di bawah jurusan -->
                    <div class="text-xs text-white/80 font-medium tracking-wide flex items-center gap-2 mt-1">
                        <i class="fas fa-map-marker-alt text-[10px]"></i> Jl. H. Jaeran No.1, Cinere - Depok
                    </div>
                </div>
            </a>

            <div class="hidden md:block text-right text-sm text-white/90 bg-white/10 backdrop-blur-md px-5 py-3 rounded-2xl border border-white/20 shadow-lg flex-shrink-0">
                <div class="font-bold flex items-center gap-2 justify-end">
                    <i class="fas fa-calendar-alt"></i>
                    T.A. <?php echo date('Y'); ?>/<?php echo date('Y')+1; ?>
                </div>
                <div class="opacity-90 text-xs mt-1 flex items-center gap-2 justify-end">
                    <i class="fas fa-map-marker-alt text-[10px]"></i>
                    Jl. H. Jaeran No.1, Cinere
                </div>
            </div>
        </div>

        <!-- BARIS 2: NAV — semua item dalam satu baris horizontal (flex-wrap), di bawah logo -->
        <nav>
            <div class="nav-links-row">
                <!-- Link Beranda -->
                <a href="#beranda" class="px-4 py-2 rounded-xl hover:bg-white/15 backdrop-blur-sm transition flex items-center gap-2 text-sm">
                    <i class="fas fa-home text-xs"></i> Beranda
                </a>

                <!-- DROPDOWN PROFIL -->
                <div class="nav-dropdown">
                    <a href="profil.php?page=profil" class="px-4 py-2 rounded-xl hover:bg-white/15 backdrop-blur-sm transition flex items-center gap-2 text-sm">
                        <i class="fas fa-info-circle text-xs"></i> Profil 
                        <i class="fas fa-chevron-down text-[10px] opacity-70"></i>
                    </a>
                    <div class="nav-dropdown-menu">
                        <a href="profil.php?page=profil">
                            <i class="fas fa-school"></i> Profil Sekolah
                        </a>
                        <a href="profil.php?page=visi-misi">
                            <i class="fas fa-bullseye"></i> Visi & Misi
                        </a>
                    </div>
                </div>

                <a href="galery.php" class="px-4 py-2 rounded-xl hover:bg-white/15 backdrop-blur-sm transition flex items-center gap-2 text-sm">
                    <i class="fas fa-images text-xs"></i> Galeri
                </a>

                <?php if ($isAdmin): ?>
                    <a href="agenda_sekolah.php" class="px-4 py-2 rounded-xl hover:bg-white/15 backdrop-blur-sm transition flex items-center gap-2 text-sm">
                        <i class="fas fa-calendar-check text-xs"></i> Agenda
                    </a>
                <?php endif; ?>

                <a href="peta_sekolah.php" class="px-4 py-2 rounded-xl hover:bg-white/15 backdrop-blur-sm transition flex items-center gap-2 text-sm">
                    <i class="fas fa-map-marked-alt text-xs"></i> Peta Sekolah
                </a>

                <!-- Tombol Login/Logout di ujung kanan nav -->
                <div class="ml-auto flex items-center gap-2">
                    <?php if (!empty($_SESSION['login'])): ?>
                        <div class="text-xs text-white/95 px-4 py-2 hidden md:flex items-center gap-2 border border-white/25 rounded-xl bg-white/10 backdrop-blur-md shadow-md">
                            <i class="fas fa-user-circle"></i>
                            Hai, <strong><?= htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
                        </div>

                        <?php if ($isAdmin): ?>
                            <a href="dashboard_admin.php" class="btn-premium px-4 py-2 rounded-xl text-sm font-bold bg-white text-[#800020] shadow-xl hover:shadow-2xl hover:scale-105 transition flex items-center gap-2">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        <?php endif; ?>

                        <a href="logout.php" class="btn-premium px-4 py-2 rounded-xl text-sm font-semibold bg-white/15 hover:bg-white/25 backdrop-blur-md transition border border-white/20 flex items-center gap-2">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    <?php else: ?>
                        <a href="#" class="btn-premium px-5 py-2 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-orange-500 to-red-600 hover:from-orange-600 hover:to-red-700 shadow-xl hover:shadow-2xl transition transform hover:scale-105 flex items-center gap-2">
                            <i class="fas fa-sign-in-alt"></i> #
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </nav>

    </div>
</header>

<!-- HERO SLIDER -->
<?php if (!empty($slider_fotos)): ?>
<section class="hero-section max-w-6xl mx-auto px-4 mt-8 anim-element anim-scale duration-1000 ease-quart relative z-10">
    <div class="hero-slider-container relative overflow-hidden rounded-3xl shadow-2xl" style="height: 24rem;">
        <div id="heroSliderTrack" class="flex h-full transition-transform duration-700 ease-in-out" style="will-change: transform;">
            <?php foreach ($slider_fotos as $sf): ?>
                <?php
                    $file = $sf['file'];
                    $file_path = upload_path($file);
                    if (empty($file) || !is_file($file_path)) continue;
                ?>
                <div class="min-w-full h-full relative group">
                    <img src="uploads/<?php echo upload_url_escaped($file); ?>"
                         alt="<?php echo htmlspecialchars($sf['foto_judul'] ?: 'Foto kegiatan', ENT_QUOTES, 'UTF-8'); ?>"
                         class="w-full h-full object-cover brightness-[0.88] group-hover:brightness-100 group-hover:scale-105 transition duration-[2000ms]">
                    <?php if (!empty($sf['foto_judul'])): ?>
                        <div class="absolute left-8 bottom-8 hero-caption px-7 py-5 rounded-2xl max-w-lg transform transition-all duration-500 translate-y-2 opacity-0 group-hover:translate-y-0 group-hover:opacity-100">
                            <div class="font-bold text-xl md:text-2xl tracking-wide leading-tight mb-2"><?php echo htmlspecialchars($sf['foto_judul'], ENT_QUOTES, 'UTF-8'); ?></div>
                            <?php if (!empty($sf['post_judul'])): ?>
                                <div class="text-sm text-white/95 font-light flex items-center gap-2">
                                    <i class="fas fa-circle text-[4px]"></i>
                                    <?php echo htmlspecialchars($sf['post_judul'], ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <div id="heroSliderDots" class="absolute right-6 bottom-6 flex gap-3 items-center z-10 bg-black/30 backdrop-blur-md px-4 py-3 rounded-full border border-white/20">
            <!-- JS will populate dots -->
        </div>
    </div>
</section>
<?php endif; ?>

<!-- LAYOUT -->
<div id="beranda" class="max-w-6xl mx-auto px-4 grid md:grid-cols-[2.2fr_1.2fr] gap-8 mt-10 pb-16 relative z-10">

    <main>
        <!-- HERO CARD (Profil) -->
        <section id="profil" class="glass-panel rounded-3xl p-8 md:p-10 grid md:grid-cols-[1.4fr_1fr] gap-8 anim-element anim-fade-up duration-700 delay-100">
            <div>
                <h1 class="text-3xl md:text-4xl font-black mb-5 c-title leading-tight">
                    Selamat Datang di <br>
                    <span class="text-gradient">SMK Tadika Pertiwi</span>
                </h1>

                <p class="text-base mb-6 c-text leading-relaxed">
                   Portal informasi resmi sekolah. Wadah kreativitas dan prestasi siswa dalam menghadapi tantangan era digital.
                   Kami berkomitmen mencetak generasi unggul, berkarakter, dan siap kerja.
                </p>

                <div class="flex flex-wrap gap-3 mb-6">
                    <span class="px-5 py-2.5 rounded-full text-xs font-bold border-2 border-rose-100 bg-gradient-to-r from-rose-50 to-white text-rose-800 shadow-md flex items-center gap-2">
                        <i class="fas fa-school"></i> Lingkungan Kondusif
                    </span>
                    <span class="px-5 py-2.5 rounded-full text-xs font-bold border-2 border-rose-100 bg-gradient-to-r from-rose-50 to-white text-rose-800 shadow-md flex items-center gap-2">
                        <i class="fas fa-laptop-code"></i> Teknologi Terkini
                    </span>
                </div>

                <?php if ($profil && !empty($profil['isi'])): ?>
                    <?php
                        $fullText  = trim($profil['isi']);
                        $shortText = mb_substr($fullText, 0, 200, 'UTF-8');
                        $isLong    = mb_strlen($fullText, 'UTF-8') > 200;
                        $uid       = "profilIntro";
                    ?>
                    <div class="mt-6 text-sm leading-relaxed c-text bg-gradient-to-br from-gray-50 to-white p-5 rounded-2xl border border-gray-100 shadow-inner">
                        <div id="<?= $uid ?>Short" style="<?= $isLong ? '' : 'display:none;' ?>">
                            <?= nl2br(htmlspecialchars($shortText, ENT_QUOTES, 'UTF-8')); ?><?= $isLong ? '...' : '' ?>
                            <?php if ($isLong): ?>
                                <a href="javascript:void(0)" onclick="toggleProfilIntro(true)" class="c-link block mt-3 hover:underline flex items-center gap-2 font-semibold">
                                    <i class="fas fa-book-open"></i> Baca selengkapnya
                                </a>
                            <?php endif; ?>
                        </div>

                        <div id="<?= $uid ?>Full" style="<?= $isLong ? 'display:none;' : '' ?>">
                            <?= nl2br(htmlspecialchars($fullText, ENT_QUOTES, 'UTF-8')); ?>
                            <?php if ($isLong): ?>
                                <a href="javascript:void(0)" onclick="toggleProfilIntro(false)" class="c-link block mt-3 hover:underline flex items-center gap-2 font-semibold">
                                    <i class="fas fa-times-circle"></i> Tutup
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($isAdmin): ?>
            <aside class="md:pl-8 md:border-l-2 border-gray-100 flex flex-col justify-center space-y-2">
                <div class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-4 flex items-center gap-2">
                    <i class="fas fa-chart-line"></i> Statistik Cepat
                </div>
                <div class="stat-item text-sm c-text flex justify-between items-center py-4 border-b border-gray-100 cursor-pointer">
                    <span class="flex items-center gap-2">
                        <i class="fas fa-newspaper text-rose-600"></i> Postingan
                    </span>
                    <span class="font-black text-2xl text-gradient"><?php echo count($info_terkini); ?></span>
                </div>
                <div class="stat-item text-sm c-text flex justify-between items-center py-4 border-b border-gray-100 cursor-pointer">
                    <span class="flex items-center gap-2">
                        <i class="fas fa-images text-rose-600"></i> Foto Galeri
                    </span>
                    <span class="font-black text-2xl text-gradient"><?php echo $totalFotoGaleri; ?></span>
                </div>
                <div class="stat-item text-sm c-text flex justify-between items-center py-4 cursor-pointer">
                    <span class="flex items-center gap-2">
                        <i class="fas fa-calendar-check text-rose-600"></i> Agenda Aktif
                    </span>
                    <span class="font-black text-2xl text-gradient"><?php echo count($agenda); ?></span>
                </div>
            </aside>
            <?php endif; ?>
        </section>

        <!-- BERITA -->
        <section id="berita" class="mt-12">
            <div class="flex justify-between items-end mb-7 anim-element anim-fade-up delay-200">
                <div>
                    <h2 class="text-3xl font-black c-title flex items-center gap-3">
                        <i class="fas fa-newspaper text-rose-600 text-2xl"></i>
                        Berita Sekolah
                    </h2>
                    <div class="section-title-bar mt-3"></div>
                </div>
                <span class="text-xs c-text font-bold px-4 py-2 bg-gradient-to-r from-gray-100 to-white rounded-full border border-gray-200 shadow-sm flex items-center gap-2">
                    <i class="fas fa-bolt text-yellow-500"></i> Update Terkini
                </span>
            </div>

            <?php if (empty($berita)): ?>
                <div class="p-12 text-center border-2 border-dashed border-gray-200 rounded-3xl text-sm c-text anim-element anim-fade-in delay-300 bg-gradient-to-br from-gray-50 to-white">
                    <div class="text-6xl mb-4 opacity-30">
                        <i class="fas fa-inbox"></i>
                    </div>
                    <p class="font-semibold text-lg mb-2">Belum Ada Berita</p>
                    <p class="text-gray-400">Belum ada berita yang dipublikasikan saat ini.</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <?php foreach ($berita as $index => $b): ?>
                        <article class="berita-card rounded-2xl overflow-hidden anim-element anim-fade-up ease-quart shadow-lg hover:shadow-2xl" style="animation-delay: <?php echo 300 + ($index * 150); ?>ms; animation-fill-mode: forwards;">
                            <a href="post_detail.php?id=<?php echo (int)$b['id']; ?>" class="block h-full group">
                                <div class="h-52 bg-gradient-to-br from-gray-100 to-gray-50 overflow-hidden relative">
                                    <?php
                                    $cover = $b['cover_file'] ?? '';
                                    $cover_safe = safe_basename($cover);
                                    $cover_path = upload_path($cover_safe);
                                    if (!empty($cover_safe) && is_file($cover_path)): ?>
                                        <img src="uploads/<?php echo upload_url_escaped($cover_safe); ?>"
                                             alt="<?php echo htmlspecialchars($b['judul'], ENT_QUOTES, 'UTF-8'); ?>"
                                             class="w-full h-full object-cover">
                                    <?php else: ?>
                                        <div class="flex items-center justify-center h-full text-gray-300">
                                            <i class="fas fa-image text-6xl"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div class="absolute top-4 left-4">
                                        <span class="cat-label"><?= htmlspecialchars($b['kategori'] ?: 'Umum', ENT_QUOTES, 'UTF-8'); ?></span>
                                    </div>
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/40 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>
                                </div>

                                <div class="p-6">
                                    <div class="text-xs c-text mb-3 flex items-center gap-2 font-semibold">
                                        <i class="fas fa-calendar-alt text-rose-600"></i>
                                        <?php echo htmlspecialchars(date('d M Y', strtotime($b['created_at'])), ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                    <h3 class="font-black text-lg md:text-xl mb-3 c-title leading-tight line-clamp-2 group-hover:text-rose-700 transition"><?php echo htmlspecialchars($b['judul'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                    <p class="text-sm c-text line-clamp-2 mb-4 leading-relaxed">
                                        <?php
                                        $isi = $b['isi'] ?? '';
                                        if (mb_strlen($isi, 'UTF-8') > 110) {
                                            $isi = mb_substr($isi, 0, 110, 'UTF-8') . '...';
                                        }
                                        echo htmlspecialchars($isi, ENT_QUOTES, 'UTF-8');
                                        ?>
                                    </p>
                                    <div class="text-sm c-link flex items-center gap-2 font-bold group-hover:gap-3 transition-all">
                                        Baca Selengkapnya 
                                        <i class="fas fa-arrow-right transform group-hover:translate-x-1 transition-transform"></i>
                                    </div>
                                </div>
                            </a>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <!-- SIDEBAR -->
    <aside class="space-y-6">
        <!-- Widget Info Terkini -->
        <div class="glass-panel rounded-3xl p-7 anim-element anim-slide-left duration-700 delay-200">
            <h3 class="font-black mb-5 c-title flex items-center gap-3 text-lg">
                <div class="w-2 h-7 bg-gradient-to-b from-rose-600 to-rose-800 rounded-full shadow-lg"></div>
                <i class="fas fa-bolt text-yellow-500"></i>
                Informasi Terkini
            </h3>
            <?php if (empty($info_terkini)): ?>
                <p class="text-sm c-text italic text-center py-8 bg-gray-50 rounded-xl">
                    <i class="fas fa-info-circle text-2xl mb-2 block opacity-30"></i>
                    Belum ada informasi baru.
                </p>
            <?php else: ?>
                <div class="max-h-72 overflow-y-auto pr-2 custom-scrollbar space-y-3">
                    <?php foreach ($info_terkini as $i): ?>
                        <div class="info-item pb-3 border-b border-gray-100 last:border-0 last:pb-0">
                            <a href="post_detail.php?id=<?php echo (int)$i['id']; ?>" class="block group">
                                <div class="font-semibold text-sm c-text group-hover:text-rose-700 transition leading-snug mb-2 flex items-start gap-2">
                                    <i class="fas fa-chevron-right text-rose-600 text-xs mt-1 group-hover:translate-x-1 transition-transform"></i>
                                    <?php echo htmlspecialchars($i['judul'], ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                                <div class="text-xs text-gray-400 flex items-center gap-2">
                                    <i class="fas fa-clock"></i>
                                    <?php echo htmlspecialchars(date('d M Y, H:i', strtotime($i['created_at'])), ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Widget Agenda -->
        <div class="glass-panel rounded-3xl p-7 anim-element anim-slide-left duration-700 delay-300">
            <h3 class="font-black mb-5 c-title flex items-center gap-3 text-lg">
                <div class="w-2 h-7 bg-gradient-to-b from-rose-600 to-rose-800 rounded-full shadow-lg"></div>
                <i class="fas fa-calendar-check text-blue-600"></i>
                Agenda Sekolah
            </h3>

            <?php if (empty($agenda)): ?>
                <p class="text-sm c-text italic text-center py-8 bg-gray-50 rounded-xl">
                    <i class="fas fa-calendar-times text-2xl mb-2 block opacity-30"></i>
                    Belum ada agenda.
                </p>
            <?php else: ?>
                <ul class="space-y-4">
                    <?php foreach ($agenda as $ag): ?>
                        <li class="agenda-item relative pl-5 border-l-4 border-rose-100 hover:border-rose-600 transition-all duration-300">
                            <div class="absolute left-0 top-0 w-3 h-3 bg-rose-600 rounded-full -translate-x-[7px] shadow-lg"></div>
                            <div class="mb-2">
                                <a href="post_detail.php?id=<?= (int)$ag['id']; ?>" class="font-bold text-sm c-title hover:text-rose-700 transition flex items-center gap-2">
                                    <i class="fas fa-bookmark text-rose-600 text-xs"></i>
                                    <?= htmlspecialchars($ag['judul'], ENT_QUOTES, 'UTF-8'); ?>
                                </a>
                            </div>
                            <div class="text-xs text-gray-500 font-semibold bg-gradient-to-r from-gray-50 to-white inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-gray-100 shadow-sm">
                                <i class="fas fa-calendar-day text-rose-600"></i>
                                <?= htmlspecialchars(date('d M Y', strtotime($ag['created_at'])), ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                            <?php if (!empty($ag['isi'])): ?>
                                <div class="text-xs c-text mt-3 leading-relaxed bg-gray-50 p-3 rounded-lg">
                                    <?php
                                        $isi = strip_tags($ag['isi']);
                                        if (mb_strlen($isi, 'UTF-8') > 70) {
                                            $isi = mb_substr($isi, 0, 70, 'UTF-8') . '...';
                                        }
                                        echo htmlspecialchars($isi, ENT_QUOTES, 'UTF-8');
                                    ?>
                                </div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <a href="agenda_sekolah.php" class="btn-premium block mt-6 text-center text-sm font-bold py-3 rounded-xl c-link border-2 border-rose-100 hover:bg-rose-50 hover:border-rose-300 transition shadow-sm hover:shadow-md flex items-center justify-center gap-2">
                    Lihat Semua Agenda <i class="fas fa-arrow-right"></i>
                </a>
            <?php endif; ?>
        </div>

        <!-- Widget Lokasi -->
        <div class="glass-panel rounded-3xl p-7 anim-element anim-slide-left duration-700 delay-400 overflow-hidden">
            <h3 class="font-black mb-5 c-title flex items-center gap-3 text-lg">
                <div class="w-2 h-7 bg-gradient-to-b from-rose-600 to-rose-800 rounded-full shadow-lg"></div>
                <i class="fas fa-map-marker-alt text-green-600"></i>
                Lokasi
            </h3>
            <p class="text-sm c-text mb-4 flex items-start gap-2 bg-gray-50 p-3 rounded-lg">
                <i class="fas fa-building text-rose-600 mt-1"></i>
                <span>Jl. H. Jaeran No.1, Cinere, Depok, Jawa Barat</span>
            </p>

            <a href="peta_sekolah.php" class="block rounded-2xl overflow-hidden shadow-lg border-2 border-gray-200 group hover:border-rose-300 transition-all duration-500">
                <div class="h-44 w-full relative grayscale group-hover:grayscale-0 transition-all duration-700">
                    <iframe
                        class="w-full h-full"
                        src="https://www.google.com/maps?q=SMK+Tadika+Pertiwi+Cinere+Depok&hl=es;z=14&output=embed"
                        width="100%"
                        height="100%"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        style="pointer-events:none; border:0;">
                    </iframe>
                    <div class="absolute inset-0 bg-gradient-to-t from-black/20 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>
                </div>
            </a>

            <a href="peta_sekolah.php" class="btn-premium mt-5 block w-full text-center py-3.5 rounded-xl text-sm font-bold text-white transition-all shadow-lg hover:shadow-2xl transform hover:-translate-y-1 flex items-center justify-center gap-2" style="background: linear-gradient(135deg, var(--accent-maroon), var(--accent-light));">
                <i class="fas fa-map-marked-alt"></i>
                Buka Peta Google Maps
            </a>
        </div>
    </aside>
</div>

<!-- IMAGE MODAL -->
<div id="imgModal" class="fixed inset-0 hidden z-[9999] items-center justify-center bg-black/95 p-4 backdrop-blur-xl transition-opacity duration-300" onclick="backgroundClickClose(event)">
    <button class="absolute top-8 right-8 w-14 h-14 rounded-full bg-white/10 backdrop-blur-md text-white hover:bg-red-500 transition-all font-bold z-50 flex items-center justify-center text-3xl border-2 border-white/20 hover:border-red-500 hover:rotate-90 hover:scale-110" onclick="closeImageModal(event)">
        <i class="fas fa-times"></i>
    </button>
    <img class="max-w-[95vw] max-h-[90vh] rounded-2xl shadow-2xl border-2 border-white/10 transform transition-transform duration-300 scale-95" id="imgModalContent" src="" alt="">
    <div id="imgModalCaption" class="text-white text-lg mt-6 text-center font-semibold bg-black/50 py-4 px-8 rounded-2xl inline-block backdrop-blur-md border border-white/20 shadow-xl"></div>
</div>

<!-- SCRIPTS -->
<script>
// Hero Slider Logic
(function() {
    var track = document.getElementById('heroSliderTrack');
    var dotsContainer = document.getElementById('heroSliderDots');
    if (!track) return;

    var slides = track.children;
    var total  = slides.length;
    if (!total) return;

    var index = 0;

    // Create dots
    for (var i = 0; i < total; i++) {
        var d = document.createElement('div');
        d.className = 'hero-dot' + (i === 0 ? ' active' : '');
        d.dataset.index = i;
        d.addEventListener('click', function(e) {
            index = parseInt(this.dataset.index, 10);
            updateSlider();
        });
        dotsContainer.appendChild(d);
    }

    function updateSlider() {
        track.style.transform = 'translateX(-' + (index * 100) + '%)';
        var dots = dotsContainer.children;
        for (var j = 0; j < dots.length; j++) {
            var isActive = j === index;
            dots[j].classList.toggle('active', isActive);
        }
    }

    function nextSlide() {
        index = (index + 1) % total;
        updateSlider();
    }

    setInterval(nextSlide, 5000);
})();

// Image Modal Functions
function openImageModal(imgEl) {
    var modal   = document.getElementById('imgModal');
    var imgBox  = document.getElementById('imgModalContent');
    var caption = document.getElementById('imgModalCaption');

    var fullSrc = imgEl.getAttribute('data-full') || imgEl.src;
    var text    = imgEl.getAttribute('data-caption') || imgEl.alt || '';

    imgBox.src = fullSrc;
    imgBox.alt = text;
    caption.textContent = text;

    modal.classList.remove('hidden');
    modal.classList.add('flex');
    
    void modal.offsetWidth;
    
    imgBox.classList.remove('scale-95');
    imgBox.classList.add('scale-100');
}

function closeImageModal(event) {
    if (event) event.stopPropagation();
    
    var modal = document.getElementById('imgModal');
    var imgBox = document.getElementById('imgModalContent');
    
    imgBox.classList.remove('scale-100');
    imgBox.classList.add('scale-95');
    
    setTimeout(function() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }, 200);
}

function backgroundClickClose(event) {
    var modal = document.getElementById('imgModal');
    if (event.target === modal) {
        closeImageModal();
    }
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        var modal = document.getElementById('imgModal');
        if (!modal.classList.contains('hidden')) {
            closeImageModal();
        }
    }
});

// Toggle Profil Intro
function toggleProfilIntro(showFull) {
    var shortEl = document.getElementById('profilIntroShort');
    var fullEl  = document.getElementById('profilIntroFull');

    if (!shortEl || !fullEl) return;

    if (showFull) {
        shortEl.style.display = 'none';
        fullEl.style.display  = 'block';
    } else {
        fullEl.style.display  = 'none';
        shortEl.style.display = 'block';
    }
}

// Scroll Animations
document.addEventListener('DOMContentLoaded', function() {
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -80px 0px'
    };

    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.animationPlayState = 'running';
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);

    const animatedElements = document.querySelectorAll('.anim-element');
    animatedElements.forEach(el => observer.observe(el));
});

// Scroll to Top Button
window.addEventListener('scroll', function() {
    const scrollBtn = document.querySelector('.scroll-to-top');
    if (window.pageYOffset > 400) {
        scrollBtn.classList.add('show');
    } else {
        scrollBtn.classList.remove('show');
    }
});

// Smooth Scroll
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
</script>

<!-- FOOTER -->
<footer class="mt-20 border-t-2 border-gray-200 bg-gradient-to-br from-white via-gray-50 to-white relative overflow-hidden anim-element anim-fade-up delay-500 shadow-2xl">
    <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-rose-900 via-rose-600 to-rose-900"></div>
    
    <div class="max-w-6xl mx-auto px-4 py-12">
        <div class="grid md:grid-cols-3 gap-8 mb-8">
            <div>
                <h4 class="font-black text-gray-800 mb-4 text-lg flex items-center gap-2">
                    <i class="fas fa-school text-rose-600"></i>
                    SMK Tadika Pertiwi
                </h4>
                <p class="text-sm text-gray-600 leading-relaxed mb-3">
                    Lembaga pendidikan menengah kejuruan yang berkomitmen mencetak generasi unggul dan berkarakter.
                </p>
            </div>
            
            <div>
                <h4 class="font-black text-gray-800 mb-4 text-lg flex items-center gap-2">
                    <i class="fas fa-link text-rose-600"></i>
                    Tautan Cepat
                </h4>
                <ul class="space-y-2 text-sm">
                    <li><a href="profil.php?page=profil" class="text-gray-600 hover:text-rose-600 transition flex items-center gap-2"><i class="fas fa-chevron-right text-xs"></i> Profil Sekolah</a></li>
                    <li><a href="profil.php?page=visi-misi" class="text-gray-600 hover:text-rose-600 transition flex items-center gap-2"><i class="fas fa-chevron-right text-xs"></i> Visi & Misi</a></li>
                    <li><a href="galery.php" class="text-gray-600 hover:text-rose-600 transition flex items-center gap-2"><i class="fas fa-chevron-right text-xs"></i> Galeri Foto</a></li>
                    <li><a href="peta_sekolah.php" class="text-gray-600 hover:text-rose-600 transition flex items-center gap-2"><i class="fas fa-chevron-right text-xs"></i> Peta Sekolah</a></li>
                </ul>
            </div>
            
            <div>
                <h4 class="font-black text-gray-800 mb-4 text-lg flex items-center gap-2">
                    <i class="fas fa-address-card text-rose-600"></i>
                    Kontak
                </h4>
                <ul class="space-y-3 text-sm text-gray-600">
                    <li class="flex items-start gap-3">
                        <i class="fas fa-map-marker-alt text-rose-600 mt-1"></i>
                        <span>Jl. H. Jaeran No.1, Cinere<br>Depok, Jawa Barat</span>
                    </li>
                    <li class="flex items-center gap-3">
                        <i class="fas fa-envelope text-rose-600"></i>
                        <span>tadika.pertiwi@gmail.com</span>
                    </li>
                    <li class="flex items-center gap-3">
                        <i class="fas fa-phone text-rose-600"></i>
                        <span>(021) 7531622</span>
                    </li>
                </ul>
            </div>
        </div>
        
        <div class="border-t border-gray-200 pt-6 flex flex-col md:flex-row justify-between items-center gap-4 text-sm">
            <div class="text-gray-600 flex items-center gap-2">
                <i class="fas fa-copyright text-rose-600"></i>
                <span>&copy; <?php echo date('Y'); ?> SMK Tadika Pertiwi.</span>
            </div>
        </div>
    </div>
</footer>

</body>
</html>