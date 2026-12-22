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
        $username =  env('MESSAGING_MAIL_USERNAME');
        $password =   env('MESSAGING_MAIL_PASSWORD');


        $host = env('MESSAGING_MAIL_HOST');
        $port = env('MESSAGING_MAIL_IMAP_PORT');
        $encryption = env('IMAP_ENCRYPTION');
        $mailbox = env('IMAP_MAILBOX');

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

            $emails = imap_search($inbox, 'UNSEEN', SE_UID);

            if (!$emails) {

                $this->info('No new emails.');

                return self::SUCCESS;
            }

            sort($emails);

            $emails = array_slice($emails, 0, 10);

                foreach ($emails as $uid) {

                    $emailNumber = imap_msgno($inbox, $uid);


                try {

                    $header = imap_headerinfo(
                        $inbox,
                        $emailNumber
                    );

                 if (!$header) {
                        imap_setflag_full(
                            $inbox,
                            (string) $uid,
                            '\\Seen',
                            ST_UID
                        );
                            continue;
                        }            
                $maxSize = 5 * 1024 * 1024;

            $overview = imap_fetch_overview(
                $inbox,
                $emailNumber,
                0
            );

            $emailSize = $overview[0]->size ?? 0;

            if ($emailSize > $maxSize) {
              imap_setflag_full(
                        $inbox,
                        (string) $uid,
                        '\\Seen',
                        ST_UID
                    );
                $this->warn('Email rejected: Maximum 5 MB allowed.');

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

                    imap_setflag_full(
                            $inbox,
                            (string) $uid,
                            '\\Seen',
                            ST_UID
                        );

                    continue;
                    }

                    $referenceId = strtoupper($matches[0]);

                    $enquiry = TutorEnquiry::with('tutor')
                        ->where('reference_id', $referenceId)
                        ->first();

                    if (!$enquiry) {
                        imap_setflag_full(
                            $inbox,
                            (string) $uid,
                            '\\Seen',
                            ST_UID
                        );                        
                        continue;
                    }

                 $from = $header->from[0] ?? null;

if (!$from) {
         imap_setflag_full(
                            $inbox,
                            (string) $uid,
                            '\\Seen',
                            ST_UID
                        );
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
                          imap_setflag_full(
                            $inbox,
                            (string) $uid,
                            '\\Seen',
                            ST_UID
                        );
                        continue;
                    }

                   

                    $providerId = 'imap:INBOX:' . $uid;

                    if (
                        TutorEnquiryMessage::where(
                            'provider_message_id',
                            $providerId
                        )->exists()
                    ) {

                       imap_setflag_full(
                            $inbox,
                            (string) $uid,
                            '\\Seen',
                            ST_UID
                        );

                        continue;
                    }

                    $structure = imap_fetchstructure(
                        $inbox,
                        $emailNumber
                    );
                    if ($this->hasAttachments($structure)) {

                        DB::transaction(function () use (
                            $enquiry,
                            $senderType,
                            $providerId
                        ) {

                            $message = $enquiry->messages()->create([

                                'sender_type' => $senderType,

                                'direction' => $senderType === 'parent'
                                    ? 'incoming'
                                    : 'outgoing',

                                'message_body' => 'Email rejected: Attachments are not allowed.',

                                'provider_message_id' => $providerId,

                                'delivery_status' => 'failed',

                                'validation_status' => 'failed',

                            ]);

                            $enquiry->update([
                                'last_message_at' => now(),
                                'status' => 'delivery_failed',
                            ]);

                        });

                        imap_setflag_full(
                            $inbox,
                            (string) $uid,
                            '\\Seen',
                            ST_UID
                        );

                        $this->warn(
                            'Attachment detected. Email rejected: ' . $referenceId
                        );

                        continue;
                    }
                    $body = trim(
                        $this->getEmailBody($inbox, $emailNumber)
                    );
                    if (empty($body)) {
                        imap_setflag_full(
                            $inbox,
                            (string) $uid,
                            '\\Seen',
                            ST_UID
                        );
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
                        (string) $uid,
                        '\\Seen',
                        ST_UID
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
        private function hasAttachments($structure)
            {
                if (!$structure) {
                    return false;
                }

                if (
                    !empty($structure->disposition) &&
                    strtoupper($structure->disposition) === 'ATTACHMENT'
                ) {
                    return true;
                }

                $parameters = [];

                if (!empty($structure->parameters)) {
                    $parameters = array_merge(
                        $parameters,
                        $structure->parameters
                    );
                }

                if (!empty($structure->dparameters)) {
                    $parameters = array_merge(
                        $parameters,
                        $structure->dparameters
                    );
                }

                foreach ($parameters as $parameter) {

                    $attribute = strtolower(
                        $parameter->attribute ?? ''
                    );

                    $value = strtolower(
                        $parameter->value ?? ''
                    );

                    if (
                        in_array($attribute, [
                            'filename',
                            'name'
                        ]) ||
                        preg_match(
                            '/\.(pdf|doc|docx|xls|xlsx|ppt|pptx|zip|rar|7z|jpg|jpeg|png|gif|txt)$/i',
                            $value
                        )
                    ) {
                        return true;
                    }
                }

                if (!empty($structure->parts)) {

                    foreach ($structure->parts as $part) {

                        if ($this->hasAttachments($part)) {
                            return true;
                        }
                    }
                }

                return false;
            }
}
