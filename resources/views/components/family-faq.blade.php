@props(['items' => config('care.faqs')])
<div class="faq-list">
    @foreach ($items as [$question, $answer])
        <details name="care-questions">
            <summary>{{ $question }} <x-icon name="chevron-down" /></summary>
            <div class="faq-answer"><p>{{ $answer }}</p></div>
        </details>
    @endforeach
</div>
