<?php
// admin_profile_edit.php
session_start();
require_once "koneksi.php";

if (!isset($koneksi) || !$koneksi) {
    die("Koneksi database tidak tersedia.");
}

// Cek login & role admin
if (empty($_SESSION['login']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// tentukan bagian mana yang mau diedit
$page = isset($_GET['page']) ? $_GET['page'] : 'profil';

if ($page === 'visi-misi') {
    $judul_profile_db = 'Visi & Misi';
    $label_page       = 'Visi & Misi';
} else {
    $judul_profile_db = 'Profil';
    $label_page       = 'Profil Sekolah';
}

// ambil data kalau sudah ada
$stmt = mysqli_prepare($koneksi, "SELECT id, isi FROM profile WHERE judul = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $judul_profile_db);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data   = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

$success = "";

// jika form disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isi = $_POST['isi'] ?? '';

    if ($data) {
        // UPDATE
        $stmt = mysqli_prepare($koneksi, "UPDATE profile SET isi = ?, created_at = NOW() WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $isi, $data['id']);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    } else {
        // INSERT baru
        $stmt = mysqli_prepare($koneksi, "INSERT INTO profile (judul, isi) VALUES (?, ?)");
        mysqli_stmt_bind_param($stmt, "ss", $judul_profile_db, $isi);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    $success = "Konten '$label_page' berhasil disimpan.";

    // reload data terupdate
    $stmt = mysqli_prepare($koneksi, "SELECT id, isi FROM profile WHERE judul = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $judul_profile_db);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $data   = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit <?php echo htmlspecialchars($label_page); ?> - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <style>
        :root{
            --bg: #050814;
            --bg-2:#070b1a;

            --panel: #0b1220;     /* wrap */
            --panel-soft:#0f172a; /* area isi lebih terang */
            --border: rgba(148,163,184,0.18);
            --border-strong: rgba(148,163,184,0.28);

            --text: #e5e7eb;
            --muted:#9aa4b2;

            --accent:#22c55e;     /* hijau */
            --accent-soft: rgba(34,197,94,0.14);
            --accent-border: rgba(34,197,94,0.40);

            --shadow: 0 12px 30px rgba(0,0,0,0.45);
            --radius: 12px;
        }

        *{box-sizing:border-box}

        body {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background:
                radial-gradient(900px 450px at 10% -10%, rgba(34,197,94,0.10), transparent 60%),
                radial-gradient(900px 500px at 90% 10%, rgba(56,189,248,0.10), transparent 60%),
                linear-gradient(180deg, var(--bg) 0%, var(--bg-2) 40%, var(--bg) 100%);
            margin: 0;
            min-height: 100vh;
            color: var(--text);
            padding: 18px;
        }

        .wrap {
            max-width: 900px;
            margin: 22px auto 30px;
            background:
                linear-gradient(180deg, rgba(15,23,42,0.92), rgba(2,6,23,0.92));
            padding: 20px 22px;
            border-radius: var(--radius);
            border: 1px solid var(--border);
            box-shadow: var(--shadow);
        }

        h1 {
            margin-top: 0;
            font-size: 20px;
            color: #e2e8f0;
            letter-spacing: .2px;
        }

        label{
            color:#cbd5e1;
            font-weight:600;
        }

        /* textarea dibuat sedikit lebih terang */
        textarea {
            width: 100%;
            min-height: 260px;
            padding: 12px 12px;
            font-size: 14px;
            font-family: inherit;

            background:
                linear-gradient(180deg, rgba(30,41,59,0.70), rgba(15,23,42,0.85));
            color: #f8fafc;

            border-radius: 10px;
            border: 1px solid var(--border-strong);
            outline: none;
            transition: .18s ease;
        }
        textarea:focus{
            border-color: var(--accent-border);
            box-shadow: 0 0 0 3px var(--accent-soft);
        }

        .btn {
            background:
                linear-gradient(90deg, rgba(34,197,94,0.18), rgba(16,185,129,0.18));
            color: #ecfdf5;
            padding: 9px 16px;
            border-radius: 10px;
            border: 1px solid var(--accent-border);
            cursor: pointer;
            font-size: 14px;
            font-weight: 700;
            transition: .18s ease;
        }
        .btn:hover {
            background:
                linear-gradient(90deg, rgba(34,197,94,0.30), rgba(16,185,129,0.30));
            box-shadow: 0 0 0 2px rgba(34,197,94,0.12);
        }

        .alert {
            padding: 9px 10px;
            background: rgba(34,197,94,0.12);
            color: #bbf7d0;
            font-size: 12.5px;
            border-radius: 8px;
            margin-bottom: 10px;
            border: 1px solid rgba(34,197,94,0.35);
        }

        .tabs {
            margin-bottom: 12px;
            display:flex;
            gap:8px;
            flex-wrap: wrap;
        }
        .tabs a {
            font-size: 12.5px;
            text-decoration: none;
            padding: 6px 12px;
            border-radius: 999px;

            background: rgba(148,163,184,0.10);
            border: 1px solid var(--border);
            color: #d1d5db;

            transition: .18s ease;
            display:inline-block;
        }
        .tabs a:hover{
            background: rgba(34,197,94,0.10);
            border-color: rgba(34,197,94,0.35);
            color: #ecfdf5;
        }
        .tabs a.active {
            background: rgba(34,197,94,0.22);
            border-color: rgba(34,197,94,0.55);
            color: #ecfdf5;
            font-weight: 700;
        }

        .top-links {
            font-size: 12px;
            margin-bottom: 10px;
        }
        .top-links a {
            color: #86efac;
            text-decoration: none;
            padding: 4px 0;
            display:inline-block;
        }
        .top-links a:hover{
            text-decoration: underline;
        }

        .hint{
            margin-top:10px;
            font-size:12px;
            color: var(--muted);
        }
    </style>
</head>
<body>
<div class="wrap">
    <div class="top-links">
        <a href="dashboard_admin.php">← Kembali ke Dashboard</a>
    </div>

    <h1>Edit <?php echo htmlspecialchars($label_page); ?></h1>

    <div class="tabs">
        <a href="admin_profile_edit.php?page=profil" class="<?php echo $page==='profil' ? 'active' : ''; ?>">Profil Sekolah</a>
        <a href="admin_profile_edit.php?page=visi-misi" class="<?php echo $page==='visi-misi' ? 'active' : ''; ?>">Visi &amp; Misi</a>
    </div>

    <?php if (!empty($success)): ?>
        <div class="alert"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <form method="post">
        <label for="isi" style="font-size:13px;">Isi <?php echo htmlspecialchars($label_page); ?></label><br>
        <textarea name="isi" id="isi"><?php echo htmlspecialchars($data['isi'] ?? ''); ?></textarea>
        <br><br>
        <button type="submit" class="btn">Simpan</button>
    </form>

    <p class="hint">
        Konten ini akan ditampilkan di halaman
        <?php if ($page === 'visi-misi'): ?>
            <strong>Visi &amp; Misi</strong> (profil.php?page=visi-misi)
        <?php else: ?>
            <strong>Profil Sekolah</strong> (profil.php?page=profil)
        <?php endif; ?>.
    </p>
</div>
</body>
</html>
