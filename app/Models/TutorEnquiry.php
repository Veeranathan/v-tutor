<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
class TutorEnquiry extends Model
{
    use HasFactory;

    protected $table = 'tutor_enquiries';

    protected $fillable = [
        'reference_id',
        'routing_token_hash',
        'tutor_id',
        'parent_user_id',
        'sender_name',
        'sender_email',
        'subject',
        'email_verified_at',
        'status',
        'last_message_at',
        'verification_token_hash',
         'verification_expires_at',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_message_at' => 'datetime',
        'verification_expires_at' => 'datetime',
    ];

    public function messages()
    {
        return $this->hasMany(
            TutorEnquiryMessage::class,
            'enquiry_id'
        );
    }

    // Get latest message
    public function latestMessage()
    {
        return $this->hasOne(
            TutorEnquiryMessage::class,
            'enquiry_id'
        )->latestOfMany();
    }
   
    public function tutor()
{
    return $this->belongsTo(User::class, 'tutor_id');
}
public function branch()
{
    return $this->belongsTo(Branch::class, 'subject', 'id');
}
}
