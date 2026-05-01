<?php
// app/Models/Transaction.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'appointment_id',      // Add this - it was missing
        'patient_id',
        'invoice_number',
        'total_amount',
        'paid_amount',
        'outstanding_balance',
        'payment_status',
        'payment_method',
        'additional_services',
        'notes',
        'payment_date'
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'outstanding_balance' => 'decimal:2',
        'payment_date' => 'datetime',
        'additional_services' => 'array',
    ];

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }
}