@extends('layout')
@section('content')
<div class="border-bottom mb-3 pt-3 pb-2 event-title">
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="h2">{{ $event->name }}</h1>
        <a href="{{ route('events.edit', $event->id) }}" class="btn btn-sm btn-outline-secondary">Edit event</a>
    </div>
    <span class="h6">{{ \Carbon\Carbon::parse($event->date)->format('F j, Y') }}</span>
</div>
@php($head = fn ($type) => '<div id="'.$type.'" class="d-flex justify-content-between align-items-center mb-3 pt-3 pb-2"><h2 class="h4">'.ucfirst($type).'</h2><a class="btn btn-sm btn-outline-secondary" href="'.route('resource.create', [$event->id, $type]).'">Create new '.rtrim($type, 's').'</a></div>')
@php($edit = fn ($type, $id) => route('resource.edit', [$event->id, $type, $id]))

{!! $head('tickets') !!}
<div class="row tickets">
    @foreach($tickets as $t)
    <div class="col-md-4"><div class="card mb-4 shadow-sm"><div class="card-body">
        <h5 class="card-title"><a href="{{ $edit('tickets', $t->id) }}">{{ $t->name }}</a></h5>
        <p class="card-text">{{ (float) $t->cost }}.-</p>
        <p class="card-text">{{ $t->description() ?? "\u{00A0}" }}</p>
    </div></div></div>
    @endforeach
</div>

{!! $head('sessions') !!}
<div class="table-responsive sessions"><table class="table table-striped">
    <thead><tr><th>Time</th><th>Type</th><th class="w-100">Title</th><th>Speaker</th><th>Channel</th></tr></thead>
    <tbody>
    @foreach($sessions as $s)
    <tr>
        <td class="text-nowrap">{{ $s->start->format('H:i') }} - {{ $s->end->format('H:i') }}</td>
        <td>{{ ucfirst($s->type) }}</td>
        <td><a href="{{ $edit('sessions', $s->id) }}">{{ $s->title }}</a></td>
        <td class="text-nowrap">{{ $s->speaker }}</td>
        <td class="text-nowrap">{{ $s->room->channel->name }} / {{ $s->room->name }}</td>
    </tr>
    @endforeach
    </tbody>
</table></div>

{!! $head('channels') !!}
<div class="row channels">
    @foreach($channels as $c)
    <div class="col-md-4"><div class="card mb-4 shadow-sm"><div class="card-body">
        <h5 class="card-title"><a href="{{ $edit('channels', $c->id) }}">{{ $c->name }}</a></h5>
        <p class="card-text">{{ $c->sessions_count }} {{ \Illuminate\Support\Str::plural('session', $c->sessions_count) }}, {{ $c->rooms_count }} {{ \Illuminate\Support\Str::plural('room', $c->rooms_count) }}</p>
    </div></div></div>
    @endforeach
</div>

{!! $head('rooms') !!}
<div class="table-responsive rooms"><table class="table table-striped">
    <thead><tr><th>Name</th><th>Capacity</th></tr></thead>
    <tbody>
    @foreach($rooms as $r)
    <tr><td><a href="{{ $edit('rooms', $r->id) }}">{{ $r->name }}</a></td><td>{{ number_format($r->capacity) }}</td></tr>
    @endforeach
    </tbody>
</table></div>
@endsection
