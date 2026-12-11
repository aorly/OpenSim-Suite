<?php

use Illuminate\Support\Facades\Route;

// Pilot Logbook Web Routes
// Note: Parent group has as => 'pilotlogbook.', namespace => 'Modules\OpenSimLogbook\Http\Controllers'

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/logbook', ['as' => 'index', 'uses' => 'PilotLogbookController@index']);
});
