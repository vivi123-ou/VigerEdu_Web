<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChatbotCatalogFile;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * GET /api/v1/chatbot/catalog — viger_chatbot tải file Excel dữ liệu bang + trường đang dùng.
 * ETag = sha256 của file; chatbot gửi If-None-Match, không đổi => 304. Chưa có file => 404 (chatbot giữ file đi kèm).
 */
class ChatbotCatalogController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $file = ChatbotCatalogFile::current();
        abort_if(! $file || ! is_file($file->absolutePath()), 404, 'Chưa có file dữ liệu');

        $etag = '"'.$file->sha256.'"';
        if (in_array($etag, $request->getETags(), true)) {
            return response()->noContent(304)->setEtag($file->sha256);
        }

        return response()->download($file->absolutePath(), 'catalog.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->setEtag($file->sha256);
    }
}
