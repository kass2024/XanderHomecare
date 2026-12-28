@extends('layouts.site')
@section('title', $survey->title.' Survey')

@section('content')
<section class="page-hero survey-hero">
    <div class="wrap page-hero-inner">
        <div class="page-hero-copy">
            <a class="survey-back" href="{{ route('survey') }}"><x-icon name="chevron-left" /> Community Survey</a>
            <h1>{{ $survey->title }}</h1>
            <p class="page-lead">{{ $survey->summary }}</p>
            <p class="survey-hero-meta"><x-icon name="clock" /> Approximately {{ $survey->duration }}</p>
        </div>
    </div>
</section>

<section class="section survey-section">
    <div class="wrap survey-narrow">
        <div class="info-note survey-intro">
            <x-icon name="info" />
            <div>
                <p>{{ config('surveys.instructions') }}</p>
                <p><strong>{{ $survey->notice }}</strong></p>
            </div>
        </div>

        <div class="form-panel survey-panel" id="survey-form">
            @if ($errors->any())
                <div class="form-errors" role="alert" tabindex="-1" data-survey-errors>
                    <strong>Please review the following and try again.</strong>
                    <ul>
                        @foreach ($errors->messages() as $field => $messages)
                            @php($anchor = str_starts_with($field, 'answers.') ? 'q-'.explode('.', $field)[1] : ($field === 'form' ? 'survey-form' : 'q-'.$field))
                            <li><a href="#{{ $anchor }}" data-survey-jump>{{ $messages[0] }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="post" action="{{ route('survey.store', $survey) }}#survey-form" data-survey-form>
                @csrf
                <input type="hidden" name="form_token" value="{{ $token }}">
                <div class="survey-trap" aria-hidden="true">
                    <label for="website">Leave this field empty</label>
                    <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
                </div>

                <div class="survey-progress" data-survey-progress hidden>
                    <p aria-live="polite" data-survey-progress-text></p>
                    <progress max="{{ count($sections) }}" value="1" aria-label="Survey progress"></progress>
                </div>
                <p class="form-intro">Questions marked with <span class="required-mark">*</span> are required. All others are optional.</p>

                @foreach ($sections as $section => $questions)
                    <div class="survey-step" data-survey-step="{{ $section }}">
                        <h2 tabindex="-1">{{ $section }}</h2>
                        @foreach ($questions as $q)
                            @include('survey.question', ['q' => $q])
                        @endforeach

                        @if ($loop->last)
                            <fieldset class="survey-question" id="q-consent" data-required @error('consent') aria-describedby="q-consent-error" @enderror>
                                <legend>May Xander Care contact you about the interest you indicated? <span class="required-mark" aria-hidden="true">*</span><span class="sr-only">(required)</span></legend>
                                <p class="survey-help">This is separate from taking part in the survey. Choose No to stay anonymous. <a class="text-link" href="{{ route('survey.privacy') }}" target="_blank" rel="noopener">Survey privacy notice<span class="sr-only"> (opens in a new tab)</span></a></p>
                                <div class="survey-choices survey-choices-inline">
                                    @foreach (['Yes', 'No'] as $choice)
                                        <label class="survey-choice"><input type="radio" name="consent" value="{{ $choice }}" required @checked(old('consent') === $choice)><span>{{ $choice }}</span></label>
                                    @endforeach
                                </div>
                                @error('consent')<p class="field-error" id="q-consent-error">{{ $message }}</p>@enderror
                            </fieldset>

                            <div class="survey-contact" data-survey-contact>
                                <h3>Contact details (optional)</h3>
                                <p class="survey-help">Add an email address or phone number if you would like us to follow up. These are saved only if you chose Yes above.</p>
                                @foreach ([['name', 'Your name', 'text', 'name', 120], ['email', 'Email address', 'email', 'email', 254], ['phone', 'Phone number', 'tel', 'tel', 32]] as [$field, $label, $type, $auto, $max])
                                    <div class="field survey-question" id="q-{{ $field }}">
                                        <label for="survey-{{ $field }}">{{ $label }}</label>
                                        <input id="survey-{{ $field }}" name="{{ $field }}" type="{{ $type }}" autocomplete="{{ $auto }}" maxlength="{{ $max }}" value="{{ old('consent') === 'Yes' ? old($field) : '' }}" @error($field) aria-invalid="true" aria-describedby="q-{{ $field }}-error" @enderror>
                                        @error($field)<p class="field-error" id="q-{{ $field }}-error">{{ $message }}</p>@enderror
                                    </div>
                                @endforeach
                            </div>

                            <p class="contact-note">Xander Care uses your responses to plan future services. Only authorized administrators can view them. You can ask us to correct or delete your response at {{ $site->setting('email') }}. <a class="text-link" href="{{ route('survey.privacy') }}" target="_blank" rel="noopener">Full privacy notice<span class="sr-only"> (opens in a new tab)</span></a></p>
                        @endif
                    </div>
                @endforeach

                <div class="survey-actions">
                    <button class="button button-outline" type="button" data-survey-prev hidden><x-icon name="chevron-left" /> Back</button>
                    <button class="button button-primary" type="button" data-survey-next hidden>Next <x-icon name="chevron-right" /></button>
                    <button class="button button-primary" type="submit" data-survey-submit>Submit Survey</button>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection
