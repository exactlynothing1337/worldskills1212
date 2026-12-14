<?php
use App\Http\Controllers\{AuthController, EventController, ResourceController};
use App\Http\Middleware\NoCache;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:30,1');
});
Route::redirect('/', '/events');

Route::middleware(['auth', NoCache::class])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::resource('events', EventController::class)->except('destroy')->whereNumber('event');
    Route::get('events/{event}/reports', [EventController::class, 'report'])->name('reports');

    Route::prefix('events/{event}/{type}')->name('resource.')->controller(ResourceController::class)
        ->whereNumber(['event', 'id'])->whereIn('type', ['tickets', 'channels', 'rooms', 'sessions'])
        ->group(function () {
            Route::get('create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('{id}/edit', 'edit')->name('edit');
            Route::put('{id}', 'update')->name('update');
        });
});
