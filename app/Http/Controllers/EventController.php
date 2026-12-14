<?php
namespace App\Http\Controllers;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $events = $request->user()->events()->withCount('registrations')->orderBy('date')->get();
        return view('events.index', compact('events'));
    }

    public function create() { return $this->form(new Event); }
    public function edit(Request $request, int $event) { return $this->form($this->own($request, $event)); }

    public function show(Request $request, int $event)
    {
        $event = $this->own($request, $event);
        return view('events.show', [
            'event' => $event,
            'tickets' => $event->tickets,
            'sessions' => $event->sessions()->with('room.channel')->orderBy('start')->get(),
            'channels' => $event->channels()->withCount(['sessions', 'rooms'])->get(),
            'rooms' => $event->rooms,
        ]);
    }

    public function store(Request $request)
    {
        $event = $request->user()->events()->create($this->data($request));
        return redirect()->route('events.show', $event->id)->with('success', 'Event successfully created');
    }

    public function update(Request $request, int $event)
    {
        $event = $this->own($request, $event);
        $event->update($this->data($request, $event));
        return redirect()->route('events.show', $event->id)->with('success', 'Event successfully updated');
    }

    public function report(Request $request, int $event)
    {
        $event = $this->own($request, $event);
        $total = $event->registrations()->count(); // talks need no sign-up: everyone may attend
        $rows = $event->sessions()->with('room')->orderBy('start')->get()->map(fn ($s) => [
            'title' => $s->title,
            'capacity' => (int) $s->room->capacity,
            'attendees' => $s->type === 'talk' ? $total
                : \DB::table('session_registrations')->where('session_id', $s->id)->count(),
        ]);
        return view('reports.index', compact('event', 'rows'));
    }

    private function form(Event $event)
    {
        return view('form', [
            'event' => $event->exists ? $event : null,
            'heading' => $event->exists ? 'Edit event' : 'Create new event',
            'submit' => 'Save event',
            'action' => $event->exists ? route('events.update', $event->id) : route('events.store'),
            'cancel' => $event->exists ? route('events.show', $event->id) : route('events.index'),
            'fields' => [
                ['name', 'Name', 'text', $event->name],
                ['slug', 'Slug', 'text', $event->slug],
                ['date', 'Date', 'date', $event->date],
            ],
        ]);
    }

    private function data(Request $request, ?Event $event = null): array
    {
        $slug = 'Slug must not be empty and only contain a-z, 0-9 and \'-\'';
        return $request->validate([
            'name' => 'required|string|max:45',
            'slug' => ['bail', 'required', 'regex:/^[a-z0-9-]+\z/', 'max:45',
                Rule::unique('events')->where('organizer_id', $request->user()->id)->ignore($event?->id)],
            'date' => 'required|date_format:Y-m-d',
        ], ['slug.required' => $slug, 'slug.regex' => $slug, 'slug.unique' => 'Slug is already used']);
    }
}
