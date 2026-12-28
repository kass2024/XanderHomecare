<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Worker extends Model
{
    public const STATUSES = [
        'applicant' => 'Applicant',
        'onboarding' => 'Onboarding',
        'active' => 'Active',
        'on_leave' => 'On leave',
        'inactive' => 'Inactive',
    ];

    public const ROLES = [
        'caregiver' => 'Caregiver',
        'coordinator' => 'Care coordinator',
        'office' => 'Office staff',
    ];

    protected $fillable = ['name', 'email', 'phone', 'location', 'role', 'status', 'availability', 'start_date', 'notes'];

    protected $attributes = ['status' => 'applicant', 'role' => 'caregiver'];

    protected function casts(): array
    {
        return ['start_date' => 'date'];
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }
}
