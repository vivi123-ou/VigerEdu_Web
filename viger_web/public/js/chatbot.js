/* Chatbot AI: mở/đóng cửa sổ chat và xử lý tin nhắn */
(function () {
    var root = document.getElementById('chatbot');
    if (!root) return;

    var toggle = document.getElementById('chatbot-toggle');
    var chatWindow = document.getElementById('chatbot-window');
    var closeBtn = document.getElementById('chatbot-close');
    var form = document.getElementById('chatbot-form');
    var input = document.getElementById('chatbot-input');
    var messages = document.getElementById('chatbot-messages');
    var suggestions = document.getElementById('chatbot-suggestions');
    var pinned = document.getElementById('chatbot-pinned');
    var liveBtn = document.getElementById('chatbot-live');

    // Chữ giao diện + câu trả lời theo ngôn ngữ đang chọn (từ resources/lang/*/chatbot.php)
    var t = {};
    try { t = JSON.parse(root.dataset.i18n || '{}'); } catch (e) {}

    function openChat() {
        chatWindow.hidden = false;
        root.classList.add('is-open');
        toggle.setAttribute('aria-expanded', 'true');
        toggle.setAttribute('aria-label', t.close_bot);
        input.focus();
        if (typeof pollAgent === 'function') pollAgent();
    }

    function closeChat() {
        chatWindow.hidden = true;
        root.classList.remove('is-open');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', t.open);
        toggle.focus();
    }

    toggle.addEventListener('click', function () {
        chatWindow.hidden ? openChat() : closeChat();
    });
    closeBtn.addEventListener('click', closeChat);
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !chatWindow.hidden) closeChat();
    });

    /* Phóng to / thu nhỏ và kéo giãn khung chat */
    var expandBtn = document.getElementById('chatbot-expand');
    var resizeHandle = document.getElementById('chatbot-resize');

    function clearCustomSize() {
        chatWindow.style.width = '';
        chatWindow.style.height = '';
    }

    function setExpanded(on) {
        clearCustomSize();
        chatWindow.classList.toggle('is-expanded', on);
        if (expandBtn) {
            var label = on ? t.collapse : t.expand;
            expandBtn.setAttribute('aria-pressed', on ? 'true' : 'false');
            expandBtn.setAttribute('aria-label', label);
            expandBtn.title = label;
        }
        messages.scrollTop = messages.scrollHeight;
    }

    if (expandBtn) {
        expandBtn.addEventListener('click', function () {
            setExpanded(!chatWindow.classList.contains('is-expanded'));
        });
    }

    if (resizeHandle) {
        resizeHandle.addEventListener('pointerdown', function (e) {
            e.preventDefault();
            var rect = chatWindow.getBoundingClientRect();
            var startX = e.clientX, startY = e.clientY;
            var startW = rect.width, startH = rect.height;
            // Chừa lề theo vị trí thật của khung (điện thoại lề nhỏ hơn máy tính)
            var gap = window.innerWidth - rect.right;
            var maxW = window.innerWidth - gap * 2;
            var maxH = rect.bottom - 16;
            var minW = Math.min(320, maxW), minH = Math.min(380, maxH);

            chatWindow.classList.remove('is-expanded');
            chatWindow.classList.add('is-resizing');
            resizeHandle.setPointerCapture(e.pointerId);

            function move(ev) {
                // Khung neo góc phải dưới: kéo sang trái / lên trên thì to ra
                var w = Math.min(maxW, Math.max(minW, startW + (startX - ev.clientX)));
                var h = Math.min(maxH, Math.max(minH, startH + (startY - ev.clientY)));
                chatWindow.style.width = w + 'px';
                chatWindow.style.height = h + 'px';
            }
            function up() {
                chatWindow.classList.remove('is-resizing');
                resizeHandle.removeEventListener('pointermove', move);
                resizeHandle.removeEventListener('pointerup', up);
                resizeHandle.removeEventListener('pointercancel', up);
                if (expandBtn) {
                    expandBtn.setAttribute('aria-pressed', 'false');
                    expandBtn.setAttribute('aria-label', t.expand);
                    expandBtn.title = t.expand;
                }
            }
            resizeHandle.addEventListener('pointermove', move);
            resizeHandle.addEventListener('pointerup', up);
            resizeHandle.addEventListener('pointercancel', up);
        });

        // Nhấp đúp vào góc kéo: về kích thước mặc định
        resizeHandle.addEventListener('dblclick', function () { setExpanded(false); });
    }

    function addMessage(text, from, allowHtml) {
        var el = document.createElement('div');
        el.className = 'chatbot-msg chatbot-msg-' + from;
        if (allowHtml) el.innerHTML = text;
        else el.textContent = text;
        messages.appendChild(el);
        messages.scrollTop = messages.scrollHeight;
        return el;
    }

    function showTyping() {
        return addMessage('<span class="chatbot-typing"><span></span><span></span><span></span></span>', 'bot', true);
    }

    /*
     * Câu trả lời soạn sẵn theo từ khoá: dùng khi chưa cấu hình dịch vụ chatbot (CHATBOT_API_URL),
     * khi dịch vụ lỗi, hoặc ở trang tiếng Anh.
     */
    function getLocalReply(text) {
        var q = text.toLowerCase();
        var r = t.replies || {};
        if (/chi phí|học phí|tiền|giá|cost|fee|tuition|price|money/.test(q)) return r.cost;
        if (/điều kiện|yêu cầu|hồ sơ|tiếng đức|ielts|requirement|admission|condition|document|german/.test(q)) return r.requirements;
        if (/quy trình|các bước|tư vấn|process|step|consult/.test(q)) return r.process;
        if (/liên hệ|hotline|email|gặp|tư vấn viên|contact|phone|call/.test(q)) return r.contact;
        if (/chương trình|ngành|khoá học|khóa học|program|course|major/.test(q)) return r.programs;
        if (/^(xin )?chào|^hi|^hello|^hey/.test(q)) return r.greeting;
        return r.fallback;
    }

    // Dịch vụ chatbot (viger_chatbot) trả chữ thường có **đậm**, xuống dòng và link -> đổi sang HTML an toàn
    function formatBotText(text) {
        var html = String(text)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        html = html.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
        html = html.replace(/(https?:\/\/[^\s<)]+)/g, '<a href="$1" target="_blank" rel="noopener nofollow">$1</a>');
        return html.replace(/\n/g, '<br>');
    }

    /*
     * Hiệu ứng "đang gõ" kiểu ChatGPT: câu trả lời (đã định dạng HTML) hiện dần từng cụm chữ,
     * có con trỏ nhấp nháy. Giữ nguyên thẻ <strong>, <a>, <br>: chỉ làm hiện dần các đoạn chữ bên trong.
     * Câu dài cũng xong trong khoảng 2,5 giây. Người dùng bật "giảm chuyển động" thì hiện ngay.
     */
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function typeOut(el, onDone) {
        var walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, null);
        var nodes = [];
        var total = 0;
        while (walker.nextNode()) {
            nodes.push({ node: walker.currentNode, text: walker.currentNode.nodeValue });
            total += walker.currentNode.nodeValue.length;
        }
        if (reduceMotion || total === 0) { onDone(); return; }

        nodes.forEach(function (n) { n.node.nodeValue = ''; });
        var cursor = document.createElement('span');
        cursor.className = 'chatbot-cursor';
        cursor.setAttribute('aria-hidden', 'true');
        el.appendChild(cursor);
        el.setAttribute('aria-busy', 'true');

        var TICK = 20;
        var step = Math.max(2, Math.ceil(total / (2500 / TICK)));
        var i = 0;
        var pos = 0;

        (function tick() {
            var left = step;
            while (left > 0 && i < nodes.length) {
                var n = nodes[i];
                var take = Math.min(left, n.text.length - pos);
                pos += take;
                left -= take;
                n.node.nodeValue = n.text.slice(0, pos);
                if (pos >= n.text.length) { i++; pos = 0; }
            }
            var nearBottom = messages.scrollHeight - messages.scrollTop - messages.clientHeight < 80;
            if (nearBottom) messages.scrollTop = messages.scrollHeight;

            if (i < nodes.length) {
                setTimeout(tick, TICK);
            } else {
                cursor.remove();
                el.removeAttribute('aria-busy');
                messages.scrollTop = messages.scrollHeight;
                onDone();
            }
        })();
    }

    function renderSuggestions(list) {
        suggestions.innerHTML = '';
        // Bỏ nút trùng với nút cố định "Tư vấn trực tiếp" (đã luôn hiện bên dưới)
        var liveText = liveBtn ? liveBtn.textContent.trim().toLowerCase() : '';
        (list || []).filter(function (label) {
            return String(label).trim().toLowerCase() !== liveText;
        }).slice(0, 4).forEach(function (label) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'chatbot-chip';
            b.textContent = label;
            suggestions.appendChild(b);
        });
    }

    var endpoint = root.dataset.endpoint || '';
    var SESSION_KEY = 'viger_chatbot_session';
    var sessionCode = null;
    try { sessionCode = sessionStorage.getItem(SESSION_KEY); } catch (e) {}
    var busy = false;

    function askServer(text) {
        var ctrl = window.AbortController ? new AbortController() : null;
        var timer = ctrl ? setTimeout(function () { ctrl.abort(); }, 15000) : null;
        return fetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ message: text, session_code: sessionCode }),
            signal: ctrl ? ctrl.signal : undefined
        }).then(function (res) {
            if (timer) clearTimeout(timer);
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.json();
        }).then(function (data) {
            if (data.session_code) {
                sessionCode = data.session_code;
                try { sessionStorage.setItem(SESSION_KEY, sessionCode); } catch (e) {}
            }
            return data;
        });
    }

    /*
     * Tư vấn viên trên CRM tiếp quản: khi khung chat đang mở, cứ 4 giây hỏi chatbot (GET /chat/updates)
     * xem có tin tư vấn viên mới không. Đang do tư vấn viên trả lời thì bot im lặng, không hiện "đang gõ".
     */
    var AGENT_KEY = 'viger_chatbot_agent_last';
    var agentMode = false;
    var agentName = null;
    var lastAgentId = 0;
    try { lastAgentId = parseInt(sessionStorage.getItem(AGENT_KEY), 10) || 0; } catch (e) {}

    function addAgentMessage(m, name) {
        var el = addMessage(formatBotText(m.text), 'agent', true);
        var label = document.createElement('span');
        label.className = 'chatbot-agent-name';
        label.textContent = name ? (t.agent || '') + ' ' + name : (t.agent || '');
        el.insertBefore(label, el.firstChild);
    }

    function setAgentMode(on, name) {
        if (on && (!agentMode || name !== agentName)) {
            addMessage(String(t.agent_joined || '').replace(':name', name || ''), 'notice');
        } else if (!on && agentMode) {
            addMessage(t.agent_left || '', 'notice');
        }
        agentMode = on;
        agentName = name;
        // Đã có tư vấn viên thì ẩn nút "Tư vấn trực tiếp"
        if (pinned) pinned.hidden = on;
    }

    function applyUpdates(data) {
        if (!data) return;
        setAgentMode(data.mode === 'agent', data.agent);
        (data.messages || []).forEach(function (m) {
            if (m.id <= lastAgentId) return;
            lastAgentId = m.id;
            addAgentMessage(m, data.agent);
        });
        // Chờ tư vấn viên quá lâu: bot xin số điện thoại để gọi lại
        (data.bot || []).forEach(function (text) { addMessage(formatBotText(text), 'bot', true); });
        try { sessionStorage.setItem(AGENT_KEY, String(lastAgentId)); } catch (e) {}
    }

    function pollAgent() {
        if (!endpoint || !sessionCode || chatWindow.hidden || document.hidden) return;
        fetch(endpoint + '/updates?session_code=' + encodeURIComponent(sessionCode) + '&after_id=' + lastAgentId, {
            headers: { 'Accept': 'application/json' }
        }).then(function (res) { return res.ok ? res.json() : null; })
          .then(applyUpdates)
          .catch(function () {});
    }
    setInterval(pollAgent, 4000);

    function send(text) {
        text = text.trim().slice(0, 1000);
        if (!text || busy) return;
        busy = true;

        addMessage(text, 'user');
        suggestions.innerHTML = '';
        input.value = '';
        var typing = showTyping();

        function done(html, chips) {
            typing.remove();
            typeOut(addMessage(html, 'bot', true), function () {
                renderSuggestions(chips);
                busy = false;
            });
        }

        if (!endpoint) {
            setTimeout(function () { done(getLocalReply(text)); }, 700);
            return;
        }
        askServer(text).then(function (data) {
            if (data.mode === 'agent') {
                // Tư vấn viên đang trả lời: không có câu của bot, tin tư vấn viên đến qua pollAgent
                typing.remove();
                setAgentMode(true, data.agent);
                busy = false;
                pollAgent();
                return;
            }
            setAgentMode(false, null);
            done(formatBotText(data.reply || ''), data.suggestions);
        }).catch(function () {
            done(getLocalReply(text));
        });
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        send(input.value);
    });

    if (liveBtn) {
        liveBtn.addEventListener('click', function () { send(liveBtn.textContent); });
    }

    suggestions.addEventListener('click', function (e) {
        if (e.target.classList.contains('chatbot-chip')) {
            send(e.target.textContent);
        }
    });
})();
