@extends('layouts.admin')
@section('title', 'Smart Dashboard')

@section('body')
<header class="admin-hero-banner">
    <div class="admin-hero-copy">
        <span class="admin-hero-kicker"><x-icon name="shield-check" /> Operations Command Center</span>
        <h1>Smart Admin Dashboard</h1>
        <p>Monitor customers, workers, inquiries, and email, and manage your website from one place.</p>
    </div>
    <div class="admin-hero-actions">
        <a class="button button-light" href="{{ route('admin.inquiries', $newCount > 0 ? ['status' => 'new'] : []) }}">
            <x-icon name="inbox" />
            <span>{{ $newCount > 0 ? 'Review '.$newCount.' New' : 'Open Inbox' }}</span>
        </a>
        <a class="button button-hero-outline" href="{{ route('admin.people.create', 'customers') }}">
            <x-icon name="users" />
            <span>Add Customer</span>
        </a>
        <a class="button button-hero-outline" href="{{ route('admin.people.create', 'workers') }}">
            <x-icon name="person-standing" />
            <span>Add Worker</span>
        </a>
    </div>
</header>

<x-export-buttons route-name="admin.export" label="Download dashboard snapshot" />

<section class="admin-kpi-grid" aria-label="Operations metrics">
    <a href="{{ route('admin.people', 'customers') }}" class="admin-kpi-card is-accent">
        <div class="admin-kpi-top"><span class="admin-kpi-label">Customers</span><span class="admin-kpi-icon"><x-icon name="users" /></span></div>
        <strong class="admin-kpi-value">{{ $customerCounts->sum() }}</strong>
        <span class="admin-kpi-meta">{{ $customerCounts['active'] ?? 0 }} active · {{ $customerCounts['lead'] ?? 0 }} leads · {{ $dueFollowUps }} due</span>
    </a>
    <a href="{{ route('admin.people', 'workers') }}" class="admin-kpi-card">
        <div class="admin-kpi-top"><span class="admin-kpi-label">Workers</span><span class="admin-kpi-icon"><x-icon name="person-standing" /></span></div>
        <strong class="admin-kpi-value">{{ $workerCounts->sum() }}</strong>
        <span class="admin-kpi-meta">{{ $workerCounts['active'] ?? 0 }} active · {{ $workerCounts['applicant'] ?? 0 }} applicants</span>
    </a>
    <a href="{{ route('admin.email') }}" class="admin-kpi-card">
        <div class="admin-kpi-top"><span class="admin-kpi-label">Emails Sent</span><span class="admin-kpi-icon"><x-icon name="mail" /></span></div>
        <strong class="admin-kpi-value">{{ $emailsSent7 }}</strong>
        <span class="admin-kpi-meta">Last 7 days · {{ $emailsFailed7 }} failed</span>
    </a>
    <a href="{{ route('admin.email.inbox') }}" class="admin-kpi-card">
        <div class="admin-kpi-top"><span class="admin-kpi-label">Unread Inbox</span><span class="admin-kpi-icon"><x-icon name="inbox" /></span></div>
        <strong class="admin-kpi-value" data-mailbox-unread>—</strong>
        <span class="admin-kpi-meta" data-mailbox-total>Checking mailbox…</span>
    </a>
</section>

<section class="admin-kpi-grid" aria-label="Key metrics">
    <a href="{{ route('admin.inquiries', ['status' => 'new']) }}" class="admin-kpi-card is-accent">
        <div class="admin-kpi-top">
            <span class="admin-kpi-label">New Inquiries</span>
            <span class="admin-kpi-icon"><x-icon name="inbox" /></span>
        </div>
        <strong class="admin-kpi-value">{{ $newCount }}</strong>
        <span class="admin-kpi-meta">{{ $recent7Days }} received in last 7 days</span>
    </a>

    <a href="{{ route('admin.inquiries', ['status' => 'in_progress']) }}" class="admin-kpi-card">
        <div class="admin-kpi-top">
            <span class="admin-kpi-label">In Progress</span>
            <span class="admin-kpi-icon"><x-icon name="clock" /></span>
        </div>
        <strong class="admin-kpi-value">{{ $inProgressCount }}</strong>
        <span class="admin-kpi-meta">Active family &amp; care follow-ups</span>
    </a>

    <a href="{{ route('admin.inquiries', ['status' => 'resolved']) }}" class="admin-kpi-card">
        <div class="admin-kpi-top">
            <span class="admin-kpi-label">Resolution Rate</span>
            <span class="admin-kpi-icon"><x-icon name="circle-check" /></span>
        </div>
        <strong class="admin-kpi-value">{{ $resolutionRate }}%</strong>
        <span class="admin-kpi-meta">{{ $resolvedCount }} of {{ $totalInquiries }} total resolved</span>
    </a>

    <a href="{{ route('admin.homepage') }}" class="admin-kpi-card">
        <div class="admin-kpi-top">
            <span class="admin-kpi-label">Published Content</span>
            <span class="admin-kpi-icon"><x-icon name="calendar-days" /></span>
        </div>
        <strong class="admin-kpi-value">{{ $totalPublished }}</strong>
        <span class="admin-kpi-meta">{{ $totalScheduled }} scheduled · {{ $totalDrafts }} draft · {{ $launchOptIns }} launch opt-ins</span>
    </a>
