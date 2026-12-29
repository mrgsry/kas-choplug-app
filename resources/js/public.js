const prefersReducedMotion = () =>
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* ------------------------------------------------------------------ */
/* Reveal on scroll                                                    */
/* ------------------------------------------------------------------ */
function initReveal() {
    const elements = Array.from(document.querySelectorAll('[data-reveal]'));
    if (elements.length === 0) return;

    if (!('IntersectionObserver' in window) || prefersReducedMotion()) {
        elements.forEach((element) => element.classList.add('is-visible'));
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            });
        },
        { rootMargin: '0px 0px -6% 0px', threshold: 0.06 },
    );

    elements.forEach((element) => observer.observe(element));
}

/* ------------------------------------------------------------------ */
/* Header tetap di atas; kapsul transparan setelah melewati hero        */
/* ------------------------------------------------------------------ */
function initPublicHeader() {
    const header = document.querySelector('[data-public-header]');
    const inner = header?.querySelector('[data-public-header-inner]');
    if (!header || !inner) return;

    let ticking = false;
    const update = () => {
        ticking = false;
        const scrolled = window.scrollY > 24;
        header.classList.toggle('is-scrolled', scrolled);
        inner.classList.toggle('is-scrolled', scrolled);
        inner.classList.toggle('bg-white/95', !scrolled);
        inner.classList.toggle('border-white/70', !scrolled);
        inner.classList.toggle('shadow-lg', !scrolled);
        inner.classList.toggle('bg-white/55', scrolled);
        inner.classList.toggle('border-white/40', scrolled);
        inner.classList.toggle('shadow-md', scrolled);
        inner.classList.toggle('backdrop-blur-xl', scrolled);
        inner.classList.toggle('backdrop-blur', !scrolled);
    };
    const scheduleUpdate = () => {
        if (ticking) return;
        ticking = true;
        window.requestAnimationFrame(update);
    };

    window.addEventListener('scroll', scheduleUpdate, { passive: true });
    update();
}

/* ------------------------------------------------------------------ */
/* Parallax ringan untuk elemen dekoratif hero (desktop saja)          */
/* ------------------------------------------------------------------ */
function initParallax() {
    const layers = Array.from(document.querySelectorAll('[data-parallax]'));
    if (layers.length === 0 || prefersReducedMotion()) return;

    let ticking = false;
    const apply = () => {
        ticking = false;
        const enabled = window.innerWidth >= 768;
        const offset = enabled ? window.scrollY : 0;

        layers.forEach((layer) => {
            const speed = Number(layer.dataset.parallaxSpeed || 0.1);
            layer.style.setProperty('--parallax-y', `${(offset * speed).toFixed(1)}px`);
        });
    };

    window.addEventListener(
        'scroll',
        () => {
            if (ticking) return;
            ticking = true;
            window.requestAnimationFrame(apply);
        },
        { passive: true },
    );
    window.addEventListener('resize', apply);
    apply();
}

/* Ganti background hero secara berkala menggunakan foto galeri yang tayang. */
function initHeroGallery() {
    const hero = document.querySelector('[data-hero-gallery]');
    if (!hero || prefersReducedMotion()) return;

    const images = Array.from(hero.querySelectorAll('.public-hero__image'));
    if (images.length < 2) return;

    let activeIndex = 0;
    window.setInterval(() => {
        images[activeIndex].classList.remove('is-active');
        activeIndex = (activeIndex + 1) % images.length;
        images[activeIndex].classList.add('is-active');
    }, 5500);
}

