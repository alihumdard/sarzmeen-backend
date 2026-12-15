<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Subscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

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

        $subscriber->fill([
            'source' => $data['source'] ?? 'website',
            'unsubscribed_at' => null,
        ])->save();

        if ($returning) {
            Log::info('Subscriber resubscribed', ['email' => $email]);
        }

        return response()->json([
            'message' => 'Thanks. You are on the list.',
        ], 201);
    }
}
