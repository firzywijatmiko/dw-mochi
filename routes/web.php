<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductVariantController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ReportController;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    if (\Illuminate\Support\Facades\Auth::check()) {
        return \Illuminate\Support\Facades\Auth::user()->role === 'Karyawan'
            ? redirect()->route('employee.dashboard')
            : redirect()->route('owner.dashboard');
    }

    return redirect()->route('login');
});

Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.process');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Rute yang membutuhkan autentikasi
Route::middleware(['auth'])->group(function () {

    // --- GRUP OWNER / ADMIN ---
    Route::middleware(['role:Owner,Admin'])->prefix('owner')->name('owner.')->group(function () {

        Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/attendances/recap', [\App\Http\Controllers\AttendanceController::class, 'recap'])->name('attendances.recap');
        Route::post('/attendances/{attendance}/approve-sick-leave', [\App\Http\Controllers\AttendanceController::class, 'approveSickLeave'])->name('attendances.approve_sick_leave');
        Route::post('/attendances/{attendance}/reject-sick-leave', [\App\Http\Controllers\AttendanceController::class, 'rejectSickLeave'])->name('attendances.reject_sick_leave');
        Route::get('/payrolls', [\App\Http\Controllers\PayrollController::class, 'index'])->name('payrolls.index');
        Route::put('/payrolls/{payroll}/status', [\App\Http\Controllers\PayrollController::class, 'updateStatus'])->name('payrolls.status');
        
        // Rute CRUD Pesanan standar
        Route::resource('orders', \App\Http\Controllers\OrderController::class)->except(['create', 'edit', 'show']);

        // Rute Custom untuk Parsing WA & Print Label
        Route::post('/orders/parse-wa', [\App\Http\Controllers\OrderController::class, 'parseWhatsApp'])->name('orders.parse_wa');
        Route::get('/orders/parse-wa', function () {
            return redirect()->route('owner.orders.index')->with('error', 'Silakan masukkan teks WhatsApp melalui tombol "Dari WhatsApp" di halaman pesanan.');
        });
        
        Route::get('/orders/{order}/print-label', [\App\Http\Controllers\OrderController::class, 'printLabel'])->name('orders.print_label');
        Route::post('/orders/print-bulk', [\App\Http\Controllers\OrderController::class, 'printSelectedLabels'])->name('orders.print_bulk');

        Route::resource('employees', \App\Http\Controllers\EmployeeController::class)->except(['create', 'edit', 'show']);
        
        Route::resource('product_variants', ProductVariantController::class)->except(['create', 'edit', 'show']);
        // Di dalam group middleware owner (prefix 'owner', name 'owner.')
        Route::prefix('pengeluaran')->name('expenses.')->group(function () {
            Route::get('/', [ExpenseController::class, 'index'])->name('index');
            Route::post('/', [ExpenseController::class, 'store'])->name('store');
            Route::put('/{id}', [ExpenseController::class, 'update'])->name('update');
            Route::delete('/{id}', [ExpenseController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('laporan')->name('reports.')->group(function () {
            Route::get('/', [ReportController::class, 'index'])->name('index');
        });
    });

    // --- GRUP KARYAWAN ---
    Route::middleware(['role:Karyawan'])->prefix('employee')->name('employee.')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'employeeDashboard'])->name('dashboard');
        Route::post('/attendances/check-in', [\App\Http\Controllers\AttendanceController::class, 'checkIn'])->name('attendances.check_in');
        Route::post('/attendances/check-out', [\App\Http\Controllers\AttendanceController::class, 'checkOut'])->name('attendances.check_out');
        Route::post('/attendances/sick-leave', [\App\Http\Controllers\AttendanceController::class, 'sickLeave'])->name('attendances.sick_leave');
        Route::get('/salary-history', [\App\Http\Controllers\AttendanceController::class, 'salaryHistory'])->name('salary_history');
        //Route::get('/payslips', [\App\Http\Controllers\PayslipController::class, 'index'])->name('payslips');
        Route::get('/payslips/{payslip}', [\App\Http\Controllers\PayslipController::class, 'show'])->name('payslips.show');
    });
});