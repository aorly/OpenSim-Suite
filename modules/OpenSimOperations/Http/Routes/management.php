<?php
use Illuminate\Support\Facades\Route;

Route::get('/pilot-points', 'PilotPointsAdminController@index')->name('points');
Route::post('/pilot-points/rates', 'PilotPointsAdminController@rates')->name('points.rates');
Route::post('/pilot-points/reconcile', 'PilotPointsAdminController@reconcile')->name('points.reconcile');
Route::post('/pilot-points/{id}/waive', 'PilotPointsAdminController@waive')->whereNumber('id')->name('points.waive');
Route::post('/pilot-points/{id}/restore', 'PilotPointsAdminController@restore')->whereNumber('id')->name('points.restore');
Route::post('/pilot-points/appeals/{id}', 'PilotPointsAdminController@appeal')->whereNumber('id')->name('points.appeal');
Route::get('/maintenance', 'MaintenanceAdminController@index')->name('maintenance');
Route::post('/maintenance/program', 'MaintenanceAdminController@save')->name('maintenance.program');
Route::post('/maintenance/start', 'MaintenanceAdminController@start')->name('maintenance.start');
Route::post('/maintenance/{id}/resolve', 'MaintenanceAdminController@resolve')->name('maintenance.resolve');
Route::get('/maintenance/planning', 'MaintenanceAdminController@planning')->name('maintenance.planning');
Route::delete('/maintenance/program/{subfleet}', 'MaintenanceAdminController@reset')->name('maintenance.program.reset');
Route::get('/maintenance/defects', 'DefectAdminController@index')->name('defects');
Route::get('/maintenance/defects/{id}', 'DefectAdminController@show')->whereNumber('id')->name('defects.show');
Route::post('/maintenance/defects/{id}', 'DefectAdminController@update')->whereNumber('id')->name('defects.update');
Route::post('/maintenance/automation', 'MaintenanceAdminController@automation')->name('maintenance.automation');
Route::post('/maintenance/check', 'MaintenanceAdminController@checkNow')->name('maintenance.check');
Route::post('/maintenance/capital', 'MaintenanceAdminController@fund')->name('maintenance.capital');
Route::post('/maintenance/defects/{id}/repair', 'DefectAdminController@repair')->whereNumber('id')->name('defects.repair');
Route::get('/maintenance/bases','MaintenanceBaseController@index')->name('maintenance.bases');
Route::post('/maintenance/bases','MaintenanceBaseController@save')->name('maintenance.bases.save');
Route::post('/maintenance/bases/policy','MaintenanceBaseController@policy')->name('maintenance.bases.policy');
Route::post('/maintenance/aircraft-photo','MaintenanceBaseController@photo')->name('maintenance.photo');
Route::post('/maintenance/bases/prefill','MaintenanceBaseController@prefill')->name('maintenance.bases.prefill');
Route::get('/maintenance/bases/readiness','MaintenanceBaseController@readiness')->name('maintenance.bases.readiness');
