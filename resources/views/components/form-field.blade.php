@props(['name', 'label', 'required' => false])
<div {{ $attributes->class('field') }}>
    <label for="{{ $name }}">{{ $label }} @if($required)<span class="required-mark" aria-hidden="true">*</span>@endif</label>
    {{ $slot }}
    @error($name)
        <p class="field-error" id="{{ $name }}-error">{{ $message }}</p>
    @enderror
</div>
