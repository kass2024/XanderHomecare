@php
    $key = $q['key'];
    $field = 'answers.'.$key;
    $id = 'q-'.$key;
    $error = $errors->first($field) ?: $errors->first($field.'.*');
    $help = $q['help'] ?? '';
    if ($q['type'] === 'multi') {
        $help = trim('Select all that apply. '.$help);
    } elseif ($q['type'] === 'text' && ! in_array($key, ['city', 'zip'], true) && $help === '') {
        $help = 'Please do not include medical, financial, or identifying details.';
    }
    $described = trim(($help ? $id.'-help ' : '').($error ? $id.'-error' : ''));
    $old = old($field);
@endphp

@if (in_array($q['type'], ['single', 'multi'], true))
    <fieldset class="survey-question" id="{{ $id }}" @if($q['required']) data-required @endif @if($q['type'] === 'multi') data-multi @endif @if($described) aria-describedby="{{ $described }}" @endif>
        <legend>{{ $q['label'] }} @if($q['required'])<span class="required-mark" aria-hidden="true">*</span><span class="sr-only">(required)</span>@endif</legend>
        @if ($help)<p class="survey-help" id="{{ $id }}-help">{{ $help }}</p>@endif
        <div class="survey-choices">
            @foreach ($q['options'] as $option)
                <label class="survey-choice">
                    @if ($q['type'] === 'single')
                        <input type="radio" name="answers[{{ $key }}]" value="{{ $option }}" @required($q['required']) @checked($old === $option)>
                    @else
                        <input type="checkbox" name="answers[{{ $key }}][]" value="{{ $option }}" @checked(is_array($old) && in_array($option, $old, true)) @if(in_array($option, config('surveys.exclusive_options'), true)) data-exclusive @endif>
                    @endif
                    <span>{{ $option }}</span>
                </label>
            @endforeach
        </div>
        @if ($q['type'] === 'single' && ! $q['required'])
            <button class="survey-clear" type="button" data-survey-clear hidden>Clear selection<span class="sr-only"> for {{ $q['label'] }}</span></button>
        @endif
        @if ($error)<p class="field-error" id="{{ $id }}-error">{{ $error }}</p>@endif
    </fieldset>
@else
    <div class="field survey-question" id="{{ $id }}">
        <label for="{{ $id }}-input">{{ $q['label'] }} @if($q['required'])<span class="required-mark" aria-hidden="true">*</span>@endif</label>
        @if ($help)<p class="survey-help" id="{{ $id }}-help">{{ $help }}</p>@endif
        @php($attrs = 'id="'.$id.'-input" name="answers['.$key.']"'.($q['required'] ? ' required' : '').($described ? ' aria-describedby="'.$described.'"' : '').($error ? ' aria-invalid="true"' : ''))
        @if ($q['type'] === 'number')
            <input {!! $attrs !!} class="survey-short" type="number" inputmode="decimal" min="0" max="10000000" step="0.01" value="{{ is_string($old) ? $old : '' }}">
        @elseif ($key === 'zip')
            <input {!! $attrs !!} class="survey-short" type="text" inputmode="numeric" maxlength="5" pattern="[0-9]{5}" title="Five digits" autocomplete="postal-code" value="{{ is_string($old) ? $old : '' }}">
        @elseif ($key === 'city')
            <input {!! $attrs !!} type="text" maxlength="100" autocomplete="address-level2" value="{{ is_string($old) ? $old : '' }}">
        @else
            <textarea {!! $attrs !!} rows="3" maxlength="500">{{ is_string($old) ? $old : '' }}</textarea>
        @endif
        @if ($error)<p class="field-error" id="{{ $id }}-error">{{ $error }}</p>@endif
    </div>
@endif
