<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Hash, Schema};

return new class extends Migration {
    public function up(): void
    {
        foreach (['event' => true, 'session' => false] as $type => $comment) {
            Schema::create("{$type}_ratings", function (Blueprint $t) use ($type, $comment) {
                $t->integer('id', true);
                $t->integer('attendee_id');
                $t->integer("{$type}_id");
                $t->unsignedTinyInteger('rating'); // 1..5
                if ($comment) $t->text('comment')->nullable();
                $t->dateTime('created_at')->useCurrent();
                $t->unique(['attendee_id', "{$type}_id"]);
                $t->foreign('attendee_id')->references('id')->on('attendees');
                $t->foreign("{$type}_id")->references('id')->on("{$type}s");
            });
            if (DB::getDriverName() !== 'sqlite') {
                DB::statement("ALTER TABLE {$type}_ratings ADD CONSTRAINT chk_{$type}_rating CHECK (rating BETWEEN 1 AND 5)");
            }
        }
        foreach ([1, 2] as $id) {
            DB::table('organizers')->where('id', $id)->update([
                'email' => "demo$id@worldskills.org", 'password_hash' => Hash::make("demopass$id"),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('event_ratings');
        Schema::dropIfExists('session_ratings');
    }
};
