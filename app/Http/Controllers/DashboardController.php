<?php
// app/Http/Controllers/DashboardController.php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Doctor;
use App\Models\Transaction;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        // Use Query Builder, not Collection - CORRECT WAY
        $todayAppointments = Appointment::whereDate('appointment_datetime', today())
            ->whereIn('status', ['confirmed', 'pending'])
            ->count();
        
        $todayCompleted = Appointment::whereDate('appointment_datetime', today())
            ->where('status', 'completed')
            ->count();
        
        $totalPatients = Patient::count();
        $activeDoctors = Doctor::count();
        
        $todayRevenue = Transaction::whereDate('payment_date', today())
            ->where('payment_status', 'paid')
            ->sum('paid_amount');
        
        $totalRevenue = Transaction::where('payment_status', 'paid')
            ->sum('paid_amount');
        
        $pendingPayments = Transaction::whereIn('payment_status', ['pending', 'partial'])
            ->sum('outstanding_balance');
        
        // Upcoming appointments - using query builder
        $upcomingAppointments = Appointment::with(['patient', 'doctor'])
            ->where('appointment_datetime', '>', now())
            ->whereIn('status', ['confirmed', 'pending'])
            ->orderBy('appointment_datetime')
            ->limit(10)
            ->get();
        
        // Recent appointments - using query builder
        $recentAppointments = Appointment::with(['patient', 'doctor'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();
        
        // Recent patients - add this for the dashboard
        $recentPatients = Patient::orderBy('created_at', 'desc')
            ->limit(10)
            ->get();
        
        // Calendar events - using query builder
        $calendarEvents = Appointment::with(['patient', 'doctor'])
            ->whereIn('status', ['confirmed', 'pending'])
            ->whereBetween('appointment_datetime', [now()->subDays(30), now()->addDays(30)])
            ->get()
            ->map(function($appointment) {
                return [
                    'title' => $appointment->patient->full_name . ' - Dr.' . $appointment->doctor->full_name,
                    'start' => $appointment->appointment_datetime->toIso8601String(),
                    'end' => $appointment->appointment_datetime->copy()->addMinutes(30)->toIso8601String(),
                    'color' => $appointment->status == 'confirmed' ? '#28a745' : '#ffc107',
                    'url' => route('appointments.show', $appointment),
                ];
            });
        
        return view('dashboard', compact(
            'todayAppointments',
            'todayCompleted',
            'totalPatients', 
            'activeDoctors',
            'todayRevenue',
            'totalRevenue',
            'pendingPayments',
            'upcomingAppointments',
            'recentAppointments',
            'recentPatients',
            'calendarEvents'
        ));
    }
}