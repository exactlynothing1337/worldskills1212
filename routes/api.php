<?php
use App\Http\Controllers\ApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->controller(ApiController::class)->group(function () {
    Route::get('events', 'events');
    Route::get('organizers/{organizer}/events/{event}', 'event');
    Route::post('organizers/{organizer}/events/{event}/registration', 'register');
    Route::post('login', 'login');
    Route::post('logout', 'logout');
    Route::get('registrations', 'registrations');
});
