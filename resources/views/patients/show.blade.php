{{-- resources/views/patients/show.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="mb-3">
    <a href="{{ route('patients.index') }}" class="btn btn-secondary">← Back to Patients</a>
    <a href="{{ route('patients.edit', $patient) }}" class="btn btn-warning">Edit Patient</a>
    <a href="{{ route('appointments.create', ['patient_id' => $patient->id]) }}" class="btn btn-primary">New Appointment</a>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5>Patient Information</h5>
            </div>
            <div class="card-body">
                <p><strong>Patient ID:</strong> {{ $patient->patient_id }}</p>
                <p><strong>Full Name:</strong> {{ $patient->full_name }}</p>
                <p><strong>Date of Birth:</strong> {{ $patient->date_of_birth->format('d M Y') }}</p>
                <p><strong>Age:</strong> {{ $patient->age }} years</p>
                <p><strong>Gender:</strong> {{ ucfirst($patient->gender) }}</p>
                <p><strong>Blood Group:</strong> {{ $patient->blood_group ?? 'Not specified' }}</p>
                <p><strong>Email:</strong> {{ $patient->email }}</p>
                <p><strong>Phone:</strong> {{ $patient->phone }}</p>
                <p><strong>Address:</strong> {{ $patient->address }}</p>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header bg-warning">
                <h5>Emergency Contact</h5>
            </div>
            <div class="card-body">
                <p><strong>Name:</strong> {{ $patient->emergency_contact_name }}</p>
                <p><strong>Phone:</strong> {{ $patient->emergency_contact_phone }}</p>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header bg-info text-white">
                <h5>Medical Information</h5>
            </div>
            <div class="card-body">
                <h6>Medical History</h6>
                <p>{{ $patient->medical_history ?: 'No medical history recorded.' }}</p>
                
                <h6 class="mt-3">Allergies</h6>
                <p>{{ $patient->allergies ?: 'No allergies recorded.' }}</p>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5>Visit History</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Doctor</th>
                                <th>Status</th>
                                <th>Amount</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($patient->appointments()->orderBy('appointment_datetime', 'desc')->get() as $appointment)
                            <tr>
                                <td>{{ $appointment->appointment_datetime->format('d M Y h:i A') }}</td>
                                <td>Dr. {{ $appointment->doctor->full_name }}<br>
                                    <small>{{ $appointment->doctor->specialization }}</small>
                                </td>
                                <td>
                                    <span class="badge bg-{{ $appointment->status == 'completed' ? 'success' : ($appointment->status == 'cancelled' ? 'danger' : 'warning') }}">
                                        {{ ucfirst($appointment->status) }}
                                    </span>
                                </td>
                                <td>${{ number_format($appointment->transaction->total_amount ?? 0, 2) }}</td>
                                <td>
                                    <a href="{{ route('appointments.show', $appointment) }}" class="btn btn-sm btn-info">View</a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center">No appointments found.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection