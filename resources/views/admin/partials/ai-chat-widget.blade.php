{{-- Floating AI Assistant - self contained, no build step --}}
<div id="aiChatWidget" class="ai-chat-widget">
    <button type="button" id="aiChatToggle" class="ai-chat-toggle" aria-label="Open AI Assistant" title="AI Assistant">
        <i class="bi bi-stars"></i>
    </button>

    <div id="aiChatPanel" class="ai-chat-panel" hidden>
        <div class="ai-chat-header">
            <div class="d-flex align-items-center gap-2 ai-chat-title">
                <span class="ai-chat-avatar"><i class="bi bi-stars"></i></span>
                <div class="ai-chat-title-text">AI Assistant</div>
            </div>
            <div class="ai-chat-header-actions">
                <button type="button" id="aiChatSpeakToggle" class="ai-chat-icon-btn" aria-label="Toggle voice replies" title="Voice Reply On/Off">
                    <i class="bi bi-volume-mute-fill"></i>
                </button>
                <button type="button" id="aiChatClear" class="ai-chat-icon-btn ai-chat-clear" aria-label="Clear chat" title="Clear chat">
                    <i class="bi bi-trash3"></i>
                </button>
                <button type="button" id="aiChatClose" class="ai-chat-icon-btn" aria-label="Close">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        </div>

        <div id="aiInsightsStrip" class="ai-insights-strip" hidden></div>

        @php
            $aiPermService = app(\App\Services\AiPermissionService::class);
            $aiUser = auth()->user();
            $aiCanSales = $aiPermService->canReadForUser($aiUser, 'sales');
            $aiCanAccounts = $aiPermService->canReadForUser($aiUser, 'accounts');
            $aiCanStock = $aiPermService->canReadForUser($aiUser, 'stock');
            $aiCanCustomers = $aiPermService->canReadForUser($aiUser, 'customers');
            $aiHasAnyChip = $aiCanSales || $aiCanAccounts || $aiCanStock || $aiCanCustomers;
        @endphp

        @if($aiHasAnyChip)
        <div class="ai-quick-chips" id="aiQuickChips">
            @if($aiCanSales)
            <button type="button" class="ai-chip-btn" data-prompt="Aaj ki sale ka summary batao"><i class="bi bi-graph-up"></i> Aaj ki Sale</button>
            @endif
            @if($aiCanAccounts)
            <button type="button" class="ai-chip-btn" data-prompt="Abhi cash aur bank accounts me total kitna balance hai?"><i class="bi bi-cash-coin"></i> Cash Balance</button>
            @endif
            @if($aiCanStock)
            <button type="button" class="ai-chip-btn" data-prompt="Low stock aur out of stock items ki list batao"><i class="bi bi-box-seam"></i> Low Stock</button>
            @endif
            @if($aiCanCustomers)
            <button type="button" class="ai-chip-btn" data-prompt="Top pending udhaar wale customers ki list batao"><i class="bi bi-people"></i> Dues</button>
            @endif
            @if($aiCanSales)
            <button type="button" class="ai-chip-btn" data-prompt="Last 30 days ke top selling products batao"><i class="bi bi-trophy"></i> Top Items</button>
            @endif
        </div>
        @endif

        <div id="aiChatMessages" class="ai-chat-messages">
            <div class="ai-msg ai-msg-bot">Assalam-o-Alaikum! Bol kar (Mic), photo scan kar ke, ya likh kar koi bhi business sawal ya entry karwayein.</div>
        </div>

        <form id="aiChatForm" class="ai-chat-input">
            <input type="file" id="aiReceiptFile" accept="image/*" capture="environment" hidden>
            <button type="button" id="aiScanBtn" class="ai-tool-btn" aria-label="Scan bill or receipt" title="Bill / Receipt Photo Scan">
                <i class="bi bi-camera-fill"></i>
            </button>
            <button type="button" id="aiMicBtn" class="ai-tool-btn" aria-label="Voice input" title="Bol kar puchhein (Urdu / English)">
                <i class="bi bi-mic-fill"></i>
            </button>
            <input type="text" id="aiChatInput" class="form-control form-control-sm"
                   placeholder="Bolein ya likhein: aaj ki sale?" autocomplete="off" maxlength="2000"
                   enterkeyhint="send" aria-label="Message">
            {{-- type=button: keeps the global "Processing..." form-loader off this button --}}
            <button type="button" id="aiChatSend" class="ai-chat-send" aria-label="Send">
                <i class="bi bi-send-fill"></i>
            </button>
        </form>
    </div>
