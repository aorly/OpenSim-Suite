<?php

use Illuminate\Support\Facades\Route;

// VAEvents Web Routes (Frontend Pilot Experience)
// Parent group in VAEventsServiceProvider: as => 'vaevents.', namespace => 'Modules\OpenSimChallenges\Events\Http\Controllers'

Route::middleware(['web', 'auth'])->group(function () {
    // Member Events Hub
    Route::get('/events', ['as' => 'index', 'uses' => 'EventController@index']);

    // Pilot Actions & Detail
    Route::post('/events/{id}/register', ['as' => 'register', 'uses' => 'EventController@register']);
    Route::post('/events/{id}/sync', ['as' => 'sync', 'uses' => 'EventController@sync']);
    Route::post('/events/legs/{legId}/fly', ['as' => 'flyLeg', 'uses' => 'EventController@flyLeg']);
    Route::get('/events/{id}', ['as' => 'show', 'uses' => 'EventController@show']);

    // Fallback redirect for old /events/admin URL
    Route::get('/events/admin/{any?}', function () {
        return redirect()->route('vaevents.admin.index');
    })->where('any', '.*');
});
