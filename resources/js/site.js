/**
 * Interactividade dinâmica do Site Público do Centro de Formação (resources/js/site.js).
 *
 * Responsável por:
 * - Revelação suave no scroll, contadores animados e scroll-spy na navegação;
 * - Carrossel interactivo de cursos em destaque no Hero;
 * - Pesquisa instantânea, filtro por carga horária e ordenação do catálogo;
 * - Modal animado de detalhes do curso;
 * - Selecção rápida de curso/turno com pré-visualização dinâmica no formulário;
 * - Consulta assíncrona do estado da inscrição (código + BI).
 */

function createElement(tag, className, text) {
    const el = document.createElement(tag);
    if (className) {
        el.className = className;
    }
    if (text !== undefined) {
        el.textContent = text;
    }
    return el;
}

function initMobileMenu() {
    const toggle = document.querySelector('[data-mobile-menu-toggle]');
    const menu = document.querySelector('[data-mobile-menu]');

    if (!toggle || !menu) {
        return;
    }

    const openIcon = toggle.querySelector('[data-icon-open]');
    const closeIcon = toggle.querySelector('[data-icon-close]');

    const setOpen = (isOpen) => {
        menu.classList.toggle('hidden', !isOpen);
        toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        openIcon?.classList.toggle('hidden', isOpen);
        closeIcon?.classList.toggle('hidden', !isOpen);
    };

    toggle.addEventListener('click', () => {
        const isCurrentlyOpen = toggle.getAttribute('aria-expanded') === 'true';
        setOpen(!isCurrentlyOpen);
    });

    menu.querySelectorAll('[data-mobile-link]').forEach((link) => {
        link.addEventListener('click', () => setOpen(false));
    });
}

function initScrollEffects() {
    const revealItems = Array.from(document.querySelectorAll('[data-reveal]'));

    if ('IntersectionObserver' in window && revealItems.length > 0) {
        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        const delay = Number(entry.target.getAttribute('data-reveal-delay') || '0');
                        if (delay > 0) {
                            entry.target.style.transitionDelay = `${delay}ms`;
                        }
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.1, rootMargin: '0px 0px -30px 0px' }
        );

        revealItems.forEach((item) => observer.observe(item));
    } else {
        revealItems.forEach((item) => item.classList.add('is-visible'));
    }

    // Contadores numéricos animados
    const counters = Array.from(document.querySelectorAll('[data-count-up]'));
    if ('IntersectionObserver' in window && counters.length > 0) {
        const counterObserver = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) {
                        return;
                    }
                    const el = entry.target;
                    const target = Number(el.getAttribute('data-count-up') || '0');
                    const suffix = el.getAttribute('data-count-suffix') || '';
                    const duration = 700;
                    const start = performance.now();

                    const step = (now) => {
                        const progress = Math.min((now - start) / duration, 1);
                        const eased = 1 - Math.pow(1 - progress, 3);
                        const value = Math.round(target * eased);
                        el.textContent = `${value.toLocaleString('pt-PT')}${suffix}`;
                        if (progress < 1) {
                            requestAnimationFrame(step);
                        }
                    };

                    requestAnimationFrame(step);
                    counterObserver.unobserve(el);
                });
            },
            { threshold: 0.3 }
        );

        counters.forEach((el) => counterObserver.observe(el));
    }

    // Scroll-spy nos links de navegação desktop
    const navLinks = Array.from(document.querySelectorAll('[data-nav-section]'));
    if (navLinks.length === 0) {
        return;
    }

    const sections = navLinks
        .map((link) => ({
            link,
            section: document.getElementById(link.getAttribute('data-nav-section') || ''),
        }))
        .filter((item) => item.section);

    if (sections.length === 0) {
        return;
    }

    const setActiveLink = (activeId) => {
        sections.forEach(({ link }) => {
            const isMatch = link.getAttribute('data-nav-section') === activeId;
            link.classList.toggle('bg-brand-50', isMatch);
            link.classList.toggle('text-brand-700', isMatch);
            link.classList.toggle('text-slate-600', !isMatch);
        });
    };

    const spyObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    setActiveLink(entry.target.id);
                }
            });
        },
        { rootMargin: '-35% 0px -55% 0px' }
    );

    sections.forEach(({ section }) => spyObserver.observe(section));
}

