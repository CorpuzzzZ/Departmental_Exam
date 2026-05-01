<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\BillingController;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

// Patient Management
Route::resource('patients', PatientController::class);

// Doctor Management
Route::resource('doctors', DoctorController::class);
Route::post('doctors/{doctor}/schedule', [DoctorController::class, 'addSchedule'])->name('doctors.add-schedule');

// Appointment Management
Route::resource('appointments', AppointmentController::class);
Route::post('appointments/{appointment}/reschedule', [AppointmentController::class, 'reschedule'])->name('appointments.reschedule');
Route::post('appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])->name('appointments.cancel');
Route::get('calendar', [AppointmentController::class, 'calendar'])->name('calendar');

// Billing Management
Route::resource('billing', BillingController::class);
Route::post('billing/{transaction}/payment', [BillingController::class, 'processPayment'])->name('billing.process-payment');
Route::post('billing/{transaction}/service', [BillingController::class, 'addService'])->name('billing.add-service');
Route::post('billing/{transaction}/refund', [BillingController::class, 'processRefund'])->name('billing.refund');
Route::get('billing/{transaction}/receipt', [BillingController::class, 'generateReceipt'])->name('billing.receipt');
Route::get('reports/revenue', [BillingController::class, 'revenueReport'])->name('reports.revenue');

// Add schedule deletion route
Route::delete('doctors/schedule/{schedule}', [DoctorController::class, 'deleteSchedule'])->name('doctors.delete-schedule');

// Add appointment show route
Route::get('appointments/{appointment}', [AppointmentController::class, 'show'])->name('appointments.show');