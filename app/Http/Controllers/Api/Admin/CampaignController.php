<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendCampaign;
use App\Models\Campaign;
use App\Models\Subscriber;
use App\Notifications\CampaignNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class CampaignController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $page = Campaign::with('author')->latest()
            ->paginate($request->integer('per_page', 20));

        return response()->json([
            'data' => collect($page->items())->map(fn (Campaign $c) => $this->shape($c)),
            'meta' => [
                'total' => $page->total(),
                'perPage' => $page->perPage(),
                'currentPage' => $page->currentPage(),
                'lastPage' => $page->lastPage(),
                'audience' => Subscriber::active()->count(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);

        $campaign = Campaign::create($data + [
            'status' => 'draft',
            'created_by' => $request->user()?->id,
        ]);

        return response()->json(['data' => $this->shape($campaign)], 201);
    }

    public function update(Request $request, Campaign $campaign): JsonResponse
    {
        /* A sent campaign is a record of what went out. Editing it would
           make the history disagree with the mail people received. */
        if (! $campaign->isEditable()) {
            return response()->json([
                'message' => 'This newsletter has already been sent and cannot be changed.',
            ], 422);
        }

        $campaign->update($this->validated($request));

        return response()->json(['data' => $this->shape($campaign)]);
    }

    public function destroy(Campaign $campaign): JsonResponse
    {
        if (! $campaign->isEditable()) {
            return response()->json([
                'message' => 'A sent newsletter is kept as a record.',
            ], 422);
        }

        $campaign->delete();

        return response()->json(['message' => 'Draft deleted.']);
    }

    /**
     * Sends the campaign to a single address.
     *
     * Used both to check a newsletter before it goes out and to send one
     * to a single person. Either way the subscriber list is untouched and
     * the campaign stays a draft.
     */
    public function test(Request $request, Campaign $campaign): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        /* A throwaway subscriber, not saved: the test must not add the
           tester to the list or hand out a real unsubscribe token. */
        $stand_in = new Subscriber([
            'email' => $data['email'],
            'unsubscribe_token' => 'test-'.str()->random(24),
        ]);

        /* Sent in the request, so a failure reaches the admin as an error
           rather than disappearing into a failed job. */
        try {
            Notification::route('mail', $data['email'])
                ->notify(new CampaignNotification($campaign, $stand_in));
        } catch (\Throwable $e) {
            Log::error('Campaign test send failed', [
                'campaign_id' => $campaign->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Could not send the test. '.$e->getMessage(),
            ], 500);
        }

        $campaign->increment('single_sends');

        return response()->json([
            'message' => 'Sent to '.$data['email'].'.',
            'data' => $this->shape($campaign->fresh()),
        ]);
    }

    public function send(Campaign $campaign): JsonResponse
    {
        if ($campaign->status !== 'draft') {
            return response()->json([
                'message' => 'This newsletter has already been sent.',
            ], 422);
        }

        $audience = Subscriber::active()->count();

        if ($audience === 0) {
            return response()->json([
                'message' => 'Nobody is on the list yet, so there is nobody to send to.',
            ], 422);
        }

        $campaign->update(['status' => 'sending']);

        SendCampaign::dispatch($campaign);

        return response()->json([
            'message' => 'Sending to '.$audience.' '.($audience === 1 ? 'subscriber' : 'subscribers').'.',
            'data' => $this->shape($campaign->fresh()),
        ]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:20000'],
        ], [
            'subject.required' => 'Please write a subject.',
            'body.required' => 'Please write the message.',
        ]);
    }

    private function shape(Campaign $c): array
    {
        return [
            'id' => (string) $c->id,
            'subject' => $c->subject,
            'body' => $c->body,
            'status' => $c->status,
            'recipients' => $c->recipients,
            'singleSends' => $c->single_sends,
            'sentAt' => $c->sent_at?->format('d M Y, g:i A'),
            'author' => $c->author?->name,
            'createdAt' => $c->created_at?->format('d M Y'),
        ];
    }
}
