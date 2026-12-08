@extends('auth.owner-reset-layout')

@section('content')
  <h1>Quên mật khẩu</h1>
  <p class="lead">Dành cho tài khoản chính. Nhập email hoặc số điện thoại đã đăng ký để nhận mã khôi phục.<br>Nhân sự khác: liên hệ tài khoản chính để được đặt lại mật khẩu.</p>
  <form method="POST" action="{{ route('owner-reset.send') }}">
    @csrf
    <label for="identifier">Email hoặc số điện thoại</label>
    <input id="identifier" name="identifier" value="{{ old('identifier') }}" required autofocus autocomplete="username" />
    @error('identifier') <div class="error">{{ $message }}</div> @enderror
    <button type="submit">Gửi mã khôi phục</button>
  </form>
@endsection
