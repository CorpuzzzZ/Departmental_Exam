@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="mb-3">
        <a href="{{ route('billing.index') }}" class="btn btn-secondary">← Back to Billing</a>
        
        {{-- FIXED: Use url() helper instead of route() --}}
        <a href="{{ url('billing/' . $transaction->id . '/receipt') }}" class="btn btn-info">
            Download Receipt
        </a>
        
        @if($transaction->payment_status != 'paid' && $transaction->outstanding_balance > 0)
            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#paymentModal">
                Process Payment
            </button>
        @endif
        
        @if($transaction->appointment->status == 'cancelled' && $transaction->paid_amount > 0)
            <button type="button" class="btn btn-warning" onclick="confirmRefund()">
                Process Refund
            </button>
        @endif
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5>Invoice Details</h5>
                </div>
                <div class="card-body">
                    <p><strong>Invoice Number:</strong> {{ $transaction->invoice_number }}</p>
                    <p><strong>Invoice Date:</strong> {{ $transaction->created_at->format('F d, Y h:i A') }}</p>
                    <p><strong>Payment Status:</strong> 
                        <span class="badge bg-{{ $transaction->payment_status == 'paid' ? 'success' : ($transaction->payment_status == 'pending' ? 'danger' : 'warning') }}">
                            {{ ucfirst($transaction->payment_status) }}
                        </span>
                    </p>
                    @if($transaction->payment_date)
                        <p><strong>Payment Date:</strong> {{ $transaction->payment_date->format('F d, Y h:i A') }}</p>
                    @endif
                    @if($transaction->payment_method)
                        <p><strong>Payment Method:</strong> {{ ucfirst($transaction->payment_method) }}</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header bg-info text-white">
                    <h5>Patient Information</h5>
                </div>
                <div class="card-body">
                    <p><strong>Name:</strong> {{ $transaction->patient->full_name }}</p>
                    <p><strong>Email:</strong> {{ $transaction->patient->email }}</p>
                    <p><strong>Phone:</strong> {{ $transaction->patient->phone }}</p>
                    <a href="{{ route('patients.show', $transaction->patient) }}" class="btn btn-sm btn-info">View Patient</a>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card mb-4">
                <div class="card-header bg-success text-white">
                    <h5>Appointment Details</h5>
                </div>
                <div class="card-body">
                    <p><strong>Appointment Date:</strong> {{ $transaction->appointment->appointment_datetime->format('F d, Y h:i A') }}</p>
                    <p><strong>Doctor:</strong> Dr. {{ $transaction->appointment->doctor->full_name }} ({{ $transaction->appointment->doctor->specialization }})</p>
                    @if($transaction->appointment->service)
                        <p><strong>Additional Service:</strong> {{ $transaction->appointment->service->service_name }}</p>
                    @endif
                    <p><strong>Status:</strong> 
                        <span class="badge bg-{{ $transaction->appointment->status == 'completed' ? 'success' : ($transaction->appointment->status == 'cancelled' ? 'danger' : 'warning') }}">
                            {{ ucfirst($transaction->appointment->status) }}
                        </span>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-warning">
                    <h5>Payment Breakdown</h5>
                </div>
                <div class="card-body">
                    <table class="table table-bordered">
                        <tr>
                            <td><strong>Consultation Fee</strong></td>
                            <td class="text-end">${{ number_format($transaction->appointment->doctor->consultation_fee, 2) }}</td>
                        </tr>
                        @if($transaction->additional_services)
                            @foreach(json_decode($transaction->additional_services, true) ?? [] as $service)
                                <tr>
                                    <td><strong>{{ $service['name'] }}</strong> <small class="text-muted">(Additional Service)</small></td>
                                    <td class="text-end">${{ number_format($service['cost'], 2) }}</td>
                                </tr>
                            @endforeach
                        @endif
                        <tr class="table-active">
                            <td><strong>Total Amount</strong></td>
                            <td class="text-end"><strong>${{ number_format($transaction->total_amount, 2) }}</strong></td>
                        </tr>
                        <tr>
                            <td>Paid Amount</strong></td>
                            <td class="text-end text-success">${{ number_format($transaction->paid_amount, 2) }}</td>
                        </tr>
                        <tr>
                            <td>Outstanding Balance</strong></td>
                            <td class="text-end text-danger">${{ number_format($transaction->outstanding_balance, 2) }}</td>
                        </tr>
                    </table>

                    @if($transaction->notes)
                        <div class="mt-3">
                            <strong>Notes:</strong>
                            <p class="text-muted">{{ $transaction->notes }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if($transaction->payment_status != 'paid' && $transaction->outstanding_balance > 0)
    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5>Add Additional Service</h5>
                </div>
                <div class="card-body">
                    <form action="{{ url('billing/' . $transaction->id . '/service') }}" method="POST" class="row g-3">
                        @csrf
                        <div class="col-md-5">
                            <input type="text" name="service_name" class="form-control" placeholder="Service Name" required>
                        </div>
                        <div class="col-md-5">
                            <input type="number" step="0.01" name="service_cost" class="form-control" placeholder="Cost" required>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">Add Service</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>

<!-- Payment Modal -->
<div class="modal fade" id="paymentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Process Payment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ url('billing/' . $transaction->id . '/payment') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Amount to Pay ($)</label>
                        <input type="number" step="0.01" class="form-control" name="amount" 
                               max="{{ $transaction->outstanding_balance }}" 
                               value="{{ $transaction->outstanding_balance }}" required>
                        <small class="text-muted">Outstanding balance: ${{ number_format($transaction->outstanding_balance, 2) }}</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Payment Method</label>
                        <select class="form-control" name="payment_method" required>
                            <option value="cash">Cash</option>
                            <option value="card">Credit/Debit Card</option>
                            <option value="insurance">Insurance</option>
                            <option value="online">Online Payment</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Process Payment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function confirmRefund() {
    if (confirm('Are you sure you want to process a refund? This action cannot be undone.')) {
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = '{{ url("billing/" . $transaction->id . "/refund") }}';
        var csrfToken = document.createElement('input');
        csrfToken.type = 'hidden';
        csrfToken.name = '_token';
        csrfToken.value = '{{ csrf_token() }}';
        form.appendChild(csrfToken);
        document.body.appendChild(form);
        form.submit();
    }
}
</script>
@endsection