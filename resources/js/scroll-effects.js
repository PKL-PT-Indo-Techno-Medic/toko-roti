import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

let activeCatalogTrigger = null;
let activeChefTrigger = null;
let activeMatchMedia = null;
let resizeObserver = null;
let resizeTimer = null;
let activeOptions = {
    onStageChange: () => {},
    onDesktopModeChange: () => {},
};

function rebuildMatchMedia() {
    if (activeMatchMedia) {
        activeMatchMedia.revert();
        activeMatchMedia = null;
    }
    activeCatalogTrigger = null;
    activeChefTrigger = null;

    const heroEl = document.querySelector('[data-hero-section]');
    const heroBg = document.querySelector('[data-hero-parallax="bg"]');
    const heroFloat = document.querySelectorAll('[data-hero-parallax="float"]');

    const catalogEl = document.querySelector('#katalog');
    const catalogViewport = document.querySelector('[data-catalog-viewport]');
    const catalogTrack = document.querySelector('[data-catalog-track]');

    const chefEl = document.querySelector('#keunggulan');
    const chefProgressBar = document.querySelector('[data-chef-progress]');

    const mm = gsap.matchMedia();

    // Desktop >= 768px with motion enabled
    mm.add('(min-width: 768px) and (prefers-reduced-motion: no-preference)', () => {
        activeOptions.onDesktopModeChange(true);

        // 1. Parallax di Hero: latar bergerak ~0.3x relatif terhadap foreground 1.0x
        if (heroEl && heroBg) {
            gsap.fromTo(
                heroBg,
                { y: 0 },
                {
                    y: () => heroEl.offsetHeight * 0.7,
                    ease: 'none',
                    scrollTrigger: {
                        trigger: heroEl,
                        start: 'top top',
                        end: 'bottom top',
                        scrub: true,
                        invalidateOnRefresh: true,
                    },
                }
            );
        }

        if (heroEl && heroFloat.length > 0) {
            gsap.fromTo(
                heroFloat,
                { y: 0 },
                {
                    y: () => heroEl.offsetHeight * 0.42,
                    ease: 'none',
                    scrollTrigger: {
                        trigger: heroEl,
                        start: 'top top',
                        end: 'bottom top',
                        scrub: true,
                        invalidateOnRefresh: true,
                    },
                }
            );
        }

        // 2. Horizontal scroll daftar produk di Section/Products
        if (catalogEl && catalogViewport && catalogTrack) {
            gsap.set(catalogTrack, { x: 0 });
            const getDistance = () => Math.max(0, catalogTrack.scrollWidth - catalogViewport.clientWidth);

            if (getDistance() > 8) {
                const tween = gsap.to(catalogTrack, {
                    x: () => -getDistance(),
                    ease: 'none',
                    scrollTrigger: {
                        trigger: catalogEl,
                        start: 'top 76px',
                        end: () => `+=${Math.max(getDistance() + 180, 420)}`,
                        pin: true,
                        pinSpacing: true,
                        scrub: 0.7,
                        anticipatePin: 1,
                        invalidateOnRefresh: true,
                    },
                });
                activeCatalogTrigger = tween.scrollTrigger;
            }
        }

        // 3. Pinned Section 3 Tahap di Section/Chef spotlight (#keunggulan)
        if (chefEl) {
            let lastStage = -1;
            activeChefTrigger = ScrollTrigger.create({
                trigger: chefEl,
                start: 'top 76px',
                end: '+=1500',
                pin: true,
                pinSpacing: true,
                scrub: 0.5,
                anticipatePin: 1,
                invalidateOnRefresh: true,
                onUpdate: (self) => {
                    const p = self.progress;
                    const nextStage = p < 0.333 ? 0 : p < 0.666 ? 1 : 2;
                    if (nextStage !== lastStage) {
                        lastStage = nextStage;
                        activeOptions.onStageChange(nextStage);
                    }
                    if (chefProgressBar) {
                        const scale = 0.333 + p * 0.667;
                        gsap.set(chefProgressBar, { scaleX: Math.min(1, Math.max(0.333, scale)) });
                    }
                },
            });
        }

        return () => {
            activeCatalogTrigger = null;
            activeChefTrigger = null;
        };
    });

    // Mobile < 768px with motion enabled: light parallax, vertical stages, touch swipe
    mm.add('(max-width: 767px) and (prefers-reduced-motion: no-preference)', () => {
        activeOptions.onDesktopModeChange(false);

        if (heroEl && heroBg) {
            gsap.fromTo(
                heroBg,
                { y: 0 },
                {
                    y: 48,
                    ease: 'none',
                    scrollTrigger: {
                        trigger: heroEl,
                        start: 'top top',
                        end: 'bottom top',
                        scrub: true,
                        invalidateOnRefresh: true,
                    },
                }
            );
        }

        if (catalogTrack) {
            gsap.set(catalogTrack, { clearProps: 'transform' });
        }

        return () => {};
    });

    // Reduced motion: disable all scroll transforms, keep everything readable
    mm.add('(prefers-reduced-motion: reduce)', () => {
        activeOptions.onDesktopModeChange(false);
        if (heroBg) gsap.set(heroBg, { clearProps: 'transform' });
        if (heroFloat.length > 0) gsap.set(heroFloat, { clearProps: 'transform' });
        if (catalogTrack) gsap.set(catalogTrack, { clearProps: 'transform' });
        if (chefProgressBar) gsap.set(chefProgressBar, { scaleX: 1 });
        return () => {};
    });

    activeMatchMedia = mm;
}

