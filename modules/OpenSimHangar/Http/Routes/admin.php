<?php

use Illuminate\Support\Facades\Route;

Route::get('/', 'FleetController@index')->name('index');
Route::get('/specifications', 'FleetController@specifications')->name('specs.index');
Route::post('/specifications', 'FleetController@storeSpecification')->name('specs.store');
Route::post('/specifications/{icao}', 'FleetController@updateSpecification')->where('icao', '[A-Za-z0-9]{2,4}')->name('specs.update');
Route::post('/specifications/{icao}/visibility', 'FleetController@toggleSpecification')->where('icao', '[A-Za-z0-9]{2,4}')->name('specs.visibility');
Route::post('/subfleets', 'FleetController@createSubfleet')->name('subfleets.create');
Route::post('/aircraft', 'FleetController@create')->name('create');
Route::post('/aircraft/{id}', 'FleetController@update')->whereNumber('id')->name('update');
Route::post('/template', 'FleetController@template')->name('template');
Route::post('/photos', 'FleetController@uploadPhoto')->name('photos.upload');
Route::delete('/photos', 'FleetController@removePhoto')->name('photos.remove');
