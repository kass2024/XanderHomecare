<?php

return [
    'timezone' => 'America/Los_Angeles',
    'counties' => ['San Francisco', 'Marin', 'Alameda', 'Contra Costa'],
    'instructions' => 'This voluntary survey is for planning future non-medical home care services. You may skip optional questions. Do not include personal medical records, diagnoses, financial account information or another person’s identifying information. We will use responses to improve our planning.',
    'exclusive_options' => ['None', 'Not sure', 'None / no experience', 'No prior experience', 'Prefer not to say', 'Not applicable'],
    'source' => ['Website', 'Church or community group', 'Senior center', 'Social media', 'Referral', 'QR flyer', 'Other', 'Prefer not to say'],
    'follow_up_statuses' => ['New', 'Contacted', 'In progress', 'Closed', 'Do not contact', 'Withdrawn'],
    'minimum_seconds' => (int) env('SURVEY_MINIMUM_SECONDS', 5),
];
