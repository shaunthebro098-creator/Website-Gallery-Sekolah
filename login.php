<?php
/**
 * LOGIN ADMIN / PETUGAS
 * Redesign: Fluid Spring Motion — Deep Maroon & White
 */
session_start();
require_once 'koneksi.php';

// --- LOGIC PHP TETAP SAMA ---
if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password = $_POST['password'];

    $q = mysqli_query($koneksi, "SELECT * FROM petugas WHERE username='$username' LIMIT 1");
    $d = mysqli_fetch_assoc($q);

    if ($d && password_verify($password, $d['password'])) {
        $_SESSION['login'] = true;
        $_SESSION['username'] = $d['username'];
        $_SESSION['role'] = $d['role'];
        $_SESSION['petugas_id'] = $d['id'];

        header("Location: " . ($d['role'] === 'admin' ? "dashboard_admin.php" : "index.php"));
        exit;
    } else {
        $error = true;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login Admin | SMK Tadika Pertiwi</title>
<link rel="icon" href="uploads/logoSMK.png">
<!-- Fonts: Syne (Artistic) & DM Sans (Clean) -->
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700;800&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;1,9..40,300&display=swap" rel="stylesheet">
<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
/* ── 1. RESET & VARIABLES ── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; outline: none; }

:root {
    --primary:      #800020;
    --primary-dark: #4a0012;
    --primary-light: #a61c36;
    --white:        #ffffff;
    --bg-body:      #f9f9f9;
    --text-main:    #1a1a1a;
    --text-sub:     #666666;
    
    /* Physics Curves (Agar tidak kaku) */
    --ease-spring:  cubic-bezier(0.175, 0.885, 0.32, 1.275); /* Efek Pantul Halus */
    --ease-smooth:  cubic-bezier(0.23, 1, 0.32, 1); /* Elegan & Smooth */
}

html, body {
    height: 100%;
    font-family: 'DM Sans', sans-serif;
    background: var(--bg-body);
    overflow: hidden; /* Mencegah scroll glitch */
    cursor: default;
}

/* ── 2. LAYOUT ── */
.main-wrapper {
    display: grid;
    grid-template-columns: 1.2fr 0.8fr; /* Kiri sedikit lebih lebar */
    width: 100%;
    height: 100vh;
    position: relative;
}

/* ── 3. LEFT PANEL (Interactive Art) ── */
.left-panel {
    background: linear-gradient(135deg, var(--primary-dark), var(--primary));
    position: relative;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    color: var(--white);
    overflow: hidden;
    perspective: 1000px; /* Untuk efek 3D */
}