/* Lightbox galeri: pratinjau tetap di halaman, tanpa membuka tab baru. */
function initGalleryLightbox() {
    const dialog = document.querySelector('[data-gallery-lightbox]');
    if (!dialog) return;

    const triggers = Array.from(document.querySelectorAll('[data-gallery-open]'));
    const image = dialog.querySelector('[data-gallery-image]');
    const caption = dialog.querySelector('[data-gallery-caption]');
    const closeButton = dialog.querySelector('[data-gallery-close]');
    let currentIndex = 0;

    const show = (index) => {
        if (!triggers.length) return;
        currentIndex = (index + triggers.length) % triggers.length;
        const trigger = triggers[currentIndex];
        image.src = trigger.dataset.gallerySrc;
        image.alt = trigger.dataset.galleryAlt || '';
        caption.textContent = trigger.dataset.galleryCaption || trigger.dataset.galleryAlt || '';
    };

    triggers.forEach((trigger, index) => {
        trigger.addEventListener('click', () => {
            show(index);
            if (typeof dialog.showModal === 'function') dialog.showModal();
            else dialog.setAttribute('open', '');
            closeButton?.focus();
        });
    });

    closeButton?.addEventListener('click', () => dialog.close());
    dialog.querySelector('[data-gallery-prev]')?.addEventListener('click', () => show(currentIndex - 1));
    dialog.querySelector('[data-gallery-next]')?.addEventListener('click', () => show(currentIndex + 1));
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft') show(currentIndex - 1);
        if (event.key === 'ArrowRight') show(currentIndex + 1);
    });
}

/* ------------------------------------------------------------------ */
/* Carousel galeri                                                     */
/* ------------------------------------------------------------------ */
function initCarousel(root) {
    const track = root.querySelector('[data-carousel-track]');
    const slides = Array.from(root.querySelectorAll('[data-carousel-slide]'));
    if (!track || slides.length === 0) return;

    const prevButton = root.querySelector('[data-carousel-prev]');
    const nextButton = root.querySelector('[data-carousel-next]');
    const dotsHost = root.querySelector('[data-carousel-dots]');
    const toggleButton = root.querySelector('[data-carousel-toggle]');
    const statusRegion = root.querySelector('[data-carousel-status]');
    const interval = Number(root.dataset.carouselInterval || 6000);

    let index = 0;
    let timer = null;
    let userPaused = prefersReducedMotion();
    let hovering = false;
    let visible = true;

    const render = () => {
        track.style.transform = `translateX(-${index * 100}%)`;
        slides.forEach((slide, slideIndex) => {
            slide.setAttribute('aria-hidden', slideIndex === index ? 'false' : 'true');
        });
        if (statusRegion) statusRegion.textContent = `Foto ${index + 1} dari ${slides.length}`;
        if (dotsHost) {
            Array.from(dotsHost.querySelectorAll('button')).forEach((dot, dotIndex) => {
                dot.setAttribute('aria-current', dotIndex === index ? 'true' : 'false');
                dot.classList.toggle('bg-navy-800', dotIndex === index);
                dot.classList.toggle('bg-sky-mid', dotIndex !== index);
            });
        }
    };

    const goTo = (nextIndex) => {
        index = (nextIndex + slides.length) % slides.length;
        render();
    };

    const stopTimer = () => {
        if (timer !== null) {
            window.clearInterval(timer);
            timer = null;
        }
    };

    const startTimer = () => {
        stopTimer();
        if (userPaused || prefersReducedMotion() || hovering || !visible || slides.length < 2) return;
        timer = window.setInterval(() => goTo(index + 1), interval);
    };

    const syncToggle = () => {
        if (!toggleButton) return;
        const pausedNow = userPaused || prefersReducedMotion();
        toggleButton.setAttribute('aria-label', pausedNow ? 'Mainkan slide otomatis' : 'Jeda slide otomatis');
        toggleButton.setAttribute('aria-pressed', pausedNow ? 'true' : 'false');
        toggleButton.querySelector('[data-icon-play]')?.classList.toggle('hidden', !pausedNow);
        toggleButton.querySelector('[data-icon-pause]')?.classList.toggle('hidden', pausedNow);
    };

    if (dotsHost) {
        dotsHost.innerHTML = '';
        slides.forEach((slide, slideIndex) => {
            const dot = document.createElement('button');
            dot.type = 'button';
            dot.className = 'h-2.5 w-2.5 rounded-full transition-colors';
            dot.setAttribute('aria-label', `Tampilkan foto ${slideIndex + 1} dari ${slides.length}`);
            dot.setAttribute('aria-current', slideIndex === 0 ? 'true' : 'false');
            dot.addEventListener('click', () => {
                goTo(slideIndex);
                startTimer();
            });
            dotsHost.appendChild(dot);
        });
    }

    prevButton?.addEventListener('click', () => {
        goTo(index - 1);
        startTimer();
    });
    nextButton?.addEventListener('click', () => {
        goTo(index + 1);
        startTimer();
    });
    toggleButton?.addEventListener('click', () => {
        userPaused = !userPaused;
        syncToggle();
        startTimer();
    });

    root.addEventListener('keydown', (event) => {
        if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
        event.preventDefault();
        goTo(event.key === 'ArrowLeft' ? index - 1 : index + 1);
        startTimer();
    });
    root.addEventListener('pointerenter', () => {
        hovering = true;
        stopTimer();
    });
    root.addEventListener('pointerleave', () => {
        hovering = false;
        startTimer();
    });
    root.addEventListener('focusin', () => {
        hovering = true;
        stopTimer();
    });
    root.addEventListener('focusout', (event) => {
        if (root.contains(event.relatedTarget)) return;
        hovering = false;
        startTimer();
    });
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stopTimer();
        } else {
            startTimer();
        }
    });

    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(
            (entries) => {
                visible = entries.some((entry) => entry.isIntersecting);
                if (visible) {
                    startTimer();
                } else {
                    stopTimer();
                }
            },
            { threshold: 0.25 },
        );
        observer.observe(root);
    }

    syncToggle();
    render();
    startTimer();
}

