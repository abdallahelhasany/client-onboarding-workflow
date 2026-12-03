@extends('layouts.app')
@section('title', $template->name)
@section('content')
<div class="pagehead">
  <div>
    <h1>{{ $template->name }}</h1>
    <p class="sub">{{ $template->description ?: 'Onboarding template' }}</p>
  </div>
  @can('create', \App\Models\ClientOnboarding::class)
    <a href="{{ route('onboardings.create', ['template' => $template->id]) }}" class="btn">Start an onboarding</a>
  @endcan
</div>
<div class="card">
  <h2>Stages</h2>
  <table>
    <thead><tr><th>#</th><th>Stage</th><th>Due</th><th>Default owner</th><th>Advance</th><th>Checklist</th></tr></thead>
    <tbody>
      @foreach($template->stages as $stage)
      <tr>
        <td class="num">{{ $stage->position }}</td>
        <td style="font-weight:500">{{ $stage->name }}</td>
        <td>Start + {{ $stage->offset_days }}d</td>
        <td>{{ $stage->defaultOwner?->name ?? 'Starter' }}</td>
        <td>
          @if($stage->auto_condition === 'payment_recorded')<span class="badge sky">Auto: payment</span>
          @elseif($stage->auto_condition === 'document_uploaded')<span class="badge sky">Auto: document</span>
          @else<span class="badge neutral">Manual</span>@endif
        </td>
        <td class="num">{{ count($stage->checklist ?? []) }} items</td>
      </tr>
      @endforeach
    </tbody>
  </table>
</div>
<div class="card">
  <h2>Recent onboardings</h2>
  @if($template->onboardings->isEmpty())
    <div class="empty">Not used yet.</div>
  @else
  <table>
    <thead><tr><th>Client</th><th>Started</th><th>Progress</th><th>Status</th></tr></thead>
    <tbody>
      @foreach($template->onboardings as $onboarding)
      <tr>
        <td><a href="{{ route('onboardings.show', $onboarding) }}">{{ $onboarding->client_name }}</a></td>
        <td>{{ $onboarding->start_date->toFormattedDateString() }}</td>
        <td class="num">{{ $onboarding->progressPercent() }}%</td>
        <td>@if($onboarding->status === 'completed')<span class="badge ok">Completed</span>@else<span class="badge sky">Active</span>@endif</td>
      </tr>
      @endforeach
    </tbody>
  </table>
  @endif
</div>
@endsection
