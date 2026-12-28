<div class="coverage-strip">
    <div class="wrap coverage-inner">
        <div class="coverage-heading"><x-icon name="map-pin" /> <strong>Planned service counties</strong></div>
        <ul aria-label="Planned service counties">
            @foreach (config('surveys.counties') as $county)
                <li>{{ $county }} County</li>
            @endforeach
        </ul>
    </div>
</div>
