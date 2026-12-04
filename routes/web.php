<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\DeletedItemController;
use App\Http\Controllers\ExpenseCommentController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ExpenseGroupController;
use App\Http\Controllers\ExpenseReceiptController;
use App\Http\Controllers\GroupExportController;
use App\Http\Controllers\GroupInviteController;
use App\Http\Controllers\GroupSummaryController;
use App\Http\Controllers\GroupUserController;
use App\Http\Controllers\JoinGroupController;
use App\Http\Controllers\JoinRequestController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegisteredUserController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\SettlementController;
use App\Http\Controllers\UserPhotoController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [SessionController::class, 'create'])->name('login');
    Route::post('login', [SessionController::class, 'store'])->middleware('throttle:login');
    Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [RegisteredUserController::class, 'store']);

    Route::get('forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:6,1')->name('password.email');
    Route::get('reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:6,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [SessionController::class, 'destroy'])->name('logout');

    Route::redirect('/', '/groups');

    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('profile/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:6,1')->name('profile.password');
    Route::get('users/{user}/photo', UserPhotoController::class)->name('users.photo');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('notifications/{id}/open', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');

    Route::get('join/{token}', [JoinGroupController::class, 'show'])->name('groups.join.show');
    Route::post('join/{token}', [JoinGroupController::class, 'store'])->middleware('throttle:20,1')->name('groups.join.store');

    // Access to a single group is checked in ExpenseGroupController::middleware() and by the `can` middleware below.
    Route::resource('groups', ExpenseGroupController::class);

    Route::scopeBindings()->middleware('can:view,group')->group(function () {
        Route::get('groups/{group}/export', GroupExportController::class)->name('groups.export');

        Route::post('groups/{group}/invite', [GroupInviteController::class, 'store'])->name('groups.invite.store');

        Route::get('groups/{group}/summary', GroupSummaryController::class)->name('groups.summary');

        Route::resource('groups.expenses', ExpenseController::class)->except(['index']);
        Route::get('groups/{group}/expenses/{expense}/receipt', ExpenseReceiptController::class)->name('groups.expenses.receipt');
        Route::resource('groups.expenses.comments', ExpenseCommentController::class)->only(['store', 'destroy']);
        Route::resource('groups.settlements', SettlementController::class)->only(['create', 'store', 'destroy']);
        Route::resource('groups.activity', ActivityLogController::class)->only(['index']);
    });

    Route::scopeBindings()->middleware('can:manageAccess,group')->group(function () {
        Route::resource('groups.users', GroupUserController::class)->only(['store', 'destroy']);
        Route::post('groups/{group}/join-requests/{joinRequest}/accept', [JoinRequestController::class, 'accept'])->name('groups.join-requests.accept');
        Route::post('groups/{group}/join-requests/{joinRequest}/decline', [JoinRequestController::class, 'decline'])->name('groups.join-requests.decline');
        Route::delete('groups/{group}/invite', [GroupInviteController::class, 'destroy'])->name('groups.invite.destroy');

        Route::get('groups/{group}/deleted', [DeletedItemController::class, 'index'])->name('groups.deleted.index');
        Route::post('groups/{group}/deleted/expenses/{expense}/restore', [DeletedItemController::class, 'restoreExpense'])->withTrashed()->name('groups.deleted.expenses.restore');
        Route::post('groups/{group}/deleted/settlements/{settlement}/restore', [DeletedItemController::class, 'restoreSettlement'])->withTrashed()->name('groups.deleted.settlements.restore');
    });
});