/* ------------------------------------------------------------------ */
/* Pencarian & filter anggota (async dengan state loading/error)       */
/* ------------------------------------------------------------------ */
function initMemberFilters() {
    const form = document.querySelector('[data-member-filters]');
    const list = document.querySelector('[data-member-list]');
    if (!form || !list) return;

    const searchInput = form.querySelector('[data-member-search]');
    const statusSelect = form.querySelector('[data-member-status]');
    const loadingMarkup = document.querySelector('template[data-member-loading]')?.innerHTML || '';
    const errorMarkup = document.querySelector('template[data-member-error]')?.innerHTML || '';
    let controller = null;
    let debounce = null;
    let requestId = 0;

    const buildUrl = (params) => {
        const current = new URL(window.location.href);
        const target = new URL(form.getAttribute('action') || window.location.pathname, window.location.origin);
        const period = current.searchParams.get('period');
        if (period) target.searchParams.set('period', period);
        params.forEach((value, key) => {
            if (value !== '') target.searchParams.set(key, value);
        });
        target.searchParams.set('partial', 'members');
        return target;
    };

    const syncLocation = (url) => {
        const current = url.toString();
        if (current !== window.location.href) {
            window.history.replaceState({}, '', current);
        }
    };

    const swap = async (targetUrl) => {
        const id = ++requestId;
        controller?.abort();
        controller = new AbortController();

        list.setAttribute('aria-busy', 'true');
        if (loadingMarkup) list.innerHTML = loadingMarkup;

        try {
            const response = await fetch(targetUrl, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
                signal: controller.signal,
            });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            const html = await response.text();
            if (id !== requestId) return;
            list.innerHTML = html;
            const cleanUrl = new URL(targetUrl);
            cleanUrl.searchParams.delete('partial');
            syncLocation(cleanUrl);
            const hint = document.querySelector('[data-member-hint]');
            if (hint) {
                const total = list.querySelector('[data-member-results]')?.dataset.total;
                hint.textContent = total !== undefined
                    ? `${total} anggota ditemukan untuk filter saat ini.`
                    : 'Daftar anggota diperbarui.';
            }
        } catch (error) {
            if (error.name === 'AbortError') return;
            if (id !== requestId) return;
            list.innerHTML = errorMarkup;
            const hint = document.querySelector('[data-member-hint]');
            if (hint) hint.textContent = 'Gagal memuat daftar anggota.';
        } finally {
            if (id === requestId) list.removeAttribute('aria-busy');
        }
    };

    const load = () => {
        const params = new URLSearchParams();
        const query = searchInput?.value.trim() || '';
        const status = statusSelect?.value || 'all';
        if (query !== '') params.set('q', query);
        if (status !== 'all') params.set('status', status);
        swap(buildUrl(params));
    };

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        window.clearTimeout(debounce);
        load();
    });
    searchInput?.addEventListener('input', () => {
        window.clearTimeout(debounce);
        debounce = window.setTimeout(load, 280);
    });
    statusSelect?.addEventListener('change', () => {
        window.clearTimeout(debounce);
        load();
    });

    list.addEventListener('click', (event) => {
        const retry = event.target.closest('[data-member-retry]');
        if (retry) {
            event.preventDefault();
            load();
            return;
        }

        const link = event.target.closest('a[href]');
        if (!link) return;
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

        const target = new URL(link.href, window.location.origin);
        if (!target.searchParams.has('m_page')) return;
        event.preventDefault();
        swap(target);
    });
}

