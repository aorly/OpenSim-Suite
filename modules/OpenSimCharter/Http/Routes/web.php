<?php
use Illuminate\Support\Facades\Route;

Route::get('/charter','BoardController@index')->name('index');
Route::get('/charter/{id}','BoardController@show')->whereNumber('id')->name('show');
Route::post('/charter/{id}/accept','BoardController@accept')->whereNumber('id')->middleware('throttle:6,1')->name('accept');
Route::post('/charter/{id}/cancel','BoardController@cancel')->whereNumber('id')->name('cancel');
