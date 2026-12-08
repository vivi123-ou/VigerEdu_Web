@if (session('status'))
  <div style="margin-top:1rem;padding:.75rem 1rem;border-radius:.5rem;background:#ecfdf5;color:#065f46;font-size:.875rem">{{ session('status') }}</div>
@endif
<p style="margin-top:1rem;text-align:center;font-size:.875rem">
  <a href="{{ route('owner-reset.request') }}" style="color:#c1121f">Quên mật khẩu?</a>
</p>
