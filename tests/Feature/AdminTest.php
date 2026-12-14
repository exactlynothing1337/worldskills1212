<?php
use App\Models\Organizer;

it('signs organizers in', function () {
    $this->post('/login', ['email' => 'demo1@worldskills.org', 'password' => 'x'])->assertSessionHas('error', 'Email or password not correct');
    $this->post('/login', ['email' => 'demo1@worldskills.org', 'password' => 'demopass1'])->assertRedirect('/events');
});

it('renders pages and isolates tenants', function () {
    $this->actingAs(Organizer::find(1));
    foreach (['/events', '/events/create', '/events/1', '/events/1/edit', '/events/1/reports',
        '/events/1/sessions/create', '/events/1/sessions/1/edit', '/events/1/tickets/2/edit', '/events/1/rooms/1/edit', '/events/1/channels/create'] as $page) {
        $this->get($page)->assertOk();
    }
    $this->actingAs(Organizer::find(2));
    $this->get('/events/1')->assertNotFound();
    $this->put('/events/1', [])->assertNotFound();
    $this->post('/events/1/channels', ['name' => 'x'])->assertNotFound();
});

it('validates slug and room booking', function () {
    $this->actingAs(Organizer::find(1));
    $this->post('/events', ['name' => 'n', 'slug' => 'future', 'date' => '2030-01-01'])->assertSessionHasErrors(['slug' => 'Slug is already used']);
    $start = now()->addMonth()->format('Y-m-d').' 10:30';
    $this->post('/events/1/sessions', ['type' => 'talk', 'title' => 't', 'speaker' => 's', 'room' => 1, 'start' => $start,
        'end' => substr($start, 0, 10).' 12:00', 'description' => 'd'])->assertSessionHasErrors(['room' => 'Room already booked during this time']);
});
