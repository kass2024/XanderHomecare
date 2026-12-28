const form = document.querySelector('[data-survey-form]');

if (form) {
    const steps = [...form.querySelectorAll('[data-survey-step]')];
    const progress = form.querySelector('[data-survey-progress]');
    const progressText = form.querySelector('[data-survey-progress-text]');
    const bar = progress.querySelector('progress');
    const prev = form.querySelector('[data-survey-prev]');
    const next = form.querySelector('[data-survey-next]');
    const submit = form.querySelector('[data-survey-submit]');
    const contact = form.querySelector('[data-survey-contact]');
    let current = 0;

    const show = (index, focus = true) => {
        current = index;
        steps.forEach((step, i) => { step.hidden = i !== index; });
        prev.hidden = index === 0;
        next.hidden = index === steps.length - 1;
        submit.hidden = index !== steps.length - 1;
        bar.value = index + 1;
        progressText.textContent = `Step ${index + 1} of ${steps.length}: ${steps[index].dataset.surveyStep}`;
        if (focus) {
            form.closest('.survey-panel').scrollIntoView({ block: 'start' });
            steps[index].querySelector('h2').focus({ preventScroll: true });
        }
    };

    const valid = (step) => {
        for (const group of step.querySelectorAll('[data-multi][data-required]')) {
            const boxes = [...group.querySelectorAll('input')];
            boxes[0].setCustomValidity(boxes.some((b) => b.checked) ? '' : 'Please choose at least one option.');
        }
        const invalid = [...step.querySelectorAll('input, textarea')].find((el) => ! el.disabled && ! el.checkValidity());
        if (invalid) {
            invalid.reportValidity();
            return false;
        }
        return true;
    };

    const syncContact = () => {
        const yes = form.querySelector('[name="consent"]:checked')?.value === 'Yes';
        contact.hidden = ! yes;
        contact.querySelectorAll('input').forEach((input) => {
            input.disabled = ! yes;
            if (! yes) input.value = '';
        });
    };

    const clears = [...form.querySelectorAll('[data-survey-clear]')];
    const syncClear = (button) => { button.hidden = ! button.closest('fieldset').querySelector('input:checked'); };
    clears.forEach((button) => {
        syncClear(button);
        button.addEventListener('click', () => {
            const group = button.closest('fieldset');
            group.querySelectorAll('input').forEach((input) => { input.checked = false; });
            syncClear(button);
            group.querySelector('input').focus();
        });
    });

    form.addEventListener('change', (event) => {
        const input = event.target;
        if (input.name === 'consent') syncContact();
        const group = input.closest('fieldset');
        if (! group) return;
        const clear = group.querySelector('[data-survey-clear]');
        if (clear) syncClear(clear);
        if (group.hasAttribute('data-multi') && input.checked) {
            group.querySelectorAll('input').forEach((other) => {
                if (other !== input && (input.hasAttribute('data-exclusive') || other.hasAttribute('data-exclusive'))) other.checked = false;
            });
        }
        if (group.hasAttribute('data-multi')) group.querySelector('input').setCustomValidity('');
    });

    next.addEventListener('click', () => { if (valid(steps[current])) show(current + 1); });
    prev.addEventListener('click', () => show(current - 1));

    form.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && event.target.tagName === 'INPUT' && current < steps.length - 1) {
            event.preventDefault();
            next.click();
        }
    });

    form.addEventListener('submit', (event) => {
        const bad = steps.findIndex((step) => [...step.querySelectorAll('input, textarea')].some((el) => ! el.disabled && ! el.checkValidity())
            || [...step.querySelectorAll('[data-multi][data-required]')].some((g) => ! g.querySelector('input:checked')));
        if (bad !== -1) {
            event.preventDefault();
            show(bad, false);
            valid(steps[bad]);
            return;
        }
        submit.disabled = true;
        submit.textContent = 'Submitting…';
    });
    window.addEventListener('pageshow', () => {
        submit.disabled = false;
        submit.textContent = 'Submit Survey';
    });

    form.noValidate = true;
    progress.hidden = false;
    syncContact();

    const firstError = form.querySelector('.field-error');
    const errorStep = firstError ? steps.indexOf(firstError.closest('[data-survey-step]')) : -1;
    show(Math.max(errorStep, 0), false);

    document.querySelectorAll('[data-survey-jump]').forEach((link) => {
        link.addEventListener('click', (event) => {
            const target = document.querySelector(link.getAttribute('href'));
            const step = target?.closest('[data-survey-step]');
            if (! step) return;
            event.preventDefault();
            show(steps.indexOf(step), false);
            target.scrollIntoView({ block: 'center' });
            target.querySelector('input, textarea')?.focus({ preventScroll: true });
        });
    });
    const errorBox = document.querySelector('[data-survey-errors]');
    if (errorBox) window.addEventListener('load', () => setTimeout(() => errorBox.focus(), 50));
}

document.querySelectorAll('[data-copy]').forEach((button) => {
    button.hidden = false;
    button.addEventListener('click', async () => {
        const input = document.getElementById(button.dataset.copy);
        try {
            await navigator.clipboard.writeText(input.value);
        } catch {
            input.select();
            document.execCommand('copy');
        }
        button.textContent = 'Copied';
        setTimeout(() => { button.textContent = 'Copy link'; }, 1800);
    });
});

document.querySelectorAll('[data-print]').forEach((button) => {
    button.hidden = false;
    button.addEventListener('click', () => window.print());
});

const typeSelect = document.querySelector('[data-question-type]');
if (typeSelect) {
    const options = document.querySelector('[data-question-options]');
    const sync = () => { options.hidden = ! ['single', 'multi'].includes(typeSelect.value); };
    typeSelect.addEventListener('change', sync);
    sync();
}
