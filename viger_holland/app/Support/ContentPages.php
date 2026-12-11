<?php

namespace App\Support;

use App\Models\Setting;
use Closure;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Đọc config/admin_content.php: các trang "Nội dung trang" và các ô của từng trang.
 * Kiểm tra + chuẩn hóa giá trị trước khi lưu hoặc xem trước.
 */
final class ContentPages
{
    /**
     * @return array<string, mixed>|null
     */
    public static function find(string $page): ?array
    {
        return config("admin_content.{$page}");
    }

    /**
     * Mọi ô của trang (bỏ phân nhóm).
     *
     * @return list<array<string, mixed>>
     */
    public static function fields(array $page): array
    {
        return array_merge(...array_values($page['sections']));
    }

    /**
     * Kiểm tra dữ liệu gửi lên và trả về [khóa => giá trị đã chuẩn hóa để lưu].
     *
     * @param  array<string, mixed>  $input
     * @return array<string, string>
     *
     * @throws ValidationException
     */
    public static function validate(array $page, array $input): array
    {
        $rules = [];
        $messages = [];
        $attributes = [];

        foreach (self::fields($page) as $field) {
            $key = $field['key'];
            $presence = ($field['required'] ?? false) ? 'required' : 'nullable';
            $attributes[$key] = '"'.$field['label'].'"';

            $rules[$key] = match ($field['type']) {
                'color' => [$presence, 'regex:/^#[0-9a-fA-F]{6}$/'],
                'number' => [$presence, 'integer', 'min:'.($field['min'] ?? 0), 'max:'.($field['max'] ?? 100000)],
                'font' => [$presence, Rule::in(array_keys(config('holland.fonts')))],
                'url' => [$presence, 'url:http,https', 'max:255'],
                'email' => [$presence, 'email', 'max:255'],
                'image' => [$presence, 'string', 'max:255', 'regex:#^((img|storage)/[A-Za-z0-9_\-./]+|https://\S+)$#'],
                'links' => ['nullable', 'array', 'max:20'],
                'reads' => ['nullable', 'array', 'max:'.($field['max'] ?? 6)],
                'sections' => ['nullable', 'array'],
                'toggle' => ['nullable', 'boolean'],
                'choice' => [$presence, Rule::in(array_keys((array) ($field['options'] ?? [])))],
                'rich' => [$presence, 'string', 'max:'.($field['max'] ?? 20000)],
                'domains' => [$presence, 'string', 'max:20000'],
                'textarea' => [$presence, 'string', 'max:'.($field['max'] ?? 2000)],
                default => [$presence, 'string', 'max:'.($field['max'] ?? 255)],
            };

            // Giới hạn số chữ riêng (để chữ dài không làm vỡ trang PDF): báo đúng số chữ tối đa.
            if (isset($field['max']) && in_array($field['type'], ['text', 'textarea', 'rich'], true)) {
                $messages["{$key}.max"] = 'Ô :attribute tối đa :max ký tự.';
            }

            // Ô có chỗ tự điền: chỉ nhận đúng các {…} đã khai báo, gõ sai (như {ma_khach}) thì báo ngay.
            if (! empty($field['vars'])) {
                $allowed = array_keys($field['vars']);
                $rules[$key][] = function (string $attribute, mixed $value, Closure $fail) use ($allowed): void {
                    $text = (string) $value;
                    preg_match_all('/\{[^{}]*\}/u', $text, $found);
                    $unknown = array_values(array_diff(array_unique($found[0]), $allowed));
                    $hint = ' Chỉ dùng: '.implode(', ', $allowed).'. Cách dễ nhất: xóa chỗ sai rồi bấm nút "+ …" ở góc phải ô để chèn.';

                    if ($unknown !== []) {
                        $wrongCase = array_filter($unknown, fn (string $token) => in_array(mb_strtolower($token), $allowed, true));
                        $fail('Ô :attribute có chỗ tự điền không đúng: '.implode(', ', $unknown).'.'
                            .($wrongCase !== [] ? ' Chỗ tự điền phải viết chữ thường, ví dụ '.mb_strtolower(reset($wrongCase)).'.' : '').$hint);

                        return;
                    }

                    // Còn dấu { hoặc } lẻ (gõ thiếu ngoặc như "{ma" hay "ma}"): khách sẽ thấy nguyên chữ đó.
                    if (str_contains(preg_replace('/\{[^{}]*\}/u', '', $text), '{') || str_contains(preg_replace('/\{[^{}]*\}/u', '', $text), '}')) {
                        $fail('Ô :attribute có dấu { hoặc } bị thiếu cặp (ví dụ gõ "{ma" thay vì "{ma}").'.$hint);
                    }
                };
            }

            if ($field['type'] === 'reads') {
                $rules["{$key}.*.tag"] = ['nullable', 'string', 'max:40'];
                $rules["{$key}.*.title"] = ['nullable', 'string', 'max:120'];
                $rules["{$key}.*.desc"] = ['nullable', 'string', 'max:200'];
                $rules["{$key}.*.codes"] = ['nullable', 'string', 'max:12', 'regex:/^[RIASECriasec\s,]*$/'];
                $rules["{$key}.*.url"] = ['nullable', 'required_with:'.$key.'.*.title', 'url:http,https', 'max:255'];
                $messages["{$key}.*.url.url"] = 'Link bài viết chưa đúng. Ví dụ: viger.edu.vn/tin-tuc/holland-la-gi';
                $messages["{$key}.*.url.required_with"] = 'Bài viết có tên thì cần link.';
                $messages["{$key}.*.codes.regex"] = 'Ô "Chỉ hiện cho mã có chữ" chỉ nhận các chữ R, I, A, S, E, C.';
                $messages["{$key}.max"] = 'Tối đa :max bài viết.';
            }

            if ($field['type'] === 'sections') {
                $rules["{$key}.*.key"] = ['required', Rule::in(array_keys((array) ($field['options'] ?? [])))];
                $rules["{$key}.*.title"] = ['nullable', 'string', 'max:80'];
                $rules["{$key}.*.enabled"] = ['nullable', 'boolean'];
                $messages["{$key}.*.title.max"] = 'Tiêu đề phần tối đa 80 ký tự.';
            }

            if ($field['type'] === 'number') {
                $messages["{$key}.max"] = 'Ô :attribute lớn nhất là :max.';
            }

            if ($field['type'] === 'links') {
                $rules["{$key}.*.label"] = ['nullable', 'string', 'max:60'];
                $rules["{$key}.*.new_tab"] = ['nullable', 'boolean'];
                $rules["{$key}.*.url"] = ['nullable', 'required_with:'.$key.'.*.label', 'url:http,https', 'max:255'];
                $messages["{$key}.*.url.url"] = 'Địa chỉ link chưa đúng. Ví dụ: viger.edu.vn hoặc viger.edu.vn/du-hoc-duc';
                $messages["{$key}.*.url.required_with"] = 'Vui lòng nhập địa chỉ cho link này.';
            }
        }

        $messages += [
            'required' => 'Vui lòng điền ô :attribute.',
            'regex' => 'Ô :attribute chưa đúng dạng.',
            'url' => 'Ô :attribute chưa phải địa chỉ web. Ví dụ: viger.edu.vn',
            'email' => 'Email chưa đúng (ví dụ: ten@viger.edu.vn).',
            'in' => 'Lựa chọn ở ô :attribute không hợp lệ.',
            'integer' => 'Ô :attribute phải là số nguyên.',
            'min' => 'Ô :attribute nhỏ nhất là :min.',
            'max' => 'Ô :attribute quá dài.',
        ];

        // Link gõ thiếu https:// thì tự thêm (ví dụ "viger.edu.vn").
        foreach (self::fields($page) as $field) {
            $key = $field['key'];
            if ($field['type'] === 'url' && array_key_exists($key, $input)) {
                $input[$key] = LinkNormalizer::normalize($input[$key]);
            }
            if ($field['type'] === 'reads' && is_array($input[$key] ?? null)) {
                $input[$key] = array_map(fn ($row) => is_array($row) ? [...$row, 'url' => LinkNormalizer::normalize($row['url'] ?? '')] : $row, $input[$key]);
            }
            if ($field['type'] === 'links' && is_array($input[$key] ?? null)) {
                $input[$key] = array_map(fn ($row) => is_array($row) ? [...$row, 'url' => LinkNormalizer::normalize($row['url'] ?? '')] : $row, $input[$key]);
            }
        }

        $validated = Validator::make($input, $rules, $messages, $attributes)->validate();

        $values = [];
        foreach (self::fields($page) as $field) {
            $values[$field['key']] = self::normalize($field, $validated[$field['key']] ?? null);
        }

        return $values;
    }

