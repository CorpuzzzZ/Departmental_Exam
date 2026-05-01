<?php
// app/Http/Controllers/AppointmentController.php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Doctor;
use App\Models\Transaction;
use App\Models\Service;
use Illuminate\Http\Request;
use Carbon\Carbon;
use DB;

class AppointmentController extends Controller
{
    public function index()
    {
        $appointments = Appointment::with(['patient', 'doctor', 'transaction'])
            ->orderBy('appointment_datetime', 'desc')
            ->paginate(20);
        
        return view('appointments.index', compact('appointments'));
    }
    
    public function create(Request $request)
    {
        $patients = Patient::orderBy('first_name')->get();
        $doctors = Doctor::orderBy('first_name')->get();
        $services = Service::all();
        
        $selectedPatientId = $request->get('patient_id');
        $selectedDoctorId = $request->get('doctor_id');
        $selectedDate = $request->get('date');
        
        return view('appointments.create', compact('patients', 'doctors', 'services', 
            'selectedPatientId', 'selectedDoctorId', 'selectedDate'));
    }
    
    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:doctors,id',
            'service_id' => 'nullable|exists:services,id',
            'appointment_datetime' => 'required|date|after:now',
            'symptoms' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);
        
        $appointmentDateTime = Carbon::parse($validated['appointment_datetime']);
        $endTime = $appointmentDateTime->copy()->addMinutes(30);
        
        DB::beginTransaction();
        
        try {
            // Check for overlapping appointments
            $conflict = Appointment::where('doctor_id', $validated['doctor_id'])
                ->where('status', '!=', 'cancelled')
                ->where(function ($query) use ($appointmentDateTime, $endTime) {
                    $query->whereBetween('appointment_datetime', [$appointmentDateTime, $endTime])
                          ->orWhereBetween(DB::raw("DATE_ADD(appointment_datetime, INTERVAL 30 MINUTE)"), [$appointmentDateTime, $endTime]);
                })
                ->exists();
                
            if ($conflict) {
                return back()->withErrors(['appointment_datetime' => 'This time slot is already booked.'])->withInput();
            }
            
            // Check doctor availability
            $doctor = Doctor::find($validated['doctor_id']);
            $dayOfWeek = strtolower($appointmentDateTime->format('l'));
            $time = $appointmentDateTime->format('H:i:s');
            
            $schedule = $doctor->schedules()
                ->where('day_of_week', $dayOfWeek)
                ->where('is_active', true)
                ->first();
                
            if (!$schedule || $time < $schedule->start_time || $time > $schedule->end_time) {
                return back()->withErrors(['appointment_datetime' => 'Doctor is not available at this time.'])->withInput();
            }
            
            // Create appointment
            $appointment = Appointment::create($validated);
            
            // Calculate fee
            $serviceFee = 0;
            if ($validated['service_id']) {
                $service = Service::find($validated['service_id']);
                $serviceFee = $service->fee;
            }
            
            $totalAmount = $doctor->consultation_fee + $serviceFee;
            
            // Create transaction
            Transaction::create([
                'appointment_id' => $appointment->id,
                'patient_id' => $validated['patient_id'],
                'invoice_number' => 'INV-' . date('Ymd') . '-' . str_pad($appointment->id, 4, '0', STR_PAD_LEFT),
                'total_amount' => $totalAmount,
                'paid_amount' => 0,
                'outstanding_balance' => $totalAmount,
                'payment_status' => 'pending',
            ]);
            
            DB::commit();
            
            return redirect()->route('appointments.show', $appointment)
                ->with('success', 'Appointment scheduled successfully!');
                
        } catch (\Exception $e) {
            DB::rollback();
            return back()->with('error', 'Failed to schedule appointment. Please try again.')->withInput();
        }
    }
    
    public function show(Appointment $appointment)
    {
        $appointment->load(['patient', 'doctor', 'service', 'transaction']);
        
        return view('appointments.show', compact('appointment'));
    }
    
    public function edit(Appointment $appointment)
    {
        $patients = Patient::orderBy('first_name')->get();
        $doctors = Doctor::orderBy('first_name')->get();
        $services = Service::all();
        
        return view('appointments.edit', compact('appointment', 'patients', 'doctors', 'services'));
    }
    
    public function update(Request $request, Appointment $appointment)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:doctors,id',
            'service_id' => 'nullable|exists:services,id',
            'appointment_datetime' => 'required|date',
            'status' => 'required|in:pending,confirmed,completed,cancelled',
            'symptoms' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);
        
        $oldStatus = $appointment->status;
        $appointment->update($validated);
        
        // If status changed to completed, update any related info
        if ($oldStatus != 'completed' && $validated['status'] == 'completed') {
            // Add any post-appointment logic here
        }
        
        return redirect()->route('appointments.show', $appointment)
            ->with('success', 'Appointment updated successfully!');
    }
    
    public function reschedule(Request $request, Appointment $appointment)
    {
        $request->validate([
            'new_datetime' => 'required|date|after:now',
        ]);
        
        if (!$appointment->canReschedule()) {
            return back()->with('error', 'This appointment cannot be rescheduled.');
        }
        
        $newDateTime = Carbon::parse($request->new_datetime);
        $endTime = $newDateTime->copy()->addMinutes(30);
        
        // Check for conflicts
        $conflict = Appointment::where('doctor_id', $appointment->doctor_id)
            ->where('id', '!=', $appointment->id)
            ->where('status', '!=', 'cancelled')
            ->whereBetween('appointment_datetime', [$newDateTime, $endTime])
            ->exists();
            
        if ($conflict) {
            return back()->with('error', 'The selected time slot is not available.');
        }
        
        $appointment->appointment_datetime = $newDateTime;
        $appointment->status = 'confirmed';
        $appointment->save();
        
        return redirect()->route('appointments.show', $appointment)
            ->with('success', 'Appointment rescheduled successfully!');
    }
    
    public function cancel(Appointment $appointment)
    {
        if ($appointment->appointment_datetime < now()) {
            return back()->with('error', 'Cannot cancel past appointments.');
        }
        
        DB::beginTransaction();
        
        try {
            $appointment->cancel('Cancelled by administrator');
            
            // Process refund if applicable
            if ($appointment->transaction && $appointment->transaction->paid_amount > 0) {
                $refundAmount = $appointment->transaction->paid_amount;
                
                // Apply cancellation fee if within 24 hours
                $hoursUntilAppointment = now()->diffInHours($appointment->appointment_datetime);
                if ($hoursUntilAppointment < 24) {
                    $cancellationFee = $appointment->transaction->total_amount * 0.2; // 20% fee
                    $refundAmount = max(0, $appointment->transaction->paid_amount - $cancellationFee);
                }
                
                $appointment->transaction->paid_amount = 0;
                $appointment->transaction->outstanding_balance = $appointment->transaction->total_amount;
                $appointment->transaction->payment_status = 'refunded';
                $appointment->transaction->notes = ($appointment->transaction->notes ? $appointment->transaction->notes . "\n" : '') .
                    "Refund processed: $" . number_format($refundAmount, 2) . " on " . now()->toDateTimeString();
                $appointment->transaction->save();
            }
            
            DB::commit();
            
            return redirect()->route('appointments.index')
                ->with('success', 'Appointment cancelled successfully.');
                
        } catch (\Exception $e) {
            DB::rollback();
            return back()->with('error', 'Failed to cancel appointment. Please try again.');
        }
    }
    
    public function calendar()
    {
        $appointments = Appointment::with(['patient', 'doctor'])
            ->whereIn('status', ['confirmed', 'pending'])
            ->whereBetween('appointment_datetime', [now()->subDays(30), now()->addDays(60)])
            ->get();
            
        $events = $appointments->map(function($appointment) {
            return [
                'id' => $appointment->id,
                'title' => $appointment->patient->full_name . ' - ' . $appointment->doctor->full_name,
                'start' => $appointment->appointment_datetime->toIso8601String(),
                'end' => $appointment->appointment_datetime->copy()->addMinutes(30)->toIso8601String(),
                'color' => $appointment->status == 'confirmed' ? '#28a745' : '#ffc107',
                'url' => route('appointments.show', $appointment),
                'extendedProps' => [
                    'patient' => $appointment->patient->full_name,
                    'doctor' => $appointment->doctor->full_name,
                    'status' => $appointment->status,
                ]
            ];
        });
        
        return view('appointments.calendar', compact('events'));
    }
    
    public function getAvailableSlots(Request $request)
    {
        $request->validate([
            'doctor_id' => 'required|exists:doctors,id',
            'date' => 'required|date|after_or_equal:today',
        ]);
        
        $doctor = Doctor::find($request->doctor_id);
        $date = Carbon::parse($request->date);
        $dayOfWeek = strtolower($date->format('l'));
        
        $schedule = $doctor->schedules()
            ->where('day_of_week', $dayOfWeek)
            ->where('is_active', true)
            ->first();
            
        if (!$schedule) {
            return response()->json(['slots' => []]);
        }
        
        $slots = [];
        $start = strtotime($schedule->start_time);
        $end = strtotime($schedule->end_time);
        $duration = $schedule->slot_duration * 60;
        
        for ($time = $start; $time < $end; $time += $duration) {
            $slotTime = date('H:i:s', $time);
            $slotDateTime = Carbon::parse($date->format('Y-m-d') . ' ' . $slotTime);
            
            // Skip past slots
            if ($slotDateTime < now()) {
                continue;
            }
            
            // Check if slot is already booked
            $isBooked = Appointment::where('doctor_id', $doctor->id)
                ->where('appointment_datetime', $slotDateTime)
                ->where('status', '!=', 'cancelled')
                ->exists();
            
            if (!$isBooked) {
                $slots[] = [
                    'time' => date('h:i A', $time),
                    'datetime' => $slotDateTime->toDateTimeString(),
                    'value' => $slotDateTime->format('Y-m-d H:i:s'),
                ];
            }
        }
        
        return response()->json(['slots' => $slots]);
    }
}