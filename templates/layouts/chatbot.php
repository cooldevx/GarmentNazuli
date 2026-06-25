<?php
/**
 * AI Chatbot Widget
 * Included globally in dashboard
 */
require_once dirname(__DIR__) . '/../app/models/Setting.php';

if (Setting::get('ai_chatbot_enabled', '1') !== '1') {
    return;
}
?>

<!-- Chatbot Toggle Button -->
<button class="chatbot-toggle" id="chatbot-toggle">
    <i class='bx bx-bot'></i>
</button>

<!-- Chatbot Window -->
<div class="chatbot-window" id="chatbot-window">
    <div class="chatbot-header">
        <div style="display: flex; align-items: center; gap: 8px;">
            <i class='bx bx-bot' style="font-size: 24px;"></i>
            <div>
                <div style="font-weight: 600; font-size: 15px;">Asisten Nazuli</div>
                <div style="font-size: 11px; opacity: 0.8;">Siap membantu Anda</div>
            </div>
        </div>
        <button class="chatbot-close" id="chatbot-close">
            <i class='bx bx-x'></i>
        </button>
    </div>
    
    <div class="chatbot-messages" id="chatbot-messages">
        <!-- Default Welcome Message -->
        <div class="chat-msg bot">
            Halo! Saya Asisten Nazuli. Ada yang bisa saya bantu tentang modul, kuis, atau tata busana hari ini?
        </div>
    </div>
    
    <div class="chatbot-input">
        <input type="text" id="chat-input" placeholder="Ketik pesan Anda di sini..." autocomplete="off">
        <button id="chat-send">
            <i class='bx bx-send'></i>
        </button>
    </div>
</div>

<!-- Chatbot Styles -->
<style>
    .chatbot-toggle {
        position: fixed;
        bottom: 24px;
        right: 24px;
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background: var(--primary-600);
        color: white;
        border: none;
        box-shadow: 0 4px 15px rgba(124, 58, 237, 0.4);
        font-size: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        z-index: 999;
        transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }
    
    .chatbot-toggle:hover {
        transform: scale(1.1);
        background: var(--primary-700);
    }
    
    .chatbot-window {
        position: fixed;
        bottom: 100px;
        right: 24px;
        width: 350px;
        height: 500px;
        max-height: calc(100vh - 120px);
        background: var(--bg-card);
        border-radius: var(--radius-lg);
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
        display: flex;
        flex-direction: column;
        overflow: hidden;
        z-index: 1000;
        opacity: 0;
        transform: translateY(20px) scale(0.95);
        pointer-events: none;
        transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        border: 1px solid var(--border-light);
    }
    
    .chatbot-window.active {
        opacity: 1;
        transform: translateY(0) scale(1);
        pointer-events: auto;
    }
    
    .chatbot-header {
        background: var(--gradient-primary);
        color: white;
        padding: 16px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .chatbot-close {
        background: none;
        border: none;
        color: white;
        font-size: 24px;
        cursor: pointer;
        opacity: 0.8;
        transition: opacity 0.2s;
    }
    
    .chatbot-close:hover { opacity: 1; }
    
    .chatbot-messages {
        flex: 1;
        padding: 16px;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 12px;
        background: var(--bg-secondary);
    }
    
    .chat-msg {
        max-width: 85%;
        padding: 12px 16px;
        border-radius: 16px;
        font-size: 14px;
        line-height: 1.4;
        animation: slideInUp 0.3s;
    }
    
    .chat-msg.bot {
        background: white;
        color: var(--text-primary);
        align-self: flex-start;
        border-bottom-left-radius: 4px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.02);
        border: 1px solid var(--border-light);
    }
    
    html[data-theme='dark'] .chat-msg.bot {
        background: var(--bg-card);
    }
    
    .chat-msg.user {
        background: var(--primary-500);
        color: white;
        align-self: flex-end;
        border-bottom-right-radius: 4px;
        box-shadow: 0 2px 5px rgba(124, 58, 237, 0.2);
    }
    
    .chat-msg.typing {
        background: transparent;
        box-shadow: none;
        border: none;
        padding: 8px;
        display: flex;
        gap: 4px;
    }
    
    .typing-dot {
        width: 8px; height: 8px;
        background: var(--text-muted);
        border-radius: 50%;
        animation: typingBounce 1s infinite;
    }
    .typing-dot:nth-child(2) { animation-delay: 0.2s; }
    .typing-dot:nth-child(3) { animation-delay: 0.4s; }
    
    .chatbot-input {
        padding: 12px;
        background: var(--bg-card);
        border-top: 1px solid var(--border-light);
        display: flex;
        gap: 8px;
    }
    
    .chatbot-input input {
        flex: 1;
        border: 1px solid var(--border-light);
        background: var(--bg-secondary);
        color: var(--text-primary);
        padding: 10px 16px;
        border-radius: var(--radius-full);
        outline: none;
        font-size: 14px;
    }
    
    .chatbot-input input:focus { border-color: var(--primary-400); }
    
    .chatbot-input button {
        width: 42px; height: 42px;
        border-radius: 50%;
        background: var(--primary-500);
        color: white;
        border: none;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        cursor: pointer;
        flex-shrink: 0;
        transition: background 0.2s;
    }
    
    .chatbot-input button:hover { background: var(--primary-600); }
    
    @keyframes typingBounce {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-4px); }
    }
    
    @media (max-width: 480px) {
        .chatbot-window {
            width: 100%;
            height: 100%;
            max-height: 100vh;
            bottom: 0; right: 0;
            border-radius: 0;
            z-index: 10000;
        }
    }
</style>

<!-- Load Chatbot Logic -->
<script src="<?= APP_URL ?>/assets/js/chatbot.js"></script>
