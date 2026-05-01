{{-- resources/views/appointments/create.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="container">
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h3>Schedule New Appointment</h3>
        </div>
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            
            <form action="{{ route('appointments.store') }}" method="POST" id="appointmentForm">
                @csrf
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="patient_id" class="form-label">Select Patient *</label>
                        <select class="form-control @error('patient_id') is-invalid @enderror" 
                                id="patient_id" name="patient_id" required>
                            <option value="">Select Patient</option>
                            @foreach($patients as $patient)
                                <option value="{{ $patient->id }}" {{ old('patient_id', $selectedPatientId ?? '') == $patient->id ? 'selected' : '' }}>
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
                                <option value="{{ $doctor->id }}" data-fee="{{ $doctor->consultation_fee }}" {{ old('doctor_id', $selectedDoctorId ?? '') == $doctor->id ? 'selected' : '' }}>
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
                        <label for="appointment_date" class="form-label">Appointment Date *</label>
                        <input type="date" class="form-control" id="appointment_date" name="appointment_date" 
                               value="{{ old('appointment_date', $selectedDate ?? '') }}" required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="appointment_time" class="form-label">Appointment Time *</label>
                        <select class="form-control" id="appointment_time" name="appointment_time" required>
                            <option value="">Select Doctor First</option>
                        </select>
                    </div>
                    
                    <input type="hidden" name="appointment_datetime" id="appointment_datetime">
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="service_id" class="form-label">Additional Service (Optional)</label>
                        <select class="form-control" id="service_id" name="service_id">
                            <option value="">None</option>
                            @foreach($services as $service)
                                <option value="{{ $service->id }}" data-fee="{{ $service->fee }}">
                                    {{ $service->service_name }} - ${{ number_format($service->fee, 2) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Total Amount</label>
                        <h4>$<span id="totalAmount">0.00</span></h4>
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
                
                <div class="mt-3">
                    <button type="submit" class="btn btn-primary">Schedule Appointment</button>
                    <a href="{{ route('appointments.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    $('#doctor_id').change(function() {
        var doctorId = $(this).val();
        var date = $('#appointment_date').val();
        
        if (doctorId && date) {
            loadAvailableSlots(doctorId, date);
        }
        calculateTotal();
    });
    
    $('#appointment_date').change(function() {
        var doctorId = $('#doctor_id').val();
        var date = $(this).val();
        
        if (doctorId && date) {
            loadAvailableSlots(doctorId, date);
        }
    });
    
    $('#service_id').change(function() {
        calculateTotal();
    });
    
    function loadAvailableSlots(doctorId, date) {
        $.ajax({
            url: '{{ route("appointments.available-slots") }}',
            method: 'GET',
            data: {
                doctor_id: doctorId,
                date: date
            },
            success: function(response) {
                var timeSelect = $('#appointment_time');
                timeSelect.empty();
                timeSelect.append('<option value="">Select Time</option>');
                
                if (response.slots && response.slots.length > 0) {
                    $.each(response.slots, function(index, slot) {
                        timeSelect.append('<option value="' + slot.datetime + '">' + slot.time + '</option>');
                    });
                } else {
                    timeSelect.append('<option value="">No available slots</option>');
                }
            },
            error: function(xhr) {
                console.log('Error loading slots:', xhr);
            }
        });
    }
    
    $('#appointment_time').change(function() {
        var datetime = $(this).val();
        $('#appointment_datetime').val(datetime);
    });
    
    function calculateTotal() {
        var doctorFee = 0;
        var serviceFee = 0;
        
        var doctorSelect = $('#doctor_id option:selected');
        if (doctorSelect.val()) {
            doctorFee = parseFloat(doctorSelect.data('fee')) || 0;
        }
        
        var serviceSelect = $('#service_id option:selected');
        if (serviceSelect.val()) {
            serviceFee = parseFloat(serviceSelect.data('fee')) || 0;
        }
        
        var total = doctorFee + serviceFee;
        $('#totalAmount').text(total.toFixed(2));
    }
    
    $('#appointmentForm').on('submit', function(e) {
        if (!$('#appointment_datetime').val()) {
            e.preventDefault();
            alert('Please select an appointment time');
            return false;
        }
    });
});
</script>
@endsection