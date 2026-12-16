<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Subscriber extends Model
{
    protected $fillable = [
        'email',
        'source',
        'unsubscribed_at',
        'unsubscribe_token',
    ];

    protected function casts(): array
    {
        return [
            'unsubscribed_at' => 'datetime',
        ];
    }

    /** Those still on the list. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('unsubscribed_at');
    }

    public function isSubscribed(): bool
    {
        return $this->unsubscribed_at === null;
    }

    /**
     * The secret in the unsubscribe link.
     *
     * Knowing somebody's address must not be enough to remove them, so
     * the link carries a per-subscriber secret rather than the address.
     */
    public function unsubscribeToken(): string
    {
        if (! $this->unsubscribe_token) {
            $this->forceFill(['unsubscribe_token' => Str::random(48)])->save();
        }

        return $this->unsubscribe_token;
    }

    public function unsubscribeUrl(): string
    {
        return rtrim((string) config('app.frontend_url'), '/')
            .'/unsubscribe?token='.$this->unsubscribeToken();
    }
}
