<?php
$user = currentUser();
$currentPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Helper to check active menu
function isActive($path) {
    global $currentPath;
    if ($path === '/public/dashboard/' && strpos($currentPath, 'dashboard') !== false && strpos($currentPath, 'dashboard/') !== false) {
        return true;
    }
    return strpos($currentPath, $path) !== false;
}
?>
<style>
    .sidebar {
        width: var(--sidebar-width);
        background: var(--bg-sidebar);
        color: white;
        position: fixed;
        top: 0;
        bottom: 0;
        left: 0;
        z-index: 100;
        transition: width var(--transition-normal), transform var(--transition-normal);
        display: flex;
        flex-direction: column;
        box-shadow: 4px 0 10px rgba(0,0,0,0.1);
        overflow-y: auto;
        overflow-x: hidden;
    }
    
    .sidebar.collapsed {
        width: var(--sidebar-collapsed);
    }
    
    .sidebar-header {
        height: var(--navbar-height);
        display: flex;
        align-items: center;
        padding: 0 24px;
        border-bottom: 1px solid rgba(255,255,255,0.1);
        white-space: nowrap;
    }
    
    .sidebar-header .logo-text {
        font-size: 20px;
        font-weight: 800;
        color: white;
        margin-left: 12px;
        transition: opacity 0.2s;
    }
    
    .sidebar.collapsed .logo-text {
        opacity: 0;
        pointer-events: none;
    }
    
    .sidebar-menu {
        padding: 24px 0;
        list-style: none;
        flex: 1;
    }
    
    .menu-header {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: rgba(255,255,255,0.5);
        padding: 0 24px;
        margin-bottom: 12px;
        margin-top: 24px;
        font-weight: 600;
    }
    
    .sidebar.collapsed .menu-header {
        display: none;
    }
    
    .menu-item {
        margin-bottom: 4px;
        padding: 0 12px;
    }
    
    .menu-link {
        display: flex;
        align-items: center;
        padding: 12px;
        color: rgba(255,255,255,0.8);
        border-radius: var(--radius-md);
        transition: all 0.2s;
        text-decoration: none;
        white-space: nowrap;
        position: relative;
    }
    
    .menu-link:hover, .menu-item.active .menu-link {
        background: rgba(255,255,255,0.1);
        color: white;
    }
    
    .menu-item.active .menu-link {
        font-weight: 600;
        background: rgba(255,255,255,0.15);
    }
    
    .menu-item.active .menu-link::before {
        content: '';
        position: absolute;
        left: -12px;
        top: 50%;
        transform: translateY(-50%);
        height: 24px;
        width: 4px;
        background: white;
        border-radius: 0 4px 4px 0;
    }
    
    .menu-icon {
        font-size: 20px;
        min-width: 24px;
        margin-right: 12px;
        display: flex;
        justify-content: center;
    }
    
    .menu-text {
        transition: opacity 0.2s;
    }
    
    .sidebar.collapsed .menu-text {
        opacity: 0;
        pointer-events: none;
    }
    
    .sidebar-footer {
        padding: 24px;
        border-top: 1px solid rgba(255,255,255,0.1);
    }
    
    /* Streak Badge in Sidebar */
    .sidebar-streak {
        background: rgba(0,0,0,0.2);
        border-radius: var(--radius-md);
        padding: 12px;
        margin: 0 12px 16px;
        display: flex;
        align-items: center;
        gap: 12px;
        white-space: nowrap;
    }
    
    .sidebar.collapsed .sidebar-streak {
        padding: 12px;
        justify-content: center;
    }
    
    .sidebar.collapsed .streak-text {
        display: none;
    }
    
    .streak-icon {
        color: #F59E0B;
        font-size: 20px;
    }
    
    .streak-info .count {
        font-weight: 700;
        color: white;
        line-height: 1.2;
    }
    
    .streak-info .label {
        font-size: 11px;
        color: rgba(255,255,255,0.6);
    }
    
    /* Mobile Overlay */
    .mobile-sidebar-overlay {
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,0.5);
        z-index: 90;
        display: none;
        opacity: 0;
        transition: opacity 0.3s;
    }
    
    .mobile-sidebar-overlay.active {
        display: block;
        opacity: 1;
    }
    
    @media (max-width: 768px) {
        .sidebar {
            transform: translateX(-100%);
        }
        .sidebar.mobile-open {
            transform: translateX(0);
        }
    }
</style>

