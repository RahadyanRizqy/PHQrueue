<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminClassController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminParentController;
use App\Http\Controllers\Admin\AdminQueueController;
use App\Http\Controllers\ParentAuthController;
use App\Http\Controllers\ParentQueueController;
use App\Services\ServiceStatusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Halaman fallback saat layanan PHQrueue dimatikan oleh Admin
Route::get('/off', function (Request $request, ServiceStatusService $serviceStatus) {
    if ($serviceStatus->isEnabled()) {
        return redirect()->route('home');
    }

    $serviceStatus->forceLogoutParentRequest($request);

    return view('service-off');
})->name('service.off');

// Seluruh layanan publik & wali murid (dikontrol oleh switch layanan di Admin Dashboard)
Route::middleware('service.enabled')->group(function () {
    // Halaman utama portal
    Route::get('/', function () {
        if (Auth::guard('parent')->check()) {
            return redirect()->route('parent.dashboard');
        }

        return view('welcome');
    })->name('home');

    // Pendaftaran & Login Wali Murid
    Route::middleware('guest:parent')->group(function () {
        Route::get('/registration-closed', function () {
            return view('parent.registration-closed');
        })->name('parent.registration.closed');

        Route::middleware('registration.enabled')->group(function () {
            Route::get('/register', [ParentAuthController::class, 'showRegister'])->name('parent.register');
            Route::post('/register', [ParentAuthController::class, 'register'])->name('parent.register.store');
        });

        Route::get('/login', [ParentAuthController::class, 'showLogin'])->name('parent.login');
        Route::post('/login', [ParentAuthController::class, 'login'])->name('parent.login.attempt');
    });

    // Halaman Wali Murid (Report Card Distribution Day)
    Route::middleware('auth:parent')->group(function () {
        Route::post('/logout', [ParentAuthController::class, 'logout'])->name('parent.logout');
        Route::get('/dashboard', [ParentQueueController::class, 'dashboard'])->name('parent.dashboard');
        Route::post('/queue/scan', [ParentQueueController::class, 'scan'])->name('parent.queue.scan');
        Route::get('/queue/ticket-image', [ParentQueueController::class, 'ticketImage'])->name('parent.queue.image');
        Route::get('/queue/download', [ParentQueueController::class, 'download'])->name('parent.queue.download');
    });
});

// Dasbor Admin Full Authority (Guard Terpisah)
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest:admin')->group(function () {
        Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AdminAuthController::class, 'login'])->name('login.attempt');
    });

    Route::middleware('auth:admin')->group(function () {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::patch('/service-status', [AdminDashboardController::class, 'toggleService'])->name('service.toggle');
        Route::patch('/registration-status', [AdminDashboardController::class, 'toggleRegistration'])->name('registration.toggle');

        // Kelola Wali Murid + Tambah, Edit, Hapus, Bulk Hapus & Reset Password Langsung tanpa Email Verifikasi
        Route::get('/parents', [AdminParentController::class, 'index'])->name('parents.index');
        Route::post('/parents', [AdminParentController::class, 'store'])->name('parents.store');
        Route::post('/parents/import', [AdminParentController::class, 'import'])->name('parents.import');
        Route::delete('/parents/bulk-selected', [AdminParentController::class, 'destroySelected'])->name('parents.destroy-selected');
        Route::delete('/parents/bulk-all', [AdminParentController::class, 'destroyAll'])->name('parents.destroy-all');
        Route::patch('/parents/{parent}/reset-password', [AdminParentController::class, 'resetPassword'])->name('parents.reset-password');
        Route::put('/parents/{parent}', [AdminParentController::class, 'update'])->name('parents.update');
        Route::delete('/parents/{parent}', [AdminParentController::class, 'destroy'])->name('parents.destroy');

        // Kelola Kelas & QR Code
        Route::get('/classes', [AdminClassController::class, 'index'])->name('classes.index');
        Route::post('/classes', [AdminClassController::class, 'store'])->name('classes.store');
        Route::put('/classes/{schoolClass}', [AdminClassController::class, 'update'])->name('classes.update');
        Route::post('/classes/{schoolClass}/regenerate-code', [AdminClassController::class, 'regenerateCode'])->name('classes.regenerate-code');
        Route::delete('/classes/{schoolClass}', [AdminClassController::class, 'destroy'])->name('classes.destroy');
        Route::get('/classes/{schoolClass}/qr-download', [AdminClassController::class, 'qrDownload'])->name('classes.qr-download');
        Route::get('/classes/{schoolClass}/qr-print', [AdminClassController::class, 'qrPrint'])->name('classes.qr-print');

        // Kelola & Modifikasi Antrean (Tambah, Edit, Hapus, Bulk Hapus)
        Route::get('/queues', [AdminQueueController::class, 'index'])->name('queues.index');
        Route::post('/queues', [AdminQueueController::class, 'store'])->name('queues.store');
        Route::delete('/queues/bulk-all', [AdminQueueController::class, 'destroyAll'])->name('queues.destroy-all');
        Route::patch('/queues/{queue}', [AdminQueueController::class, 'update'])->name('queues.update');
        Route::delete('/queues/{queue}', [AdminQueueController::class, 'destroy'])->name('queues.destroy');
        Route::get('/queues/{queue}/image', [AdminQueueController::class, 'image'])->name('queues.image');
        Route::get('/queues/{queue}/download', [AdminQueueController::class, 'download'])->name('queues.download');
    });
});
