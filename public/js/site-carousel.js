for (const carousel of document.querySelectorAll('[data-site-carousel]')) {
    const track = carousel.querySelector('[data-carousel-track]');
    const controls = carousel.querySelector('[data-carousel-controls]');
    if (!track || track.children.length < 2) continue;

    const slides = [...track.children];
    const previous = controls?.querySelector('[data-carousel-previous]');
    const next = controls?.querySelector('[data-carousel-next]');
    const dots = [...(controls?.querySelectorAll('[data-carousel-dot]') ?? [])];
    const counter = controls?.querySelector('[data-carousel-count]');
    const meter = controls?.querySelector('[data-carousel-meter]');
    const dial = controls?.querySelector('[data-carousel-dial]');
    const dialNumber = dial?.querySelector('[data-carousel-dial-number]');
    const timerDisplay = carousel.querySelector('[data-carousel-timer]');
    const timerNumber = timerDisplay?.querySelector('[data-carousel-remaining]');
    const timerDigit = timerDisplay?.querySelector('[data-carousel-timer-digit]');
    const formatNumber = counter || dial || timerDisplay ? new Intl.NumberFormat(document.documentElement.lang || undefined) : null;
    const autoplay = controls?.querySelector('[data-carousel-autoplay]');
    const loop = carousel.dataset.loop === '1';
    const interval = Number(carousel.dataset.interval) * 1000;
    const layered = !['slide', 'instant'].includes(carousel.dataset.effect);
    const automaticStep = carousel.dataset.direction === 'backward' ? -1 : 1;
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
    const device = carousel.dataset.carouselDevice;
    const mobileViewport = matchMedia('(max-width: 42rem)');
    const visibleDevice = () => !device || (device === 'mobile') === mobileViewport.matches;
    const edge = getComputedStyle(track).direction === 'rtl' ? 'right' : 'left';
    const startOf = (node) => node.getBoundingClientRect()[edge];
    let index = 0;
    let timeout;
    let frame;
    let deadline;
    let duration = interval;
    let remaining = duration;
    let displayedSeconds;
    let hoverPaused = carousel.dataset.pauseHover !== '0' && matchMedia('(hover: hover)').matches && carousel.matches(':hover');
    let playing = Boolean(autoplay) && !reducedMotion.matches;
    let offscreen = false;
    const setPlaying = (enabled) => {
        playing = enabled;
        autoplay?.setAttribute('aria-pressed', String(enabled));
        autoplay?.setAttribute('aria-label', enabled ? autoplay.dataset.pauseLabel : autoplay.dataset.playLabel);
    };
    const updateControls = () => {
        if (previous) previous.disabled = !loop && index === 0;
        if (next) next.disabled = !loop && index === slides.length - 1;
        dots.forEach((dot, position) => dot.setAttribute('aria-current', String(position === index)));
        if (counter) counter.textContent = `${formatNumber.format(index + 1)} / ${formatNumber.format(slides.length)}`;
        if (meter) meter.value = index + 1;
        if (dial) {
            dial.style.setProperty('--carousel-dial-progress', `${(index + 1) / slides.length * 100}%`);
            dial.setAttribute('aria-valuenow', String(index + 1));
            dialNumber.textContent = formatNumber.format(index + 1);
        }
    };
    const syncScroll = () => {
        if (!visibleDevice()) return;
        const start = startOf(track);
        index = slides.reduce((closest, slide, candidate) =>
            Math.abs(startOf(slide) - start) < Math.abs(startOf(slides[closest]) - start)
                ? candidate : closest, 0);
        updateControls();
    };
    const goTo = (position, immediate = false) => {
        const target = slides[position];
        if (!target) return;
        if (layered) {
            index = position;
            slides.forEach((slide, candidate) => {
                slide.toggleAttribute('data-carousel-active', candidate === index);
                slide.inert = candidate !== index;
            });
            updateControls();
            return;
        }
        track.scrollBy({
            left: startOf(target) - startOf(track),
            behavior: immediate || reducedMotion.matches || carousel.dataset.effect === 'instant' || Math.abs(position - index) > 1
                ? 'instant' : 'smooth',
        });
    };
    const move = (offset) => {
        const position = index + offset;
        goTo(loop ? (position + slides.length) % slides.length : position);
    };

    const atEnd = () => !slides[index + automaticStep];
    const paintTime = (time) => {
        if (!timerDisplay) return;
        timerDisplay.style.setProperty('--carousel-time-progress', String(1 - time / duration));
        const seconds = Math.ceil(time / 1000);
        const label = `${seconds}/${duration}`;
        if (label === displayedSeconds) return;
        displayedSeconds = label;
        const number = formatNumber.format(seconds);
        timerNumber.textContent = timerDisplay.dataset.timerUnit.replace(':count', number);
        if (timerDigit) {
            timerDigit.textContent = timerDisplay.dataset.carouselTimer === 'fraction_timer'
                ? `${number} / ${formatNumber.format(duration / 1000)}`
                : number;
        }
    };
    const animateTime = (now) => {
        paintTime(Math.max(0, deadline - now));
        if (deadline > now) frame = requestAnimationFrame(animateTime);
    };
    const stopClock = () => {
        if (deadline === undefined) return;
        remaining = Math.max(0, deadline - performance.now());
        deadline = undefined;
        clearTimeout(timeout);
        cancelAnimationFrame(frame);
        paintTime(remaining);
    };
    const syncClock = () => {
        const focusPaused = carousel.matches(':focus-within') && document.activeElement !== autoplay;
        if (!playing || document.hidden || !visibleDevice() || offscreen || hoverPaused || focusPaused) {
            stopClock();
            return;
        }
        if (deadline !== undefined) return;
        deadline = performance.now() + remaining;
        if (timerDisplay) frame = requestAnimationFrame(animateTime);
        timeout = setTimeout(() => {
            stopClock();
            if (!loop && atEnd()) {
                setPlaying(false);
                return;
            }
            move(automaticStep);
            resetClock();
        }, remaining);
    };
    const resetClock = () => {
        stopClock();
        duration = Number(slides[index].dataset.slideDuration) * 1000 || interval;
        remaining = duration;
        paintTime(remaining);
        syncClock();
    };
    previous?.addEventListener('click', () => { move(-1); resetClock(); });
    next?.addEventListener('click', () => { move(1); resetClock(); });
    dots.forEach((dot, position) => dot.addEventListener('click', () => { goTo(position); resetClock(); }));
    track.addEventListener('keydown', event => {
        if (event.target !== track || !['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
        event.preventDefault();
        move(event.key === (edge === 'right' ? 'ArrowLeft' : 'ArrowRight') ? 1 : -1);
        resetClock();
    });
    const start = carousel.dataset.carouselStart;
    const initial = start === 'random' ? Math.floor(Math.random() * slides.length)
        : start === 'last' || (start === 'auto' && playing && automaticStep < 0) ? slides.length - 1
            : Math.max(0, Math.min(slides.length - 1, (Number(start) || 1) - 1));
    if (layered) {
        goTo(initial);
        carousel.setAttribute('data-carousel-layered', '');
        if (carousel.dataset.carouselSwipe !== '0') {
            let touchStart;
            track.addEventListener('touchstart', event => {
                touchStart = event.touches.length === 1 ? event.touches[0] : null;
            }, { passive: true });
            track.addEventListener('touchend', event => {
                if (!touchStart) return;
                const touch = event.changedTouches[0];
                const x = touch.clientX - touchStart.clientX;
                const y = touch.clientY - touchStart.clientY;
                touchStart = null;
                if (Math.abs(x) < 45 || Math.abs(x) < Math.abs(y) * 1.3) return;
                if (event.cancelable) event.preventDefault();
                move(x * (edge === 'right' ? 1 : -1) > 0 ? 1 : -1);
                resetClock();
            });
        }
    } else {
        track.addEventListener('scroll', syncScroll, { passive: true });
        index = initial;
        if (visibleDevice()) {
            goTo(initial, true);
            syncScroll();
        } else {
            updateControls();
        }
    }
    mobileViewport.addEventListener('change', () => {
        if (device && visibleDevice() && !layered) goTo(index, true);
        syncClock();
    });
    if (autoplay) {
        setPlaying(playing);
        if (carousel.dataset.pauseOffscreen !== '0' && 'IntersectionObserver' in window) {
            offscreen = true;
            const observer = new IntersectionObserver(([entry]) => {
                offscreen = !entry.isIntersecting;
                syncClock();
            });
            observer.observe(track);
        }
        if (timerDisplay) {
            timerDisplay.hidden = false;
        }
        if (carousel.dataset.pauseHover !== '0') {
            carousel.addEventListener('pointerenter', event => {
                if (event.pointerType !== 'mouse') return;
                hoverPaused = true;
                syncClock();
            });
            carousel.addEventListener('pointerleave', event => {
                if (event.pointerType !== 'mouse') return;
                hoverPaused = false;
                syncClock();
            });
        }
        carousel.addEventListener('focusin', syncClock);
        carousel.addEventListener('focusout', () => queueMicrotask(syncClock));
        document.addEventListener('visibilitychange', syncClock);
        track.addEventListener('scrollend', resetClock);
        autoplay.addEventListener('click', () => {
            if (!playing && (!loop && atEnd() || remaining === 0)) {
                if (!loop && atEnd()) goTo(automaticStep < 0 ? slides.length - 1 : 0);
                resetClock();
            }
            setPlaying(!playing);
            syncClock();
        });
        reducedMotion.addEventListener('change', () => {
            if (reducedMotion.matches) {
                setPlaying(false);
                syncClock();
            }
        });
        resetClock();
    }
    if (controls) controls.hidden = false;
}
