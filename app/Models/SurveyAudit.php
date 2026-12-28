<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SurveyAudit extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'detail'];

    public static function record(string $action, ?string $detail = null): void
    {
        static::create(['user_id' => auth()->id(), 'action' => $action, 'detail' => $detail ? mb_substr($detail, 0, 300) : null]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
