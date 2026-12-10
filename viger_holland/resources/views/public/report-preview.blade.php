{{--
    "Xem trước" báo cáo khách từ trang admin "Mẫu báo cáo khách hàng": chữ đang gõ (chưa lưu) + bài làm đã xác nhận gần nhất.
    Không chạy JS chìa khóa xem (trang chỉ để xem), noindex. Bấm Ctrl + P để xem bản PDF.
--}}
@extends('layouts.public')

@section('title', 'Xem trước báo cáo')
@section('noindex', true)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/bao-cao.css') }}">
@endpush

@section('content')
    <div class="ksec">
        <p class="rp-web-only" style="max-width:880px;margin:0 auto 16px;padding:10px 14px;background:#FFF7E0;border:1px solid #F0DCA3;border-radius:6px;font-size:14px;color:#6B4E12">
            Bản xem trước (chưa lưu) với bài làm gần nhất. Bấm Ctrl + P để xem bản PDF.
        </p>
        @if ($report)
            @include('public.partials.report-body', ['report' => $report])
        @else
            <p style="text-align:center;color:#64748B">Chưa có bài làm nào đã nhập mã xác nhận để xem trước. Bạn làm thử một bài rồi quay lại.</p>
        @endif
    </div>
@endsection
