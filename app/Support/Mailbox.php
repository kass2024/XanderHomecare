<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * Minimal read-only IMAP and POP3 client over SSL/TLS.
 */
class Mailbox
{
    /** @var resource|null */
    private $socket = null;

    private int $tag = 0;

    public function __construct(
        private readonly string $username = '',
        private readonly string $password = '',
    ) {}

    public static function configured(): self
    {
        return new self(
            (string) config('mail.mailers.smtp.username'),
            (string) config('mail.mailers.smtp.password'),
        );
    }

    /**
     * @return array{total: int, unread: int, messages: list<array<string, mixed>>}
     */
    public function inbox(int $limit = 20): array
    {
        return $this->imap(function () use ($limit): array {
            $total = $this->examine();
            $unseen = $this->command('SEARCH UNSEEN');
            $unread = preg_match('/^\* SEARCH([^\r\n]*)/m', $unseen, $m) && trim($m[1]) !== ''
                ? count(preg_split('/\s+/', trim($m[1])))
                : 0;

            $messages = [];
            if ($total > 0) {
                $start = max(1, $total - $limit + 1);
                $raw = $this->command("FETCH {$start}:{$total} (UID FLAGS BODY.PEEK[HEADER.FIELDS (FROM SUBJECT DATE)])");
                foreach ($this->fetchItems($raw) as $item) {
                    $headers = $this->headers($item['literal']);
                    $from = $this->decodeHeader($headers['from'] ?? '');
                    $messages[] = [
                        'uid' => $item['uid'],
                        'seen' => str_contains($item['flags'], '\\Seen'),
                        'from' => $from,
                        'from_email' => $this->address($from),
                        'subject' => $this->decodeHeader($headers['subject'] ?? '') ?: '(No subject)',
                        'date' => $this->date($headers['date'] ?? ''),
                    ];
                }
                usort($messages, fn (array $a, array $b): int => $b['uid'] <=> $a['uid']);
            }

            return ['total' => $total, 'unread' => $unread, 'messages' => $messages];
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    public function message(int $uid): ?array
    {
        return $this->imap(function () use ($uid): ?array {
            $this->examine();
            $raw = $this->command("UID FETCH {$uid} (UID FLAGS BODY.PEEK[]<0.524288>)");
            $item = $this->fetchItems($raw)[0] ?? null;
            if (! $item) {
                return null;
            }

            [$head, $body] = $this->split($item['literal']);
            $headers = $this->headers($head);
            $from = $this->decodeHeader($headers['from'] ?? '');

            return [
                'uid' => $uid,
                'from' => $from,
                'from_email' => $this->address($from),
                'reply_to' => $this->address($this->decodeHeader($headers['reply-to'] ?? '')) ?? $this->address($from),
                'to' => $this->decodeHeader($headers['to'] ?? ''),
                'subject' => $this->decodeHeader($headers['subject'] ?? '') ?: '(No subject)',
                'date' => $this->date($headers['date'] ?? ''),
                'body' => trim($this->text($headers, $body)),
            ];
        });
    }

    public function checkImap(): int
    {
        return $this->imap(fn (): int => $this->examine());
    }

    public function checkPop3(): int
    {
        $this->connect('pop3');
        try {
            $this->pop3Reply();
            $this->write('USER '.$this->username);
            $this->pop3Reply();
            $this->write('PASS '.$this->password);
            $this->pop3Reply();
            $this->write('STAT');
            $stat = $this->pop3Reply();
            $this->write('QUIT');

            return (int) (explode(' ', $stat)[1] ?? 0);
        } finally {
            $this->close();
        }
    }

    private function imap(callable $callback): mixed
    {
        $this->connect('imap');
        try {
            if (! str_starts_with($this->line(), '* OK')) {
                throw new RuntimeException('Unexpected IMAP greeting.');
            }
            $this->command('LOGIN '.$this->quote($this->username).' '.$this->quote($this->password));
            $result = $callback();
            $this->write('Z LOGOUT'."\r\n");

            return $result;
        } finally {
            $this->close();
        }
    }

    private function examine(): int
    {
        $raw = $this->command('EXAMINE INBOX');

        return preg_match('/^\* (\d+) EXISTS/m', $raw, $m) ? (int) $m[1] : 0;
    }

    private function connect(string $protocol): void
    {
        if ($this->username === '' || $this->password === '') {
            throw new RuntimeException('Mailbox credentials are not configured.');
        }

        $host = config("mail.incoming.{$protocol}.host");
        $port = config("mail.incoming.{$protocol}.port");
        $context = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true]]);
        $socket = @stream_socket_client("ssl://{$host}:{$port}", $code, $error, 10, STREAM_CLIENT_CONNECT, $context);
        if (! $socket) {
            throw new RuntimeException(strtoupper($protocol).' connection failed.');
        }
        stream_set_timeout($socket, 15);
        $this->socket = $socket;
    }

