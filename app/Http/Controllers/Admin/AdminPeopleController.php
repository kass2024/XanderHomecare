<?php

namespace App\Http\Controllers\Admin;

use App\Models\Customer;
use App\Models\EmailMessage;
use App\Models\SiteSetting;
use App\Models\Worker;
use App\Support\AdminExport;
use App\Support\CustomerMailer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AdminPeopleController
{
    public const KINDS = [
        'customers' => ['model' => Customer::class, 'title' => 'Customers', 'single' => 'Customer', 'intro' => 'Families and clients who have contacted Xander Care.'],
        'workers' => ['model' => Worker::class, 'title' => 'Workers', 'single' => 'Worker', 'intro' => 'Caregivers, coordinators, office staff, and applicants.'],
    ];

    public function index(Request $request, string $kind): View
    {
        $model = self::KINDS[$kind]['model'];
        $filters = $this->filters($request, $kind);
        $query = $this->query($kind, $filters);

        $counts = $model::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.people.index', [
            'kind' => $kind,
            'meta' => self::KINDS[$kind],
            'statuses' => $model::STATUSES,
            'people' => $query->paginate(20)->withQueryString(),
            'filters' => $filters,
            'counts' => $counts,
            'total' => (int) $counts->sum(),
        ]);
    }

    public function export(Request $request, string $kind, string $format, SiteSetting $site): Response
    {
        $model = self::KINDS[$kind]['model'];
        $filters = $this->filters($request, $kind);
        $people = $this->query($kind, $filters)->get();

        if ($kind === 'customers') {
            $headers = ['Name', 'Email', 'Phone', 'Location', 'Status', 'Worker', 'Follow-up', 'Services', 'Notes', 'Created', 'Updated'];
            $rows = $people->map(fn (Customer $person): array => [
                $person->name,
                $person->email,
                $person->phone,
                $person->location,
                Customer::STATUSES[$person->status] ?? $person->status,
                $person->worker?->name,
                $person->follow_up_on?->format('Y-m-d'),
                implode(', ', $person->serviceTitles($site)),
                $person->notes,
                $person->created_at,
                $person->updated_at,
            ]);
            $weights = [1.2, 1.4, 0.9, 1.0, 0.9, 1.1, 0.9, 1.4, 1.6, 1.0, 1.0];
        } else {
            $headers = ['Name', 'Email', 'Phone', 'Location', 'Role', 'Status', 'Availability', 'Start date', 'Customers', 'Notes', 'Created', 'Updated'];
            $rows = $people->map(fn (Worker $person): array => [
                $person->name,
                $person->email,
                $person->phone,
                $person->location,
                Worker::ROLES[$person->role] ?? $person->role,
                Worker::STATUSES[$person->status] ?? $person->status,
                $person->availability,
                $person->start_date?->format('Y-m-d'),
                $person->customers_count,
                $person->notes,
                $person->created_at,
                $person->updated_at,
            ]);
            $weights = [1.2, 1.4, 0.9, 1.0, 1.0, 0.9, 1.1, 0.9, 0.7, 1.6, 1.0, 1.0];
        }

        $meta = self::KINDS[$kind];
        $scope = $this->scope($filters, $model::STATUSES);

        return AdminExport::download(
            $format,
            'xander-care-'.Str::singular($kind),
            $meta['title'].' Report',
            $scope,
            $headers,
            $rows,
            $weights,
            $meta['title'],
            'L',
            [
                'Total '.strtolower($meta['title']) => $rows->count(),
                'Scope' => $scope,
                'Generated' => now()->format('M j, Y g:i A'),
            ]
        );
    }

    public function create(string $kind, SiteSetting $site): View
    {
        $model = self::KINDS[$kind]['model'];

        return $this->form($kind, new $model, $site);
    }

    public function show(string $kind, int $person, SiteSetting $site): View
    {
        return $this->form($kind, $this->find($kind, $person), $site);
    }

    public function store(Request $request, string $kind): RedirectResponse
    {
        $model = self::KINDS[$kind]['model'];
        $person = $model::create($this->validated($request, $kind, null));

        return redirect()->route('admin.people.show', [$kind, $person])->with('status', self::KINDS[$kind]['single'].' added.');
    }

    public function update(Request $request, string $kind, int $person): RedirectResponse
    {
        $record = $this->find($kind, $person);
        $record->update($this->validated($request, $kind, $record));

        return redirect()->route('admin.people.show', [$kind, $record])->with('status', self::KINDS[$kind]['single'].' updated.');
    }

    public function destroy(string $kind, int $person): RedirectResponse
    {
        $this->find($kind, $person)->delete();

        return redirect()->route('admin.people', $kind)->with('status', self::KINDS[$kind]['single'].' removed.');
    }

    public function email(Request $request, string $kind, int $person, CustomerMailer $mailer): RedirectResponse
    {
        $record = $this->find($kind, $person);
        $data = $request->validate([
            'subject' => 'required|string|max:150',
            'body' => 'required|string|min:2|max:5000',
        ]);

        if (! CustomerMailer::enabled()) {
            return back()->withInput()->withErrors(['email' => 'Email sending is not configured.']);
        }

        $message = $mailer->send($record->email, $data['subject'], $data['body'], null, $request->user(), 'message', $record->name);
        if (! $message->sent()) {
            return back()->withInput()->withErrors(['email' => 'The email could not be sent. Check the mail connection and try again.']);
        }
        $record->touch();

        return redirect()->route('admin.people.show', [$kind, $record])->with('status', 'Email sent to '.$record->email.'.');
    }

    private function find(string $kind, int $id): Model
    {
        return self::KINDS[$kind]['model']::query()->findOrFail($id);
    }

    private function form(string $kind, Model $person, SiteSetting $site): View
    {
        $model = self::KINDS[$kind]['model'];

        return view('admin.people.form', [
            'kind' => $kind,
            'meta' => self::KINDS[$kind],
            'statuses' => $model::STATUSES,
            'person' => $person,
            'services' => $site->services(),
            'workers' => $kind === 'customers'
                ? Worker::query()->whereIn('status', ['active', 'onboarding', 'on_leave'])->orWhere('id', $person->worker_id)->orderBy('name')->get()
                : collect(),
            'customers' => $kind === 'workers' && $person->exists ? $person->customers()->orderBy('name')->get() : collect(),
            'inquiries' => $person->exists ? $person->inquiries()->latest('id')->limit(10)->get() : collect(),
            'emails' => $person->exists ? EmailMessage::query()->with('user')->where('recipient', $person->email)->latest('id')->limit(20)->get() : collect(),
        ]);
    }

    private function filters(Request $request, string $kind): array
    {
        $model = self::KINDS[$kind]['model'];

        return $request->validate([
            'search' => 'nullable|string|max:120',
            'status' => ['nullable', Rule::in(array_keys($model::STATUSES))],
            'view' => ['nullable', Rule::in(['due', 'unassigned'])],
        ]);
    }

    private function query(string $kind, array $filters): Builder
    {
        $model = self::KINDS[$kind]['model'];
        $query = $model::query()->latest('updated_at')->latest('id');
        if ($kind === 'customers') {
            $query->with('worker');
            if (($filters['view'] ?? null) === 'due') {
                $query->whereDate('follow_up_on', '<=', today())->where('status', '!=', 'inactive');
            } elseif (($filters['view'] ?? null) === 'unassigned') {
                $query->where('status', 'active')->whereNull('worker_id');
            }
        } else {
            $query->withCount('customers');
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['search'])) {
            $search = '%'.$filters['search'].'%';
            $query->where(fn ($q) => $q->where('name', 'like', $search)->orWhere('email', 'like', $search)
                ->orWhere('phone', 'like', $search)->orWhere('location', 'like', $search));
        }

        return $query;
    }

    private function scope(array $filters, array $statuses): string
    {
        $parts = [];
        if (! empty($filters['status'])) {
            $parts[] = 'Status: '.($statuses[$filters['status']] ?? $filters['status']);
        }
        if (($filters['view'] ?? null) === 'due') {
            $parts[] = 'Follow-up due';
        } elseif (($filters['view'] ?? null) === 'unassigned') {
            $parts[] = 'Needs a worker';
        }
        if (! empty($filters['search'])) {
            $parts[] = 'Search: '.$filters['search'];
        }

        return $parts ? implode(' · ', $parts) : 'All records';
    }

    private function validated(Request $request, string $kind, ?Model $person): array
    {
        $model = self::KINDS[$kind]['model'];
        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim($request->input('email')))]);
        }

        $rules = [
            'name' => 'required|string|max:120',
            'email' => ['required', 'email:rfc', 'max:254', Rule::unique($kind, 'email')->ignore($person?->id)],
            'phone' => ['nullable', 'regex:/\A(?=(?:\D*\d){7,})[+0-9 ().-]{7,32}\z/'],
            'location' => 'nullable|string|max:100',
            'status' => ['required', Rule::in(array_keys($model::STATUSES))],
            'notes' => 'nullable|string|max:5000',
        ];

        $rules += $kind === 'customers' ? [
            'services' => ['nullable', 'array'],
            'services.*' => ['string', 'distinct', Rule::in(array_keys(config('care.services')))],
            'worker_id' => 'nullable|integer|exists:workers,id',
            'follow_up_on' => 'nullable|date',
        ] : [
            'role' => ['required', Rule::in(array_keys(Worker::ROLES))],
            'availability' => 'nullable|string|max:120',
            'start_date' => 'nullable|date',
        ];

        $data = $request->validate($rules);
        if ($kind === 'customers') {
            $data = [...$data, ...Customer::serviceAttributes($data['services'] ?? [])];
        }

        return $data;
    }
}