function initUppercaseInputs() {
    document.querySelectorAll('[data-uppercase-input]').forEach((input) => {
        input.addEventListener('input', () => {
            const start = input.selectionStart;
            const end = input.selectionEnd;
            input.value = input.value.toUpperCase();
            if (start !== null && end !== null) {
                input.setSelectionRange(start, end);
            }
        });
    });
}

/**
 * Lê o bloco JSON `#site-courses-data` injectado pela vista Blade.
 * Cada objecto da lista contém `id`, `name`, `description`, `duration` e `image`
 * (URL público da capa gerado no servidor por `Course::coverImageUrl()`).
 */
function loadCoursesData() {
    const scriptTag = document.getElementById('site-courses-data');
    if (!scriptTag) {
        return [];
    }

    try {
        const list = JSON.parse(scriptTag.textContent || '[]');
        return Array.isArray(list) ? list : [];
    } catch {
        return [];
    }
}

function initHeroCarousel(coursesList, onSelectCourse) {
    const container = document.querySelector('[data-hero-carousel]');
    if (!container || coursesList.length === 0) {
        return;
    }

    const imgEl = container.querySelector('[data-carousel-image]');
    const durationEl = container.querySelector('[data-carousel-duration]');
    const titleEl = container.querySelector('[data-carousel-title]');
    const descEl = container.querySelector('[data-carousel-description]');
    const indexEl = container.querySelector('[data-carousel-index]');
    const prevBtn = container.querySelector('[data-carousel-prev]');
    const nextBtn = container.querySelector('[data-carousel-next]');
    const enrollBtn = container.querySelector('[data-carousel-enroll]');
    const dotsWrap = container.querySelector('[data-carousel-dots]');

    const featured = coursesList.slice(0, 6);
    let current = 0;
    let timer = null;

    const renderDots = () => {
        if (!dotsWrap) {
            return;
        }
        dotsWrap.innerHTML = '';
        featured.forEach((course, idx) => {
            const dot = createElement(
                'button',
                idx === current
                    ? 'h-1.5 w-7 rounded-full bg-white transition-all'
                    : 'h-1.5 w-2 rounded-full bg-white/35 transition-all hover:bg-white/60'
            );
            dot.type = 'button';
            dot.setAttribute('aria-label', `Ver curso ${course.name}`);
            dot.addEventListener('click', () => {
                current = idx;
                renderSlide();
                restartTimer();
            });
            dotsWrap.appendChild(dot);
        });
    };

    const renderSlide = () => {
        const course = featured[current];
        if (!course) {
            return;
        }

        // Troca o `src` e o texto alternativo da imagem principal do carrossel
        // pela capa do curso actualmente em destaque.
        if (imgEl) {
            imgEl.src = course.image;
            imgEl.alt = course.name;
        }
        if (durationEl) {
            durationEl.textContent = `${course.duration} Horas`;
        }
        if (titleEl) {
            titleEl.textContent = course.name;
        }
        if (descEl) {
            descEl.textContent = course.description;
        }
        if (indexEl) {
            indexEl.textContent = `${String(current + 1).padStart(2, '0')} / ${String(featured.length).padStart(2, '0')}`;
        }
        renderDots();
    };

    const step = (delta) => {
        current = (current + delta + featured.length) % featured.length;
        renderSlide();
    };

    const restartTimer = () => {
        if (timer) {
            clearInterval(timer);
        }
        if (featured.length > 1) {
            timer = setInterval(() => step(1), 5000);
        }
    };

    prevBtn?.addEventListener('click', () => {
        step(-1);
        restartTimer();
    });

    nextBtn?.addEventListener('click', () => {
        step(1);
        restartTimer();
    });

    enrollBtn?.addEventListener('click', () => {
        const course = featured[current];
        if (course && typeof onSelectCourse === 'function') {
            onSelectCourse(course.id);
        }
    });

    container.addEventListener('mouseenter', () => {
        if (timer) {
            clearInterval(timer);
        }
    });

    container.addEventListener('mouseleave', restartTimer);

    renderSlide();
    restartTimer();
}

