@extends('layout')
@section('content')
<div class="border-bottom mb-3 pt-3 pb-2">
    <h1 class="h2">{{ $event?->name ?? 'Manage Events' }}</h1>
    @if($event)<span class="h6">{{ \Carbon\Carbon::parse($event->date)->format('F j, Y') }}</span>@endif
</div>
<h2 class="h4 mb-3 pt-3">{{ $heading }}</h2>
<form method="post" action="{{ $action }}" novalidate>
    @csrf
    @if(str_starts_with($heading, 'Edit')) @method('PUT') @endif
    @foreach($fields as $f)
    @php([$name, $label, $kind, $value] = $f)
    @php($value = old($name, $value))
    @php($class = 'form-control'.($errors->has($name) ? ' is-invalid' : ''))
    <div class="row"><div class="col-12 {{ $kind === 'textarea' ? '' : 'col-lg-4' }} mb-3">
        <label for="f-{{ $name }}">{{ $label }}</label>
        @if($kind === 'select')
            <select class="{{ $class }}" id="f-{{ $name }}" name="{{ $name }}">
                @foreach($f[4] as $key => $option)<option value="{{ $key }}" @selected((string) $key === (string) $value)>{{ $option }}</option>@endforeach
            </select>
        @elseif($kind === 'textarea')
            <textarea class="{{ $class }}" id="f-{{ $name }}" name="{{ $name }}" rows="5">{{ $value }}</textarea>
        @elseif($kind === 'date' || $kind === 'datetime')
            <div class="input-group">
                <input type="text" class="{{ $class }}" id="f-{{ $name }}" name="{{ $name }}" value="{{ $value }}" data-picker="{{ $kind }}" placeholder="{{ $kind === 'date' ? 'yyyy-mm-dd' : 'yyyy-mm-dd HH:MM' }}">
                <div class="input-group-append"><button type="button" class="btn btn-outline-secondary" title="Open calendar">&#128197;</button></div>
            </div>
        @else
            <input type="{{ $kind }}" class="{{ $class }}" id="f-{{ $name }}" name="{{ $name }}" value="{{ $value }}">
        @endif
        @error($name)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div></div>
    @endforeach
    <hr class="mb-4">
    <button class="btn btn-primary">{{ $submit }}</button>
    <a href="{{ $cancel }}" class="btn btn-link">Cancel</a>
</form>
@endsection
