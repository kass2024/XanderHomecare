<?php

return [
    [
        'type' => 'banner', 'position' => 10, 'label' => 'Launch updates', 'title' => 'Know when care becomes available.',
        'summary' => 'Our nonmedical home care is in development. Share your email if you’d like to hear about launch milestones and planned service areas.',
        'url' => '/contact?type=launch', 'link_label' => 'Ask for Updates',
        'image' => 'images/home-care-small.webp', 'image_alt' => 'Two women enjoying a conversation over coffee',
    ],
    [
        'type' => 'banner', 'position' => 20, 'label' => 'For families', 'title' => 'Start with what matters at home.',
        'summary' => 'Explore the kinds of support we plan to offer and the questions you can ask when considering care for someone you love.',
        'url' => '/for-families', 'link_label' => 'Explore the Family Guide',
        'image' => 'images/homepage/everyday-support.webp', 'image_alt' => 'A caregiver assisting an older woman at home',
    ],
    [
        'type' => 'banner', 'position' => 30, 'label' => 'Caregiving careers', 'title' => 'Bring your experience to home care.',
        'summary' => 'We’re interested in meeting people who value reliable, respectful support and the routines that are important to each person.',
        'url' => '/careers', 'link_label' => 'Explore Future Roles',
        'image' => 'images/care-companionship-poster.webp', 'image_alt' => 'Two women sharing a moment together indoors',
    ],
    ['type' => 'update', 'position' => 10, 'label' => 'Launch', 'title' => 'Get email updates as we prepare to open', 'url' => '/contact?type=launch'],
    ['type' => 'update', 'position' => 20, 'label' => 'Services', 'title' => 'Explore our planned nonmedical services', 'url' => '/services'],
    ['type' => 'update', 'position' => 30, 'label' => 'Family guide', 'title' => 'What to ask before arranging care', 'url' => '/for-families#faq'],
    ['type' => 'update', 'position' => 40, 'label' => 'Careers', 'title' => 'Express interest in future caregiving opportunities', 'url' => '/careers'],
    [
        'type' => 'photo', 'position' => 10, 'title' => 'Time together',
        'summary' => 'A favorite game, a conversation over coffee, or company during a quiet afternoon.',
        'image' => 'images/care-companionship-poster.webp', 'image_alt' => 'Two women sharing a conversation indoors',
        'url' => '/services#companionship', 'link_label' => 'Explore Companionship',
    ],
    [
        'type' => 'photo', 'position' => 20, 'title' => 'Meals with a familiar rhythm',
        'summary' => 'Help preparing everyday meals around the person’s preferences and routines.',
        'image' => 'images/homepage/meal-preparation.webp', 'image_alt' => 'An older man and a woman preparing food together',
        'url' => '/services#meal-support', 'link_label' => 'Explore Meal Support',
    ],
    [
        'type' => 'photo', 'position' => 30, 'title' => 'Support with the daily routine',
        'summary' => 'Respectful help around the home based on the person’s preferences and assessed needs.',
        'image' => 'images/homepage/everyday-support.webp', 'image_alt' => 'A caregiver providing assistance to an older woman at home',
        'url' => '/services#personal-care', 'link_label' => 'Explore Personal Care',
    ],
    [
        'type' => 'scene', 'position' => 10, 'title' => 'Companionship', 'video' => 'companion',
        'image' => 'images/care-companionship-poster.webp', 'image_alt' => 'Two women sharing a quiet moment together', 'seconds' => 6,
    ],
    [
        'type' => 'scene', 'position' => 20, 'title' => 'Meal preparation', 'video' => 'meal-preparation',
        'image' => 'images/homepage/meal-preparation.webp', 'image_alt' => 'An older man and a woman preparing food together', 'seconds' => 6,
    ],
    [
        'type' => 'scene', 'position' => 30, 'title' => 'Everyday assistance', 'video' => 'daily-support',
        'image' => 'images/homepage/daily-support.webp', 'image_alt' => 'Two men spending time together at home', 'seconds' => 6,
    ],
    [
        'type' => 'faq', 'position' => 10, 'title' => 'Is Xander Care providing services yet?',
        'summary' => 'We’re preparing to launch. Services will begin after required licensing and approvals are in place. You can contact us now with questions.',
    ],
    [
        'type' => 'faq', 'position' => 20, 'title' => 'What kind of care is planned?',
        'summary' => 'We plan to offer nonmedical help with daily life, including companionship, meal support, and personal care.',
    ],
    [
        'type' => 'faq', 'position' => 30, 'title' => 'How do I ask about my family’s needs?',
        'summary' => 'Send us a message with your city or ZIP code and a brief description of the kind of help you’re looking for.',
    ],
];
