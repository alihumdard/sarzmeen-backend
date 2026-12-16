<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Subscriber;
use App\Models\User;
use App\Notifications\SubscriberJoinedNotification;
use App\Notifications\SubscriberWelcomeNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class SubscriberController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'source' => ['nullable', 'string', 'max:40'],
        ], [
            'email.required' => 'Please enter your email address.',
            'email.email' => 'That does not look like an email address.',
        ]);

        $email = mb_strtolower(trim($data['email']));

        /*
         * An address already on the list is not an error. Telling a
         * visitor "you are already subscribed" confirms to anyone who
         * types an address that it is on our list, and there is nothing
         * for them to do about it either way.
         */
        $subscriber = Subscriber::firstOrNew(['email' => $email]);

        $returning = $subscriber->exists && ! $subscriber->isSubscribed();

        /*
         * Mail goes out only when the list actually changed. Submitting an
         * address that is already on it is a no-op, and sending anyway would
         * let anyone mail that inbox repeatedly through the public form.
         */
        $isNew = ! $subscriber->exists;

        $subscriber->fill([
            'source' => $data['source'] ?? 'website',
            'unsubscribed_at' => null,
        ])->save();

        if ($returning) {
            Log::info('Subscriber resubscribed', ['email' => $email]);
        }

        if ($isNew || $returning) {
            /*
             * The address is saved, so a mail failure must not fail the
             * request: the visitor would see an error for a sign-up that
             * worked, and would likely submit again.
             */
            try {
                foreach (User::role('admin')->get() as $admin) {
                    $admin->notify(
                        new SubscriberJoinedNotification($subscriber, $returning),
                    );
                }

                Notification::route('mail', $subscriber->email)
                    ->notify(new SubscriberWelcomeNotification($subscriber->email));
            } catch (\Throwable $e) {
                Log::error('Subscriber notification failed', [
                    'subscriber_id' => $subscriber->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return response()->json([
            'message' => 'Thanks. You are on the list.',
        ], 201);
    }

    /**
     * Take an address off the list, from the link in a newsletter.
     *
     * The token identifies the subscriber, so knowing an address is not
     * enough to remove somebody else. An unknown token reads as success:
     * the person wanted off the list and, either way, they are not on it.
     */
    public function unsubscribe(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:64'],
        ]);

        $subscriber = Subscriber::where('unsubscribe_token', $data['token'])->first();

        if ($subscriber && $subscriber->isSubscribed()) {
            $subscriber->update(['unsubscribed_at' => now()]);

            Log::info('Subscriber unsubscribed', ['email' => $subscriber->email]);
        }

        return response()->json([
            'message' => 'You have been removed from the list.',
        ]);
    }
}
