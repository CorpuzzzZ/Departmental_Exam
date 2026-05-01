<?php
// app/Http/Controllers/DoctorController.php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Appointment;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DoctorController extends Controller
{
    public function index()
    {
        $doctors = Doctor::withCount(['appointments', 'schedules'])
            ->orderBy('specialization')
            ->get();
        
        return view('doctors.index', compact('doctors'));
    }
    
    public function create()
    {
        return view('doctors.create');
    }
    
    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'specialization' => 'required|string|max:255',
            'qualifications' => 'required|string',
            'email' => 'required|email|unique:doctors',
            'phone' => 'required|string|max:20',
            'consultation_fee' => 'required|numeric|min:0',
            'clinic_assignment' => 'required|string',
        ]);
        
        $validated['doctor_id'] = 'DOC-' . strtoupper(uniqid());
        
        Doctor::create($validated);
        
        return redirect()->route('doctors.index')
            ->with('success', 'Doctor added successfully!');
    }
    
    public function show(Doctor $doctor)
    {
        // Load schedules and upcoming appointments
        $doctor->load(['schedules', 'appointments' => function($query) {
            $query->with('patient')
                ->where('appointment_datetime', '>', now())
                ->orderBy('appointment_datetime');
        }]);
        
        $totalAppointments = $doctor->appointments()->count();
        $completedAppointments = $doctor->appointments()->where('status', 'completed')->count();
        
        // FIXED: Calculate total revenue correctly
        // Get all appointment IDs for this doctor
        $appointmentIds = $doctor->appointments()->pluck('id');
        
        // Sum paid amounts from transactions table
        $totalRevenue = \App\Models\Transaction::whereIn('appointment_id', $appointmentIds)
            ->where('payment_status', 'paid')
            ->sum('paid_amount');
        
        return view('doctors.show', compact('doctor', 'totalAppointments', 'completedAppointments', 'totalRevenue'));
    }
    
    public function edit(Doctor $doctor)
    {
        return view('doctors.edit', compact('doctor'));
    }
    
    public function update(Request $request, Doctor $doctor)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'specialization' => 'required|string|max:255',
            'qualifications' => 'required|string',
            'email' => 'required|email|unique:doctors,email,' . $doctor->id,
            'phone' => 'required|string|max:20',
            'consultation_fee' => 'required|numeric|min:0',
            'clinic_assignment' => 'required|string',
        ]);
        
        $doctor->update($validated);
        
        return redirect()->route('doctors.show', $doctor)
            ->with('success', 'Doctor updated successfully!');
    }
    
    public function addSchedule(Request $request, Doctor $doctor)
    {
        $validated = $request->validate([
            'day_of_week' => 'required|in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'slot_duration' => 'required|integer|min:15|max:120',
        ]);
        
        $existingSchedule = $doctor->schedules()
            ->where('day_of_week', $validated['day_of_week'])
            ->first();
            
        if ($existingSchedule) {
            return back()->with('error', 'Schedule already exists for this day.');
        }
        
        $doctor->schedules()->create($validated);
        
        return redirect()->route('doctors.show', $doctor)
            ->with('success', 'Schedule added successfully!');
    }
    
    public function updateSchedule(Request $request, DoctorSchedule $schedule)
    {
        $validated = $request->validate([
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'slot_duration' => 'required|integer|min:15|max:120',
            'is_active' => 'boolean',
        ]);
        
        $schedule->update($validated);
        
        return redirect()->route('doctors.show', $schedule->doctor_id)
            ->with('success', 'Schedule updated successfully!');
    }
    
    public function deleteSchedule(DoctorSchedule $schedule)
    {
        $schedule->delete();
        
        return redirect()->route('doctors.show', $schedule->doctor_id)
            ->with('success', 'Schedule deleted successfully!');
    }
    
    public function destroy(Doctor $doctor)
    {
        $futureAppointments = $doctor->appointments()
            ->where('appointment_datetime', '>', now())
            ->exists();
            
        if ($futureAppointments) {
            return back()->with('error', 'Cannot delete doctor with future appointments.');
        }
        
        $doctor->delete();
        
        return redirect()->route('doctors.index')
            ->with('success', 'Doctor deleted successfully!');
    }
    
    public function availableSlots(Doctor $doctor, Request $request)
    {
        $request->validate([
            'date' => 'required|date|after_or_equal:today',
        ]);
        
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