@extends('layouts.app')
@section('title', 'New template')
@section('content')
<div class="pagehead">
  <div>
    <h1>New template</h1>
    <p class="sub">Ordered stages; each due date is the client start date plus its offset in days</p>
  </div>
</div>
<form method="POST" action="{{ route('templates.store') }}">
  @csrf
  <div class="card">
    <div class="field">
      <label for="name">Template name</label>
      <input type="text" id="name" name="name" value="{{ old('name') }}" required>
    </div>
    <div class="field" style="margin-bottom:0">
      <label for="description">Description</label>
      <textarea id="description" name="description" rows="2">{{ old('description') }}</textarea>
    </div>
  </div>

  <h2>Stages</h2>
  @php $oldStages = old('stages', [['name'=>'','offset_days'=>0,'default_owner_id'=>'','auto_condition'=>'','checklist'=>'']]); @endphp
  @foreach($oldStages as $i => $stage)
  <div class="card">
    <div class="grid grid-2">
      <div class="field">
        <label>Stage {{ $i + 1 }} name</label>
        <input type="text" name="stages[{{ $i }}][name]" value="{{ $stage['name'] ?? '' }}" placeholder="e.g. Contract signed">
      </div>
      <div class="field">
        <label>Due offset (days from start)</label>
        <input type="number" name="stages[{{ $i }}][offset_days]" value="{{ $stage['offset_days'] ?? 0 }}" min="0">
      </div>
      <div class="field">
        <label>Default owner</label>
        <select name="stages[{{ $i }}][default_owner_id]">
          <option value="">Whoever starts the onboarding</option>
          @foreach($users as $user)
            <option value="{{ $user->id }}" @selected(($stage['default_owner_id'] ?? '') == $user->id)>{{ $user->name }}</option>
          @endforeach
        </select>
      </div>
      <div class="field">
        <label>Automatic advance (optional)</label>
        <select name="stages[{{ $i }}][auto_condition]">
          <option value="">Manual only</option>
          <option value="payment_recorded" @selected(($stage['auto_condition'] ?? '') === 'payment_recorded')>When a payment is recorded</option>
          <option value="document_uploaded" @selected(($stage['auto_condition'] ?? '') === 'document_uploaded')>When a document is uploaded</option>
        </select>
      </div>
    </div>
    <div class="field" style="margin-bottom:0">
      <label>Checklist (one item per line)</label>
      <textarea name="stages[{{ $i }}][checklist]" rows="3" placeholder="Contract draft sent&#10;Contract countersigned">{{ $stage['checklist'] ?? '' }}</textarea>
    </div>
  </div>
  @endforeach
  <p class="sub" style="margin-top:0">To add more stages, submit once with all current rows filled; validation keeps your input.</p>
  <button type="submit" class="btn">Create template</button>
  <a href="{{ route('templates.index') }}" class="btn quiet">Cancel</a>
</form>
@endsection
