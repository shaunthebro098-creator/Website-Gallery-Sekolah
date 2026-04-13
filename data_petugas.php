<?php
session_start();
require_once 'koneksi.php';

// Pastikan hanya admin yang boleh akses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// ========== TAMBAH PETUGAS BARU ==========
if (isset($_POST['simpan'])) {
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password = $_POST['password'];
    $role     = $_POST['role'];

    if ($username !== '' && $password !== '') {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        $sql = "INSERT INTO petugas (username, password, role) 
                VALUES ('$username', '$password_hash', '$role')";
        mysqli_query($koneksi, $sql);
    }

    header("Location: data_petugas.php");
    exit;
}

// ========== UPDATE PETUGAS ==========
if (isset($_POST['update'])) {
    $id       = (int)$_POST['id'];
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password = $_POST['password'];
    $role     = $_POST['role'];

    if ($id > 0) {
        if ($password !== '') {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $sql = "UPDATE petugas 
                    SET username='$username', password='$password_hash', role='$role'
                    WHERE id=$id";
        } else {
            $sql = "UPDATE petugas 
                    SET username='$username', role='$role'
                    WHERE id=$id";
        }
        mysqli_query($koneksi, $sql);
    }

    header("Location: data_petugas.php");
    exit;
}

// ========== HAPUS PETUGAS ==========
if (isset($_GET['hapus'])) {
    $hapus_id = (int)$_GET['hapus'];

    if ($hapus_id > 0 && (!isset($_SESSION['petugas_id']) || $hapus_id != $_SESSION['petugas_id'])) {
        mysqli_query($koneksi, "DELETE FROM petugas WHERE id=$hapus_id");
    }

    header("Location: data_petugas.php");
    exit;
}

// ========== MODE EDIT ==========
 $edit_mode = false;
 $edit_row  = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    if ($edit_id > 0) {
        $q_edit = mysqli_query($koneksi, "SELECT * FROM petugas WHERE id=$edit_id LIMIT 1");
        if ($q_edit && mysqli_num_rows($q_edit) === 1) {
            $edit_row  = mysqli_fetch_assoc($q_edit);
            $edit_mode = true;
        }
    }
}

// ========== AMBIL DATA PETUGAS ==========
 $petugas = [];
 $q_petugas = mysqli_query($koneksi, "SELECT * FROM petugas ORDER BY created_at DESC");
