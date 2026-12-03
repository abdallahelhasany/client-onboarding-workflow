@extends('layouts.app')
@section('title', 'Start onboarding')
@section('content')
<div class="pagehead">
  <div>
    <h1>Start an onboarding</h1>
    <p class="sub">Instantiate a template for a new client; due dates follow from the start date</p>
  </div>
</div>
@if($templates->isEmpty())
  <div class="card"><div class="empty">Create a template first.</div></div>
@else
<form method="POST" action="{{ route('onboardings.store') }}">
  @csrf
  <div class="card">
    <div class="grid grid-2">
      <div class="field">
        <label for="client_name">Client name</label>
        <input type="text" id="client_name" name="client_name" value="{{ old('client_name') }}" required>
      </div>
      <div class="field">
        <label for="client_email">Client email</label>
        <input type="email" id="client_email" name="client_email" value="{{ old('client_email') }}" required>
      </div>
      <div class="field">
        <label for="start_date">Start date</label>
        <input type="date" id="start_date" name="start_date" value="{{ old('start_date', now()->toDateString()) }}" required>
      </div>
      <div class="field">
        <label for="onboarding_template_id">Template</label>
        <select id="onboarding_template_id" name="onboarding_template_id" onchange="window.location='{{ route('onboardings.create') }}?template='+this.value" required>
          @foreach($templates as $template)
            <option value="{{ $template->id }}" @selected((string) request('template', old('onboarding_template_id', $templates->first()->id)) === (string) $template->id)>{{ $template->name }}</option>
          @endforeach
        </select>
      </div>
    </div>
  </div>

  @php $selected = $templates->firstWhere('id', (int) request('template', old('onboarding_template_id', $templates->first()->id))) ?? $templates->first(); @endphp
  <h2>Stage owners for &ldquo;{{ $selected->name }}&rdquo;</h2>
  <div class="card">
    <table>
      <thead><tr><th>#</th><th>Stage</th><th>Due</th><th>Owner</th></tr></thead>
      <tbody>
        @foreach($selected->stages as $stage)
        <tr>
          <td class="num">{{ $stage->position }}</td>
          <td style="font-weight:500">{{ $stage->name }}</td>
          <td style="color:var(--muted)">start + {{ $stage->offset_days }}d</td>
          <td>
            <select name="owners[{{ $stage->id }}]">
              <option value="">{{ $stage->defaultOwner?->name ? $stage->defaultOwner->name.' (default)' : 'Me (default)' }}</option>
              @foreach($users as $user)
                <option value="{{ $user->id }}">{{ $user->name }}</option>
              @endforeach
            </select>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  <button type="submit" class="btn">Start onboarding</button>
  <a href="{{ route('onboardings.index') }}" class="btn quiet">Cancel</a>
</form>
@endif
@endsection
