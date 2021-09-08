<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/


Auth::routes([
    'register' => false, // Registration Routes...
    'verify' => false, // Email Verification Routes...
]);


Route::group(['middleware' => 'guest'], function () {
    Route::get('admissions/apply', 'AdmissionsController@create')->name('admissions.apply');
    Route::post('admissions/apply', 'AdmissionsController@store');
});

Route::group(['middleware' => 'auth'], function () {
    //Static Pages
    Route::get('employment/policy', ['uses' => 'PagesController@employment_policy', 'as' => 'employment_policy']);

//Admin Routes
    Route::get('/', 'HomeController@home')->name('home');
    Route::get('/home', 'HomeController@home');

//Group teammates actions
    Route::group(['prefix' => 'teammates'], function () {
        Route::resource('payroll', 'PayrollController', ['only' => ['edit', 'update']]);
        Route::resource('{teammate}/leaves', 'LeavesController', ['only' => ['index', 'create', 'store']])->middleware('can:index,App\Models\Teammate');
        Route::resource('{teammate}/increments', 'IncrementsController', ['only' => ['index', 'create', 'store']])->middleware('can:index,App\Models\Teammate');
    });

//Approvals
    Route::group(['prefix' => 'approval'], function () {
        Route::post('leaves/{leave}', ['as' => 'approval.leaves.{leave}', 'uses' => 'LeavesController@approve'])->middleware('can:index,App\Models\Teammate');
    });

//Salary
    Route::group(['prefix' => 'salary'], function () {
        Route::post('/store', 'SalaryController@store')->name('salary.store');
        Route::post('/check-month/{teammate_id}', 'SalaryController@checkMonthSalary')->name('salary.check-month');
    });

//profile
    Route::get('profile', 'UserController@index')->name('user.profile');
    Route::post('profile', 'UserController@store');
    Route::get('/application', 'LeaveApplicationController@index')->name('application');
    Route::post('/application', 'LeaveApplicationController@store');

    //teammates
    Route::resource('teammates', 'TeammatesController', ['except' => ['show', 'destroy']])->middleware('can:index,App\Models\Teammate');
    Route::get('user/change/password', 'ChangeUserPasswordController@index')->name('user.change.password');
    Route::post('user/change/password/store', 'ChangeUserPasswordController@store')->name('user.change.password.store');
});

