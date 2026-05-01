@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="mb-3">
        <a href="{{ route('billing.index') }}" class="btn btn-secondary">← Back to Billing</a>
    </div>

    <div class="card">
        <div class="card-header">
            <h5>Revenue Report</h5>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('reports.revenue') }}" class="row g-3 mb-4">
                <div class="col-md-3">
                    <label>Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="{{ $startDate->format('Y-m-d') }}">
                </div>
                <div class="col-md-3">
                    <label>End Date</label>
                    <input type="date" name="end_date" class="form-control" value="{{ $endDate->format('Y-m-d') }}">
                </div>
                <div class="col-md-3">
                    <label>Group By</label>
                    <select name="group_by" class="form-control">
                        <option value="day" {{ $groupBy == 'day' ? 'selected' : '' }}>Day</option>
                        <option value="month" {{ $groupBy == 'month' ? 'selected' : '' }}>Month</option>
                        <option value="doctor" {{ $groupBy == 'doctor' ? 'selected' : '' }}>Doctor</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn btn-primary w-100">Generate Report</button>
                </div>
            </form>

            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <h6>Total Revenue</h6>
                            <h3>${{ number_format($totalRevenue, 2) }}</h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-info text-white">
                        <div class="card-body">
                            <h6>Total Transactions</h6>
                            <h3>{{ $totalTransactions }}</h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-warning text-white">
                        <div class="card-body">
                            <h6>Average Transaction</h6>
                            <h3>${{ number_format($averageTransaction, 2) }}</h3>
                        </div>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            @if($groupBy == 'doctor')
                                <th>Doctor Name</th>
                                <th>Specialization</th>
                                <th>Number of Appointments</th>
                                <th>Total Revenue</th>
                                <th>Average per Appointment</th>
                            @elseif($groupBy == 'month')
                                <th>Month</th>
                                <th>Number of Transactions</th>
                                <th>Total Revenue</th>
                                <th>Average per Day</th>
                            @else
                                <th>Date</th>
                                <th>Number of Transactions</th>
                                <th>Daily Revenue</th>
                                <th>Cumulative Revenue</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @php $cumulative = 0; @endphp
                        @forelse($revenue as $item)
                            <tr>
                                @if($groupBy == 'doctor')
                                    <td>Dr. {{ $item->first_name }} {{ $item->last_name }}</td>
                                    <td>{{ $item->specialization }}</td>
                                    <td>{{ $item->transaction_count }}</td>
                                    <td>${{ number_format($item->total_revenue, 2) }}</td>
                                    <td>${{ number_format($item->average_payment ?? ($item->total_revenue / $item->transaction_count), 2) }}</td>
                                @elseif($groupBy == 'month')
                                    <td>{{ \Carbon\Carbon::parse($item->month)->format('F Y') }}</td>
                                    <td>{{ $item->transaction_count }}</td>
                                    <td>${{ number_format($item->total_revenue, 2) }}</td>
                                    <td>${{ number_format($item->total_revenue / $item->transaction_count, 2) }}</td>
                                @else
                                    <td>{{ \Carbon\Carbon::parse($item->date)->format('M d, Y') }}</td>
                                    <td>{{ $item->transaction_count }}</td>
                                    <td>${{ number_format($item->daily_revenue, 2) }}</td>
                                    @php $cumulative += $item->daily_revenue; @endphp
                                    <td>${{ number_format($cumulative, 2) }}</td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center">No data found for the selected period.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection