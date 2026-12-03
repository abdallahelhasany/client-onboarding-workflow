@extends('layouts.app')
@section('title', '404')
@section('content')
<div class="card" style="text-align:center;padding:64px 26px">
  <h1 style="font-size:40px;margin-bottom:8px">404</h1>
  <p class="sub">@switch(404)
    @case(403) You do not have access to this page. @break
    @case(404) This page could not be found. @break
    @case(419) Your session expired. Try again. @break
    @case(429) Too many requests. Give it a moment. @break
    @case(503) The service is temporarily unavailable. @break
    @default Something went wrong on our side.
  @endswitch</p>
  <a href="{{ url('/') }}" class="btn secondary">Back to the board</a>
</div>
@endsection
