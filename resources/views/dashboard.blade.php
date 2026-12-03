@extends('layouts.app')
@section('title', 'Board')
@section('content')
<div class="pagehead">
  <div>
    <h1>Team board</h1>
    <p class="sub">Every client onboarding at a glance</p>
  </div>
  @can('create', \App\Models\ClientOnboarding::class)
    <a href="{{ route('onboardings.create') }}" class="btn">Start an onboarding</a>
  @endcan
</div>

<div class="grid grid-3" style="margin-bottom:20px">
  <div class="card stat"><div class="k">{{ $activeCount }}</div><div class="l">Active onboardings</div></div>
  <div class="card stat"><div class="k">{{ $completedCount }}</div><div class="l">Completed</div></div>
  <div class="card stat"><div class="k" style="{{ $overdueCount ? 'color:var(--danger)' : '' }}">{{ $overdueCount }}</div><div class="l">Overdue stages</div></div>
</div>

@if($onboardings->isEmpty())
  <div class="card"><div class="empty">No onboardings yet. Start one from a template.</div></div>
@else
<div class="grid grid-2">
  @foreach($onboardings as $onboarding)
    @php
      $progress = $onboarding->progressPercent();
      $next = $onboarding->nextOpenStage();
      $overdue = $onboarding->overdueStages();
    @endphp
    <div class="card">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px">
        <div>
          <a href="{{ route('onboardings.show', $onboarding) }}" style="font-weight:600;font-size:15.5px;color:var(--brand-ink)">{{ $onboarding->client_name }}</a>
          <div class="sub" style="margin:2px 0 0">{{ $onboarding->template->name }}</div>
        </div>
        @if($onboarding->status === \App\Models\ClientOnboarding::STATUS_COMPLETED)
          <span class="badge ok">Completed</span>
        @elseif($overdue->isNotEmpty())
          <span class="badge danger">{{ $overdue->count() }} overdue</span>
        @else
          <span class="badge sky">Active</span>
        @endif
      </div>
      <div style="margin:14px 0 6px" class="progress"><span style="width:{{ $progress }}%"></span></div>
      <div style="display:flex;justify-content:space-between;font-size:12.5px;color:var(--muted)">
        <span class="num">{{ $progress }}%</span>
        <span>Started {{ $onboarding->start_date->toFormattedDateString() }}</span>
      </div>
      @if($next)
        <div style="margin-top:12px;font-size:13px">
          Next: <strong>{{ $next->name }}</strong> &middot; {{ $next->owner->name }} &middot; due {{ $next->due_date->toFormattedDateString() }}
          @if($next->isOverdue()) <span class="badge danger">overdue</span>@endif
        </div>
      @elseif($onboarding->status !== \App\Models\ClientOnboarding::STATUS_COMPLETED)
        <div style="margin-top:12px;font-size:13px;color:var(--muted)">All remaining stages are blocked.</div>
      @endif
    </div>
  @endforeach
</div>
@endif
@endsection
