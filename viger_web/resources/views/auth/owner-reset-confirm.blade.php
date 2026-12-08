@extends('auth.owner-reset-layout')

@section('content')
  <h1>Đặt mật khẩu mới</h1>
  <p class="lead">Nhập mã 6 số vừa nhận được và mật khẩu mới (ít nhất 8 ký tự).</p>
  <form method="POST" action="{{ route('owner-reset.reset') }}">
    @csrf
    <label for="code">Mã khôi phục</label>
    <input id="code" name="code" inputmode="numeric" maxlength="6" required autofocus autocomplete="one-time-code" />
    @error('code') <div class="error">{{ $message }}</div> @enderror
    <label for="password">Mật khẩu mới</label>
    <input id="password" type="password" name="password" required autocomplete="new-password" />
    @error('password') <div class="error">{{ $message }}</div> @enderror
    <label for="password_confirmation">Nhập lại mật khẩu mới</label>
    <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />
    <button type="submit">Đặt mật khẩu mới</button>
  </form>
  <div class="links"><a href="{{ route('owner-reset.request') }}">Chưa nhận được mã? Gửi lại</a></div>
@endsection
