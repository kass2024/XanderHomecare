const motion = window.matchMedia('(prefers-reduced-motion: reduce)');

function rotateTrack(root, track, delay) {
    if (track.children.length < 2 || root.hasAttribute('data-preview')) return;

    let visible = false;
    let hovering = false;
    let dragging = false;
    let timer;

    function advance() {
        const end = track.scrollWidth - track.clientWidth;
        if (track.scrollLeft >= end - 3) {
            track.scrollTo({left: 0, behavior: 'instant'});
            return;
        }

        const left = track.scrollLeft;
        const origin = track.getBoundingClientRect().left;
        const next = Array.from(track.children, (item) => item.getBoundingClientRect().left - origin + left)
            .find((position) => position > left + 3);
        track.scrollTo({left: Math.min(next ?? end, end), behavior: 'smooth'});
    }

    function canAdvance() {
        return visible && !document.hidden && !motion.matches && !hovering && !dragging
            && !root.contains(document.activeElement) && track.scrollWidth > track.clientWidth + 3;
    }

    function schedule() {
        clearTimeout(timer);
        if (!canAdvance()) return;

        timer = setTimeout(() => {
            if (canAdvance()) advance();
            schedule();
        }, delay);
    }

    root.addEventListener('pointerenter', (event) => {
        hovering = event.pointerType === 'mouse';
        schedule();
    });
    root.addEventListener('pointerleave', () => {
        hovering = false;
        schedule();
    });
    root.addEventListener('pointerdown', () => {
        dragging = true;
        schedule();
    });
    for (const event of ['pointerup', 'pointercancel']) {
        window.addEventListener(event, () => {
            if (!dragging) return;
            dragging = false;
            schedule();
        });
    }
    root.addEventListener('focusin', schedule);
    root.addEventListener('focusout', () => queueMicrotask(schedule));
    document.addEventListener('visibilitychange', schedule);
    motion.addEventListener('change', schedule);
    new ResizeObserver(schedule).observe(track);
    new IntersectionObserver(([entry]) => {
        visible = entry.intersectionRatio >= .5;
        schedule();
    }, {threshold: .5}).observe(root);
}

const banners = document.querySelector('[data-home-banners]');
if (banners) rotateTrack(banners, banners.querySelector('[data-banner-track]'), 7500);

document.querySelectorAll('[data-service-picker]').forEach((picker) => {
    const count = picker.querySelector('[data-service-count]');
    const update = () => {
        const chosen = picker.querySelectorAll('input:checked').length;
        count.hidden = false;
        count.textContent = chosen ? ` · ${chosen} selected` : '';
    };
    picker.addEventListener('change', update);
    update();
});

const updates = document.querySelector('[data-home-updates]');
if (updates) rotateTrack(updates, updates.querySelector('[data-updates-track]'), 5600);
