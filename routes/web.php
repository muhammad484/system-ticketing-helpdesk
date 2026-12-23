<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Barryvdh\DomPDF\Facade\Pdf;

Route::view('/login', 'auth.login');
Route::post('/logout', function () {
    return redirect('/login');
})->name('logout');

Route::get('/', function () {
    return view('dashboard');
});

// Route Menu Ticket
Route::prefix('tickets')->name('tickets.')->group(function () {
    Route::view('/', 'tickets.index')->name('index');
    Route::view('/create', 'tickets.create')->name('create');
    
    // Sementara untuk testing submit sebelum ada TicketController
    Route::post('/', function () {
        return redirect()->route('tickets.index')->with('success', 'Ticket berhasil dibuat!');
    })->name('store');

    Route::view('/{id}', 'tickets.show')->name('show');
});

Route::prefix('reports')->name('reports.')->group(function () {
    Route::view('/', 'reports.index')->name('index');

    Route::get('/export-pdf', function (Request $request) {
        $type = $request->get('type', 'monthly');
        $periodLabel = $type === 'daily'
            ? \Carbon\Carbon::parse($request->get('date', date('Y-m-d')))->translatedFormat('d F Y')
            : \Carbon\Carbon::parse($request->get('date', date('Y-m')) . '-01')->translatedFormat('F Y');

        $completedTickets = [
            ['code' => 'TKT-20250219-0004', 'title' => 'Perbaikan PC Lab 2', 'category' => 'Hardware', 'priority' => 'Urgent', 'technician' => 'Budi Santoso', 'finished_at' => '2025-02-19 13:45', 'duration' => '2j 10m'],
            ['code' => 'TKT-20250218-0002', 'title' => 'Install Ulang Windows', 'category' => 'Software', 'priority' => 'Medium', 'technician' => 'Andi Wijaya', 'finished_at' => '2025-02-18 15:20', 'duration' => '1j 40m'],
        ];

        $pdf = Pdf::loadView('reports.pdf', compact('completedTickets', 'type', 'periodLabel'))
                  ->setPaper('a4', 'landscape');

        // Jika ada parameter download=1, langsung unduh. Jika tidak, tampilkan di browser/iframe.
        if ($request->boolean('download')) {
            return $pdf->download('laporan-rekap-tiket.pdf');
        }

        return $pdf->stream('laporan-rekap-tiket.pdf');
    })->name('export.pdf');
});

// Route Menu Master
Route::prefix('master')->name('master.')->group(function () {
    Route::view('/users', 'master.users.index')->name('users.index');
    Route::view('/roles', 'master.roles.index')->name('roles.index');
    Route::view('/categories', 'master.categories.index')->name('categories.index');
    Route::view('/departments', 'master.departments.index')->name('departments.index');
    Route::view('/statuses', 'master.statuses.index')->name('statuses.index');
});

// Route Menu Setting
Route::prefix('settings')->name('settings.')->group(function () {
    Route::view('/', 'settings.index')->name('index');

    Route::put('/profile', function () {
        return back()->with('success', 'Profil berhasil diperbarui!');
    })->name('profile');

    Route::put('/password', function () {
        return back()->with('success', 'Password berhasil diperbarui!');
    })->name('password');
});