    /**
     * Giá trị hiện tại của các ô (chuỗi lưu trong settings).
     *
     * @return array<string, string|null>
     */
    public static function currentValues(array $page): array
    {
        $keys = array_column(self::fields($page), 'key');
        $saved = Setting::query()->whereIn('key', $keys)->pluck('value', 'key');

        return collect($keys)->mapWithKeys(fn (string $key) => [$key => $saved[$key] ?? null])->all();
    }

    /**
     * Danh sách các phần (ô kiểu "sections") để hiện trên form: thứ tự đã lưu, phần mới thêm trong code nối vào cuối, mặc định đang hiện.
     *
     * @param  array<string, mixed>  $field
     * @return list<array{key: string, title: string, enabled: bool}>
     */
    public static function sectionRows(array $field, ?string $json): array
    {
        $saved = collect(json_decode((string) $json, true) ?: [])->filter(fn ($row) => is_array($row) && isset($field['options'][$row['key'] ?? '']))->keyBy('key');
        $keys = [...$saved->keys()->all(), ...array_diff(array_keys((array) $field['options']), $saved->keys()->all())];

        return array_map(fn (string $key) => [
            'key' => $key, 'title' => (string) ($saved[$key]['title'] ?? ''), 'enabled' => (bool) ($saved[$key]['enabled'] ?? true),
        ], $keys);
    }