</section>

<div class="admin-monitor">
        <div class="admin-monitor-grid">
            <section class="admin-panel">
                <div class="admin-panel-head">
                    <h2>Customers</h2>
                    <a class="text-link" href="{{ route('admin.people', 'customers') }}">View all</a>
                </div>
                <div class="admin-content-pills admin-monitor-pills">
                    @foreach (App\Models\Customer::STATUSES as $value => $label)
                        <a class="admin-pill-neutral" href="{{ route('admin.people', ['customers', 'status' => $value]) }}">{{ $label }} {{ $customerCounts[$value] ?? 0 }}</a>
                    @endforeach
                </div>
                @forelse ($recentCustomers as $customer)
                    <div class="admin-attention-row">
                        <div><a class="text-link" href="{{ route('admin.people.show', ['customers', $customer]) }}">{{ $customer->name }}</a><small>{{ $customer->worker ? 'Worker: '.$customer->worker->name : ($customer->location ?: $customer->email) }}</small></div>
                        <x-person-status :person="$customer" />
                    </div>
                @empty
                    <p class="admin-empty">No customers yet. Contact form inquiries are added here automatically.</p>
                @endforelse
            </section>

            <section class="admin-panel">
                <div class="admin-panel-head">
                    <h2>Workers</h2>
                    <a class="text-link" href="{{ route('admin.people', 'workers') }}">View all</a>
                </div>
                <div class="admin-content-pills admin-monitor-pills">
                    @foreach (App\Models\Worker::STATUSES as $value => $label)
                        <a class="admin-pill-neutral" href="{{ route('admin.people', ['workers', 'status' => $value]) }}">{{ $label }} {{ $workerCounts[$value] ?? 0 }}</a>
                    @endforeach
                </div>
                @forelse ($recentWorkers as $worker)
                    <div class="admin-attention-row">
                        <div><a class="text-link" href="{{ route('admin.people.show', ['workers', $worker]) }}">{{ $worker->name }}</a><small>{{ App\Models\Worker::ROLES[$worker->role] ?? $worker->role }} · {{ $worker->customers_count }} {{ Str::plural('customer', $worker->customers_count) }}</small></div>
                        <x-person-status :person="$worker" />
                    </div>
                @empty
                    <p class="admin-empty">No workers yet. Career inquiries are added here as applicants.</p>
                @endforelse
            </section>
        </div>

        <div class="admin-monitor-grid">
            <section class="admin-panel">
                <div class="admin-panel-head">
                    <h2>Mailbox Inbox</h2>
                    <a class="text-link" href="{{ route('admin.email.inbox') }}">Open inbox</a>
                </div>
                <div data-mailbox-summary="{{ route('admin.email.summary') }}">
                    <p class="admin-empty">Loading the latest messages…</p>
                </div>
            </section>

            <section class="admin-panel">
                <div class="admin-panel-head">
                    <h2>Recent Sent Email</h2>
                    <a class="text-link" href="{{ route('admin.email') }}">View all</a>
                </div>
                @forelse ($recentEmails as $email)
                    <div class="admin-attention-row">
                        <div><a class="text-link" href="{{ $email->inquiry_id ? route('admin.inquiry', $email->inquiry_id).'#reply' : route('admin.email', ['search' => $email->recipient]) }}">{{ Str::limit($email->subject, 48) }}</a><small>{{ $email->recipient }} · {{ $email->created_at->diffForHumans() }}</small></div>
                        <x-email-status :message="$email" />
                    </div>
                @empty
                    <p class="admin-empty">No emails have been sent yet.</p>
                @endforelse
            </section>
        </div>

</div>

