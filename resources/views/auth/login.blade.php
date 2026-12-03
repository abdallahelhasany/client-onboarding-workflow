@extends('layouts.app')
@section('title', 'Sign in')
@section('content')
<div class="card login-card">
  <h1 style="font-size:22px">Sign in</h1>
  <p class="sub">Client onboarding workspace</p>
  <form method="POST" action="{{ route('login') }}">
    @csrf
    <div class="field">
      <label for="email">Email</label>
      <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>
    </div>
    <div class="field">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" required>
    </div>
    <div class="field" style="display:flex;align-items:center;gap:8px">
      <input type="checkbox" id="remember" name="remember" style="width:auto">
      <label for="remember" style="margin:0">Remember me</label>
    </div>
    <button type="submit" class="btn" style="width:100%">Sign in</button>
  </form>
  <p class="meta" style="text-align:center;margin:16px 0 0;font-size:12.5px;color:var(--muted)">Demo accounts: abdallahel7asany@gmail.com (admin), sara@example.com (manager), laila@example.com (member). Password: <span style="font-family:ui-monospace,monospace">password</span></p>
</div>
@endsection
