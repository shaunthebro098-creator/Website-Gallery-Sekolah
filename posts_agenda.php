<?php
// posts_agenda.php
session_start();
require_once "koneksi.php";

// Hanya admin yang boleh akses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

if (!isset($koneksi) || !$koneksi) {
    die("Koneksi database tidak tersedia.");
}

// ================== KONFIGURASI AGENDA ==================
// Tambahkan kategori "Agenda" agar muncul di pilihan
 $agendaKategoriJudul = [
    'Hari Besar Nasional',
    'Lomba-lomba',
    'Ujian',
    'Agenda'
];

 $errors  = [];
 $success = "";

// Helper string IN (...) untuk query statis
 $agendaInSql = "'Agenda'";

// ================== HANDLE HAPUS ==================
if (isset($_GET['hapus'])) {
    $hapus_id = (int) $_GET['hapus'];

    // Pastikan yang dihapus hanya yang termasuk agenda
    $sqlDel = "
        DELETE p FROM posts p
        LEFT JOIN kategori k ON p.kategori_id = k.id
        WHERE p.id = ? 
        AND k.judul IN ($agendaInSql)
    ";
    if ($stmtDel = mysqli_prepare($koneksi, $sqlDel)) {
        mysqli_stmt_bind_param($stmtDel, "i", $hapus_id);
        mysqli_stmt_execute($stmtDel);
        $row_affected = mysqli_stmt_affected_rows($stmtDel);
        mysqli_stmt_close($stmtDel);

        if ($row_affected > 0) {
            $success = "Agenda berhasil dihapus.";
        } else {
            $errors[] = "Agenda tidak ditemukan atau bukan termasuk kategori agenda.";
        }
    } else {
        $errors[] = "Gagal menghapus agenda (query error).";
    }
}

// ================== HANDLE SIMPAN (TAMBAH / EDIT) ==================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan'])) {
    $id          = isset($_POST['id']) ? (int) $_POST['id'] : 0;
    $judul       = trim($_POST['judul'] ?? '');
    $isi         = trim($_POST['isi'] ?? '');
    $kategori_id = isset($_POST['kategori_id']) ? (int) $_POST['kategori_id'] : 0;
    $status      = $_POST['status'] ?? 'publish';

    // Validasi
    if ($judul === '') {
        $errors[] = "Judul agenda wajib diisi.";
    }
    if ($isi === '') {
        $errors[] = "Deskripsi agenda wajib diisi.";
    }
    if ($kategori_id <= 0) {
        $errors[] = "Kategori agenda wajib dipilih.";
    }

    // Pastikan kategori yang dipilih memang termasuk kategori agenda yang diizinkan
    if ($kategori_id > 0) {
        $cekKat = mysqli_prepare($koneksi, "SELECT judul FROM kategori WHERE id = ? LIMIT 1");
        mysqli_stmt_bind_param($cekKat, "i", $kategori_id);
        mysqli_stmt_execute($cekKat);
        $resKat = mysqli_stmt_get_result($cekKat);
        $rowKat = mysqli_fetch_assoc($resKat);
        mysqli_stmt_close($cekKat);

        if (!$rowKat || !in_array($rowKat['judul'], $agendaKategoriJudul, true)) {
            $errors[] = "Kategori yang dipilih tidak valid sebagai agenda.";
        }
    }

    if (empty($errors)) {
        if ($id > 0) {
            // UPDATE
            $sql = "UPDATE posts SET judul = ?, isi = ?, kategori_id = ?, status = ? WHERE id = ?";
            if ($stmt = mysqli_prepare($koneksi, $sql)) {
                mysqli_stmt_bind_param($stmt, "ssisi", $judul, $isi, $kategori_id, $status, $id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $success = "Agenda berhasil diperbarui.";
            } else {
                $errors[] = "Gagal menyimpan agenda (query update error).";
            }
        } else {
            // INSERT
            $sql = "INSERT INTO posts (judul, isi, kategori_id, status, created_at) VALUES (?, ?, ?, ?, NOW())";
            if ($stmt = mysqli_prepare($koneksi, $sql)) {
                mysqli_stmt_bind_param($stmt, "ssis", $judul, $isi, $kategori_id, $status);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $success = "Agenda baru berhasil ditambahkan.";
            } else {
                $errors[] = "Gagal menyimpan agenda (query insert error).";
            }
        }
    }
}

