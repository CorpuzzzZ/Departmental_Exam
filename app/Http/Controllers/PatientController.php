<?php
// app/Http/Controllers/PatientController.php

namespace App\Http\Controllers;

use App\Models\Patient;
use Illuminate\Http\Request;
use Carbon\Carbon;

class PatientController extends Controller
{
    public function index()
    {
        $patients = Patient::withCount('appointments')
            ->orderBy('created_at', 'desc')
            ->paginate(20);
        
        return view('patients.index', compact('patients'));
    }
    
    public function create()
    {
        return view('patients.create');
    }
    
    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'date_of_birth' => 'required|date|before:today',
            'gender' => 'required|in:male,female,other',
            'email' => 'required|email|unique:patients',
            'phone' => 'required|string|max:20',
            'address' => 'required|string',
            'medical_history' => 'nullable|string',
            'allergies' => 'nullable|string',
            'emergency_contact_name' => 'required|string|max:255',
            'emergency_contact_phone' => 'required|string|max:20',
            'blood_group' => 'nullable|string|max:5',
        ]);
        
        // Generate unique patient ID
        $validated['patient_id'] = 'PAT-' . strtoupper(uniqid());
        
        Patient::create($validated);
        
        return redirect()->route('patients.index')
            ->with('success', 'Patient registered successfully!');
    }
    
    // In PatientController.php, fix the show method
public function show(Patient $patient)
{
    // Load appointments - this is fine
    $patient->load(['appointments' => function($query) {
        $query->with(['doctor', 'transaction'])
              ->orderBy('appointment_datetime', 'desc');
    }]);
    
    $totalVisits = $patient->appointments->count();
    
    // Use query builder for sums
    $totalSpent = $patient->transactions()
        ->where('payment_status', 'paid')
        ->sum('paid_amount');
    
    // Use query builder for last visit, not collection
    $lastVisit = $patient->appointments()
        ->where('status', 'completed')
        ->latest('appointment_datetime')
        ->first();
    
    return view('patients.show', compact('patient', 'totalVisits', 'totalSpent', 'lastVisit'));
}
    
    public function edit(Patient $patient)
    {
        return view('patients.edit', compact('patient'));
    }
    
    public function update(Request $request, Patient $patient)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'date_of_birth' => 'required|date|before:today',
            'gender' => 'required|in:male,female,other',
            'email' => 'required|email|unique:patients,email,' . $patient->id,
            'phone' => 'required|string|max:20',
            'address' => 'required|string',
            'medical_history' => 'nullable|string',
            'allergies' => 'nullable|string',
            'emergency_contact_name' => 'required|string|max:255',
            'emergency_contact_phone' => 'required|string|max:20',
            'blood_group' => 'nullable|string|max:5',
        ]);
        
        $patient->update($validated);
        
        return redirect()->route('patients.show', $patient)
            ->with('success', 'Patient updated successfully!');
    }
    
    public function destroy(Patient $patient)
    {
        // Check if patient has future appointments using query builder
        $futureAppointments = $patient->appointments()
            ->where('appointment_datetime', '>', now())
            ->exists();
            
        if ($futureAppointments) {
            return back()->with('error', 'Cannot delete patient with future appointments.');
        }
        
        $patient->delete();
        
        return redirect()->route('patients.index')
            ->with('success', 'Patient deleted successfully!');
    }
    
    public function search(Request $request)
    {
        $search = $request->get('search');
        
        $patients = Patient::where('first_name', 'like', "%{$search}%")
            ->orWhere('last_name', 'like', "%{$search}%")
            ->orWhere('patient_id', 'like', "%{$search}%")
            ->orWhere('phone', 'like', "%{$search}%")
            ->orWhere('email', 'like', "%{$search}%")
            ->limit(10)
            ->get();
        
        if ($request->expectsJson()) {
            return response()->json($patients);
        }
        
        return view('patients.search-results', compact('patients', 'search'));
    }
    
    public function history(Patient $patient)
    {
        $appointments = $patient->appointments()
            ->with(['doctor', 'transaction'])
            ->orderBy('appointment_datetime', 'desc')
            ->paginate(15);
        
        return view('patients.history', compact('patient', 'appointments'));
    }
}