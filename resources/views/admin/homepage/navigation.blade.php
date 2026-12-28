<nav class="home-admin-nav" aria-label="Homepage editors">
    <a href="{{ route('admin.homepage') }}" @if(!isset($type)) aria-current="page" @endif>Layout & copy</a>
    @foreach(config('homepage.types') as $kind => $label)
        <a href="{{ route('admin.homepage.items', $kind) }}" @if(($type ?? null) === $kind) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