// ================== AMBIL DATA KATEGORI AGENDA ==================
 $kategoriAgenda = [];
 $kat_q = mysqli_query(
    $koneksi,
    "SELECT id, judul 
     FROM kategori 
     WHERE judul IN ($agendaInSql)
     ORDER BY judul ASC"
);
if ($kat_q) {
    while ($row = mysqli_fetch_assoc($kat_q)) {
        $kategoriAgenda[$row['id']] = $row['judul'];
    }
}
 $kategoriKosong = empty($kategoriAgenda);

// ================== AMBIL DATA LIST AGENDA ==================
 $agendaList = [];
 $agenda_q = mysqli_query(
    $koneksi,
    "SELECT 
        p.id,
        p.judul,
        LEFT(p.isi, 140) AS ringkas,
        p.created_at,
        p.status,
        k.judul AS kategori
     FROM posts p
     LEFT JOIN kategori k ON p.kategori_id = k.id
     WHERE k.judul IN ($agendaInSql)
     ORDER BY p.created_at DESC"
);
if ($agenda_q) {
    while ($row = mysqli_fetch_assoc($agenda_q)) {
        $agendaList[] = $row;
    }
}

// ================== PERSIAPAN DATA FORM (TAMBAH / EDIT) ==================
 $form_id          = 0;
 $form_judul       = "";
 $form_isi         = "";
 $form_kategori_id = 0;
 $form_status      = "publish";

// Jika mode EDIT (GET ?edit=ID) dan belum submit POST, isi form dari database
if (isset($_GET['edit']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $edit_id = (int) $_GET['edit'];
    $stmtE = mysqli_prepare(
        $koneksi,
        "SELECT p.id, p.judul, p.isi, p.kategori_id, p.status, k.judul AS kategori
         FROM posts p
         LEFT JOIN kategori k ON p.kategori_id = k.id
         WHERE p.id = ?
         AND k.judul IN ($agendaInSql)
         LIMIT 1"
    );
    mysqli_stmt_bind_param($stmtE, "i", $edit_id);
    mysqli_stmt_execute($stmtE);
    $resE = mysqli_stmt_get_result($stmtE);
    $rowE = mysqli_fetch_assoc($resE);
    mysqli_stmt_close($stmtE);

    if ($rowE) {
        $form_id          = $rowE['id'];
        $form_judul       = $rowE['judul'];
        $form_isi         = $rowE['isi'];
        $form_kategori_id = (int)$rowE['kategori_id'];
        $form_status      = $rowE['status'] ?: 'publish';
    }
}

// Jika POST (baik berhasil atau ada error), pakai nilai dari POST untuk sticky form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan'])) {
    $form_id          = isset($_POST['id']) ? (int) $_POST['id'] : 0;
    $form_judul       = $_POST['judul'] ?? "";
    $form_isi         = $_POST['isi'] ?? "";
    $form_kategori_id = isset($_POST['kategori_id']) ? (int) $_POST['kategori_id'] : 0;
    $form_status      = $_POST['status'] ?? "publish";
}

// Nama admin untuk header
 $nama_admin = isset($_SESSION['username']) ? $_SESSION['username'] : 'Administrator';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Agenda Sekolah - Admin</title>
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
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-gradient-to-br from-red-900 to-rose-700 rounded-lg flex items-center justify-center text-white shadow-lg">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                </div>
                <div>
                    <h1 class="text-lg font-bold text-gray-900 leading-tight">Manajemen Agenda</h1>
                    <p class="text-xs text-gray-500">Hari Besar, Lomba, Ujian, dan Kegiatan</p>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <div class="hidden md:flex flex-col items-end text-right">
                    <span class="text-sm font-semibold text-gray-900"><?= htmlspecialchars($nama_admin) ?></span>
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

