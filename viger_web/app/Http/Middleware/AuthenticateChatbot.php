<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * API dành cho viger_chatbot: "Authorization: Bearer <token>".
 * Web chỉ giữ bản băm SHA-256 của token (CHATBOT_KNOWLEDGE_TOKEN_HASH); chưa cấu hình => luôn 401.
 */
class AuthenticateChatbot
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('services.chatbot.knowledge_token_hash');
        $token = (string) $request->bearerToken();

        abort_if($expected === '' || $token === '' || ! hash_equals($expected, hash('sha256', $token)), 401, 'Unauthorized');

        return $next($request);
    }
}
