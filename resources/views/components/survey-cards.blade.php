@props(['surveys'])
<div class="survey-cards">
    @foreach ($surveys as $survey)
        <article class="survey-card">
            <span class="service-icon"><x-icon :name="$survey->icon" /></span>
            <h3>{{ $survey->title }}</h3>
            <p>{{ $survey->summary }}</p>
            <small><x-icon name="clock" /> Approximately {{ $survey->duration }}</small>
            <a class="button button-primary" href="{{ route('survey.show', $survey) }}">{{ $survey->cta }}</a>
        </article>
    @endforeach
</div>
