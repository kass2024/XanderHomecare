<?php

namespace App\Support;

use App\Models\EmailMessage;
use App\Models\Inquiry;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Single entry point for every email the website sends.
 */
class CustomerMailer
{
    public static function enabled(): bool
    {
        if (! config('care.notify_by_email')) {
            return false;
        }

        return config('mail.default') !== 'smtp' || filled(config('mail.mailers.smtp.password'));
    }

    public static function address(): string
    {
        return (string) config('mail.from.address');
    }

    public function inquiryReceived(Inquiry $inquiry): bool
    {
        if (! self::enabled()) {
            return false;
        }

        $site = app(SiteSetting::class);
        $this->deliver(
            'notification',
            self::address(),
            'Xander Care website inquiry #'.$inquiry->id,
            'mail.inquiry',
            ['inquiry' => $inquiry, 'site' => $site],
            $inquiry->email,
            $inquiry,
        );

        $recentConfirmation = EmailMessage::query()
            ->where('kind', 'confirmation')
            ->where('recipient', strtolower($inquiry->email))
            ->where('status', 'sent')
            ->where('created_at', '>=', now()->subHour())
            ->exists();

        if ($recentConfirmation || strcasecmp($inquiry->email, self::address()) === 0) {
            return false;
        }

        $body = 'Thank you for contacting Xander Care. We have received your message and a member of our team will follow up with you soon.'
            ."\n\nIf you would like to add anything, simply reply to this email.";

        return $this->deliver(
            'confirmation',
            $inquiry->email,
            'We received your message – Xander Care',
            'mail.customer',
            ['greeting' => 'Hello,', 'body' => $body, 'site' => $site],
            self::address(),
            $inquiry,
            null,
            $body,
        )->sent();
    }

    public function send(string $recipient, string $subject, string $body, ?Inquiry $inquiry = null, ?User $user = null, string $kind = 'message', ?string $name = null): EmailMessage
    {
        $name ??= $inquiry?->name;

        return $this->deliver(
            $kind,
            $recipient,
            $subject,
            'mail.customer',
            [
                'greeting' => $name ? 'Hello '.$name.',' : 'Hello,',
                'body' => $body,
                'site' => app(SiteSetting::class),
            ],
            self::address(),
            $inquiry,
            $user,
            $body,
        );
    }

    public function passwordReset(User $user, string $url): EmailMessage
    {
        return $this->deliver(
            'security',
            $user->email,
            'Reset your Xander Care admin password',
            'mail.customer',
            [
                'greeting' => 'Hello,',
                'body' => "Use this link within 60 minutes to choose a new administrator password:\n\n{$url}\n\nIf you did not request this, you can ignore this email.",
                'site' => app(SiteSetting::class),
            ],
            self::address(),
            null,
            $user,
        );
    }

    public function checkSmtp(): void
    {
        $transport = Mail::mailer('smtp')->getSymfonyTransport();
        $transport->start();
        $transport->stop();
    }

    private function deliver(string $kind, string $recipient, string $subject, string $view, array $data, string $replyTo, ?Inquiry $inquiry = null, ?User $user = null, ?string $body = null): EmailMessage
    {
        $subject = Str::limit(trim(preg_replace('/[\r\n]+/', ' ', $subject)), 190);
        $status = 'sent';

        try {
            Mail::send(['html' => $view, 'text' => $view.'-text'], $data, function (Message $message) use ($recipient, $replyTo, $subject): void {
                $message->from(self::address(), config('mail.from.name'))
                    ->to($recipient)
                    ->replyTo($replyTo)
                    ->subject($subject);
            });
        } catch (Throwable $failure) {
            $status = 'failed';
            logger()->warning('Email delivery failed.', [
                'kind' => $kind,
                'inquiry_id' => $inquiry?->id,
                'error' => class_basename($failure),
            ]);
        }

        return EmailMessage::create([
            'inquiry_id' => $inquiry?->id,
            'user_id' => $user?->id,
            'kind' => $kind,
            'recipient' => strtolower($recipient),
            'subject' => $subject,
            'body' => $body,
            'status' => $status,
        ]);
    }
}
