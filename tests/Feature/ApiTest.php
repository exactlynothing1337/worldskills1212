<?php

$url = '/api/v1/organizers/demo1/events/future';
$login = fn ($t, $i = 1) => $t->postJson('/api/v1/login', ['lastname' => "L$i", 'registration_code' => "CODE0$i"])->json('token');

it('lists only upcoming events', function () {
    $this->getJson('/api/v1/events')->assertOk()->assertJsonCount(1, 'events')
        ->assertJsonPath('events.0.organizer.slug', 'demo1');
});

it('returns event details and 404 messages', function () use ($url) {
    $this->getJson($url)->assertOk()->assertJsonPath('channels.0.rooms.0.sessions.0.cost', null)
        ->assertJsonPath('tickets.0.description', null)->assertJsonPath('tickets.1.description', '1 tickets available');
    $this->getJson('/api/v1/organizers/demo2/events/future')->assertNotFound()->assertExactJson(['message' => 'Event not found']);
    $this->getJson('/api/v1/organizers/nobody/events/future')->assertNotFound()->assertExactJson(['message' => 'Organizer not found']);
});

it('logs in and out', function () use ($login) {
    $this->postJson('/api/v1/login', ['lastname' => 'L1', 'registration_code' => 'bad'])
        ->assertUnauthorized()->assertExactJson(['message' => 'Invalid login']);
    $token = $login($this);
    expect($token)->toBe(md5('user1'));
    $this->postJson("/api/v1/logout?token=$token")->assertOk()->assertExactJson(['message' => 'Logout success']);
    $this->postJson("/api/v1/logout?token=$token")->assertUnauthorized()->assertExactJson(['message' => 'Invalid token']);
});

it('registers for an event and checks ticket limits', function () use ($url, $login) {
    $this->postJson("$url/registration", ['ticket_id' => 2])->assertUnauthorized()->assertJson(['message' => 'User not logged in']);
    $first = $login($this);
    $this->postJson("$url/registration?token=$first", ['ticket_id' => 2, 'session_ids' => [1]])
        ->assertOk()->assertExactJson(['message' => 'Registration successful']);
    $this->postJson("$url/registration?token=$first", ['ticket_id' => 1])->assertJson(['message' => 'User already registered']);
    $second = $login($this, 2);
    $this->postJson("$url/registration?token=$second", ['ticket_id' => 2])->assertJson(['message' => 'Ticket is no longer available']);
    $this->getJson("/api/v1/registrations?token=$first")->assertOk()->assertJsonPath('registrations.0.session_ids', [1]);
});
