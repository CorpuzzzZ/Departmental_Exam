<?php
// app/Models/Service.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_name', 
        'service_type', 
        'fee', 
        'description'
    ];

    protected $casts = [
        'fee' => 'decimal:2',
    ];

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    // Scope for general services
    public function scopeGeneral($query)
    {
        return $query->where('service_type', 'general');
    }

    // Scope for specialist services
    public function scopeSpecialist($query)
    {
        return $query->where('service_type', 'specialist');
    }

    // Scope for lab services
    public function scopeLab($query)
    {
        return $query->where('service_type', 'lab');
    }

    // Scope for surgery
    public function scopeSurgery($query)
    {
        return $query->where('service_type', 'surgery');
    }

    // Get formatted fee
    public function getFormattedFeeAttribute()
    {
        return '$' . number_format($this->fee, 2);
    }
}