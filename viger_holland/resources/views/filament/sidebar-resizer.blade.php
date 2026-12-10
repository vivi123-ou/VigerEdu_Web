{{--
    Tay kéo cạnh phải thanh menu trái (máy tính, màn hình >= 1024px): kéo để đổi độ rộng, bấm đúp để về mặc định.
    Độ rộng lưu theo trình duyệt (localStorage), nên mỗi máy giữ cỡ riêng. Đặt ngoài thanh menu để Livewire không xóa mất.
--}}
@if ($part === 'head')
    <script>
        (function () {
            var w = parseInt(localStorage.getItem('hz-sidebar-width'), 10);
            if (w >= 200 && w <= 560) document.documentElement.style.setProperty('--sidebar-width', w + 'px');
        })();
    </script>
@else
    <style>
        .hz-sidebar-resizer{display:none}
        @media (min-width:1024px){
            .hz-sidebar-resizer{display:block;position:fixed;top:0;bottom:0;left:calc(var(--sidebar-width) - 4px);width:8px;z-index:31;cursor:col-resize;touch-action:none}
            .hz-sidebar-resizer::after{content:"";position:absolute;top:0;bottom:0;left:3px;width:2px;background:transparent;transition:background .15s}
            .hz-sidebar-resizer:hover::after,.hz-sidebar-resizer.is-dragging::after{background:var(--primary-500)}
            html.hz-resizing,html.hz-resizing *{cursor:col-resize!important;user-select:none!important}
            html.hz-resizing .fi-sidebar,html.hz-resizing .fi-main-ctn{transition:none!important}
        }
    </style>
    <div class="hz-sidebar-resizer" title="Kéo để đổi độ rộng menu · bấm đúp để về mặc định"
        x-data="{
            min: 200,
            max() { return Math.min(560, Math.round(window.innerWidth * 0.5)) },
            set(w) {
                w = Math.max(this.min, Math.min(this.max(), Math.round(w)));
                document.documentElement.style.setProperty('--sidebar-width', w + 'px');
                return w;
            },
            start(e) {
                e.preventDefault();
                const el = this.$el;
                el.setPointerCapture(e.pointerId);
                el.classList.add('is-dragging');
                document.documentElement.classList.add('hz-resizing');
                const move = (ev) => { this.width = this.set(ev.clientX) };
                const stop = () => {
                    el.removeEventListener('pointermove', move);
                    el.classList.remove('is-dragging');
                    document.documentElement.classList.remove('hz-resizing');
                    if (this.width) localStorage.setItem('hz-sidebar-width', this.width);
                };
                el.addEventListener('pointermove', move);
                el.addEventListener('pointerup', stop, { once: true });
                el.addEventListener('pointercancel', stop, { once: true });
            },
            reset() {
                localStorage.removeItem('hz-sidebar-width');
                document.documentElement.style.removeProperty('--sidebar-width');
            },
            width: null,
        }"
        x-show="$store.sidebar.isOpen"
        x-on:pointerdown="start($event)"
        x-on:dblclick="reset()"></div>
@endif
