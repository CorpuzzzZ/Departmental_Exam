{{-- resources/views/doctors/index.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Doctor Management</h2>
    <a href="{{ route('doctors.create') }}" class="btn btn-primary">+ Add New Doctor</a>
</div>

<div class="row">
    @forelse($doctors as $doctor)
    <div class="col-md-6 col-lg-4 mb-4">
        <div class="card h-100">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Dr. {{ $doctor->full_name }}</h5>
            </div>
            <div class="card-body">
                <p><strong>Specialization:</strong> {{ $doctor->specialization }}</p>
                <p><strong>Consultation Fee:</strong> ${{ number_format($doctor->consultation_fee, 2) }}</p>
                <p><strong>Phone:</strong> {{ $doctor->phone }}</p>
                <p><strong>Email:</strong> {{ $doctor->email }}</p>
                <p><strong>Clinic:</strong> {{ $doctor->clinic_assignment }}</p>
                <p><strong>Qualifications:</strong> {{ Str::limit($doctor->qualifications, 50) }}</p>
            </div>
            <div class="card-footer">
                <div class="btn-group w-100" role="group">
                    <a href="{{ route('doctors.show', $doctor) }}" class="btn btn-info btn-sm">View Schedule</a>
                    <a href="{{ route('doctors.edit', $doctor) }}" class="btn btn-warning btn-sm">Edit</a>
                    <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete({{ $doctor->id }})">Delete</button>
                </div>
                <form id="delete-form-{{ $doctor->id }}" action="{{ route('doctors.destroy', $doctor) }}" method="POST" style="display: none;">
                    @csrf
                    @method('DELETE')
                </form>
            </div>
        </div>
    </div>
    @empty
    <div class="col-12">
        <div class="alert alert-info">No doctors found. Please add some doctors.</div>
    </div>
    @endforelse
</div>

<script>
function confirmDelete(id) {
    if (confirm('Are you sure you want to delete this doctor?')) {
        document.getElementById('delete-form-' + id).submit();
    }
}
</script>
@endsection