    private function close(): void
    {
        if ($this->socket) {
            fclose($this->socket);
            $this->socket = null;
        }
    }

    private function write(string $data): void
    {
        if (! str_ends_with($data, "\r\n")) {
            $data .= "\r\n";
        }
        if (@fwrite($this->socket, $data) === false) {
            throw new RuntimeException('Mailbox write failed.');
        }
    }

    private function line(): string
    {
        $line = fgets($this->socket);
        if ($line === false) {
            throw new RuntimeException('Mailbox connection closed.');
        }

        return $line;
    }

    private function pop3Reply(): string
    {
        $line = trim($this->line());
        if (! str_starts_with($line, '+OK')) {
            throw new RuntimeException('POP3 request was rejected.');
        }

        return $line;
    }

    private function quote(string $value): string
    {
        if (preg_match('/[\r\n\0]/', $value)) {
            throw new RuntimeException('Invalid mailbox credential.');
        }

        return '"'.addcslashes($value, '"\\').'"';
    }

    private function command(string $command): string
    {
        $tag = 'A'.(++$this->tag);
        $this->write($tag.' '.$command);
        $buffer = '';
        while (true) {
            $line = $this->line();
            if (str_starts_with($line, $tag.' ')) {
                if (! str_starts_with($line, $tag.' OK')) {
                    throw new RuntimeException('IMAP '.strtok($command, ' ').' failed.');
                }

                return $buffer;
            }
            $buffer .= $line;
            if (preg_match('/\{(\d+)\}\r\n$/', $line, $m)) {
                $remaining = (int) $m[1];
                if ($remaining > 2_000_000) {
                    throw new RuntimeException('IMAP response too large.');
                }
                while ($remaining > 0) {
                    $chunk = fread($this->socket, min(8192, $remaining));
                    if ($chunk === false || $chunk === '') {
                        throw new RuntimeException('Mailbox connection closed.');
                    }
                    $buffer .= $chunk;
                    $remaining -= strlen($chunk);
                }
            }
        }
    }

    /**
     * @return list<array{uid: int, flags: string, literal: string}>
     */
    private function fetchItems(string $raw): array
    {
        $items = [];
        $offset = 0;
        while (preg_match('/^\* \d+ FETCH \(([^\r\n]*)\{(\d+)\}\r\n/m', $raw, $m, PREG_OFFSET_CAPTURE, $offset)) {
            $start = $m[0][1] + strlen($m[0][0]);
            $length = (int) $m[2][0];
            $literal = substr($raw, $start, $length);
            $end = strpos($raw, "\r\n", $start + $length);
            $end = $end === false ? strlen($raw) : $end;
            $meta = $m[1][0].' '.substr($raw, $start + $length, $end - ($start + $length));
            $offset = $end;

            if (! preg_match('/UID (\d+)/', $meta, $uid)) {
                continue;
            }
            preg_match('/FLAGS \(([^)]*)\)/', $meta, $flags);
            $items[] = ['uid' => (int) $uid[1], 'flags' => $flags[1] ?? '', 'literal' => $literal];
        }

        return $items;
    }