<div class="admin-smart-grid">
    <div class="admin-smart-main">
        <section class="admin-panel">
            <div class="admin-panel-head">
                <div>
                    <h2>Recent Inquiries</h2>
                    <p class="admin-panel-sub">Latest messages submitted through the public contact form.</p>
                </div>
                <a class="text-link" href="{{ route('admin.inquiries') }}">View full inbox ({{ $totalInquiries }})</a>
            </div>

            @forelse ($recent as $inquiry)
                <div class="admin-smart-inquiry-row">
                    <a class="admin-smart-inquiry-link" href="{{ route('admin.inquiry', $inquiry) }}">
                        <div class="admin-smart-inquiry-avatar" aria-hidden="true">{{ strtoupper(substr($inquiry->name, 0, 1)) }}</div>
                        <div class="admin-smart-inquiry-meta">
                            <strong>{{ $inquiry->name }}</strong>
                            <small>
                                {{ config('care.inquiry_types')[$inquiry->inquiry_type] ?? $inquiry->inquiry_type }}
                                · {{ $inquiry->location }}
                                · {{ $inquiry->created_at->diffForHumans() }}
                            </small>
                        </div>
                    </a>
                    <div class="admin-smart-inquiry-right">
                        <x-inquiry-status :status="$inquiry->status" />
                        <a class="admin-row-action" href="{{ route('admin.inquiry', $inquiry) }}">Open</a>
                    </div>
                </div>
            @empty
                <div class="admin-empty-box">
                    <x-icon name="inbox" />
                    <div>
                        <strong>No inquiries yet</strong>
                        <p>New messages from the public contact form will appear here immediately.</p>
                    </div>
                </div>
            @endforelse
        </section>

        <section class="admin-panel">
            <div class="admin-panel-head">
                <div>
                    <h2>Inquiry Activity &amp; Breakdown</h2>
                    <p class="admin-panel-sub">7-day volume trend and distribution by inquiry category.</p>
                </div>
                <span class="admin-pill-neutral">Last 7 days: {{ $recent7Days }}</span>
            </div>

            <div class="admin-analytics-split">
                <div class="admin-chart-card">
                    <h3>7-Day Volume</h3>
                    <svg class="admin-bar-chart" viewBox="0 0 280 112" role="img" aria-label="7-day inquiry volume chart">
                        @foreach ($dailyTrend as $index => $day)
                            @php($barHeight = $day['count'] > 0 ? max(10, (int) round(($day['count'] / $maxDaily) * 66)) : 4)
                            @php($x = 12 + ($index * 38))
                            @php($y = 82 - $barHeight)
                            <g>
                                <rect x="{{ $x }}" y="{{ $y }}" width="24" height="{{ $barHeight }}" rx="5" class="{{ $day['count'] > 0 ? 'chart-bar-active' : 'chart-bar-idle' }}"></rect>
                                @if($day['count'] > 0)
                                    <text x="{{ $x + 12 }}" y="{{ $y - 5 }}" text-anchor="middle" class="chart-value">{{ $day['count'] }}</text>
                                @endif
                                <text x="{{ $x + 12 }}" y="100" text-anchor="middle" class="chart-label">{{ $day['label'] }}</text>
                            </g>
                        @endforeach
                    </svg>
                </div>

                <div class="admin-breakdown-card">
                    <h3>By Inquiry Type</h3>
                    <div class="admin-breakdown-list">
                        @foreach ($typeBreakdown as $item)
                            <div class="admin-breakdown-item">
                                <div class="admin-breakdown-head">
                                    <span>{{ $item['label'] }}</span>
                                    <strong>{{ $item['count'] }} ({{ $item['percent'] }}%)</strong>
                                </div>
                                <progress class="admin-progress" value="{{ $item['percent'] }}" max="100"></progress>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        <section class="admin-panel">
            <div class="admin-panel-head">
                <div>
                    <h2>Content Studio Inventory</h2>
                    <p class="admin-panel-sub">Published, scheduled, and draft blocks powering the homepage.</p>
                </div>
                <a class="text-link" href="{{ route('admin.homepage') }}">Edit layout &amp; copy</a>
            </div>

            <div class="admin-content-grid">
                @foreach ($contentStats as $type => $stat)
                    <a class="admin-content-tile" href="{{ route('admin.homepage.items', $type) }}">
                        <div class="admin-content-tile-head">
                            <strong>{{ $stat['label'] }}</strong>
                            <span class="admin-content-total">{{ $stat['total'] }}</span>
                        </div>
                        <div class="admin-content-pills">
                            <span class="pill-live">{{ $stat['published'] }} live</span>
                            @if($stat['scheduled'] > 0)
                                <span class="pill-scheduled">{{ $stat['scheduled'] }} scheduled</span>
                            @endif
                            @if($stat['draft'] > 0)
                                <span class="pill-draft">{{ $stat['draft'] }} draft</span>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    </div>

    <aside class="admin-smart-side">
        <section class="admin-panel">
            <div class="admin-panel-head">
                <div>
                    <h2>Smart Color Scheme</h2>
                    <p class="admin-panel-sub">Switch the live color palette across the website and admin console anytime.</p>
                </div>
                <span class="admin-pill-neutral">{{ App\Models\SiteSetting::COLOR_SCHEMES[$site->colorScheme()]['name'] }}</span>
            </div>

            <div class="admin-theme-grid">
                @foreach (App\Models\SiteSetting::COLOR_SCHEMES as $slug => $scheme)
                    @php($active = $site->colorScheme() === $slug)
                    <form action="{{ route('admin.theme.update') }}" method="post" class="admin-theme-form">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="color_scheme" value="{{ $slug }}">
                        <button type="submit" @class(['admin-theme-card', 'is-active' => $active]) aria-pressed="{{ $active ? 'true' : 'false' }}">
                            <span class="admin-theme-swatches theme-swatch-{{ $slug }}" aria-hidden="true">
                                <span class="swatch-1"></span>
                                <span class="swatch-2"></span>
                                <span class="swatch-3"></span>
                                <span class="swatch-4"></span>
                            </span>
                            <span class="admin-theme-info">
                                <strong>{{ $scheme['name'] }}</strong>
                                <small>{{ $scheme['description'] }}</small>
                            </span>
                            <span class="admin-theme-state">{{ $active ? 'Active' : 'Apply' }}</span>
                        </button>
                    </form>
                @endforeach
            </div>
        </section>

        <section class="admin-panel">
            <div class="admin-panel-head">
                <div>
                    <h2>Smart Site Health</h2>
                    <p class="admin-panel-sub">Live readiness checks across your site.</p>
                </div>
            </div>
            <div class="admin-health-list">
                @foreach ($healthChecks as $check)
                    <div class="admin-health-item is-{{ $check['status'] }}">
                        <div class="admin-health-dot" aria-hidden="true"></div>
                        <div class="admin-health-body">
                            <strong>{{ $check['title'] }}</strong>
                            <p>{{ $check['detail'] }}</p>
                            <a class="text-link" href="{{ $check['url'] }}">{{ $check['cta'] }}</a>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="admin-panel">
            <div class="admin-panel-head">
                <h2>Quick Actions</h2>
            </div>
            <div class="admin-shortcuts">
                <a href="{{ route('admin.email') }}">
                    <span class="admin-shortcut-icon"><x-icon name="mail" /></span>
                    <span><strong>Email a Customer</strong><small>Send from {{ config('mail.from.address') }}</small></span>
                </a>
                <a href="{{ route('admin.homepage.new', 'banner') }}">
                    <span class="admin-shortcut-icon"><x-icon name="panel-top" /></span>
                    <span><strong>New Publicity Banner</strong><small>Post an announcement above navigation</small></span>
                </a>
                <a href="{{ route('admin.homepage.new', 'update') }}">
                    <span class="admin-shortcut-icon"><x-icon name="calendar-days" /></span>
                    <span><strong>Post News or Event</strong><small>Publish a community update or schedule it</small></span>
                </a>
                <a href="{{ route('admin.services') }}">
                    <span class="admin-shortcut-icon"><x-icon name="heart-handshake" /></span>
                    <span><strong>Planned Services</strong><small>{{ $featuredServicesCount }} of {{ $totalServicesCount }} featured on homepage</small></span>
                </a>
                <a href="{{ route('admin.website') }}#contact-settings">
                    <span class="admin-shortcut-icon"><x-icon name="phone" /></span>
                    <span><strong>Contact &amp; Socials</strong><small>{{ $connectedSocialsCount }} channels connected · {{ $site->setting('email') }}</small></span>
                </a>
                <a href="{{ route('admin.website') }}#navigation-settings">
                    <span class="admin-shortcut-icon"><x-icon name="menu" /></span>
                    <span><strong>Navigation Menu</strong><small>Reorder header and footer links</small></span>
                </a>
            </div>
        </section>

        @if($attentionItems->isNotEmpty())
            <section class="admin-panel">
                <div class="admin-panel-head">
                    <h2>Drafts &amp; Scheduled</h2>
                </div>
                <div class="admin-attention-list">
                    @foreach ($attentionItems as $item)
                        <div class="admin-attention-row">
                            <div>
                                <a class="text-link" href="{{ route('admin.homepage.edit', [$item->type, $item]) }}">{{ $item->title }}</a>
                                <small>{{ config('homepage.types.'.$item->type) }} · {{ $item->publicationStatus() }}</small>
                            </div>
                            <a class="admin-row-action" href="{{ route('admin.homepage.preview', [$item->type, $item]) }}">Preview</a>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </aside>
</div>
@endsection
