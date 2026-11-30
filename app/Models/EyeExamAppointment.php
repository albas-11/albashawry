<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EyeExamAppointment extends Model
{
    protected $fillable = [
        'user_id',
        'store_id',
        'store_name',
        'exam_type',
        'customer_name',
        'customer_phone',
        'customer_email',
        'booking_date',
        'booking_time',
        'status',
        'notes',
    ];

    protected $casts = [
        'booking_date' => 'date',
    ];

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}