<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Appointment extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id', 'doctor_id', 'service_id', 'appointment_datetime',
        'status', 'symptoms', 'notes', 'cancelled_at', 'cancellation_reason'
    ];

    protected $casts = [
        'appointment_datetime' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function transaction()
    {
        return $this->hasOne(Transaction::class);
    }

    public function scopeConfirmed($query)
    {
        return $query->where('status', 'confirmed');
    }

    public function scopeForDate($query, $date)
    {
        return $query->whereDate('appointment_datetime', $date);
    }

    public function canReschedule()
    {
        return in_array($this->status, ['pending', 'confirmed']) && 
               $this->appointment_datetime > now();
    }

    public function cancel($reason = null)
    {
        $this->status = 'cancelled';
        $this->cancelled_at = now();
        $this->cancellation_reason = $reason;
        $this->save();
        
        // Handle refund if payment exists
        if ($this->transaction && $this->transaction->paid_amount > 0) {
            $this->transaction->processRefund();
        }
    }
}