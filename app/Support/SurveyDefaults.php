<?php

namespace App\Support;

class SurveyDefaults
{
    public static function all(): array
    {
        $counties = [...config('surveys.counties'), 'Other / outside area', 'Not sure'];
        $source = self::q('source', 'How did you hear about this survey?', 'single', config('surveys.source'), 'Follow-up');

        return [
            'families' => [
                'audience' => 'Families',
                'prefix' => 'FAM',
                'title' => 'Families & Individuals',
                'summary' => 'Tell us about your care needs, service preferences, and budget.',
                'cta' => 'Share Your Care Needs',
                'icon' => 'heart-handshake',
                'target' => 200,
                'notice' => 'This survey is for planning only. It is not a booking or reservation of services.',
                'confirmation' => 'Thank you for helping shape Xander Care. If you requested updates and provided contact details, we may follow up when appropriate. This is not a reservation or confirmation of services.',
                'questions' => [
                    self::q('county', 'In which county would care be provided?', 'single', $counties, 'Location', true),
                    self::q('city', 'City where care would be provided', 'text', [], 'Location', false, 'City only. Please do not enter a street address.'),
                    self::q('zip', 'ZIP code where care would be provided', 'text', [], 'Location', false, 'Five digits.'),
                    self::q('care_for', 'Who would receive care?', 'single', ['Myself', 'Parent', 'Spouse or partner', 'Other relative', 'Friend', 'Someone else', 'Prefer not to say'], 'Care needs'),
                    self::q('services', 'What non-medical services would you need?', 'multi', ['Personal care and hygiene', 'Companionship', 'Meal preparation', 'Light housekeeping', 'Errands and transportation', 'Appointment accompaniment', 'Dementia-friendly supervision', 'Respite care', 'Non-medical recovery support', 'Mobility assistance', 'Other', 'Not sure'], 'Care needs'),
                    self::q('hours', 'Estimated weekly care hours', 'single', ['1–9', '10–19', '20–39', '40–59', '60 or more', 'Not sure'], 'Care needs'),
                    self::q('schedule', 'Preferred care schedule', 'multi', ['Weekday daytime', 'Weekday evenings', 'Weekend', 'Overnight', '24-hour coverage', 'Flexible', 'Not sure'], 'Care needs'),
                    self::q('timing', 'When might you need care?', 'single', ['Within 30 days', '1–3 months', '4–6 months', '7–12 months', 'Just exploring', 'Not sure'], 'Care needs'),
                    self::q('price_band', 'What hourly private-pay rate would you consider affordable? (USD)', 'single', ['Under $30', '$30 to under $35', '$35 to under $40', '$40 to under $45', '$45 to under $50', '$50 or more', 'Not sure / prefer not to say'], 'Budget', false, 'These ranges are research prompts, not advertised rates.'),
                    self::q('price_exact', 'Maximum hourly amount you would consider paying (USD)', 'number', [], 'Budget', false, 'Enter a number only, without a dollar sign.'),
                    self::q('payment', 'Expected payment method', 'single', ['Private pay', 'Long-term care insurance', 'Public program / assistance', 'Combination', 'Other', 'Not sure / prefer not to say'], 'Budget'),
                    self::q('priorities', 'What matters most when selecting a caregiver?', 'multi', ['Reliability', 'Respect and compassion', 'Relevant experience', 'Language or cultural match', 'Continuity of caregiver', 'Flexible scheduling', 'Affordability', 'Background screening', 'Other'], 'Preferences'),
                    self::q('barriers', 'What challenges have you encountered?', 'multi', ['High cost', 'Shortage of caregivers', 'Unreliable schedules', 'Poor communication', 'Limited language options', 'Limited evening or weekend coverage', 'No prior experience', 'Other'], 'Preferences'),
                    self::q('preferences', 'What cultural, language, dietary or other preferences should we consider?', 'text', [], 'Preferences', false, 'Do not identify anyone or disclose diagnoses.'),
                    self::q('additional', 'What other services or improvements would you like?', 'text', [], 'Preferences'),
                    self::q('interest', 'Would you be interested in updates about future services?', 'single', ['Yes', 'Maybe', 'No'], 'Follow-up', true),
                    $source,
                ],
            ],
            'caregivers' => [
                'audience' => 'Caregivers',
                'prefix' => 'CGV',
                'title' => 'Caregivers & Professionals',
                'summary' => 'Help us build a supportive workplace with competitive compensation and meaningful opportunities.',
                'cta' => 'Share Your Expectations',
                'icon' => 'users',
                'target' => 150,
                'notice' => 'This survey is for planning only. It is not a job application or an offer of employment.',
                'confirmation' => 'Thank you for sharing your expectations. If you opted in and provided contact details, we may notify you about future opportunities. This is not a job application or offer.',
                'questions' => [
                    self::q('county', 'Which county do you live in?', 'single', $counties, 'Location', true),
                    self::q('city', 'City of residence', 'text', [], 'Location', false, 'City only. Please do not enter a street address.'),
                    self::q('zip', 'ZIP code of residence', 'text', [], 'Location', false, 'Five digits.'),
                    self::q('work_counties', 'Which counties would you be willing to work in?', 'multi', [...config('surveys.counties'), 'Other / outside area'], 'Location'),
                    self::q('experience', 'How many years of caregiving experience do you have?', 'single', ['None', 'Under 1 year', '1–2 years', '3–5 years', '6–10 years', 'More than 10 years'], 'Experience'),
                    self::q('credentials', 'Which qualifications do you hold?', 'multi', ['Home Care Aide registration', 'CNA', 'HHA', 'CPR / first aid', 'Dementia care training', 'Other', 'None', 'Prefer not to say'], 'Experience'),
                    self::q('work_type', 'Preferred work arrangement', 'single', ['Full-time', 'Part-time', 'Flexible / per diem', 'Not sure'], 'Experience'),
                    self::q('shifts', 'Which shifts are you available for?', 'multi', ['Weekday daytime', 'Weekday evenings', 'Weekend', 'Overnight', 'Flexible'], 'Experience'),
                    self::q('availability', 'When could you potentially start?', 'single', ['Within 30 days', '1–3 months', '4–6 months', 'Later', 'Not sure'], 'Experience'),
                    self::q('wage_band', 'What gross hourly pay would you expect? (USD, before taxes)', 'single', ['Under $25', '$25 to under $28', '$28 to under $32', '$32 to under $35', '$35 or more', 'Not sure / prefer not to say'], 'Pay and benefits', false, 'These ranges are research prompts, not compensation offers.'),
                    self::q('wage_exact', 'Desired gross hourly pay (USD)', 'number', [], 'Pay and benefits', false, 'Enter a number only, without a dollar sign.'),
                    self::q('benefits', 'Which benefits would influence your decision?', 'multi', ['Health coverage', 'Paid time off', 'Retirement', 'Mileage reimbursement', 'Bridge toll reimbursement', 'Paid training', 'Flexible schedules', 'Predictable hours', 'Other'], 'Pay and benefits'),
                    self::q('commute', 'Maximum one-way commute you would accept', 'single', ['Under 15 minutes', '15–30 minutes', '31–45 minutes', '46–60 minutes', 'Over 60 minutes', 'Depends on shift'], 'Workplace'),
                    self::q('toll', 'How important is bridge toll reimbursement?', 'single', ['Very important', 'Somewhat important', 'Not important', 'Not applicable'], 'Workplace'),
                    self::q('challenges', 'What challenges have you faced in caregiving jobs?', 'multi', ['Low pay', 'Unpredictable hours', 'Long commutes', 'Insufficient training', 'Limited support', 'Last-minute cancellations', 'None / no experience', 'Other'], 'Workplace'),
                    self::q('improvements', 'What would make Xander Care your preferred employer?', 'text', [], 'Workplace'),
                    self::q('interest', 'Would you like to hear about future caregiver opportunities?', 'single', ['Yes', 'Maybe', 'No'], 'Follow-up', true),
                    $source,
                ],
            ],
            'investors' => [
                'audience' => 'Investors',
                'prefix' => 'INV',
                'title' => 'Investors & Strategic Partners',
                'summary' => 'Express your interest in supporting the future of home care in the Bay Area.',
                'cta' => 'Express Your Interest',
                'icon' => 'layout-dashboard',
                'target' => 25,
                'notice' => 'Your responses are nonbinding expressions of interest. This survey is not an investment offer, solicitation, or commitment.',
                'confirmation' => 'Thank you for sharing your interest. Your response is nonbinding and does not constitute an investment offer, solicitation, subscription or commitment.',
                'questions' => [
                    self::q('county', 'Where are you based?', 'single', $counties, 'Location', true),
                    self::q('city', 'City or region', 'text', [], 'Location', false, 'City or region only. Please do not enter a street address.'),
                    self::q('zip', 'ZIP code', 'text', [], 'Location', false, 'Five digits.'),
                    self::q('investor_type', 'Which best describes your role?', 'single', ['Individual angel investor', 'Family office', 'Investment fund', 'Strategic partner', 'Mentor / advisor', 'Other', 'Prefer not to say'], 'Interest'),
                    self::q('interest', 'How interested are you in learning about Xander Care?', 'single', ['Very interested', 'Somewhat interested', 'Exploring', 'Not interested'], 'Interest', true),
                    self::q('investment_band', 'What amount might you consider exploring? (USD; nonbinding)', 'single', ['Under $5,000', '$5,000 to under $10,000', '$10,000 to under $25,000', '$25,000 to under $50,000', '$50,000 to under $100,000', '$100,000 or more', 'Not sure / prefer not to say', 'Not interested'], 'Interest', false, 'This is a nonbinding research prompt, not a commitment.'),
                    self::q('structure', 'What type of arrangement might you explore?', 'multi', ['Equity', 'Convertible instrument', 'Debt', 'Strategic partnership', 'Mentorship only', 'Open to discussion', 'Not applicable'], 'Interest'),
                    self::q('timeline', 'When might you consider a discussion?', 'single', ['Within 30 days', '1–3 months', '4–6 months', 'Later', 'Not sure'], 'Evaluation'),
                    self::q('factors', 'What matters most in evaluating a home care startup?', 'multi', ['Management team', 'Market demand', 'Unit economics', 'Regulatory readiness', 'Growth potential', 'Social impact', 'Risk management', 'Exit potential', 'Other'], 'Evaluation'),
                    self::q('materials', 'What information would you want before a discussion?', 'multi', ['Business plan', 'Financial projections', 'Market research', 'Operating model', 'Licensing plan', 'Management background', 'Other'], 'Evaluation'),
                    self::q('support', 'How else might you support the business?', 'multi', ['Mentoring', 'Introductions', 'Referral partnerships', 'Recruiting', 'Operational guidance', 'None', 'Other'], 'Evaluation'),
                    self::q('meeting', 'Would you be open to an introductory conversation?', 'single', ['Yes', 'Maybe', 'No'], 'Evaluation'),
                    self::q('comments', 'What questions or suggestions do you have?', 'text', [], 'Evaluation', false, 'Please do not include bank, tax or account details.'),
                    $source,
                ],
            ],
        ];
    }

    private static function q(string $key, string $label, string $type, array $options, string $section, bool $required = false, string $help = ''): array
    {
        return compact('key', 'label', 'type', 'options', 'section', 'required', 'help') + ['active' => true];
    }
}
