<?php
namespace App\Http\Controllers;
use App\Models\{Attendee, Event, Organizer, Registration, Ticket};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApiController extends Controller
{
    public function events()
    {
        $events = Event::with('organizer')->whereDate('date', '>=', today())->orderBy('date')->orderBy('id')->get();
        return response()->json(['events' => $events->map(fn ($e) => $this->summary($e))]);
    }

    public function event(string $organizer, string $event)
    {
        [$e, $error] = $this->findEvent($organizer, $event);
        if ($error) return $error;
        $e->load('channels.rooms.sessions', 'tickets');

        return response()->json([
            'id' => $e->id, 'name' => $e->name, 'slug' => $e->slug, 'date' => $e->date,
            'channels' => $e->channels->map(fn ($c) => [
                'id' => $c->id, 'name' => $c->name,
                'rooms' => $c->rooms->map(fn ($r) => [
                    'id' => $r->id, 'name' => $r->name,
                    'sessions' => $r->sessions->sortBy('start')->values()->map(fn ($s) => [
                        'id' => $s->id, 'title' => $s->title, 'description' => $s->description, 'speaker' => $s->speaker,
                        'start' => $s->start->format('Y-m-d H:i:s'), 'end' => $s->end->format('Y-m-d H:i:s'),
                        'type' => $s->type, 'cost' => $s->cost === null ? null : (float) $s->cost,
                    ]),
                ]),
            ]),
            'tickets' => $e->tickets->map(fn ($t) => [
                'id' => $t->id, 'name' => $t->name, 'description' => $t->description(),
                'cost' => (float) $t->cost, 'available' => $t->available(),
            ]),
        ]);
    }

    public function login(Request $request)
    {
        $lastname = $request->input('lastname');
        $code = $request->input('registration_code');
        $attendee = is_string($lastname) && is_string($code)
            ? Attendee::where('lastname', $lastname)->where('registration_code', $code)->first() : null;
        if (!$attendee) return $this->message('Invalid login', 401);

        $attendee->update(['login_token' => md5($attendee->username)]); // token format required by the task
        return response()->json([
            ...$attendee->only('firstname', 'lastname', 'username', 'email'),
            'token' => $attendee->login_token,
        ]);
    }

    public function logout(Request $request)
    {
        $attendee = $this->attendee($request);
        if (!$attendee) return $this->message('Invalid token', 401);
        $attendee->update(['login_token' => '']);
        return $this->message('Logout success');
    }

    public function register(Request $request, string $organizer, string $event)
    {
        $attendee = $this->attendee($request);
        if (!$attendee) return $this->message('User not logged in', 401);
        [$e, $error] = $this->findEvent($organizer, $event);
        if ($error) return $error;

        return DB::transaction(function () use ($request, $attendee, $e) {
            Attendee::lockForUpdate()->find($attendee->id); // no double registration
            if (Registration::where('attendee_id', $attendee->id)->whereIn('ticket_id', $e->tickets()->pluck('id'))->exists()) {
                return $this->message('User already registered', 401);
            }
            $ticket = Ticket::where('event_id', $e->id)->lockForUpdate()->find((int) $request->input('ticket_id'));
            if (!$ticket || !$ticket->available()) return $this->message('Ticket is no longer available', 401);

            $ids = $request->input('session_ids') ?? [];
            $valid = is_array($ids) ? $e->sessions()->where('type', 'workshop')->whereIn('id', $ids)->pluck('id') : null;
            if ($valid === null || $valid->count() !== count(array_unique($ids))) {
                // talks are included in the ticket, so they are accepted but not stored
                if (!is_array($ids) || $e->sessions()->whereIn('id', $ids)->count() !== count(array_unique($ids))) {
                    return $this->message('Invalid sessions', 422);
                }
            }
            $registration = Registration::create([
                'attendee_id' => $attendee->id, 'ticket_id' => $ticket->id, 'registration_time' => now(),
            ]);
            $registration->sessions()->attach($valid);
            return $this->message('Registration successful');
        });
    }

    public function registrations(Request $request)
    {
        $attendee = $this->attendee($request);
        if (!$attendee) return $this->message('User not logged in', 401);
        $list = Registration::where('attendee_id', $attendee->id)->with('sessions', 'ticket')->orderBy('id')->get();
        $events = Event::with('organizer')->findMany($list->pluck('ticket.event_id'))->keyBy('id');

        return response()->json(['registrations' => $list->map(fn ($r) => [
            'event' => $this->summary($events[$r->ticket->event_id]),
            'session_ids' => $r->sessions->pluck('id')->sort()->values(),
        ])]);
    }

    private function summary(Event $e): array
    {
        return ['id' => $e->id, 'name' => $e->name, 'slug' => $e->slug, 'date' => $e->date,
            'organizer' => $e->organizer->only('id', 'name', 'slug')];
    }

    private function findEvent(string $organizer, string $event): array
    {
        $o = Organizer::where('slug', $organizer)->first();
        if (!$o) return [null, $this->message('Organizer not found', 404)];
        $e = $o->events()->where('slug', $event)->first();
        return $e ? [$e, null] : [null, $this->message('Event not found', 404)];
    }

    private function attendee(Request $request): ?Attendee
    {
        $token = $request->query('token');
        return is_string($token) && $token !== '' ? Attendee::where('login_token', $token)->first() : null;
    }

    private function message(string $text, int $status = 200)
    {
        return response()->json(['message' => $text], $status);
    }
}
