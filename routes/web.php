<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\GroupFileController;
use App\Http\Controllers\GroupCommentController;
use Illuminate\Support\Facades\Route;

// Welcome page
Route::get('/', function () {
    return view('welcome');
})->name('home');

// Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [RegisteredUserController::class, 'store']);

    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);
});

Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// User Routes (Protected)
Route::middleware('auth')->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profile management
    Route::get('profile', [\App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [\App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
    Route::put('profile/password', [\App\Http\Controllers\ProfileController::class, 'updatePassword'])->name('profile.password');

    // Group management
    Route::prefix('groups')->name('groups.')->group(function () {
        Route::get('/', [\App\Http\Controllers\GroupController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\GroupController::class, 'store'])->name('store');
        Route::get('{group}', [\App\Http\Controllers\GroupController::class, 'show'])->name('show');
        Route::get('{group}/search-users', [\App\Http\Controllers\GroupController::class, 'searchUsers'])->name('search-users');
        Route::post('{group}/invite', [\App\Http\Controllers\GroupController::class, 'invite'])->name('invite');
        Route::post('{group}/request-join', [\App\Http\Controllers\GroupController::class, 'requestJoin'])->name('request-join');
        Route::post('{group}/invite/accept', [\App\Http\Controllers\GroupController::class, 'acceptInvite'])->name('invite.accept');
        Route::post('{group}/invite/decline', [\App\Http\Controllers\GroupController::class, 'declineInvite'])->name('invite.decline');
        Route::post('{group}/members/{member}/approve', [\App\Http\Controllers\GroupController::class, 'approveMember'])->name('members.approve');
        Route::post('{group}/members/{member}/reject', [\App\Http\Controllers\GroupController::class, 'rejectMember'])->name('members.reject');
        Route::post('{group}/members/{member}/revoke', [\App\Http\Controllers\GroupController::class, 'revokeMember'])->name('members.revoke');
        Route::put('{group}/members/{member}/role', [\App\Http\Controllers\GroupController::class, 'updateRole'])->name('members.update-role');
        Route::delete('{group}', [\App\Http\Controllers\GroupController::class, 'deleteGroup'])->name('delete');

        // Group files and comments
        Route::post('{group}/files', [GroupFileController::class, 'store'])->name('files.store');
        Route::delete('{group}/files/{file}', [GroupFileController::class, 'destroy'])->name('files.destroy');
        Route::post('{group}/comments', [GroupCommentController::class, 'store'])->name('comments.store');
        Route::delete('{group}/comments/{comment}', [GroupCommentController::class, 'destroy'])->name('comments.destroy');
    });

    // File Management Routes
    Route::prefix('files')->name('files.')->group(function () {
        Route::get('upload', [FileController::class, 'showUploadForm'])->name('upload.form');
        Route::post('upload', [FileController::class, 'store'])->name('upload');
        Route::get('list', [FileController::class, 'list'])->name('list');
        Route::get('download/{file}', [FileController::class, 'download'])->name('download');
        Route::get('preview/{file}', [FileController::class, 'preview'])->name('preview');
        Route::post('{file}/verify-password', [FileController::class, 'verifyPassword'])->name('verify-password');
        Route::get('pdf-content/{file}', [FileController::class, 'getPdfContent'])->name('pdf-content');
        Route::get('edit/{file}', [FileController::class, 'edit'])->name('edit');
        Route::post('update/{file}', [FileController::class, 'update'])->name('update');
        Route::post('delete/{file}', [FileController::class, 'delete'])->name('delete');
        // Version Management
        Route::get('{file}/versions', [FileController::class, 'showVersions'])->name('versions');
        Route::post('{file}/versions/{versionId}/restore', [FileController::class, 'restoreVersion'])->name('restore-version');
        Route::delete('{file}/versions/{versionId}', [FileController::class, 'deleteVersion'])->name('delete-version');
        // File sharing
        Route::get('{file}/share', [\App\Http\Controllers\ShareController::class, 'show'])->name('share.form');
        Route::post('{file}/share', [\App\Http\Controllers\ShareController::class, 'store'])->name('share.store');
        Route::post('{file}/revoke/{user}', [\App\Http\Controllers\ShareController::class, 'revokeAccess'])->name('revoke-access');
        Route::post('{file}/restore/{user}', [\App\Http\Controllers\ShareController::class, 'restoreAccess'])->name('restore-access');
        Route::get('search-users', [\App\Http\Controllers\ShareController::class, 'searchUsers'])->name('search-users');
        // Shared with me
        Route::get('shared-with-me', [FileController::class, 'sharedWithMe'])->name('shared-with-me');
        
        // Debug routes (only in development) - include external debug file if exists
        if (file_exists(__DIR__ . '/debug.php')) {
            require __DIR__ . '/debug.php';
        }
    });

    // Notification Routes
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::post('{notification}/accept', [NotificationController::class, 'accept'])->name('accept');
        Route::post('{notification}/decline', [NotificationController::class, 'decline'])->name('decline');
        Route::get('unread-count', [NotificationController::class, 'getUnreadCount'])->name('unread-count');
    });
    
    // Analytics Routes (WOW FACTOR)
    Route::prefix('analytics')->name('analytics.')->group(function () {
        Route::get('/', [\App\Http\Controllers\AnalyticsController::class, 'index'])->name('index');
        Route::get('live-activity', [\App\Http\Controllers\AnalyticsController::class, 'liveActivity'])->name('live-activity');
        Route::get('chart-data', [\App\Http\Controllers\AnalyticsController::class, 'chartData'])->name('chart-data');
    });
    
    // QR Code Routes (WOW FACTOR)
    Route::prefix('qr')->name('qr.')->group(function () {
        Route::get('generate/{file}', [\App\Http\Controllers\QrCodeController::class, 'generate'])->name('generate');
        Route::get('show/{file}', [\App\Http\Controllers\QrCodeController::class, 'show'])->name('show');
    });
});

// Admin Routes (Protected and role-based)
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('download-logs', [AdminController::class, 'downloadLogs'])->name('download-logs');
        Route::get('audit-logs', [AdminController::class, 'auditLogs'])->name('audit-logs');
    Route::get('users', [AdminController::class, 'users'])->name('users');
    Route::post('users/{user}/role', [AdminController::class, 'updateUserRole'])->name('users.update-role');
    Route::post('users/{user}/deactivate', [AdminController::class, 'deactivateUser'])->name('users.deactivate');
    Route::post('users/{userId}/reactivate', [AdminController::class, 'reactivateUser'])->name('users.reactivate');
    Route::get('analytics', [AdminController::class, 'analytics'])->name('analytics');
});

