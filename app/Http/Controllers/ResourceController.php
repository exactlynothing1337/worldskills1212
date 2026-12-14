<?php
namespace App\Http\Controllers;
use App\Models\Session;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Create / update of tickets, channels, rooms and sessions of one event. */
class ResourceController extends Controller
{
    public function create(Request $request, int $event, string $type) { return $this->form($request, $event, $type); }
    public function edit(Request $request, int $event, string $type, int $id) { return $this->form($request, $event, $type, $id); }
    public function store(Request $request, int $event, string $type) { return $this->save($request, $event, $type); }
    public function update(Request $request, int $event, string $type, int $id) { return $this->save($request, $event, $type, $id); }

    private function find($event, string $type, ?int $id)
    {
        $query = match ($type) {
            'tickets' => $event->tickets(),
            'channels' => $event->channels(),
            'rooms' => $event->rooms()->select('rooms.*'),
            'sessions' => $event->sessions(),
        };
        return $id ? $query->findOrFail($id) : $query->getModel()->newInstance();
    }

    private function form(Request $request, int $eventId, string $type, ?int $id = null)
    {
        $event = $this->own($request, $eventId);
        $m = $this->find($event, $type, $id);
        $name = rtrim($type, 's');
        $fields = match ($type) {
            'channels' => [['name', 'Name', 'text', $m->name]],
            'rooms' => [
                ['name', 'Name', 'text', $m->name],
                ['channel', 'Channel', 'select', $m->channel_id, $event->channels->pluck('name', 'id')],
                ['capacity', 'Capacity', 'number', $m->capacity],
            ],
            'tickets' => [
                ['name', 'Name', 'text', $m->name],
                ['cost', 'Cost', 'number', $m->cost ?? 0],
                ['special_validity', 'Special Validity', 'select', $m->rule()['type'] ?? '',
                    ['' => 'None', 'amount' => 'Limited amount', 'date' => 'Purchaseable till date']],
                ['amount', 'Maximum amount of tickets to be sold', 'number', $m->rule()['amount'] ?? 0],
                ['valid_until', 'Tickets can be sold until', 'datetime', $m->rule()['date'] ?? ''],
            ],
            'sessions' => [
                ['type', 'Type', 'select', $m->type, ['talk' => 'Talk', 'workshop' => 'Workshop']],
                ['title', 'Title', 'text', $m->title],
                ['speaker', 'Speaker', 'text', $m->speaker],
                ['room', 'Room', 'select', $m->room_id,
                    $event->rooms->load('channel')->mapWithKeys(fn ($r) => [$r->id => "$r->name / {$r->channel->name}"])],
                ['cost', 'Cost', 'number', $m->cost ?? 0],
                ['start', 'Start', 'datetime', $m->start?->format('Y-m-d H:i')],
                ['end', 'End', 'datetime', $m->end?->format('Y-m-d H:i')],
                ['description', 'Description', 'textarea', $m->description],
            ],
        };
        return view('form', [
            'event' => $event, 'fields' => $fields, 'submit' => "Save $name",
            'heading' => ($id ? 'Edit ' : 'Create new ').$name,
            'action' => $id ? route('resource.update', [$event->id, $type, $id]) : route('resource.store', [$event->id, $type]),
            'cancel' => route('events.show', $event->id),
        ]);
    }

    private function save(Request $request, int $eventId, string $type, ?int $id = null)
    {
        $event = $this->own($request, $eventId);
        $m = $this->find($event, $type, $id);
        $messages = ['required' => ':Attribute is required.', 'required_if' => ':Attribute is required.'];
        $text = 'required|string|max:45';

        $data = $request->validate(match ($type) {
            'channels' => ['name' => $text],
            'rooms' => [
                'name' => $text,
                'channel' => ['required', Rule::in($event->channels->pluck('id'))],
                'capacity' => 'required|integer|min:1',
            ],
            'tickets' => [
                'name' => $text,
                'cost' => 'required|numeric|min:0|max:9999999',
                'special_validity' => 'nullable|in:amount,date',
                'amount' => 'nullable|required_if:special_validity,amount|integer|min:1',
                'valid_until' => 'nullable|required_if:special_validity,date|date_format:Y-m-d H:i,Y-m-d',
            ],
            'sessions' => [
                'type' => 'required|in:talk,workshop',
                'title' => 'required|string|max:255',
                'speaker' => $text,
                'room' => ['required', Rule::in($event->rooms->pluck('id'))],
                'cost' => 'nullable|numeric|min:0|max:9999999',
                'start' => 'required|date_format:Y-m-d H:i',
                'end' => 'required|date_format:Y-m-d H:i|after:start',
                'description' => 'required|string',
            ],
        }, $messages);

        if ($type === 'rooms') {
            $data['channel_id'] = $data['channel'];
            unset($data['channel']);
        } elseif ($type === 'tickets') {
            $data = [
                'event_id' => $event->id, 'name' => $data['name'], 'cost' => $data['cost'],
                'special_validity' => match ($data['special_validity'] ?? null) {
                    'amount' => json_encode(['type' => 'amount', 'amount' => (int) $data['amount']]),
                    'date' => json_encode(['type' => 'date', 'date' => $data['valid_until']]),
                    default => null,
                },
            ];
        } elseif ($type === 'channels') {
            $data['event_id'] = $event->id;
        } else {
            $data['room_id'] = $data['room'];
            unset($data['room']);
            $data['cost'] = ($data['cost'] ?? 0) ?: null;
            $busy = Session::where('room_id', $data['room_id'])->where('id', '!=', $id ?? 0)
                ->where('start', '<', $data['end'].':00')->where('end', '>', $data['start'].':00')->exists();
            if ($busy) {
                return back()->withInput()->withErrors(['room' => 'Room already booked during this time']);
            }
        }
        $m->fill($data)->save();

        return redirect()->route('events.show', $event->id)
            ->with('success', ucfirst(rtrim($type, 's')).' successfully '.($id ? 'updated' : 'created'));
    }
}
