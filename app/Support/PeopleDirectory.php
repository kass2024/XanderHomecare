<?php

namespace App\Support;

use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\Worker;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class PeopleDirectory
{
    /**
     * Link an inquiry to a customer, or to a worker applicant for career inquiries.
     */
    public static function record(Inquiry $inquiry): Model
    {
        $career = $inquiry->inquiry_type === 'career';
        $model = $career ? Worker::class : Customer::class;

        $person = $model::query()->firstOrNew(['email' => strtolower($inquiry->email)]);
        if (! $person->exists) {
            $person->name = $inquiry->name;
        }
        $person->phone ??= $inquiry->phone;
        $person->location ??= $inquiry->location;
        if (! $career) {
            if (Schema::hasColumn('customers', 'services')) {
                $person->fill(Customer::serviceAttributes([...$person->serviceSlugs(), ...$inquiry->serviceSlugs()]));
            } else {
                $person->service ??= $inquiry->service;
            }
        }
        $person->save();

        $inquiry->forceFill([$career ? 'worker_id' : 'customer_id' => $person->id])->saveQuietly();

        return $person;
    }
}