function initCatalogAndEnrollment(coursesList) {
    const coursesMap = new Map(coursesList.map((course) => [String(course.id), course]));

    const grid = document.querySelector('[data-courses-grid]');
    const cards = grid ? Array.from(grid.querySelectorAll('[data-course-card]')) : [];
    const searchInput = document.querySelector('[data-course-search]');
    const sortSelect = document.querySelector('[data-course-sort]');
    const filterButtons = Array.from(document.querySelectorAll('[data-duration-filter]'));
    const countLabel = document.querySelector('[data-courses-count]');
    const emptyState = document.querySelector('[data-courses-empty]');
    const resetBtn = document.querySelector('[data-reset-course-filters]');
    const heroSearchForm = document.querySelector('[data-hero-search-form]');
    const heroSearchInput = document.querySelector('[data-hero-search-input]');

    let activeDurationFilter = 'all';

    const updateFilterButtonStyles = () => {
        filterButtons.forEach((btn) => {
            const isSelected = btn.getAttribute('data-duration-filter') === activeDurationFilter;
            btn.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
            btn.className = isSelected
                ? 'rounded-xl bg-brand-600 px-3.5 py-2 text-xs font-semibold text-white shadow-xs transition'
                : 'rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-100';
        });
    };

    const applyCatalogFilters = () => {
        if (!grid || cards.length === 0) {
            return;
        }

        const term = (searchInput?.value || '').trim().toLowerCase();
        const sortBy = sortSelect?.value || 'featured';
        const visibleCards = [];

        cards.forEach((card) => {
            const name = card.getAttribute('data-name') || '';
            const description = card.getAttribute('data-description') || '';
            const duration = Number(card.getAttribute('data-duration') || '0');

            const matchesTerm = term === '' || name.includes(term) || description.includes(term);

            let matchesDuration = true;
            if (activeDurationFilter === 'short') {
                matchesDuration = duration <= 40;
            } else if (activeDurationFilter === 'medium') {
                matchesDuration = duration > 40 && duration <= 80;
            } else if (activeDurationFilter === 'long') {
                matchesDuration = duration > 80;
            }

            const isVisible = matchesTerm && matchesDuration;
            card.classList.toggle('hidden', !isVisible);
            if (isVisible) {
                visibleCards.push(card);
            }
        });

        visibleCards.sort((a, b) => {
            if (sortBy === 'duration-asc') {
                return Number(a.getAttribute('data-duration')) - Number(b.getAttribute('data-duration'));
            }
            if (sortBy === 'duration-desc') {
                return Number(b.getAttribute('data-duration')) - Number(a.getAttribute('data-duration'));
            }
            if (sortBy === 'name-asc') {
                return (a.getAttribute('data-name') || '').localeCompare(b.getAttribute('data-name') || '', 'pt');
            }
            return Number(a.getAttribute('data-order')) - Number(b.getAttribute('data-order'));
        });

        visibleCards.forEach((card) => grid.appendChild(card));

        if (countLabel) {
            const total = visibleCards.length;
            countLabel.textContent = `A mostrar ${total} ${total === 1 ? 'curso' : 'cursos'}`;
        }

        emptyState?.classList.toggle('hidden', visibleCards.length > 0);
    };

    searchInput?.addEventListener('input', applyCatalogFilters);
    sortSelect?.addEventListener('change', applyCatalogFilters);

    filterButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            activeDurationFilter = btn.getAttribute('data-duration-filter') || 'all';
            updateFilterButtonStyles();
            applyCatalogFilters();
        });
    });

    resetBtn?.addEventListener('click', () => {
        activeDurationFilter = 'all';
        if (searchInput) {
            searchInput.value = '';
        }
        if (sortSelect) {
            sortSelect.value = 'featured';
        }
        updateFilterButtonStyles();
        applyCatalogFilters();
    });

    heroSearchForm?.addEventListener('submit', (event) => {
        event.preventDefault();
        if (searchInput && heroSearchInput) {
            searchInput.value = heroSearchInput.value.trim();
            applyCatalogFilters();
        }
        document.getElementById('cursos')?.scrollIntoView({ behavior: 'smooth' });
    });

    // Pré-visualização dinâmica do curso no formulário de inscrição
    const courseSelect = document.querySelector('[data-enrollment-course]');
    const shiftRadios = Array.from(document.querySelectorAll('[data-enrollment-shift]'));
    const summaryCard = document.querySelector('[data-enrollment-summary]');
    const summaryImageWrap = document.querySelector('[data-summary-image-wrap]');
    const summaryImage = document.querySelector('[data-summary-image]');
    const summaryTitle = document.querySelector('[data-summary-title]');
    const summaryDescription = document.querySelector('[data-summary-description]');
    const summaryDuration = document.querySelector('[data-summary-duration]');
    const summaryShift = document.querySelector('[data-summary-shift]');

    const getSelectedShift = () => {
        const checked = shiftRadios.find((radio) => radio.checked);
        return checked ? checked.value : 'Manhã';
    };

    const renderEnrollmentSummary = (animate = false) => {
        if (!courseSelect || !summaryTitle) {
            return;
        }

        const course = coursesMap.get(String(courseSelect.value));

        if (summaryShift) {
            summaryShift.textContent = getSelectedShift();
        }

        // Sem curso seleccionado: mantém o contentor da imagem de resumo oculto.
        if (!course) {
            summaryImageWrap?.classList.add('hidden');
            summaryTitle.textContent = 'Seleccione um curso no formulário';
            if (summaryDescription) {
                summaryDescription.textContent = 'Ao escolher o curso pretendido, verá aqui o resumo imediato da sua candidatura.';
            }
            if (summaryDuration) {
                summaryDuration.textContent = '—';
            }
            return;
        }

        // Com curso seleccionado: preenche a imagem de pré-visualização com a capa do curso e torna o contentor visível.
        if (summaryImage && summaryImageWrap) {
            summaryImage.src = course.image;
            summaryImage.alt = course.name;
            summaryImageWrap.classList.remove('hidden');
        }

        summaryTitle.textContent = course.name;
        if (summaryDescription) {
            summaryDescription.textContent = course.description;
        }
        if (summaryDuration) {
            summaryDuration.textContent = `${course.duration} Horas`;
        }

        if (animate && summaryCard) {
            summaryCard.classList.remove('site-highlight-pulse');
            void summaryCard.offsetWidth;
            summaryCard.classList.add('site-highlight-pulse');
        }
    };

    const selectCourseForEnrollment = (courseId) => {
        if (courseSelect) {
            courseSelect.value = String(courseId);
            renderEnrollmentSummary(true);
        }

        document.getElementById('inscricao')?.scrollIntoView({ behavior: 'smooth' });
        const nameInput = document.getElementById('enroll_name');
        if (nameInput && !nameInput.value) {
            setTimeout(() => nameInput.focus({ preventScroll: true }), 450);
        }
    };

    courseSelect?.addEventListener('change', () => renderEnrollmentSummary(true));
    shiftRadios.forEach((radio) => {
        radio.addEventListener('change', () => renderEnrollmentSummary(false));
    });
    renderEnrollmentSummary(false);

    document.querySelectorAll('[data-select-course]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const courseId = btn.getAttribute('data-select-course');
            if (courseId) {
                selectCourseForEnrollment(courseId);
            }
        });
    });

    // Evitar submissão duplicada
    const enrollmentForm = document.querySelector('[data-enrollment-form]');
    enrollmentForm?.addEventListener('submit', () => {
        const submitBtn = enrollmentForm.querySelector('[data-submit-btn]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'A submeter inscrição...';
        }
    });

    // Modal de Detalhes do Curso (apenas imagem, nome, descrição e carga horária)
    const modal = document.querySelector('[data-course-modal]');
    const closeModalBtns = document.querySelectorAll('[data-close-course-modal]');
    const modalImage = document.querySelector('[data-modal-image]');
    const modalDuration = document.querySelector('[data-modal-duration]');
    const modalTitle = document.querySelector('[data-modal-title]');
    const modalDescription = document.querySelector('[data-modal-description]');
    const modalEnrollBtn = document.querySelector('[data-modal-enroll-btn]');

    let currentModalCourseId = null;

    const openCourseModal = (courseId) => {
        const course = coursesMap.get(String(courseId));
        if (!modal || !course) {
            return;
        }

        currentModalCourseId = String(course.id);

        // Preenche a imagem de cabeçalho do modal com o URL da capa do curso escolhido.
        if (modalImage) {
            modalImage.src = course.image;
            modalImage.alt = course.name;
        }
        if (modalDuration) {
            modalDuration.textContent = `${course.duration} Horas`;
        }
        if (modalTitle) {
            modalTitle.textContent = course.name;
        }
        if (modalDescription) {
            modalDescription.textContent = course.description;
        }

        if (typeof modal.showModal === 'function') {
            modal.showModal();
        }
    };

    document.querySelectorAll('[data-open-course-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            openCourseModal(btn.getAttribute('data-open-course-modal'));
        });
    });

    closeModalBtns.forEach((btn) => {
        btn.addEventListener('click', () => modal?.close());
    });

    modal?.addEventListener('click', (event) => {
        if (event.target === modal) {
            modal.close();
        }
    });

    modalEnrollBtn?.addEventListener('click', () => {
        if (currentModalCourseId) {
            modal?.close();
            selectCourseForEnrollment(currentModalCourseId);
        }
    });

    return { selectCourseForEnrollment };
}

