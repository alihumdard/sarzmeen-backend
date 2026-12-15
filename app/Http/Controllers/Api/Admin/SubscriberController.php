<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The newsletter list, for the admin panel. */
class SubscriberController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Subscriber::query()->latest();

        if ($request->filled('q')) {
            $query->where('email', 'ilike', '%' . $request->input('q') . '%');
        }

        /* Removed addresses are hidden by default: the list is normally
           read to see who to write to. */
        if (! $request->boolean('include_unsubscribed')) {
            $query->active();
        }

        $page = $query->paginate($request->integer('per_page', 50));

        return response()->json([
            'data' => collect($page->items())->map(fn (Subscriber $s) => [
                'id' => (string) $s->id,
                'email' => $s->email,
                'source' => $s->source,
                'subscribed' => $s->isSubscribed(),
                'unsubscribedAt' => $s->unsubscribed_at?->toDateString(),
                'createdAt' => $s->created_at?->toDateString(),
            ]),
            'meta' => [
                'total' => $page->total(),
                'perPage' => $page->perPage(),
                'currentPage' => $page->currentPage(),
                'lastPage' => $page->lastPage(),
                'active' => Subscriber::active()->count(),
            ],
        ]);
    }

    /**
     * Take an address off the list.
     *
     * The row stays, with the date recorded. Deleting it outright would
     * let the same address be added again by a later sign-up as though
     * it had never opted out.
     */
    public function destroy(Subscriber $subscriber): JsonResponse
    {
        $subscriber->update(['unsubscribed_at' => now()]);

        return response()->json(['message' => 'Removed from the list.']);
    }
}
