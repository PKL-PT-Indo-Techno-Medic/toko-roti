import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

let activeCatalogTrigger = null;
let activeChefTrigger = null;
let activeMatchMedia = null;
let activeGlideControllers = null;
let resizeObserver = null;
let resizeTimer = null;
let activeOptions = {
    onStageChange: () => { },
    onDesktopModeChange: () => { },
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
    const heroCroissant = document.querySelector('[data-hero-parallax="croissant"]');
    const heroShadow = document.querySelector('[data-hero-parallax="shadow"]');

    const promoEl = document.querySelector('#promo');
    const promoCards = document.querySelectorAll('[data-promo-card]');
    const promoMedia = document.querySelectorAll('[data-promo-media]');
    const catalogEl = document.querySelector('#katalog');
    const catalogHeading = catalogEl?.querySelector('h2');
    const testimonialEl = document.querySelector('#testimoni');
    const testimonialHeading = testimonialEl?.querySelector('h2');
    const ctaEl = document.querySelector('#pemesanan');
    const ctaContent = document.querySelector('[data-cta-parallax="content"]');
    const ctaPastries = document.querySelector('[data-cta-parallax="pastries"]');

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
                { y: 0, rotation: 0 },
                {
                    y: -110,
                    rotation: (idx) => (idx % 2 === 0 ? -14 : 14),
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

        if (heroEl && heroCroissant) {
            gsap.fromTo(
                heroCroissant,
                { y: 0, scale: 1 },
                {
                    y: -48,
                    scale: 1.03,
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

        if (heroEl && heroShadow) {
            gsap.fromTo(
                heroShadow,
                { y: 0, scale: 1, opacity: 1 },
                {
                    y: -26,
                    scale: 0.88,
                    opacity: 0.3,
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

        // Parallax heading Katalog & Testimoni
        if (catalogEl && catalogHeading) {
            gsap.fromTo(
                catalogHeading,
                { y: 24 },
                {
                    y: -14,
                    ease: 'none',
                    scrollTrigger: {
                        trigger: catalogEl,
                        start: 'top bottom',
                        end: 'bottom top',
                        scrub: true,
                        invalidateOnRefresh: true,
                    },
                }
            );
        }

        // Parallax kartu & visual Promo (#promo)
        if (promoEl && promoCards.length > 0) {
            gsap.fromTo(
                promoCards,
                { y: (idx) => (idx === 1 ? 42 : 20) },
                {
                    y: (idx) => (idx === 1 ? -24 : -10),
                    ease: 'none',
                    scrollTrigger: {
                        trigger: promoEl,
                        start: 'top bottom',
                        end: 'bottom top',
                        scrub: true,
                        invalidateOnRefresh: true,
                    },
                }
            );
        }

        if (promoEl && promoMedia.length > 0) {
            gsap.fromTo(
                promoMedia,
                { y: 28 },
                {
                    y: -28,
                    ease: 'none',
                    scrollTrigger: {
                        trigger: promoEl,
                        start: 'top bottom',
                        end: 'bottom top',
                        scrub: true,
                        invalidateOnRefresh: true,
                    },
                }
            );
        }

        if (testimonialEl && testimonialHeading) {
            gsap.fromTo(
                testimonialHeading,
                { y: 22 },
                {
                    y: -12,
                    ease: 'none',
                    scrollTrigger: {
                        trigger: testimonialEl,
                        start: 'top bottom',
                        end: 'bottom top',
                        scrub: true,
                        invalidateOnRefresh: true,
                    },
                }
            );
        }

        // Parallax section pemesanan bawah (#pemesanan)
        if (ctaEl && ctaContent) {
            gsap.fromTo(
                ctaContent,
                { y: -22 },
                {
                    y: 14,
                    ease: 'none',
                    scrollTrigger: {
                        trigger: ctaEl,
                        start: 'top bottom',
                        end: 'bottom bottom',
                        scrub: true,
                        invalidateOnRefresh: true,
                    },
                }
            );
        }

        if (ctaEl && ctaPastries) {
            gsap.fromTo(
                ctaPastries,
                { y: 54, scale: 1.06 },
                {
                    y: 0,
                    scale: 1,
                    ease: 'none',
                    scrollTrigger: {
                        trigger: ctaEl,
                        start: 'top bottom',
                        end: 'bottom bottom',
                        scrub: true,
                        invalidateOnRefresh: true,
                    },
                }
            );
        }

        // 2. Horizontal scroll daftar produk menggunakan drag/swipe langsung di [data-catalog-viewport]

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

        return () => { };
    });

    // Reduced motion: disable all scroll transforms, keep everything readable
    mm.add('(prefers-reduced-motion: reduce)', () => {
        activeOptions.onDesktopModeChange(false);
        if (heroBg) gsap.set(heroBg, { clearProps: 'transform' });
        if (heroFloat.length > 0) gsap.set(heroFloat, { clearProps: 'transform' });
        if (heroCroissant) gsap.set(heroCroissant, { clearProps: 'transform' });
        if (heroShadow) gsap.set(heroShadow, { clearProps: 'transform,opacity' });
        if (catalogHeading) gsap.set(catalogHeading, { clearProps: 'transform' });
        if (promoCards.length > 0) gsap.set(promoCards, { clearProps: 'transform' });
        if (promoMedia.length > 0) gsap.set(promoMedia, { clearProps: 'transform' });
        if (testimonialHeading) gsap.set(testimonialHeading, { clearProps: 'transform' });
        if (ctaContent) gsap.set(ctaContent, { clearProps: 'transform' });
        if (ctaPastries) gsap.set(ctaPastries, { clearProps: 'transform' });
        if (catalogTrack) gsap.set(catalogTrack, { clearProps: 'transform' });
        if (chefProgressBar) gsap.set(chefProgressBar, { scaleX: 1 });
        return () => { };
    });

    activeMatchMedia = mm;
}

export function initScrollEffects(options = {}) {
    activeOptions = {
        onStageChange: options.onStageChange || (() => { }),
        onDesktopModeChange: options.onDesktopModeChange || (() => { }),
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

    // Shared smooth horizontal drag (with momentum) + trackpad/Shift+wheel glide (no GSAP pin)
    const glideControllers = new WeakMap();
    const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const attachHorizontalDragAndWheel = (viewport, { autoMarquee = false } = {}) => {
        if (!viewport) return () => {};
        let dragStartX = null;
        let dragStartScrollLeft = 0;
        let lastPointerX = 0;
        let lastPointerTime = 0;
        let velocity = 0;
        let didDrag = false;
        let targetScroll = viewport.scrollLeft;
        let currentScroll = viewport.scrollLeft;
        let rafId = null;

        // Auto-scrolling marquee state
        let marqueeRafId = null;
        let marqueePos = viewport.scrollLeft;
        let marqueeLastTime = 0;
        let isHovered = false;
        let isFocused = false;
        let isInView = true;
        let touchPauseTimer = null;
        let isTouching = false;

        const getLoopSpan = () => {
            if (!autoMarquee) return 0;
            const firstCard = viewport.querySelector('[data-testimonial-primary-start]');
            const cloneCard = viewport.querySelector('[data-testimonial-clone-start]');
            if (!firstCard || !cloneCard) return 0;
            return Math.max(0, cloneCard.offsetLeft - firstCard.offsetLeft);
        };

        const wrapMarqueeValue = (val) => {
            const span = getLoopSpan();
            if (span <= 0) return val;
            let wrapped = val % span;
            if (wrapped < 0) wrapped += span;
            return wrapped;
        };

        const clampScroll = (val) => {
            const max = Math.max(0, viewport.scrollWidth - viewport.clientWidth);
            return Math.min(max, Math.max(0, val));
        };

        const stopGlide = () => {
            if (rafId !== null) {
                cancelAnimationFrame(rafId);
                rafId = null;
            }
        };

        const startGlide = () => {
            if (prefersReducedMotion()) {
                stopGlide();
                viewport.scrollLeft = clampScroll(targetScroll);
                currentScroll = viewport.scrollLeft;
                marqueePos = currentScroll;
                return;
            }
            if (rafId !== null) return;
            const step = () => {
                const clampedTarget = clampScroll(targetScroll);
                targetScroll = clampedTarget;
                const diff = clampedTarget - currentScroll;
                if (Math.abs(diff) < 0.45) {
                    const finalPos = autoMarquee ? wrapMarqueeValue(clampedTarget) : clampedTarget;
                    currentScroll = finalPos;
                    viewport.scrollLeft = finalPos;
                    marqueePos = finalPos;
                    rafId = null;
                    return;
                }
                currentScroll += diff * 0.16;
                viewport.scrollLeft = currentScroll;
                marqueePos = currentScroll;
                rafId = requestAnimationFrame(step);
            };
            rafId = requestAnimationFrame(step);
        };

        glideControllers.set(viewport, {
            scrollByStep(deltaX) {
                if (rafId === null) {
                    currentScroll = viewport.scrollLeft;
                    targetScroll = currentScroll;
                }
                targetScroll = clampScroll(targetScroll + deltaX);
                startGlide();
            },
        });

        const stopMarquee = () => {
            if (marqueeRafId !== null) {
                cancelAnimationFrame(marqueeRafId);
                marqueeRafId = null;
            }
            marqueeLastTime = 0;
        };

        const tickMarquee = (now) => {
            marqueeRafId = null;
            if (!autoMarquee || prefersReducedMotion() || !isInView || document.hidden) {
                marqueeLastTime = 0;
                return;
            }

            const shouldPause = isHovered || isFocused || isTouching || dragStartX !== null || rafId !== null;
            if (shouldPause) {
                marqueeLastTime = now;
                marqueePos = viewport.scrollLeft;
                marqueeRafId = requestAnimationFrame(tickMarquee);
                return;
            }

            const span = getLoopSpan();
            if (span > 0) {
                if (marqueeLastTime === 0) {
                    marqueeLastTime = now;
                    marqueePos = viewport.scrollLeft;
                }
                const dt = Math.min(0.05, Math.max(0, (now - marqueeLastTime) / 1000));
                marqueeLastTime = now;
                marqueePos = wrapMarqueeValue(marqueePos + 42 * dt);
                viewport.scrollLeft = marqueePos;
            } else {
                marqueeLastTime = now;
            }

            marqueeRafId = requestAnimationFrame(tickMarquee);
        };

        const ensureMarqueeRunning = () => {
            if (!autoMarquee || prefersReducedMotion() || !isInView || document.hidden) return;
            if (marqueeRafId === null) {
                marqueeLastTime = 0;
                marqueePos = viewport.scrollLeft;
                marqueeRafId = requestAnimationFrame(tickMarquee);
            }
        };

        const onPointerDown = (e) => {
            if (e.pointerType === 'touch' || e.button !== 0) return;
            stopGlide();
            dragStartX = e.clientX;
            dragStartScrollLeft = viewport.scrollLeft;
            lastPointerX = e.clientX;
            lastPointerTime = performance.now();
            velocity = 0;
            didDrag = false;
        };

        const onPointerMove = (e) => {
            if (dragStartX === null) return;
            const now = performance.now();
            const dt = now - lastPointerTime;
            if (dt > 2) {
                const instVel = (lastPointerX - e.clientX) / dt;
                velocity = velocity * 0.55 + instVel * 0.45;
                lastPointerX = e.clientX;
                lastPointerTime = now;
            }
            const dx = dragStartX - e.clientX;
            if (Math.abs(dx) > 5) {
                didDrag = true;
            }
            if (didDrag) {
                const rawNext = dragStartScrollLeft + dx;
                const next = autoMarquee ? wrapMarqueeValue(rawNext) : clampScroll(rawNext);
                viewport.scrollLeft = next;
                currentScroll = next;
                targetScroll = next;
                marqueePos = next;
            }
        };

        const onPointerUp = () => {
            if (dragStartX === null) return;
            const elapsedSinceMove = performance.now() - lastPointerTime;
            dragStartX = null;
            if (didDrag && elapsedSinceMove < 90 && Math.abs(velocity) > 0.04) {
                currentScroll = viewport.scrollLeft;
                targetScroll = clampScroll(currentScroll + velocity * 260);
                startGlide();
            } else {
                marqueePos = viewport.scrollLeft;
            }
            if (didDrag) {
                setTimeout(() => {
                    didDrag = false;
                }, 0);
            }
        };

        const onClickCapture = (e) => {
            if (!didDrag) return;
            e.preventDefault();
            e.stopPropagation();
            didDrag = false;
        };

        const onDragStart = (e) => {
            e.preventDefault();
        };

        const onWheel = (e) => {
            const maxScrollLeft = viewport.scrollWidth - viewport.clientWidth;
            if (maxScrollLeft <= 0) return;

            const delta = Math.abs(e.deltaX) > Math.abs(e.deltaY)
                ? e.deltaX
                : (e.shiftKey ? e.deltaY : 0);
            if (Math.abs(delta) < 1) return;

            e.preventDefault();
            if (rafId === null) {
                currentScroll = viewport.scrollLeft;
                targetScroll = currentScroll;
            }
            targetScroll = clampScroll(targetScroll + delta * 1.15);
            startGlide();
        };

        const onMouseEnter = () => { isHovered = true; };
        const onMouseLeave = () => { isHovered = false; };
        const onFocusIn = () => { isFocused = true; };
        const onFocusOut = () => { isFocused = false; };
        const onTouchStart = () => {
            isTouching = true;
            if (touchPauseTimer) clearTimeout(touchPauseTimer);
        };
        const onTouchEnd = () => {
            if (touchPauseTimer) clearTimeout(touchPauseTimer);
            touchPauseTimer = setTimeout(() => {
                isTouching = false;
                marqueePos = viewport.scrollLeft;
            }, 1400);
        };
        const onVisibilityChange = () => {
            if (document.hidden) {
                stopMarquee();
            } else {
                ensureMarqueeRunning();
            }
        };

        let intersectionObs = null;
        if (autoMarquee) {
            if (typeof IntersectionObserver !== 'undefined') {
                intersectionObs = new IntersectionObserver(
                    (entries) => {
                        isInView = Boolean(entries[0]?.isIntersecting);
                        if (isInView) ensureMarqueeRunning();
                        else stopMarquee();
                    },
                    { threshold: 0.05 }
                );
                intersectionObs.observe(viewport);
            }
            viewport.addEventListener('mouseenter', onMouseEnter);
            viewport.addEventListener('mouseleave', onMouseLeave);
            viewport.addEventListener('focusin', onFocusIn);
            viewport.addEventListener('focusout', onFocusOut);
            viewport.addEventListener('touchstart', onTouchStart, { passive: true });
            viewport.addEventListener('touchend', onTouchEnd, { passive: true });
            document.addEventListener('visibilitychange', onVisibilityChange);
            ensureMarqueeRunning();
        }

        viewport.addEventListener('pointerdown', onPointerDown);
        window.addEventListener('pointermove', onPointerMove);
        window.addEventListener('pointerup', onPointerUp);
        window.addEventListener('pointercancel', onPointerUp);
        viewport.addEventListener('click', onClickCapture, true);
        viewport.addEventListener('dragstart', onDragStart);
        viewport.addEventListener('wheel', onWheel, { passive: false });

        return () => {
            stopGlide();
            stopMarquee();
            if (touchPauseTimer) clearTimeout(touchPauseTimer);
            if (intersectionObs) intersectionObs.disconnect();
            glideControllers.delete(viewport);
            if (autoMarquee) {
                viewport.removeEventListener('mouseenter', onMouseEnter);
                viewport.removeEventListener('mouseleave', onMouseLeave);
                viewport.removeEventListener('focusin', onFocusIn);
                viewport.removeEventListener('focusout', onFocusOut);
                viewport.removeEventListener('touchstart', onTouchStart);
                viewport.removeEventListener('touchend', onTouchEnd);
                document.removeEventListener('visibilitychange', onVisibilityChange);
            }
            viewport.removeEventListener('pointerdown', onPointerDown);
            window.removeEventListener('pointermove', onPointerMove);
            window.removeEventListener('pointerup', onPointerUp);
            window.removeEventListener('pointercancel', onPointerUp);
            viewport.removeEventListener('click', onClickCapture, true);
            viewport.removeEventListener('dragstart', onDragStart);
            viewport.removeEventListener('wheel', onWheel);
        };
    };

    const cleanupCatalogDrag = attachHorizontalDragAndWheel(document.querySelector('[data-catalog-viewport]'));
    const cleanupTestimonialDrag = attachHorizontalDragAndWheel(document.querySelector('[data-testimonial-viewport]'), { autoMarquee: true });

    activeGlideControllers = glideControllers;

    // Interactive cursor depth parallax on hero croissant & side icons (desktop only, no scroll collision)
    const heroSection = document.querySelector('[data-hero-section]');
    const heroFloatImgs = Array.from(document.querySelectorAll('[data-hero-parallax="float"] img'));
    const heroCroissantPic = document.querySelector('[data-hero-parallax="croissant"] picture');
    let heroCleanupMouse = () => {};
    if (heroSection && !prefersReducedMotion() && (heroFloatImgs.length > 0 || heroCroissantPic)) {
        const floatQuick = heroFloatImgs.map((el) => ({
            x: gsap.quickTo(el, 'x', { duration: 0.65, ease: 'power3.out' }),
            y: gsap.quickTo(el, 'y', { duration: 0.65, ease: 'power3.out' }),
        }));
        const croissantQuick = heroCroissantPic
            ? {
                  x: gsap.quickTo(heroCroissantPic, 'x', { duration: 0.7, ease: 'power3.out' }),
                  y: gsap.quickTo(heroCroissantPic, 'y', { duration: 0.7, ease: 'power3.out' }),
              }
            : null;

        const onHeroMove = (e) => {
            if (window.innerWidth < 768) return;
            const rect = heroSection.getBoundingClientRect();
            const nx = (e.clientX - rect.left) / Math.max(1, rect.width) - 0.5;
            const ny = (e.clientY - rect.top) / Math.max(1, rect.height) - 0.5;
            floatQuick.forEach((q, idx) => {
                const factor = idx % 2 === 0 ? -24 : 24;
                q.x(nx * factor);
                q.y(ny * 18);
            });
            if (croissantQuick) {
                croissantQuick.x(nx * 18);
                croissantQuick.y(ny * 12);
            }
        };

        const onHeroLeave = () => {
            floatQuick.forEach((q) => {
                q.x(0);
                q.y(0);
            });
            if (croissantQuick) {
                croissantQuick.x(0);
                croissantQuick.y(0);
            }
        };

        heroSection.addEventListener('pointermove', onHeroMove);
        heroSection.addEventListener('pointerleave', onHeroLeave);
        heroCleanupMouse = () => {
            heroSection.removeEventListener('pointermove', onHeroMove);
            heroSection.removeEventListener('pointerleave', onHeroLeave);
        };
    }

    return () => {
        heroCleanupMouse();
        cleanupCatalogDrag();
        cleanupTestimonialDrag();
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

    const firstCard = track.querySelector('article');
    const trackStyle = window.getComputedStyle(track);
    const gap = parseFloat(trackStyle.columnGap || trackStyle.gap || '29') || 29;
    const cardStep = firstCard ? Math.round(firstCard.getBoundingClientRect().width + gap) : 423;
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

    const controller = activeGlideControllers?.get(viewport);
    if (controller) {
        controller.scrollByStep(direction * cardStep);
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
