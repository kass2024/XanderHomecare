@props(['message'])
<span class="inquiry-status {{ $message->sent() ? 'status-resolved' : 'status-failed' }}">{{ $message->sent() ? 'Sent' : 'Failed' }}</span>
