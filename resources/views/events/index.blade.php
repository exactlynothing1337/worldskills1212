@extends('layout')
@section('content')
<div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Manage Events</h1>
    <a href="{{ route('events.create') }}" class="btn btn-sm btn-outline-secondary">Create new event</a>
</div>
<div class="row events">
    @foreach($events as $e)
    <div class="col-md-4"><div class="card mb-4 shadow-sm">
        <a href="{{ route('events.show', $e->id) }}" class="btn text-left event"><div class="card-body">
            <h5 class="card-title">{{ $e->name }}</h5>
            <p class="card-subtitle">{{ \Carbon\Carbon::parse($e->date)->format('F j, Y') }}</p>
            <hr>
            <p class="card-text">{{ number_format($e->registrations_count) }} registrations</p>
        </div></a>
    </div></div>
    @endforeach
</div>
@endsection
