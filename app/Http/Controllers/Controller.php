<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;

abstract class Controller
{
    /** Tenant isolation: an organizer can only ever reach their own events. */
    protected function own(Request $request, int $id): \App\Models\Event
    {
        return $request->user()->events()->findOrFail($id);
    }
}
