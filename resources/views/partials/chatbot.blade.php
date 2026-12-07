<div id="bookhub-chatbot" data-chat-user="{{ auth()->id() ?? 'guest' }}">

    <!-- Nút mở Chatbot -->
    <button id="chat-toggle" type="button"
        aria-label="Mở trợ lý AI"
        aria-expanded="false"
        aria-controls="chat-window">
        <span class="bh-launcher-icon" aria-hidden="true">
            <svg class="bh-icon-book" width="29" height="29" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 25V10M16 10c-3-3-7-4-12-3v16c5-1 9 0 12 3 3-3 7-4 12-3V12M8 12c2.2 0 3.7.5 5 1.5M8 16c2.2 0 3.7.5 5 1.5M19 17.5c1.4-.8 3-1.3 5-1.5"/>
                <path d="M25 2.5 26.5 6 30 7.5 26.5 9 25 12.5 23.5 9 20 7.5 23.5 6Z" fill="#c49a56" stroke="#c49a56" stroke-width="1.15"/>
            </svg>
            <svg class="bh-icon-close" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m6 6 12 12M18 6 6 18"/></svg>
        </span>
        <span class="bh-launcher-copy" aria-hidden="true">
            <span class="bh-launcher-title">BookHub <span class="bh-launcher-ai">AI</span></span>
            <span class="bh-launcher-subtitle">Bạn cần tìm sách?</span>
            <span class="bh-launcher-open-label">Đóng trò chuyện</span>
        </span>
        <svg class="bh-launcher-arrow" aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
    </button>

    <!-- Cửa sổ Chatbot -->
    <div id="chat-window" role="region" aria-label="BookHub AI" hidden>

        <div class="chat-header">
            <div class="chat-brand">
                <div class="chat-avatar">🤖</div>

                <div>
                    <strong>BookHub AI</strong>
                    <small>Trợ lý thư viện thông minh</small>
                </div>
            </div>

            <div class="chat-actions">
                <button id="chat-clear" type="button" title="Xóa lịch sử"
                    aria-label="Xóa cuộc trò chuyện">Xóa chat</button>
                <button id="chat-close" type="button"
                    aria-label="Đóng chatbot">×</button>
            </div>
        </div>

        <!-- Nội dung tin nhắn -->
        <div id="chat-messages" aria-live="polite">

            <div class="chat-message bot-message">
                Xin chào! Tôi là trợ lý AI của BookHub.
                Bạn muốn tìm sách gì hôm nay?
            </div>

        </div>

        <!-- Câu hỏi gợi ý -->
        <div id="chat-suggestions">
            <button type="button"
                data-question="Gợi ý cho tôi 3 cuốn sách hay">
                Gợi ý sách hay
            </button>

            <button type="button"
                data-question="Thư viện hiện có những cuốn sách nào?">
                Tìm kiếm sách
            </button>

            <button type="button"
                data-question="Cuốn sách nào có giá thuê rẻ nhất?">
                Giá thuê sách
            </button>
        </div>

        <!-- Form gửi tin nhắn -->
        <form id="chat-form"
            data-url="{{ url('/api/chatbot') }}">

            <input
                type="text"
                id="chat-input"
                placeholder="Nhập câu hỏi..."
                maxlength="1000"
                autocomplete="off"
                aria-label="Câu hỏi"
                required
            >

            <button id="chat-send" type="submit">
                Gửi
            </button>

        </form>

        <div class="chat-footer">
            BookHub AI · Powered by Gemini<br>
            Tin nhắn được gửi đến Gemini. Không gửi thông tin cá nhân hoặc mật khẩu.
        </div>

    </div>

</div>

