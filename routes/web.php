<?php

use App\Http\Controllers\ComplaintAttachmentController;
use App\Http\Controllers\ComplaintCompletionProofController;
use App\Http\Controllers\ComplaintExportController;
use App\Livewire\Admin\Complaints\Index as AdminComplaintsIndex;
use App\Livewire\Admin\Complaints\Show as AdminComplaintsShow;
use App\Livewire\Admin\Dashboard as AdminDashboard;
use App\Livewire\Admin\Logs\Index as AdminLogsIndex;
use App\Livewire\Admin\Suggestions\Index as AdminSuggestionsIndex;
use App\Livewire\Complaints\Create as ComplaintCreate;
use App\Livewire\Complaints\Index as ComplaintsIndex;
use App\Livewire\Complaints\Show as ComplaintShow;
use App\Livewire\Dashboard;
use App\Livewire\Suggestions\Index as SuggestionsIndex;
use App\Livewire\SuperAdmin\Complaints\Index as SuperAdminComplaintsIndex;
use App\Livewire\SuperAdmin\Complaints\Show as SuperAdminComplaintsShow;
use App\Livewire\SuperAdmin\Dashboard as SuperAdminDashboard;
use App\Livewire\SuperAdmin\Logs\Index as SuperAdminLogsIndex;
use App\Livewire\SuperAdmin\Users\Index as SuperAdminUsersIndex;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman Publik
|--------------------------------------------------------------------------
*/

Route::view('/', 'public.home')->name('home');
Route::view('/tentang', 'public.about')->name('about');
Route::view('/cara-pengaduan', 'public.how-to')->name('how-to');
Route::view('/kontak', 'public.contact')->name('contact');
Route::view('/cek-status', 'public.status-check')->name('status.check');

/*
|--------------------------------------------------------------------------
| Area Pelapor, Admin & Superadmin
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::get('/beranda', fn () => redirect()->route(auth()->user()->dashboardRouteName()))->name('beranda');

    Route::get('/pelapor', Dashboard::class)->name('pelapor.dashboard');
    Route::get('/dashboard', Dashboard::class)->name('dashboard');

    Route::get('/pengaduan', ComplaintsIndex::class)->name('complaints.index');
    Route::get('/pengaduan/buat', ComplaintCreate::class)->name('complaints.create');
    Route::get('/pengaduan/{complaint:ticket_number}', ComplaintShow::class)->name('complaints.show');
    Route::get('/pengaduan/{complaint:ticket_number}/bukti/{attachment}', ComplaintAttachmentController::class)
        ->name('complaints.attachment');
    Route::get('/pengaduan/{complaint:ticket_number}/bukti-selesai', ComplaintCompletionProofController::class)
        ->name('complaints.completion-proof');

    Route::get('/saran', SuggestionsIndex::class)->name('suggestions.index');
});

Route::middleware(['auth', 'role:superadmin'])->prefix('superadmin')->name('superadmin.')->group(function () {
    Route::get('/', fn () => redirect()->route('superadmin.dashboard'));
    Route::get('/dashboard', SuperAdminDashboard::class)->name('dashboard');
    Route::get('/pengaduan', SuperAdminComplaintsIndex::class)->name('complaints.index');
    Route::get('/pengaduan/export', ComplaintExportController::class)->name('complaints.export');
    Route::get('/pengaduan/{complaint}', SuperAdminComplaintsShow::class)->name('complaints.show');
    Route::get('/users', SuperAdminUsersIndex::class)->name('users.index');
    Route::get('/logs', SuperAdminLogsIndex::class)->name('logs.index');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', AdminDashboard::class)->name('dashboard');
    Route::get('/pengaduan', AdminComplaintsIndex::class)->name('complaints.index');
    Route::get('/pengaduan/export', ComplaintExportController::class)->name('complaints.export');
    Route::get('/pengaduan/{complaint}', AdminComplaintsShow::class)->name('complaints.show');
    Route::get('/saran', AdminSuggestionsIndex::class)->name('suggestions.index');
    Route::get('/logs', AdminLogsIndex::class)->name('logs.index');
});

require __DIR__.'/settings.php';
