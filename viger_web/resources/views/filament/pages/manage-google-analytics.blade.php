<x-filament-panels::page>
    <x-filament::section heading="Trạng thái">
        <dl class="grid gap-3 text-sm" style="grid-template-columns:minmax(0,12rem) minmax(0,1fr)">
            <dt class="text-gray-500">Kết nối</dt>
            <dd>
                @if ($serviceAccount)
                    Tài khoản dịch vụ (file GA_CREDENTIALS)
                @elseif ($connected)
                    Tài khoản Google <b>{{ $connection['email'] ?? 'không rõ email' }}</b>, từ {{ \Illuminate\Support\Carbon::parse($connection['connected_at'] ?? now())->format('d/m/Y H:i') }}
                @else
                    <span class="text-danger-600">Chưa kết nối</span>
                @endif
            </dd>
            <dt class="text-gray-500">Thuộc tính</dt>
            <dd>{{ $envProperty ? $envProperty.' (đặt trong .env)' : ($connection['property_name'] ?? ($connection['property_id'] ?? 'Chưa chọn')) }}</dd>
            <dt class="text-gray-500">Dashboard</dt>
            <dd>
                @if ($configured)
                    <span class="text-success-600">Đang hiện số liệu</span>
                @else
                    Chưa hiện số liệu
                @endif
            </dd>
        </dl>
    </x-filament::section>

    @if ($connected && blank($envProperty))
        <form wire:submit="saveProperty">
            {{ $this->form }}
            <div class="mt-4">
                <x-filament::button type="submit">Lưu thuộc tính</x-filament::button>
            </div>
        </form>
        @unless ($propertiesReadable)
            <p class="text-sm text-gray-500">Không đọc được danh sách thuộc tính (cần bật "Google Analytics Admin API" trong Google Cloud), nên nhập mã thuộc tính tay ở trên.</p>
        @endunless
    @endif

    @if (! $hasClient)
        <x-filament::section heading="Cần cấu hình trước khi kết nối">
            <div class="text-sm space-y-2">
                <p>Máy chủ chưa có OAuth client của Google. Nhờ bộ phận kỹ thuật:</p>
                <ol class="list-decimal ps-5 space-y-1">
                    <li>Vào console.cloud.google.com, bật <b>Google Analytics Data API</b> và <b>Google Analytics Admin API</b>.</li>
                    <li>Tạo (hoặc dùng lại) OAuth client loại <b>Web application</b>, thêm Redirect URI: <code style="overflow-wrap:anywhere">{{ $redirectUri }}</code></li>
                    <li>Điền vào .env: <code>GA_OAUTH_CLIENT_ID</code> và <code>GA_OAUTH_CLIENT_SECRET</code> (hoặc để trống nếu đã có client của sao lưu Google Drive), rồi chạy <code>php artisan config:clear</code>.</li>
                </ol>
            </div>
        </x-filament::section>
    @elseif (! $connected && ! $serviceAccount)
        <x-filament::section heading="Cách kết nối">
            <ol class="list-decimal ps-5 space-y-1 text-sm">
                <li>Bấm <b>Kết nối bằng tài khoản Google</b> ở góc trên.</li>
                <li>Đăng nhập tài khoản Google đang quản lý Google Analytics của website, đồng ý quyền <b>xem dữ liệu Google Analytics</b>.</li>
                <li>Quay lại đây, chọn thuộc tính và bấm <b>Lưu thuộc tính</b>.</li>
            </ol>
            <p class="mt-3 text-xs text-gray-500">Nếu Google báo lỗi "redirect_uri_mismatch": thêm Redirect URI sau vào OAuth client: <code style="overflow-wrap:anywhere">{{ $redirectUri }}</code></p>
        </x-filament::section>
    @endif
</x-filament-panels::page>
