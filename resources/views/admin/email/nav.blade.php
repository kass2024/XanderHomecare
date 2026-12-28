<nav class="admin-status-tabs" aria-label="Email sections">
    <a href="{{ route('admin.email') }}" @if(request()->routeIs('admin.email')) aria-current="page" @endif>Compose &amp; sent</a>
    <a href="{{ route('admin.email.inbox') }}" @if(request()->routeIs('admin.email.inbox', 'admin.email.message')) aria-current="page" @endif>Mailbox inbox</a>
</nav>
