<style>
    .footer {
        padding: 24px;
        text-align: center;
        color: var(--text-tertiary);
        font-size: 13px;
        border-top: 1px solid var(--border-light);
        margin-top: auto;
        background: var(--bg-secondary);
    }
</style>

<footer class="footer no-print">
    <p>&copy; 2026 Garment Nazuli. All right reserved.</p>
</footer>

<!-- Floating AI Chatbot Button (included globally in dashboard if enabled) -->
<?php 
require_once APP_PATH . '/models/Setting.php';
// $enableChatbot = Setting::get('enable_chatbot', null, '1');
$enableChatbot = '0'; // Temporarily disabled by user request
// Don't show on quiz page
$isQuizPage = strpos($_SERVER['REQUEST_URI'], '/quiz/take.php') !== false;

if ($enableChatbot == '1' && !$isQuizPage): 
?>
<style>
    .ai-chat-btn {
        position: fixed;
        bottom: 30px;
        right: 30px;
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background: var(--gradient-primary);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        box-shadow: 0 4px 15px rgba(124, 58, 237, 0.4);
        cursor: pointer;
        z-index: 99;
        transition: all 0.3s;
        border: none;
        animation: float 3s ease-in-out infinite;
    }
    
    .ai-chat-btn:hover {
        transform: translateY(-5px) scale(1.05);
        box-shadow: 0 8px 25px rgba(124, 58, 237, 0.5);
        animation: none;
    }
    
    .ai-chat-popup {
        position: fixed;
        bottom: 100px;
        right: 30px;
        width: 350px;
        height: 500px;
        background: var(--bg-card);
        border-radius: var(--radius-xl);
        box-shadow: var(--shadow-xl);
        border: 1px solid var(--border-light);
        z-index: 99;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        opacity: 0;
        visibility: hidden;
        transform: translateY(20px) scale(0.95);
        transform-origin: bottom right;
        transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }
    
    .ai-chat-popup.active {
        opacity: 1;
        visibility: visible;
        transform: translateY(0) scale(1);
    }
    
    .chat-header {
        background: var(--gradient-primary);
        color: white;
        padding: 16px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    
    .chat-title {
        display: flex;
        align-items: center;
        gap: 10px;
        font-weight: 600;
    }
    
    .chat-close {
        background: none;
        border: none;
        color: white;
        font-size: 20px;
        cursor: pointer;
        opacity: 0.8;
    }
    
    .chat-close:hover {
        opacity: 1;
    }
    
    .chat-iframe {
        flex: 1;
        width: 100%;
        border: none;
    }
    
    @media (max-width: 480px) {
        .ai-chat-popup {
            width: calc(100% - 40px);
            right: 20px;
            bottom: 90px;
            height: 450px;
        }
    }
</style>

<button class="ai-chat-btn" id="ai-chat-toggle" title="Tanya AI Assistant">
    <i class='bx bx-bot'></i>
</button>

<div class="ai-chat-popup" id="ai-chat-popup">
    <div class="chat-header">
        <div class="chat-title">
            <i class='bx bx-bot'></i> AI Assistant
        </div>
        <button class="chat-close" id="ai-chat-close">
            <i class='bx bx-x'></i>
        </button>
    </div>
    <iframe src="<?= APP_URL ?>/public/chatbot/ai-assistant.php" class="chat-iframe" id="chat-iframe"></iframe>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const chatToggle = document.getElementById('ai-chat-toggle');
    const chatPopup = document.getElementById('ai-chat-popup');
    const chatClose = document.getElementById('ai-chat-close');
    
    if (chatToggle && chatPopup) {
        chatToggle.addEventListener('click', () => {
            chatPopup.classList.toggle('active');
        });
        
        if (chatClose) {
            chatClose.addEventListener('click', () => {
                chatPopup.classList.remove('active');
            });
        }
    }
});
</script>
<?php endif; ?>

<script src="<?= ASSET_URL ?>/js/app.js"></script>
<?php if(isset($extraJs)): ?>
    <?= $extraJs ?>
<?php endif; ?>
</body>
</html>
