{{-- resources/views/dashboard.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2>Dashboard</h2>
    
    <div class="row mt-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <h5>Today's Appointments</h5>
                    <h2>{{ $todayAppointments ?? 0 }}</h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <h5>Total Patients</h5>
                    <h2>{{ $totalPatients ?? 0 }}</h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <h5>Active Doctors</h5>
                    <h2>{{ $activeDoctors ?? 0 }}</h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <h5>Today's Revenue</h5>
                    <h2>${{ number_format($todayRevenue ?? 0, 2) }}</h2>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row mt-4">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5>Upcoming Appointments</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date & Time</th>
                                    <th>Patient</th>
                                    <th>Doctor</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($upcomingAppointments ?? [] as $appointment)
                                <tr>
                                    <td>{{ $appointment->appointment_datetime->format('M d, Y h:i A') }}</td>
                                    <td>{{ $appointment->patient->full_name }}</td>
                                    <td>Dr. {{ $appointment->doctor->full_name }}</td>
                                    <td>
                                        <span class="badge bg-{{ $appointment->status == 'confirmed' ? 'success' : 'warning' }}">
                                            {{ ucfirst($appointment->status) }}
                                        </span>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center">No upcoming appointments</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5>Recent Patients</h5>
                </div>
                <div class="card-body">
                    <ul class="list-group">
                        @forelse($recentPatients ?? [] as $patient)
                        <li class="list-group-item">
                            {{ $patient->full_name }}<br>
                            <small class="text-muted">Registered: {{ $patient->created_at->format('M d, Y') }}</small>
                        </li>
                        @empty
                        <li class="list-group-item">No recent patients</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection