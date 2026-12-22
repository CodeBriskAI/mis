<?php

use App\Http\Controllers\BonusController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\IncrementController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\TimeOffController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::resource('members', MemberController::class);
    Route::post('members/{member}/increments', [IncrementController::class, 'store'])->name('increments.store');
    Route::delete('increments/{increment}', [IncrementController::class, 'destroy'])->name('increments.destroy');
    Route::get('evaluations', [EvaluationController::class, 'index'])->name('evaluations.index');
    Route::post('members/{member}/evaluations/skip', [EvaluationController::class, 'skip'])->name('evaluations.skip');

    Route::post('members/{member}/bonuses', [BonusController::class, 'store'])->name('bonuses.store');
    Route::delete('bonuses/{bonus}', [BonusController::class, 'destroy'])->name('bonuses.destroy');

    Route::get('time-off', [TimeOffController::class, 'index'])->name('time-off.index');
    Route::post('time-off', [TimeOffController::class, 'store'])->name('time-off.store');
    Route::delete('time-off/{timeOff}', [TimeOffController::class, 'destroy'])->name('time-off.destroy');
    Route::post('time-off/{timeOff}/decision', [TimeOffController::class, 'decide'])->name('time-off.decide');
    Route::delete('time-off/{timeOff}/decision', [TimeOffController::class, 'undecide'])->name('time-off.undecide');

    Route::get('loans', [LoanController::class, 'index'])->name('loans.index');
    Route::post('loans', [LoanController::class, 'store'])->name('loans.store');
    Route::delete('loans/{loan}', [LoanController::class, 'destroy'])->name('loans.destroy');
    Route::post('loans/{loan}/repayments', [LoanController::class, 'repay'])->name('loans.repay');
    Route::delete('repayments/{repayment}', [LoanController::class, 'destroyRepayment'])->name('repayments.destroy');

    Route::get('payroll', [PayrollController::class, 'index'])->name('payroll.index');
    Route::get('payroll/members/{member}', [PayrollController::class, 'create'])->name('payroll.create');
    Route::post('payroll/members/{member}', [PayrollController::class, 'store'])->name('payroll.store');
    Route::post('payroll/members/{member}/pay', [PayrollController::class, 'pay'])->name('payroll.pay');
    Route::delete('payslips/{payslip}', [PayrollController::class, 'destroy'])->name('payslips.destroy');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
