<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailMessage extends Model
{
    public const KINDS = [
        'notification' => 'Inquiry alert',
        'confirmation' => 'Customer confirmation',
        'reply' => 'Reply',
        'message' => 'Message',
        'test' => 'Test',
        'security' => 'Account security',
    ];

    protected $fillable = ['inquiry_id', 'user_id', 'kind', 'recipient', 'subject', 'body', 'status'];

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sent(): bool
    {
        return $this->status === 'sent';
    }
}
