<?php

namespace App\Http\Controllers\Admin;

use App\Models\Inquiry;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminInquiryController
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:120',
            'status' => ['nullable', Rule::in(array_keys(Inquiry::STATUSES))],
            'type' => ['nullable', Rule::in(array_keys(config('care.inquiry_types')))],
        ]);

        $query = Inquiry::query()->latest('id');
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['type'])) {
            $query->where('inquiry_type', $filters['type']);
        }
        if (! empty($filters['search'])) {
            $search = '%'.$filters['search'].'%';
            $query->where(fn ($inquiries) => $inquiries->where('name', 'like', $search)
                ->orWhere('email', 'like', $search)
                ->orWhere('location', 'like', $search));
        }

        $statusCounts = Inquiry::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.inquiries', [
            'inquiries' => $query->paginate(15)->withQueryString(),
            'filters' => $filters,
            'statusCounts' => $statusCounts,
            'totalInquiries' => (int) $statusCounts->sum(),
        ]);
    }

    public function show(Inquiry $inquiry, SiteSetting $site): View
    {
        return view('admin.inquiry', [
            'inquiry' => $inquiry,
            'service' => implode(', ', $inquiry->serviceTitles($site)) ?: null,
            'emails' => $inquiry->emails()->with('user')->latest('id')->get(),
        ]);
    }

    public function update(Request $request, Inquiry $inquiry): RedirectResponse
    {
        $inquiry->update($request->validate([
            'status' => ['required', Rule::in(array_keys(Inquiry::STATUSES))],
            'internal_note' => 'nullable|string|max:2000',
        ]));

        return back()->with('status', 'Inquiry updated.');
    }
}
