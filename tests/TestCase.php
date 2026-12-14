<?php
namespace Tests;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\{DB, Schema};

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // same tables as db-dump.sql
        foreach ([
            'organizers' => 'name, slug, email, password_hash',
            'events' => 'organizer_id int, name, slug, date',
            'channels' => 'event_id int, name',
            'rooms' => 'channel_id int, name, capacity int',
            'sessions' => 'room_id int, title, description, speaker, start, end, type, cost',
            'event_tickets' => 'event_id int, name, cost, special_validity',
            'attendees' => 'firstname, lastname, username, email, registration_code, login_token',
            'registrations' => 'attendee_id int, ticket_id int, registration_time',
            'session_registrations' => 'registration_id int, session_id int',
        ] as $table => $columns) {
            DB::statement("create table $table (id integer primary key autoincrement, $columns)");
        }
        $future = now()->addMonth()->format('Y-m-d');
        DB::table('organizers')->insert([
            ['name' => 'Org1', 'slug' => 'demo1', 'email' => 'demo1@worldskills.org', 'password_hash' => bcrypt('demopass1')],
            ['name' => 'Org2', 'slug' => 'demo2', 'email' => 'demo2@worldskills.org', 'password_hash' => bcrypt('demopass2')],
        ]);
        DB::table('events')->insert([
            ['organizer_id' => 1, 'name' => 'Future', 'slug' => 'future', 'date' => $future],
            ['organizer_id' => 1, 'name' => 'Past', 'slug' => 'past', 'date' => '2019-01-01'],
        ]);
        DB::table('channels')->insert(['event_id' => 1, 'name' => 'Main']);
        DB::table('rooms')->insert(['channel_id' => 1, 'name' => 'A', 'capacity' => 10]);
        DB::table('sessions')->insert(['room_id' => 1, 'title' => 'W', 'description' => 'd', 'speaker' => 's',
            'start' => "$future 10:00:00", 'end' => "$future 11:00:00", 'type' => 'workshop', 'cost' => null]);
        DB::table('event_tickets')->insert([
            ['event_id' => 1, 'name' => 'Normal', 'cost' => 100, 'special_validity' => null],
            ['event_id' => 1, 'name' => 'One', 'cost' => 50, 'special_validity' => '{"type":"amount","amount":1}'],
        ]);
        foreach ([1, 2] as $i) {
            DB::table('attendees')->insert(['firstname' => 'F', 'lastname' => "L$i", 'username' => "user$i",
                'email' => "u$i@example.com", 'registration_code' => "CODE0$i", 'login_token' => '']);
        }
    }
}
