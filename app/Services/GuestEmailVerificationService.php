<?php

namespace App\Services;

use App\Models\TutorEnquiry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use App\Jobs\SendTutorEnquiryEmail;
class GuestEmailVerificationService
{

    public function sendVerification(TutorEnquiry $enquiry)
    {
        $token = Str::random(64);

        $enquiry->update([
            'verification_token_hash' => hash('sha256', $token),
            'verification_expires_at' => now()->addMinutes(30),
        ]);

        $verificationUrl = route('tutor.enquiry.verify', [
            'token' => $token
        ]);

        Mail::mailer('messaging')->send(
            'mail.tutor-enquiry-verification',
            [
                'name' => $enquiry->sender_name,
                'verificationUrl' => $verificationUrl,
            ],
            function ($mail) use ($enquiry) {
            $mail->from(
            config('mail.messaging_from.address'),
            config('mail.messaging_from.name')
            )
                ->to($enquiry->sender_email)
                    ->subject('Verify Your V-Tutor Enquiry Email');
            }
        );

        return true;
    }

public function verify($token)
{
    if (empty($token) || strlen($token) !== 64) {
        return false;
    }

    $tokenHash = hash('sha256', $token);

    $enquiryId = DB::transaction(function () use ($tokenHash) {

        $enquiry = TutorEnquiry::where(
            'verification_token_hash',
            $tokenHash
        )
        ->lockForUpdate()
        ->first();

        if (!$enquiry || $enquiry->email_verified_at) {
            return null;
        }

        if (
            !$enquiry->verification_expires_at ||
            $enquiry->verification_expires_at->isPast()
        ) {
            return null;
        }

        $enquiry->update([
            'email_verified_at' => now(),
            'verification_token_hash' => null,
            'verification_expires_at' => null,
            'status' => 'open',
        ]);

        return $enquiry->id;
    });

    if (!$enquiryId) {
        return false;
    }

    $enquiry = TutorEnquiry::findOrFail($enquiryId);

    Mail::mailer('messaging')->send(
        'mail.guest_email_verified',
        [
            'name' => $enquiry->sender_name,
        ],
        function ($mail) use ($enquiry) {
             $mail->from(
            config('mail.messaging_from.address'),
            config('mail.messaging_from.name')
        )
            ->to($enquiry->sender_email)
                ->subject('Your Email Has Been Successfully Verified');
        }
    );

    SendTutorEnquiryEmail::dispatch($enquiryId);

return TutorEnquiry::find($enquiryId);
 }
}
