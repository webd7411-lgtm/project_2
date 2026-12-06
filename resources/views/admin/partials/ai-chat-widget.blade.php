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
            <button type="button" id="aiChatClose" class="ai-chat-icon-btn" aria-label="Close">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div id="aiChatMessages" class="ai-chat-messages">
            <div class="ai-msg ai-msg-bot">salam</div>
        </div>

        <form id="aiChatForm" class="ai-chat-input">
            <input type="text" id="aiChatInput" class="form-control form-control-sm"
                   placeholder="e.g. aaj ki sale kitni hai?" autocomplete="off" maxlength="2000"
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
        border: 0;
        border-radius: 50%;
        color: #fff;
        font-size: 1.35rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #7c3aed 0%, #4f46e5 100%);
        box-shadow: 0 8px 22px rgba(79, 70, 229, .45);
        transition: transform .15s ease, box-shadow .15s ease;
    }
    .ai-chat-toggle:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 26px rgba(79, 70, 229, .55);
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
        background: #0f172a;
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
        background: linear-gradient(135deg, #7c3aed 0%, #4f46e5 100%);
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
    .ai-chat-messages {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
        overscroll-behavior: contain;
        padding: 12px;
        background: #f8fafc;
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
        overflow-wrap: anywhere;
        word-break: break-word;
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
        background: linear-gradient(135deg, #7c3aed 0%, #4f46e5 100%);
        color: #fff;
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
        color: #fff;
        background: #4f46e5;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: .95rem;
        line-height: 1;
    }
    .ai-chat-send:hover { background: #4338ca; }
    .ai-chat-send:disabled { opacity: .55; }
    .ai-action-card {
        align-self: stretch;
        display: flex;
        flex-direction: column;
        gap: 3px;
        padding: 10px 11px;
        border: 1px solid #c7d2fe;
        border-left: 3px solid #4f46e5;
        border-radius: 10px;
        background: #eef2ff;
        font-size: .8rem;
        line-height: 1.4;
    }
    .ai-action-title {
        font-weight: 700;
        color: #312e81;
        margin-bottom: 2px;
    }
    .ai-action-line { color: #1e293b; overflow-wrap: anywhere; }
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
    .ai-action-confirm { background: #4f46e5; color: #fff; }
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

    @media (max-width: 575.98px) {
        .ai-chat-widget {
            right: 12px;
            bottom: calc(12px + env(safe-area-inset-bottom, 0px));
        }
        .ai-chat-toggle { width: 50px; height: 50px; font-size: 1.25rem; }
        .ai-chat-panel {
            position: fixed;
            left: 10px;
            right: 10px;
            bottom: calc(74px + env(safe-area-inset-bottom, 0px));
            width: auto;
            max-width: none;
            height: min(72dvh, calc(100dvh - 96px));
            border-radius: 16px;
        }
        /* 16px avoids the iOS auto-zoom on focus */
        .ai-chat-input .form-control { font-size: 1rem; }
        .ai-msg { font-size: .86rem; max-width: 90%; }
    }

    @media (min-width: 576px) and (max-width: 767.98px) {
        .ai-chat-panel { width: 340px; }
    }
</style>

<script>
(function () {
    var widget   = document.getElementById('aiChatWidget');
    if (!widget) return;

    var toggle   = document.getElementById('aiChatToggle');
    var panel    = document.getElementById('aiChatPanel');
    var closeBtn = document.getElementById('aiChatClose');
    var form     = document.getElementById('aiChatForm');
    var input    = document.getElementById('aiChatInput');
    var sendBtn  = document.getElementById('aiChatSend');
    var list     = document.getElementById('aiChatMessages');
    var endpoint = @json(route('admin.ai.chat'));
    var token    = document.querySelector('meta[name="csrf-token"]');
    token = token ? token.getAttribute('content') : '';

    var history = [];
    var busy = false;

    function openPanel() {
        panel.hidden = false;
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
        input.value = '';
        input.focus();

        addMessage(text, 'ai-msg-user');

        var typing = addMessage('Soch raha hoon...', 'ai-msg ai-msg-bot ai-msg-typing');

        post(endpoint, { message: text, history: history.slice(-10) })
        .then(function (result) {
            typing.remove();

            if (!result.ok || !result.data.reply) {
                addMessage(result.data.error || 'Kuch masla ho gaya. Dobara try karein.', 'ai-msg ai-msg-error');
                return;
            }

            addMessage(result.data.reply, 'ai-msg ai-msg-bot');
            history.push({ role: 'user', content: text });
            history.push({ role: 'assistant', content: result.data.reply });

            if (result.data.print_url) {
                addPrintLink(result.data.print_url, result.data.print_label);
            }

            if (result.data.action) {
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
            input.focus();
        });
    });
})();
</script>
