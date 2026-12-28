<section class="admin-panel survey-admin-block" aria-label="Filter responses">
    <form class="survey-filters" method="get" action="{{ $action }}">
        <label class="field"><span>Category</span>
            <select name="category"><option value="">All categories</option>
                @foreach ($options['surveys'] as $s)<option value="{{ $s->slug }}" @selected(($filters['category'] ?? '') === $s->slug)>{{ $s->audience }}</option>@endforeach
            </select></label>
        <label class="field"><span>County</span>
            <select name="county"><option value="">All counties</option>
                @foreach ($options['counties'] as $c)<option value="{{ $c }}" @selected(($filters['county'] ?? '') === $c)>{{ $c }}</option>@endforeach
            </select></label>
        <label class="field"><span>City</span><input name="city" list="survey-cities" maxlength="100" value="{{ $filters['city'] ?? '' }}" placeholder="Any city"></label>
        <datalist id="survey-cities">@foreach ($options['cities'] as $c)<option value="{{ $c }}">@endforeach</datalist>
        <label class="field"><span>ZIP code</span><input name="zip" inputmode="numeric" maxlength="5" pattern="[0-9]{5}" value="{{ $filters['zip'] ?? '' }}" placeholder="Any ZIP"></label>
        <label class="field"><span>From</span><input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label>
        <label class="field"><span>To</span><input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
        @if ($options['campaigns']->isNotEmpty())
            <label class="field"><span>Campaign</span>
                <select name="campaign"><option value="">All campaigns</option>
                    @foreach ($options['campaigns'] as $c)<option value="{{ $c->id }}" @selected((string) ($filters['campaign'] ?? '') === (string) $c->id)>{{ $c->name }}</option>@endforeach
                </select></label>
        @endif
        <div class="survey-filter-actions">
            <label class="checkbox-label"><input type="checkbox" name="include_excluded" value="1" @checked(! empty($filters['include_excluded']))><span>Include excluded</span></label>
            <button class="button button-primary" type="submit">Apply filters</button>
            @if ($filters)<a class="text-link" href="{{ $action }}">Clear</a>@endif
        </div>
    </form>
    @if ($export ?? true)
        <form class="survey-export" method="get" action="{{ route('admin.surveys.export', 'xlsx') }}">
            @foreach ($filters as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
            <strong>Export {{ $filters ? 'filtered' : 'all' }} responses</strong>
            <label class="checkbox-label"><input type="checkbox" name="contacts" value="1"><span>Include contact details</span></label>
            <button class="button button-primary" type="submit">Excel workbook</button>
            <button class="button button-outline" type="submit" formaction="{{ route('admin.surveys.export', 'csv') }}">CSV file</button>
        </form>
    @endif
</section>
