<?php
/**
 * Garment Nazuli - Landing Page
 */
require_once dirname(__DIR__) . '/app/config/app.php';

// If logged in, redirect to dashboard
if (isLoggedIn()) {
    $user = currentUser();
    if ($user['role'] === 'admin') redirect('/public/dashboard/admin.php');
    else if ($user['role'] === 'teacher') redirect('/public/dashboard/teacher.php');
    else redirect('/public/dashboard/student.php');
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Garment Nazuli | Media Pembelajaran Tata Busana</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="<?= ASSET_URL ?>/css/custom.css">
    <link rel="stylesheet" href="<?= ASSET_URL ?>/css/darkmode.css">
    <script src="<?= ASSET_URL ?>/js/darkmode.js" defer></script>
    
    <style>
        .hero {
            min-height: 100vh;
            background: var(--gradient-hero);
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
            color: white;
            padding: 80px 0;
        }
        
        .hero::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: url('data:image/svg+xml;utf8,<svg width="100" height="100" xmlns="http://www.w3.org/2000/svg"><path d="M10 10h10v10H10z" fill="rgba(255,255,255,0.05)"/></svg>') repeat;
            opacity: 0.5;
            z-index: 1;
        }
        
        .hero-pattern {
            position: absolute;
            right: -5%;
            top: 10%;
            width: 50%;
            height: 80%;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 40px;
            transform: rotate(-15deg);
            backdrop-filter: blur(5px);
            z-index: 1;
        }
        
        .hero-pattern::after {
            content: '';
            position: absolute;
            right: 20%;
            top: 20%;
            width: 80%;
            height: 100%;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 40px;
            transform: rotate(10deg);
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 24px;
            position: relative;
            z-index: 2;
            width: 100%;
        }
        
        .hero-content {
            max-width: 600px;
        }
        
        .hero-title {
            font-size: 3.5rem;
            font-weight: 900;
            line-height: 1.1;
            margin-bottom: 24px;
            text-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        
        .hero-title span {
            color: #FCD34D;
        }
        
        .hero-subtitle {
            font-size: 1.25rem;
            line-height: 1.6;
            margin-bottom: 40px;
            opacity: 0.9;
        }
        
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 24px;
            margin-top: 60px;
        }
        
        .feature-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 30px;
            border-radius: var(--radius-xl);
            transition: transform 0.3s;
        }
        
        .feature-card:hover {
            transform: translateY(-10px);
            background: rgba(255, 255, 255, 0.15);
        }
        
        .feature-icon {
            font-size: 40px;
            margin-bottom: 20px;
            color: #FCD34D;
        }
        
        .feature-title {
            font-size: 1.25rem;
            margin-bottom: 10px;
            color: white;
        }
        
        .feature-desc {
            color: rgba(255, 255, 255, 0.8);
            margin: 0;
        }
        
        .nav-landing {
            position: absolute;
            top: 0; left: 0; right: 0;
            padding: 24px 0;
            z-index: 10;
        }
        
        .nav-landing .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 24px;
            font-weight: 800;
            color: white;
        }
        
        .btn-white {
            background: white;
            color: var(--primary-700);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .btn-white:hover {
            background: var(--gray-50);
            transform: translateY(-2px);
        }
        
        .btn-outline-white {
            border: 2px solid white;
            color: white;
        }
        
        .btn-outline-white:hover {
            background: white;
            color: var(--primary-700);
        }
        
        @media (max-width: 768px) {
            .hero-title { font-size: 2.5rem; }
            .hero-pattern { display: none; }
        }
    </style>
</head>
<body>

    <nav class="nav-landing">
        <div class="container">
            <div class="logo">
                <i class='bx bxs-t-shirt'></i> Garment Nazuli
            </div>
            <div>
                <a href="<?= APP_URL ?>/public/login.php" class="btn btn-outline-white">Masuk</a>
            </div>
        </div>
    </nav>

    <div class="hero">
        <div class="hero-pattern"></div>
        <div class="container">
            <div class="hero-content">
                <h1 class="hero-title">Belajar Tata Busana <span>Lebih Mudah</span> & Interaktif</h1>
                <p class="hero-subtitle">Platform pembelajaran tata busana lengkap dengan modul materi, video tutorial, kalkulator pola otomatis, canvas latihan menggambar pola, dan fitur evaluasi.</p>
                
                <div style="display: flex; gap: 16px; flex-wrap: wrap;">
                    <a href="<?= APP_URL ?>/public/register.php" class="btn btn-white btn-lg" style="border-radius: 30px; padding: 16px 32px; font-size: 16px;">
                        Mulai Belajar Sekarang <i class='bx bx-right-arrow-alt text-xl'></i>
                    </a>
                </div>
            </div>
            
            <div class="features-grid">
                <div class="feature-card">
                    <i class='bx bx-calculator feature-icon'></i>
                    <h3 class="feature-title">Kalkulator Pola</h3>
                    <p class="feature-desc">Masukkan ukuran badan Anda, dan sistem akan menghitung detail pola secara otomatis sesuai rumus standar.</p>
                </div>
                <div class="feature-card">
                    <i class='bx bx-pen feature-icon'></i>
                    <h3 class="feature-title">Kanvas Interaktif</h3>
                    <p class="feature-desc">Latihan menggambar dan merancang pola pakaian langsung di browser dengan alat gambar yang intuitif.</p>
                </div>
                <div class="feature-card">
                    <i class='bx bx-video-recording feature-icon'></i>
                    <h3 class="feature-title">Video & Modul</h3>
                    <p class="feature-desc">Pelajari berbagai teknik menjahit dan merancang busana melalui panduan teks komprehensif dan video tutorial.</p>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
