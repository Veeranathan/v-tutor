<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TutorEnquiryMessage extends Model
{
    use HasFactory;
    protected $table = 'tutor_enquiry_messages';

    protected $fillable = [
        'enquiry_id',
        'sender_type',
        'direction',
        'message_body',
        'provider_message_id',
        'delivery_status',
        'validation_status',
    ];

    public function enquiry()
    {
        return $this->belongsTo(
            TutorEnquiry::class,
            'enquiry_id'
        );
    }

}
