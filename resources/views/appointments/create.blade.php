{{-- resources/views/appointments/create.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="card">
    <div class="card-header">
        <h3>Schedule New Appointment</h3>
    </div>
    <div class="card-body">
        <form action="{{ route('appointments.store') }}" method="POST">
            @csrf
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="patient_id" class="form-label">Select Patient *</label>
                    <select class="form-control @error('patient_id') is-invalid @enderror" 
                            id="patient_id" name="patient_id" required>
                        <option value="">Select Patient</option>
                        @foreach($patients as $patient)
                            <option value="{{ $patient->id }}" {{ old('patient_id', request('patient_id')) == $patient->id ? 'selected' : '' }}>
                                {{ $patient->full_name }} ({{ $patient->patient_id }})
                            </option>
                        @endforeach
                    </select>
                    @error('patient_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="doctor_id" class="form-label">Select Doctor *</label>
                    <select class="form-control @error('doctor_id') is-invalid @enderror" 
                            id="doctor_id" name="doctor_id" required>
                        <option value="">Select Doctor</option>
                        @foreach($doctors as $doctor)
                            <option value="{{ $doctor->id }}" data-fee="{{ $doctor->consultation_fee }}">
                                Dr. {{ $doctor->full_name }} - {{ $doctor->specialization }} (${{ number_format($doctor->consultation_fee, 2) }})
                            </option>
                        @endforeach
                    </select>
                    @error('doctor_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="service_id" class="form-label">Service Type (Optional)</label>
                    <select class="form-control" id="service_id" name="service_id">
                        <option value="">Consultation Only</option>
                        @foreach($services as $service)
                            <option value="{{ $service->id }}" data-fee="{{ $service->fee }}">
                                {{ $service->service_name }} - ${{ number_format($service->fee, 2) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="appointment_datetime" class="form-label">Appointment Date & Time *</label>
                    <input type="datetime-local" class="form-control @error('appointment_datetime') is-invalid @enderror" 
                           id="appointment_datetime" name="appointment_datetime" required>
                    <small class="text-muted">Select a date and time for the appointment</small>
                    @error('appointment_datetime')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
            
            <div class="mb-3">
                <label for="symptoms" class="form-label">Symptoms / Chief Complaint</label>
                <textarea class="form-control" id="symptoms" name="symptoms" rows="3" 
                          placeholder="Describe the patient's symptoms...">{{ old('symptoms') }}</textarea>
            </div>
            
            <div class="mb-3">
                <label for="notes" class="form-label">Additional Notes</label>
                <textarea class="form-control" id="notes" name="notes" rows="2" 
                          placeholder="Any additional information...">{{ old('notes') }}</textarea>
            </div>
            
            <div class="alert alert-info">
                <strong>Total Amount:</strong> $<span id="totalAmount">0.00</span>
            </div>
            
            <div class="mt-3">
                <button type="submit" class="btn btn-primary">Schedule Appointment</button>
                <a href="{{ route('appointments.index') }}" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('doctor_id').addEventListener('change', calculateTotal);
document.getElementById('service_id').addEventListener('change', calculateTotal);

function calculateTotal() {
    let doctorFee = 0;
    let serviceFee = 0;
    
    let doctorSelect = document.getElementById('doctor_id');
    if(doctorSelect.selectedIndex > 0) {
        doctorFee = parseFloat(doctorSelect.options[doctorSelect.selectedIndex].getAttribute('data-fee'));
    }
    
    let serviceSelect = document.getElementById('service_id');
    if(serviceSelect.selectedIndex > 0) {
        serviceFee = parseFloat(serviceSelect.options[serviceSelect.selectedIndex].getAttribute('data-fee'));
    }
    
    let total = doctorFee + serviceFee;
    document.getElementById('totalAmount').innerText = total.toFixed(2);
}
</script>
@endsection