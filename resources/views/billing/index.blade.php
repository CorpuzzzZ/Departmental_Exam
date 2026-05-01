@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Billing Center</h2>
        <div>
            <a href="{{ route('reports.revenue') }}" class="btn btn-info">Revenue Reports</a>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <h6>Total Revenue</h6>
                    <h3>${{ number_format($summary['total_revenue'] ?? 0, 2) }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <h6>Outstanding Balance</h6>
                    <h3>${{ number_format($summary['outstanding_balance'] ?? 0, 2) }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <h6>Today's Collection</h6>
                    <h3>${{ number_format($summary['today_collection'] ?? 0, 2) }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-danger text-white">
                <div class="card-body">
                    <h6>Pending Payments</h6>
                    <h3>{{ $summary['pending_count'] ?? 0 }}</h3>
                </div>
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
                        @forelse($transactions as $transaction)
                        <tr>
                            <td><strong>{{ $transaction->invoice_number }}</strong></td>
                            <td>
                                {{ $transaction->patient->full_name }}<br>
                                <small class="text-muted">{{ $transaction->patient->phone }}</small>
                            </td>
                            <td>{{ $transaction->created_at->format('M d, Y') }}</td>
                            <td>${{ number_format($transaction->total_amount, 2) }}</td>
                            <td>${{ number_format($transaction->paid_amount, 2) }}</td>
                            <td>${{ number_format($transaction->outstanding_balance, 2) }}</td>
                            <td>
                                <span class="badge bg-{{ $transaction->payment_status == 'paid' ? 'success' : ($transaction->payment_status == 'pending' ? 'danger' : 'warning') }}">
                                    {{ ucfirst($transaction->payment_status) }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ route('billing.show', $transaction) }}" class="btn btn-sm btn-info">View</a>
                                @if($transaction->payment_status != 'paid' && $transaction->outstanding_balance > 0)
                                    <button class="btn btn-sm btn-success" onclick="showPaymentModal({{ $transaction->id }}, {{ $transaction->outstanding_balance }})">Pay</button>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center">No transactions found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $transactions->links() }}
        </div>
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
function showPaymentModal(transactionId, outstandingBalance) {
    const modal = new bootstrap.Modal(document.getElementById('paymentModal'));
    const form = document.getElementById('paymentForm');
    const amountInput = document.getElementById('paymentAmount');
    
    form.action = '/billing/' + transactionId + '/payment';
    amountInput.max = outstandingBalance;
    amountInput.value = outstandingBalance;
    amountInput.placeholder = 'Max: $' + outstandingBalance;
    
    modal.show();
}
</script>
@endsection