<?php
/**
 * Simple App Layout for external pages (Login, Register, Landing)
 */
require_once dirname(__DIR__) . '/../app/config/app.php';
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' | ' : '' ?><?= APP_NAME ?></title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    
    <link rel="stylesheet" href="<?= ASSET_URL ?>/css/custom.css">
    <link rel="stylesheet" href="<?= ASSET_URL ?>/css/darkmode.css">
    
    <script src="<?= ASSET_URL ?>/js/darkmode.js"></script>
    
    <style>
        .auth-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: var(--bg-secondary);
            position: relative;
            overflow: hidden;
        }
        
        .auth-container::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle at center, rgba(124, 58, 237, 0.05) 0%, transparent 50%);
            z-index: 0;
        }
        
        .auth-card {
            background: var(--bg-card);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-xl);
            width: 100%;
            max-width: 450px;
            padding: 40px;
            position: relative;
            z-index: 1;
            border: 1px solid var(--border-light);
            animation: scaleIn 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        
        .auth-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .auth-logo {
            font-size: 48px;
            color: var(--primary-600);
            margin-bottom: 10px;
            display: inline-block;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .auth-title {
            font-size: 24px;
            font-weight: 800;
            margin-bottom: 8px;
        }
        
        .auth-subtitle {
            color: var(--text-tertiary);
            font-size: 14px;
        }
        
        .theme-toggle-fixed {
            position: absolute;
            top: 20px;
            right: 20px;
            z-index: 10;
        }
    </style>
</head>
<body>
    <button id="theme-toggle" class="theme-toggle theme-toggle-fixed" aria-label="Toggle dark mode"></button>

    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <i class='bx bxs-t-shirt auth-logo'></i>
                <h1 class="auth-title">Garment Nazuli</h1>
                <p class="auth-subtitle"><?= isset($pageSubtitle) ? $pageSubtitle : 'Media Pembelajaran Tata Busana' ?></p>
            </div>
            
            <?php 
            $flash = getFlash();
            if ($flash): 
            ?>
                <div class="alert alert-<?= $flash['type'] ?> alert-dismissible">
                    <?= $flash['message'] ?>
                    <button type="button" class="close-alert" onclick="this.parentElement.remove()"><i class='bx bx-x'></i></button>
                </div>
            <?php endif; ?>
            
            <?php if(isset($content)) echo $content; ?>
        </div>
    </div>
</body>
</html>
