@extends('layouts.app')
@section('title', 'Onboardings')
@section('content')
<div class="pagehead">
  <div>
    <h1>Client onboardings</h1>
    <p class="sub">Every pipeline in flight</p>
  </div>
  @can('create', \App\Models\ClientOnboarding::class)
    <a href="{{ route('onboardings.create') }}" class="btn">Start an onboarding</a>
  @endcan
</div>
<div class="card">
  @if($onboardings->isEmpty())
    <div class="empty">No onboardings yet.</div>
  @else
  <table>
    <thead><tr><th>Client</th><th>Template</th><th>Started</th><th>Next step</th><th>Progress</th><th>Status</th></tr></thead>
    <tbody>
      @foreach($onboardings as $onboarding)
        @php $next = $onboarding->nextOpenStage(); @endphp
      <tr>
        <td><a href="{{ route('onboardings.show', $onboarding) }}" style="font-weight:500">{{ $onboarding->client_name }}</a><div style="color:var(--muted);font-size:12px">{{ $onboarding->client_email }}</div></td>
        <td>{{ $onboarding->template->name }}</td>
        <td>{{ $onboarding->start_date->toFormattedDateString() }}</td>
        <td>@if($next){{ $next->name }} <span style="color:var(--muted)">({{ $next->owner->name }})</span>@else<span style="color:var(--muted)">None open</span>@endif</td>
        <td class="num">{{ $onboarding->progressPercent() }}%</td>
        <td>
          @if($onboarding->status === 'completed')<span class="badge ok">Completed</span>
          @elseif($onboarding->overdueStages()->isNotEmpty())<span class="badge danger">Overdue</span>
          @else<span class="badge sky">Active</span>@endif
        </td>
      </tr>
      @endforeach
    </tbody>
  </table>
  {{ $onboardings->links() }}
  @endif
</div>
@endsection
