import Alpine from '@alpinejs/csp';
import './site-navigation';
import './hero-video';
import './homepage';
import './survey';

Alpine.data('inquiryForm', () => ({
    length: 0,
    sending: false,
    init() {
        this.countMessage();
    },
    countMessage() {
        this.length = this.$refs.message.value.length;
    },
    submit() {
        this.sending = true;
    },
    resetSubmit() {
        this.sending = false;
    },
}));

Alpine.data('adminShell', () => ({
    navOpen: false,
    toggleNav() {
        this.navOpen = ! this.navOpen;
    },
    closeNav() {
        this.navOpen = false;
    },
}));

Alpine.data('passwordToggle', () => ({
    visible: false,
    toggle() {
        this.visible = ! this.visible;
        this.$refs.input.type = this.visible ? 'text' : 'password';
    },
    buttonLabel() {
        return this.visible ? 'Hide' : 'Show';
    },
}));

const mailbox = document.querySelector('[data-mailbox-summary]');
if (mailbox) {
    const unread = document.querySelector('[data-mailbox-unread]');
    const total = document.querySelector('[data-mailbox-total]');
    const note = (text) => {
        const p = document.createElement('p');
        p.className = 'admin-empty';
        p.textContent = text;
        mailbox.replaceChildren(p);
    };
    fetch(mailbox.dataset.mailboxSummary, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        .then((response) => response.json())
        .then((data) => {
            if (! data.ok) throw new Error('unavailable');
            unread.textContent = data.unread;
            total.textContent = `${data.total} messages in inbox`;
            if (! data.messages.length) return note('The inbox is empty.');
            mailbox.replaceChildren(...data.messages.map((message) => {
                const row = document.createElement('div');
                row.className = 'admin-attention-row';
                const copy = document.createElement('div');
                const link = document.createElement('a');
                link.className = 'text-link';
                link.href = message.url;
                link.textContent = message.subject;
                const meta = document.createElement('small');
                meta.textContent = [message.from, message.date].filter(Boolean).join(' · ');
                copy.append(link, meta);
                row.append(copy);
                if (! message.seen) {
                    const badge = document.createElement('span');
                    badge.className = 'inquiry-status status-new';
                    badge.textContent = 'Unread';
                    row.append(badge);
                }
                return row;
            }));
        })
        .catch(() => {
            total.textContent = 'Mailbox unavailable';
            note('The mailbox could not be reached right now.');
        });
}

window.Alpine = Alpine;
Alpine.start();
