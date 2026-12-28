<?php

namespace App\Http\Controllers\Admin;

use App\Models\Customer;
use App\Models\EmailMessage;
use App\Models\Inquiry;
use App\Models\Worker;
use App\Support\CustomerMailer;
use App\Support\Mailbox;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class AdminEmailController
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:120',
            'status' => ['nullable', Rule::in(['sent', 'failed'])],
            'kind' => ['nullable', Rule::in(array_keys(EmailMessage::KINDS))],
        ]);
        $to = $request->query('to');
        $subject = $request->query('subject');

        return view('admin.email.index', [
            'smtp' => Arr::only(config('mail.mailers.smtp'), ['host', 'port', 'username', 'scheme']),
            'hasPassword' => filled(config('mail.mailers.smtp.password')),
            'incoming' => config('mail.incoming'),
            'from' => config('mail.from'),
            'enabled' => CustomerMailer::enabled(),
            'filters' => $filters,
            'messages' => EmailMessage::query()->with(['inquiry', 'user'])
                ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
                ->when($filters['kind'] ?? null, fn ($q, $kind) => $q->where('kind', $kind))
                ->when($filters['search'] ?? null, fn ($q, $search) => $q->where(fn ($w) => $w->where('recipient', 'like', "%{$search}%")->orWhere('subject', 'like', "%{$search}%")))
                ->latest('id')->paginate(15)->withQueryString(),
            'sentCount' => EmailMessage::query()->where('status', 'sent')->count(),
            'failedCount' => EmailMessage::query()->where('status', 'failed')->count(),
            'to' => is_string($to) && filter_var($to, FILTER_VALIDATE_EMAIL) ? $to : '',
            'subject' => is_string($subject) ? mb_substr($subject, 0, 150) : '',
        ]);
    }

    public function send(Request $request, CustomerMailer $mailer): RedirectResponse
    {
        $data = $request->validate([
            'recipient' => 'required|email:rfc|max:254',
            'subject' => 'required|string|max:150',
            'body' => 'required|string|min:2|max:5000',
        ]);

        if (! CustomerMailer::enabled()) {
            return back()->withInput()->withErrors(['email' => 'Email sending is not configured.']);
        }

        $inquiry = Inquiry::query()->whereRaw('lower(email) = ?', [strtolower($data['recipient'])])->latest('id')->first();
        $email = strtolower($data['recipient']);
        $name = Customer::query()->where('email', $email)->value('name') ?? Worker::query()->where('email', $email)->value('name');
        $message = $mailer->send($data['recipient'], $data['subject'], $data['body'], $inquiry, $request->user(), 'message', $name);

        return $message->sent()
            ? redirect()->route('admin.email')->with('status', 'Email sent to '.$message->recipient.'.')
            : back()->withInput()->withErrors(['email' => 'The email could not be sent. Check the mail connection and try again.']);
    }

    public function reply(Request $request, Inquiry $inquiry, CustomerMailer $mailer): RedirectResponse
    {
        $data = $request->validate([
            'subject' => 'required|string|max:150',
            'body' => 'required|string|min:2|max:5000',
        ]);

        if (! CustomerMailer::enabled()) {
            return back()->withInput()->withErrors(['email' => 'Email sending is not configured.']);
        }

        $message = $mailer->send($inquiry->email, $data['subject'], $data['body'], $inquiry, $request->user(), 'reply');
        if (! $message->sent()) {
            return back()->withInput()->withErrors(['email' => 'The reply could not be sent. Check the mail connection and try again.']);
        }

        if ($inquiry->status === 'new') {
            $inquiry->update(['status' => 'in_progress']);
        }

        return redirect()->route('admin.inquiry', $inquiry)->with('status', 'Reply sent to '.$inquiry->email.'.');
    }

    public function test(Request $request, CustomerMailer $mailer): RedirectResponse
    {
        $mailbox = Mailbox::configured();
        $results = [];
        $checks = [
            'SMTP' => fn () => $mailer->checkSmtp(),
            'IMAP' => fn () => $mailbox->checkImap(),
            'POP3' => fn () => $mailbox->checkPop3(),
        ];
        foreach ($checks as $name => $check) {
            try {
                $check();
                $results[$name] = true;
            } catch (Throwable) {
                $results[$name] = false;
            }
        }

        $summary = collect($results)->map(fn (bool $ok, string $name): string => $name.($ok ? ' connected' : ' failed'))->implode(' · ');

        if (! $results['SMTP']) {
            return back()->withErrors(['email' => $summary.'.']);
        }

        $message = $mailer->send(CustomerMailer::address(), 'Xander Care email test', 'This is a test email sent from the Xander Care admin dashboard.', null, $request->user(), 'test');

        if (! $message->sent() || in_array(false, $results, true)) {
            return back()->withErrors(['email' => $summary.'. '.($message->sent() ? 'A test email was sent.' : 'The test email could not be sent.')]);
        }

        return back()->with('status', $summary.'. A test email was sent to '.$message->recipient.'.');
    }

    public function inbox(): View
    {
        Cache::forget('mailbox.summary');
        try {
            $inbox = Mailbox::configured()->inbox();
            $error = null;
        } catch (Throwable) {
            $inbox = ['total' => 0, 'unread' => 0, 'messages' => []];
            $error = 'The mailbox could not be reached. Try again in a moment.';
        }

        return view('admin.email.inbox', compact('inbox', 'error'));
    }

    public function message(int $uid): View|RedirectResponse
    {
        try {
            $message = Mailbox::configured()->message($uid);
        } catch (Throwable) {
            return redirect()->route('admin.email')->withErrors(['email' => 'The mailbox could not be reached. Try again in a moment.']);
        }
        abort_unless($message, 404);

        $inquiry = $message['reply_to']
            ? Inquiry::query()->whereRaw('lower(email) = ?', [strtolower($message['reply_to'])])->latest('id')->first()
            : null;

        $address = strtolower((string) $message['reply_to']);
        $customer = $address ? Customer::query()->where('email', $address)->first() : null;
        $worker = $address ? Worker::query()->where('email', $address)->first() : null;

        return view('admin.email.message', compact('message', 'inquiry', 'customer', 'worker'));
    }

    public function summary(): JsonResponse
    {
        $summary = Cache::remember('mailbox.summary', now()->addMinutes(5), function (): array {
            try {
                $inbox = Mailbox::configured()->inbox(5);
            } catch (Throwable) {
                return ['ok' => false];
            }

            return [
                'ok' => true,
                'total' => $inbox['total'],
                'unread' => $inbox['unread'],
                'messages' => array_map(fn (array $m): array => [
                    'url' => route('admin.email.message', $m['uid']),
                    'from' => $m['from'],
                    'subject' => $m['subject'],
                    'date' => $m['date']?->diffForHumans() ?? '',
                    'seen' => $m['seen'],
                ], $inbox['messages']),
            ];
        });

        return response()->json($summary);
    }
}