    private function split(string $part): array
    {
        $pieces = preg_split('/\r?\n\r?\n/', $part, 2);

        return [$pieces[0], $pieces[1] ?? ''];
    }

    private function headers(string $head): array
    {
        $head = preg_replace('/\r?\n[ \t]+/', ' ', $head);
        $headers = [];
        foreach (preg_split('/\r?\n/', $head) as $line) {
            if (str_contains($line, ':')) {
                [$name, $value] = explode(':', $line, 2);
                $headers[strtolower(trim($name))] ??= trim($value);
            }
        }

        return $headers;
    }

    private function decodeHeader(string $value): string
    {
        $decoded = @iconv_mime_decode($value, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');

        return $this->utf8($decoded === false ? $value : $decoded, 'UTF-8');
    }

    private function utf8(string $value, string $charset): string
    {
        if (strcasecmp($charset, 'UTF-8') !== 0) {
            $converted = @iconv($charset, 'UTF-8//IGNORE', $value);
            $value = $converted === false ? $value : $converted;
        }

        return mb_scrub($value, 'UTF-8');
    }

    private function address(string $from): ?string
    {
        if (preg_match('/<([^<>\s]+@[^<>\s]+)>/', $from, $m)) {
            $from = $m[1];
        }
        $from = trim($from);

        return filter_var($from, FILTER_VALIDATE_EMAIL) ? $from : null;
    }

    private function date(string $value): ?Carbon
    {
        try {
            return $value === '' ? null : Carbon::parse(preg_replace('/\s*\([^)]*\)\s*$/', '', $value));
        } catch (\Throwable) {
            return null;
        }
    }

    private function text(array $headers, string $body, int $depth = 0): string
    {
        $type = $headers['content-type'] ?? 'text/plain';
        $mime = strtolower(trim(explode(';', $type)[0]));

        if (str_starts_with($mime, 'multipart/') && $depth < 6) {
            if (! preg_match('/boundary\s*=\s*(?:"([^"]+)"|([^;\s]+))/i', $type, $m)) {
                return '';
            }
            $boundary = ($m[1] ?? '') !== '' ? $m[1] : $m[2];
            $parts = explode('--'.$boundary, $body);
            array_shift($parts);
            $fallback = '';
            foreach ($parts as $part) {
                if (str_starts_with($part, '--')) {
                    break;
                }
                [$head, $content] = $this->split(ltrim($part, "\r\n"));
                $partHeaders = $this->headers($head);
                if (str_starts_with(strtolower($partHeaders['content-disposition'] ?? ''), 'attachment')) {
                    continue;
                }
                $text = $this->text($partHeaders, $content, $depth + 1);
                if ($text === '') {
                    continue;
                }
                if (str_starts_with(strtolower($partHeaders['content-type'] ?? 'text/plain'), 'text/plain')) {
                    return $text;
                }
                $fallback = $fallback !== '' ? $fallback : $text;
            }

            return $fallback;
        }

        if (! in_array($mime, ['text/plain', 'text/html'], true)) {
            return '';
        }

        $encoding = strtolower($headers['content-transfer-encoding'] ?? '');
        $body = match ($encoding) {
            'base64' => (string) base64_decode($body),
            'quoted-printable' => quoted_printable_decode($body),
            default => $body,
        };
        $charset = preg_match('/charset\s*=\s*"?([^";\s]+)/i', $type, $m) ? $m[1] : 'UTF-8';
        $body = $this->utf8($body, $charset);

        if ($mime === 'text/html') {
            $body = preg_replace('#<(script|style|head)\b[^>]*>.*?</\1>#is', '', $body);
            $body = preg_replace('#<br\s*/?>|</(p|div|tr|h[1-6]|li)>#i', "\n", $body);
            $body = html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $body = preg_replace("/[ \t]+/", ' ', $body);
            $body = preg_replace("/\n\s*\n\s*\n+/", "\n\n", $body);
        }

        return trim($body);
    }
}
