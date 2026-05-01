{{-- resources/views/billing/index.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Billing Center</h2>
    <div>
        <a href="{{ route('reports.revenue') }}" class="btn btn-info">Revenue Reports</a>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-3">
        <div class="stat-card">
            <h6>Total Revenue</h6>
            <h4>${{ number_format($transactions->where('payment_status', 'paid')->sum('paid_amount'), 2) }}</h4>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <h6>Outstanding Balance</h6>
            <h4 class="text-warning">${{ number_format($transactions->sum('outstanding_balance'), 2) }}</h4>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <h6>Today's Collection</h6>
            <h4>${{ number_format($transactions->whereDate('payment_date', today())->sum('paid_amount'), 2) }}</h4>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <h6>Pending Payments</h6>
            <h4 class="text-danger">{{ $transactions->where('payment_status', 'pending')->count() }}</h4>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Invoice #</th>
                        <th>Patient</th>
                        <th>Date</th>
                        <th>Total Amount</th>
                        <th>Paid</th>
                        <th>Balance</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($transactions as $transaction)
                    <tr>
                        <td><strong>{{ $transaction->invoice_number }}</strong></td>
                        <td>{{ $transaction->patient->full_name }}</td>
                        <td>{{ $transaction->created_at->format('d M Y') }}</td>
                        <td>${{ number_format($transaction->total_amount, 2) }}</td>
                        <td>${{ number_format($transaction->paid_amount, 2) }}</td>
                        <td>${{ number_format($transaction->outstanding_balance, 2) }}</td>
                        <td>
                            <span class="badge bg-{{ $transaction->payment_status == 'paid' ? 'success' : ($transaction->payment_status == 'pending' ? 'danger' : 'warning') }}">
                                {{ ucfirst($transaction->payment_status) }}
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('billing.show', $transaction) }}" class="btn btn-sm btn-info">View Details</a>
                            @if($transaction->payment_status != 'paid' && $transaction->outstanding_balance > 0)
                                <button class="btn btn-sm btn-success" onclick="showPaymentModal({{ $transaction->id }})">Pay Now</button>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $transactions->links() }}
    </div>
</div>

<!-- Payment Modal -->
<div class="modal fade" id="paymentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Process Payment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="paymentForm" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Amount to Pay ($)</label>
                        <input type="number" step="0.01" class="form-control" name="amount" id="paymentAmount" required>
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
function showPaymentModal(transactionId) {
    let modal = document.getElementById('paymentModal');
    let form = document.getElementById('paymentForm');
    form.action = '/billing/' + transactionId + '/payment';
    
    // Set max amount
    fetch('/billing/' + transactionId + '/details')
        .then(response => response.json())
        .then(data => {
            document.getElementById('paymentAmount').max = data.outstanding_balance;
            document.getElementById('paymentAmount').placeholder = 'Max: $' + data.outstanding_balance;
        });
    
    new bootstrap.Modal(modal).show();
}
</script>
@endsection