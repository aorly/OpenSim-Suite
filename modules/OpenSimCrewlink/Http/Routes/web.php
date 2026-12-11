<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/shared-cockpit', ['as' => 'index', 'uses' => 'SharedCockpitController@index']);
    Route::get('/crew-pairings', ['as' => 'pairings', 'uses' => 'SharedCockpitController@index']);
    Route::post('/shared-cockpit', ['as' => 'store', 'uses' => 'SharedCockpitController@store']);
    Route::post('/shared-cockpit/{id}/join', ['as' => 'join', 'uses' => 'SharedCockpitController@requestJoin']);
    Route::post('/shared-cockpit/{id}/accept/{requestId}', ['as' => 'accept', 'uses' => 'SharedCockpitController@accept']);
    Route::post('/shared-cockpit/{id}/cancel', ['as' => 'cancel', 'uses' => 'SharedCockpitController@cancel']);
    Route::match(['post', 'delete'], '/shared-cockpit/{id}/delete', ['as' => 'destroy', 'uses' => 'SharedCockpitController@destroy']);

    // Redirect legacy /shared-cockpit/admin to core /admin/shared-cockpit
    Route::get('/shared-cockpit/admin', function() {
        return redirect('/admin/shared-cockpit');
    });
});
