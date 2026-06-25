<?php
require_once APP_PATH . '/models/Notification.php';
$user = currentUser();
$unreadCount = Notification::unreadCount($user['id']);
$recentNotifs = Notification::byUser($user['id'], 5);
?>
<style>
    .navbar {
        height: var(--navbar-height);
        background: var(--bg-navbar);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border-bottom: 1px solid var(--border-light);
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 24px;
        position: fixed;
        top: 0;
        right: 0;
        left: var(--sidebar-width);
        z-index: 90;
        transition: left var(--transition-normal);
    }
    
    .sidebar.collapsed ~ .dashboard-container .navbar,
    .main-content.expanded .navbar {
        left: var(--sidebar-collapsed);
    }
    
    .navbar-left {
        display: flex;
        align-items: center;
        gap: 16px;
    }
    
    .toggle-btn {
        background: none;
        border: none;
        font-size: 24px;
        color: var(--text-secondary);
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        border-radius: var(--radius-md);
        transition: background 0.2s;
    }
    
    .toggle-btn:hover {
        background: var(--bg-hover);
        color: var(--primary-700);
    }
    
    .page-title {
        font-size: 18px;
        font-weight: 700;
        margin: 0;
        color: var(--text-primary);
    }
    
    .navbar-right {
        display: flex;
        align-items: center;
        gap: 16px;
    }
    
    .nav-item {
        position: relative;
    }
    
    .nav-btn {
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        width: 40px;
        height: 40px;
        border-radius: var(--radius-full);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        color: var(--text-secondary);
        cursor: pointer;
        transition: all 0.2s;
        position: relative;
    }
    
    .nav-btn:hover {
        color: var(--primary-700);
        border-color: var(--primary-300);
        background: var(--bg-hover);
    }
    
    .badge-count {
        position: absolute;
        top: -4px;
        right: -4px;
        background: var(--danger);
        color: white;
        font-size: 10px;
        font-weight: 700;
        min-width: 18px;
        height: 18px;
        border-radius: 9px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px solid var(--bg-card);
    }
    
    .user-profile {
        display: flex;
        align-items: center;
        gap: 12px;
        cursor: pointer;
        padding: 6px;
        border-radius: var(--radius-full);
        transition: background 0.2s;
        border: 1px solid transparent;
    }
    
    .user-profile:hover {
        background: var(--bg-hover);
        border-color: var(--border-color);
    }
    
    .user-info {
        display: none;
        text-align: right;
    }
    
    .user-name {
        font-size: 14px;
        font-weight: 600;
        color: var(--text-primary);
        line-height: 1.2;
    }
    
    .user-role {
        font-size: 11px;
        color: var(--text-tertiary);
    }
    
    /* Dropdown Menus */
    .dropdown-menu {
        position: absolute;
        top: calc(100% + 12px);
        right: 0;
        width: 280px;
        background: var(--bg-card);
        border: 1px solid var(--border-light);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-lg);
        opacity: 0;
        visibility: hidden;
        transform: translateY(10px);
        transition: all 0.2s;
        z-index: 100;
    }
    
    .dropdown-menu.show {
        opacity: 1;
        visibility: visible;
        transform: translateY(0);
    }
    
    .dropdown-header {
        padding: 16px;
        border-bottom: 1px solid var(--border-light);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .dropdown-header h4 {
        margin: 0;
        font-size: 14px;
    }
    
    .dropdown-body {
        max-height: 320px;
        overflow-y: auto;
    }
    
    .dropdown-item {
        display: flex;
        align-items: center;
        padding: 12px 16px;
        gap: 12px;
        color: var(--text-secondary);
        transition: background 0.2s;
        text-decoration: none;
        border-bottom: 1px solid var(--border-light);
    }
    
    .dropdown-item:last-child {
        border-bottom: none;
    }
    
    .dropdown-item:hover {
        background: var(--bg-hover);
        color: var(--primary-700);
    }
    
    .dropdown-item i {
        font-size: 18px;
    }
    
    /* Notif items */
    .notif-item {
        align-items: flex-start;
    }
    
    .notif-icon {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--primary-100);
        color: var(--primary-700);
        flex-shrink: 0;
    }
    
    .notif-content {
        flex: 1;
    }
    
    .notif-title {
        font-size: 13px;
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 2px;
    }
    
    .notif-text {
        font-size: 12px;
        color: var(--text-secondary);
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    
    .notif-time {
        font-size: 11px;
        color: var(--text-tertiary);
        margin-top: 4px;
    }
    
    .notif-unread {
        background: var(--primary-50);
    }
    
    .dropdown-footer {
        padding: 12px;
        text-align: center;
        border-top: 1px solid var(--border-light);
        background: var(--bg-secondary);
        border-radius: 0 0 var(--radius-lg) var(--radius-lg);
    }
    
    .dropdown-footer a {
        font-size: 13px;
        font-weight: 600;
    }
    
    .mobile-menu-toggle {
        display: none;
    }
    
    @media (min-width: 768px) {
        .user-info {
            display: block;
        }
    }
    
    @media (max-width: 768px) {
        .navbar {
            left: 0;
        }
        .main-content.expanded .navbar {
            left: 0;
        }
        #sidebar-toggle {
            display: none;
        }
        .mobile-menu-toggle {
            display: flex;
        }
    }
