<?php

use Illuminate\Support\Facades\Route;

// phpVMS Admin Routes for Shared Cockpit: prefix => 'admin/shared-cockpit'
Route::get('/', 'AdminController@index')->name('index');
Route::post('/store', 'AdminController@store')->name('store');
Route::get('/{id}/edit', 'AdminController@edit')->name('edit');
Route::post('/{id}/update', 'AdminController@update')->name('update');
Route::post('/{id}/status', 'AdminController@quickStatus')->name('status');
Route::match(['post', 'delete'], '/{id}/delete', 'AdminController@destroy')->name('destroy');
Route::match(['post', 'delete'], '/{id}/destroy', 'AdminController@destroy')->name('destroy.alt');
Route::delete('/{id}', 'AdminController@destroy')->name('destroy.delete');
Route::post('/requests/{id}/accept', 'AdminController@acceptRequest')->name('requests.accept');
Route::match(['post', 'delete'], '/requests/{id}/delete', 'AdminController@destroyRequest')->name('requests.destroy');
Route::post('/purge', 'AdminController@purge')->name('purge');