function initEnrollmentLookup() {
    const form = document.querySelector('[data-lookup-form]');
    const feedback = document.querySelector('[data-lookup-feedback]');
    const submitBtn = document.querySelector('[data-lookup-submit]');

    if (!form || !feedback) {
        return;
    }

    const renderError = (message) => {
        feedback.innerHTML = '';
        feedback.classList.remove('hidden');
        feedback.appendChild(
            createElement('div', 'rounded-xl border border-red-400/30 bg-red-500/15 px-4 py-3 text-sm text-red-100', message)
        );
    };

    const renderResults = (items) => {
        feedback.innerHTML = '';
        feedback.classList.remove('hidden');

        const list = createElement('div', 'space-y-3');

        items.forEach((data) => {
            const card = createElement('div', 'rounded-2xl border border-slate-700 bg-slate-900/95 p-5 text-slate-100');

            const header = createElement('div', 'flex flex-wrap items-center justify-between gap-2 border-b border-slate-800 pb-3.5');
            const titleWrap = createElement('div');
            titleWrap.appendChild(createElement('p', 'font-mono text-xs font-semibold tracking-wider text-brand-400 uppercase', data.code));
            titleWrap.appendChild(createElement('h3', 'mt-0.5 text-base font-bold text-white', data.name));

            const statusBadge = createElement('span', 'rounded-full bg-brand-600/25 px-3 py-1 text-xs font-semibold text-brand-100 ring-1 ring-brand-400/40', `Estado: ${data.status}`);
            header.appendChild(titleWrap);
            header.appendChild(statusBadge);
            card.appendChild(header);

            const details = createElement('dl', 'mt-4 grid grid-cols-1 gap-3 text-xs sm:grid-cols-3');
            const addDetail = (label, value) => {
                const item = createElement('div', 'rounded-xl bg-slate-800/70 p-3');
                item.appendChild(createElement('dt', 'text-slate-400', label));
                item.appendChild(createElement('dd', 'mt-1 font-semibold text-white', value));
                details.appendChild(item);
            };

            addDetail('Curso', data.course_name);
            addDetail('Carga Horária', `${data.course_duration} Horas`);
            addDetail('Turno Preferencial', data.shift);
            card.appendChild(details);

            card.appendChild(createElement('p', 'mt-4 text-xs leading-relaxed text-slate-300', data.next_step));
            list.appendChild(card);
        });

        feedback.appendChild(list);
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const url = form.getAttribute('data-lookup-url');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const query = form.querySelector('[name="query"]')?.value.trim() || '';

        if (!query) {
            renderError('Digite o código da inscrição (ex.: INS-0001) ou o número do BI para consultar.');
            return;
        }

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'A consultar...';
        }

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ query }),
            });

            const payload = await response.json().catch(() => ({}));

            if (!response.ok) {
                const firstFieldError = payload.errors
                    ? Object.values(payload.errors).flat()[0]
                    : null;
                renderError(firstFieldError || payload.message || 'Não foi possível consultar a inscrição neste momento.');
                return;
            }

            const results = Array.isArray(payload.enrollments) && payload.enrollments.length > 0
                ? payload.enrollments
                : (payload.enrollment ? [payload.enrollment] : []);

            if (results.length > 0) {
                renderResults(results);
            }
        } catch {
            renderError('Erro de ligação ao servidor. Verifique a sua ligação e tente novamente.');
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Consultar';
            }
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initMobileMenu();
    initScrollEffects();
    initUppercaseInputs();
    const coursesList = loadCoursesData();
    const { selectCourseForEnrollment } = initCatalogAndEnrollment(coursesList);
    initHeroCarousel(coursesList, selectCourseForEnrollment);
    initEnrollmentLookup();
});
