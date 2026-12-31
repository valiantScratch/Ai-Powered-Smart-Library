{{--
    Floating AI Librarian Chatbot widget, included on every page for
    logged-in users (see layouts/app.blade.php). Talks to
    App\Http\Controllers\ChatbotController::ask() via plain fetch() - no
    frontend framework/build step needed, consistent with the rest of the
    project's Bootstrap + vanilla-JS approach.

    Answers arrive as structured "blocks" (see App\Services\ChatbotPresenter)
    rather than a wall of text, so book recommendations render as cards with
    live availability, account answers render as status rows, and follow-up
    actions render as buttons. Everything is built with createElement +
    textContent - never innerHTML with server data - so a book title or an
    LLM answer can never inject markup.
--}}
<button class="btn btn-primary rounded-circle shadow chatbot-toggle-btn" type="button" id="chatbotToggleBtn" title="Ask the AI Librarian">
    <i class="bi bi-robot fs-4"></i>
</button>

<div class="card chatbot-window shadow-lg" id="chatbotWindow">
    <div class="card-header d-flex justify-content-between align-items-center bg-primary text-white">
        <span class="d-flex align-items-center gap-2">
            <i class="bi bi-robot fs-5"></i>
            <span>
                <strong class="d-block lh-1">AI Librarian</strong>
                <small class="opacity-75">Ask me anything about the library</small>
            </span>
        </span>
        <button type="button" class="btn-close btn-close-white" id="chatbotCloseBtn" aria-label="Close"></button>
    </div>

    <div class="card-body chatbot-messages" id="chatbotMessages"></div>

    <div class="chatbot-suggestions" id="chatbotSuggestions">
        <button type="button" class="chatbot-chip">When are my books due?</button>
        <button type="button" class="chatbot-chip">Do I have any fines?</button>
        <button type="button" class="chatbot-chip">Recommend me a book</button>
        <button type="button" class="chatbot-chip">What is my membership plan?</button>
    </div>

    <div class="card-footer p-2">
        <form id="chatbotForm" class="d-flex gap-2">
            <input type="text" id="chatbotInput" class="form-control form-control-sm" placeholder="Type a question..." autocomplete="off" maxlength="500">
            <button type="submit" class="btn btn-sm btn-primary px-3" id="chatbotSendBtn" aria-label="Send">
                <i class="bi bi-send"></i>
            </button>
        </form>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const toggleBtn = document.getElementById('chatbotToggleBtn');
    const closeBtn = document.getElementById('chatbotCloseBtn');
    const win = document.getElementById('chatbotWindow');
    const form = document.getElementById('chatbotForm');
    const input = document.getElementById('chatbotInput');
    const sendBtn = document.getElementById('chatbotSendBtn');
    const messages = document.getElementById('chatbotMessages');
    const suggestions = document.getElementById('chatbotSuggestions');

    // The conversation itself lives in the database (chatbot_logs), so
    // reloading or navigating to another page doesn't lose it: the widget
    // re-fetches recent history the first time it's shown. Whether the
    // window was open is remembered per browser tab via sessionStorage.
    const OPEN_KEY = 'chatbotOpen';
    let historyLoaded = false;
    let sending = false;

    // ---------------------------------------------------------------
    // Small DOM helpers (textContent everywhere - never innerHTML)
    // ---------------------------------------------------------------

    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined && text !== null && text !== '') node.textContent = text;
        return node;
    }

    function icon(name) {
        const i = document.createElement('i');
        i.className = 'bi bi-' + name;
        return i;
    }

    // ---------------------------------------------------------------
    // Block renderers
    // ---------------------------------------------------------------

    function renderText(block) {
        const p = el('div', 'chatbot-text');
        // Server answers keep their line breaks; pre-line honours them
        // without us having to build markup out of the text.
        p.textContent = block.text || '';
        return p;
    }

    function renderBooks(block) {
        const wrap = el('div', 'chatbot-books');

        if (block.heading) wrap.appendChild(el('div', 'chatbot-block-heading', block.heading));

        (block.items || []).forEach(function (book) {
            const card = el('div', 'chatbot-book-card');

            const head = el('div', 'chatbot-book-head');
            const title = book.url ? el('a', 'chatbot-book-title', book.title) : el('span', 'chatbot-book-title', book.title);
            if (book.url) {
                title.href = book.url;
                title.target = '_top';
            }
            head.appendChild(title);
            card.appendChild(head);

            if (book.author) card.appendChild(el('div', 'chatbot-book-author', book.author));
            if (book.reason) card.appendChild(el('div', 'chatbot-book-reason', book.reason));

            const meta = el('div', 'chatbot-book-meta');

            if (book.genre) meta.appendChild(el('span', 'chatbot-tag', book.genre));

            if (book.in_catalogue) {
                const available = Number(book.available) || 0;
                const copies = Number(book.copies) || 0;
                const badge = el(
                    'span',
                    'chatbot-badge ' + (available > 0 ? 'is-success' : 'is-warning'),
                    available > 0 ? available + ' of ' + copies + ' on the shelf' : 'All ' + copies + ' copies out'
                );
                meta.appendChild(badge);
            } else {
                meta.appendChild(el('span', 'chatbot-badge is-muted', 'Not in our catalogue'));
            }

            card.appendChild(meta);
            wrap.appendChild(card);
        });

        return wrap;
    }

    function renderList(block) {
        const wrap = el('div', 'chatbot-list');

        if (block.heading) wrap.appendChild(el('div', 'chatbot-block-heading', block.heading));

        (block.items || []).forEach(function (item) {
            const row = el('div', 'chatbot-row');

            const main = el('div', 'chatbot-row-main');
            main.appendChild(el('div', 'chatbot-row-title', item.title));
            if (item.meta) main.appendChild(el('div', 'chatbot-row-meta', item.meta));
            row.appendChild(main);

            if (item.badge) {
                row.appendChild(el('span', 'chatbot-badge is-' + (item.tone || 'secondary'), item.badge));
            }

            wrap.appendChild(row);
        });

        return wrap;
    }

    function renderStat(block) {
        const card = el('div', 'chatbot-stat is-' + (block.tone || 'primary'));
        card.appendChild(el('div', 'chatbot-stat-label', block.label));
        card.appendChild(el('div', 'chatbot-stat-value', block.value));
        if (block.caption) card.appendChild(el('div', 'chatbot-stat-caption', block.caption));
        return card;
    }

    function renderActions(block) {
        const wrap = el('div', 'chatbot-actions');

        (block.items || []).forEach(function (action) {
            const a = el('a', 'chatbot-action is-' + (action.style || 'secondary'), action.label);
            a.href = action.url;
            // The widget lives inside every page, so navigate the whole tab.
            a.target = '_top';
            wrap.appendChild(a);
        });

        return wrap;
    }

    const RENDERERS = {
        text: renderText,
        books: renderBooks,
        list: renderList,
        stat: renderStat,
        actions: renderActions,
    };

    // ---------------------------------------------------------------
    // Messages
    // ---------------------------------------------------------------

    function appendUserMessage(text) {
        const row = el('div', 'chatbot-msg is-user');
        row.appendChild(el('div', 'chatbot-bubble', text));
        messages.appendChild(row);
        scrollToBottom();
    }

    function appendBotMessage(blocks, fallbackText) {
        const row = el('div', 'chatbot-msg is-bot');

        const avatar = el('div', 'chatbot-avatar');
        avatar.appendChild(icon('robot'));
        row.appendChild(avatar);

        const bubble = el('div', 'chatbot-bubble');

        const list = Array.isArray(blocks) && blocks.length
            ? blocks
            : [{ type: 'text', text: fallbackText || '' }];

        list.forEach(function (block) {
            // An unknown block type from a newer server still shows its text
            // rather than silently rendering nothing.
            const renderer = RENDERERS[block.type] || renderText;
            bubble.appendChild(renderer(block));
        });

        row.appendChild(bubble);
        messages.appendChild(row);
        scrollToBottom();
    }

    function scrollToBottom() {
        messages.scrollTop = messages.scrollHeight;
    }

    // A "typing" bubble while we wait. LLM answers take a few seconds, and
    // without any feedback the widget looked frozen - which is what made
    // people click Send repeatedly and post the same question three times.
    function showTyping() {
        const row = el('div', 'chatbot-msg is-bot');
        row.id = 'chatbotTyping';

        const avatar = el('div', 'chatbot-avatar');
        avatar.appendChild(icon('robot'));
        row.appendChild(avatar);

        const bubble = el('div', 'chatbot-bubble');
        const dots = el('span', 'chatbot-typing');
        dots.appendChild(el('span'));
        dots.appendChild(el('span'));
        dots.appendChild(el('span'));
        bubble.appendChild(dots);

        row.appendChild(bubble);
        messages.appendChild(row);
        scrollToBottom();
    }

    function hideTyping() {
        const node = document.getElementById('chatbotTyping');
        if (node) node.remove();
    }

    function showSuggestions(show) {
        suggestions.style.display = show ? '' : 'none';
    }

    // ---------------------------------------------------------------
    // History + open/close
    // ---------------------------------------------------------------

    async function loadHistory() {
        if (historyLoaded) return;
        historyLoaded = true;

        try {
            const res = await fetch('{{ route('chatbot.history') }}', { headers: { 'Accept': 'application/json' } });
            const exchanges = await res.json();

            if (!Array.isArray(exchanges) || exchanges.length === 0) {
                appendBotMessage(null, 'Hi! Ask me about your due dates, fines, reservations or membership - or for a book recommendation.');
                showSuggestions(true);
                return;
            }

            exchanges.forEach(function (x) {
                appendUserMessage(x.message);
                appendBotMessage(x.blocks, x.response);
            });
            showSuggestions(false);
        } catch (err) {
            historyLoaded = false; // allow a retry on next open
            appendBotMessage(null, 'Hi! Ask me about your due dates, fines, reservations or membership - or for a book recommendation.');
        }
    }

    function openChat() {
        win.classList.add('open');
        sessionStorage.setItem(OPEN_KEY, '1');
        loadHistory();
        input.focus();
    }

    function closeChat() {
        win.classList.remove('open');
        sessionStorage.setItem(OPEN_KEY, '0');
    }

    toggleBtn.addEventListener('click', () => win.classList.contains('open') ? closeChat() : openChat());
    closeBtn.addEventListener('click', closeChat);

    // Restore the previous state after a reload/navigation.
    if (sessionStorage.getItem(OPEN_KEY) === '1') {
        openChat();
    }

    // ---------------------------------------------------------------
    // Sending
    // ---------------------------------------------------------------

    async function send(message) {
        if (sending || !message) return;

        appendUserMessage(message);
        showSuggestions(false);

        sending = true;
        sendBtn.disabled = true;
        showTyping();

        try {
            const response = await fetch('{{ route('chatbot.ask') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ message: message }),
            });

            const data = await response.json();
            hideTyping();

            // A validation error (422) has no `response` field - show what
            // the server actually complained about instead of a blank reply.
            const text = data.response
                ?? (data.errors && data.errors.message ? data.errors.message[0] : null)
                ?? 'Sorry, something went wrong.';

            appendBotMessage(data.blocks, text);
        } catch (err) {
            hideTyping();
            appendBotMessage(null, 'Sorry, I could not reach the server. Please try again.');
        } finally {
            sending = false;
            sendBtn.disabled = false;
            input.focus();
        }
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        const message = input.value.trim();
        input.value = '';
        send(message);
    });

    suggestions.addEventListener('click', function (e) {
        const chip = e.target.closest('.chatbot-chip');
        if (chip) send(chip.textContent.trim());
    });
})();
</script>
@endpush
