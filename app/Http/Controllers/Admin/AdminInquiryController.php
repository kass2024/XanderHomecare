<?php

namespace App\Http\Controllers\Admin;

use App\Models\Inquiry;
use App\Models\SiteSetting;
use App\Support\AdminExport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AdminInquiryController
{
    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $query = $this->query($filters);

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

    public function export(Request $request, string $format): Response
    {
        $filters = $this->filters($request);
        $rows = $this->query($filters)->get()->map(fn (Inquiry $inquiry): array => [
            $inquiry->name,
            $inquiry->email,
            $inquiry->phone,
            config('care.inquiry_types')[$inquiry->inquiry_type] ?? $inquiry->inquiry_type,
            $inquiry->location,
            $inquiry->message,
            Inquiry::STATUSES[$inquiry->status] ?? $inquiry->status,
            $inquiry->internal_note,
            $inquiry->launch_updates_at ? 'Yes' : 'No',
            $inquiry->created_at,
        ]);

        return AdminExport::download(
            $format,
            'xander-care-inquiries',
            'Inquiry Report',
            $this->scope($filters),
            ['Name', 'Email', 'Phone', 'Type', 'Location', 'Message', 'Status', 'Internal note', 'Launch updates', 'Received'],
            $rows,
            [1.1, 1.4, 0.9, 1.0, 1.0, 2.0, 0.9, 1.4, 0.8, 1.0],
            'Inquiries',
            'L',
            [
                'Total inquiries' => $rows->count(),
                'Scope' => $this->scope($filters),
                'Generated' => now()->format('M j, Y g:i A'),
            ]
        );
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

    private function filters(Request $request): array
    {
        return $request->validate([
            'search' => 'nullable|string|max:120',
            'status' => ['nullable', Rule::in(array_keys(Inquiry::STATUSES))],
            'type' => ['nullable', Rule::in(array_keys(config('care.inquiry_types')))],
        ]);
    }

    private function query(array $filters): Builder
    {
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

        return $query;
    }

    private function scope(array $filters): string
    {
        $parts = [];
        if (! empty($filters['status'])) {
            $parts[] = 'Status: '.(Inquiry::STATUSES[$filters['status']] ?? $filters['status']);
        }
        if (! empty($filters['type'])) {
            $parts[] = 'Type: '.(config('care.inquiry_types')[$filters['type']] ?? $filters['type']);
        }
        if (! empty($filters['search'])) {
            $parts[] = 'Search: '.$filters['search'];
        }

        return $parts ? implode(' · ', $parts) : 'All inquiries';
    }
}
