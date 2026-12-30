@props([
    'routeName',
    'routeParams' => [],
    'filters' => [],
    'label' => 'Export',
    'contacts' => false,
    'followups' => false,
])
<form class="admin-export" method="get" action="{{ route($routeName, [...$routeParams, 'format' => 'pdf']) }}">
    @foreach ($filters as $name => $value)
        @if (is_scalar($value) && $value !== '' && $value !== null)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endif
    @endforeach
    @if ($followups)
        <input type="hidden" name="followups" value="1">
    @endif
    <span class="admin-export-label">{{ $label }}</span>
    @if ($contacts && ! $followups)
        <label class="checkbox-label"><input type="checkbox" name="contacts" value="1"><span>Include contact details</span></label>
    @endif
    <div class="admin-export-buttons">
        <button class="button button-outline" type="submit" formaction="{{ route($routeName, [...$routeParams, 'format' => 'pdf']) }}">PDF</button>
        <button class="button button-primary" type="submit" formaction="{{ route($routeName, [...$routeParams, 'format' => 'xlsx']) }}">Excel</button>
        <button class="button button-outline" type="submit" formaction="{{ route($routeName, [...$routeParams, 'format' => 'csv']) }}">CSV</button>
    </div>
</form>