/* Floating Elements (Digerakkan JS nanti) */
.shape {
    position: absolute;
    border-radius: 50%;
    opacity: 0.15;
    filter: blur(40px);
    transition: transform 0.1s linear; /* Smooth mouse follow */
    z-index: 1;
}
.shape-1 { width: 400px; height: 400px; background: #d6336c; top: -10%; left: -10%; }
.shape-2 { width: 300px; height: 300px; background: #6f42c1; bottom: -5%; right: -5%; }
.shape-3 { width: 150px; height: 150px; background: #fff; top: 40%; left: 60%; opacity: 0.08; }

.content-art {
    z-index: 2;
    text-align: center;
    max-width: 400px;
    padding: 20px;
}

.logo-area {
    margin-bottom: 2rem;
    opacity: 0;
    transform: scale(0.8);
    animation: springIn 1s var(--ease-spring) 0.2s forwards;
}

.logo-area img {
    width: 80px;
    height: 80px;
    background: rgba(255,255,255,0.15);
    padding: 15px;
    border-radius: 20px;
    margin-bottom: 1rem;
    backdrop-filter: blur(10px);
    box-shadow: 0 20px 40px rgba(0,0,0,0.2);
}

.art-title {
    font-family: 'Syne', sans-serif;
    font-size: 3rem;
    font-weight: 800;
    line-height: 1.1;
    margin-bottom: 1rem;
    opacity: 0;
    transform: translateY(30px);
    animation: slideUpFade 1s var(--ease-smooth) 0.4s forwards;
}

.art-desc {
    font-size: 1.1rem;
    opacity: 0.85;
    line-height: 1.6;
    font-weight: 300;
    opacity: 0;
    transform: translateY(20px);
    animation: slideUpFade 1s var(--ease-smooth) 0.6s forwards;
}

/* ── 4. RIGHT PANEL (Form) ── */
.right-panel {
    background: var(--white);
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    z-index: 10;
}

/* Background pattern halus */
.right-panel::before {
    content: '';
    position: absolute;
    width: 100%; height: 100%;
    background-image: radial-gradient(#800020 1px, transparent 1px);
    background-size: 30px 30px;
    opacity: 0.03;
    z-index: 0;
}

.login-card {
    width: 100%;
    max-width: 400px;
    padding: 40px;
    background: rgba(255, 255, 255, 0.8);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(0,0,0,0.05);
    border-radius: 30px;
    box-shadow: 0 30px 60px rgba(0,0,0,0.05);
    position: relative;
    z-index: 2;
    
    /* Initial State for Animation */
    opacity: 0;
    transform: translateY(40px) rotateX(5deg); /* Sedikit miring 3D */
    animation: cardEntrance 1.2s var(--ease-smooth) 0.5s forwards;
}

.card-header h2 {
    font-family: 'Syne', sans-serif;
    font-size: 2rem;
    color: var(--primary);
    margin-bottom: 0.5rem;
    font-weight: 800;
}

.card-header p { color: var(--text-sub); margin-bottom: 2.5rem; }

/* Inputs */
.input-group { margin-bottom: 1.5rem; position: relative; }

.label {
    display: block;
    font-size: 0.8rem;
    font-weight: 700;
    color: var(--primary);
    margin-bottom: 0.5rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    opacity: 0; /* Animasi Staggered */
    animation: fadeIn 0.5s ease 1s forwards;
}

.input-box {
    position: relative;
    opacity: 0;
    animation: fadeIn 0.5s ease 1.1s forwards;
}

.input-field {
    width: 100%;
    padding: 16px 20px;
    padding-right: 45px;
    border: 2px solid #eee;
    border-radius: 14px;
    font-size: 1rem;
    font-family: 'DM Sans', sans-serif;
    color: var(--text-main);
    background: #fff;
    transition: all 0.3s var(--ease-smooth);
}

.input-field:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 4px rgba(128, 0, 32, 0.05);
    transform: translateY(-2px);
}

.toggle-btn {
    position: absolute;
    right: 15px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    cursor: pointer;
    color: #aaa;
    transition: 0.3s;
}
.toggle-btn:hover { color: var(--primary); }

/* Button */
.btn-submit {
    width: 100%;
    padding: 16px;
    border: none;
    border-radius: 14px;
    background: var(--primary);
    color: white;
    font-family: 'Syne', sans-serif;
    font-weight: 700;
    font-size: 1rem;
    cursor: pointer;
    margin-top: 1rem;
    position: relative;
    overflow: hidden;
    transition: transform 0.2s var(--ease-spring), background 0.3s;
    
    opacity: 0;
    animation: fadeIn 0.5s ease 1.3s forwards;
}

.btn-submit:hover {
    background: var(--primary-light);
    transform: scale(1.02); /* Scale effect halus */
}

.btn-submit:active { transform: scale(0.98); }

/* Shimmer Effect */
.btn-submit::after {
    content: '';
    position: absolute;
    top: 0; left: -100%; width: 50%; height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
    transform: skewX(-20deg);
    transition: 0.5s;
}
.btn-submit:hover::after { left: 150%; }

/* ── 5. KEYFRAMES (Fluid Animations) ── */

/* Spring In (Pantul halus) */
@keyframes springIn {
    0% { opacity: 0; transform: scale(0.5) translateY(50px); }
    60% { transform: scale(1.05) translateY(-10px); } /* Overshoot */
    100% { opacity: 1; transform: scale(1) translateY(0); }
}

/* Slide Up & Fade (Mewah) */
@keyframes slideUpFade {
    0% { opacity: 0; transform: translateY(40px); }
    100% { opacity: 1; transform: translateY(0); }
}

/* Card Entrance (3D Flip feel) */
@keyframes cardEntrance {
    0% { opacity: 0; transform: translateY(60px) rotateX(10deg); }
    100% { opacity: 1; transform: translateY(0) rotateX(0deg); }
}

@keyframes fadeIn {
    to { opacity: 1; }
}

/* ── 6. LOADING OVERLAY (Curtain) ── */
.loader-overlay {
    position: fixed;
    inset: 0;
    background: var(--primary);
    z-index: 9999;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: opacity 0.8s var(--ease-smooth), visibility 0.8s;
}

.loader-text {
    font-family: 'Syne', sans-serif;
    color: white;
    font-size: 2rem;
    font-weight: 800;
    overflow: hidden;
    white-space: nowrap;
}

/* Reveal text animation */
.loader-text span {
    display: inline-block;
    transform: translateY(100%);
    animation: revealText 0.8s var(--ease-spring) forwards;
}

@keyframes revealText {
    to { transform: translateY(0); }
}

/* ── 7. RESPONSIVE ── */
@media (max-width: 900px) {
    .main-wrapper { grid-template-columns: 1fr; }
    .left-panel { display: none; }
    .right-panel { padding: 20px; overflow-y: auto; background: var(--bg-body); }
    .login-card { box-shadow: none; background: transparent; backdrop-filter: none; border: none; padding: 0; }
    html, body { overflow: auto; }
}
</style>
</head>
<body>

<!-- Loading Overlay (Halus) -->
<div class="loader-overlay" id="loader">
    <div class="loader-text">
        <span style="animation-delay: 0.1s">S</span>
        <span style="animation-delay: 0.15s">E</span>
        <span style="animation-delay: 0.2s">L</span>
        <span style="animation-delay: 0.25s">A</span>
        <span style="animation-delay: 0.3s">M</span>
        <span style="animation-delay: 0.35s">A</span>
        <span style="animation-delay: 0.4s">T</span>
        <span style="animation-delay: 0.45s">&nbsp;</span>
        <span style="animation-delay: 0.5s">D</span>
        <span style="animation-delay: 0.55s">A</span>
        <span style="animation-delay: 0.6s">T</span>
        <span style="animation-delay: 0.65s">A</span>
        <span style="animation-delay: 0.7s">N</span>
        <span style="animation-delay: 0.75s">G</span>
        <span style="animation-delay: 0.8s"></span>
        <span style="animation-delay: 0.85s"></span>
        <span style="animation-delay: 0.9s"></span>
        <span style="animation-delay: 0.95s"></span>
    </div>
</div>

<div class="main-wrapper">
    
    <!-- LEFT PANEL: Interactive Art -->
    <div class="left-panel" id="leftPanel">
        <!-- Shapes for Parallax -->
        <div class="shape shape-1" data-speed="-2"></div>
        <div class="shape shape-2" data-speed="2"></div>
        <div class="shape shape-3" data-speed="1"></div>

        <div class="content-art">
            <div class="logo-area">
                <img src="uploads/logoSMK.png" alt="Logo">
            </div>
            <h1 class="art-title">Admin<br>Portal</h1>
            <p class="art-desc">
                Sistem Informasi Manajemen Terintegrasi.<br>
                Silakan autentikasi untuk melanjutkan.
            </p>
        </div>
    </div>

    <!-- RIGHT PANEL: Form -->
    <div class="right-panel">
        <div class="login-card" id="loginCard">
            <div class="card-header">
                <h2 id="greeting">Hello.</h2>
                <p>Welcome back to the dashboard.</p>
            </div>

            <form method="POST">
                <div class="input-group">
                    <label class="label" for="username">Username</label>
                    <div class="input-box">
                        <input type="text" id="username" name="username" class="input-field" placeholder="Enter your username" required autocomplete="off">
                    </div>
                </div>

                <div class="input-group">
                    <label class="label" for="password">Password</label>
                    <div class="input-box">
                        <input type="password" id="password" name="password" class="input-field" placeholder="Enter password" required>
                        <button type="button" class="toggle-btn" onclick="togglePass()">
                            <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                        </button>
                    </div>
                </div>

                <button type="submit" name="login" class="btn-submit">
                    Sign In
                    <svg style="display:inline-block; vertical-align:middle; margin-left:8px;" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                </button>
            </form>
        </div>
    </div>
</div>

<script>
// 1. Remove Loader with smooth fade
window.addEventListener('load', () => {
    setTimeout(() => {
        const loader = document.getElementById('loader');
        loader.style.opacity = '0';
        loader.style.visibility = 'hidden';
    }, 1200); // Tunggu animasi teks selesai
});

// 2. Dynamic Greeting
const hour = new Date().getHours();
const greetElem = document.getElementById('greeting');
let greetText = "Hello.";
if (hour < 12) greetText = "Good Morning.";
else if (hour < 18) greetText = "Good Afternoon.";
else greetText = "Good Evening.";

// Animasi ketik sederhana untuk greeting
let i = 0;
function typeWriter() {
    if (i < greetText.length) {
        greetElem.innerHTML = greetText.substring(0, i+1) + '<span style="opacity:0">|</span>';
        i++;
        setTimeout(typeWriter, 50);
    } else {
        greetElem.innerHTML = greetText;
    }
}
setTimeout(typeWriter, 1500); // Mulai ngetik setelah load

// 3. Parallax Effect (Gerakan Shapes mengikuti mouse)
const leftPanel = document.getElementById('leftPanel');
const shapes = document.querySelectorAll('.shape');

leftPanel.addEventListener('mousemove', (e) => {
    const x = (window.innerWidth - e.pageX * 2) / 90;
    const y = (window.innerHeight - e.pageY * 2) / 90;

    shapes.forEach(shape => {
        const speed = shape.getAttribute('data-speed');
        shape.style.transform = `translateX(${x * speed}px) translateY(${y * speed}px)`;
    });
});

// 4. 3D Tilt Effect pada Card Login
const card = document.getElementById('loginCard');
const rightPanel = document.querySelector('.right-panel');

rightPanel.addEventListener('mousemove', (e) => {
    if(window.innerWidth < 900) return; // Matikan di mobile
    
    const rect = card.getBoundingClientRect();
    const x = e.clientX - rect.left;
    const y = e.clientY - rect.top;
    
    // Hitung rotasi berdasarkan posisi mouse
    const centerX = rect.width / 2;
    const centerY = rect.height / 2;
    
    const rotateX = ((y - centerY) / centerY) * -5; // Max rotasi 5 derajat
    const rotateY = ((x - centerX) / centerX) * 5;

    card.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg)`;
});

// Reset posisi saat mouse keluar
rightPanel.addEventListener('mouseleave', () => {
    card.style.transform = `perspective(1000px) rotateX(0deg) rotateY(0deg)`;
});

// 5. Toggle Password
function togglePass() {
    const p = document.getElementById('password');
    const icon = document.getElementById('eyeIcon');
    if (p.type === "password") {
        p.type = "text";
        icon.innerHTML = `<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M1 1l22 22"></path><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path>`;
    } else {
        p.type = "password";
        icon.innerHTML = `<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle>`;
    }
}
</script>

<?php if (isset($error)): ?>
<script>
Swal.fire({
    icon: 'error',
    title: 'Login Failed',
    text: 'Username atau password salah.',
    confirmButtonColor: '#800020',
    confirmButtonText: 'Coba Lagi',
    backdrop: `rgba(128, 0, 32, 0.4)`
});
</script>
<?php endif; ?>

</body>
</html>