/* ------------------------------------------------------------------ */
/* Panel detail anggota (dialog aksesibel, fallback ke halaman detail) */
/* ------------------------------------------------------------------ */
function initMemberPanel() {
    const dialog = document.querySelector('[data-member-panel]');
    if (!dialog) return;

    const content = dialog.querySelector('[data-member-panel-content]');
    const footer = dialog.querySelector('[data-member-panel-footer]');
    const closeButton = dialog.querySelector('[data-panel-close]');
    const loadingTemplate = dialog.querySelector('template[data-panel-loading]');
    const errorTemplate = dialog.querySelector('template[data-panel-error]');
    if (!content) return;

    let opener = null;
    let controller = null;

    const closeDialog = () => {
        if (typeof dialog.close === 'function' && dialog.open) {
            dialog.close();
        } else {
            dialog.removeAttribute('open');
        }
        opener?.focus?.();
    };

    const open = async (trigger) => {
        opener = trigger;
        controller?.abort();
        controller = new AbortController();

        content.innerHTML = loadingTemplate?.innerHTML || '';
        if (footer) {
            footer.innerHTML = '';
            footer.classList.add('hidden');
        }
        content.setAttribute('aria-busy', 'true');

        if (typeof dialog.showModal === 'function') {
            if (!dialog.open) dialog.showModal();
        } else {
            dialog.setAttribute('open', '');
        }
        closeButton?.focus();

        const url = new URL(trigger.getAttribute('href'), window.location.origin);
        url.searchParams.set('partial', 'panel');
        const period = new URL(window.location.href).searchParams.get('period');
        if (period) url.searchParams.set('period', period);

        try {
            const response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
                signal: controller.signal,
            });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            content.innerHTML = await response.text();
            const actions = content.querySelector('[data-member-panel-actions]');
            if (footer && actions) {
                footer.innerHTML = '';
                footer.append(actions.content.cloneNode(true));
                footer.classList.remove('hidden');
                actions.remove();
            }
        } catch (error) {
            if (error.name === 'AbortError') return;
            content.innerHTML = errorTemplate?.innerHTML || '';
        } finally {
            content.removeAttribute('aria-busy');
        }
    };

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-member-trigger]');
        if (!trigger) return;
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return;
        event.preventDefault();
        open(trigger);
    });

    closeButton?.addEventListener('click', closeDialog);
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) closeDialog();
    });
    dialog.addEventListener('close', () => {
        opener?.focus?.();
    });
    content.addEventListener('click', (event) => {
        if (event.target.closest('[data-panel-retry]') && opener) {
            event.preventDefault();
            open(opener);
        }
    });
}

/* ------------------------------------------------------------------ */
/* Inisialisasi                                                        */
/* ------------------------------------------------------------------ */
const bootPublicDashboard = () => {
    initPublicHeader();
    initReveal();
    initParallax();
    initHeroGallery();
    initGalleryLightbox();
    document.querySelectorAll('[data-carousel]').forEach((root) => initCarousel(root));
    initMemberFilters();
    initMemberPanel();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootPublicDashboard);
} else {
    bootPublicDashboard();
}
