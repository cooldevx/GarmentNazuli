/**
 * AI Chatbot Logic
 */
document.addEventListener('DOMContentLoaded', () => {
    const toggleBtn = document.getElementById('chatbot-toggle');
    const closeBtn = document.getElementById('chatbot-close');
    const windowEl = document.getElementById('chatbot-window');
    const msgContainer = document.getElementById('chatbot-messages');
    const inputEl = document.getElementById('chat-input');
    const sendBtn = document.getElementById('chat-send');
    
    if (!toggleBtn || !windowEl) return;
    
    // Toggle Window
    toggleBtn.addEventListener('click', () => {
        windowEl.classList.toggle('active');
        if (windowEl.classList.contains('active')) {
            inputEl.focus();
            scrollToBottom();
        }
    });
    
    closeBtn.addEventListener('click', () => {
        windowEl.classList.remove('active');
    });
    
    function scrollToBottom() {
        msgContainer.scrollTop = msgContainer.scrollHeight;
    }
    
    function addMessage(text, sender) {
        const div = document.createElement('div');
        div.className = `chat-msg ${sender}`;
        div.innerText = text;
        msgContainer.appendChild(div);
        scrollToBottom();
    }
    
    function showTyping() {
        const div = document.createElement('div');
        div.className = 'chat-msg typing';
        div.id = 'typing-indicator';
        div.innerHTML = '<div class="typing-dot"></div><div class="typing-dot"></div><div class="typing-dot"></div>';
        msgContainer.appendChild(div);
        scrollToBottom();
    }
    
    function removeTyping() {
        const ind = document.getElementById('typing-indicator');
        if (ind) ind.remove();
    }
    
    async function sendMessage() {
        const text = inputEl.value.trim();
        if (!text) return;
        
        // Add User Message
        addMessage(text, 'user');
        inputEl.value = '';
        inputEl.focus();
        
        // Show Typing Indicator
        showTyping();
        
        try {
            const baseUrl = window.location.origin;
            const res = await fetch(baseUrl + '/public/api/chatbot.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ message: text })
            });
            
            const data = await res.json();
            removeTyping();
            
            if (data.success) {
                addMessage(data.reply, 'bot');
            } else {
                addMessage('Maaf, ' + (data.message || 'Terjadi kesalahan sistem.'), 'bot');
            }
        } catch (err) {
            removeTyping();
            addMessage('Maaf, koneksi terputus. Coba lagi nanti.', 'bot');
        }
    }
    
    sendBtn.addEventListener('click', sendMessage);
    inputEl.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') sendMessage();
    });
});
