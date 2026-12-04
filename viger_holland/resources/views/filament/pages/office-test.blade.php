{{-- Làm bài tại văn phòng (Thầy yêu cầu 04/12/2026): một nút mở bài ở thẻ mới + các lượt đã mở hôm nay (không có họ tên, liên lạc). --}}
<x-filament-panels::page>
    <link rel="stylesheet" href="{{ asset('css/admin-holland.css') }}">
    <div class="hz">
        <x-filament::section>
            <form method="post" action="{{ route('admin.office-test.start') }}" target="_blank" class="hz-row">
                @csrf
                <div class="hz-grow">
                    <p style="margin:0 0 4px;font-weight:600">Khách đến văn phòng làm bài trên máy của trung tâm</p>
                    <p style="margin:0;font-size:14px;opacity:.8">Bài mở ở thẻ mới: không giới hạn số lần, không cần mã gửi về email. Khách điền thông tin xong là báo cáo hiện ngay. Kết quả gửi sang CRM với nhãn "Test".</p>
                </div>
                <x-filament::button type="submit" size="lg" icon="heroicon-o-play">Mở bài làm cho khách</x-filament::button>
            </form>
        </x-filament::section>

        @php($rows = $this->getTodaySessions())
        <x-filament::section heading="Lượt bạn mở hôm nay">
            @if ($rows === [])
                <p class="hz-msg" style="margin:0">Chưa có lượt nào hôm nay.</p>
            @else
                <table class="hz-table" style="width:100%;border-collapse:collapse;font-size:14px">
                    <thead><tr><th style="text-align:left;padding:6px 8px">Mở lúc</th><th style="text-align:left;padding:6px 8px">Mã Holland</th><th style="text-align:left;padding:6px 8px">Tình trạng</th></tr></thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr style="border-top:1px solid rgba(0,0,0,.08)">
                                <td style="padding:6px 8px">{{ $row['time'] }}</td>
                                <td style="padding:6px 8px"><b>{{ $row['code'] }}</b></td>
                                <td style="padding:6px 8px">{{ $row['status'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