<main class="flex-grow max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full">

    <!-- NOTIFIKASI ERROR -->
    <?php if (!empty($errors)): ?>
        <div class="mb-6 rounded-xl border border-red-200 bg-red-50 text-red-800 px-4 py-3 text-sm shadow-sm flex items-start gap-3 animate-on-scroll anim-fade-up duration-700">
            <svg class="w-5 h-5 text-red-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <div>
                <div class="font-semibold mb-1">Terjadi kesalahan:</div>
                <ul class="list-disc list-inside space-y-0.5">
                    <?php foreach ($errors as $e): ?>
                        <li><?= htmlspecialchars($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>

    <!-- NOTIFIKASI SUKSES -->
    <?php if ($success): ?>
        <div class="mb-6 rounded-xl border border-green-200 bg-green-50 text-green-800 px-4 py-3 text-sm shadow-sm flex items-center gap-3 animate-on-scroll anim-fade-up duration-700">
            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span><?= htmlspecialchars($success) ?></span>
        </div>
    <?php endif; ?>

    <!-- WARNING KATEGORI KOSONG -->
    <?php if ($kategoriKosong): ?>
        <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 text-amber-900 px-4 py-3 text-sm shadow-sm flex items-start gap-3 animate-on-scroll anim-fade-up duration-700 delay-100">
            <svg class="w-5 h-5 text-amber-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <div>
                <strong>Belum ada kategori agenda.</strong><br>
                Silakan tambahkan kategori <span class="font-semibold">"Hari Besar Nasional", "Lomba-lomba", "Ujian", atau "Agenda"</span> 
                terlebih dahulu di menu <span class="font-semibold">Kategori Galeri</span> pada Dashboard.
            </div>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">

        <!-- FORM CARD -->
        <section class="lg:col-span-5 animate-on-scroll anim-fade-up duration-700 delay-200">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 sticky top-24">
                <div class="flex items-center justify-between mb-6 border-b border-gray-100 pb-4">
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">
                            <?= $form_id > 0 ? 'Edit Agenda' : 'Tambah Agenda' ?>
                        </h2>
                        <p class="text-xs text-gray-500 mt-1">Isi formulir di bawah ini.</p>
                    </div>
                    <?php if ($form_id > 0): ?>
                        <a href="posts_agenda.php" class="text-xs font-medium text-rose-600 hover:text-rose-800 flex items-center gap-1">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            Baru
                        </a>
                    <?php endif; ?>
                </div>

                <form method="post" class="space-y-5">
                    <input type="hidden" name="id" value="<?= (int)$form_id ?>">

                    <!-- Judul -->
                    <div>
                        <label for="judul" class="block text-sm font-medium text-gray-700 mb-1.5">Judul Agenda</label>
                        <input type="text" id="judul" name="judul"
                               class="input-focus w-full bg-white border border-gray-300 rounded-lg px-4 py-2.5 text-gray-900 text-sm shadow-sm transition-colors placeholder-gray-400"
                               placeholder="Contoh: Ujian Tengah Semester Ganjil"
                               value="<?= htmlspecialchars($form_judul) ?>" required>
                    </div>

                    <!-- Kategori -->
                    <div>
                        <label for="kategori_id" class="block text-sm font-medium text-gray-700 mb-1.5">Kategori</label>
                        <select id="kategori_id" name="kategori_id"
                                class="input-focus w-full bg-white border border-gray-300 rounded-lg px-4 py-2.5 text-gray-900 text-sm shadow-sm appearance-none"
                                <?= $kategoriKosong ? 'disabled' : '' ?>
                                required>
                            <?php if ($kategoriKosong): ?>
                                <option value="">-- Kategori kosong --</option>
                            <?php else: ?>
                                <option value="">-- Pilih Kategori --</option>
                                <?php foreach ($kategoriAgenda as $kid => $kj): ?>
                                    <option value="<?= (int)$kid ?>" <?= $form_kategori_id == $kid ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($kj) ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <!-- Status -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Status</label>
                        <div class="flex gap-4">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="status" value="publish" class="w-4 h-4 text-rose-600 focus:ring-rose-500 border-gray-300" <?= $form_status === 'publish' ? 'checked' : '' ?>>
                                <span class="text-sm text-gray-700">Publish</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="status" value="draft" class="w-4 h-4 text-rose-600 focus:ring-rose-500 border-gray-300" <?= $form_status === 'draft' ? 'checked' : '' ?>>
                                <span class="text-sm text-gray-700">Draft</span>
                            </label>
                        </div>
                        <p class="text-xs text-gray-400 mt-2">Draft tidak akan muncul di halaman publik.</p>
                    </div>

                    <!-- Isi -->
                    <div>
                        <label for="isi" class="block text-sm font-medium text-gray-700 mb-1.5">Deskripsi Lengkap</label>
                        <textarea id="isi" name="isi" rows="7"
                                  class="input-focus w-full bg-white border border-gray-300 rounded-lg px-4 py-2.5 text-gray-900 text-sm shadow-sm resize-none"
                                  placeholder="Tuliskan detail kegiatan, waktu, tempat, dan peserta..."><?= htmlspecialchars($form_isi) ?></textarea>
                    </div>

                    <div class="pt-2">
                        <button type="submit" name="simpan"
                                class="w-full inline-flex items-center justify-center gap-2 bg-rose-800 hover:bg-rose-900 text-white text-sm font-semibold px-4 py-3 rounded-lg shadow-md hover:shadow-lg transition-all transform active:scale-95"
                                <?= $kategoriKosong ? 'disabled title="Tambahkan kategori dulu"' : '' ?>>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path></svg>
                            <?= $form_id > 0 ? 'Simpan Perubahan' : 'Tambah Agenda Baru' ?>
                        </button>
                    </div>
                </form>
            </div>
        </section>

        <!-- LIST CARD -->
        <section class="lg:col-span-7 animate-on-scroll anim-slide-right duration-1000 delay-100">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 h-full">
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">Daftar Agenda</h2>
                        <p class="text-xs text-gray-500 mt-1">Riwayat dan jadwal kegiatan sekolah.</p>
                    </div>
                    <div class="bg-gray-100 text-gray-600 text-xs font-semibold px-3 py-1.5 rounded-full border border-gray-200">
                        Total: <?= count($agendaList) ?>
                    </div>
                </div>

                <div class="space-y-4 max-h-[600px] overflow-y-auto pr-2 custom-scrollbar">
                    <?php if (empty($agendaList)): ?>
                        <div class="text-center py-10 text-gray-400 border-2 border-dashed border-gray-200 rounded-xl">
                            <svg class="mx-auto h-12 w-12 text-gray-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                            <p>Belum ada data agenda.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($agendaList as $index => $ag): ?>
                            <div class="group relative bg-gray-50 hover:bg-white border border-gray-200 hover:border-rose-200 rounded-xl p-4 transition-all duration-300 shadow-sm hover:shadow-md animate-on-scroll anim-fade-up duration-700" style="animation-delay: <?= (200 + ($index * 50)) ?>ms;">
                                <div class="flex justify-between items-start gap-4">
                                    <div class="flex-1">
                                        <div class="flex items-center gap-2 mb-1">
                                            <span class="text-xs font-bold px-2 py-0.5 rounded bg-white border border-gray-200 text-gray-600 shadow-sm">
                                                <?= htmlspecialchars($ag['kategori'] ?: '-') ?>
                                            </span>
                                            <span class="text-[10px] text-gray-400 font-mono">
                                                <?= htmlspecialchars(substr($ag['created_at'], 0, 10)) ?>
                                            </span>
                                        </div>
                                        <h3 class="font-bold text-gray-800 text-sm mb-2 leading-snug">
                                            <?= htmlspecialchars($ag['judul']) ?>
                                        </h3>
                                        <?php if (!empty($ag['ringkas'])): ?>
                                            <p class="text-xs text-gray-600 leading-relaxed line-clamp-2">
                                                <?= htmlspecialchars($ag['ringkas']) ?><?= strlen($ag['ringkas']) >= 140 ? '...' : '' ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="flex flex-col items-end gap-2 shrink-0 opacity-100 sm:opacity-0 sm:group-hover:opacity-100 transition-opacity">
                                        <div class="flex flex-col gap-2">
                                            <a href="posts_agenda.php?edit=<?= (int)$ag['id'] ?>"
                                               class="text-xs flex items-center gap-1 text-indigo-600 hover:text-indigo-800 font-medium bg-white px-3 py-1.5 rounded-lg border border-gray-200 shadow-sm hover:shadow hover:border-indigo-200 transition">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                                Edit
                                            </a>
                                            <a href="posts_agenda.php?hapus=<?= (int)$ag['id'] ?>"
                                               onclick="return confirm('Yakin ingin menghapus agenda ini?');"
                                               class="text-xs flex items-center gap-1 text-rose-600 hover:text-rose-800 font-medium bg-white px-3 py-1.5 rounded-lg border border-gray-200 shadow-sm hover:shadow hover:border-rose-200 transition">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                Hapus
                                            </a>
                                        </div>
                                        <a href="post_detail.php?id=<?= (int)$ag['id'] ?>" target="_blank" class="text-[10px] text-rose-500 hover:text-rose-700 underline decoration-dotted">
                                            Lihat di Web
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>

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

</body>
</html>