</style>

<header class="navbar">
    <div class="navbar-left">
        <button class="toggle-btn" id="sidebar-toggle">
            <i class='bx bx-menu'></i>
        </button>
        <button class="toggle-btn mobile-menu-toggle" id="mobile-menu-toggle">
            <i class='bx bx-menu'></i>
        </button>
        <h2 class="page-title"><?= isset($pageTitle) ? htmlspecialchars($pageTitle) : 'Dashboard' ?></h2>
    </div>
    
    <div class="navbar-right">
        <!-- Dark Mode Toggle -->
        <button id="theme-toggle" class="theme-toggle" aria-label="Toggle dark mode"></button>
        
        <!-- Notifications -->
        <div class="nav-item">
            <button class="nav-btn" id="notification-btn">
                <i class='bx bx-bell'></i>
                <?php if ($unreadCount > 0): ?>
                    <span class="badge-count"><?= $unreadCount > 9 ? '9+' : $unreadCount ?></span>
                <?php endif; ?>
            </button>
            
            <div class="dropdown-menu" id="notification-menu">
                <div class="dropdown-header">
                    <h4>Notifikasi</h4>
                    <?php if ($unreadCount > 0): ?>
                        <span class="badge badge-primary"><?= $unreadCount ?> Baru</span>
                    <?php endif; ?>
                </div>
                <div class="dropdown-body">
                    <?php if (empty($recentNotifs)): ?>
                        <div class="empty-state" style="padding: 30px 20px;">
                            <i class='bx bx-bell empty-icon' style="font-size: 40px; margin-bottom: 10px;"></i>
                            <p style="font-size: 13px; margin: 0;">Tidak ada notifikasi</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recentNotifs as $notif): ?>
                            <a href="<?= APP_URL ?><?= $notif['link'] ?? '#' ?>" class="dropdown-item notif-item <?= !$notif['is_read'] ? 'notif-unread' : '' ?>">
                                <div class="notif-icon">
                                    <?php if ($notif['type'] == 'module_new'): ?>
                                        <i class='bx bx-book-open'></i>
                                    <?php elseif ($notif['type'] == 'quiz_new'): ?>
                                        <i class='bx bx-task'></i>
                                    <?php else: ?>
                                        <i class='bx bx-info-circle'></i>
                                    <?php endif; ?>
                                </div>
                                <div class="notif-content">
                                    <div class="notif-title"><?= htmlspecialchars($notif['title']) ?></div>
                                    <div class="notif-text"><?= htmlspecialchars($notif['message']) ?></div>
                                    <div class="notif-time"><?= timeAgo($notif['created_at']) ?></div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <div class="dropdown-footer">
                    <a href="<?= APP_URL ?>/public/notifications/index.php">Lihat Semua Notifikasi</a>
                </div>
            </div>
        </div>
        
        <!-- User Profile -->
        <div class="nav-item">
            <div class="user-profile" id="user-dropdown-btn">
                <div class="user-info">
                    <div class="user-name"><?= htmlspecialchars($user['name']) ?></div>
                    <div class="user-role"><?= roleLabel($user['role']) ?></div>
                </div>
                <img src="<?= avatarUrl($user['photo'] ?? null) ?>" alt="Profile" class="avatar">
            </div>
            
            <div class="dropdown-menu" id="user-dropdown-menu" style="width: 200px;">
                <div class="dropdown-body">
                    <a href="<?= APP_URL ?>/public/profile/edit-profile.php" class="dropdown-item">
                        <i class='bx bx-user'></i> Profil Saya
                    </a>
                    <a href="<?= APP_URL ?>/public/settings/index.php" class="dropdown-item">
                        <i class='bx bx-cog'></i> Pengaturan
                    </a>
                    <a href="<?= APP_URL ?>/public/logout.php" class="dropdown-item" style="color: var(--danger);">
                        <i class='bx bx-log-out'></i> Keluar
                    </a>
                </div>
            </div>
        </div>
    </div>
</header>
