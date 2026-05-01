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
        // Log the incoming request
        \Log::info('Appointment submission received:', $request->all());
        
        // Validate the request
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:doctors,id',
            'service_id' => 'nullable|exists:services,id',
            'appointment_datetime' => 'required|date|after:now',
            'symptoms' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);
        
        try {
            DB::beginTransaction();
            
            $appointmentDateTime = Carbon::parse($validated['appointment_datetime']);
            $endTime = $appointmentDateTime->copy()->addMinutes(30);
            
            // Check for overlapping appointments
            $conflict = Appointment::where('doctor_id', $validated['doctor_id'])
                ->where('status', '!=', 'cancelled')
                ->where(function ($query) use ($appointmentDateTime, $endTime) {
                    $query->whereBetween('appointment_datetime', [$appointmentDateTime, $endTime])
                          ->orWhereBetween('appointment_datetime', [$appointmentDateTime->subMinutes(30), $appointmentDateTime]);
                })
                ->exists();
                
            if ($conflict) {
                DB::rollback();
                return back()->with('error', 'This time slot is already booked.')->withInput();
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
                DB::rollback();
                return back()->with('error', 'Doctor is not available at this time.')->withInput();
            }
            
            // Create appointment
            $appointment = Appointment::create([
                'patient_id' => $validated['patient_id'],
                'doctor_id' => $validated['doctor_id'],
                'service_id' => $validated['service_id'] ?? null,
                'appointment_datetime' => $appointmentDateTime,
                'status' => 'pending',
                'symptoms' => $validated['symptoms'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);
            
            \Log::info('Appointment created:', ['id' => $appointment->id]);
            
            // Calculate fee
            $doctorFee = $doctor->consultation_fee;
            $serviceFee = 0;
            
            if (!empty($validated['service_id'])) {
                $service = Service::find($validated['service_id']);
                if ($service) {
                    $serviceFee = $service->fee;
                }
            }
            
            $totalAmount = $doctorFee + $serviceFee;
            $invoiceNumber = 'INV-' . date('Ymd') . '-' . str_pad($appointment->id, 4, '0', STR_PAD_LEFT);
            
            // Create transaction
            $transaction = Transaction::create([
                'appointment_id' => $appointment->id,
                'patient_id' => $validated['patient_id'],
                'invoice_number' => $invoiceNumber,
                'total_amount' => $totalAmount,
                'paid_amount' => 0,
                'outstanding_balance' => $totalAmount,
                'payment_status' => 'pending',
                'payment_method' => null,
                'additional_services' => null,
                'notes' => 'Initial invoice for appointment',
                'payment_date' => null,
            ]);
            
            \Log::info('Transaction created:', ['id' => $transaction->id]);
            
            DB::commit();
            
            return redirect()->route('appointments.show', $appointment)
                ->with('success', 'Appointment scheduled successfully! Total amount: $' . number_format($totalAmount, 2));
                
        } catch (\Exception $e) {
            DB::rollback();
            \Log::error('Appointment creation failed: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return back()->with('error', 'Failed to schedule appointment. Error: ' . $e->getMessage())->withInput();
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
        
        $appointment->update($validated);
        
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
        
        // Check for conflicts
        $conflict = Appointment::where('doctor_id', $appointment->doctor_id)
            ->where('id', '!=', $appointment->id)
            ->where('status', '!=', 'cancelled')
            ->whereBetween('appointment_datetime', [$newDateTime, $newDateTime->copy()->addMinutes(30)])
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
            $appointment->status = 'cancelled';
            $appointment->cancelled_at = now();
            $appointment->cancellation_reason = 'Cancelled by administrator';
            $appointment->save();
            
            DB::commit();
            
            return redirect()->route('appointments.index')
                ->with('success', 'Appointment cancelled successfully.');
                
        } catch (\Exception $e) {
            DB::rollback();
            return back()->with('error', 'Failed to cancel appointment.');
        }
    }
    
    public function calendar()
    {
        $appointments = Appointment::with(['patient', 'doctor'])
            ->whereIn('status', ['confirmed', 'pending'])
            ->get();
            
        return view('appointments.calendar', compact('appointments'));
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
            
            if ($slotDateTime < now()) {
                continue;
            }
            
            $isBooked = Appointment::where('doctor_id', $doctor->id)
                ->whereDate('appointment_datetime', $date)
                ->whereTime('appointment_datetime', $slotTime)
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