<?php

namespace Database\Seeders;

use App\Models\ChatbotKnowledge;
use Illuminate\Database\Seeder;

/** Nạp tri thức ban đầu từ bản faq.json của viger_chatbot (chỉ thêm mục chưa có, không ghi đè bản đã sửa trên Admin). */
class ChatbotKnowledgeSeeder extends Seeder
{
    /** Câu hỏi tiêu biểu cho từng mã, để quản trị viên dễ nhận ra. */
    private const TITLES = [
        'hoc_phi' => 'Học phí ở Đức',
        'chi_phi_song' => 'Chi phí sinh hoạt ở Đức',
        'tai_khoan_phong_toa' => 'Tài khoản phong tỏa',
        'visa' => 'Hồ sơ visa du học',
        'aps' => 'APS là gì',
        'tieng_duc' => 'Cần học tiếng Đức đến trình độ nào',
        'du_bi' => 'Dự bị đại học (Studienkolleg)',
        'loai_truong' => 'Các loại trường đại học ở Đức',
        'lam_them' => 'Làm thêm khi du học',
        'nganh' => 'Chọn ngành học',
        'holland' => 'Trắc nghiệm Holland',
        'lien_he' => 'Tư vấn trực tiếp',
    ];

    public function run(): void
    {
        $data = json_decode(file_get_contents(__DIR__.'/data/chatbot_faq.json'), true);

        foreach ($data['items'] ?? [] as $i => $item) {
            ChatbotKnowledge::firstOrCreate(['code' => $item['id']], [
                'title' => self::TITLES[$item['id']] ?? $item['id'],
                'keywords' => $item['keywords'] ?? [],
                'answer' => $item['answer'],
                'suggestions' => $item['suggestions'] ?? [],
                'is_active' => true,
                'sort_order' => $i + 1,
            ]);
        }
    }
}
