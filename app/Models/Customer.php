<?php

namespace App\Models;

use App\Models\Concerns\HasServices;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasServices;

    public const STATUSES = [
        'lead' => 'Lead',
        'consultation' => 'Consultation',
        'active' => 'Active',
        'paused' => 'Paused',
        'inactive' => 'Inactive',
    ];

    protected $fillable = ['name', 'email', 'phone', 'location', 'service', 'services', 'status', 'worker_id', 'follow_up_on', 'notes'];

    protected $attributes = ['status' => 'lead'];

    protected function casts(): array
    {
        return ['follow_up_on' => 'date', 'services' => 'array'];
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }

    public function followUpDue(): bool
    {
        return $this->follow_up_on !== null && $this->follow_up_on->lte(today()) && $this->status !== 'inactive';
    }
}
