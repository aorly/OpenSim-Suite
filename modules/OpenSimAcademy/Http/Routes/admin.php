<?php

use Illuminate\Support\Facades\Route;

Route::get('/', 'AdminExamController@index')->name('index');
Route::post('/store', 'AdminExamController@storeExam')->name('store_exam');
Route::post('/update/{exam}', 'AdminExamController@updateExam')->name('update_exam');
Route::post('/delete/{exam}', 'AdminExamController@deleteExam')->name('delete_exam');

Route::get('/questions/{exam}', 'AdminExamController@questions')->name('questions');
Route::post('/questions/{exam}/store', 'AdminExamController@storeQuestion')->name('store_question');
Route::post('/questions/delete/{question}', 'AdminExamController@deleteQuestion')->name('delete_question');

Route::post('/grant', 'AdminExamController@grantRating')->name('grant_rating');
