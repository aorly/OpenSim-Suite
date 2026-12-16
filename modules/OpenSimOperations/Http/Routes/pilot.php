<?php
use Illuminate\Support\Facades\Route;

Route::get('pilot-points', 'PilotPointsController@index')->name('opensimoperations.points');
Route::get('aircraft-issues', 'DefectController@index')->name('opensimoperations.defects');
Route::get('aircraft-issues/new', 'DefectController@create')->name('opensimoperations.defects.create');
Route::post('aircraft-issues', 'DefectController@store')->name('opensimoperations.defects.store');
Route::get('aircraft-issues/{id}', 'DefectController@show')->whereNumber('id')->name('opensimoperations.defects.show');
Route::get('maintenance', 'MaintenanceController@index')->name('opensimoperations.maintenance');
Route::get('maintenance/{registration}', 'MaintenanceController@show')->name('opensimoperations.maintenance.show');
Route::post('maintenance/{registration}', 'MaintenanceController@schedule')->middleware('role:admin')->name('opensimoperations.maintenance.schedule');
Route::post('maintenance/{registration}/complete', 'MaintenanceController@complete')->middleware('role:admin')->name('opensimoperations.maintenance.complete');
Route::delete('maintenance/{registration}', 'MaintenanceController@cancel')->middleware('role:admin')->name('opensimoperations.maintenance.cancel');
Route::get('maintenance-updates', 'MaintenanceNoticeController@index')->name('opensimoperations.maintenance-notices');
Route::get('maintenance-updates/{id}', 'MaintenanceNoticeController@show')->whereNumber('id')->name('opensimoperations.maintenance-notices.show');
Route::post('pilot-points/{id}/appeal', 'PilotPointsController@appeal')->whereNumber('id')->name('opensimoperations.points.appeal');
