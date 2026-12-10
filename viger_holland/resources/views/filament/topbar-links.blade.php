{{-- Thanh trên khu quản trị: mở bài làm cho khách tại văn phòng (người có quyền) hoặc xem trang khách, Website Viger (chỉ quản trị viên), CRM (khi đã cài địa chỉ), tên và vai trò. --}}
@php($user = auth()->user())
<div style="display:flex;align-items:center;gap:6px;margin-inline-end:8px">
    @if (\App\Support\AdminMenu::allows($user, 'office-test'))
        {{-- Làm bài tại văn phòng (gộp vào đây 09/12/2026): mở bài ở thẻ mới, báo cáo hiện ngay không cần mã email, CRM nhận nhãn "Test". --}}
        <form method="post" action="{{ route('admin.office-test.start') }}" target="_blank" style="margin:0">
            @csrf
            <x-filament::button type="submit" color="gray" size="sm" outlined icon="heroicon-o-play"
                tooltip="Cho khách đến văn phòng làm bài trên máy này: mở ở thẻ mới, xem báo cáo ngay không cần mã email, gửi sang CRM với nhãn Test.">
                Mở bài làm cho khách
            </x-filament::button>
        </form>
    @else
        <x-filament::button tag="a" :href="route('home')" target="_blank" rel="noopener" color="gray" size="sm" outlined icon="heroicon-o-arrow-top-right-on-square">
            Xem trang làm bài như khách
        </x-filament::button>
    @endif
    @if ($user?->isAdmin() && filled(setting('main_site_url')))
        <x-filament::link :href="setting('main_site_url')" target="_blank" rel="noopener" color="gray" icon="heroicon-o-globe-alt" style="padding:0 8px">Website Viger</x-filament::link>
    @endif
    @if (filled(setting('crm_url')))
        <x-filament::link :href="setting('crm_url')" target="_blank" rel="noopener" color="gray" icon="heroicon-o-link" style="padding:0 8px">CRM</x-filament::link>
    @endif
    @if ($user)
        <span style="display:flex;flex-direction:column;line-height:1.2;text-align:right;padding-inline-start:8px">
            <strong style="font-size:13px">{{ $user->name }}</strong>
            <small style="font-size:12px;color:#6b7280">{{ $user->roleLabel() }}</small>
        </span>
    @endif
</div>
