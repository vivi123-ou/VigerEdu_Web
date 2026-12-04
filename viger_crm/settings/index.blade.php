@extends('crm::layouts.app')

@section('title', 'Cấu hình CRM')

@section('content')
    <div class="page-head">
        <div>
            <h1>Cấu hình CRM</h1>
            <p class="muted">Các ngưỡng nhắc việc và cách chia khách mới</p>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('crm.settings.update') }}" class="card">
        @csrf @method('PUT')

        <h2 class="settings-title">Chăm sóc khách hàng</h2>
        <div class="form-grid">
            <label class="field @error('idle_days') has-error @enderror">
                <span>Nhắc chăm sóc lại sau (ngày) <i>*</i></span>
                <input type="number" name="idle_days" min="1" max="90" value="{{ old('idle_days', $settings['idle_days']) }}" required>
                <small class="muted">Khách đang chăm sóc mà chừng này ngày không có tương tác → hiện ở Dashboard và cột “Bỏ quên” của báo cáo tư vấn viên.</small>
            </label>
            <label class="field @error('closed_days') has-error @enderror">
                <span>Kanban: hiện khách đã chốt trong (ngày) <i>*</i></span>
                <input type="number" name="closed_days" min="1" max="365" value="{{ old('closed_days', $settings['closed_days']) }}" required>
                <small class="muted">Cột “Đã chuyển đổi” và “Không tiềm năng” chỉ hiện khách cập nhật trong khoảng này.</small>
            </label>
        </div>

        <h2 class="settings-title">Khách mới từ Website / Chatbot / Holland</h2>
        <div class="form-grid">
            <div class="field">
                <span>Phân công tự động</span>
                <div class="role-options">
                    <label class="role-option">
                        <input type="radio" name="auto_assign" value="off" @checked(old('auto_assign', $settings['auto_assign']) === 'off')>
                        <span><b>Tắt</b><small class="muted">Khách vào hàng “chưa phân công”, Manager / Admin tự giao.</small></span>
                    </label>
                    <label class="role-option">
                        <input type="radio" name="auto_assign" value="round_robin" @checked(old('auto_assign', $settings['auto_assign']) === 'round_robin')>
                        <span><b>Chia đều lần lượt</b><small class="muted">Mỗi khách mới giao cho người kế tiếp trong danh sách.</small></span>
                    </label>
                </div>
            </div>
            <label class="field @error('auto_assign_role') has-error @enderror">
                <span>Chia cho nhân viên có vai trò</span>
                <select name="auto_assign_role">
                    @foreach ($roles as $key => $name)
                        <option value="{{ $key }}" @selected(old('auto_assign_role', $settings['auto_assign_role']) === $key)>
                            {{ $name }} ({{ $roleCounts[$key] ?? 0 }} người đang hoạt động)
                        </option>
                    @endforeach
                </select>
                <small class="muted">Chỉ tài khoản đang hoạt động. Không có ai phù hợp thì khách để chưa phân công.</small>
            </label>
        </div>

        <h2 class="settings-title">Giờ tư vấn viên trực chat</h2>
        <p class="muted settings-note">
            Trong giờ: khách bấm “gặp tư vấn viên” trên chatbot sẽ vào hàng chờ và nhân viên được báo.
            Ngoài giờ hoặc ngày nghỉ: bot báo giờ làm việc và xin số điện thoại để gọi lại, không báo nhân viên.
            Chatbot cập nhật sau khoảng 1 phút.
        </p>
        @error('work')<div class="alert alert-danger">{{ $message }}</div>@enderror
        <table class="table work-hours">
            <thead><tr><th>Ngày</th><th>Ca 1</th><th>Ca 2 (không bắt buộc, ví dụ sau nghỉ trưa)</th></tr></thead>
            <tbody>
                @foreach (\App\Support\ChatWorkHours::DAYS as $day => $dayLabel)
                    @php($r = $workDays[$day])
                    @php($on = old("work.$day.on", $r !== [] ? '1' : null))
                    <tr>
                        <td>
                            <label class="chip">
                                <input type="hidden" name="work[{{ $day }}][on]" value="0">
                                <input type="checkbox" name="work[{{ $day }}][on]" value="1" @checked($on)> {{ $dayLabel }}
                            </label>
                        </td>
                        @foreach ([0, 1] as $i)
                            <td>
                                <input type="time" name="work[{{ $day }}][ranges][{{ $i }}][0]" aria-label="{{ $dayLabel }} ca {{ $i + 1 }} từ"
                                       value="{{ old("work.$day.ranges.$i.0", $r[$i][0] ?? ($i === 0 ? '08:00' : '')) }}">
                                –
                                <input type="time" name="work[{{ $day }}][ranges][{{ $i }}][1]" aria-label="{{ $dayLabel }} ca {{ $i + 1 }} đến"
                                       value="{{ old("work.$day.ranges.$i.1", $r[$i][1] ?? ($i === 0 ? '17:30' : '')) }}">
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="form-grid">
            <label class="field @error('chat_holidays') has-error @enderror">
                <span>Ngày nghỉ (lễ, Tết)</span>
                <textarea name="chat_holidays" rows="3" placeholder="01/01/2027, 16/02/2027, 17/02/2027">{{ old('chat_holidays', collect(explode(',', (string) $settings['chat_holidays']))->filter(fn ($d) => trim($d) !== '')->map(fn ($d) => \Illuminate\Support\Carbon::parse(trim($d))->format('d/m/Y'))->implode(', ')) }}</textarea>
                <small class="muted">Gõ ngày dạng 30/04/2027, cách nhau bằng dấu phẩy hoặc xuống dòng. Cả ngày nghỉ coi như ngoài giờ.</small>
            </label>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Lưu cấu hình</button>
        </div>
    </form>

    <section class="card card-flush">
        <h2 class="settings-title" style="padding: 16px 20px 0">Kênh nhận khách</h2>
        <p class="muted" style="padding: 0 20px">Tình trạng các kênh tự động gửi khách vào CRM. Kênh “Chưa kết nối” hoặc lâu không nhận khách: báo bộ phận kỹ thuật kiểm tra.</p>
        <table class="table">
            <thead><tr><th>Kênh</th><th>Trạng thái</th><th>Kết nối</th><th>Lần nhận gần nhất</th><th class="num">Tổng lượt gửi</th></tr></thead>
            <tbody>
                @foreach ($channels as $c)
                    <tr>
                        <td><b>{{ $c['label'] }}</b></td>
                        <td><span class="badge {{ $c['enabled'] ? 'badge-green' : 'badge-gray' }}">{{ $c['enabled'] ? 'Đang bật' : 'Đã tắt' }}</span></td>
                        <td><span class="badge {{ $c['has_token'] ? 'badge-green' : 'badge-amber' }}">{{ $c['has_token'] ? 'Đã kết nối' : 'Chưa kết nối' }}</span></td>
                        <td>{{ $c['last_at'] ? $c['last_at']->format('d/m/Y H:i').' ('.$c['last_at']->diffForHumans().')' : '—' }}</td>
                        <td class="num">{{ number_format($c['total']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
@endsection

@push('styles')
    <style>
        .settings-note { margin: 0 20px 10px; }
        .work-hours { margin: 0 0 12px; }
        .work-hours td { vertical-align: middle; white-space: nowrap; }
        .work-hours input[type="time"] { width: 7.5em; }
    </style>
@endpush
