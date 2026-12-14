<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    public $timestamps = false;
    protected $guarded = [];
    public function organizer() { return $this->belongsTo(Organizer::class); }
    public function channels() { return $this->hasMany(Channel::class); }
    public function tickets() { return $this->hasMany(Ticket::class); }
    public function rooms() { return $this->hasManyThrough(Room::class, Channel::class); }
    public function registrations() { return $this->hasManyThrough(Registration::class, Ticket::class); }
    public function sessions() { return Session::whereHas("room.channel", fn ($q) => $q->where("event_id", $this->id)); }
}
