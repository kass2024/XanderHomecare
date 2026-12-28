<?php

namespace App\Models;

use App\Models\Concerns\HasServices;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inquiry extends Model
{
    use HasServices;

    public const STATUSES = [
        'new' => 'New',
        'in_progress' => 'In progress',
        'resolved' => 'Resolved',
    ];

    protected $fillable = [
        'name', 'email', 'phone', 'location', 'inquiry_type', 'service', 'services', 'message', 'launch_updates_at',
        'status', 'internal_note',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }

    public function emails(): HasMany
    {
        return $this->hasMany(EmailMessage::class);
    }

    protected function casts(): array
    {
        return ['launch_updates_at' => 'datetime', 'services' => 'array'];
    }
}
