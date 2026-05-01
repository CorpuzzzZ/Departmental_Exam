<?php
// app/Http/Controllers/BillingController.php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\Appointment;
use App\Models\Doctor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class BillingController extends Controller
{
    public function index()
    {
        $transactions = Transaction::with(['patient', 'appointment.doctor'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);
        
        $summary = [
            'total_revenue' => Transaction::where('payment_status', 'paid')->sum('paid_amount'),
            'outstanding_balance' => Transaction::whereIn('payment_status', ['pending', 'partial'])->sum('outstanding_balance'),
            'today_collection' => Transaction::whereDate('payment_date', today())->where('payment_status', 'paid')->sum('paid_amount'),
            'pending_count' => Transaction::where('payment_status', 'pending')->count(),
            'partial_count' => Transaction::where('payment_status', 'partial')->count(),
            'refunded_count' => Transaction::where('payment_status', 'refunded')->count(),
        ];
        
        return view('billing.index', compact('transactions', 'summary'));
    }
    
    public function show(Transaction $transaction)
    {
        $transaction->load(['patient', 'appointment.doctor']);
        
        return view('billing.show', compact('transaction'));
    }
    
    public function processPayment(Request $request, Transaction $transaction)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01|max:' . $transaction->outstanding_balance,
            'payment_method' => 'required|in:cash,card,insurance,online',
            'payment_reference' => 'nullable|string',
        ]);
        
        DB::beginTransaction();
        
        try {
            $newPaidAmount = $transaction->paid_amount + $request->amount;
            $newOutstandingBalance = $transaction->total_amount - $newPaidAmount;
            
            $transaction->paid_amount = $newPaidAmount;
            $transaction->outstanding_balance = $newOutstandingBalance;
            $transaction->payment_method = $request->payment_method;
            $transaction->payment_date = now();
            
            if ($newOutstandingBalance <= 0) {
                $transaction->payment_status = 'paid';
                // Update appointment status to confirmed if payment complete
                if ($transaction->appointment && $transaction->appointment->status == 'pending') {
                    $transaction->appointment->update(['status' => 'confirmed']);
                }
            } else {
                $transaction->payment_status = 'partial';
            }
            
            // Add payment record notes
            $paymentNote = "Payment: \${$request->amount} via " . strtoupper($request->payment_method);
            if ($request->payment_reference) {
                $paymentNote .= " (Ref: {$request->payment_reference})";
            }
            $paymentNote .= " on " . now()->toDateTimeString();
            
            $transaction->notes = $transaction->notes 
                ? $transaction->notes . "\n" . $paymentNote 
                : $paymentNote;
            
            $transaction->save();
            
            DB::commit();
            
            return redirect()->route('billing.show', $transaction)
                ->with('success', 'Payment processed successfully!');
                
        } catch (\Exception $e) {
            DB::rollback();
            return back()->with('error', 'Failed to process payment. Please try again.');
        }
    }
    
    public function addService(Request $request, Transaction $transaction)
    {
        $request->validate([
            'service_name' => 'required|string',
            'service_cost' => 'required|numeric|min:0',
        ]);
        
        DB::beginTransaction();
        
        try {
            $additionalServices = $transaction->additional_services 
                ? json_decode($transaction->additional_services, true) 
                : [];
                
            $additionalServices[] = [
                'id' => uniqid(),
                'name' => $request->service_name,
                'cost' => $request->service_cost,
                'date' => now()->toDateTimeString(),
            ];
            
            $additionalServicesTotal = array_sum(array_column($additionalServices, 'cost'));
            
            $transaction->additional_services = json_encode($additionalServices);
            $transaction->total_amount = $transaction->appointment->doctor->consultation_fee + $additionalServicesTotal;
            $transaction->outstanding_balance = $transaction->total_amount - $transaction->paid_amount;
            $transaction->save();
            
            DB::commit();
            
            return redirect()->route('billing.show', $transaction)
                ->with('success', 'Additional service added successfully!');
                
        } catch (\Exception $e) {
            DB::rollback();
            return back()->with('error', 'Failed to add service. Please try again.');
        }
    }
    
    public function removeService(Transaction $transaction, $serviceId)
    {
        DB::beginTransaction();
        
        try {
            $additionalServices = json_decode($transaction->additional_services, true);
            
            $additionalServices = array_filter($additionalServices, function($service) use ($serviceId) {
                return $service['id'] != $serviceId;
            });
            
            $additionalServices = array_values($additionalServices); // Re-index
            
            $transaction->additional_services = !empty($additionalServices) ? json_encode($additionalServices) : null;
            
            $additionalServicesTotal = array_sum(array_column($additionalServices, 'cost'));
            $transaction->total_amount = $transaction->appointment->doctor->consultation_fee + $additionalServicesTotal;
            $transaction->outstanding_balance = $transaction->total_amount - $transaction->paid_amount;
            $transaction->save();
            
            DB::commit();
            
            return redirect()->route('billing.show', $transaction)
                ->with('success', 'Service removed successfully!');
                
        } catch (\Exception $e) {
            DB::rollback();
            return back()->with('error', 'Failed to remove service.');
        }
    }
    
    public function processRefund(Transaction $transaction)
    {
        if (!in_array($transaction->payment_status, ['paid', 'partial'])) {
            return back()->with('error', 'No payment to refund.');
        }
        
        if ($transaction->appointment->status != 'cancelled') {
            return back()->with('error', 'Refunds can only be processed for cancelled appointments.');
        }
        
        DB::beginTransaction();
        
        try {
            // Calculate refund amount
            $refundAmount = $transaction->paid_amount;
            
            // Apply cancellation fee if within 24 hours
            $hoursUntilAppointment = now()->diffInHours($transaction->appointment->appointment_datetime);
            if ($hoursUntilAppointment < 24) {
                $cancellationFee = $transaction->total_amount * 0.20; // 20% cancellation fee
                $refundAmount = max(0, $transaction->paid_amount - $cancellationFee);
            }
            
            $transaction->paid_amount = 0;
            $transaction->outstanding_balance = $transaction->total_amount;
            $transaction->payment_status = 'refunded';
            $transaction->notes = ($transaction->notes ? $transaction->notes . "\n" : '') . 
                "REFUND: $" . number_format($refundAmount, 2) . " processed on " . now()->toDateTimeString();
            $transaction->save();
            
            DB::commit();
            
            $message = "Refund of $" . number_format($refundAmount, 2) . " processed successfully!";
            if ($hoursUntilAppointment < 24 && $refundAmount < $transaction->paid_amount) {
                $message .= " Note: 20% cancellation fee was applied.";
            }
            
            return redirect()->route('billing.show', $transaction)
                ->with('success', $message);
                
        } catch (\Exception $e) {
            DB::rollback();
            return back()->with('error', 'Failed to process refund.');
        }
    }
    
    public function generateReceipt(Transaction $transaction)
    {
        $transaction->load(['patient', 'appointment.doctor']);
        
        $pdf = Pdf::loadView('billing.receipt', compact('transaction'));
        
        return $pdf->download('receipt-' . $transaction->invoice_number . '.pdf');
    }
    
    public function revenueReport(Request $request)
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'group_by' => 'nullable|in:doctor,service,day,month',
        ]);
        
        $startDate = $request->start_date ?: now()->startOfMonth();
        $endDate = $request->end_date ?: now()->endOfMonth();
        $groupBy = $request->group_by ?: 'day';
        
        $baseQuery = Transaction::whereBetween('created_at', [$startDate, $endDate])
            ->where('payment_status', 'paid');
        
        switch ($groupBy) {
            case 'doctor':
                $revenue = $baseQuery->select(
                        'doctors.id',
                        'doctors.first_name',
                        'doctors.last_name',
                        'doctors.specialization',
                        DB::raw('SUM(transactions.paid_amount) as total_revenue'),
                        DB::raw('COUNT(transactions.id) as transaction_count'),
                        DB::raw('AVG(transactions.paid_amount) as average_payment')
                    )
                    ->join('appointments', 'transactions.appointment_id', '=', 'appointments.id')
                    ->join('doctors', 'appointments.doctor_id', '=', 'doctors.id')
                    ->groupBy('doctors.id', 'doctors.first_name', 'doctors.last_name', 'doctors.specialization')
                    ->orderBy('total_revenue', 'desc')
                    ->get();
                break;
                
            case 'service':
                $revenue = $baseQuery->select(
                        'services.id',
                        'services.service_name',
                        DB::raw('COUNT(transactions.id) as transaction_count'),
                        DB::raw('SUM(transactions.total_amount) as total_amount')
                    )
                    ->join('appointments', 'transactions.appointment_id', '=', 'appointments.id')
                    ->leftJoin('services', 'appointments.service_id', '=', 'services.id')
                    ->groupBy('services.id', 'services.service_name')
                    ->get();
                break;
                
            case 'month':
                $revenue = $baseQuery->select(
                        DB::raw("DATE_FORMAT(created_at, '%Y-%m') as month"),
                        DB::raw('SUM(paid_amount) as total_revenue'),
                        DB::raw('COUNT(id) as transaction_count')
                    )
                    ->groupBy(DB::raw("DATE_FORMAT(created_at, '%Y-%m')"))
                    ->orderBy('month', 'desc')
                    ->get();
                break;
                
            default: // day
                $revenue = $baseQuery->select(
                        DB::raw('DATE(created_at) as date'),
                        DB::raw('SUM(paid_amount) as daily_revenue'),
                        DB::raw('COUNT(id) as transaction_count')
                    )
                    ->groupBy(DB::raw('DATE(created_at)'))
                    ->orderBy('date', 'desc')
                    ->get();
        }
        
        $totalRevenue = $baseQuery->sum('paid_amount');
        $totalTransactions = $baseQuery->count();
        $averageTransaction = $totalTransactions > 0 ? $totalRevenue / $totalTransactions : 0;
        
        return view('billing.reports', compact(
            'revenue', 
            'totalRevenue', 
            'totalTransactions', 
            'averageTransaction',
            'startDate', 
            'endDate',
            'groupBy'
        ));
    }
    
    public function invoice(Transaction $transaction)
    {
        $transaction->load(['patient', 'appointment.doctor']);
        
        return view('billing.invoice', compact('transaction'));
    }
    
    public function getTransactionDetails(Transaction $transaction)
    {
        return response()->json([
            'outstanding_balance' => $transaction->outstanding_balance,
            'total_amount' => $transaction->total_amount,
            'paid_amount' => $transaction->paid_amount,
            'payment_status' => $transaction->payment_status,
        ]);
    }
}