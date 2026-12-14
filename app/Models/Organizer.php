<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User;

class Organizer extends User
{
    public $timestamps = false;
    protected $guarded = [];
    protected $hidden = ['password_hash', 'email'];
    public function getAuthPasswordName() { return 'password_hash'; }
    public function getRememberTokenName() { return ''; }
    public function events() { return $this->hasMany(Event::class); }
}
