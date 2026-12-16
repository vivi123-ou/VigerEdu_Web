<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Email mã 6 số khôi phục mật khẩu tài khoản chính (cùng kiểu email mã xác nhận của Holland).
 * Gửi ngay, không qua hàng đợi, để nhận mã liền. Chỉ có mã, không có link.
 */
class OwnerResetCodeMail extends Mailable
{
    public function __construct(public string $code, public int $minutes) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Mã khôi phục mật khẩu VIGER EDU: '.$this->code);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.owner-reset-code');
    }
}
