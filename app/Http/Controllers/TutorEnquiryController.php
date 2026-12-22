<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\TutorEnquiry;
use App\Models\TutorEnquiryMessage;
use App\Services\GuestEmailVerificationService;
use App\Jobs\SendTutorEnquiryEmail;
use App\Jobs\SendTutorReplyEmail;
class TutorEnquiryController extends Controller
{
public function send(
    Request $request,
    GuestEmailVerificationService $verificationService
) {
    $validated = $request->validate([
        'tutor_id' => 'required|integer',
        'name' => 'required|string|max:100',
        'email' => 'required|email|max:150',
        'subject' => 'required|string|max:150',
        'message' => 'required|string|max:2000',
    ]);

    if (Auth::check()) {

    $validated['name'] = trim(
            Auth::user()->f_name . ' ' . Auth::user()->l_name
        );

        $validated['email'] = Auth::user()->email;


    }

    $tutor = DB::table('users')
        ->where('id', $validated['tutor_id'])
        ->first();

    if (!$tutor) {
        return response()->json([
            'errors' => [
                'general' => ['Selected tutor was not found.']
            ]
        ], 422);
    }

    $content = $validated['subject'] . ' ' . $validated['message'];

    $emailPattern = '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i';

    $phonePattern = '/(?<!\w)(?:\+?\d[\d\s().\-]{7,}\d)(?!\w)/';

    if (
        preg_match($emailPattern, $content) ||
        preg_match($phonePattern, $content)
    ) {
        return response()->json([
            'errors' => [
                'general' => [
                    'To protect your privacy, please remove email addresses or phone numbers.'
                ]
            ]
        ], 422);
    }

    $isGuest = !Auth::check();

   $existingEnquiry = TutorEnquiry::whereRaw(
    'LOWER(sender_email) = ?',
    [strtolower(trim($validated['email']))])
    ->where('subject', trim($validated['subject']))
    ->where('tutor_id', $validated['tutor_id'])
    ->whereNotNull('email_verified_at')
    ->first();

  if ($existingEnquiry) {

    $message = $existingEnquiry->messages()->create([
        'sender_type' => 'parent',
        'direction' => 'incoming',
        'message_body' => $validated['message'],
        'delivery_status' => 'queued',
        'validation_status' => 'passed',
    ]);

    $existingEnquiry->update([
        'last_message_at' => now(),
        'status' => 'open',
    ]);

    SendTutorReplyEmail::dispatch(
        $existingEnquiry->id,
        $message->id
    );

    return response()->json([
        'success' => true,
        'message' => 'Your enquiry has been successfully forwarded to the tutor.',
        'reference_id' => $existingEnquiry->reference_id,
    ]);
}

    $routingToken = Str::random(64);

    $enquiry = DB::transaction(function () use (
        $validated,
        $routingToken,
        $isGuest
    ) {

        $lastId = DB::table('tutor_enquiries')
            ->lockForUpdate()
            ->max('id') ?? 0;

        $reference = 'VT-MSG-' . str_pad(
            $lastId + 1,
            6,
            '0',
            STR_PAD_LEFT
        );

        $enquiry = TutorEnquiry::create([
            'reference_id' => $reference,
            'routing_token_hash' => hash('sha256', $routingToken),
            'tutor_id' => $validated['tutor_id'],
            'parent_user_id' => Auth::id(),
            'sender_name' => $validated['name'],
            'sender_email' => $validated['email'],
            'subject' => $validated['subject'],
            'email_verified_at' => $isGuest ? null : now(),
            'status' => $isGuest
                ? 'pending_verification'
                : 'open',
            'last_message_at' => now(),
        ]);

        TutorEnquiryMessage::create([
            'enquiry_id' => $enquiry->id,
            'sender_type' => 'parent',
            'direction' => 'incoming',
            'message_body' => $validated['message'],
            'delivery_status' => 'queued',
            'validation_status' => 'passed',
        ]);

        return $enquiry;
    });

    if ($isGuest) {
        try {

            $verificationService->sendVerification($enquiry);

        } catch (\Throwable $e) {

            return response()->json([
                'errors' => [
                    'general' => [
                        'Verification email could not be sent.'
                    ]
                ]
            ], 500);
        }

    } else {

        SendTutorEnquiryEmail::dispatch($enquiry->id);
    }

    return response()->json([
        'success' => true,
        'message' => $isGuest
            ? 'Kindly verify your email address to forward your enquiry to the tutor.'
            : 'Your enquiry has been successfully forwarded to the tutor.',
        'reference_id' => $enquiry->reference_id,
    ]);
}

  public function verifyGuestEmail($token)
{
    $enquiry = app(
        \App\Services\GuestEmailVerificationService::class
    )->verify($token);

    if (!$enquiry) {
        return response('', 204);
    }

    $tutor = DB::table('users')
        ->where('id', $enquiry->tutor_id)
        ->first();

    if (!$tutor) {
        return response('', 204);
    }

    return redirect()->route('tutor.public.profile', [
        'slug' => $tutor->slug
    ]);
}


}
