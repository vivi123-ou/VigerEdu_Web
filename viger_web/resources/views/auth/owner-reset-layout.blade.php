<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="robots" content="noindex" />
  <title>Khôi phục mật khẩu | VIGER EDU Admin</title>
  <style>
    body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #f4f5f7; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: #1f2937; }
    .card { width: 100%; max-width: 420px; background: #fff; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,.08); padding: 2rem; margin: 1rem; }
    h1 { font-size: 1.35rem; margin: 0 0 .5rem; }
    p.lead { color: #6b7280; font-size: .925rem; margin: 0 0 1.5rem; line-height: 1.5; }
    label { display: block; font-weight: 600; font-size: .875rem; margin: 1rem 0 .35rem; }
    input { width: 100%; box-sizing: border-box; padding: .7rem .85rem; border: 1px solid #d1d5db; border-radius: 10px; font-size: 1rem; }
    input:focus { outline: 2px solid #c1121f33; border-color: #c1121f; }
    button { width: 100%; margin-top: 1.5rem; padding: .8rem; border: 0; border-radius: 10px; background: #c1121f; color: #fff; font-weight: 700; font-size: 1rem; cursor: pointer; }
    button:hover { background: #a00f1a; }
    .error { color: #b91c1c; font-size: .85rem; margin-top: .35rem; }
    .status { background: #ecfdf5; color: #065f46; padding: .75rem 1rem; border-radius: 10px; font-size: .9rem; margin-bottom: 1rem; }
    .links { margin-top: 1.25rem; text-align: center; font-size: .875rem; }
    .links a { color: #c1121f; text-decoration: none; }
  </style>
</head>
<body>
  <div class="card">
    @if (session('status'))
      <div class="status">{{ session('status') }}</div>
    @endif
    @yield('content')
    <div class="links"><a href="{{ url('/admin/login') }}">← Quay lại đăng nhập</a></div>
  </div>
</body>
</html>
