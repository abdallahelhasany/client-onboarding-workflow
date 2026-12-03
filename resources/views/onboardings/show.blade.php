@extends('layouts.app')
@section('title', $onboarding->client_name)
@section('content')
@php $progress = $onboarding->progressPercent(); @endphp
<div class="pagehead">
  <div>
    <h1>{{ $onboarding->client_name }}</h1>
    <p class="sub">{{ $onboarding->template->name }} &middot; started {{ $onboarding->start_date->toFormattedDateString() }} by {{ $onboarding->starter->name }}</p>
  </div>
  <div style="min-width:220px">
    <div style="display:flex;justify-content:space-between;font-size:12.5px;color:var(--muted);margin-bottom:5px">
      <span>Progress</span><span class="num">{{ $progress }}%</span>
    </div>
    <div class="progress"><span style="width:{{ $progress }}%"></span></div>
    @if($onboarding->status === 'completed')
      <div style="margin-top:8px"><span class="badge ok">Completed {{ $onboarding->completed_at?->toFormattedDateString() }}</span></div>
    @endif
  </div>
</div>

<h2>Stages</h2>
@foreach($onboarding->stages as $stage)
  @php $blocked = ! $stage->isDone() && $stage->isBlocked(); @endphp
  <div class="stage {{ $stage->isDone() ? 'done' : '' }} {{ $blocked ? 'blocked' : '' }}">
    <div class="stage-head">
      <span class="title">{{ $stage->position }}. {{ $stage->name }}</span>
      @if($stage->isDone())
        <span class="badge ok">Done {{ $stage->completed_at->toFormattedDateString() }}</span>
      @elseif($blocked)
        <span class="badge neutral">Blocked by stage {{ $stage->position - 1 >= 1 ? $onboarding->stages->where('position','<',$stage->position)->where('status','!=','done')->first()?->position : '' }}</span>
      @elseif($stage->status === 'in_progress')
        <span class="badge sky">In progress</span>
      @else
        <span class="badge mist">Ready</span>
      @endif
      @if($stage->isOverdue())<span class="badge danger">Overdue</span>@endif
      @if($stage->auto_condition)
        <span class="badge sky">Auto: {{ $stage->auto_condition === 'payment_recorded' ? 'payment' : 'document' }}</span>
      @endif
      <span class="meta" style="margin-left:auto">
        {{ $stage->owner->name }} &middot; due {{ $stage->due_date->toFormattedDateString() }}
      </span>
    </div>

    @if(count($stage->checklist ?? []))
    <div style="margin-top:10px">
      @foreach($stage->checklist as $i => $item)
        <div class="check {{ $item['done'] ? 'done' : '' }}">
          @can('update', $stage)
            @if(! $stage->isDone() && ! $blocked)
            <form method="POST" action="{{ route('stages.checklist.update', $stage) }}">
              @csrf @method('PATCH')
              <input type="hidden" name="index" value="{{ $i }}">
              <input type="hidden" name="done" value="{{ $item['done'] ? 0 : 1 }}">
              <button type="submit" class="btn quiet small" style="padding:2px 6px;border:1px solid var(--line);border-radius:6px;min-width:26px">
                {{ $item['done'] ? '✓' : '' }}
              </button>
            </form>
            @else
              <span style="display:inline-block;width:26px;text-align:center;color:var(--muted)">{{ $item['done'] ? '✓' : '·' }}</span>
            @endif
          @else
            <span style="display:inline-block;width:26px;text-align:center;color:var(--muted)">{{ $item['done'] ? '✓' : '·' }}</span>
          @endcan
          <span class="lbl">{{ $item['label'] }}</span>
          @if($item['done'] && $item['done_at'])
            <span style="color:var(--muted);font-size:12px">{{ \Illuminate\Support\Carbon::parse($item['done_at'])->diffForHumans() }}</span>
          @endif
        </div>
      @endforeach
    </div>
    @endif

    @if($stage->events->isNotEmpty())
    <div class="timeline" style="margin-top:12px">
      @foreach($stage->events->sortByDesc('created_at')->take(4) as $event)
        <div class="ev">
          {{ $event->note ?? ucfirst(str_replace('_',' ',$event->kind)) }}
          <div class="when">{{ $event->actor?->name ?? 'System' }} &middot; {{ $event->created_at->diffForHumans() }}</div>
        </div>
      @endforeach
    </div>
    @endif
  </div>
@endforeach

<div class="grid grid-2">
  <div class="card">
    <h2>Payments</h2>
    @if($onboarding->payments->isEmpty())
      <div class="empty">No payments recorded.</div>
    @else
    <table>
      <thead><tr><th>Amount</th><th>Method</th><th>Reference</th><th>Recorded</th></tr></thead>
      <tbody>
        @foreach($onboarding->payments->sortByDesc('created_at') as $payment)
        <tr>
          <td class="num">{{ number_format($payment->amount_cents / 100, 2) }} {{ $payment->currency }}</td>
          <td>{{ str_replace('_',' ',$payment->method) }}</td>
          <td>{{ $payment->reference ?: '—' }}</td>
          <td style="color:var(--muted);font-size:12.5px">{{ $payment->recorder->name }}<br>{{ $payment->created_at->toFormattedDateString() }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>
    @endif
    @can('recordPayment', $onboarding)
    <form method="POST" action="{{ route('onboardings.payments.store', $onboarding) }}" style="margin-top:16px">
      @csrf
      <div class="grid grid-2">
        <div class="field"><label>Amount</label><input type="number" name="amount" step="0.01" min="0.01" required></div>
        <div class="field"><label>Currency</label><input type="text" name="currency" value="USD" maxlength="3" required></div>
        <div class="field"><label>Method</label>
          <select name="method">@foreach($paymentMethods as $method)<option value="{{ $method }}">{{ str_replace('_',' ',$method) }}</option>@endforeach</select>
        </div>
        <div class="field"><label>Reference</label><input type="text" name="reference" placeholder="Optional"></div>
      </div>
      <button type="submit" class="btn small">Record payment</button>
    </form>
    @endcan
  </div>

  <div class="card">
    <h2>Documents</h2>
    @if($onboarding->documents->isEmpty())
      <div class="empty">No documents uploaded.</div>
    @else
    <table>
      <thead><tr><th>Name</th><th>Size</th><th>Uploaded</th></tr></thead>
      <tbody>
        @foreach($onboarding->documents->sortByDesc('created_at') as $document)
        <tr>
          <td><a href="{{ route('documents.show', $document) }}">{{ $document->name }}</a></td>
          <td class="num">{{ number_format($document->size_bytes / 1024, 1) }} KB</td>
          <td style="color:var(--muted);font-size:12.5px">{{ $document->uploader->name }}<br>{{ $document->created_at->toFormattedDateString() }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>
    @endif
    @can('uploadDocument', $onboarding)
    <form method="POST" action="{{ route('onboardings.documents.store', $onboarding) }}" enctype="multipart/form-data" style="margin-top:16px">
      @csrf
      <div class="field"><label>Name (optional)</label><input type="text" name="name"></div>
      <div class="field"><label>File</label><input type="file" name="file" required></div>
      <button type="submit" class="btn small">Upload document</button>
    </form>
    @endcan
  </div>
</div>
@endsection
