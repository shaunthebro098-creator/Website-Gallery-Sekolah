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
$agendaInSql = "'Hari Besar Nasional','Lomba-lomba','Ujian','Agenda'";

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
    <title>Kelola Agenda Sekolah - SMK Tadika Pertiwi</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-900 text-slate-100 min-h-screen">

<!-- HEADER -->
<header class="bg-emerald-900 text-emerald-50 shadow-lg border-b border-emerald-700 sticky top-0 z-20">
    <div class="max-w-6xl mx-auto px-4 py-4 flex items-center justify-between">
        <div>
            <h1 class="text-xl md:text-2xl font-bold tracking-wide">Kelola Agenda Sekolah</h1>
            <p class="text-sm text-emerald-200 mt-1">
                SMK Tadika Pertiwi &mdash; Manajemen agenda (Hari Besar, Lomba, Ujian, Agenda Umum).
            </p>
        </div>
        <div class="text-right text-sm">
            <div>Admin: <span class="font-semibold"><?= htmlspecialchars($nama_admin) ?></span></div>
            <div class="mt-2 flex justify-end gap-2 flex-wrap">
                <a href="dashboard_admin.php"
                   class="inline-block bg-slate-800 hover:bg-slate-700 text-slate-100 px-3 py-1.5 rounded-full text-xs md:text-sm shadow">
                    &laquo; Kembali ke Dashboard
                </a>
                <a href="index.php" target="_blank"
                   class="inline-block bg-emerald-600 hover:bg-emerald-500 text-emerald-50 px-3 py-1.5 rounded-full text-xs md:text-sm shadow">
                    Lihat Homepage
                </a>
            </div>
        </div>
    </div>
</header>

