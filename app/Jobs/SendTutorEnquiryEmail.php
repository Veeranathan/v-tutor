<?php

namespace App\Jobs;

use App\Models\TutorEnquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;

class SendTutorEnquiryEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $enquiryId;

    public $tries = 3;

    public $timeout = 60;

    public function __construct($enquiryId)
    {
        $this->enquiryId = $enquiryId;
        $this->onConnection('database');
    }

    public function handle()
    {
        $enquiry = TutorEnquiry::with([
            'tutor',
            'messages'
        ])->findOrFail($this->enquiryId);

        if (!$enquiry->email_verified_at) {
            return;
        }

        $tutor = $enquiry->tutor;

        if (!$tutor || !$tutor->email) {
            throw new \Exception('Tutor email not found');
        }

        $message = $enquiry->messages()
            ->where('sender_type', 'parent')
            ->oldest()
            ->first();

        if (!$message) {
            throw new \Exception('Enquiry message not found');
        }

        $branch = DB::table('branches')
            ->where('id', $enquiry->subject)
            ->first();

        $subjectName = $branch
            ? $branch->branch_name
            : $enquiry->subject;

        $websiteEmail = config('mail.messaging_from.address');

        Mail::mailer('messaging')->send('mail.tutor-enquiry', [
            'enquiry' => $enquiry,
            'tutor' => $tutor,
            'messageBody' => $message->message_body,
            'subjectName' => $subjectName
        ], function ($mail) use (
            $tutor,
            $enquiry,
            $subjectName,
            $websiteEmail
        ) {
            $mail->to($tutor->email);

            $mail->bcc($websiteEmail);

            $mail->from(
                $websiteEmail,
                'V-Tutor Messaging'
            );

            $mail->subject(
                '[V-Tutor ' . $enquiry->reference_id . '] ' . $subjectName
            );
        });

        $message->update([
            'delivery_status' => 'sent'
        ]);
    }
}
