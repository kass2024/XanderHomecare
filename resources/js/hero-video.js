const hero = document.querySelector('[data-home-video]');

if (hero) {
    const players = Array.from(hero.querySelectorAll('[data-hero-player]'), (video) => ({ video, scene: -1 }));
    const poster = hero.querySelector('[data-hero-poster]');
    const defaultPoster = poster.src;
    const controls = hero.querySelector('[data-scene-controls]');
    const toggle = controls.querySelector('[data-video-toggle]');
    const title = controls.querySelector('[data-scene-title]');
    const label = toggle.querySelector('[data-video-label]');
    const scenes = Array.from(hero.querySelector('[data-home-scenes]').content.children, (scene) => scene.dataset);
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const desktop = window.matchMedia('(min-width: 861px)');
    const failed = new Set();
    const bounds = hero.getBoundingClientRect();
    let visible = bounds.top < window.innerHeight && bounds.bottom > 0;
    let preference;
    let index = 0;
    let active;
    let requested = players[0];

    function shouldPlay() {
        const automatic = desktop.matches && !motion.matches && !navigator.connection?.saveData && !hero.hasAttribute('data-preview');
        return (preference ?? automatic) && visible && !document.hidden && failed.size < scenes.length;
    }

    function reflectPlayback() {
        const playing = !requested.video.paused;
        toggle.dataset.playing = String(playing);
        label.textContent = playing ? 'Pause video' : 'Play video';
    }

    function load(player, scene) {
        if (player.scene !== scene) {
            player.scene = scene;
            player.video.preload = 'auto';
            player.video.src = scenes[scene].src;
        }
    }

    function sync() {
        if (shouldPlay()) {
            load(requested, index);
            if (requested.video.paused) {
                requested.video.play().catch(reflectPlayback);
            }
        } else {
            players.forEach(({ video }) => video.pause());
        }
        reflectPlayback();
    }

    function nearbyScene(direction) {
        for (let step = 1; step < scenes.length; step++) {
            const candidate = (index + direction * step + scenes.length) % scenes.length;
            if (!failed.has(candidate)) return candidate;
        }
        return index;
    }

    function standby() {
        return players.find((player) => player !== active);
    }

    function prepareNext() {
        const next = nearbyScene(1);
        const spare = standby();
        if (spare && next !== index && !navigator.connection?.saveData) {
            // Start buffering only after the visible clip is playing.
            load(spare, next);
        }
    }

    function choose(next) {
        if (next === index) return;
        index = next;
        if (requested !== active) requested.video.pause();
        requested = players.find((player) => player.scene === next) ?? standby() ?? players[0];
        if (title) title.textContent = scenes[index].title;
        if (!shouldPlay()) {
            poster.src = scenes[index].poster || defaultPoster;
            if (active) {
                active.video.removeAttribute('data-hero-active');
                active.video.currentTime = 0;
                active = undefined;
            }
        }
        sync();
    }

    function advance() {
        const next = nearbyScene(1);
        if (next !== index) {
            choose(next);
        } else if (shouldPlay() && requested.video.ended) {
            requested.video.currentTime = 0;
            sync();
        }
    }

    controls.hidden = false;
    controls.querySelector('[data-scene-prev]')?.addEventListener('click', () => choose(nearbyScene(-1)));
    controls.querySelector('[data-scene-next]')?.addEventListener('click', () => choose(nearbyScene(1)));
    toggle.addEventListener('click', () => {
        preference = requested.video.paused;
        sync();
    });

    for (const player of players) {
        const { video } = player;
        video.loop = scenes.length === 1;
        video.addEventListener('playing', () => {
            if (requested !== player || player.scene !== index || !shouldPlay()) return;
            // Keep the outgoing clip visible until the next clip is playing.
            if (active && active !== player) {
                active.video.pause();
                active.video.removeAttribute('data-hero-active');
                active.video.currentTime = 0;
            }
            active = player;
            video.setAttribute('data-hero-active', '');
            reflectPlayback();
            prepareNext();
        });
        video.addEventListener('pause', reflectPlayback);
        video.addEventListener('ended', () => {
            if (player === requested && player.scene === index) advance();
        });
        video.addEventListener('timeupdate', () => {
            const seconds = Number(scenes[index].seconds);
            if (player === requested && player.scene === index && !video.paused && seconds > 0 && video.currentTime >= seconds) {
                advance();
            }
        });
        video.addEventListener('error', () => {
            if (player.scene < 0) return;
            failed.add(player.scene);
            if (failed.size === scenes.length) {
                active?.video.removeAttribute('data-hero-active');
                controls.hidden = true;
            } else if (player === requested && player.scene === index) {
                advance();
            } else if (active === requested && shouldPlay()) {
                prepareNext();
            }
        });
    }

    const observer = new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        sync();
    });
    observer.observe(hero);
    document.addEventListener('visibilitychange', sync);
    motion.addEventListener('change', sync);
    desktop.addEventListener('change', sync);
}
