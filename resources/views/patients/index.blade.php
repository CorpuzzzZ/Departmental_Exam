{{-- resources/views/patients/index.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Patient Directory</h2>
        <a href="{{ route('patients.create') }}" class="btn btn-primary">+ Register New Patient</a>
    </div>
    
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Patient ID</th>
                            <th>Name</th>
                            <th>Age/Gender</th>
                            <th>Contact</th>
                            <th>Last Visit</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($patients as $patient)
                        <tr>
                            <td>{{ $patient->patient_id }}</td>
                            <td>
                                <strong>{{ $patient->full_name }}</strong><br>
                                <small class="text-muted">DOB: {{ $patient->date_of_birth->format('M d, Y') }}</small>
                            </td>
                            <td>
                                {{ $patient->age }} yrs / {{ ucfirst($patient->gender) }}
                            </td>
                            <td>
                                {{ $patient->phone }}<br>
                                <small>{{ $patient->email }}</small>
                            </td>
                            <td>
                                @php
                                    $lastVisit = $patient->appointments()
                                        ->where('status', 'completed')
                                        ->latest('appointment_datetime')
                                        ->first();
                                @endphp
                                @if($lastVisit)
                                    {{ $lastVisit->appointment_datetime->format('M d, Y') }}
                                @else
                                    No visits
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('patients.show', $patient) }}" class="btn btn-sm btn-info">View</a>
                                <a href="{{ route('patients.edit', $patient) }}" class="btn btn-sm btn-warning">Edit</a>
                                <button type="button" class="btn btn-sm btn-danger" onclick="confirmDelete({{ $patient->id }})">Delete</button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center">No patients found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $patients->links() }}
        </div>
    </div>
</div>

<script>
function confirmDelete(id) {
    if (confirm('Are you sure you want to delete this patient?')) {
        document.getElementById('delete-form-' + id).submit();
    }
}
</script>
@endsection