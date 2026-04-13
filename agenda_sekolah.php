<?php
// agenda_sekolah.php
session_start();
require_once "koneksi.php";

if (!isset($koneksi) || !$koneksi) {
    die("Koneksi database tidak tersedia.");
}

// CEK ADMIN
 $isAdmin = (!empty($_SESSION['login']) && isset($_SESSION['role']) && $_SESSION['role'] === 'admin');

/*
    Ambil agenda dari tabel posts + kategori.
    Dianggap agenda = kategori:
    - Hari Besar Nasional
    - Lomba-lomba
    - Ujian
    - Agenda (Umum)

    Hanya ambil yang status-nya publish (atau null).
*/
 $sql = "
    SELECT
        p.id,
        p.judul,
        p.isi,
        p.created_at,
        p.status,
        k.judul AS kategori
    FROM posts p
    LEFT JOIN kategori k ON p.kategori_id = k.id
    WHERE k.judul IN ('Agenda', 'Hari Besar Nasional', 'Lomba-lomba', 'Ujian')
      AND (p.status IS NULL OR p.status = 'publish')
    ORDER BY p.created_at ASC
";

 $q_agenda = mysqli_query($koneksi, $sql);
if (!$q_agenda) {
    die('Gagal mengambil data agenda: ' . mysqli_error($koneksi));
}

 $agenda = [];
