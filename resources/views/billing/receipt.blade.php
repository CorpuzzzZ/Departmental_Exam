<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Receipt - {{ $transaction->invoice_number }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            margin: 0;
            padding: 20px;
        }
        .receipt-container {
            max-width: 800px;
            margin: 0 auto;
            border: 1px solid #ddd;
            padding: 20px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .header h1 {
            margin: 0;
            color: #2c3e50;
        }
        .header p {
            margin: 5px 0;
            color: #7f8c8d;
        }
        .invoice-details {
            margin-bottom: 20px;
        }
        .invoice-details table {
            width: 100%;
        }
        .invoice-details td {
            padding: 5px 0;
        }
        .patient-details, .appointment-details {
            margin-bottom: 20px;
        }
        .patient-details h3, .appointment-details h3 {
            background: #ecf0f1;
            padding: 8px;
            margin: 0 0 10px 0;
        }
        table.items {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        table.items th, table.items td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        table.items th {
            background: #34495e;
            color: white;
        }
        .total {
            text-align: right;
            margin-top: 20px;
            padding-top: 10px;
            border-top: 2px solid #333;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 10px;
            border-top: 1px solid #ddd;
            font-size: 12px;
            color: #7f8c8d;
        }
        .status-paid {
            color: #27ae60;
            font-weight: bold;
        }
        .status-pending {
            color: #e74c3c;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="receipt-container">
        <div class="header">
            <h1>Healthcare Clinic</h1>
            <p>123 Medical Street, City</p>
            <p>Phone: (123) 456-7890 | Email: info@clinic.com</p>
        </div>

        <div class="invoice-details">
            <table>
                <tr>
                    <td><strong>Invoice Number:</strong></td>
                    <td>{{ $transaction->invoice_number }}</td>
                    <td><strong>Date:</strong></td>
                    <td>{{ $transaction->created_at->format('F d, Y') }}</td>
                </tr>
                <tr>
                    <td><strong>Payment Status:</strong></td>
                    <td colspan="3">
                        <span class="{{ $transaction->payment_status == 'paid' ? 'status-paid' : 'status-pending' }}">
                            {{ strtoupper($transaction->payment_status) }}
                        </span>
                    </td>
                </tr>
                @if($transaction->payment_date)
                <tr>
                    <td><strong>Payment Date:</strong></td>
                    <td colspan="3">{{ $transaction->payment_date->format('F d, Y h:i A') }}</td>
                </tr>
                @endif
            </table>
        </div>

        <div class="patient-details">
            <h3>Patient Information</h3>
            <p><strong>Name:</strong> {{ $transaction->patient->full_name }}</p>
            <p><strong>Email:</strong> {{ $transaction->patient->email }}</p>
            <p><strong>Phone:</strong> {{ $transaction->patient->phone }}</p>
        </div>

        <div class="appointment-details">
            <h3>Appointment Information</h3>
            <p><strong>Doctor:</strong> Dr. {{ $transaction->appointment->doctor->full_name }} ({{ $transaction->appointment->doctor->specialization }})</p>
            <p><strong>Date & Time:</strong> {{ $transaction->appointment->appointment_datetime->format('F d, Y h:i A') }}</p>
        </div>

        <table class="items">
            <thead>
                <tr>
                    <th>Description</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Consultation Fee - Dr. {{ $transaction->appointment->doctor->full_name }}</td>
                    <td class="text-end">${{ number_format($transaction->appointment->doctor->consultation_fee, 2) }}</td>
                </tr>
                @if($transaction->additional_services)
                    @foreach(json_decode($transaction->additional_services, true) ?? [] as $service)
                        <tr>
                            <td>{{ $service['name'] }} (Additional Service)</td>
                            <td class="text-end">${{ number_format($service['cost'], 2) }}</td>
                        </tr>
                    @endforeach
                @endif
                @if($transaction->appointment->service)
                    <tr>
                        <td>{{ $transaction->appointment->service->service_name }}</td>
                        <td class="text-end">${{ number_format($transaction->appointment->service->fee, 2) }}</td>
                    </tr>
                @endif
            </tbody>
        </table>

        <div class="total">
            <p><strong>Total Amount:</strong> ${{ number_format($transaction->total_amount, 2) }}</p>
            <p><strong>Paid Amount:</strong> ${{ number_format($transaction->paid_amount, 2) }}</p>
            @if($transaction->outstanding_balance > 0)
                <p><strong>Outstanding Balance:</strong> ${{ number_format($transaction->outstanding_balance, 2) }}</p>
            @endif
            @if($transaction->payment_method)
                <p><strong>Payment Method:</strong> {{ ucfirst($transaction->payment_method) }}</p>
            @endif
        </div>

        @if($transaction->notes)
            <div class="notes">
                <h3>Notes</h3>
                <p>{{ $transaction->notes }}</p>
            </div>
        @endif

        <div class="footer">
            <p>Thank you for choosing our clinic. This is a computer-generated receipt.</p>
            <p>For any queries, please contact our billing department.</p>
        </div>
    </div>
</body>
</html>