<style>
    #bookhub-chatbot {
        font-family: inherit;
    }

    /* Nút trợ lý AI bên ngoài – giữ nguyên cửa sổ chat */
    #bookhub-chatbot #chat-toggle {
        position: fixed;
        bottom: 25px;
        right: 25px;
        width: 222px;
        max-width: calc(100vw - 32px);
        height: 64px;
        box-sizing: border-box;
        padding: 8px 13px 8px 9px;
        display: flex;
        align-items: center;
        gap: 10px;
        text-align: left;
        background: linear-gradient(125deg, #244c38 0%, #315c45 58%, #407054 100%);
        color: #fff;
        border: 1px solid rgba(255,255,255,.24);
        border-radius: 34px;
        font-family: inherit;
        font-size: 14px;
        line-height: 1.25;
        cursor: pointer;
        box-shadow: 0 8px 24px rgba(25,65,43,.27), 0 2px 5px rgba(25,65,43,.16);
        z-index: 1050;
        transition: transform .2s ease, box-shadow .2s ease, filter .2s ease;
    }

    #bookhub-chatbot #chat-toggle:hover {
        transform: translateY(-3px);
        filter: brightness(1.06);
        box-shadow: 0 12px 28px rgba(25,65,43,.31), 0 3px 8px rgba(25,65,43,.15);
    }

    #bookhub-chatbot #chat-toggle:active {
        transform: translateY(0);
    }

    #bookhub-chatbot .bh-launcher-icon {
        position: relative;
        display: grid;
        place-items: center;
        flex: 0 0 46px;
        width: 46px;
        height: 46px;
        border-radius: 50%;
        color: #315c45;
        background: #f9f5e9;
        box-shadow: inset 0 0 0 1px rgba(196,154,86,.35);
    }

    #bookhub-chatbot .bh-launcher-copy {
        flex: 1;
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 3px;
    }

    #bookhub-chatbot .bh-launcher-title {
        display: flex;
        align-items: center;
        gap: 6px;
        font-weight: 700;
        font-size: 15px;
        letter-spacing: -.15px;
        white-space: nowrap;
    }

    #bookhub-chatbot .bh-launcher-ai {
        color: #244632;
        background: #e9d4a5;
        font-size: 10px;
        line-height: 16px;
        font-weight: 800;
        letter-spacing: .5px;
        padding: 0 5px;
        border-radius: 5px;
    }

    #bookhub-chatbot .bh-launcher-subtitle,
    #bookhub-chatbot .bh-launcher-open-label {
        color: #e1ece3;
        font-size: 11.5px;
        font-weight: 400;
        white-space: nowrap;
    }

    #bookhub-chatbot .bh-launcher-arrow {
        flex: 0 0 17px;
        color: #e5ebde;
        transition: transform .2s ease;
    }

    #bookhub-chatbot #chat-toggle:hover .bh-launcher-arrow {
        transform: translateX(2px);
    }

    #bookhub-chatbot .bh-icon-close,
    #bookhub-chatbot .bh-launcher-open-label,
    #bookhub-chatbot #chat-toggle[aria-expanded="true"] .bh-icon-book,
    #bookhub-chatbot #chat-toggle[aria-expanded="true"] .bh-launcher-subtitle {
        display: none;
    }

    #bookhub-chatbot #chat-toggle[aria-expanded="true"] .bh-icon-close,
    #bookhub-chatbot #chat-toggle[aria-expanded="true"] .bh-launcher-open-label {
        display: block;
    }

    #bookhub-chatbot #chat-toggle[aria-expanded="true"] .bh-launcher-arrow {
        transform: rotate(90deg);
    }

    @@media (prefers-reduced-motion: reduce) {
        #bookhub-chatbot #chat-toggle,
        #bookhub-chatbot .bh-launcher-arrow {
            transition: none;
        }
        #bookhub-chatbot #chat-toggle:hover {
            transform: none;
        }
    }

    /* Cửa sổ Chatbot */
    #chat-window {
        position: fixed;
        bottom: 100px;
        right: 25px;
        width: 380px;
        max-width: calc(100vw - 40px);
        height: 540px;
        max-height: calc(100vh - 120px);
        max-height: calc(100dvh - 120px);
        background: white;
        border-radius: 16px;
        box-shadow: 0 8px 35px #0003;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        z-index: 1050;
    }

    #chat-window[hidden] {
        display: none;
    }

    /* Header */
    #bookhub-chatbot .chat-header {
        background: #315c45;
        color: white;
        padding: 16px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    #bookhub-chatbot .chat-brand {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    #bookhub-chatbot .chat-avatar {
        width: 42px;
        height: 42px;
        background: rgba(255,255,255,0.15);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
    }

    #bookhub-chatbot .chat-header strong {
        font-size: 16px;
    }

    #bookhub-chatbot .chat-header small {
        display: block;
        opacity: 0.85;
        font-size: 12px;
    }

    #chat-close {
        background: transparent;
        color: white;
        border: none;
        font-size: 28px;
        cursor: pointer;
    }

    /* Khu vực tin nhắn */
    #chat-messages {
        flex: 1;
        min-height: 0;
        padding: 15px;
        overflow-y: auto;
        background: #f6f5ef;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    #bookhub-chatbot .chat-message {
        padding: 10px 14px;
        border-radius: 12px;
        max-width: 85%;
        font-size: 14px;
        line-height: 1.6;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }

    #bookhub-chatbot .bot-message {
        background: white;
        color: #20251f;
        align-self: flex-start;
        border-bottom-left-radius: 3px;
    }

    #bookhub-chatbot .user-message {
        background: #315c45;
        color: white;
        align-self: flex-end;
        border-bottom-right-radius: 3px;
    }

    #bookhub-chatbot .loading-message {
        color: #777;
        font-style: italic;
    }

    /* Câu hỏi gợi ý */
    #chat-suggestions {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        padding: 10px;
        background: #fff;
    }

    #chat-suggestions button {
        background: #edf3ee;
        color: #315c45;
        border: 1px solid #d9e5dc;
        border-radius: 20px;
        padding: 6px 10px;
        font-size: 11px;
        cursor: pointer;
    }

    #chat-suggestions button:hover {
        background: #315c45;
        color: white;
    }

    /* Form nhập câu hỏi */
    #chat-form {
        display: flex;
        gap: 8px;
        padding: 12px;
        border-top: 1px solid #eee;
    }

    #chat-input {
        flex: 1;
        min-width: 0;
        padding: 10px 14px;
        border: 1px solid #ddd;
        border-radius: 20px;
        outline: none;
        font-size: 14px;
    }

    #chat-input:focus {
        border-color: #315c45;
    }

    #chat-send {
        background: #315c45;
        color: white;
        border: none;
        padding: 10px 18px;
        border-radius: 20px;
        cursor: pointer;
    }

    #chat-send:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }

    #bookhub-chatbot .chat-footer {
        text-align: center;
        font-size: 10px;
        color: #888;
        padding: 0 0 8px;
    }

    /* Responsive trên điện thoại */
    @@media (max-width: 576px) {
        #chat-window {
            right: 12px;
            bottom: 85px;
            width: calc(100vw - 24px);
            max-width: none;
            height: 520px;
            max-height: calc(100vh - 105px);
            max-height: calc(100dvh - 105px);
        }

        #bookhub-chatbot #chat-toggle {
            right: 15px;
            bottom: 15px;
            width: 206px;
            height: 56px;
            padding: 6px 11px 6px 7px;
            gap: 9px;
        }

        #bookhub-chatbot .bh-launcher-icon {
            flex-basis: 42px;
            width: 42px;
            height: 42px;
        }
    }

    #bookhub-chatbot .chat-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }

    #chat-clear {
        border: 1px solid rgba(255,255,255,.45);
        background: transparent;
        color: white;
        border-radius: 8px;
        padding: 5px 8px;
        font-size: 11px;
        cursor: pointer;
    }

    #chat-clear:disabled,
    #chat-suggestions button:disabled {
        opacity: .55;
        cursor: not-allowed;
    }

    #bookhub-chatbot .error-message {
        color: #8b2828;
        background: #fff4f2;
    }

    #bookhub-chatbot button:focus-visible,
    #chat-input:focus-visible {
        outline: 2px solid #9bbda3;
        outline-offset: 2px;
    }

    #bookhub-chatbot .chat-footer {
        color: #666;
        line-height: 1.5;
        padding: 0 8px 8px;
    }
</style>

<script>
(function () {
    const root = document.getElementById('bookhub-chatbot');
    if (!root || root.dataset.initialized === '1') return;
    root.dataset.initialized = '1';

    const chatToggle = root.querySelector('#chat-toggle');
    const chatWindow = root.querySelector('#chat-window');
    const chatClose = root.querySelector('#chat-close');
    const chatClear = root.querySelector('#chat-clear');
    const chatForm = root.querySelector('#chat-form');
    const chatInput = root.querySelector('#chat-input');
    const chatMessages = root.querySelector('#chat-messages');
    const chatSend = root.querySelector('#chat-send');
    const suggestions = root.querySelectorAll('#chat-suggestions button');

    const MAX_HISTORY = 5;
    const welcome = 'Xin chào! Tôi là trợ lý AI của BookHub. Bạn muốn tìm sách gì hôm nay?';
    // Lưu theo tài khoản trong cùng tab; không lưu vào database.
    const storageKey = 'bookhub.chat.v2.' + (root.dataset.chatUser || 'guest');
    let isLoading = false;
    let chatHistory = readHistory();

    function cut(text, max) {
        return Array.from(text).slice(0, max).join('');
    }

    function readHistory() {
        try {
            const saved = JSON.parse(sessionStorage.getItem(storageKey) || '[]');
            if (!Array.isArray(saved)) return [];
            return saved.filter(item => item &&
                typeof item.question === 'string' && item.question.trim() &&
                typeof item.answer === 'string' && item.answer.trim()
            ).slice(-MAX_HISTORY).map(item => ({
                question: cut(item.question, 1000),
                answer: cut(item.answer, 4000)
            }));
        } catch (error) {
            return [];
        }
    }

    function saveHistory() {
        try {
            sessionStorage.setItem(storageKey, JSON.stringify(chatHistory));
        } catch (error) {
            // Nếu trình duyệt chặn lưu trữ, vẫn giữ hội thoại trong bộ nhớ trang.
        }
    }

    function addMessage(message, type) {
        const div = document.createElement('div');
        div.classList.add('chat-message', type);
        // Không dùng innerHTML với dữ liệu do người dùng hoặc AI trả về.
        div.textContent = message;
        chatMessages.appendChild(div);
        chatMessages.scrollTop = chatMessages.scrollHeight;
        return div;
    }

    function renderHistory() {
        chatMessages.replaceChildren();
        addMessage(welcome, 'bot-message');
        chatHistory.forEach(item => {
            addMessage(item.question, 'user-message');
            addMessage(item.answer, 'bot-message');
        });
    }

    function setOpen(open) {
        chatWindow.hidden = !open;
        chatToggle.setAttribute('aria-expanded', String(open));
        chatToggle.setAttribute('aria-label', open ? 'Đóng trợ lý AI' : 'Mở trợ lý AI');
        if (open) {
            chatMessages.scrollTop = chatMessages.scrollHeight;
            if (!isLoading) chatInput.focus();
        } else {
            chatToggle.focus();
        }
    }

    function setLoading(loading) {
        isLoading = loading;
        chatSend.disabled = loading;
        chatInput.disabled = loading;
        chatClear.disabled = loading;
        suggestions.forEach(button => button.disabled = loading);
        chatForm.setAttribute('aria-busy', String(loading));
    }

    chatToggle.addEventListener('click', () => setOpen(chatWindow.hidden));
    chatClose.addEventListener('click', () => setOpen(false));
    chatWindow.addEventListener('keydown', event => {
        if (event.key === 'Escape') setOpen(false);
    });

    chatClear.addEventListener('click', () => {
        if (isLoading) return;
        chatHistory = [];
        try { sessionStorage.removeItem(storageKey); } catch (error) {}
        chatInput.value = '';
        renderHistory();
        chatInput.focus();
    });

    async function sendMessage(message) {
        message = message.trim();
        if (!message || isLoading) return;

        if (Array.from(message).length > 1000) {
            const error = addMessage('Câu hỏi không được vượt quá 1000 ký tự.', 'bot-message');
            error.classList.add('error-message');
            return;
        }

        addMessage(message, 'user-message');
        chatInput.value = '';
        setLoading(true);

        const loading = addMessage('BookHub AI đang suy nghĩ...', 'bot-message');
        loading.classList.add('loading-message');
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 45000);

        try {
            const response = await fetch(chatForm.dataset.url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                signal: controller.signal,
                body: JSON.stringify({
                    message: message,
                    history: chatHistory
                })
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                if (response.status === 429 || data?.gemini_status === 429) {
                    throw new Error('Đã vượt giới hạn sử dụng AI. Vui lòng thử lại sau.');
                }
                if (response.status === 422) {
                    throw new Error('Câu hỏi hoặc lịch sử không hợp lệ. Bạn có thể xóa chat rồi thử lại.');
                }
                if (response.status === 503) {
                    throw new Error('BookHub AI chưa sẵn sàng hoặc không thể kết nối Gemini.');
                }
                throw new Error('BookHub AI đang gặp sự cố. Vui lòng thử lại sau.');
            }

            if (typeof data?.reply !== 'string' || !data.reply.trim()) {
                throw new Error('AI chưa có câu trả lời. Bạn hãy thử hỏi cách khác.');
            }

            loading.remove();
            const reply = data.reply.trim();
            addMessage(reply, 'bot-message');

            chatHistory.push({
                question: message,
                answer: cut(reply, 4000)
            });
            chatHistory = chatHistory.slice(-MAX_HISTORY);
            saveHistory();

        } catch (error) {
            loading.remove();
            const messageText = error.name === 'AbortError'
                ? 'AI phản hồi quá lâu. Vui lòng thử lại.'
                : error instanceof TypeError
                    ? 'Không thể kết nối. Vui lòng kiểm tra mạng.'
                    : (error.message || 'Đã xảy ra lỗi kết nối.');
            const errorMessage = addMessage(messageText, 'bot-message');
            errorMessage.classList.add('error-message');
            // Giữ lại câu hỏi trong ô nhập để có thể thử lại.
            chatInput.value = message;

        } finally {
            clearTimeout(timer);
            setLoading(false);
            if (!chatWindow.hidden) chatInput.focus();
        }
    }

    chatForm.addEventListener('submit', event => {
        event.preventDefault();
        sendMessage(chatInput.value);
    });

    suggestions.forEach(button => {
        button.addEventListener('click', () => sendMessage(button.dataset.question || ''));
    });

    renderHistory();
})();
</script>
