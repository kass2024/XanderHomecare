<nav class="admin-status-tabs" aria-label="Survey sections">
    @foreach ([
        ['dashboard', 'Dashboard', 'admin.surveys.dashboard'],
        ['responses', 'Responses', 'admin.surveys.responses|admin.surveys.show'],
        ['follow-ups', 'Follow-ups', 'admin.surveys.follow-ups'],
        ['questions', 'Questions', 'admin.surveys.question*'],
        ['links', 'Links & QR codes', 'admin.surveys.links'],
        ['audit', 'Audit log', 'admin.surveys.audit'],
        ['guide', 'Guide', 'admin.surveys.guide'],
    ] as [$route, $label, $match])
        <a href="{{ route('admin.surveys.'.$route) }}" @if(request()->routeIs(...explode('|', $match))) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
