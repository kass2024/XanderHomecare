@extends('layouts.site')
@section('title', 'Planned Services')

@section('content')
<x-page-hero eyebrow="Planned Services" title="Everyday support at home." image="images/homepage/meal-preparation.webp">
    Nonmedical assistance for older adults and adults who could use help with daily activities.
</x-page-hero>

<section class="section">
    <div class="wrap">
        <aside class="info-note"><x-icon name="info" /><p>{{ config('care.service_notice') }} Skilled nursing, medical treatment, medication administration, and emergency care are outside the scope of these services.</p></aside>
        <div class="section-heading"><h2>How we plan to help</h2></div>
        <x-service-grid />
    </div>
</section>

<x-contact-cta title="Questions about planned services?" type="care">Tell us what help you’re looking for and ask about the launch timeline.</x-contact-cta>
@endsection
