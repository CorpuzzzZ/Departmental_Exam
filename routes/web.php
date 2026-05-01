<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\ServiceController;


// Dashboard
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

// Patients
Route::resource('patients', PatientController::class);
Route::get('patients/search', [PatientController::class, 'search'])->name('patients.search');

// Doctors
Route::resource('doctors', DoctorController::class);
Route::post('doctors/{doctor}/schedule', [DoctorController::class, 'addSchedule'])->name('doctors.add-schedule');
Route::put('doctors/schedule/{schedule}', [DoctorController::class, 'updateSchedule'])->name('doctors.update-schedule');
Route::delete('doctors/schedule/{schedule}', [DoctorController::class, 'deleteSchedule'])->name('doctors.delete-schedule');
Route::get('doctors/{doctor}/available-slots', [DoctorController::class, 'availableSlots'])->name('doctors.available-slots');

// Appointments
Route::resource('appointments', AppointmentController::class);
Route::post('appointments/{appointment}/reschedule', [AppointmentController::class, 'reschedule'])->name('appointments.reschedule');
Route::post('appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])->name('appointments.cancel');
Route::get('calendar', [AppointmentController::class, 'calendar'])->name('calendar');
Route::get('get-available-slots', [AppointmentController::class, 'getAvailableSlots'])->name('appointments.available-slots');

// routes/web.php



// Billing Routes - MAKE SURE THESE ARE CORRECT
Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
Route::get('/billing/{transaction}', [BillingController::class, 'show'])->name('billing.show');
Route::post('/billing/{transaction}/payment', [BillingController::class, 'processPayment'])->name('billing.process-payment');
Route::post('/billing/{transaction}/service', [BillingController::class, 'addService'])->name('billing.add-service');
Route::delete('/billing/{transaction}/service/{serviceId}', [BillingController::class, 'removeService'])->name('billing.remove-service');
Route::post('/billing/{transaction}/refund', [BillingController::class, 'processRefund'])->name('billing.refund');
Route::get('/billing/{transaction}/receipt', [BillingController::class, 'generateReceipt'])->name('billing.receipt');
Route::get('/billing/{transaction}/invoice', [BillingController::class, 'invoice'])->name('billing.invoice');
Route::get('/billing/{transaction}/details', [BillingController::class, 'getTransactionDetails'])->name('billing.details');
Route::get('/reports/revenue', [BillingController::class, 'revenueReport'])->name('reports.revenue');
// Services
Route::resource('services', ServiceController::class);