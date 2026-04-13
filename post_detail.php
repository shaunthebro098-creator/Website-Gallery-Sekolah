<?php
// post_detail.php
session_start();
require_once "koneksi.php";

if (!isset($koneksi) || !$koneksi) {
    die("Koneksi database tidak tersedia.");
}

// Ambil ID dari URL
 $post_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($post_id <= 0) {
    die("Berita tidak ditemukan.");
}

// Ambil data post + kategori + petugas (opsional)
// Menggunakan prepared statement untuk keamanan (Best Practice)
 $stmt_post = $koneksi->prepare("
    SELECT 
        p.*,
        k.judul AS kategori,
        pt.username AS penulis
    FROM posts p
    LEFT JOIN kategori k ON p.kategori_id = k.id
    LEFT JOIN petugas pt ON p.petugas_id = pt.id
    WHERE p.id = ?
    LIMIT 1
");
 $stmt_post->bind_param("i", $post_id);
 $stmt_post->execute();
 $post_q = $stmt_post->get_result();

if (!$post_q || mysqli_num_rows($post_q) === 0) {
    die("Berita tidak ditemukan.");
}
 $post = mysqli_fetch_assoc($post_q);

// Ambil foto-foto terkait post ini
 $sql_foto = "
    SELECT f.*
    FROM galery g
    JOIN foto f ON f.galery_id = g.id
    WHERE g.post_id = $post_id
    ORDER BY f.id ASC
";
 $foto_q = mysqli_query($koneksi, $sql_foto);
 $fotos = [];
if ($foto_q) {
    while ($row = mysqli_fetch_assoc($foto_q)) {
        $fotos[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title><?php echo htmlspecialchars($post['judul']); ?> - SMK Tadika Pertiwi</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<!-- Google Fonts untuk sentuhan Elegan -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">

<style>
    /* ================= CSS VARIABLES ================= */
    :root {
        /* Warna Utama (Tidak diubah, sesuai request) */
        --maroon-dark: #6b1414;
        --maroon: #7f1d1d;
        --maroon-light: #991b1b;
        --maroon-accent: #b91c1c; /* Warna aksen lebih terang */

        /* Background & Surface */
        --bg-body: #fff5f5;
        --bg-card: #ffffff;
        --bg-glass: rgba(255, 255, 255, 0.85);

        /* Text */
        --text-heading: #450a0a; /* Maroon sangat gelap untuk judul */
        --text-body: #374151;
        --text-muted: #6b7280;

        /* Effects */
        --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        --shadow-lg: 0 20px 40px -5px rgba(127, 29, 29, 0.15), 0 10px 20px -5px rgba(127, 29, 29, 0.1);
        --radius-xl: 16px;
        --radius-2xl: 24px;
        
        /* Transitions */
        --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    /* ================= RESET & BASE ================= */
    * { box-sizing: border-box; margin: 0; padding: 0; }

    body {
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        background-color: var(--bg-body);
        /* Pola background halus */
        background-image: 
            radial-gradient(at 0% 0%, rgba(127, 29, 29, 0.05) 0px, transparent 50%),
            radial-gradient(at 100% 100%, rgba(185, 28, 28, 0.05) 0px, transparent 50%);
        background-attachment: fixed;
        color: var(--text-body);
        line-height: 1.7;
        min-height: 100vh;
        padding-top: 70px; /* Space for fixed navbar */
    }

    a { text-decoration: none; color: inherit; transition: var(--transition); }
    ul { list-style: none; }
    img { max-width: 100%; display: block; }

    /* ================= NAVIGATION ================= */
    .navbar {
        position: fixed;
        top: 0; left: 0; right: 0;
        height: 64px;
        background: rgba(255, 255, 255, 0.7);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border-bottom: 1px solid rgba(127, 29, 29, 0.08);
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 24px;
        z-index: 1000;
    }

    .nav-left, .nav-right { display: flex; align-items: center; gap: 20px; }
    
    .nav-link {
        font-size: 13px;
        font-weight: 600;
        color: var(--maroon);
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 8px 12px;
        border-radius: 6px;
    }

    .nav-link:hover {
        background-color: rgba(127, 29, 29, 0.08);
    }

    .school-brand {
        font-size: 14px;
        font-weight: 600;
        color: var(--text-muted);
        display: flex;
        align-items: center;
        gap: 6px;
    }
    
    .school-brand::before {
        content: '';
        display: block;
        width: 8px;
        height: 8px;
        background-color: var(--maroon);
        border-radius: 50%;
    }

    /* ================= MAIN CONTAINER ================= */
    .container {
        max-width: 840px;
        margin: 0 auto;
        padding: 40px 20px 80px;
    }

    /* Breadcrumb / Back */
    .back-nav {
        margin-bottom: 24px;
    }
    
    .btn-back {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 13px;
        font-weight: 600;
        color: var(--maroon);
        padding: 8px 16px;
        background: rgba(127, 29, 29, 0.05);
        border-radius: 30px;
        transition: var(--transition);
    }

    .btn-back:hover {
        background: var(--maroon);
        color: white;
        transform: translateY(-1px);
    }

    /* ================= ARTICLE CARD ================= */
    .article-card {
        background: var(--bg-card);
        border-radius: var(--radius-2xl);
        box-shadow: var(--shadow-lg);
        overflow: hidden; /* Contains the image radius */
        border: 1px solid rgba(127, 29, 29, 0.05);
        animation: fadeIn 0.8s ease-out;
    }

    /* HEADER SECTION */
    .card-header {
        padding: 40px 40px 20px;
        text-align: center;
    }

    .meta-tags {
        display: flex;
        justify-content: center;
        gap: 10px;
        margin-bottom: 16px;
        flex-wrap: wrap;
    }

    .tag {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.8px;
        padding: 6px 12px;
        border-radius: 4px;
    }

    .tag-category {
        background-color: rgba(127, 29, 29, 0.1);
        color: var(--maroon);
    }

    .tag-date {
        background-color: #f3f4f6;
        color: var(--text-muted);
    }

    .post-title {
        font-family: 'Playfair Display', serif;
        font-size: 32px;
        font-weight: 700;
        color: var(--text-heading);
        line-height: 1.3;
        margin-bottom: 16px;
    }

    .post-author {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        font-size: 13px;
        color: var(--text-muted);
    }

    .author-name {
        color: var(--maroon);
        font-weight: 600;
    }

    /* COVER IMAGE */
    .media-container {
        position: relative;
        margin: 0 0 30px;
        padding: 0 20px;
    }

    .post-cover {
        width: 100%;
        height: 420px; /* Fixed height for elegance */
        object-fit: cover;
        border-radius: var(--radius-xl);
        box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        transition: transform 0.5s ease;
    }

    /* CONTENT BODY */
    .content-body {
        padding: 0 50px 40px;
    }

    .prose {
        font-size: 16px;
        color: var(--text-body);
        white-space: pre-line;
    }

    .prose p {
        margin-bottom: 1.5em;
    }

    .prose p:last-child {
        margin-bottom: 0;
    }

    /* ================= GALLERY SECTION ================= */
    .gallery-section {
        padding: 30px 50px 50px;
        border-top: 1px solid rgba(127, 29, 29, 0.06);
        background: linear-gradient(to bottom, #fff, #fafafa);
    }

    .section-label {
        font-family: 'Playfair Display', serif;
        font-size: 20px;
        color: var(--maroon);
        margin-bottom: 20px;
        text-align: center;
        position: relative;
        display: inline-block;
        left: 50%;
        transform: translateX(-50%);
    }

    .section-label::after {
        content: '';
        display: block;
        width: 40px;
        height: 2px;
        background: var(--maroon);
        margin: 8px auto 0;
    }

    .gallery-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
        gap: 16px;
    }

    .gallery-item {
        position: relative;
        overflow: hidden;
        border-radius: 12px;
        aspect-ratio: 1 / 1;
        cursor: pointer;
        border: 1px solid rgba(0,0,0,0.05);
        box-shadow: var(--shadow-sm);
    }

    .gallery-item img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.6s cubic-bezier(0.25, 0.46, 0.45, 0.94);
    }

    .gallery-item:hover img {
        transform: scale(1.1);
    }

    .gallery-overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(to top, rgba(107, 20, 20, 0.6), transparent);
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    .gallery-item:hover .gallery-overlay {
        opacity: 1;
    }

    /* ================= FOOTER ================= */
    .site-footer {
        text-align: center;
        padding: 40px;
        color: var(--text-muted);
        font-size: 13px;
        border-top: 1px solid rgba(127, 29, 29, 0.05);
        margin-top: 40px;
    }

    /* ================= RESPONSIVE ================= */
    @media (max-width: 768px) {
        .navbar { padding: 0 16px; }
        .nav-text { display: none; } /* Hide text on small screens, keep icon if added */
        
        .container { padding: 20px 16px 60px; }
        
        .card-header { padding: 30px 20px 10px; }
        .post-title { font-size: 24px; }
        
        .media-container { padding: 0; margin-top: 20px; }
        .post-cover { height: 250px; border-radius: 0; }
        
        .content-body { padding: 24px 20px; }
        .gallery-section { padding: 30px 20px; }
    }

    /* Animations */
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>
</head>

<body>

<!-- Top Navigation Bar -->
<nav class="navbar">
    <div class="nav-left">
        <a href="index.php" class="nav-link">Beranda</a>
        <?php if (!empty($_SESSION['login']) && isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <a href="dashboard_admin.php" class="nav-link" style="color: var(--text-heading);">Dashboard</a>
        <?php endif; ?>
    </div>
    <div class="nav-right">
        <div class="school-brand">SMK Tadika Pertiwi</div>
    </div>
</nav>

<div class="container">
    
    <!-- Back Button (SUDAH DIPERBAIKI KE INDEX.PHP) -->
    <div class="back-nav">
        <a href="index.php" class="btn-back">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
            Kembali
        </a>
    </div>

    <article class="article-card">
        
        <!-- Article Header -->
        <header class="card-header">
            <div class="meta-tags">
                <span class="tag tag-category">
                    <?php echo htmlspecialchars($post['kategori'] ?: 'Umum'); ?>
                </span>
                <span class="tag tag-date">
                    <?php 
                        $date = new DateTime($post['created_at']);
                        echo $date->format('d F Y');
                    ?>
                </span>
            </div>
            
            <h1 class="post-title">
                <?php echo htmlspecialchars($post['judul']); ?>
            </h1>

            <div class="post-author">
                <span>Ditulis oleh <span class="author-name"><?php echo htmlspecialchars($post['penulis'] ?: 'Admin'); ?></span></span>
                <span>•</span>
                <span>Dibaca <?php echo isset($post['views']) ? number_format($post['views']) : '0'; ?> kali</span>
            </div>
        </header>

        <!-- Cover Image -->
        <?php if (!empty($fotos)): ?>
            <div class="media-container">
                <?php
                $cover = $fotos[0]['file'];
                $cover_path = __DIR__ . '/uploads/' . $cover;
                if (!empty($cover) && is_file($cover_path)):
                ?>
                    <img src="uploads/<?php echo htmlspecialchars($cover); ?>" 
                         alt="<?php echo htmlspecialchars($post['judul']); ?>" 
                         class="post-cover">
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Content Body -->
        <div class="content-body">
            <div class="prose">
                <?php echo nl2br(htmlspecialchars($post['isi'] ?? '')); ?>
            </div>
        </div>

        <!-- Gallery Section (If exists) -->
        <?php if (count($fotos) > 1): ?>
            <section class="gallery-section">
                <div class="section-label">Dokumentasi</div>
                <div class="gallery-grid">
                    <?php
                    for ($i = 1; $i < count($fotos); $i++):
                        $f = $fotos[$i];
                        $path = __DIR__ . '/uploads/' . $f['file'];
                        if (!empty($f['file']) && is_file($path)):
                    ?>
                        <div class="gallery-item">
                            <img src="uploads/<?php echo htmlspecialchars($f['file']); ?>" 
                                 alt="<?php echo htmlspecialchars($f['judul'] ?? 'Foto Kegiatan'); ?>" 
                                 loading="lazy">
                            <div class="gallery-overlay"></div>
                        </div>
                    <?php
                        endif;
                    endfor;
                    ?>
                </div>
            </section>
        <?php endif; ?>

    </article>
</div>

<footer class="site-footer">
    &copy; <?php echo date('Y'); ?> SMK Tadika Pertiwi. All Rights Reserved.
</footer>

</body>
</html>