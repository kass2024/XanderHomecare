@props(['services', 'selected' => [], 'label' => 'Planned services (optional)', 'compact' => false])
@php
    $error = $errors->first('services') ?: $errors->first('services.*');
    $selected = is_array($selected) ? $selected : [];
@endphp
<fieldset {{ $attributes->class(['service-picker', 'service-picker-compact' => $compact]) }} data-service-picker @if($error) aria-describedby="services-error" @endif>
    <legend>{{ $label }}</legend>
    <p class="service-picker-help">Select all that apply<span data-service-count hidden></span></p>
    <div class="service-picker-options">
        @foreach ($services as $slug => $service)
            <label class="service-option">
                <input type="checkbox" name="services[]" value="{{ $slug }}" @checked(in_array($slug, $selected, true))>
                <span class="service-option-box">
                    @unless ($compact)<x-icon :name="$service['icon']" class="service-option-icon" />@endunless
                    <span>{{ $service['title'] }}</span>
                    <x-icon name="circle-check" class="service-option-check" />
                </span>
            </label>
        @endforeach
    </div>
    @if ($error)
        <p class="field-error" id="services-error">{{ $error }}</p>
    @endif
</fieldset>
