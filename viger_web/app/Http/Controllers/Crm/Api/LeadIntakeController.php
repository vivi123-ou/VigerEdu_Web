<?php

namespace App\Http\Controllers\Crm\Api;

use App\Http\Controllers\Controller;
use App\Models\ChatSession;
use App\Models\CrmSetting;
use App\Models\Lead;
use App\Models\LeadActivity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Làm gì:   POST /api/v1/leads — nhận khách từ các kênh theo gói lead/2 (HOP_DONG_KET_NOI mục 2.1).
 * Ai gọi:   web chính (form liên hệ, job SendContactToCrm); sau này Holland, chatbot…
 * Dữ liệu:  đọc/ghi leads, lead_activities, crm_intake_events. Không ghi SĐT, email, họ tên vào log.
 *
 * TẠM THỜI chạy trong viger_web; khi viger_crm thành app riêng sẽ chuyển sang module Intake (giai đoạn C3).
 */
class LeadIntakeController extends Controller
{
    /** Kênh trong gói => nguồn (Lead::SOURCES) */
    private const CHANNEL_SOURCES = ['website' => 'website', 'holland' => 'holland', 'chatbot' => 'chatbot'];

    public function store(Request $request): JsonResponse
    {
        $channel = $request->attributes->get('crm_channel');

        $validator = Validator::make($request->all(), [
            'schema_version' => ['required', 'in:lead/2'],
            'event_id' => ['required', 'uuid'],
            'channel' => ['required', 'string'],
            'consent.agreed' => ['required', 'accepted'],
            'consent.text' => ['required', 'string', 'max:2000'],
            'contact' => ['required', 'array'],
            'contact.full_name' => ['nullable', 'string', 'max:255'],
            'contact.phone' => ['required_without:contact.email', 'nullable', 'regex:/^\+?\d{9,15}$/'],
            'contact.email' => ['required_without:contact.phone', 'nullable', 'email', 'max:255'],
            // Holland (hợp đồng 2.1): contact = học sinh, guardian = phụ huynh (liên hệ chính của CRM)
            'contact.birth_date' => ['nullable', 'date_format:Y-m-d'],
            'contact.province' => ['nullable', 'string', 'max:255'],
            'guardian' => ['nullable', 'array'],
            'guardian.full_name' => ['nullable', 'string', 'max:255'],
            'guardian.phone' => ['nullable', 'regex:/^\+?\d{9,15}$/'],
            'profile' => ['nullable', 'array'],
            'profile.current_school' => ['nullable', 'string', 'max:255'],
            'profile.current_level' => ['nullable', 'string', 'max:100'],
            'extra_fields' => ['nullable', 'array'],
            'extra_fields.loi_nhan' => ['nullable', 'string', 'max:2000'],
            // Kết quả Holland (holland-result/3 — hợp đồng mục 3.2), không bắt buộc
            'holland_result' => ['nullable', 'array'],
            'holland_result.schema_version' => ['required_with:holland_result', 'in:holland-result/3'],
            'holland_result.scores' => ['required_with:holland_result', 'array'],
            'holland_result.scores.*' => ['numeric', 'between:1,5'],
            'holland_result.code_full' => ['nullable', 'string', 'regex:/^[RIASEC]{2,3}$/'],
            'customer_code' => ['nullable', 'string', 'max:40'],
            // Khách làm bài Holland tại văn phòng bằng tài khoản nhân viên (hợp đồng 3.3): gắn nhãn "Test"
            'is_test' => ['nullable', 'boolean'],
            'utm' => ['nullable', 'array'],
            'utm.*' => ['nullable', 'string', 'max:255'],
            'quiz' => ['nullable', 'array'],
            'quiz.view_url' => ['nullable', 'url', 'max:500'],
            'events' => ['nullable', 'array', 'max:200'],
            'events.*.type' => ['required', 'string', 'max:50'],
            'events.*.at' => ['nullable', 'date'],
        ]);

        // 422 chỉ ghi tên trường, không lặp lại giá trị (hợp đồng mục 1)
        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dữ liệu không hợp lệ.',
                'errors' => array_fill_keys($validator->errors()->keys(), ['invalid']),
            ], 422);
        }

        // Token chỉ được gửi cho đúng kênh của nó
        if ($request->input('channel') !== $channel) {
            return response()->json(['message' => 'Token không thuộc kênh này.'], 403);
        }

        // Idempotent: gửi lại cùng event_id => trả lại kết quả cũ
        $eventId = $request->input('event_id');
        if ($seen = DB::table('crm_intake_events')->where('event_id', $eventId)->value('response')) {
            return response()->json(json_decode($seen, true));
        }

        return DB::transaction(function () use ($request, $channel, $eventId) {
            $contact = $request->input('contact');
            $email = $contact['email'] ?? null;
            $people = self::people($request, $channel);
            $phone = $people['phone'];
            $phones = array_values(array_filter([$people['phone'], $people['student_phone']]));
            $message = $request->input('extra_fields.loi_nhan');
            $sourceLabel = Lead::SOURCES[self::CHANNEL_SOURCES[$channel] ?? 'other'];

            // Khớp khách: customer_code → mã trong link CRM gửi khách (utm_content) → SĐT phụ huynh hoặc học sinh
            // (cả dạng 0… và +84…) → email
            $lead = Lead::findByCode($request->input('customer_code'))
                ?? Lead::findByInviteRef($request->input('utm.content'));
            $lead ??= $phones
                ? Lead::whereIn('phone', collect($phones)->flatMap(fn ($p) => [$p, '+84'.substr($p, 1)])->all())->first()
                : null;
            $lead ??= $email ? Lead::where('email', $email)->first() : null;

            $isNew = ! $lead;
            $isTest = $request->boolean('is_test');

            if ($isNew) {
                // Lead::created tự ghi "CRM tiếp nhận khách hàng từ nguồn …"
                $lead = Lead::create([
                    'full_name' => $people['full_name'] ?? 'Khách chưa rõ tên',
                    'phone' => $phone ?? 'chua-co-sdt-'.substr($eventId, 0, 8),
                    'email' => $email,
                    ...$people['profile'],
                    'source' => self::CHANNEL_SOURCES[$channel] ?? 'other',
                    'status' => 'new',
                    'note' => $message,
                    'is_test' => $isTest,
                ]);

                if ($isTest) {
                    // Khách test: chưa tự chia cho tư vấn viên, chờ quản trị viên chọn "Giữ làm khách thật" hoặc xoá.
                    $lead->log('Khách "Test": làm bài Holland tại văn phòng bằng tài khoản nhân viên. Quản trị viên chọn "Giữ làm khách thật" hoặc xoá.');
                } elseif ($assignee = CrmSetting::nextAssignee()) {
                    // Tự chia khách (trang Cấu hình CRM)
                    $lead->update(['assigned_to' => $assignee->id]);
                    $lead->log('Tự động phân công tư vấn viên: '.$assignee->displayName().'.');
                }
            } else {
                // Không ghi đè dữ liệu cũ bằng giá trị rỗng: chỉ bổ sung trường đang trống
                $lead->fill(array_filter([
                    'email' => $lead->email ? null : $email,
                    'note' => $lead->note ? null : $message,
                    // Hồ sơ tạo khi chưa có SĐT / tên: bổ sung khi kênh gửi tới
                    'phone' => $phone && str_starts_with((string) $lead->phone, 'chua-co-sdt-') ? $phone : null,
                    'full_name' => $people['full_name'] && $lead->full_name === 'Khách chưa rõ tên' ? $people['full_name'] : null,
                    ...array_filter($people['profile'], fn ($value, $field) => blank($lead->{$field}), ARRAY_FILTER_USE_BOTH),
                ]))->save();

                $formName = $contact['full_name'] ?? null;
                $known = [$lead->full_name, $lead->student_name];
                $nameNote = ! empty($formName) && ! in_array($formName, $known, true)
                    ? " (tên trên form: {$formName})" : '';
                // Khách thật làm thêm bài tại văn phòng: giữ nguyên hồ sơ thật (không gắn nhãn Test), chỉ ghi lại.
                $lead->log("Khách quay lại, gửi thông tin qua {$sourceLabel}{$nameNote}"
                    .($isTest ? ' (làm bài tại văn phòng).' : '.'));
            }

            if ($message) {
                $lead->log($message, 'form');
            }

            // CRM chỉ có một ô SĐT (phụ huynh): SĐT riêng của học sinh ghi vào lịch sử để tư vấn viên vẫn thấy
            if ($people['student_phone'] && $people['student_phone'] !== $lead->phone) {
                $lead->log('Số điện thoại / Zalo của học sinh: '.$people['student_phone'].'.', 'form');
            }

            if ($url = $request->input('quiz.view_url')) {
                $lead->update(['holland_report_url' => $url]);
            }

            $utm = array_filter((array) $request->input('utm'));
            if ($utm && $isNew) {
                $lead->log('Nguồn chiến dịch: '.collect($utm)->map(fn ($v, $k) => "{$k}={$v}")->implode(', ').'.');
            }

            self::logEvents($lead, (array) $request->input('events', []));

            // Kết quả Holland mới nhất thay kết quả cũ (dữ liệu có giá trị, không phải giá trị rỗng)
            if ($holland = $request->input('holland_result')) {
                $lead->applyHollandResult($holland);
                $lead->save();
                $lead->log('Nhận kết quả Holland: mã '.($lead->holland_code ?? $lead->hollandCode())
                    .(! empty($holland['reliability']) ? " · độ tin cậy: {$holland['reliability']}" : '')
                    .(! empty($holland['consistency']) ? " · nhất quán: {$holland['consistency']}" : '').'.');
            }

            // Phiên chat đã gửi trước khi có hồ sơ (cùng SĐT / email) => gắn vào khách này
            ChatSession::whereNull('lead_id')
                ->where(fn ($q) => $q->when($phones, fn ($w) => $w->orWhereIn('contact_phone', $phones))
                    ->when($email, fn ($w) => $w->orWhere('contact_email', $email)))
                ->when(! $phones && ! $email, fn ($q) => $q->whereRaw('1 = 0'))
                ->get()->each->linkLead();

            $lead->load('assignee');
            $response = [
                'customer_code' => $lead->code(),
                'lead_code' => $lead->code(),
                'is_new' => $isNew,
                'priority' => null,   // xếp loại GREEN/YELLOW/RED: giai đoạn C2/C3
                'assigned_to' => $lead->assignee?->displayName(),
            ];

            DB::table('crm_intake_events')->insert([
                'event_id' => $eventId,
                'channel' => $channel,
                'lead_id' => $lead->id,
                'response' => json_encode($response, JSON_UNESCAPED_UNICODE),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json($response, $isNew ? 201 : 200);
        });
    }

    /**
     * Ghi các hành vi (events/1 hoặc mảng events trong lead/2) vào lịch sử khách, loại "tracking".
     * Hành vi "nóng" (bấm Gọi / Zalo, chatbot chuyển người) ghi kèm lời nhắc gọi lại.
     *
     * @param  array<int, array{type: string, at?: string, meta?: array}>  $events
     */
    public static function logEvents(Lead $lead, array $events): int
    {
        foreach ($events as $e) {
            $label = LeadActivity::EVENT_LABELS[$e['type']] ?? $e['type'];
            $hot = in_array($e['type'], LeadActivity::HOT_EVENTS, true) ? ' — nên liên hệ lại sớm' : '';
            $activity = $lead->log($label.$hot.'.', 'tracking', null);
            if (! empty($e['at'])) {
                $activity->forceFill(['created_at' => Carbon::parse($e['at'])])->save();
            }
        }

        return count($events);
    }

    /** Lớp / trình độ Holland gửi (lua_chon_chuan.json "current_level") => lựa chọn "Trình độ học vấn" của CRM */
    private const EDUCATION_LEVELS = [
        'Lớp 9' => 'THCS', 'Lớp 10' => 'Đang học THPT', 'Lớp 11' => 'Đang học THPT', 'Lớp 12' => 'Đang học THPT',
        'Đã tốt nghiệp THPT' => 'Tốt nghiệp THPT', 'SV năm 1' => 'Đại học', 'SV năm 2' => 'Đại học',
        'SV năm 3' => 'Đại học', 'SV năm 4' => 'Đại học', 'Tốt nghiệp ĐH' => 'Đại học', 'Đi làm' => 'Khác',
    ];

    /**
     * Ai là liên hệ chính, ai là học sinh. Hồ sơ CRM coi phụ huynh là liên hệ chính (full_name, phone),
     * học sinh ở student_*. Holland gửi học sinh ở contact và phụ huynh ở guardian (hợp đồng 2.1), nên:
     * có guardian.phone => phụ huynh là liên hệ chính; không có => học sinh tự liên hệ.
     * Kênh khác (web, chatbot) không gửi guardian: giữ như cũ, contact là người liên hệ.
     *
     * @return array{full_name: ?string, phone: ?string, student_phone: ?string, student: bool, profile: array<string, mixed>}
     */
    private static function people(Request $request, ?string $channel): array
    {
        $contact = (array) $request->input('contact');
        $guardianPhone = self::localPhone($request->input('guardian.phone'));
        $guardianName = $request->input('guardian.full_name') ?: null;
        $contactPhone = self::localPhone($contact['phone'] ?? null);
        $isStudent = $channel === 'holland' || $guardianPhone !== null || filled($guardianName);

        if (! $isStudent) {
            return ['full_name' => $contact['full_name'] ?? null, 'phone' => $contactPhone, 'student_phone' => null, 'student' => false, 'profile' => []];
        }

        $studentName = $contact['full_name'] ?? null;
        $hasGuardian = $guardianPhone !== null;

        return [
            'full_name' => $hasGuardian ? ($guardianName ?? ($studentName ? 'Phụ huynh của '.$studentName : null)) : $studentName,
            'phone' => $guardianPhone ?? $contactPhone,
            'student_phone' => $contactPhone,
            'student' => true,
            'profile' => array_filter([
                'relationship' => $hasGuardian ? null : 'Học sinh tự liên hệ',
                'student_name' => $studentName,
                'student_dob' => $contact['birth_date'] ?? null,
                'student_school' => $request->input('profile.current_school'),
                'education_level' => self::EDUCATION_LEVELS[(string) $request->input('profile.current_level')] ?? null,
                'address' => $contact['province'] ?? null,
            ], fn ($value) => filled($value)),
        ];
    }

    /** +84901234567 / 84901234567 / 0901234567 => 0901234567 (định dạng đang lưu trong leads) */
    private static function localPhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        return match (true) {
            $digits === '' => null,
            str_starts_with($digits, '84') => '0'.substr($digits, 2),
            default => $digits,
        };
    }
}
