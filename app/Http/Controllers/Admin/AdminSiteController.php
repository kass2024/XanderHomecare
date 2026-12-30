<?php

namespace App\Http\Controllers\Admin;

use App\Models\Customer;
use App\Models\EmailMessage;
use App\Models\HomepageItem;
use App\Models\Inquiry;
use App\Models\SiteSetting;
use App\Models\Worker;
use App\Support\AdminExport;
use App\Support\CustomerMailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AdminSiteController
{
    public function dashboard(SiteSetting $site): View
    {
        $counts = Inquiry::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalInquiries = (int) $counts->sum();
        $newCount = (int) ($counts['new'] ?? 0);
        $inProgressCount = (int) ($counts['in_progress'] ?? 0);
        $resolvedCount = (int) ($counts['resolved'] ?? 0);
        $resolutionRate = $totalInquiries > 0 ? (int) round(($resolvedCount / $totalInquiries) * 100) : 100;

        $since7 = now()->subDays(6)->startOfDay();
        $recent7Days = Inquiry::query()->where('created_at', '>=', $since7)->count();
        $launchOptIns = Inquiry::query()->whereNotNull('launch_updates_at')->count();

        $typeCounts = Inquiry::query()
            ->selectRaw('inquiry_type, count(*) as total')
            ->groupBy('inquiry_type')
            ->pluck('total', 'inquiry_type');

        $typeBreakdown = [];
        foreach (config('care.inquiry_types') as $slug => $label) {
            $count = (int) ($typeCounts[$slug] ?? 0);
            $typeBreakdown[] = [
                'slug' => $slug,
                'label' => $label,
                'count' => $count,
                'percent' => $totalInquiries > 0 ? (int) round(($count / $totalInquiries) * 100) : 0,
            ];
        }

        $dailyRows = Inquiry::query()
            ->where('created_at', '>=', $since7)
            ->get(['created_at'])
            ->groupBy(fn (Inquiry $inquiry): string => $inquiry->created_at->format('Y-m-d'))
            ->map->count();

        $dailyTrend = [];
        $maxDaily = 1;
        for ($i = 6; $i >= 0; $i--) {
            $day = Carbon::now()->subDays($i);
            $key = $day->format('Y-m-d');
            $count = (int) ($dailyRows[$key] ?? 0);
            $maxDaily = max($maxDaily, $count);
            $dailyTrend[] = [
                'label' => $day->format('D'),
                'date' => $day->format('M j'),
                'count' => $count,
            ];
        }

        $allItems = HomepageItem::query()->orderBy('type')->orderBy('position')->orderBy('id')->get();
        $contentStats = [];
        $totalPublished = 0;
        $totalDrafts = 0;
        $totalScheduled = 0;
        $attentionItems = collect();

        foreach (config('homepage.types') as $type => $label) {
            $itemsOfType = $allItems->where('type', $type);
            $published = 0;
            $draft = 0;
            $scheduled = 0;
            foreach ($itemsOfType as $item) {
                $status = $item->publicationStatus();
                if ($status === 'Published') {
                    $published++;
                } elseif ($status === 'Scheduled') {
                    $scheduled++;
                    $attentionItems->push($item);
                } elseif ($status === 'Draft') {
                    $draft++;
                    $attentionItems->push($item);
                }
            }
            $totalPublished += $published;
            $totalDrafts += $draft;
            $totalScheduled += $scheduled;
            $contentStats[$type] = [
                'label' => $label,
                'total' => $itemsOfType->count(),
                'published' => $published,
                'draft' => $draft,
                'scheduled' => $scheduled,
            ];
        }

        $services = $site->services();
        $featuredServicesCount = collect($services)->where('featured', true)->count();
        $totalServicesCount = count($services);
        $connectedSocialsCount = count($site->socialLinks());
        $liveBannersCount = $contentStats['banner']['published'] ?? 0;

        $customerCounts = Customer::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $workerCounts = Worker::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $dueFollowUps = Customer::query()->whereDate('follow_up_on', '<=', today())->where('status', '!=', 'inactive')->count();
        $unassigned = Customer::query()->where('status', 'active')->whereNull('worker_id')->count();
        $emailsSent7 = EmailMessage::query()->where('status', 'sent')->where('created_at', '>=', $since7)->count();
        $emailsFailed7 = EmailMessage::query()->where('status', 'failed')->where('created_at', '>=', $since7)->count();

        $mailEnabled = CustomerMailer::enabled();
        $lastEmail = EmailMessage::query()->latest('id')->first();
        $mailFailing = $lastEmail && ! $lastEmail->sent();

        $healthChecks = [
            [
                'status' => $mailEnabled && ! $mailFailing ? 'ok' : 'warn',
                'title' => ! $mailEnabled ? 'Email sending is not configured' : ($mailFailing ? 'Last email failed to send' : 'Customer email is active'),
                'detail' => $mailEnabled
                    ? 'Contact form alerts, confirmations, and replies use '.CustomerMailer::address().'.'
                    : 'Add the mailbox password to the server configuration to send email.',
                'url' => route('admin.email'),
                'cta' => 'Open email',
            ],
            [
                'status' => $dueFollowUps > 0 ? 'warn' : 'ok',
                'title' => $dueFollowUps > 0 ? $dueFollowUps.' customer '.Str::plural('follow-up', $dueFollowUps).' due' : 'Customer follow-ups are on track',
                'detail' => 'Customers whose next follow-up date is today or earlier.',
                'url' => route('admin.people', ['customers', 'view' => 'due']),
                'cta' => 'View follow-ups',
            ],
            [
                'status' => $unassigned > 0 ? 'warn' : 'ok',
                'title' => $unassigned > 0 ? $unassigned.' active '.Str::plural('customer', $unassigned).' without a worker' : 'All active customers have a worker',
                'detail' => ($workerCounts['applicant'] ?? 0).' worker '.Str::plural('applicant', $workerCounts['applicant'] ?? 0).' waiting for review.',
                'url' => $unassigned > 0 ? route('admin.people', ['customers', 'view' => 'unassigned']) : route('admin.people', ['workers', 'status' => 'applicant']),
                'cta' => $unassigned > 0 ? 'Assign workers' : 'Review applicants',
            ],
            [
                'status' => $newCount > 0 ? 'warn' : 'ok',
                'title' => $newCount > 0 ? $newCount.' new '.Str::plural('inquiry', $newCount).' awaiting follow-up' : 'Inquiry inbox is up to date',
                'detail' => $newCount > 0 ? 'Review incoming messages and update their follow-up status.' : 'All incoming inquiries have been triaged or resolved.',
                'url' => route('admin.inquiries', $newCount > 0 ? ['status' => 'new'] : []),
                'cta' => $newCount > 0 ? 'Triage now' : 'Open inbox',
            ],
            [
                'status' => $site->setting('video_enabled') ? 'ok' : 'info',
                'title' => $site->setting('video_enabled')
                    ? ($site->hero_video ? 'Custom hero video active' : 'Hero video playlist active')
                    : 'Hero photo mode active',
                'detail' => $site->setting('video_enabled')
                    ? ($contentStats['scene']['published'] ?? 0).' published hero scenes ready for desktop visitors.'
                    : 'Video playback is paused; visitors see the hero cover photograph.',
                'url' => route('admin.website').'#homepage-settings',
                'cta' => 'Configure',
            ],
            [
                'status' => $liveBannersCount > 0 ? 'ok' : 'info',
                'title' => $liveBannersCount.' live publicity '.Str::plural('banner', $liveBannersCount),
                'detail' => $liveBannersCount > 0 ? 'Rotating announcement bar is visible above the homepage navigation.' : 'No publicity banner is currently live on the homepage.',
                'url' => route('admin.homepage.items', 'banner'),
                'cta' => 'Manage banners',
            ],
            [
                'status' => $featuredServicesCount > 0 ? 'ok' : 'warn',
                'title' => $featuredServicesCount.' of '.$totalServicesCount.' services featured',
                'detail' => 'Featured care services are highlighted directly on the public homepage.',
                'url' => route('admin.services'),
                'cta' => 'Edit services',
            ],
        ];

        return view('admin.dashboard', [
            'counts' => $counts,
            'totalInquiries' => $totalInquiries,
            'newCount' => $newCount,
            'inProgressCount' => $inProgressCount,
            'resolvedCount' => $resolvedCount,
            'resolutionRate' => $resolutionRate,
            'recent7Days' => $recent7Days,
            'launchOptIns' => $launchOptIns,
            'typeBreakdown' => $typeBreakdown,
            'dailyTrend' => $dailyTrend,
            'maxDaily' => $maxDaily,
            'recent' => Inquiry::query()->latest('id')->limit(6)->get(),
            'contentStats' => $contentStats,
            'totalPublished' => $totalPublished,
            'totalDrafts' => $totalDrafts,
            'totalScheduled' => $totalScheduled,
            'attentionItems' => $attentionItems->take(5),
            'featuredServicesCount' => $featuredServicesCount,
            'totalServicesCount' => $totalServicesCount,
            'connectedSocialsCount' => $connectedSocialsCount,
            'healthChecks' => $healthChecks,
            'customerCounts' => $customerCounts,
            'workerCounts' => $workerCounts,
            'dueFollowUps' => $dueFollowUps,
            'emailsSent7' => $emailsSent7,
            'emailsFailed7' => $emailsFailed7,
            'recentCustomers' => Customer::query()->with('worker')->latest('updated_at')->latest('id')->limit(5)->get(),
            'recentWorkers' => Worker::query()->withCount('customers')->latest('updated_at')->latest('id')->limit(5)->get(),
            'recentEmails' => EmailMessage::query()->latest('id')->limit(5)->get(),
            'site' => $site,
        ]);
    }

    public function export(string $format): Response
    {
        $counts = Inquiry::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $totalInquiries = (int) $counts->sum();
        $newCount = (int) ($counts['new'] ?? 0);
        $inProgressCount = (int) ($counts['in_progress'] ?? 0);
        $resolvedCount = (int) ($counts['resolved'] ?? 0);
        $resolutionRate = $totalInquiries > 0 ? (int) round(($resolvedCount / $totalInquiries) * 100) : 100;
        $since7 = now()->subDays(6)->startOfDay();

        $customerCounts = Customer::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $workerCounts = Worker::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $dueFollowUps = Customer::query()->whereDate('follow_up_on', '<=', today())->where('status', '!=', 'inactive')->count();
        $unassigned = Customer::query()->where('status', 'active')->whereNull('worker_id')->count();
        $emailsSent7 = EmailMessage::query()->where('status', 'sent')->where('created_at', '>=', $since7)->count();
        $emailsFailed7 = EmailMessage::query()->where('status', 'failed')->where('created_at', '>=', $since7)->count();
        $recent7Days = Inquiry::query()->where('created_at', '>=', $since7)->count();

        $rows = [
            ['Total inquiries', $totalInquiries],
            ['New inquiries', $newCount],
            ['In progress inquiries', $inProgressCount],
            ['Resolved inquiries', $resolvedCount],
            ['Resolution rate', $resolutionRate.'%'],
            ['Inquiries in last 7 days', $recent7Days],
            ['Customers', $customerCounts->sum()],
            ['Active customers', (int) ($customerCounts['active'] ?? 0)],
            ['Customer leads', (int) ($customerCounts['lead'] ?? 0)],
            ['Customer follow-ups due', $dueFollowUps],
            ['Active customers without a worker', $unassigned],
            ['Workers', $workerCounts->sum()],
            ['Active workers', (int) ($workerCounts['active'] ?? 0)],
            ['Worker applicants', (int) ($workerCounts['applicant'] ?? 0)],
            ['Emails sent (last 7 days)', $emailsSent7],
            ['Emails failed (last 7 days)', $emailsFailed7],
        ];
        $scope = 'Operations snapshot · '.now()->format('M j, Y g:i A');

        return AdminExport::download(
            $format,
            'xander-care-dashboard',
            'Admin Dashboard Snapshot',
            $scope,
            ['Metric', 'Value'],
            $rows,
            [2.2, 1.0],
            'Overview',
            'P',
            [
                'Generated' => now()->format('M j, Y g:i A'),
                'Scope' => 'Operations snapshot',
            ]
        );
    }

    public function edit(SiteSetting $site): View
    {
        return view('admin.website', ['site' => $site]);
    }

    public function update(Request $request): RedirectResponse
    {
        $navigation = array_keys(config('care.navigation'));
        $data = $request->validate([
            'hero_heading' => 'required|string|max:70',
            'hero_accent' => 'required|string|max:70',
            'hero_intro' => 'required|string|max:320',
            'video_enabled' => 'required|boolean',
            'service_area' => 'required|string|max:160',
            'footer_tagline' => 'required|string|max:160',
            ...Arr::mapWithKeys(config('care.social_profiles'), fn (array $profile, string $key): array => [
                $key => ['nullable', 'url:https', 'max:250',
                    'regex:~\Ahttps://(?:www\.)?'.preg_quote($profile['host'], '~').'/[^\s]+\z~i'],
            ]),
            'email' => 'required|email:rfc|max:254',
            'phone' => ['required', 'regex:/\A\+(?=(?:\D*\d){10,15}\D*\z)[\d ().-]{10,26}\z/'],
            'instagram' => ['required', 'url:https', 'max:250', 'regex:~\Ahttps://(?:www\.)?instagram\.com/[^\s]+\z~i'],
            'navigation' => ['required', 'array:'.implode(',', $navigation), 'required_array_keys:'.implode(',', $navigation)],
            'navigation.*' => 'required|array:label,position,visible',
            'navigation.*.label' => 'required|string|max:24',
            'navigation.*.position' => 'required|integer|min:1|max:100|distinct',
            'navigation.*.visible' => 'required|boolean',
            'video' => ['nullable', 'file', 'mimetypes:video/mp4', 'max:24576', 'prohibits:reset_video'],
            'reset_video' => 'sometimes|accepted',
        ]);

        $disk = Storage::disk('local');
        $videoId = null;
        if ($upload = $request->file('video')) {
            $videoId = (string) Str::uuid();
            if (! $upload->storeAs('homepage', $videoId.'.mp4', 'local')) {
                throw ValidationException::withMessages(['video' => 'The video could not be saved. Please try again.']);
            }
        }

        try {
            $removed = DB::transaction(function () use ($data, $videoId): ?string {
                $site = SiteSetting::query()->lockForUpdate()->findOrFail(SiteSetting::ID);
                $previous = $site->hero_video;
                $site->content = array_replace($site->content, Arr::except($data, ['video', 'reset_video']));
                if ($videoId || isset($data['reset_video'])) {
                    $site->hero_video = $videoId;
                }
                $site->save();

                return $previous !== $site->hero_video ? $previous : null;
            }, 3);
        } catch (Throwable $failure) {
            if ($videoId) {
                $disk->delete('homepage/'.$videoId.'.mp4');
            }

            throw $failure;
        }

        if ($removed) {
            $disk->delete('homepage/'.$removed.'.mp4');
        }

        return back()->with('status', 'Website settings published.');
    }

    public function services(SiteSetting $site): View
    {
        return view('admin.services', ['services' => $site->services()]);
    }

    public function updateServices(Request $request): RedirectResponse
    {
        $slugs = array_keys(config('care.services'));
        $data = $request->validate([
            'services' => ['required', 'array:'.implode(',', $slugs), 'required_array_keys:'.implode(',', $slugs)],
            'services.*' => 'required|array:title,description,featured',
            'services.*.title' => 'required|string|max:85',
            'services.*.description' => 'required|string|max:360',
            'services.*.featured' => 'required|boolean',
        ]);

        DB::transaction(function () use ($data): void {
            $site = SiteSetting::query()->lockForUpdate()->findOrFail(SiteSetting::ID);
            $site->update(['content' => array_replace($site->content, $data)]);
        }, 3);

        return back()->with('status', 'Service updates published.');
    }

    public function updateTheme(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'color_scheme' => ['required', 'string', 'in:'.implode(',', array_keys(SiteSetting::COLOR_SCHEMES))],
        ]);

        DB::transaction(function () use ($data): void {
            $site = SiteSetting::query()->lockForUpdate()->findOrFail(SiteSetting::ID);
            $site->update(['content' => array_replace($site->content, ['color_scheme' => $data['color_scheme']])]);
        }, 3);

        $name = SiteSetting::COLOR_SCHEMES[$data['color_scheme']]['name'];

        return back()->with('status', 'Color scheme switched to '.$name.'.');
    }
}
