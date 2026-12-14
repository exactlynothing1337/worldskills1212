<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    public $timestamps = false;
    protected $guarded = [];
    protected $table = "event_tickets";
    public function registrations() { return $this->hasMany(Registration::class); }
    public function rule(): array { return json_decode($this->special_validity ?? "", true) ?: []; }

    public function description(): ?string
    {
        $r = $this->rule();
        return match ($r["type"] ?? null) {
            "date" => "Available until ".\Illuminate\Support\Carbon::parse($r["date"])->format("F j, Y"),
            "amount" => $r["amount"]." tickets available",
            default => null,
        };
    }

    public function available(): bool
    {
        $r = $this->rule();
        return match ($r["type"] ?? null) {
            // a date without time stays valid until the end of that day
            "date" => now()->lte(strlen($r["date"]) === 10 ? \Illuminate\Support\Carbon::parse($r["date"])->endOfDay() : $r["date"]),
            "amount" => $this->registrations()->count() < $r["amount"],
            default => true,
        };
    }
}
