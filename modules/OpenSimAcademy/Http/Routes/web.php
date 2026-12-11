<?php

use Illuminate\Support\Facades\Route;

Route::group(['middleware' => ['web', 'auth']], function () {
    Route::get('/exams', 'ExamController@index')->name('index');
    Route::get('/exams/take/{exam}', 'ExamController@take')->name('take');
    Route::post('/exams/submit/{exam}', 'ExamController@submit')->name('submit');
    Route::get('/exams/result/{attempt}', 'ExamController@result')->name('result');
    Route::get('/exams/certificate/{attempt}', 'ExamController@certificate')->name('certificate');
});
