{{-- Font lấy từ Cài đặt (mặc định giống web chính: Work Sans + Playfair Display, chữ viết tay Dancing Script), chỉ nhận font trong danh sách cho phép. --}}
@php
    $allowedFonts = config('holland.fonts');
    $pickFont = fn (string $key, string $fallback) => array_key_exists((string) setting($key), $allowedFonts) ? setting($key) : $fallback;
    $bodyFont = $pickFont('font_body', 'Work Sans');
    $headingFont = $pickFont('font_heading', 'Playfair Display');
    $accentFont = $pickFont('font_accent', 'Dancing Script');
    $families = collect([$bodyFont, $headingFont, $accentFont])->unique()
        ->map(fn ($font) => 'family='.str_replace(' ', '+', $font).':wght@'.$allowedFonts[$font][1])
        ->implode('&');
@endphp
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?{{ $families }}&display=swap">
<style>
    :root {
        --font-body: "{{ $bodyFont }}", {{ $allowedFonts[$bodyFont][0] }};
        --font-heading: "{{ $headingFont }}", {{ $allowedFonts[$headingFont][0] }};
        --font-accent: "{{ $accentFont }}", {{ $allowedFonts[$accentFont][0] }};
    }
</style>
