<?php

use App\Http\Controllers\Api\ChatbotCatalogController;
use App\Http\Controllers\Api\ChatbotKnowledgeController;
use App\Http\Middleware\AuthenticateChatbot;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API của web chính (nhóm "api": không session, không CSRF)
|--------------------------------------------------------------------------
| GET /api/v1/chatbot/knowledge: viger_chatbot đọc tri thức quản trị trên Admin (Bearer token).
| GET /api/v1/chatbot/catalog:   viger_chatbot tải file Excel dữ liệu bang + trường đang dùng.
*/
Route::prefix('api/v1')->middleware(['throttle:60,1', AuthenticateChatbot::class])->group(function () {
    Route::get('/chatbot/knowledge', ChatbotKnowledgeController::class)->name('api.chatbot.knowledge');
    Route::get('/chatbot/catalog', ChatbotCatalogController::class)->name('api.chatbot.catalog');
});
