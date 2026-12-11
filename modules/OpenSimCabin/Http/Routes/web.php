<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/pax-experience', ['as' => 'index', 'uses' => 'PaxExperienceController@index']);
    Route::get('/cabin-experience', ['as' => 'cabin', 'uses' => 'PaxExperienceController@index']);
    Route::get('/pax-experience/flight/{pirep}', ['as' => 'flight', 'uses' => 'PaxExperienceController@showFlight']);
    Route::get('/pax-experience/pilot/{user?}', ['as' => 'pilot', 'uses' => 'PaxExperienceController@pilotReport']);
    Route::get('/pax-experience/report/{user?}', ['as' => 'report', 'uses' => 'PaxExperienceController@pilotReport']);
    Route::get('/pax-experience/api/{pirep}', ['as' => 'api', 'uses' => 'PaxExperienceController@apiFlight']);
});
