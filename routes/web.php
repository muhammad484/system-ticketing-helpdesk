<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Master;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\TicketAssignmentController;
use App\Http\Controllers\TicketCommentController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TicketStatusController;
use App\Models\Role;
use Illuminate\Support\Facades\Route;

// Autentikasi (FR-01) dan demo login (FR-02)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:20,1')->name('login.store');
    Route::post('/login/demo/{role}', [LoginController::class, 'demo'])->name('login.demo');

    // Reset password via email (FR-14)
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:10,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Tiket: akses per tiket diatur TicketPolicy
    Route::prefix('tickets')->name('tickets.')->group(function () {
        Route::get('/', [TicketController::class, 'index'])->name('index');
        Route::get('/create', [TicketController::class, 'create'])->name('create');
        Route::post('/', [TicketController::class, 'store'])->name('store');
        Route::get('/{ticket}', [TicketController::class, 'show'])->name('show');

        Route::patch('/{ticket}/status', [TicketStatusController::class, 'update'])->name('status.update');
        Route::patch('/{ticket}/assignee', [TicketAssignmentController::class, 'update'])->name('assignee.update');
        Route::post('/{ticket}/take-over', [TicketAssignmentController::class, 'takeOver'])->name('take-over');
        Route::post('/{ticket}/comments', [TicketCommentController::class, 'store'])->name('comments.store');
    });

    // Notifikasi (lonceng di sidebar)
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::post('/mark-all-read', [NotificationController::class, 'markAllRead'])->name('mark-all-read');
        Route::post('/{notification}/read', [NotificationController::class, 'read'])->name('read');
    });

    // Setting profil (semua role)
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/', [SettingController::class, 'index'])->name('index');
        Route::put('/profile', [SettingController::class, 'updateProfile'])->name('profile');
        Route::put('/password', [SettingController::class, 'updatePassword'])->name('password');
    });

    // Khusus Admin: laporan dan master data
    Route::middleware('role:'.Role::ADMIN)->group(function () {
        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/', [ReportController::class, 'index'])->name('index');
            Route::get('/export-pdf', [ReportController::class, 'exportPdf'])->name('export.pdf');
        });

        Route::prefix('master')->name('master.')->group(function () {
            $only = ['index', 'store', 'update', 'destroy'];

            Route::resource('users', Master\UserController::class)->only($only);
            Route::resource('roles', Master\RoleController::class)->only($only);
            Route::resource('departments', Master\DepartmentController::class)->only($only);
            Route::resource('categories', Master\CategoryController::class)->only($only);
            Route::resource('statuses', Master\StatusController::class)->only($only);
        });
    });
});
