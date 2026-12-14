<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Session extends Model
{
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ["start" => "datetime", "end" => "datetime"];
    public function room() { return $this->belongsTo(Room::class); }
}
