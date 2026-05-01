{{-- resources/views/appointments/index.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Appointment Desk</h2>
    <a href="{{ route('appointments.create') }}" class="btn btn-primary">+ Schedule Appointment</a>
</div>

<div class="card">
    <div class="card-body">
        <ul class="nav nav-tabs mb-3">
            <li class="nav-item">
                <a class="nav-link active" data-bs-toggle="tab" href="#upcoming">Upcoming</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#today">Today</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#completed">Completed</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#cancelled">Cancelled</a>
            </li>
        </ul>
        
        <div class="tab-content">
            <div class="tab-pane fade show active" id="upcoming">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date & Time</th>
                                <th>Patient</th>
                                <th>Doctor</th>
                                <th>Service</th>
                                <th>Status</th>
                                <th>Payment</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($appointments->where('appointment_datetime', '>', now()) as $appointment)
                            <tr>
                                <td>{{ $appointment->appointment_datetime->format('d M Y, h:i A') }}<br>
                                    <small>{{ $appointment->appointment_datetime->diffForHumans() }}</small>
                                </td>
                                <td>
                                    <strong>{{ $appointment->patient->full_name }}</strong><br>
                                    <small>{{ $appointment->patient->phone }}</small>
                                </td>
                                <td>Dr. {{ $appointment->doctor->full_name }}<br>
                                    <small>{{ $appointment->doctor->specialization }}</small>
                                </td>
                                <td>{{ $appointment->service->service_name ?? 'Consultation' }}</td>
                                <td>
                                    <span class="badge bg-{{ $appointment->status == 'confirmed' ? 'success' : ($appointment->status == 'cancelled' ? 'danger' : 'warning') }}">
                                        {{ ucfirst($appointment->status) }}
                                    </span>
                                </td>
                                <td>
                                    @if($appointment->transaction)
                                        <span class="badge bg-{{ $appointment->transaction->payment_status == 'paid' ? 'success' : 'danger' }}">
                                            {{ ucfirst($appointment->transaction->payment_status) }}
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <a href="{{ route('appointments.show', $appointment) }}" class="btn btn-sm btn-info">View</a>
                                        @if($appointment->canReschedule())
                                            <button class="btn btn-sm btn-warning" onclick="showRescheduleModal({{ $appointment->id }})">Reschedule</button>
                                        @endif
                                        @if($appointment->appointment_datetime > now())
                                            <button class="btn btn-sm btn-danger" onclick="cancelAppointment({{ $appointment->id }})">Cancel</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Similar tables for today, completed, cancelled tabs -->
        </div>
    </div>
</div>

<!-- Reschedule Modal -->
<div class="modal fade" id="rescheduleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Reschedule Appointment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="rescheduleForm" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="new_datetime" class="form-label">New Date & Time</label>
                        <input type="datetime-local" class="form-control" name="new_datetime" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Reschedule</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function showRescheduleModal(id) {
    document.getElementById('rescheduleForm').action = '/appointments/' + id + '/reschedule';
    new bootstrap.Modal(document.getElementById('rescheduleModal')).show();
}

function cancelAppointment(id) {
    if (confirm('Are you sure you want to cancel this appointment?')) {
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = '/appointments/' + id + '/cancel';
        form.innerHTML = '@csrf';
        document.body.appendChild(form);
        form.submit();
    }
}
</script>
@endsection