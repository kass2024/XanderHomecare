document.querySelectorAll('[data-smart-nav]').forEach((nav) => {
    const groups = Array.from(nav.querySelectorAll('[data-nav-group]'));
    const mobile = nav.closest('[data-mobile-menu]');

    for (const group of groups) {
        group.addEventListener('toggle', () => {
            if (group.open) {
                for (const sibling of groups) {
                    if (sibling !== group) sibling.open = false;
                }
            }
        });
    }

    const container = mobile ?? nav;
    document.addEventListener('pointerdown', ({ target }) => {
        if (container.contains(target)) return;
        if (mobile) mobile.open = false;
        for (const group of groups) group.open = false;
    });

    container.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        const current = event.target.closest('[data-nav-group][open]') ?? groups.find((group) => group.open);
        if (current) {
            current.open = false;
            current.querySelector('summary').focus();
        } else if (mobile?.open) {
            mobile.open = false;
            mobile.querySelector('summary').focus();
        }
    });

    container.addEventListener('focusout', ({ relatedTarget }) => {
        if (relatedTarget && !container.contains(relatedTarget)) {
            for (const group of groups) group.open = false;
            if (mobile) mobile.open = false;
        }
    });

    nav.addEventListener('click', ({ target }) => {
        if (!target.closest('a')) return;
        for (const group of groups) group.open = false;
        if (mobile) mobile.open = false;
    });
});