</div>

<style>
    .ai-chat-widget {
        position: fixed;
        right: 18px;
        bottom: 18px;
        z-index: 1080;
        font-family: inherit;
    }
    .ai-chat-toggle {
        width: 54px;
        height: 54px;
        border: 1px solid rgba(212, 175, 55, .35);
        border-radius: 50%;
        color: #e0bd57;
        font-size: 1.35rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #13223b 0%, #050a13 100%);
        box-shadow: 0 8px 22px rgba(5, 10, 19, .55), 0 0 0 3px rgba(212, 175, 55, .12);
        transition: transform .15s ease, box-shadow .15s ease;
    }
    .ai-chat-toggle:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 26px rgba(5, 10, 19, .65), 0 0 0 4px rgba(212, 175, 55, .18);
    }
    .ai-chat-panel {
        position: absolute;
        right: 0;
        bottom: 66px;
        width: 360px;
        max-width: calc(100vw - 36px);
        height: min(520px, calc(100dvh - 110px));
        display: flex;
        flex-direction: column;
        overflow: hidden;
        border-radius: 14px;
        background: #ffffff;
        border: 1px solid rgba(15, 23, 42, .1);
        box-shadow: 0 18px 45px rgba(15, 23, 42, .25);
    }
    .ai-chat-panel[hidden] { display: none; }
    .ai-chat-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 10px 12px;
        color: #fff;
        background: linear-gradient(120deg, #050a13 0%, #0e1a2e 100%);
        border-bottom: 1px solid rgba(212, 175, 55, .22);
        flex-shrink: 0;
    }
    .ai-chat-title { min-width: 0; }
    .ai-chat-title-text {
        font-size: .9rem;
        font-weight: 700;
        line-height: 1.1;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .ai-chat-avatar {
        width: 32px;
        height: 32px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #13223b 0%, #050a13 100%);
        color: #e0bd57;
    }
    .ai-chat-icon-btn {
        background: transparent;
        border: 0;
        color: rgba(255, 255, 255, .75);
        font-size: .95rem;
        line-height: 1;
        padding: 4px;
    }
    .ai-chat-icon-btn:hover { color: #fff; }
    .ai-chat-icon-btn:disabled { opacity: .55; cursor: not-allowed; }
    .ai-chat-header-actions {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-shrink: 0;
    }
    .ai-chat-clear { font-size: .85rem; }
    .ai-chat-icon-btn.is-active { color: #f0d98c !important; }
    .ai-insights-strip {
        display: flex;
        gap: 6px;
        padding: 6px 10px;
        background: #0d1a2e;
        border-bottom: 1px solid rgba(212, 175, 55, .2);
        overflow-x: auto;
        scrollbar-width: none;
        flex-shrink: 0;
    }
    .ai-insights-strip::-webkit-scrollbar { display: none; }
    .ai-insight-pill {
        border: 1px solid rgba(255, 255, 255, .16);
        border-radius: 999px;
        padding: 3px 9px;
        font-size: .68rem;
        font-weight: 700;
        white-space: nowrap;
        background: rgba(255, 255, 255, .08);
        color: #f8fafc;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        cursor: pointer;
    }
    .ai-insight-pill.tone-warning { border-color: rgba(245, 158, 11, .5); color: #fcd34d; background: rgba(245, 158, 11, .14); }
    .ai-insight-pill.tone-danger { border-color: rgba(244, 63, 94, .5); color: #fda4af; background: rgba(244, 63, 94, .14); }
    .ai-insight-pill.tone-info { border-color: rgba(56, 189, 248, .45); color: #bae6fd; background: rgba(14, 165, 233, .14); }
    .ai-quick-chips {
        display: flex;
        gap: 5px;
        padding: 6px 10px;
        background: #f3efe4;
        border-bottom: 1px solid rgba(15, 23, 42, .08);
        overflow-x: auto;
        scrollbar-width: none;
        flex-shrink: 0;
    }
    .ai-quick-chips::-webkit-scrollbar { display: none; }
    .ai-chip-btn {
        border: 1px solid rgba(19, 34, 59, .18);
        background: #ffffff;
        color: #0b1526;
        border-radius: 999px;
        padding: 3px 9px;
        font-size: .69rem;
        font-weight: 700;
        white-space: nowrap;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        cursor: pointer;
        transition: all .14s ease;
    }
    .ai-chip-btn:hover { background: #0e1a2e; color: #f0d98c; border-color: #d4af37; }
    .ai-tool-btn {
        width: 34px;
        height: 34px;
        flex-shrink: 0;
        border-radius: 9px;
        border: 1px solid rgba(15, 23, 42, .14);
        background: #f8fafc;
        color: #1e293b;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: .92rem;
        cursor: pointer;
        transition: all .15s ease;
    }
    .ai-tool-btn:hover { background: #0e1a2e; color: #f0d98c; border-color: #d4af37; }
    .ai-tool-btn.is-recording {
        background: #dc2626 !important;
        color: #ffffff !important;
        border-color: #b91c1c !important;
        animation: aiMicPulse 1s infinite;
    }
    @keyframes aiMicPulse {
        0% { box-shadow: 0 0 0 0 rgba(220, 38, 38, .55); }
        70% { box-shadow: 0 0 0 9px rgba(220, 38, 38, 0); }
        100% { box-shadow: 0 0 0 0 rgba(220, 38, 38, 0); }
    }
    html[data-theme="dark"] .ai-quick-chips { background: #0d192b; border-bottom-color: rgba(255, 255, 255, .08); }
    html[data-theme="dark"] .ai-chip-btn { background: #13223b; color: #e2e8f0; border-color: rgba(255, 255, 255, .14); }
    html[data-theme="dark"] .ai-tool-btn { background: #13223b; color: #e2e8f0; border-color: rgba(255, 255, 255, .14); }
    .ai-chat-messages {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
        overscroll-behavior: contain;
        padding: 12px;
        background: #faf8f2;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .ai-msg {
        max-width: 88%;
        padding: 8px 11px;
        border-radius: 12px;
        font-size: .82rem;
        line-height: 1.45;
        white-space: pre-wrap;
        overflow-wrap: break-word;
        word-break: normal;
    }
    .ai-msg-bot {
        align-self: flex-start;
        background: #ffffff;
        border: 1px solid rgba(15, 23, 42, .08);
        color: #0f172a;
        border-bottom-left-radius: 4px;
    }
    .ai-msg-user {
        align-self: flex-end;
        background: linear-gradient(135deg, #1b3050 0%, #050a13 100%);
        color: #fff;
        border: 1px solid rgba(212, 175, 55, .22);
        border-bottom-right-radius: 4px;
    }
    .ai-msg-error {
        align-self: flex-start;
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #b91c1c;
    }
    .ai-msg-typing { color: #64748b; font-style: italic; }
    .ai-chat-input {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 10px;
        border-top: 1px solid rgba(15, 23, 42, .08);
        background: #fff;
    }
    .ai-chat-input .form-control {
        border-radius: 8px;
        font-size: .82rem;
    }
    .ai-chat-send {
        width: 36px;
        height: 36px;
        flex: 0 0 36px;
        padding: 0;
        border: 0;
        border-radius: 8px;
        color: #050a13;
        background: linear-gradient(135deg, #ecd27f 0%, #d4af37 100%);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: .95rem;
        line-height: 1;
    }
    .ai-chat-send:hover { background: linear-gradient(135deg, #e0bd57 0%, #b8912a 100%); }
    .ai-chat-send:disabled { opacity: .55; }
    .ai-action-card {
        align-self: stretch;
        display: flex;
        flex-direction: column;
        gap: 3px;
        padding: 10px 11px;
        border: 1px solid #f0e2b4;
        border-left: 3px solid #d4af37;
        border-radius: 10px;
        background: #fdf9ee;
        font-size: .8rem;
        line-height: 1.4;
    }
    .ai-action-title {
        font-weight: 700;
        color: #94701f;
        margin-bottom: 2px;
    }
    .ai-action-line { color: #1e293b; overflow-wrap: break-word; word-break: normal; }
    .ai-action-btns {
        display: flex;
        gap: 8px;
        margin-top: 8px;
    }
    .ai-action-btns button {
        flex: 1 1 auto;
        border: 0;
        border-radius: 7px;
        padding: 6px 10px;
        font-size: .8rem;
        font-weight: 600;
        line-height: 1.2;
    }
    .ai-action-confirm { background: linear-gradient(135deg, #ecd27f 0%, #d4af37 100%); color: #050a13; }
    .ai-action-confirm:disabled { opacity: .6; }
    .ai-action-cancel { background: #e2e8f0; color: #334155; }
    .ai-action-cancel:disabled { opacity: .6; }
    .ai-action-card.ai-action-done { opacity: .65; }
    .ai-action-card.ai-action-muted { opacity: .5; }
    .ai-print-link {
        align-self: flex-start;
        padding: 7px 12px;
        border-radius: 8px;
        background: #0f172a;
        color: #fff;
        font-size: .8rem;
        font-weight: 600;
        text-decoration: none;
    }
    .ai-print-link:hover { background: #1e293b; color: #fff; }
    .ai-chat-input .form-control { min-width: 0; }

    @media (max-width: 767.98px) {
        .ai-chat-widget {
            right: 12px;
            bottom: calc(72px + env(safe-area-inset-bottom, 0px));
        }
        .ai-chat-toggle {
            width: 44px;
            height: 44px;
            font-size: 1.1rem;
            box-shadow: 0 6px 18px rgba(5, 10, 19, .5), 0 0 0 2px rgba(212, 175, 55, .18);
        }
        .ai-chat-panel {
            position: fixed;
            left: auto;
            right: 12px;
            bottom: calc(124px + env(safe-area-inset-bottom, 0px));
            width: min(330px, calc(100vw - 24px));
            max-width: calc(100vw - 24px);
            height: min(400px, 54dvh, calc(100dvh - 150px));
            border-radius: 16px;
            border: 1px solid rgba(212, 175, 55, .28);
            box-shadow: 0 14px 36px rgba(5, 10, 19, .32);
        }
        .ai-chat-header {
            padding: 8px 10px;
        }
        .ai-chat-avatar {
            width: 26px;
            height: 26px;
            border-radius: 8px;
            font-size: .8rem;
        }
        .ai-chat-title-text {
            font-size: .82rem;
        }
        .ai-chat-header-actions {
            gap: 8px;
        }
        .ai-chat-icon-btn {
            font-size: .85rem;
            padding: 3px;
        }
        .ai-insights-strip,
        .ai-quick-chips {
            padding: 5px 8px;
            gap: 5px;
        }
        .ai-chip-btn,
        .ai-insight-pill {
            padding: 3px 8px;
            font-size: .66rem;
        }
        .ai-chat-messages {
            padding: 8px 10px;
            gap: 6px;
        }
        .ai-msg {
            padding: 7px 10px;
            font-size: .78rem;
            line-height: 1.4;
            border-radius: 11px;
            max-width: 88%;
        }
        .ai-chat-input {
            padding: 7px 8px;
            gap: 5px;
        }
        .ai-tool-btn,
        .ai-chat-send {
            width: 32px;
            height: 32px;
            flex: 0 0 32px;
            font-size: .84rem;
            border-radius: 8px;
        }
        .ai-chat-input .form-control {
            font-size: .82rem;
            height: 32px;
            padding: 4px 8px;
            border-radius: 8px;
        }
        .ai-action-card {
            padding: 8px 9px;
            font-size: .75rem;
        }
        .ai-action-btns button {
            padding: 5px 8px;
            font-size: .74rem;
        }
    }
</style>

<script>
(function () {
    var widget   = document.getElementById('aiChatWidget');
    if (!widget) return;

    var toggle   = document.getElementById('aiChatToggle');
    var panel    = document.getElementById('aiChatPanel');
    var closeBtn = document.getElementById('aiChatClose');
    var clearBtn = document.getElementById('aiChatClear');
    var form     = document.getElementById('aiChatForm');
    var input    = document.getElementById('aiChatInput');
    var sendBtn  = document.getElementById('aiChatSend');
    var list     = document.getElementById('aiChatMessages');
    var endpoint   = @json(route('admin.ai.chat'));
    var historyUrl = @json(route('admin.ai.history'));
    var clearUrl   = @json(route('admin.ai.history.clear'));
    var voiceUrl   = @json(route('admin.ai.transcribe'));
    var scanUrl    = @json(route('admin.ai.scan-receipt'));
    var token      = document.querySelector('meta[name="csrf-token"]');
    token = token ? token.getAttribute('content') : '';

    var storageKey   = @json('aiChatHistory:' . auth()->id());
    var speakKey     = 'acp_ai_speak_enabled';
    var speakBtn     = document.getElementById('aiChatSpeakToggle');
    var micBtn       = document.getElementById('aiMicBtn');
    var scanBtn      = document.getElementById('aiScanBtn');
    var receiptInp   = document.getElementById('aiReceiptFile');
    var insightsEl   = document.getElementById('aiInsightsStrip');
    var chipsEl      = document.getElementById('aiQuickChips');
    var speakOn      = localStorage.getItem(speakKey) === '1';
    var serverLoaded = false;
    var mediaRec     = null;
    var audioChunks  = [];
    var isRecording  = false;
    var history      = [];
    var busy         = false;

    function updateSpeakIcon() {
        if (!speakBtn) return;
        speakBtn.classList.toggle('is-active', speakOn);
        speakBtn.innerHTML = speakOn ? '<i class="bi bi-volume-up-fill"></i>' : '<i class="bi bi-volume-mute-fill"></i>';
    }
    updateSpeakIcon();

    function speakText(text) {
        if (!speakOn || !('speechSynthesis' in window) || !text) return;
        try {
            window.speechSynthesis.cancel();
            var u = new SpeechSynthesisUtterance(String(text).slice(0, 450));
            u.lang = /[\u0600-\u06FF]/.test(text) ? 'ur-PK' : 'en-PK';
            u.rate = 1.03;
            window.speechSynthesis.speak(u);
        } catch (e) {}
    }

    if (speakBtn) {
        speakBtn.addEventListener('click', function () {
            speakOn = !speakOn;
            try { localStorage.setItem(speakKey, speakOn ? '1' : '0'); } catch (e) {}
            updateSpeakIcon();
            if (!speakOn && 'speechSynthesis' in window) window.speechSynthesis.cancel();
        });
    }

    function sendPromptText(promptText) {
        if (!promptText || busy) return;
        input.value = promptText;
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
        }
    }

    if (chipsEl) {
        chipsEl.addEventListener('click', function (e) {
            var btn = e.target.closest('.ai-chip-btn');
            if (btn && btn.dataset.prompt) sendPromptText(btn.dataset.prompt);
        });
    }

    function renderInsights(insights) {
        if (!insightsEl) return;
        insightsEl.innerHTML = '';
        if (!Array.isArray(insights) || insights.length === 0) {
            insightsEl.hidden = true;
            return;
        }
        insights.forEach(function (item) {
            var pill = document.createElement('button');
            pill.type = 'button';
            pill.className = 'ai-insight-pill tone-' + (item.tone || 'info');
            pill.innerHTML = '<i class="bi ' + (item.icon || 'bi-info-circle') + '"></i><span>' + item.text + '</span>';
            pill.addEventListener('click', function () {
                if (item.prompt) sendPromptText(item.prompt);
            });
            insightsEl.appendChild(pill);
        });
        insightsEl.hidden = false;
    }

    function loadServerHistoryAndInsights() {
        if (serverLoaded) return;
        serverLoaded = true;
        fetch(historyUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
                if (!data) return;
                renderInsights(data.insights || []);
                if (Array.isArray(data.messages) && data.messages.length > 0) {
                    history = data.messages.slice(-40);
                    while (list.firstChild) list.removeChild(list.firstChild);
                    history.forEach(function (item) {
                        addMessage(item.content, item.role === 'user' ? 'ai-msg-user' : 'ai-msg-bot');
                    });
                    saveHistory();
                }
            })
            .catch(function () {});
    }

    function saveHistory() {
        history = history.slice(-100);
        try {
            localStorage.setItem(storageKey, JSON.stringify(history));
        } catch (error) {
            console.error('Could not save AI chat history.', error);
            addMessage('Chat save nahi ho saki; refresh par history lost ho sakti hai.', 'ai-msg ai-msg-error');
        }
    }

    function restoreHistory() {
        try {
            var saved = localStorage.getItem(storageKey);
            if (!saved) return;

            var stored = JSON.parse(saved);
            if (!Array.isArray(stored)) throw new Error('Invalid chat history format.');

            history = stored.filter(function (item) {
                return item && (item.role === 'user' || item.role === 'assistant')
                    && typeof item.content === 'string';
            }).slice(-100);

            history.forEach(function (item) {
                addMessage(item.content, item.role === 'user' ? 'ai-msg-user' : 'ai-msg-bot');
            });
        } catch (error) {
            console.error('Could not restore AI chat history.', error);
            addMessage('Purani chat load nahi ho saki.', 'ai-msg ai-msg-error');
        }
    }

    function openPanel() {
        panel.hidden = false;
        loadServerHistoryAndInsights();
        input.focus();
    }

    function closePanel() {
        panel.hidden = true;
    }

    function addMessage(text, type) {
        var el = document.createElement('div');
        el.className = 'ai-msg ' + type;
        el.textContent = text;
        list.appendChild(el);
        list.scrollTop = list.scrollHeight;
        return el;
    }

    function post(url, body) {
        return fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(body || {})
        }).then(function (res) {
            return res.json().then(function (data) { return { ok: res.ok, data: data }; });
        });
    }

    function addPrintLink(url, label) {
        var link = document.createElement('a');
        link.className = 'ai-print-link';
        link.href = url;
        link.target = '_blank';
        link.rel = 'noopener';
        link.textContent = label || 'Slip print karein';
        list.appendChild(link);
        list.scrollTop = list.scrollHeight;
    }

    // Confirmation card: nothing is saved until the user presses Confirm.
    function renderAction(action) {
        var card = document.createElement('div');
        card.className = 'ai-action-card';

        var title = document.createElement('div');
        title.className = 'ai-action-title';
        title.textContent = action.title || 'Confirm karein';
        card.appendChild(title);

        (action.lines || []).forEach(function (line) {
            var row = document.createElement('div');
            row.className = 'ai-action-line';
            row.textContent = line;
            card.appendChild(row);
        });

        var buttons = document.createElement('div');
        buttons.className = 'ai-action-btns';

        var okBtn = document.createElement('button');
        okBtn.type = 'button';
        okBtn.className = 'ai-action-confirm';
        okBtn.textContent = 'Confirm';

        var noBtn = document.createElement('button');
        noBtn.type = 'button';
        noBtn.className = 'ai-action-cancel';
        noBtn.textContent = 'Cancel';

        buttons.appendChild(okBtn);
        buttons.appendChild(noBtn);
        card.appendChild(buttons);

        list.appendChild(card);
        list.scrollTop = list.scrollHeight;

        noBtn.addEventListener('click', function () {
            okBtn.disabled = true;
            noBtn.disabled = true;
            card.classList.add('ai-action-muted');

            post(action.cancel_url, {}).catch(function () {});
            addMessage('Cancel ho gaya.', 'ai-msg ai-msg-bot');
        });

        okBtn.addEventListener('click', function () {
            okBtn.disabled = true;
            noBtn.disabled = true;
            okBtn.textContent = 'Saving...';

            post(action.confirm_url, {})
                .then(function (result) {
                    if (!result.ok) {
                        okBtn.textContent = 'Confirm';
                        okBtn.disabled = false;
                        addMessage((result.data && result.data.error) || 'Save nahi ho saka. Dobara try karein.', 'ai-msg ai-msg-error');
                        return;
                    }

                    card.classList.add('ai-action-done');
                    okBtn.textContent = 'Saved';
                    addMessage(result.data.message || 'Ho gaya.', 'ai-msg ai-msg-bot');

                    if (result.data.print_url) {
                        addPrintLink(result.data.print_url, result.data.print_label);
                    }
                })
                .catch(function () {
                    okBtn.textContent = 'Confirm';
                    okBtn.disabled = false;
                    addMessage('Network error. Internet check karein.', 'ai-msg ai-msg-error');
                });
        });
    }

    toggle.addEventListener('click', function () {
        if (panel.hidden) { openPanel(); } else { closePanel(); }
    });
    closeBtn.addEventListener('click', closePanel);
    clearBtn.addEventListener('click', function () {
        if (busy) return;

        history = [];
        while (list.firstChild) list.removeChild(list.firstChild);
        addMessage('Assalam-o-Alaikum! Bol kar (Mic), photo scan kar ke, ya likh kar koi bhi business sawal ya entry karwayein.', 'ai-msg-bot');
        try {
            localStorage.removeItem(storageKey);
        } catch (error) {
            console.error('Could not clear saved AI chat history.', error);
        }
        fetch(clearUrl, {
            method: 'DELETE',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' }
        }).catch(function () {});
        input.focus();
    });

    // ---- Voice Input (Groq Whisper via MediaRecorder + Web Speech fallback) ----
    if (micBtn) {
        micBtn.addEventListener('click', function () {
            if (busy) return;
            if (isRecording && mediaRec) {
                mediaRec.stop();
                return;
            }
            if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia && typeof MediaRecorder !== 'undefined') {
                navigator.mediaDevices.getUserMedia({ audio: true })
                    .then(function (stream) {
                        audioChunks = [];
                        mediaRec = new MediaRecorder(stream);
                        isRecording = true;
                        micBtn.classList.add('is-recording');
                        input.placeholder = 'Bol rahe hain... rokne ke liye mic dabayein';

                        mediaRec.ondataavailable = function (ev) {
                            if (ev.data && ev.data.size > 0) audioChunks.push(ev.data);
                        };

                        mediaRec.onstop = function () {
                            isRecording = false;
                            micBtn.classList.remove('is-recording');
                            input.placeholder = 'Bolein ya likhein: aaj ki sale?';
                            stream.getTracks().forEach(function (t) { t.stop(); });

                            var blob = new Blob(audioChunks, { type: mediaRec.mimeType || 'audio/webm' });
                            if (blob.size < 400) return;

                            var fd = new FormData();
                            fd.append('audio', blob, 'voice.webm');
                            var waitMsg = addMessage('Awaaz samajh raha hoon...', 'ai-msg-bot ai-msg-typing');

                            fetch(voiceUrl, {
                                method: 'POST',
                                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' },
                                body: fd
                            })
                            .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); })
                            .then(function (res) {
                                waitMsg.remove();
                                if (!res.ok || !res.data.text) {
                                    addMessage((res.data && res.data.error) || 'Awaaz samajh nahi aayi.', 'ai-msg-error');
                                    return;
                                }
                                sendPromptText(res.data.text);
                            })
                            .catch(function () {
                                waitMsg.remove();
                                addMessage('Voice upload error. Dobara try karein.', 'ai-msg-error');
                            });
                        };

                        mediaRec.start();
                    })
                    .catch(function () {
                        addMessage('Mic permission allow karein (browser settings me microphone on karein).', 'ai-msg-error');
                    });
            } else if ('webkitSpeechRecognition' in window || 'SpeechRecognition' in window) {
                var SR = window.SpeechRecognition || window.webkitSpeechRecognition;
                var rec = new SR();
                rec.lang = 'ur-PK';
                rec.interimResults = false;
                micBtn.classList.add('is-recording');
                rec.onresult = function (e) {
                    var t = e.results && e.results[0] && e.results[0][0] ? e.results[0][0].transcript : '';
                    if (t) sendPromptText(t);
                };
                rec.onend = function () { micBtn.classList.remove('is-recording'); };
                rec.onerror = function () { micBtn.classList.remove('is-recording'); };
                rec.start();
            } else {
                addMessage('Is browser me microphone support available nahi hai.', 'ai-msg-error');
            }
        });
    }

    // ---- Receipt / Bill Photo Scanner (Groq Vision) ----
    if (scanBtn && receiptInp) {
        scanBtn.addEventListener('click', function () {
            if (!busy) receiptInp.click();
        });
        receiptInp.addEventListener('change', function () {
            var file = receiptInp.files && receiptInp.files[0];
            receiptInp.value = '';
            if (!file || busy) return;

            busy = true;
            sendBtn.disabled = true;
            var note = input.value.trim();
            input.value = '';
            addMessage('📷 Bill / Receipt Photo bheji gayi' + (note ? ' (' + note + ')' : ''), 'ai-msg-user');
            var waitMsg = addMessage('Bill scan ho raha hai...', 'ai-msg-bot ai-msg-typing');

            var fd = new FormData();
            fd.append('image', file);
            if (note) fd.append('note', note);

            fetch(scanUrl, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' },
                body: fd
            })
            .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); })
            .then(function (res) {
                waitMsg.remove();
                if (!res.ok || !res.data.reply) {
                    addMessage((res.data && res.data.error) || 'Bill scan nahi ho saka.', 'ai-msg-error');
                    return;
                }
                addMessage(res.data.reply, 'ai-msg-bot');
                history.push({ role: 'assistant', content: res.data.reply });
                saveHistory();
                speakText(res.data.reply);
            })
            .catch(function () {
                waitMsg.remove();
                addMessage('Image upload error. Dobara try karein.', 'ai-msg-error');
            })
            .then(function () {
                busy = false;
                sendBtn.disabled = false;
            });
        });
    }

    restoreHistory();

    // Send button is type=button (so the global form loader never rewrites it),
    // so it submits the form itself; Enter in the input submits normally.
    sendBtn.addEventListener('click', function () {
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
        }
    });

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        // Keep the global "Processing..." form-button loader away from the chat send button.
        event.stopImmediatePropagation();

        var text = input.value.trim();
        if (!text || busy) return;

        busy = true;
        sendBtn.disabled = true;
        clearBtn.disabled = true;
        input.value = '';
        input.focus();

        addMessage(text, 'ai-msg-user');
        var previousHistory = history.slice(-10);
        history.push({ role: 'user', content: text });
        saveHistory();

        var typing = addMessage('Soch raha hoon...', 'ai-msg ai-msg-bot ai-msg-typing');

        post(endpoint, { message: text, history: previousHistory })
        .then(function (result) {
            typing.remove();

            if (!result.ok || !result.data.reply) {
                addMessage(result.data.error || 'Kuch masla ho gaya. Dobara try karein.', 'ai-msg ai-msg-error');
                return;
            }

            addMessage(result.data.reply, 'ai-msg ai-msg-bot');
            history.push({ role: 'assistant', content: result.data.reply });
            saveHistory();
            speakText(result.data.reply);

            if (result.data.print_url) {
                addPrintLink(result.data.print_url, result.data.print_label);
            }

            if (Array.isArray(result.data.actions) && result.data.actions.length > 0) {
                result.data.actions.forEach(renderAction);
            } else if (result.data.action) {
                renderAction(result.data.action);
            }
        })
        .catch(function () {
            typing.remove();
            addMessage('Network error. Internet check karein.', 'ai-msg ai-msg-error');
        })
        .then(function () {
            busy = false;
            sendBtn.disabled = false;
            clearBtn.disabled = false;
            input.focus();
        });
    });
})();
</script>
