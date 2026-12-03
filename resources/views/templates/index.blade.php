@extends('layouts.app')
@section('title', 'Templates')
@section('content')
<div class="pagehead">
  <div>
    <h1>Onboarding templates</h1>
    <p class="sub">Reusable pipelines for new clients</p>
  </div>
  @can('create', \App\Models\OnboardingTemplate::class)
    <a href="{{ route('templates.create') }}" class="btn">New template</a>
  @endcan
</div>
<div class="card">
  @if($templates->isEmpty())
    <div class="empty">No templates yet.</div>
  @else
  <table>
    <thead><tr><th>Name</th><th>Stages</th><th>Onboardings</th><th>Status</th><th></th></tr></thead>
    <tbody>
      @foreach($templates as $template)
      <tr>
        <td><a href="{{ route('templates.show', $template) }}" style="font-weight:500">{{ $template->name }}</a></td>
        <td class="num">{{ $template->stages_count }}</td>
        <td class="num">{{ $template->onboardings_count }}</td>
        <td>@if($template->is_active)<span class="badge ok">Active</span>@else<span class="badge neutral">Archived</span>@endif</td>
        <td style="text-align:right"><a class="btn secondary small" href="{{ route('onboardings.create', ['template' => $template->id]) }}">Use</a></td>
      </tr>
      @endforeach
    </tbody>
  </table>
  @endif
</div>
@endsection
