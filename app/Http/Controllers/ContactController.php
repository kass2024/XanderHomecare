<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use App\Models\SiteSetting;
use App\Support\CustomerMailer;
use App\Support\PeopleDirectory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContactController
{
    public function show(Request $request, SiteSetting $site): View
    {
        $type = $request->query('type');
        $requested = array_filter((array) $request->query('services', $request->query('service', [])), 'is_string');
        $types = config('care.inquiry_types');
        $services = $site->services();

        return view('pages.contact', [
            'selectedType' => is_string($type) && isset($types[$type]) ? $type : '',
            'selectedServices' => array_values(array_intersect(array_keys($services), $requested)),
            'types' => $types,
            'services' => $services,
        ]);
    }

    public function store(Request $request, SiteSetting $site, CustomerMailer $mailer): RedirectResponse
    {
        $input = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email:rfc|max:254',
            'phone' => ['nullable', 'regex:/\A(?=(?:\D*\d){7,})[+0-9 ().-]{7,32}\z/'],
            'location' => 'required|string|max:100',
            'inquiry_type' => ['required', Rule::in(array_keys(config('care.inquiry_types')))],
            'service' => ['nullable', Rule::in(array_keys($site->services()))],
            'services' => ['nullable', 'array', 'max:'.count($site->services())],
            'services.*' => ['string', 'distinct', Rule::in(array_keys($site->services()))],
            'message' => 'required|string|min:10|max:2000',
            'launch_updates' => 'sometimes|accepted',
        ]);

        $slugs = $input['services'] ?? array_filter([$input['service'] ?? null]);
        unset($input['service'], $input['services']);

        $inquiry = Inquiry::create([
            ...$input,
            ...Inquiry::serviceAttributes($slugs),
            'launch_updates_at' => $request->boolean('launch_updates') ? now() : null,
        ]);

        PeopleDirectory::record($inquiry);
        $confirmed = $mailer->inquiryReceived($inquiry);

        return redirect()->to(route('contact').'#form')
            ->with('status', $confirmed
                ? 'Your message has been received, and we have emailed you a confirmation. Our team will be in touch soon.'
                : 'Your message has been received. Our team will be in touch soon.')
            ->with('inquiry_sent', [
                'name' => $inquiry->name,
                'email' => $confirmed ? $inquiry->email : null,
                'reference' => $inquiry->id,
                'services' => $inquiry->serviceTitles($site),
            ]);
    }
}