export function initScrollEffects(options = {}) {
    activeOptions = {
        onStageChange: options.onStageChange || (() => {}),
        onDesktopModeChange: options.onDesktopModeChange || (() => {}),
    };

    rebuildMatchMedia();

    let refreshRaf = null;
    const scheduleRefresh = () => {
        if (refreshRaf !== null) return;
        refreshRaf = requestAnimationFrame(() => {
            refreshRaf = null;
            ScrollTrigger.refresh();
        });
    };

    // Refresh once after fonts load
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(scheduleRefresh);
    }

    // Refresh only for eager above-the-fold images that can affect initial layout
    const eagerImgs = Array.from(document.querySelectorAll('img:not([loading="lazy"])'));
    const pendingImgs = eagerImgs
        .filter((img) => !img.complete)
        .map(
            (img) =>
                new Promise((resolve) => {
                    img.addEventListener('load', resolve, { once: true });
                    img.addEventListener('error', resolve, { once: true });
                })
        );
    if (pendingImgs.length > 0) {
        Promise.all(pendingImgs).then(scheduleRefresh);
    }

    // Debounced resize observer on catalog track (skip initial synchronous firing if unchanged)
    const catalogTrack = document.querySelector('[data-catalog-track]');
    let lastTrackWidth = catalogTrack ? catalogTrack.scrollWidth : 0;
    if (typeof ResizeObserver !== 'undefined' && catalogTrack) {
        resizeObserver = new ResizeObserver(() => {
            const nextWidth = catalogTrack.scrollWidth;
            if (nextWidth === lastTrackWidth) return;
            lastTrackWidth = nextWidth;
            if (resizeTimer) clearTimeout(resizeTimer);
            resizeTimer = setTimeout(scheduleRefresh, 120);
        });
        resizeObserver.observe(catalogTrack);
    }

    return () => {
        if (refreshRaf !== null) {
            cancelAnimationFrame(refreshRaf);
            refreshRaf = null;
        }
        if (resizeTimer) clearTimeout(resizeTimer);
        if (resizeObserver) {
            resizeObserver.disconnect();
            resizeObserver = null;
        }
        if (activeMatchMedia) {
            activeMatchMedia.revert();
            activeMatchMedia = null;
        }
        ScrollTrigger.getAll().forEach((st) => st.kill());
    };
}

export function refreshScrollEffects() {
    // Rebuild catalog/chef triggers cleanly when filtered item count changes
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const isDesktop = window.matchMedia('(min-width: 768px)').matches;
    if (isDesktop && !reduced) {
        rebuildMatchMedia();
        ScrollTrigger.refresh();
    } else {
        const catalogTrack = document.querySelector('[data-catalog-track]');
        if (catalogTrack) gsap.set(catalogTrack, { clearProps: 'transform' });
    }
}

export function scrollCatalogByStep(direction = 1) {
    const viewport = document.querySelector('[data-catalog-viewport]');
    const track = document.querySelector('[data-catalog-track]');
    if (!viewport || !track) return;

    const cardStep = 423; // 394px card + 29px gap
    const maxDist = Math.max(0, track.scrollWidth - viewport.clientWidth);

    if (activeCatalogTrigger && maxDist > 8) {
        const st = activeCatalogTrigger;
        const span = Math.max(1, st.end - st.start);
        const stepProgress = Math.min(1, cardStep / maxDist);
        const targetProgress = Math.min(1, Math.max(0, st.progress + direction * stepProgress));
        const targetY = st.start + targetProgress * span;
        window.scrollTo({ top: targetY, behavior: 'smooth' });
        return;
    }

    viewport.scrollBy({
        left: direction * cardStep,
        behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
    });
}

export function scrollToChefStage(stageIndex) {
    if (!activeChefTrigger) return;
    const st = activeChefTrigger;
    const targets = [0.12, 0.5, 0.88];
    const p = targets[stageIndex] ?? 0.12;
    const targetY = st.start + p * (st.end - st.start);
    window.scrollTo({ top: targetY, behavior: 'smooth' });
}
