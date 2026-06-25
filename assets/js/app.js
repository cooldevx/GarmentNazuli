/**
 * GARMENT NAZULI - Main Application Script
 */

document.addEventListener('DOMContentLoaded', () => {
    
    // --- Sidebar Toggle ---
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebar-toggle');
    const mainContent = document.getElementById('main-content');
    
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', () => {
            sidebar.classList.toggle('collapsed');
            if (mainContent) {
                mainContent.classList.toggle('expanded');
            }
            
            // Save state
            const isCollapsed = sidebar.classList.contains('collapsed');
            localStorage.setItem('sidebarCollapsed', isCollapsed);
        });
        
        // Restore state
        if (window.innerWidth > 768) {
            const savedState = localStorage.getItem('sidebarCollapsed');
            if (savedState === 'true') {
                sidebar.classList.add('collapsed');
                if (mainContent) mainContent.classList.add('expanded');
            }
        }
    }
    
    // Mobile sidebar
    const mobileMenuToggle = document.getElementById('mobile-menu-toggle');
    const mobileSidebarOverlay = document.getElementById('mobile-sidebar-overlay');
    
    if (mobileMenuToggle && sidebar) {
        mobileMenuToggle.addEventListener('click', () => {
            sidebar.classList.add('mobile-open');
            if (mobileSidebarOverlay) {
                mobileSidebarOverlay.classList.add('active');
            }
        });
    }
    
    if (mobileSidebarOverlay) {
        mobileSidebarOverlay.addEventListener('click', () => {
            sidebar.classList.remove('mobile-open');
            mobileSidebarOverlay.classList.remove('active');
        });
    }
    
    // --- User Dropdown ---
    const userDropdownBtn = document.getElementById('user-dropdown-btn');
    const userDropdownMenu = document.getElementById('user-dropdown-menu');
    
    if (userDropdownBtn && userDropdownMenu) {
        userDropdownBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            userDropdownMenu.classList.toggle('show');
            
            // Close notification dropdown if open
            const notifMenu = document.getElementById('notification-menu');
            if (notifMenu && notifMenu.classList.contains('show')) {
                notifMenu.classList.remove('show');
            }
        });
    }
    
    // --- Notification Dropdown ---
    const notifBtn = document.getElementById('notification-btn');
    const notifMenu = document.getElementById('notification-menu');
    
    if (notifBtn && notifMenu) {
        notifBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            notifMenu.classList.toggle('show');
            
            // Close user dropdown if open
            if (userDropdownMenu && userDropdownMenu.classList.contains('show')) {
                userDropdownMenu.classList.remove('show');
            }
        });
    }
    
    // Close dropdowns when clicking outside
    document.addEventListener('click', (e) => {
        if (userDropdownMenu && userDropdownMenu.classList.contains('show')) {
            if (!userDropdownMenu.contains(e.target) && !userDropdownBtn.contains(e.target)) {
                userDropdownMenu.classList.remove('show');
            }
        }
        
        if (notifMenu && notifMenu.classList.contains('show')) {
            if (!notifMenu.contains(e.target) && !notifBtn.contains(e.target)) {
                notifMenu.classList.remove('show');
            }
        }
    });
    
    // --- Auto-hide Alerts ---
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        // Find close button
        const closeBtn = alert.querySelector('.close-alert');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            });
        }
        
        // Auto hide after 5 seconds if it doesn't have a 'no-auto-hide' class
        if (!alert.classList.contains('no-auto-hide')) {
            setTimeout(() => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            }, 5000);
        }
    });

    // --- Tooltips ---
    // Minimal fallback for simple tooltips if no library is used
    const tooltips = document.querySelectorAll('[data-tooltip]');
    // Styling handled in CSS
});
