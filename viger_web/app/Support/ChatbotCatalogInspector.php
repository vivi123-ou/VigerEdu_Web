<?php

namespace App\Support;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Kiểm tra file Excel dữ liệu bang + trường trước khi giao cho chatbot (không cần thư viện Excel):
 * phải có sheet DM_KHU_VUC và DM_TRUONG, đủ cột bắt buộc, có dữ liệu. Trả về số bang, số trường đang dùng.
 * Lỗi => RuntimeException với thông báo tiếng Việt để hiện cho quản trị viên.
 */
class ChatbotCatalogInspector
{
    public const SHEETS = [
        'DM_KHU_VUC' => ['code', 'name', 'name_display', 'is_active'],
        'DM_TRUONG' => ['code', 'name', 'region_code', 'city', 'is_active'],
    ];

    /** @return array{regions: int, schools: int} */
    public static function inspect(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('File không phải Excel (.xlsx) hợp lệ.');
        }

        try {
            $sheets = self::sheetPaths($zip);
            $strings = self::sharedStrings($zip);
            $result = [];

            foreach (self::SHEETS as $name => $required) {
                if (! isset($sheets[$name]) || ($xml = $zip->getFromName($sheets[$name])) === false) {
                    throw new RuntimeException("Thiếu sheet {$name}. File cần có 2 sheet: ".implode(', ', array_keys(self::SHEETS)).'.');
                }

                $rows = self::rows(self::xml($xml), $strings);
                $header = array_map(fn ($v) => trim($v), array_shift($rows) ?? []);
                $missing = array_values(array_diff($required, $header));
                if ($missing) {
                    throw new RuntimeException("Sheet {$name} thiếu cột: ".implode(', ', $missing).'.');
                }

                // Đếm như chatbot: dòng có mã và is_active = 1 (true)
                $codeCol = array_search('code', $header, true);
                $activeCol = array_search('is_active', $header, true);
                $count = count(array_filter($rows, fn ($r) => trim($r[$codeCol] ?? '') !== ''
                    && in_array(strtolower(trim($r[$activeCol] ?? '1')), ['1', 'true'], true)));
                if ($count === 0) {
                    throw new RuntimeException("Sheet {$name} không có dòng dữ liệu nào đang dùng (is_active = 1).");
                }
                $result[$name] = $count;
            }

            return ['regions' => $result['DM_KHU_VUC'], 'schools' => $result['DM_TRUONG']];
        } finally {
            $zip->close();
        }
    }

    /** @return array<string, string> tên sheet => đường dẫn XML trong file zip */
    private static function sheetPaths(ZipArchive $zip): array
    {
        $workbook = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($workbook === false || $rels === false) {
            throw new RuntimeException('File không phải Excel (.xlsx) hợp lệ.');
        }

        $targets = [];
        foreach (self::xml($rels)->xpath('//*[local-name()="Relationship"]') ?: [] as $rel) {
            $target = ltrim((string) $rel['Target'], '/');
            $targets[(string) $rel['Id']] = str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
        }

        $paths = [];
        foreach (self::xml($workbook)->xpath('//*[local-name()="sheet"]') ?: [] as $sheet) {
            $id = (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            $paths[(string) $sheet['name']] = $targets[$id] ?? '';
        }

        return $paths;
    }

    /** @return list<string> */
    private static function sharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        if ($xml === false) {
            return [];
        }

        $out = [];
        foreach (self::xml($xml)->xpath('//*[local-name()="si"]') ?: [] as $si) {
            $out[] = self::text($si, 't');
        }

        return $out;
    }

    /** @return list<array<int, string>> mỗi dòng: chỉ số cột (0 = A) => giá trị */
    private static function rows(SimpleXMLElement $sheet, array $strings): array
    {
        $rows = [];
        foreach ($sheet->xpath('//*[local-name()="sheetData"]/*[local-name()="row"]') ?: [] as $row) {
            $cells = [];
            foreach ($row->xpath('*[local-name()="c"]') ?: [] as $c) {
                $value = match ((string) $c['t']) {
                    's' => $strings[(int) self::text($c, 'v')] ?? '',
                    'inlineStr' => self::text($c, 't'),
                    default => self::text($c, 'v'),
                };
                $cells[self::column((string) $c['r'])] = $value;
            }
            $rows[] = $cells;
        }

        return $rows;
    }

    /** Nối mọi thẻ con <$tag> (mọi cấp) của một ô / chuỗi dùng chung. */
    private static function text(SimpleXMLElement $node, string $tag): string
    {
        return implode('', array_map('strval', $node->xpath('.//*[local-name()="'.$tag.'"]') ?: []));
    }

    private static function column(string $ref): int
    {
        $n = 0;
        foreach (str_split(preg_replace('/\d+/', '', $ref)) as $ch) {
            $n = $n * 26 + (ord(strtoupper($ch)) - 64);
        }

        return $n - 1;
    }

    private static function xml(string $content): SimpleXMLElement
    {
        $xml = @simplexml_load_string($content, SimpleXMLElement::class, LIBXML_NONET);
        if ($xml === false) {
            throw new RuntimeException('File Excel bị hỏng, không đọc được.');
        }

        return $xml;
    }
}
