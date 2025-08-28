<?php

use App\Http\Controllers\Admin\AttendanceRecordController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\SermonController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\FollowUpController;

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::post('followups/run', FollowUpController::class)
        ->name('followups.run');
    Route::get('members/search', [MemberController::class, 'search'])
        ->name('members.search');
    Route::resource('members', MemberController::class);
    Route::resource('sermons', SermonController::class);

    Route::get('attendance', [AttendanceRecordController::class, 'index'])->name('attendance.index');
    Route::post('attendance', [AttendanceRecordController::class, 'store'])->name('attendance.store');
});

require __DIR__ . '/auth.php';
