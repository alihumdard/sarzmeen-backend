<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Campaign extends Model
{
    protected $fillable = [
        'subject',
        'body',
        'status',
        'recipients',
        'single_sends',
        'sent_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'recipients' => 'integer',
            'single_sends' => 'integer',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** A sent campaign is a record of what went out, so it cannot be edited. */
    public function isEditable(): bool
    {
        return $this->status === 'draft';
    }
}
