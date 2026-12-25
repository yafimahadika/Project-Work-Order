<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\WorkOrderController;
use App\Http\Controllers\TechnicianScheduleController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\TechnicianTaskController;
use App\Http\Controllers\SupervisorReviewController;
use App\Http\Controllers\WorkOrderAttachmentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\LiveUpdateController;
use App\Http\Controllers\CustomerRequestController;

Route::get('/pengaduan', [CustomerRequestController::class, 'create'])->name('customer-requests.create');
Route::post('/pengaduan', [CustomerRequestController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('customer-requests.store');

Route::middleware('guest')->group(function () {
    Route::get('/', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('login.store');
    Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/settings', [OperationsController::class, 'settings'])->name('settings.index');
    Route::put('/settings', [OperationsController::class, 'updateSettings'])->name('settings.update');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/live-data/version', [LiveUpdateController::class, 'version'])->name('live-data.version');

    Route::middleware('role:administrator,dispatcher,supervisor')->group(function () {
        Route::get('/work-orders', [WorkOrderController::class, 'index'])->name('work-orders.index');
        Route::get('/customers', [OperationsController::class, 'customers'])->name('customers.index');
        Route::get('/technicians', [OperationsController::class, 'technicians'])->name('technicians.index');
        Route::get('/services', [OperationsController::class, 'services'])->name('services.index');
        Route::get('/reports', [OperationsController::class, 'reports'])->name('reports.index');
        Route::get('/reports/export', [OperationsController::class, 'exportReports'])->name('reports.export');
    });

    Route::middleware('role:supervisor')->prefix('supervisor/reviews')->name('supervisor-reviews.')->group(function () {
        Route::get('/', [SupervisorReviewController::class, 'index'])->name('index');
        Route::post('/{report}/decision', [SupervisorReviewController::class, 'decide'])->name('decide');
    });

    Route::middleware('role:administrator,dispatcher,supervisor,technician')->get('/work-order-attachments/{attachment}', [WorkOrderAttachmentController::class, 'download'])->name('work-order-attachments.download');

    Route::middleware('role:administrator,dispatcher')->group(function () {
        Route::post('/work-orders', [WorkOrderController::class, 'store'])->name('work-orders.store');
        Route::put('/work-orders/{workOrder}', [WorkOrderController::class, 'update'])->name('work-orders.update');
        Route::post('/work-orders/{workOrder}/cancel', [WorkOrderController::class, 'cancel'])->name('work-orders.cancel');
        Route::put('/technician-schedule/{workOrder}', [TechnicianScheduleController::class, 'update'])->name('technician-schedule.update');
        Route::post('/customers/save', [OperationsController::class, 'saveCustomer'])->name('customers.save');
        Route::post('/technicians/save', [OperationsController::class, 'saveTechnician'])->name('technicians.save');
    });

    Route::middleware('role:administrator')->group(function () {
        Route::delete('/work-orders/{workOrder}', [WorkOrderController::class, 'destroy'])->name('work-orders.destroy');
        Route::post('/services/save', [OperationsController::class, 'saveService'])->name('services.save');
        Route::delete('/customers/{customer}', [OperationsController::class, 'destroyCustomer'])->name('customers.destroy');
        Route::delete('/technicians/{technician}', [OperationsController::class, 'deactivateTechnician'])->name('technicians.destroy');
        Route::delete('/services/{serviceType}', [OperationsController::class, 'destroyService'])->name('services.destroy');
        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserManagementController::class, 'deactivate'])->name('users.deactivate');
    });

    Route::middleware('role:administrator,dispatcher,supervisor,technician')->group(function () {
        Route::get('/technician-schedule', [TechnicianScheduleController::class, 'index'])->name('technician-schedule.index');
    });

    Route::middleware('role:technician')->prefix('my-tasks')->name('technician-tasks.')->group(function () {
        Route::get('/', [TechnicianTaskController::class, 'index'])->name('index');
        Route::put('/{workOrder}/accept', [TechnicianTaskController::class, 'accept'])->name('accept');
        Route::put('/{workOrder}/start', [TechnicianTaskController::class, 'start'])->name('start');
        Route::post('/{workOrder}/report', [TechnicianTaskController::class, 'submitReport'])->name('report');
    });
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
