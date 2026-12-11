<?php

use Illuminate\Support\Facades\Route;

// Pilot Passport Web Routes
// Note: Parent group has as => 'pilotpassport.', namespace => 'Modules\OpenSimAtlas\Http\Controllers'

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/passport', ['as' => 'index', 'uses' => 'PassportController@index']);
    Route::get('/passport/{user}', ['as' => 'show', 'uses' => 'PassportController@show'])->whereNumber('user');
    Route::get('/passport/data/{user?}', ['as' => 'data', 'uses' => 'PassportController@data']);
});
