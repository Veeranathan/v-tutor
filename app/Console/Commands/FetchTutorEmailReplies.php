<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\TutorEnquiry;
use App\Models\TutorEnquiryMessage;
use App\Jobs\SendParentReplyEmail;
use App\Jobs\SendTutorReplyEmail;

class FetchTutorEmailReplies extends Command
{
    protected $signature = 'tutor:fetch-replies';

    public function handle()
    {
        $username =  env('IMAP_USERNAME');
        $password =   env('IMAP_PASSWORD');


        $host = env('IMAP_HOST', 'gsydm1037.siteground.biz');
        $port = env('IMAP_PORT', 993);
        $encryption = env('IMAP_ENCRYPTION', 'ssl');
        $mailbox = env('IMAP_MAILBOX', 'INBOX');

        $inbox = @imap_open(
            '{' . $host . ':' . $port . '/imap/' . $encryption . '}' . $mailbox,
            $username,
            $password
        );
        if (!$inbox) {

            $error = imap_last_error();

            $this->error($error);

            return self::FAILURE;
        }

        try {

            $emails = imap_search($inbox, 'UNSEEN');

            if (!$emails) {

                $this->info('No new emails.');

                return self::SUCCESS;
            }

            sort($emails);

            foreach ($emails as $emailNumber) {

                try {

                    $header = imap_headerinfo(
                        $inbox,
                        $emailNumber
                    );

                    if (!$header) {
                        continue;
                    }

                    $subject = imap_utf8(
                        $header->subject ?? ''
                    );

                    if (!preg_match(
                        '/VT-MSG-\d+/i',
                        $subject,
                        $matches
                    )) {
                        continue;
                    }

                    $referenceId = strtoupper($matches[0]);

                    $enquiry = TutorEnquiry::with('tutor')
                        ->where('reference_id', $referenceId)
                        ->first();

                    if (!$enquiry) {

                        Log::warning('Enquiry not found', [
                            'reference' => $referenceId
                        ]);

                        continue;
                    }

                    $from = $header->from[0] ?? null;

                    if (!$from) {
                        continue;
                    }

                    $senderEmail = strtolower(
                        ($from->mailbox ?? '') . '@' .
                            ($from->host ?? '')
                    );

                    $tutorEmail = strtolower(
                        trim($enquiry->tutor->email ?? '')
                    );

                    $parentEmail = strtolower(
                        trim($enquiry->sender_email ?? '')
                    );

                    if (
                        $tutorEmail &&
                        $senderEmail === $tutorEmail
                    ) {

                        $senderType = 'tutor';
                    } elseif (
                        $parentEmail &&
                        $senderEmail === $parentEmail
                    ) {

                        $senderType = 'parent';
                    } else {

                        continue;
                    }

                    $uid = imap_uid(
                        $inbox,
                        $emailNumber
                    );

                    $providerId = 'imap:INBOX:' . $uid;

                    if (
                        TutorEnquiryMessage::where(
                            'provider_message_id',
                            $providerId
                        )->exists()
                    ) {

                        imap_setflag_full(
                            $inbox,
                            (string) $emailNumber,
                            '\\Seen'
                        );

                        continue;
                    }

                    $body = trim(
                        $this->getEmailBody(
                            $inbox,
                            $emailNumber
                        )
                    );

                    if (empty($body)) {

                        Log::warning('Empty email body', [
                            'reference' => $referenceId,
                            'uid' => $uid
                        ]);

                        continue;
                    }

                    $message = DB::transaction(function () use (
                        $enquiry,
                        $senderType,
                        $body,
                        $providerId
                    ) {

                        $message = $enquiry->messages()->create([

                            'sender_type' => $senderType,

                            'direction' => $senderType === 'parent'
                                ? 'incoming'
                                : 'outgoing',

                            'message_body' => $body,

                            'provider_message_id' => $providerId,

                            'delivery_status' => 'received',

                            'validation_status' => 'passed',

                        ]);

                        $enquiry->update([

                            'last_message_at' => now(),

                            'status' => 'open',

                        ]);

                        return $message;
                    });

                    if ($senderType === 'tutor') {

                        SendParentReplyEmail::dispatch(
                            $enquiry->id,
                            $message->id
                        );
                    } elseif ($senderType === 'parent') {

                        // Parent -> Tutor

                        SendTutorReplyEmail::dispatch(
                            $enquiry->id,
                            $message->id
                        );
                    }

                    imap_setflag_full(
                        $inbox,
                        (string) $emailNumber,
                        '\\Seen'
                    );

                    $this->info(
                        ucfirst($senderType) .
                            ' reply saved and forwarding job dispatched: ' .
                            $referenceId
                    );
                } catch (\Throwable $e) {

                    $this->error(
                        'Email error: ' . $e->getMessage()
                    );
                }
            }
        } finally {

            imap_close($inbox);
        }

        return self::SUCCESS;
    }

    private function getEmailBody($inbox, $emailNumber)
    {
        $structure = imap_fetchstructure(
            $inbox,
            $emailNumber
        );

        if (!$structure) {
            return '';
        }

        $body = '';

        if (empty($structure->parts)) {

            $body = $this->decodeBody(
                imap_body($inbox, $emailNumber),
                $structure->encoding ?? 0
            );
        } else {

            foreach ($structure->parts as $index => $part) {

                if (
                    strtoupper($part->subtype ?? '') === 'PLAIN'
                    && empty($part->disposition)
                ) {

                    $body = $this->decodeBody(

                        imap_fetchbody(
                            $inbox,
                            $emailNumber,
                            (string) ($index + 1)
                        ),

                        $part->encoding ?? 0

                    );

                    break;
                }
            }

            if (empty($body)) {

                foreach ($structure->parts as $index => $part) {

                    if (
                        strtoupper($part->subtype ?? '') === 'HTML'
                        && empty($part->disposition)
                    ) {

                        $body = strip_tags(
                            $this->decodeBody(

                                imap_fetchbody(
                                    $inbox,
                                    $emailNumber,
                                    (string) ($index + 1)
                                ),

                                $part->encoding ?? 0
                            )
                        );

                        break;
                    }
                }
            }
        }

        return $this->cleanReplyBody($body);
    }

    private function cleanReplyBody($body)
    {
        $body = str_replace(
            ["\r\n", "\r"],
            "\n",
            $body
        );

        $patterns = [

            '/\nOn .{5,200}wrote:\s*\n.*$/is',

            '/\n-{2,}\s*Original Message\s*-{2,}.*$/is',

            '/\n_{5,}.*$/is',

            '/\n>.*$/ms',

        ];

        foreach ($patterns as $pattern) {

            $body = preg_replace(
                $pattern,
                '',
                $body
            );
        }

        return trim($body);
    }

    private function decodeBody($body, $encoding)
    {
        switch ($encoding) {

            case 3:
                return base64_decode($body);

            case 4:
                return quoted_printable_decode($body);

            default:
                return $body;
        }
    }
}