<div class="mobile-sidebar-overlay" id="mobile-sidebar-overlay"></div>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <i class='bx bxs-t-shirt text-2xl'></i>
        <span class="logo-text">Garment Nazuli</span>
    </div>
    
    <div class="sidebar-menu">
        <?php if ($user['role'] === 'student'): ?>
            <?php 
                require_once APP_PATH . '/models/User.php';
                $streakData = User::getStreak($user['id']);
            ?>
            <div class="sidebar-streak">
                <i class='bx bxs-flame streak-icon'></i>
                <div class="streak-info streak-text">
                    <div class="count"><?= $streakData['streak_count'] ?? 0 ?> Hari</div>
                    <div class="label">Streak Belajar</div>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="menu-item <?= isActive('/dashboard/') ? 'active' : '' ?>">
            <a href="<?= APP_URL ?>/public/dashboard/<?= $user['role'] ?>.php" class="menu-link">
                <i class='bx bx-grid-alt menu-icon'></i>
                <span class="menu-text">Dashboard</span>
            </a>
        </div>
        
        <div class="menu-header">PEMBELAJARAN</div>
        
        <div class="menu-item <?= isActive('/modules/') ? 'active' : '' ?>">
            <a href="<?= APP_URL ?>/public/modules/list.php" class="menu-link">
                <i class='bx bx-book-open menu-icon'></i>
                <span class="menu-text">Modul Materi</span>
            </a>
        </div>
        
        <div class="menu-item <?= isActive('/videos/') ? 'active' : '' ?>">
            <a href="<?= APP_URL ?>/public/videos/tutorial.php" class="menu-link">
                <i class='bx bx-video menu-icon'></i>
                <span class="menu-text">Video Tutorial</span>
            </a>
        </div>
        
        <div class="menu-header">PRAKTIK & EVALUASI</div>
        
        <div class="menu-item <?= isActive('/pattern/') ? 'active' : '' ?>">
            <a href="<?= APP_URL ?>/public/pattern/calculator.php" class="menu-link">
                <i class='bx bx-ruler menu-icon'></i>
                <span class="menu-text">Hitung Pola</span>
            </a>
        </div>
        
        <div class="menu-item <?= isActive('/pattern/practice') ? 'active' : '' ?>">
            <a href="<?= APP_URL ?>/public/pattern/practice.php" class="menu-link">
                <i class='bx bx-pen menu-icon'></i>
                <span class="menu-text">Latihan Pola</span>
            </a>
        </div>
        
        <div class="menu-item <?= isActive('/quiz/') ? 'active' : '' ?>">
            <a href="<?= APP_URL ?>/public/quiz/<?= $user['role'] === 'teacher' ? 'manage.php' : 'history.php' ?>" class="menu-link">
                <i class='bx <?= $user['role'] === 'teacher' ? 'bx-list-check' : 'bx-task' ?> menu-icon'></i>
                <span class="menu-text"><?= $user['role'] === 'teacher' ? 'Kelola Kuis' : 'Kuis & Evaluasi' ?></span>
            </a>
        </div>
        
        <div class="menu-header">INFORMASI</div>
        
        <?php if ($user['role'] === 'student'): ?>
        <div class="menu-item <?= isActive('/reports/') ? 'active' : '' ?>">
            <a href="<?= APP_URL ?>/public/reports/learning-report.php" class="menu-link">
                <i class='bx bx-bar-chart-alt-2 menu-icon'></i>
                <span class="menu-text">Laporan Belajar</span>
            </a>
        </div>
        <?php endif; ?>
        
        <?php if ($user['role'] === 'teacher'): ?>
        <div class="menu-item <?= isActive('/reports/students') ? 'active' : '' ?>">
            <a href="<?= APP_URL ?>/public/reports/student-progress.php" class="menu-link">
                <i class='bx bx-group menu-icon'></i>
                <span class="menu-text">Progres Siswa</span>
            </a>
        </div>
        <?php endif; ?>
        
        <div class="menu-item <?= isActive('/help/') ? 'active' : '' ?>">
            <a href="<?= APP_URL ?>/public/help/index.php" class="menu-link">
                <i class='bx bx-help-circle menu-icon'></i>
                <span class="menu-text">Panduan Fitur</span>
            </a>
        </div>
        
    </div>
    
    <div class="sidebar-footer">
        <a href="<?= APP_URL ?>/public/logout.php" class="btn btn-outline" style="width: 100%; color: white; border-color: rgba(255,255,255,0.3);">
            <i class='bx bx-log-out'></i>
            <span class="menu-text">Keluar</span>
        </a>
    </div>
</aside>
