{{--
    Khách đang chờ tư vấn viên trên chatbot website: hỏi ~10 giây một lần (GET /chats/waiting).
    Có khách mới chờ => ô báo nổi góc phải dưới + tiếng "ting" + số trên tab trình duyệt.
    Chỉ hiện với người có quyền trả lời khách (chats.reply).
--}}
@if (auth()->user()?->crmCan('chats.reply'))
    <div class="chat-waiting" id="chatWaiting" hidden role="status" aria-live="polite">
        <div class="chat-waiting-head">
            <b>Khách đang chờ tư vấn viên <span data-waiting-count></span></b>
            <button type="button" class="chat-waiting-close" aria-label="Ẩn" data-waiting-close>&times;</button>
        </div>
        <div data-waiting-list></div>
    </div>
    <style>
        .chat-waiting { position: fixed; right: 20px; bottom: 20px; z-index: 60; width: 340px; max-width: calc(100vw - 40px);
            background: #fff; border: 1px solid #fecaca; border-left: 4px solid #c8102e; border-radius: 12px;
            box-shadow: 0 12px 32px rgba(15, 23, 42, .18); padding: 12px 14px; }
        .chat-waiting-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; }
        .chat-waiting-close { border: 0; background: none; font-size: 20px; line-height: 1; cursor: pointer; color: #64748b; }
        .chat-waiting a { display: block; padding: 8px 0; border-top: 1px solid #f1f5f9; color: inherit; text-decoration: none; }
        .chat-waiting a:hover b { color: #c8102e; }
        .chat-waiting small { display: block; color: #64748b; }
    </style>
    <script>
        (function () {
            var box = document.getElementById('chatWaiting');
            var list = box.querySelector('[data-waiting-list]');
            var seen = {};          // phiên đã báo "ting"
            var dismissed = {};     // phiên người dùng bấm ẩn
            var baseTitle = document.title;
            var first = true;

            function ting() {
                try {
                    var ctx = new (window.AudioContext || window.webkitAudioContext)();
                    [880, 1320].forEach(function (f, i) {
                        var o = ctx.createOscillator(), g = ctx.createGain();
                        o.frequency.value = f;
                        g.gain.setValueAtTime(0.0001, ctx.currentTime + i * 0.15);
                        g.gain.exponentialRampToValueAtTime(0.2, ctx.currentTime + i * 0.15 + 0.02);
                        g.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + i * 0.15 + 0.3);
                        o.connect(g).connect(ctx.destination);
                        o.start(ctx.currentTime + i * 0.15);
                        o.stop(ctx.currentTime + i * 0.15 + 0.32);
                    });
                } catch (e) {}
            }

            function render(data) {
                var items = data.items.filter(function (s) { return !dismissed[s.id]; });
                document.title = data.count ? '(' + data.count + ') ' + baseTitle : baseTitle;
                list.innerHTML = '';
                items.forEach(function (s) {
                    var a = document.createElement('a');
                    a.href = s.url;
                    var b = document.createElement('b'); b.textContent = s.who;
                    var q = document.createElement('small'); q.textContent = s.question ? '“' + s.question + '”' : '';
                    var w = document.createElement('small'); w.textContent = 'Đã chờ ' + s.waited;
                    a.appendChild(b); a.appendChild(q); a.appendChild(w);
                    list.appendChild(a);
                });
                box.querySelector('[data-waiting-count]').textContent = items.length > 1 ? '(' + items.length + ')' : '';
                box.hidden = items.length === 0;

                var fresh = data.items.some(function (s) { return !seen[s.id]; });
                data.items.forEach(function (s) { seen[s.id] = true; });
                if (fresh && !first) ting();
                first = false;
            }

            function poll() {
                fetch(@json(route('crm.chats.waiting')), { headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.ok ? r.json() : null; })
                    .then(function (d) { if (d) render(d); })
                    .catch(function () {});
            }

            box.querySelector('[data-waiting-close]').addEventListener('click', function () {
                Object.keys(seen).forEach(function (id) { dismissed[id] = true; });
                box.hidden = true;
            });
            poll();
            setInterval(poll, 10000);
        })();
    </script>
@endif
