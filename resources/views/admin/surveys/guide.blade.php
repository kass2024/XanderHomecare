@extends('layouts.admin')
@section('title', 'Survey Guide')

@section('body')
<header class="admin-title"><div><h1>Administrator guide</h1><p>How to run the community survey day to day.</p></div></header>
@include('admin.surveys.nav')
<div class="admin-monitor-grid survey-guide">
    <section class="admin-panel"><div class="admin-panel-head"><h2>Review results</h2></div>
        <ol>
            <li>Open <strong>Dashboard</strong> to see totals, service demand, pricing, compensation, investor interest, and geography.</li>
            <li>Use the filters for category, county, city, ZIP code, campaign, and dates. Dates use Pacific time.</li>
            <li>Open <strong>All survey results</strong> to see every question, including ones you added.</li>
        </ol></section>
    <section class="admin-panel"><div class="admin-panel-head"><h2>Export data</h2></div>
        <ol>
            <li>Apply any filters, then choose <strong>Excel workbook</strong> or <strong>CSV file</strong>.</li>
            <li>Exports leave out names, emails, and phone numbers unless you tick <strong>Include contact details</strong>.</li>
            <li>To fill the original template, export a CSV for one category with contact details and paste the values into row 6 of the matching tab.</li>
            <li>Multiple choices are written like <code>|Companionship|Meal preparation|</code>. A blank cell means unanswered.</li>
        </ol></section>
    <section class="admin-panel"><div class="admin-panel-head"><h2>Change questions</h2></div>
        <ol>
            <li>Open <strong>Questions</strong> and pick a survey.</li>
            <li>Select a question to edit it, or choose <strong>Add question</strong>. Use the arrows to reorder.</li>
            <li>Untick <strong>Show on the survey</strong> to retire a question. Earlier answers stay in exports.</li>
            <li>Do not add questions that ask for medical records, diagnoses, or financial account details.</li>
        </ol></section>
    <section class="admin-panel"><div class="admin-panel-head"><h2>Promote the survey</h2></div>
        <ol>
            <li>Open <strong>Links &amp; QR codes</strong>.</li>
            <li>Create a campaign link for each flyer, event, or partner.</li>
            <li>Copy the link or download the QR code as PNG or SVG.</li>
        </ol></section>
    <section class="admin-panel"><div class="admin-panel-head"><h2>Follow up</h2></div>
        <ol>
            <li>Open <strong>Follow-ups</strong>. Only respondents who consented and left an email or phone appear.</li>
            <li>Open a response to assign an owner, due date, and status.</li>
            <li>Investor responses are nonbinding expressions of interest, not commitments.</li>
        </ol></section>
    <section class="admin-panel"><div class="admin-panel-head"><h2>Privacy requests</h2></div>
        <ol>
            <li>Find the response by its response ID in <strong>Responses</strong>.</li>
            <li>Use <strong>Correct details</strong>, <strong>Withdraw consent</strong>, or <strong>Delete response</strong>.</li>
            <li>Mark test or duplicate entries as excluded so they stay out of reports.</li>
            <li>Review responses 12 months after submission. Every access and export is recorded in the <strong>Audit log</strong>.</li>
        </ol></section>
</div>
<section class="admin-panel survey-admin-top">
    <div class="admin-panel-head"><h2>Field mapping</h2></div>
    @foreach ($surveys as $s)
        <details class="survey-results">
            <summary>{{ $s->audience }} export columns</summary>
            <div class="admin-table-wrap"><table class="admin-table">
                <thead><tr><th scope="col">Column</th><th scope="col">Question</th><th scope="col">Type</th></tr></thead>
                <tbody>
                    @foreach ($s->exportColumns() as $c)
                        @php($q = $s->question($c))
                        <tr><td><code>{{ $c }}</code></td><td>{{ $q['label'] ?? match ($c) { 'response_id' => 'Unique response ID', 'submitted_at' => 'Submission time (Pacific)', 'survey_version' => 'Questionnaire version', 'consent' => 'May Xander Care contact you?', default => ucfirst($c) } }}</td><td>{{ $q ? App\Models\Survey::TYPES[$q['type']] : 'System / contact' }}</td></tr>
                    @endforeach
                </tbody>
            </table></div>
        </details>
    @endforeach
</section>
@endsection
