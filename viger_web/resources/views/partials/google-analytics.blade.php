{{-- Google Analytics 4. Mã đo lường: GA_MEASUREMENT_ID trong .env (config/services.php). Trống => không gắn. --}}
@php($gaId = config('services.google_analytics.id'))
@if (filled($gaId) && ! app()->environment('testing'))
  <script async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode($gaId) }}"></script>
  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
    gtag('config', @js($gaId));
  </script>
@endif