if ($q_petugas) {
    while ($row = mysqli_fetch_assoc($q_petugas)) {
        $petugas[] = $row;
    }
}

 $nama_admin = isset($_SESSION['username']) ? $_SESSION['username'] : 'Administrator';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Petugas - SMK Tadika Pertiwi</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f3f4f6; 
            background-image: radial-gradient(#e5e7eb 1px, transparent 1px);
            background-size: 20px 20px;
        }
        
        /* Custom Scrollbar */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #f1f1f1; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

        /* Input Focus Ring Custom */
        .input-focus:focus {
            outline: none;
            border-color: #991b1b; /* Rose-800 */
            box-shadow: 0 0 0 3px rgba(153, 27, 27, 0.1);
            transition: all 0.3s ease;
        }

        /* =========================================
           ANIMASI CEPAT (FAST ENTRANCE)
           ========================================= */
        
        @keyframes slideUpFade {
            from {
                opacity: 0;
                transform: translateY(20px); /* Jarak lebih pendek */
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Kelas dasar animasi - DIPERCEPAT JADI 0.4s */
        .animate-enter {
            opacity: 0; 
            animation: slideUpFade 0.4s cubic-bezier(0.25, 1, 0.5, 1) forwards; 
        }

        /* Delay yang lebih singkat agar tidak lama */
        .delay-1 { animation-delay: 0.05s; } 
        .delay-2 { animation-delay: 0.1s; } 
        .delay-3 { animation-delay: 0.15s; } 
        .delay-4 { animation-delay: 0.2s; } 

        /* Hover Effects */
        .btn-hover {
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .btn-hover:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .btn-hover:active {
            transform: translateY(0);
        }

        .table-row-hover {
            transition: background-color 0.2s ease, transform 0.2s ease;
        }
        .table-row-hover:hover {
            background-color: #fff1f2; 
            transform: scale(1.005); 
        }

    </style>
</head>

<body class="text-gray-800 min-h-screen flex flex-col">

<!-- NAVBAR HEADER (Glassmorphism) -->
<nav class="sticky top-0 z-50 bg-white/80 backdrop-blur-md border-b border-gray-200 shadow-sm animate-enter delay-1">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16">
            <!-- Logo / Brand -->
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-gradient-to-br from-red-900 to-rose-700 rounded-lg flex items-center justify-center text-white shadow-lg">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                </div>
                <div>
                    <h1 class="text-lg font-bold text-gray-900 leading-tight">Manajemen Petugas</h1>
                    <p class="text-xs text-gray-500">SMK Tadika Pertiwi</p>
                </div>
            </div>

            <!-- User Menu -->
            <div class="flex items-center gap-4">
                <div class="hidden md:flex flex-col items-end text-right">
                    <span class="text-sm font-semibold text-gray-900"><?= htmlspecialchars($nama_admin) ?></span>
                    <span class="text-xs text-rose-700 font-medium">Administrator</span>
                </div>
                
                <div class="h-8 w-px bg-gray-300 mx-2"></div>

                <div class="flex gap-2">
                    <a href="dashboard_admin.php" class="btn-hover px-3 py-2 rounded-lg text-sm font-medium text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition">
                        Dashboard
                    </a>
                    <a href="logout.php" class="btn-hover px-3 py-2 rounded-lg text-sm font-medium text-white bg-red-800 hover:bg-red-900 shadow-md transition">
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </div>
</nav>

<main class="flex-grow max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full">

    <!-- PAGE HEADER -->
    <div class="mb-8 animate-enter delay-2">
        <h2 class="text-2xl font-bold text-gray-900">Pengguna Sistem</h2>
        <p class="text-gray-500 mt-1">Kelola akses login untuk admin dan petugas sekolah.</p>
    </div>

    <!-- FORM CARD -->
    <section class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 mb-8 animate-enter delay-3">
        <div class="flex items-center justify-between mb-6 border-b border-gray-100 pb-4">
            <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                <span class="w-1 h-6 bg-rose-800 rounded-full"></span>
                <?= $edit_mode ? 'Edit Data Petugas' : 'Tambah Petugas Baru' ?>
            </h3>
            <?php if ($edit_mode): ?>
                <a href="data_petugas.php" class="text-sm text-gray-500 hover:text-red-600 transition flex items-center gap-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    Batal Edit
                </a>
            <?php endif; ?>
        </div>

        <form method="POST" action="">
            <?php if ($edit_mode): ?>
                <input type="hidden" name="id" value="<?= (int)$edit_row['id'] ?>">
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-6">
                
                <!-- Input Username -->
                <div class="md:col-span-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Username</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                        </div>
                        <input type="text"
                               name="username"
                               class="input-focus w-full pl-10 pr-3 py-2.5 bg-gray-50 border border-gray-300 rounded-lg text-sm text-gray-900 placeholder-gray-400 transition-colors"
                               placeholder="Masukkan username"
                               value="<?= $edit_mode ? htmlspecialchars($edit_row['username']) : '' ?>"
                               required>
                    </div>
                </div>

                <!-- Input Password -->
                <div class="md:col-span-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Password <span class="text-xs font-normal text-gray-500">(<?= $edit_mode ? 'Biarkan kosong jika tidak diubah' : 'Wajib diisi' ?>)</span>
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                        </div>
                        <input type="password"
                               name="password"
                               class="input-focus w-full pl-10 pr-3 py-2.5 bg-gray-50 border border-gray-300 rounded-lg text-sm text-gray-900 placeholder-gray-400 transition-colors"
                               placeholder="<?= $edit_mode ? '******' : 'Masukkan password' ?>"
                               <?= $edit_mode ? '' : 'required' ?>>
                    </div>
                </div>

                <!-- Input Role -->
                <div class="md:col-span-3">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Role</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        </div>
                        <select name="role"
                                class="input-focus w-full pl-10 pr-3 py-2.5 bg-gray-50 border border-gray-300 rounded-lg text-sm text-gray-900 appearance-none cursor-pointer">
                            <?php $current_role = $edit_mode ? $edit_row['role'] : 'guest'; ?>
                            <option value="admin" <?= $current_role === 'admin' ? 'selected' : '' ?>>Administrator</option>
                            <option value="guest" <?= $current_role === 'guest' ? 'selected' : '' ?>>Guest / Petugas</option>
                        </select>
                        <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                            <svg class="h-4 w-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="md:col-span-1 flex items-end">
                    <button type="submit" 
                            name="<?= $edit_mode ? 'update' : 'simpan' ?>"
                            class="btn-hover w-full bg-rose-800 hover:bg-rose-900 text-white font-semibold py-2.5 px-4 rounded-lg shadow-sm transition-all duration-200 flex items-center justify-center gap-2 transform active:scale-95">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <?= $edit_mode ? 'Update' : 'Simpan' ?>
                    </button>
                </div>

            </div>
        </form>
    </section>

    <!-- TABLE CARD -->
    <section class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden animate-enter delay-4">
        <div class="px-6 py-4 border-b border-gray-200 bg-gray-50/50 flex justify-between items-center">
            <h3 class="font-semibold text-gray-800">Daftar Petugas</h3>
            <span class="text-xs font-medium px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-800 border border-rose-200">
                Total: <?= count($petugas) ?> Akun
            </span>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-600">
                <thead class="bg-gray-50 text-gray-900 font-medium uppercase tracking-wider text-xs">
                    <tr>
                        <th class="px-6 py-4">No</th>
                        <th class="px-6 py-4">Username</th>
                        <th class="px-6 py-4 text-center">Role</th>
                        <th class="px-6 py-4">Dibuat</th>
                        <th class="px-6 py-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($petugas)): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-gray-400">
                                <svg class="mx-auto h-12 w-12 text-gray-300 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                                <p>Belum ada data petugas.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($petugas as $p): ?>
                            <tr class="table-row-hover">
                                <td class="px-6 py-4 font-medium text-gray-900"><?= $no++ ?></td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="h-8 w-8 rounded-full bg-rose-100 flex items-center justify-center text-rose-800 font-bold text-xs">
                                            <?= strtoupper(substr($p['username'], 0, 1)) ?>
                                        </div>
                                        <span class="font-medium text-gray-900"><?= htmlspecialchars($p['username']) ?></span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <?php if (($p['role'] ?? '') === 'admin'): ?>
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-red-50 text-red-700 border border-red-100">
                                            <span class="w-1.5 h-1.5 rounded-full bg-red-600"></span>
                                            Admin
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700 border border-gray-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-gray-500"></span>
                                            Guest
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 text-gray-500 whitespace-nowrap">
                                    <?= htmlspecialchars($p['created_at']) ?>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <a href="data_petugas.php?edit=<?= (int)$p['id'] ?>" 
                                           class="btn-hover p-2 text-amber-600 hover:bg-amber-50 hover:text-amber-700 rounded-lg transition-colors" title="Edit">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                        </a>
                                        
                                        <?php $is_self = isset($_SESSION['petugas_id']) && $_SESSION['petugas_id'] == $p['id']; ?>
                                        <a href="data_petugas.php?hapus=<?= (int)$p['id'] ?>" 
                                           class="btn-hover p-2 text-red-600 hover:bg-red-50 hover:text-red-700 rounded-lg transition-colors
                                                  <?= $is_self ? 'opacity-50 cursor-not-allowed' : '' ?>" 
                                           onclick="return confirm('Yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.')" 
                                           title="Hapus">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</main>

</body>
</html>