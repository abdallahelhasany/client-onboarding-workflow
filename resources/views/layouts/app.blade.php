<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Onboarding') &middot; Abdallah Elhasany</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Newsreader:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="topbar">
  <a href="{{ route('dashboard') }}" class="wordmark">Abdallah Elhasany</a>
  <span class="product">Client Onboarding</span>
  @auth
  <nav class="topnav">
    <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">Board</a>
    <a href="{{ route('onboardings.index') }}" class="{{ request()->routeIs('onboardings.*') ? 'active' : '' }}">Onboardings</a>
    <a href="{{ route('templates.index') }}" class="{{ request()->routeIs('templates.*') ? 'active' : '' }}">Templates</a>
  </nav>
  <div class="spacer"></div>
  <span class="userchip">{{ auth()->user()->name }}</span>
  <form method="POST" action="{{ route('logout') }}" style="margin:0">
    @csrf
    <button type="submit" class="btn quiet">Log out</button>
  </form>
  @endauth
</header>
<main class="wrap">
  @if(session('status'))<div class="flash">{{ session('status') }}</div>@endif
  @if($errors->any())
    <div class="flash error">
      @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
    </div>
  @endif
  @yield('content')
</main>
<footer class="footer">Abdallah Elhasany | عبدالله الحسني</footer>
</body>
</html>
