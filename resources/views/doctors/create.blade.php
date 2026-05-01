{{-- resources/views/doctors/create.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="card">
    <div class="card-header">
        <h3>Add New Doctor</h3>
    </div>
    <div class="card-body">
        <form action="{{ route('doctors.store') }}" method="POST">
            @csrf
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="first_name" class="form-label">First Name *</label>
                    <input type="text" class="form-control @error('first_name') is-invalid @enderror" 
                           id="first_name" name="first_name" value="{{ old('first_name') }}" required>
                    @error('first_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="last_name" class="form-label">Last Name *</label>
                    <input type="text" class="form-control @error('last_name') is-invalid @enderror" 
                           id="last_name" name="last_name" value="{{ old('last_name') }}" required>
                    @error('last_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="specialization" class="form-label">Specialization *</label>
                    <select class="form-control @error('specialization') is-invalid @enderror" 
                            id="specialization" name="specialization" required>
                        <option value="">Select Specialization</option>
                        <option value="General Physician" {{ old('specialization') == 'General Physician' ? 'selected' : '' }}>General Physician</option>
                        <option value="Cardiologist" {{ old('specialization') == 'Cardiologist' ? 'selected' : '' }}>Cardiologist</option>
                        <option value="Dentist" {{ old('specialization') == 'Dentist' ? 'selected' : '' }}>Dentist</option>
                        <option value="Dermatologist" {{ old('specialization') == 'Dermatologist' ? 'selected' : '' }}>Dermatologist</option>
                        <option value="Pediatrician" {{ old('specialization') == 'Pediatrician' ? 'selected' : '' }}>Pediatrician</option>
                        <option value="Orthopedic" {{ old('specialization') == 'Orthopedic' ? 'selected' : '' }}>Orthopedic</option>
                        <option value="Neurologist" {{ old('specialization') == 'Neurologist' ? 'selected' : '' }}>Neurologist</option>
                        <option value="Ophthalmologist" {{ old('specialization') == 'Ophthalmologist' ? 'selected' : '' }}>Ophthalmologist</option>
                    </select>
                    @error('specialization')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="consultation_fee" class="form-label">Consultation Fee ($) *</label>
                    <input type="number" step="0.01" class="form-control @error('consultation_fee') is-invalid @enderror" 
                           id="consultation_fee" name="consultation_fee" value="{{ old('consultation_fee') }}" required>
                    @error('consultation_fee')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="email" class="form-label">Email *</label>
                    <input type="email" class="form-control @error('email') is-invalid @enderror" 
                           id="email" name="email" value="{{ old('email') }}" required>
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="phone" class="form-label">Phone *</label>
                    <input type="text" class="form-control @error('phone') is-invalid @enderror" 
                           id="phone" name="phone" value="{{ old('phone') }}" required>
                    @error('phone')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
            
            <div class="mb-3">
                <label for="qualifications" class="form-label">Qualifications *</label>
                <textarea class="form-control @error('qualifications') is-invalid @enderror" 
                          id="qualifications" name="qualifications" rows="3" required>{{ old('qualifications') }}</textarea>
                @error('qualifications')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            
            <div class="mb-3">
                <label for="clinic_assignment" class="form-label">Clinic Assignment *</label>
                <input type="text" class="form-control @error('clinic_assignment') is-invalid @enderror" 
                       id="clinic_assignment" name="clinic_assignment" value="{{ old('clinic_assignment') }}" required>
                @error('clinic_assignment')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            
            <div class="mt-3">
                <button type="submit" class="btn btn-primary">Add Doctor</button>
                <a href="{{ route('doctors.index') }}" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection