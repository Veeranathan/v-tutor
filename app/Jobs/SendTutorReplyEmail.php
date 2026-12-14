<?php

namespace App\Jobs;

use App\Models\TutorEnquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class SendTutorReplyEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $enquiryId;
    public $messageId;

    public $tries = 3;
    public $timeout = 60;

    public function __construct($enquiryId, $messageId)
    {
        $this->enquiryId = $enquiryId;
        $this->messageId = $messageId;

        $this->onConnection('database');
    }

    public function handle()
    {
        $enquiry = TutorEnquiry::with('tutor')
            ->findOrFail($this->enquiryId);

        if (!$enquiry->email_verified_at) {
            return;
        }

        $tutor = $enquiry->tutor;

        if (!$tutor || !$tutor->email) {
            throw new \Exception('Tutor email not found');
        }

        $message = $enquiry->messages()
            ->findOrFail($this->messageId);

        if ($message->sender_type !== 'parent') {
            return;
        }

        if ($message->delivery_status === 'sent') {
            return;
        }

        $branch = DB::table('branches')
            ->where('id', $enquiry->subject)
            ->first();

        $subjectName = $branch
            ? $branch->branch_name
            : $enquiry->subject;

        $websiteEmail = config('mail.messaging_from.address');

        Mail::mailer('messaging')->send('mail.tutor-reply', [
            'enquiry' => $enquiry,
            'messageBody' => $message->message_body,
            'subjectName' => $subjectName,
        ], function ($mail) use (
            $enquiry,
            $tutor,
            $subjectName,
            $websiteEmail
        ) {

            $mail->to($tutor->email);

            $mail->from(
                $websiteEmail,
                'V-Tutor Messaging'
            );

            $mail->replyTo(
                $websiteEmail,
                'V-Tutor Messaging'
            );

            $mail->bcc($websiteEmail);


            $mail->subject(
                '[V-Tutor ' .
                $enquiry->reference_id .
                '] ' .
                $subjectName
            );
        });

        $message->update([
            'delivery_status' => 'sent'
        ]);
    }
}
