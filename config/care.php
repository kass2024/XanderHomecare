<?php

return [
    'email' => 'hello@xanderhomecare.com',
    'phone' => '+1 628 688 9082',
    'instagram' => 'https://www.instagram.com/care.xander?hvrq=ZjhvN2swcHJwYmkx&utm_source=qr',
    'service_area' => 'San Francisco Bay Area, California',
    'footer_tagline' => 'Compassionate care. Dignity at home.',
    'social_profiles' => [
        'facebook' => ['label' => 'Facebook', 'icon' => 'facebook', 'host' => 'facebook.com'],
        'linkedin' => ['label' => 'LinkedIn', 'icon' => 'linkedin', 'host' => 'linkedin.com'],
        'youtube' => ['label' => 'YouTube', 'icon' => 'youtube', 'host' => 'youtube.com'],
    ],
    'notify_by_email' => (bool) env('CARE_NOTIFY_BY_EMAIL', true),
    'hero_heading' => 'Compassionate care.',
    'hero_accent' => 'Dignity at home.',
    'hero_intro' => 'Planned nonmedical home care for older adults and families, with respectful support for the everyday routines that make home feel like home.',
    'video_enabled' => true,
    'navigation' => [
        'home' => ['label' => 'Home', 'position' => 10, 'visible' => true],
        'about' => ['label' => 'About Us', 'position' => 20, 'visible' => true],
        'services' => ['label' => 'Services', 'position' => 30, 'visible' => true],
        'families' => ['label' => 'For Families', 'position' => 40, 'visible' => true],
        'careers' => ['label' => 'Careers', 'position' => 50, 'visible' => true],
        'survey' => ['label' => 'Community Survey', 'position' => 60, 'visible' => true],
    ],

    'areas' => ['San Francisco County', 'Marin County', 'East Bay', 'Wider Bay Area'],

    'service_notice' => 'All planned services are nonmedical and subject to licensing, staffing, and individual assessment.',

    'inquiry_types' => [
        'care' => 'Care for myself or a loved one',
        'career' => 'Future caregiving opportunities',
        'launch' => 'Launch updates',
        'general' => 'General question',
    ],

    'services' => [
        'companionship' => [
            'featured' => true,
            'title' => 'Companionship',
            'icon' => 'heart-handshake',
            'description' => 'Conversation, shared activities, and a friendly presence to make the day feel more connected.',
        ],
        'personal-care' => [
            'featured' => true,
            'title' => 'Personal Care',
            'icon' => 'hand-heart',
            'description' => 'Respectful help with bathing, dressing, grooming, toileting, and everyday hygiene.',
        ],
        'meal-support' => [
            'featured' => true,
            'title' => 'Meal Support',
            'icon' => 'utensils',
            'description' => 'Help planning, preparing, and enjoying meals around familiar tastes and routines.',
        ],
        'light-housekeeping' => [
            'featured' => true,
            'title' => 'Light Housekeeping',
            'icon' => 'house',
            'description' => 'Help with laundry, dishes, and tidying everyday spaces to keep home comfortable.',
        ],
        'mobility-assistance' => [
            'featured' => false,
            'title' => 'Mobility Assistance',
            'icon' => 'footprints',
            'description' => 'Support with everyday movement and transfers based on assessed needs and caregiver training.',
        ],
        'medication-reminders' => [
            'featured' => false,
            'title' => 'Medication Reminders',
            'icon' => 'clock',
            'description' => 'Routine reminders for medication that the client takes on their own.',
        ],
        'caregiver-respite' => [
            'featured' => false,
            'title' => 'Family Caregiver Respite',
            'icon' => 'coffee',
            'description' => 'Planned support so family caregivers can take a break or attend to other responsibilities.',
        ],
        'errands-appointments' => [
            'featured' => false,
            'title' => 'Errands & Appointments',
            'icon' => 'map-pin',
            'description' => 'Help with shopping and company at appointments, subject to availability and agreed arrangements.',
        ],
    ],

    'steps' => [
        ['Start a conversation', 'Tell us about your situation, which routines could use support, and where you live.'],
        ['Arrange a consultation', 'Once licensed, we plan to discuss preferences, daily routines, and suitable support with you.'],
        ['Agree on services', 'We’ll discuss availability, scheduling, and written pricing before any care begins.'],
        ['Review as needs change', 'We’ll keep communication open and review the arrangements with you as routines and needs evolve.'],
    ],

    'faqs' => [
        ['Are you currently providing care?', 'We are preparing to launch. Services will begin after required licensing and approvals are in place. Families can reach out now with questions about our plans.'],
        ['Do you provide medical care?', 'Our planned support is nonmedical. It covers daily activities such as companionship, meal support, and personal care. Medical treatment, skilled nursing, and medication administration are outside our planned services.'],
        ['What will care cost?', 'Pricing will depend on your needs and schedule. We plan to share written pricing and agree on services with you before care begins.'],
        ['Which areas do you plan to serve?', 'We plan to serve San Francisco County, Marin County, the East Bay, and the wider San Francisco Bay Area. Share your city or ZIP code to ask about planned coverage.'],
        ['Can I ask about care for a family member now?', 'Yes. You can contact us with questions about planned services, location, and launch timing.'],
        ['How can I ask about future caregiving opportunities?', 'Use the Careers page to learn about our approach and express your interest in future roles.'],
    ],
];
