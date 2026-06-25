<?php
/**
 * Master Dashboard Layout
 * Usage: Include this file in individual pages, setting $content before include
 */

require_once dirname(__DIR__) . '/../app/config/app.php';

// Ensure user is logged in
if (!isLoggedIn()) {
    redirect('/public/login.php');
}

// Included parts
include __DIR__ . '/header.php';
include __DIR__ . '/sidebar.php';
?>

<main class="main-content" id="main-content">
    <?php include __DIR__ . '/navbar.php'; ?>
    
    <div class="content-wrapper">
        <?php 
        // Display flash messages
        $flash = getFlash();
        if ($flash): 
        ?>
            <div class="alert alert-<?= $flash['type'] ?>">
                <?php if ($flash['type'] == 'success'): ?>
                    <i class='bx bx-check-circle'></i>
                <?php elseif ($flash['type'] == 'danger'): ?>
                    <i class='bx bx-error-circle'></i>
                <?php else: ?>
                    <i class='bx bx-info-circle'></i>
                <?php endif; ?>
                <div><?= $flash['message'] ?></div>
                <button class="close-alert"><i class='bx bx-x'></i></button>
            </div>
        <?php endif; ?>
        
        <!-- Render page content here -->
        <?php if(isset($content)) echo $content; ?>
        
    </div>
    
    <?php include __DIR__ . '/chatbot.php'; ?>
    <?php include __DIR__ . '/footer.php'; ?>
</main>
</div><!-- /.dashboard-container -->
