<?php

use Illuminate\Support\Facades\Route;

// VAEvents Admin Routes
// Route group in VAEventsServiceProvider: prefix => 'admin/events', as => 'vaevents.admin.', namespace => 'Modules\OpenSimChallenges\Events\Http\Controllers\Admin'

Route::get('/', 'EventAdminController@index')->name('index');
Route::get('/create', 'EventAdminController@create')->name('create');
Route::post('/', 'EventAdminController@store')->name('store');
Route::get('/{id}/edit', 'EventAdminController@edit')->name('edit');
Route::post('/{id}/update', 'EventAdminController@update')->name('update');
Route::put('/{id}', 'EventAdminController@update')->name('update.put');
Route::delete('/{id}', 'EventAdminController@destroy')->name('destroy');

// Leg & Award Management
Route::post('/{id}/legs', 'EventAdminController@storeLeg')->name('legs.store');
Route::delete('/legs/{legId}', 'EventAdminController@destroyLeg')->name('legs.destroy');
Route::post('/registrations/{regId}/award', 'EventAdminController@grantAward')->name('award.grant');