while ($row = mysqli_fetch_assoc($q_agenda)) {
    $agenda[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Agenda Kegiatan Sekolah - SMK Tadika Pertiwi</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<!-- Google Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">

<style>
    /* ================= CSS VARIABLES ================= */
    :root {
        /* Warna Maroon (Sesuai Original) */
        --maroon-dark: #6b1414;
        --maroon: #7f1d1d;
        --maroon-light: #991b1b;
        --maroon-accent: #b91c1c;

        /* Warna Pendukung */
        --bg-body: #fff5f5;
        --bg-card: #ffffff;
        --text-heading: #450a0a;
        --text-body: #374151;
        --text-muted: #6b7280;
        
        /* Effects */
        --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        --shadow-md: 0 4px 6px -1px rgba(127, 29, 29, 0.1), 0 2px 4px -1px rgba(127, 29, 29, 0.06);
        --shadow-lg: 0 10px 15px -3px rgba(127, 29, 29, 0.1), 0 4px 6px -2px rgba(127, 29, 29, 0.05);
        --radius: 16px;
        --transition: all 0.3s ease;
    }

    /* ================= RESET & BASE ================= */
    * { box-sizing: border-box; margin: 0; padding: 0; }

    body {
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        background-color: var(--bg-body);
        /* Pattern halus */
        background-image: 
            radial-gradient(at 0% 0%, rgba(127, 29, 29, 0.05) 0px, transparent 50%),
            radial-gradient(at 100% 100%, rgba(185, 28, 28, 0.05) 0px, transparent 50%);
        background-attachment: fixed;
        color: var(--text-body);
        min-height: 100vh;
        padding-top: 70px; /* Space for fixed navbar */
    }

    a { text-decoration: none; color: inherit; transition: var(--transition); }
    ul { list-style: none; }

    /* ================= NAVIGATION (Glassmorphism) ================= */
    .navbar {
        position: fixed;
        top: 0; left: 0; right: 0;
        height: 64px;
        background: rgba(255, 255, 255, 0.85);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border-bottom: 1px solid rgba(127, 29, 29, 0.08);
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 24px;
        z-index: 1000;
        box-shadow: var(--shadow-sm);
    }

    .nav-left { display: flex; align-items: center; gap: 24px; }
    
    .nav-link {
        font-size: 13px;
        font-weight: 600;
        color: var(--maroon);
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 8px 0;
        position: relative;
    }

    .nav-link::after {
        content: '';
        position: absolute;
        bottom: 0; left: 0; width: 0; height: 2px;
        background-color: var(--maroon);
        transition: width 0.3s;
    }

    .nav-link:hover::after { width: 100%; }

    .user-info {
        font-size: 13px;
        font-weight: 500;
        color: var(--text-muted);
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .user-avatar {
        width: 32px; height: 32px;
        background: var(--maroon);
        color: white;
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-weight: bold;
        font-size: 12px;
    }

    /* ================= CONTAINER & HERO ================= */
    .container {
        max-width: 1100px;
        margin: 0 auto;
        padding: 40px 20px 80px;
    }

    .page-header {
        text-align: center;
        margin-bottom: 50px;
    }

    .page-title {
        font-family: 'Playfair Display', serif;
        font-size: 36px;
        color: var(--text-heading);
        margin-bottom: 10px;
    }

    .page-subtitle {
        color: var(--text-muted);
        font-size: 15px;
        max-width: 600px;
        margin: 0 auto;
    }

    /* ================= GRID LAYOUT ================= */
    .agenda-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        gap: 24px;
    }

    /* ================= AGENDA CARD ================= */
    .agenda-card {
        background: var(--bg-card);
        border-radius: var(--radius);
        padding: 24px;
        box-shadow: var(--shadow-sm);
        border: 1px solid rgba(127, 29, 29, 0.05);
        display: flex;
        flex-direction: column;
        transition: var(--transition);
        position: relative;
        overflow: hidden;
    }

    .agenda-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--shadow-lg);
        border-color: rgba(127, 29, 29, 0.2);
    }

    /* Decorative top border */
    .agenda-card::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 4px;
        background: linear-gradient(90deg, var(--maroon-dark), var(--maroon-light));
        opacity: 0;
        transition: opacity 0.3s;
    }

    .agenda-card:hover::before { opacity: 1; }

    /* Card Header (Title & Meta) */
    .card-header {
        margin-bottom: 16px;
    }

    .card-meta {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 12px;
    }

    .badge-category {
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 4px 10px;
        background-color: rgba(127, 29, 29, 0.08);
        color: var(--maroon);
        border-radius: 20px;
    }

    .badge-status {
        font-size: 10px;
        padding: 2px 8px;
        border-radius: 4px;
        font-weight: 600;
        background-color: #f3f4f6;
        color: var(--text-muted);
    }
    
    .badge-status.publish {
        background-color: #fee2e2;
        color: var(--maroon);
    }

    .card-title {
        font-family: 'Playfair Display', serif;
        font-size: 20px;
        font-weight: 700;
        color: var(--text-heading);
        line-height: 1.4;
        margin-bottom: 8px;
    }

    .card-date {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        color: var(--text-muted);
    }

    .card-date svg {
        width: 14px; height: 14px;
        color: var(--maroon);
    }

    /* Card Body */
    .card-body {
        font-size: 14px;
        color: var(--text-body);
        line-height: 1.6;
        margin-bottom: 20px;
        flex-grow: 1; /* Pushes footer down */
    }

    /* Card Footer */
    .card-footer {
        margin-top: auto;
        padding-top: 16px;
        border-top: 1px solid #f3f4f6;
        display: flex;
        justify-content: flex-end;
    }

    .btn-detail {
        font-size: 13px;
        font-weight: 600;
        color: var(--maroon);
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .btn-detail:hover {
        color: var(--maroon-dark);
        gap: 8px; /* Slight movement */
    }

    /* ================= EMPTY STATE ================= */
    .empty-state {
        grid-column: 1 / -1;
        text-align: center;
        padding: 60px 20px;
        background: white;
        border-radius: var(--radius);
        border: 2px dashed #fecaca;
    }
    
    .empty-icon {
        font-size: 40px;
        margin-bottom: 16px;
        color: #fca5a5;
    }

    .empty-text {
        color: var(--text-muted);
        font-size: 15px;
    }

    /* ================= RESPONSIVE ================= */
    @media (max-width: 768px) {
        .navbar { padding: 0 16px; }
        .nav-left span { display: none; } /* Hide text, keep icon logic if any */
        .nav-link { font-size: 12px; }
        
        .container { padding: 30px 16px 60px; }
        .page-title { font-size: 28px; }
        
        .agenda-grid {
            grid-template-columns: 1fr; /* Single column on mobile */
        }
    }
</style>
</head>
<body>

<!-- Navigation -->
<nav class="navbar">
    <div class="nav-left">
        <a href="index.php" class="nav-link">Beranda</a>
        <a href="agenda_sekolah.php" class="nav-link" style="color: var(--text-heading);">Agenda</a>
        <a href="galery.php" class="nav-link">Galeri</a>
        <?php if ($isAdmin): ?>
            <a href="posts.php" class="nav-link">Kelola Post</a>
            <a href="dashboard_admin.php" class="nav-link" style="color: var(--maroon-dark);">Dashboard</a>
        <?php endif; ?>
    </div>
    <div class="user-info">
        <?php if (!empty($_SESSION['login'])): ?>
            <div class="user-avatar">
                <?= strtoupper(substr($_SESSION['username'], 0, 1)) ?>
            </div>
            <span style="display: none; @media(min-width: 768px){display:inline;}">
                <?= htmlspecialchars($_SESSION['username']) ?>
            </span>
        <?php else: ?>
            <span>Tamu</span>
        <?php endif; ?>
    </div>
</nav>

<div class="container">
    
    <!-- Page Header -->
    <header class="page-header">
        <h1 class="page-title">Agenda Sekolah</h1>
        <p class="page-subtitle">
            Jadwal kegiatan, acara penting, dan informasi terbaru dari lingkungan SMK Tadika Pertiwi.
        </p>
    </header>

    <!-- Main Content -->
    <main class="agenda-grid">
        
        <?php if (empty($agenda)): ?>
            <!-- Empty State -->
            <div class="empty-state">
                <div class="empty-icon">📅</div>
                <h3 style="color: var(--maroon); margin-bottom: 8px;">Belum Ada Agenda</h3>
                <p class="empty-text">
                    Saat ini belum ada kegiatan terjadwal. <br>
                    Silakan cek kembali nanti.
                </p>
            </div>
        <?php else: ?>

            <?php foreach ($agenda as $ag): ?>
                <article class="agenda-card">
                    <div class="card-header">
                        <div class="card-meta">
                            <!-- Category Badge -->
                            <span class="badge-category">
                                <?= htmlspecialchars($ag['kategori'] ?: 'Agenda'); ?>
                            </span>
                            
                            <!-- Admin Only Status -->
                            <?php if ($isAdmin): ?>
                                <span class="badge-status <?= ($ag['status'] === 'publish' ? 'publish' : ''); ?>">
                                    <?= htmlspecialchars($ag['status'] ?: 'Draft'); ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <h2 class="card-title">
                            <?= htmlspecialchars($ag['judul']); ?>
                        </h2>
                        
                        <div class="card-date">
                            <!-- Calendar Icon SVG -->
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <span>
                                <?php 
                                    $date = date('d F Y', strtotime($ag['created_at']));
                                    echo $date;
                                ?>
                            </span>
                        </div>
                    </div>

                    <?php if (!empty($ag['isi'])): ?>
                        <div class="card-body">
                            <?php
                            // Truncate text nicely
                            $isi = strip_tags($ag['isi']);
                            if (strlen($isi) > 150) {
                                $isi = substr($isi, 0, 150) . '...';
                            }
                            ?>
                            <p><?= htmlspecialchars($isi); ?></p>
                        </div>
                    <?php endif; ?>

                    <div class="card-footer">
                        <a href="post_detail.php?id=<?= (int)$ag['id']; ?>" class="btn-detail">
                            Lihat Detail 
                            <!-- Arrow Right Icon SVG -->
                            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                            </svg>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>

        <?php endif; ?>

    </main>
</div>

</body>
</html>