<main class="max-w-6xl mx-auto px-4 py-6 space-y-6">

    <!-- NOTIFIKASI -->
    <?php if (!empty($errors)): ?>
        <div class="rounded-xl border border-rose-500 bg-rose-900/60 text-rose-50 px-4 py-3 text-sm">
            <div class="font-semibold mb-1">Terjadi kesalahan:</div>
            <ul class="list-disc list-inside space-y-0.5">
                <?php foreach ($errors as $e): ?>
                    <li><?= htmlspecialchars($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="rounded-xl border border-emerald-500 bg-emerald-900/60 text-emerald-50 px-4 py-3 text-sm">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($kategoriKosong): ?>
        <div class="rounded-xl border border-amber-500 bg-amber-900/60 text-amber-50 px-4 py-3 text-xs md:text-sm">
            <strong>Catatan:</strong> Belum ada kategori agenda
            <span class="font-semibold">("Hari Besar Nasional", "Lomba-lomba", "Ujian", "Agenda")</span>
            di tabel <code>kategori</code>.<br>
            Silakan tambah terlebih dahulu di menu <span class="font-semibold">"Kategori Galeri"</span> pada dashboard admin,
            agar pilihan kategori di bawah tidak kosong.
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- FORM TAMBAH / EDIT AGENDA -->
        <section class="bg-slate-800/90 border border-slate-700 rounded-2xl shadow-xl p-5">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h2 class="text-lg font-semibold text-emerald-300">
                        <?= $form_id > 0 ? 'Edit Agenda Sekolah' : 'Tambah Agenda Sekolah' ?>
                    </h2>
                    <p class="text-xs text-slate-300 mt-1">
                        Kategori agenda: Hari Besar Nasional, Lomba-lomba, Ujian, Agenda.
                    </p>
                </div>
                <?php if ($form_id > 0): ?>
                    <a href="posts_agenda.php"
                       class="text-[11px] bg-slate-700 hover:bg-slate-600 px-3 py-1 rounded-full border border-slate-500">
                        + Tambah baru
                    </a>
                <?php endif; ?>
            </div>

            <form method="post" class="space-y-3">
                <input type="hidden" name="id" value="<?= (int)$form_id ?>">

                <!-- Judul -->
                <div>
                    <label class="block text-sm mb-1">Judul Agenda</label>
                    <input type="text" name="judul"
                           class="w-full rounded-lg bg-slate-900/70 border border-slate-600 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
                           value="<?= htmlspecialchars($form_judul) ?>" required>
                </div>

                <!-- Kategori -->
                <div>
                    <label class="block text-sm mb-1">Kategori Agenda</label>
                    <select name="kategori_id"
                            class="w-full rounded-lg bg-slate-900/70 border border-slate-600 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
                            <?= $kategoriKosong ? 'disabled' : '' ?>
                            required>
                        <?php if ($kategoriKosong): ?>
                            <option value="">
                                -- Belum ada kategori agenda. Tambahkan di menu "Kategori Galeri" --
                            </option>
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
                    <label class="block text-sm mb-1">Status</label>
                    <select name="status"
                            class="w-full rounded-lg bg-slate-900/70 border border-slate-600 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        <option value="publish" <?= $form_status === 'publish' ? 'selected' : '' ?>>Publish</option>
                        <option value="draft"   <?= $form_status === 'draft'   ? 'selected' : '' ?>>Draft</option>
                    </select>
                    <p class="text-[11px] text-slate-400 mt-1">
                        Draft tidak akan tampil di halaman depan sampai diubah menjadi Publish.
                    </p>
                </div>

                <!-- Isi -->
                <div>
                    <label class="block text-sm mb-1">Deskripsi / Isi Agenda</label>
                    <textarea name="isi" rows="6"
                              class="w-full rounded-lg bg-slate-900/70 border border-slate-600 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
                              required><?= htmlspecialchars($form_isi) ?></textarea>
                    <p class="text-[11px] text-slate-400 mt-1">
                        Isi bisa berisi tanggal pelaksanaan, jam, tempat, peserta, atau informasi penting lainnya.
                    </p>
                </div>

                <div class="pt-2 flex justify-end">
                    <button type="submit" name="simpan"
                            class="inline-flex items-center gap-1 bg-emerald-600 hover:bg-emerald-500 text-emerald-50 text-sm font-semibold px-4 py-2 rounded-full shadow"
                            <?= $kategoriKosong ? 'disabled title="Tambahkan kategori agenda dulu di menu Kategori Galeri"' : '' ?>>
                        💾 Simpan Agenda
                    </button>
                </div>
            </form>
        </section>

        <!-- LIST AGENDA -->
        <section class="bg-slate-800/90 border border-slate-700 rounded-2xl shadow-xl p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-lg font-semibold text-sky-300">Daftar Agenda Sekolah</h2>
                <span class="text-xs text-slate-300">
                    Total: <?= count($agendaList) ?> agenda
                </span>
            </div>

            <?php if (empty($agendaList)): ?>
                <p class="text-sm text-slate-300">
                    Belum ada agenda yang tercatat. Tambahkan agenda melalui form di sebelah kiri.
                </p>
            <?php else: ?>
                <div class="space-y-3 max-h-[480px] overflow-y-auto pr-1">
                    <?php foreach ($agendaList as $ag): ?>
                        <div class="rounded-xl border border-slate-700 bg-slate-900/70 px-3 py-3 text-sm">
                            <div class="flex justify-between items-start gap-3">
                                <div>
                                    <div class="font-semibold text-slate-50">
                                        <?= htmlspecialchars($ag['judul']) ?>
                                    </div>
                                    <div class="text-[11px] text-slate-400 mt-0.5">
                                        <?= htmlspecialchars($ag['kategori'] ?: '-') ?>
                                        &middot;
                                        <?= htmlspecialchars(substr($ag['created_at'], 0, 16)) ?>
                                        &middot;
                                        <span class="<?= $ag['status'] === 'publish' ? 'text-emerald-300' : 'text-amber-300' ?>">
                                            <?= htmlspecialchars($ag['status'] ?: '-') ?>
                                        </span>
                                    </div>
                                    <?php if (!empty($ag['ringkas'])): ?>
                                        <div class="mt-1 text-slate-200 text-[13px]">
                                            <?= htmlspecialchars($ag['ringkas']) ?><?= strlen($ag['ringkas']) >= 140 ? '…' : '' ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="flex flex-col items-end gap-1 shrink-0">
                                    <a href="posts_agenda.php?edit=<?= (int)$ag['id'] ?>"
                                       class="text-[11px] bg-sky-700 hover:bg-sky-600 text-sky-50 px-3 py-1 rounded-full">
                                        ✏️ Edit
                                    </a>
                                    <a href="posts_agenda.php?hapus=<?= (int)$ag['id'] ?>"
                                       onclick="return confirm('Yakin ingin menghapus agenda ini?');"
                                       class="text-[11px] bg-rose-700 hover:bg-rose-600 text-rose-50 px-3 py-1 rounded-full">
                                        🗑 Hapus
                                    </a>
                                    <a href="post_detail.php?id=<?= (int)$ag['id'] ?>" target="_blank"
                                       class="text-[11px] text-emerald-300 hover:text-emerald-200 mt-1">
                                        Lihat di publik &raquo;
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

    </div>
</main>

<footer class="border-t border-slate-700 mt-6 bg-slate-900/95">
    <div class="max-w-6xl mx-auto px-4 py-4 text-xs md:text-sm text-slate-300 flex justify-between flex-wrap gap-2">
        <span>&copy; <?= date('Y') ?> SMK Tadika Pertiwi &ndash; Modul Kelola Agenda Sekolah.</span>
        <span>Panel Admin • Versi 1.1</span>
    </div>
</footer>

</body>
</html>