    /**
     * Danh sách link đã lưu: [{label, url, new_tab}].
     *
     * @return list<array{label: string, url: string, new_tab: bool}>
     */
    public static function links(?string $json): array
    {
        $links = json_decode((string) $json, true);

        return is_array($links) ? array_values(array_filter($links, fn ($link) => filled($link['label'] ?? null) && filled($link['url'] ?? null))) : [];
    }

    /**
     * Tên miền được phép (mỗi dòng một địa chỉ) → danh sách origin "https://ten-mien".
     *
     * @return list<string>
     */
    public static function domains(?string $text): array
    {
        return collect(preg_split('/[\s,]+/', (string) $text) ?: [])
            ->map(function (string $line): ?string {
                $line = trim($line);
                if ($line === '') {
                    return null;
                }
                $url = preg_match('#^https?://#i', $line) ? $line : 'https://'.$line;
                $parts = parse_url($url);

                return isset($parts['host']) && preg_match('/^[a-z0-9.\-]+$/i', $parts['host'])
                    ? strtolower(($parts['scheme'] ?? 'https').'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : ''))
                    : null;
            })
            ->filter()->unique()->values()->all();
    }

    private static function normalize(array $field, mixed $value): string
    {
        return match ($field['type']) {
            'rich' => HtmlSanitizer::clean((string) $value),
            'links' => json_encode(collect((array) $value)
                ->map(fn ($row) => ['label' => trim((string) ($row['label'] ?? '')), 'url' => trim((string) ($row['url'] ?? '')), 'new_tab' => (bool) ($row['new_tab'] ?? false)])
                ->filter(fn (array $row) => $row['label'] !== '' && $row['url'] !== '')
                ->values()->all(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'domains' => implode("\n", self::domains((string) $value)),
            'toggle' => filter_var($value, FILTER_VALIDATE_BOOLEAN) ? '1' : '0',
            'reads' => json_encode(collect((array) $value)
                ->map(fn ($row) => [
                    'tag' => trim((string) ($row['tag'] ?? '')), 'title' => trim((string) ($row['title'] ?? '')),
                    'desc' => trim((string) ($row['desc'] ?? '')), 'url' => trim((string) ($row['url'] ?? '')),
                    'codes' => implode('', array_unique(str_split(preg_replace('/[^RIASEC]/', '', strtoupper((string) ($row['codes'] ?? '')))) ?: [])),
                ])
                ->filter(fn (array $row) => $row['title'] !== '' && $row['url'] !== '')
                ->values()->all(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'sections' => json_encode(collect((array) $value)
                ->map(fn ($row) => ['key' => (string) $row['key'], 'title' => trim((string) ($row['title'] ?? '')), 'enabled' => (bool) ($row['enabled'] ?? false)])
                ->unique('key')->values()->all(), JSON_UNESCAPED_UNICODE),
            'color' => strtolower((string) $value),
            default => trim((string) $value),
        };
    }
}
