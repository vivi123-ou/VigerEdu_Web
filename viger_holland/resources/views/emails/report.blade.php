{{--
    Email báo cáo kết quả (Thầy yêu cầu 03/12/2026): nội dung báo cáo ngay trong email, không có link mở báo cáo, không họ tên.
    Kiểu bảng + style nội tuyến để hiện đúng trong Gmail / Outlook. Các phần theo bật/tắt và tiêu đề ở admin "Báo cáo khách".
    Biến: $report (CustomerReport), $links (đọc thêm), $sections (phần đang hiện, theo khóa).
--}}
@php
    $brand = setting('brand_title', setting('site_name', 'VIGER EDU'));
    $zalo = (string) setting('zalo');
    $zaloUrl = $zalo === '' ? null : (str_starts_with($zalo, 'http') ? $zalo : 'https://zalo.me/'.preg_replace('/\D/', '', $zalo));
    $h = 'margin:22px 0 8px;font:700 17px Georgia,serif;color:#12263f;border-bottom:2px solid #12263f;padding-bottom:6px';
@endphp
<!doctype html>
<html lang="vi">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $brand }}</title></head>
<body style="margin:0;padding:0;background:#f5f3ee;font-family:Arial,Helvetica,sans-serif;color:#12263f">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f3ee;padding:24px 10px">
<tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border:1px solid #e3e7ec;border-radius:8px">
    <tr><td style="padding:18px 26px;border-bottom:3px solid #c1121f">
        <img src="{{ media_url(setting('logo_path', 'img/logo.png')) }}" alt="" width="40" height="40" style="vertical-align:middle;margin-right:10px">
        <span style="font:700 19px Georgia,serif;color:#12263f;vertical-align:middle">{{ $brand }}</span>
    </td></tr>
    <tr><td style="padding:24px 26px 8px">
        <p style="margin:0 0 12px;font-size:15px;line-height:1.6">{{ setting('report_email_intro', 'Chào bạn, cảm ơn bạn đã làm trắc nghiệm Holland cùng VIGER EDU. Đây là kết quả của bạn:') }}</p>

        <div style="text-align:center;margin:18px 0 6px">
            <div style="font:700 12px Arial,sans-serif;letter-spacing:3px;color:#c1121f;text-transform:uppercase">{{ setting('report_kicker', 'Báo cáo kết quả trắc nghiệm') }}</div>
            <div style="font:700 46px/1.1 Georgia,serif;color:#c1121f;margin:6px 0">{{ $report['code'] }}</div>
            <div style="font:700 17px Georgia,serif;color:#12263f">{{ implode(' và ', $report['names']) }}</div>
            @if ($report['completed_at'])
                <div style="font-size:12.5px;color:#64748b;margin-top:4px">Làm bài ngày {{ $report['completed_at']->timezone(config('app.timezone'))->format('d/m/Y') }}</div>
            @endif
        </div>

        @if ($sections->has('groups'))
            <h2 style="{{ $h }}">{{ $sections['groups']['title'] }}</h2>
            @foreach ($report['explain'] as $item)
                <p style="margin:8px 0 2px;font-weight:700;font-size:14.5px">{{ $item['heading'] }}</p>
                @if (filled($item['text']))<p style="margin:0;font-size:14px;line-height:1.6;color:#44546a">{{ $item['text'] }}</p>@endif
            @endforeach
            @if ($report['third'])
                <p style="margin:8px 0 2px;font-weight:700;font-size:14.5px">{{ $report['third']['heading'] }}</p>
                @if (filled($report['third']['text']))<p style="margin:0;font-size:14px;line-height:1.6;color:#44546a">{{ $report['third']['text'] }}</p>@endif
            @endif
            @if (filled($report['combine']))
                <div style="margin-top:12px;background:#f8f3e8;border:1px solid #b5892e;border-radius:6px;padding:12px 14px;font-size:14px;line-height:1.6">
                    <b>{{ setting('report_combine_heading', 'Khi hai nhóm kết hợp') }}:</b> {{ $report['combine'] }}
                </div>
            @endif
        @endif

        @if ($sections->has('scale'))
            <h2 style="{{ $h }}">{{ $sections['scale']['title'] }}</h2>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:13.5px">
                @foreach ($report['scale'] as $row)
                    <tr>
                        <td style="padding:5px 0;width:52%;{{ $row['top'] ? 'font-weight:700;' : '' }}"><span style="display:inline-block;width:20px;height:20px;line-height:20px;border-radius:10px;background:{{ $row['color'] }};color:#fff;text-align:center;font-size:11px;font-weight:700;margin-right:6px">{{ $row['code'] }}</span>{{ $row['name'] }}</td>
                        <td style="padding:5px 0;text-align:right;color:{{ $row['top'] ? '#c1121f' : '#44546a' }};{{ $row['top'] ? 'font-weight:700' : '' }}">{{ $row['band'] }}</td>
                    </tr>
                @endforeach
            </table>
        @endif

        @if ($sections->has('majors') && $report['majors'])
            <h2 style="{{ $h }}">{{ $sections['majors']['title'] }}</h2>
            @if (filled(setting('report_majors_note')))
                <p style="margin:6px 0 10px;padding:10px 12px;background:#f8f3e8;border-left:3px solid #b5892e;font-size:13px;line-height:1.6;color:#44546a">{{ setting('report_majors_note') }}</p>
            @endif
            @foreach ($report['majors'] as $major)
                <div style="border-left:4px solid {{ $major['level'] === 1 ? '#c1121f' : '#12263f' }};padding:6px 0 6px 12px;margin:10px 0">
                    <div style="font:700 15px Georgia,serif">{{ $major['name_vi'] }}
                        <span style="font:400 12.5px Arial,sans-serif;color:#64748b">{{ collect([$major['name_de'], $major['routes']])->filter()->implode(', ') }}</span>
                        <span style="font:700 11.5px Arial,sans-serif;color:#c1121f">({{ $major['label'] }})</span></div>
                    <div style="font-size:13px;color:#44546a;line-height:1.55">{{ $major['why'] }}</div>
                    @if ($major['jobs'] ?? [])
                        <div style="font-size:13px;color:#12263f;line-height:1.55">{{ setting('report_jobs_label', 'Nghề tham khảo') }}:</div>
                        <ul style="margin:2px 0 4px;padding-left:18px;font-size:13px;color:#12263f;line-height:1.55">
                            @foreach ($major['jobs'] as $job)
                                <li><b>{{ $job['name'] }}</b>@if ($job['tasks'])<span style="color:#44546a">: {{ $job['tasks'] }}</span>@endif</li>
                            @endforeach
                        </ul>
                    @endif
                    @if ($major['schools'] ?? [])
                        <div style="font-size:13px;color:#12263f;line-height:1.55">{{ setting('report_schools_label', 'Vài trường tham khảo') }}: {{ implode(', ', $major['schools']) }}</div>
                    @endif
                </div>
            @endforeach
        @endif

        @if ($sections->has('schools') && ($report['schools'] ?? []))
            <h2 style="{{ $h }}">{{ $sections['schools']['title'] }}</h2>
            @if (filled(setting('report_schools_note')))
                <p style="margin:6px 0 10px;padding:10px 12px;background:#f8f3e8;border-left:3px solid #b5892e;font-size:13px;line-height:1.6;color:#44546a">{{ setting('report_schools_note') }}</p>
            @endif
            @foreach ($report['schools'] as $school)
                <div style="border-left:4px solid #12263f;padding:6px 0 6px 12px;margin:10px 0">
                    <div style="font:700 15px Georgia,serif">{{ $school['name'] }}
                        @if ($school['city'])<span style="font:400 12.5px Arial,sans-serif;color:#64748b">{{ $school['city'] }}</span>@endif</div>
                    <div style="font-size:13px;color:#12263f;line-height:1.55">{{ setting('report_schools_majors_label', 'Ngành phù hợp') }}: {{ implode(', ', $school['majors']) }}</div>
                    @if ($school['url'])
                        <div style="font-size:13px;line-height:1.55"><a href="{{ $school['url'] }}" style="color:#c1121f;font-weight:600">{{ setting('report_schools_link_label', 'Trang chính thức') }}</a></div>
                    @endif
                </div>
            @endforeach
        @endif

        @if ($sections->has('reads') && $links)
            <h2 style="{{ $h }}">{{ $sections['reads']['title'] }}</h2>
            <ul style="margin:6px 0;padding-left:18px;font-size:14px;line-height:1.7">
                @foreach ($links as $link)
                    <li><a href="{{ $link['url'] }}" style="color:#c1121f;font-weight:600">{{ $link['title'] }}</a></li>
                @endforeach
            </ul>
        @endif

        @if ($sections->has('next'))
            <div style="margin:22px 0 10px;background:#12263f;color:#ffffff;border-radius:6px;padding:16px 18px">
                @if (filled(setting('report_next_title')))<div style="font:700 16px Georgia,serif;margin-bottom:6px">{{ setting('report_next_title') }}</div>@endif
                @if (filled(setting('report_next_text')))<div style="font-size:13.5px;line-height:1.6;opacity:.92">{{ setting('report_next_text') }}</div>@endif
                <div style="margin-top:12px">
                    @if ($zaloUrl)<a href="{{ $zaloUrl }}" style="display:inline-block;background:#c1121f;color:#fff;text-decoration:none;font-weight:700;padding:10px 16px;border-radius:4px;margin:0 6px 6px 0">{{ setting('report_zalo_button', 'Nhắn Zalo để trao đổi thêm') }}</a>@endif
                    @if (filled(setting('hotline')))<span style="display:inline-block;padding:10px 0;font-weight:700">Hotline: {{ setting('hotline') }}</span>@endif
                </div>
            </div>
        @endif

        @foreach (\App\Modules\Assessment\Support\ReportLayout::noteParagraphs() as $paragraph)
            <p style="margin:{{ $loop->first ? '14px' : '6px' }} 0 0;font-size:12.5px;color:#64748b;font-style:italic">{{ $paragraph }}</p>
        @endforeach
    </td></tr>
    <tr><td style="padding:14px 26px 20px;border-top:1px solid #e3e7ec;font-size:12px;line-height:1.6;color:#7b8a9a">
        {{ $brand }}@if (filled(setting('hotline'))) · Hotline / Zalo {{ setting('hotline') }}@endif @if (filled(setting('email'))) · {{ setting('email') }}@endif
        @if (filled(setting('address')))<br>{{ setting('address') }}@endif
        <br>{{ setting('report_email_outro', 'Bạn nhận email này vì đã bấm "Gửi báo cáo vào email" trên trang trắc nghiệm Holland của VIGER EDU.') }}
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
