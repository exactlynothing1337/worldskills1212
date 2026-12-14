@extends('layout')
@section('content')
<div class="border-bottom mb-3 pt-3 pb-2">
    <h1 class="h2">{{ $event->name }}</h1>
    <span class="h6">{{ \Carbon\Carbon::parse($event->date)->format('F j, Y') }}</span>
</div>
<h2 class="h4 pt-3">Room Capacity</h2>
<div style="height:480px"><canvas id="chart"></canvas></div>
@endsection
@push('scripts')
<script src="{{ asset('assets/chart.umd.js') }}"></script>
<script>
    const rows = @json($rows);
    new Chart(document.getElementById('chart'), {
        type: 'bar',
        data: {
            labels: rows.map(r => r.title),
            datasets: [
                {label: 'Attendees', data: rows.map(r => r.attendees), backgroundColor: rows.map(r => r.attendees > r.capacity ? '#f1a7a2' : '#cbe0ad')},
                {label: 'Capacity', data: rows.map(r => r.capacity), backgroundColor: '#a5cbf5'},
            ],
        },
        options: {
            maintainAspectRatio: false,
            plugins: {legend: {position: 'right', labels: {generateLabels: () => [
                {text: 'Attendees', fillStyle: '#cbe0ad', datasetIndex: 0}, {text: 'Capacity', fillStyle: '#a5cbf5', datasetIndex: 1}]}}},
            scales: {x: {title: {display: true, text: 'Sessions'}}, y: {beginAtZero: true, title: {display: true, text: 'Capacity'}}},
        },
    });
</script>
@endpush
