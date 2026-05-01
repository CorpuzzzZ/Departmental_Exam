{{-- resources/views/doctors/show.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="mb-3">
    <a href="{{ route('doctors.index') }}" class="btn btn-secondary">← Back to Doctors</a>
    <a href="{{ route('doctors.edit', $doctor) }}" class="btn btn-warning">Edit Doctor</a>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#scheduleModal">
        Add Schedule
    </button>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5>Doctor Information</h5>
            </div>
            <div class="card-body">
                <p><strong>Doctor ID:</strong> {{ $doctor->doctor_id }}</p>
                <p><strong>Name:</strong> Dr. {{ $doctor->full_name }}</p>
                <p><strong>Specialization:</strong> {{ $doctor->specialization }}</p>
                <p><strong>Consultation Fee:</strong> ${{ number_format($doctor->consultation_fee, 2) }}</p>
                <p><strong>Email:</strong> {{ $doctor->email }}</p>
                <p><strong>Phone:</strong> {{ $doctor->phone }}</p>
                <p><strong>Clinic:</strong> {{ $doctor->clinic_assignment }}</p>
                <p><strong>Qualifications:</strong> {{ $doctor->qualifications }}</p>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5>Doctor Schedule</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Day</th>
                                <th>Start Time</th>
                                <th>End Time</th>
                                <th>Slot Duration</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($doctor->schedules as $schedule)
                            <tr>
                                <td>{{ ucfirst($schedule->day_of_week) }}</td>
                                <td>{{ date('h:i A', strtotime($schedule->start_time)) }}</td>
                                <td>{{ date('h:i A', strtotime($schedule->end_time)) }}</td>
                                <td>{{ $schedule->slot_duration }} min</td>
                                <td>
                                    <span class="badge bg-{{ $schedule->is_active ? 'success' : 'danger' }}">
                                        {{ $schedule->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-danger" onclick="deleteSchedule({{ $schedule->id }})">Delete</button>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center">No schedule set for this doctor.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-header bg-info text-white">
                <h5>Upcoming Appointments</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date & Time</th>
                                <th>Patient</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($doctor->appointments()->where('appointment_datetime', '>', now())->orderBy('appointment_datetime')->get() as $appointment)
                            <tr>
                                <td>{{ $appointment->appointment_datetime->format('d M Y h:i A') }}</td>
                                <td>{{ $appointment->patient->full_name }}</td>
                                <td>
                                    <span class="badge bg-{{ $appointment->status == 'completed' ? 'success' : ($appointment->status == 'cancelled' ? 'danger' : 'warning') }}">
                                        {{ ucfirst($appointment->status) }}
                                    </span>
                                </td>
                                <td>
                                    <a href="{{ route('appointments.show', $appointment) }}" class="btn btn-sm btn-info">View</a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center">No upcoming appointments.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Schedule Modal -->
<div class="modal fade" id="scheduleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Schedule for Dr. {{ $doctor->full_name }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('doctors.add-schedule', $doctor) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="day_of_week" class="form-label">Day of Week</label>
                        <select class="form-control" name="day_of_week" required>
                            <option value="monday">Monday</option>
                            <option value="tuesday">Tuesday</option>
                            <option value="wednesday">Wednesday</option>
                            <option value="thursday">Thursday</option>
                            <option value="friday">Friday</option>
                            <option value="saturday">Saturday</option>
                            <option value="sunday">Sunday</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="start_time" class="form-label">Start Time</label>
                        <input type="time" class="form-control" name="start_time" required>
                    </div>
                    <div class="mb-3">
                        <label for="end_time" class="form-label">End Time</label>
                        <input type="time" class="form-control" name="end_time" required>
                    </div>
                    <div class="mb-3">
                        <label for="slot_duration" class="form-label">Slot Duration (minutes)</label>
                        <input type="number" class="form-control" name="slot_duration" value="30" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Add Schedule</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function deleteSchedule(id) {
    if (confirm('Are you sure you want to delete this schedule?')) {
        // Submit delete form
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = '/doctors/schedule/' + id;
        form.innerHTML = '@csrf @method("DELETE")';
        document.body.appendChild(form);
        form.submit();
    }
}
</script>
@endsection