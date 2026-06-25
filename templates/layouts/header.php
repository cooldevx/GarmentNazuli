<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' | ' : '' ?><?= APP_NAME ?></title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Icons (Boxicons) -->
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= ASSET_URL ?>/css/custom.css">
    <link rel="stylesheet" href="<?= ASSET_URL ?>/css/darkmode.css">
    
    <?php if(isset($extraCss)): ?>
        <?= $extraCss ?>
    <?php endif; ?>
    
    <!-- Scripts -->
    <script>
        const APP_URL = "<?= APP_URL ?>";
    </script>
    <script src="<?= ASSET_URL ?>/js/darkmode.js" defer></script>
    <style>
        /* Specific styles for Dashboard Layout */
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }
        
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            transition: margin-left var(--transition-normal);
            display: flex;
            flex-direction: column;
            min-width: 0; /* Important for flex child truncation */
        }
        
        .main-content.expanded {
            margin-left: var(--sidebar-collapsed);
        }
        
        .content-wrapper {
            padding: 24px;
            flex: 1;
            margin-top: var(--navbar-height);
        }
        
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0 !important;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
