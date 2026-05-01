{{-- resources/views/appointments/show.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="mb-3">
    <a href="{{ route('appointments.index') }}" class="btn btn-secondary">← Back to Appointments</a>
    @if($appointment->canReschedule())
        <button class="btn btn-warning" onclick="showRescheduleModal({{ $appointment->id }})">Reschedule</button>
    @endif
    @if($appointment->status != 'cancelled' && $appointment->appointment_datetime > now())
        <button class="btn btn-danger" onclick="cancelAppointment({{ $appointment->id }})">Cancel Appointment</button>
    @endif
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5>Appointment Details</h5>
            </div>
            <div class="card-body">
                <p><strong>Appointment ID:</strong> #{{ $appointment->id }}</p>
                <p><strong>Date & Time:</strong> {{ $appointment->appointment_datetime->format('l, d M Y h:i A') }}</p>
                <p><strong>Status:</strong> 
                    <span class="badge bg-{{ $appointment->status == 'completed' ? 'success' : ($appointment->status == 'cancelled' ? 'danger' : 'warning') }}">
                        {{ ucfirst($appointment->status) }}
                    </span>
                </p>
                @if($appointment->cancelled_at)
                    <p><strong>Cancelled On:</strong> {{ $appointment->cancelled_at->format('d M Y h:i A') }}</p>
                    <p><strong>Cancellation Reason:</strong> {{ $appointment->cancellation_reason }}</p>
                @endif
                <p><strong>Symptoms:</strong> {{ $appointment->symptoms ?: 'Not specified' }}</p>
                <p><strong>Notes:</strong> {{ $appointment->notes ?: 'No additional notes' }}</p>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header bg-info text-white">
                <h5>Patient Information</h5>
            </div>
            <div class="card-body">
                <p><strong>Name:</strong> {{ $appointment->patient->full_name }}</p>
                <p><strong>Phone:</strong> {{ $appointment->patient->phone }}</p>
                <p><strong>Email:</strong> {{ $appointment->patient->email }}</p>
                <a href="{{ route('patients.show', $appointment->patient) }}" class="btn btn-sm btn-info">View Full Profile</a>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5>Doctor Information</h5>
            </div>
            <div class="card-body">
                <p><strong>Name:</strong> Dr. {{ $appointment->doctor->full_name }}</p>
                <p><strong>Specialization:</strong> {{ $appointment->doctor->specialization }}</p>
                <p><strong>Consultation Fee:</strong> ${{ number_format($appointment->doctor->consultation_fee, 2) }}</p>
                <a href="{{ route('doctors.show', $appointment->doctor) }}" class="btn btn-sm btn-info">View Profile</a>
            </div>
        </div>
    </div>
</div>

@if($appointment->transaction)
<div class="card mt-3">
    <div class="card-header bg-warning">
        <h5>Billing Information</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <p><strong>Invoice Number:</strong> {{ $appointment->transaction->invoice_number }}</p>
                <p><strong>Total Amount:</strong> ${{ number_format($appointment->transaction->total_amount, 2) }}</p>
                <p><strong>Paid Amount:</strong> ${{ number_format($appointment->transaction->paid_amount, 2) }}</p>
                <p><strong>Outstanding Balance:</strong> ${{ number_format($appointment->transaction->outstanding_balance, 2) }}</p>
            </div>
            <div class="col-md-6">
                <p><strong>Payment Status:</strong> 
                    <span class="badge bg-{{ $appointment->transaction->payment_status == 'paid' ? 'success' : 'danger' }}">
                        {{ ucfirst($appointment->transaction->payment_status) }}
                    </span>
                </p>
                @if($appointment->transaction->payment_method)
                    <p><strong>Payment Method:</strong> {{ ucfirst($appointment->transaction->payment_method) }}</p>
                @endif
                @if($appointment->transaction->payment_date)
                    <p><strong>Payment Date:</strong> {{ $appointment->transaction->payment_date->format('d M Y h:i A') }}</p>
                @endif
                <a href="{{ route('billing.show', $appointment->transaction) }}" class="btn btn-sm btn-primary">View Invoice</a>
            </div>
        </div>
    </div>
</div>
@endif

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
    if (confirm('Are you sure you want to cancel this appointment? This may affect billing.')) {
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