/**
 * Interactividade dinâmica do Site Público do Centro de Formação (resources/js/site.js).
 *
 * Responsável por:
 * - Revelação suave no scroll, contadores animados e scroll-spy na navegação;
 * - Carrossel interactivo de cursos em destaque no Hero;
 * - Pesquisa instantânea, filtro por área formativa e ordenação do catálogo;
 * - Modal animado de detalhes do curso;
 * - Selecção rápida de curso/turno com pré-visualização dinâmica no formulário;
 * - Consulta assíncrona do estado da inscrição (código + BI);
 * - Pesquisa assíncrona de finalistas com geração de links de certificado e verificação.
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

/**
 * Constrói um alerta visual consistente com `<x-site-alert>` (sucesso, erro, aviso ou informação).
 */
function buildSiteAlert(type, title, message, items = []) {
    const variants = {
        success: {
            container: 'border-emerald-200 bg-emerald-50 text-emerald-900',
            iconWrap: 'bg-emerald-100 text-emerald-700',
            close: 'text-emerald-700 hover:bg-emerald-100',
            role: 'status',
            iconPath: '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline>',
        },
        error: {
            container: 'border-red-200 bg-red-50 text-red-900',
            iconWrap: 'bg-red-100 text-red-700',
            close: 'text-red-700 hover:bg-red-100',
            role: 'alert',
            iconPath: '<circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line>',
        },
        warning: {
            container: 'border-amber-200 bg-amber-50 text-amber-900',
            iconWrap: 'bg-amber-100 text-amber-700',
            close: 'text-amber-700 hover:bg-amber-100',
            role: 'alert',
            iconPath: '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line>',
        },
        info: {
            container: 'border-zinc-200 bg-zinc-50 text-zinc-900',
            iconWrap: 'bg-zinc-200/80 text-zinc-800',
            close: 'text-zinc-700 hover:bg-zinc-200/70',
            role: 'status',
            iconPath: '<circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line>',
        },
    };

    const variant = variants[type] || variants.info;
    const wrapper = createElement(
        'div',
        `flex items-start gap-3 rounded-2xl border p-4 text-sm shadow-xs ${variant.container}`
    );
    wrapper.setAttribute('data-site-alert', '');
    wrapper.setAttribute('role', variant.role);

    const iconWrap = createElement(
        'span',
        `mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-xl ${variant.iconWrap}`
    );
    iconWrap.setAttribute('aria-hidden', 'true');
    iconWrap.innerHTML = `<svg class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">${variant.iconPath}</svg>`;

    const body = createElement('div', 'min-w-0 flex-1');
    if (title) {
        body.appendChild(createElement('p', 'font-semibold leading-snug', title));
    }
    if (message) {
        body.appendChild(createElement('p', `${title ? 'mt-1 ' : ''}leading-relaxed`, message));
    }
    if (Array.isArray(items) && items.length > 0) {
        const list = createElement('ul', 'mt-2 list-disc space-y-1 pl-5 text-xs leading-relaxed sm:text-sm');
        items.forEach((item) => {
            list.appendChild(createElement('li', '', item));
        });
        body.appendChild(list);
    }

    const closeBtn = createElement(
        'button',
        `inline-flex size-7 shrink-0 items-center justify-center rounded-lg transition ${variant.close}`
    );
    closeBtn.type = 'button';
    closeBtn.setAttribute('data-alert-close', '');
    closeBtn.setAttribute('aria-label', 'Fechar alerta');
    closeBtn.innerHTML = '<svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 6 6 18"></path><path d="m6 6 12 12"></path></svg>';
    closeBtn.addEventListener('click', () => wrapper.remove());

    wrapper.appendChild(iconWrap);
    wrapper.appendChild(body);
    wrapper.appendChild(closeBtn);

    return wrapper;
}

function initDismissibleAlerts() {
    document.addEventListener('click', (event) => {
        const closeBtn = event.target.closest('[data-alert-close]');
        if (!closeBtn) {
            return;
        }
        closeBtn.closest('[data-site-alert]')?.remove();
    });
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
            durationEl.textContent = course.duration_label || `${course.duration} Semanas`;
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
    const filterButtons = Array.from(document.querySelectorAll('[data-area-filter]'));
    const countLabel = document.querySelector('[data-courses-count]');
    const emptyState = document.querySelector('[data-courses-empty]');
    const resetBtn = document.querySelector('[data-reset-course-filters]');
    const heroSearchForm = document.querySelector('[data-hero-search-form]');
    const heroSearchInput = document.querySelector('[data-hero-search-input]');

    let activeAreaFilter = 'all';

    const updateFilterButtonStyles = () => {
        filterButtons.forEach((btn) => {
            const isSelected = btn.getAttribute('data-area-filter') === activeAreaFilter;
            btn.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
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
            const area = card.getAttribute('data-area') || 'diversos';

            const matchesTerm = term === '' || name.includes(term) || description.includes(term);
            const matchesArea = activeAreaFilter === 'all' || area === activeAreaFilter;

            const isVisible = matchesTerm && matchesArea;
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
            activeAreaFilter = btn.getAttribute('data-area-filter') || 'all';
            updateFilterButtonStyles();
            applyCatalogFilters();
        });
    });

    resetBtn?.addEventListener('click', () => {
        activeAreaFilter = 'all';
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
    const sideCourseOptions = Array.from(document.querySelectorAll('[data-select-course-option]'));

    const syncSideCourseOptions = (selectedId) => {
        sideCourseOptions.forEach((btn) => {
            const isSelected = selectedId !== '' && btn.getAttribute('data-select-course-option') === String(selectedId);
            btn.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
            btn.className = isSelected
                ? 'group block w-full rounded-2xl border border-white/40 bg-white/10 p-4 text-left shadow-xs transition'
                : 'group block w-full rounded-2xl border border-white/10 bg-white/[0.04] p-4 text-left transition hover:border-white/25 hover:bg-white/[0.08]';
        });
    };

    const getSelectedShift = () => {
        const checked = shiftRadios.find((radio) => radio.checked);
        return checked ? checked.value : 'Manhã';
    };

    const renderEnrollmentSummary = (animate = false) => {
        if (!courseSelect || !summaryTitle) {
            return;
        }

        const course = coursesMap.get(String(courseSelect.value));
        syncSideCourseOptions(String(courseSelect.value || ''));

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
            summaryDuration.textContent = course.duration_label || `${course.duration} Semanas`;
        }

        if (animate && summaryCard) {
            summaryCard.classList.remove('site-highlight-pulse');
            void summaryCard.offsetWidth;
            summaryCard.classList.add('site-highlight-pulse');
        }
    };

    const enrollBaseUrl = document.querySelector('[data-enroll-base-url]')?.getAttribute('data-enroll-base-url') || '/pre-inscricao';

    const selectCourseForEnrollment = (courseId) => {
        if (!courseSelect) {
            const targetUrl = new URL(enrollBaseUrl, window.location.origin);
            targetUrl.searchParams.set('course_id', String(courseId));
            window.location.href = targetUrl.toString();
            return;
        }

        courseSelect.value = String(courseId);
        renderEnrollmentSummary(true);

        const nameInput = document.getElementById('enroll_name');
        if (nameInput && !nameInput.value) {
            setTimeout(() => nameInput.focus({ preventScroll: true }), 250);
        }
    };

    courseSelect?.addEventListener('change', () => renderEnrollmentSummary(true));
    shiftRadios.forEach((radio) => {
        radio.addEventListener('change', () => renderEnrollmentSummary(false));
    });
    sideCourseOptions.forEach((btn) => {
        btn.addEventListener('click', () => {
            const courseId = btn.getAttribute('data-select-course-option');
            if (courseId) {
                selectCourseForEnrollment(courseId);
            }
        });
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

    // Sincronização dinâmica de placeholder e texto auxiliar consoante o tipo de documento seleccionado
    const documentTypeSelect = document.querySelector('[data-document-type-select]');
    const documentNumberInput = document.querySelector('[data-document-number-input]');
    const documentHintEl = document.querySelector('[data-document-hint]');

    if (documentTypeSelect && documentNumberInput) {
        let placeholders = {};
        let hints = {};

        try {
            placeholders = JSON.parse(documentTypeSelect.getAttribute('data-document-placeholders') || '{}');
            hints = JSON.parse(documentTypeSelect.getAttribute('data-document-hints') || '{}');
        } catch {
            placeholders = {};
            hints = {};
        }

        const syncDocumentField = () => {
            const selectedType = documentTypeSelect.value || 'bi';
            if (placeholders[selectedType]) {
                documentNumberInput.placeholder = placeholders[selectedType];
            }
            if (documentHintEl && hints[selectedType]) {
                documentHintEl.textContent = hints[selectedType];
            }
        };

        documentTypeSelect.addEventListener('change', syncDocumentField);
        syncDocumentField();
    }

    // Validação com alerta visual na inscrição e prevenção de submissão duplicada
    const enrollmentForm = document.querySelector('[data-enrollment-form]');
    const enrollmentClientAlert = document.querySelector('[data-enrollment-client-alert]');

    enrollmentForm?.addEventListener('submit', (event) => {
        const requiredFields = [
            { selector: '[name="name"]', label: 'Informe o seu nome completo.' },
            { selector: '[name="document_type"]', label: 'Seleccione o tipo de documento de identificação.' },
            { selector: '[name="number_of_identify"]', label: 'Informe o número do documento de identificação.' },
            { selector: '[name="gender"]', label: 'Seleccione o género.' },
            { selector: '[name="email"]', label: 'Informe o seu endereço de email.' },
            { selector: '[name="phone"]', label: 'Informe o seu número de contacto.' },
            { selector: '[name="course_id"]', label: 'Seleccione o curso pretendido.' },
        ];

        const missingMessages = [];
        let firstInvalidEl = null;

        requiredFields.forEach(({ selector, label }) => {
            const field = enrollmentForm.querySelector(selector);
            if (!field) {
                return;
            }
            const value = String(field.value || '').trim();
            if (!value) {
                missingMessages.push(label);
                if (!firstInvalidEl) {
                    firstInvalidEl = field;
                }
            }
        });

        const hasSelectedShift = Boolean(enrollmentForm.querySelector('[name="shift"]:checked'));
        if (!hasSelectedShift) {
            missingMessages.push('Seleccione o turno preferencial.');
        }

        if (missingMessages.length > 0) {
            event.preventDefault();

            if (enrollmentClientAlert) {
                enrollmentClientAlert.innerHTML = '';
                enrollmentClientAlert.classList.remove('hidden');
                enrollmentClientAlert.appendChild(
                    buildSiteAlert(
                        'error',
                        'Preencha os campos obrigatórios antes de submeter:',
                        '',
                        missingMessages
                    )
                );
                enrollmentClientAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }

            firstInvalidEl?.focus({ preventScroll: true });
            return;
        }

        if (enrollmentClientAlert) {
            enrollmentClientAlert.innerHTML = '';
            enrollmentClientAlert.classList.add('hidden');
        }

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
            modalDuration.textContent = course.duration_label || `${course.duration} Semanas`;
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
    const alertBox = document.querySelector('[data-lookup-alert]');
    const serverAlerts = document.querySelector('[data-lookup-server-alerts]');
    const resultsBox = document.querySelector('[data-lookup-results]');
    const submitBtn = document.querySelector('[data-lookup-submit]');

    if (!form || !alertBox || !resultsBox) {
        return;
    }

    const statusBadgeClass = (status) => {
        switch (status) {
            case 'Matriculado':
            case 'Pago':
                return 'bg-emerald-100 text-emerald-800 ring-1 ring-emerald-200';
            case 'Lista de Espera':
            case 'Pendente':
                return 'bg-amber-100 text-amber-800 ring-1 ring-amber-200';
            case 'Cancelado':
                return 'bg-red-100 text-red-800 ring-1 ring-red-200';
            default:
                return 'bg-zinc-100 text-zinc-800 ring-1 ring-zinc-200';
        }
    };

    const showLookupAlert = (type, title, message) => {
        if (serverAlerts) {
            serverAlerts.innerHTML = '';
        }
        alertBox.innerHTML = '';
        alertBox.classList.remove('hidden');
        alertBox.appendChild(buildSiteAlert(type, title, message));
    };

    const clearResults = () => {
        resultsBox.innerHTML = '';
        resultsBox.classList.add('hidden');
    };

    const renderResults = (items, successMessage) => {
        showLookupAlert(
            'success',
            items.length === 1 ? 'Inscrição encontrada' : `${items.length} inscrições encontradas`,
            successMessage || 'Consulte abaixo os detalhes e o estado actual da sua candidatura.'
        );

        resultsBox.innerHTML = '';
        resultsBox.classList.remove('hidden');
        resultsBox.classList.add('mt-6', 'space-y-4');

        items.forEach((data) => {
            const card = createElement('div', 'rounded-2xl border border-slate-200 bg-slate-50/70 p-5 text-slate-900');

            const header = createElement('div', 'flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-3.5');
            const titleWrap = createElement('div');
            titleWrap.appendChild(createElement('p', 'font-mono text-xs font-semibold tracking-wider text-brand-600 uppercase', data.code));
            titleWrap.appendChild(createElement('h3', 'mt-0.5 text-base font-bold text-slate-950', data.name));

            const statusBadge = createElement(
                'span',
                `rounded-full px-3 py-1 text-xs font-semibold ${statusBadgeClass(data.status)}`,
                `Estado: ${data.status}`
            );
            header.appendChild(titleWrap);
            header.appendChild(statusBadge);
            card.appendChild(header);

            const details = createElement('dl', 'mt-4 grid grid-cols-1 gap-3 text-xs sm:grid-cols-4');
            const addDetail = (label, value) => {
                const item = createElement('div', 'rounded-xl border border-slate-200/80 bg-white p-3');
                item.appendChild(createElement('dt', 'text-slate-500', label));
                item.appendChild(createElement('dd', 'mt-1 font-semibold text-slate-950', value));
                details.appendChild(item);
            };

            addDetail('Curso', data.course_name);
            addDetail('Carga Horária', data.course_duration_label || `${data.course_duration} Semanas`);
            addDetail('Turno Preferencial', data.shift);
            addDetail('Data de Submissão', data.submitted_at || '—');
            card.appendChild(details);

            card.appendChild(
                createElement('p', 'mt-4 rounded-xl bg-white p-3.5 text-xs leading-relaxed text-slate-700 ring-1 ring-slate-200/80', data.next_step)
            );
            resultsBox.appendChild(card);
        });
    };

    const setLoading = (isLoading) => {
        if (!submitBtn) {
            return;
        }
        submitBtn.disabled = isLoading;
        const labelSpan = submitBtn.querySelector('span');
        if (labelSpan) {
            labelSpan.textContent = isLoading ? 'A consultar...' : 'Consultar';
        } else {
            submitBtn.textContent = isLoading ? 'A consultar...' : 'Consultar';
        }
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const url = form.getAttribute('data-lookup-url') || form.getAttribute('action');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const queryInput = form.querySelector('[name="query"]');
        const query = queryInput?.value.trim() || '';

        if (!query) {
            clearResults();
            showLookupAlert(
                'warning',
                'Campo obrigatório',
                'Digite o código da inscrição (ex.: INS-0001) ou o número do documento de identificação para consultar.'
            );
            queryInput?.focus();
            return;
        }

        setLoading(true);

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
                clearResults();
                const firstFieldError = payload.errors
                    ? Object.values(payload.errors).flat()[0]
                    : null;
                const title = response.status === 404
                    ? 'Nenhuma inscrição encontrada'
                    : (response.status === 422 ? 'Formato inválido' : 'Não foi possível consultar');

                showLookupAlert(
                    'error',
                    title,
                    firstFieldError || payload.message || 'Não foi possível consultar a inscrição neste momento.'
                );
                return;
            }

            const results = Array.isArray(payload.enrollments) && payload.enrollments.length > 0
                ? payload.enrollments
                : (payload.enrollment ? [payload.enrollment] : []);

            if (results.length > 0) {
                renderResults(results, payload.message);
            } else {
                clearResults();
                showLookupAlert(
                    'error',
                    'Nenhuma inscrição encontrada',
                    'Não encontrámos nenhuma inscrição com os dados indicados.'
                );
            }
        } catch {
            clearResults();
            showLookupAlert(
                'error',
                'Erro de ligação',
                'Não foi possível contactar o servidor. Verifique a sua ligação à internet e tente novamente.'
            );
        } finally {
            setLoading(false);
        }
    });
}

/**
 * Inicializa a pesquisa assíncrona de finalistas na página pública (`/finalistas`),
 * apresentando os cartões de resultados com botões de impressão do certificado e verificação.
 */
function initGraduateLookup() {
    const form = document.querySelector('[data-graduate-lookup-form]');
    const alertBox = document.querySelector('[data-graduate-alert]');
    const serverAlerts = document.querySelector('[data-graduate-server-alerts]');
    const resultsBox = document.querySelector('[data-graduate-results]');
    const submitBtn = form?.querySelector('[data-graduate-submit]');

    if (!form || !alertBox || !resultsBox) {
        return;
    }

    const showGraduateAlert = (type, title, message) => {
        if (serverAlerts) {
            serverAlerts.innerHTML = '';
        }
        alertBox.innerHTML = '';
        alertBox.classList.remove('hidden');
        alertBox.appendChild(buildSiteAlert(type, title, message));
    };

    const clearResults = () => {
        resultsBox.innerHTML = '';
        resultsBox.classList.add('hidden');
    };

    const renderResults = (items, successMessage) => {
        showGraduateAlert(
            'success',
            items.length === 1 ? 'Finalista encontrado' : `${items.length} finalistas encontrados`,
            successMessage || 'Consulte abaixo o registo e clique em Imprimir Certificado.'
        );

        resultsBox.innerHTML = '';
        resultsBox.classList.remove('hidden');
        resultsBox.classList.add('mt-6', 'space-y-4');

        items.forEach((data) => {
            const card = createElement('div', 'rounded-2xl border border-slate-200 bg-slate-50/70 p-5 text-slate-900');

            const header = createElement('div', 'flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3.5');
            const titleWrap = createElement('div');
            titleWrap.appendChild(
                createElement('p', 'font-mono text-xs font-semibold tracking-wider text-brand-600 uppercase', `${data.certificate_code} • ${data.student_number}`)
            );
            titleWrap.appendChild(createElement('h3', 'mt-0.5 text-base font-bold text-slate-950', data.name));

            const badge = createElement(
                'span',
                'rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800 ring-1 ring-emerald-200',
                'Finalista Aprovado'
            );
            header.appendChild(titleWrap);
            header.appendChild(badge);
            card.appendChild(header);

            const details = createElement('dl', 'mt-4 grid grid-cols-1 gap-3 text-xs sm:grid-cols-4');
            const addDetail = (label, value) => {
                const item = createElement('div', 'rounded-xl border border-slate-200/80 bg-white p-3');
                item.appendChild(createElement('dt', 'text-slate-500', label));
                item.appendChild(createElement('dd', 'mt-1 font-semibold text-slate-950', value));
                details.appendChild(item);
            };

            addDetail('Curso Concluído', data.course_name);
            addDetail('Carga Horária', data.course_duration_label || '—');
            addDetail('Turma', data.room_name || '—');
            addDetail('Conclusão', data.completed_at || '—');
            card.appendChild(details);

            const actions = createElement('div', 'mt-4 flex flex-wrap items-center justify-end gap-2.5');

            const verifyLink = createElement(
                'a',
                'inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100',
                'Verificar Autenticidade'
            );
            verifyLink.href = data.verify_url;
            verifyLink.target = '_blank';
            verifyLink.rel = 'noopener noreferrer';

            const printLink = createElement(
                'a',
                'inline-flex items-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-brand-700'
            );
            printLink.href = data.print_url;
            printLink.target = '_blank';
            printLink.rel = 'noopener noreferrer';
            printLink.innerHTML = '<svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect width="12" height="8" x="6" y="14"></rect></svg><span>Imprimir Certificado</span>';

            actions.appendChild(verifyLink);
            actions.appendChild(printLink);
            card.appendChild(actions);

            resultsBox.appendChild(card);
        });
    };

    const setLoading = (isLoading) => {
        if (!submitBtn) {
            return;
        }
        submitBtn.disabled = isLoading;
        const labelSpan = submitBtn.querySelector('span');
        if (labelSpan) {
            labelSpan.textContent = isLoading ? 'A pesquisar...' : 'Pesquisar';
        } else {
            submitBtn.textContent = isLoading ? 'A pesquisar...' : 'Pesquisar';
        }
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const url = form.getAttribute('data-graduate-lookup-url') || form.getAttribute('action');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const queryInput = form.querySelector('[name="query"]');
        const query = queryInput?.value.trim() || '';

        if (query.length < 3) {
            clearResults();
            showGraduateAlert(
                'warning',
                'Pesquisa inválida',
                'Informe pelo menos 3 caracteres (nome do finalista, nº de estudante, BI ou código do certificado).'
            );
            queryInput?.focus();
            return;
        }

        setLoading(true);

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
                clearResults();
                const firstFieldError = payload.errors
                    ? Object.values(payload.errors).flat()[0]
                    : null;
                const title = response.status === 404
                    ? 'Nenhum finalista encontrado'
                    : (response.status === 422 ? 'Dados inválidos' : 'Não foi possível pesquisar');

                showGraduateAlert(
                    'error',
                    title,
                    firstFieldError || payload.message || 'Não foi possível pesquisar finalistas neste momento.'
                );
                return;
            }

            const results = Array.isArray(payload.graduates) && payload.graduates.length > 0
                ? payload.graduates
                : (payload.graduate ? [payload.graduate] : []);

            if (results.length > 0) {
                renderResults(results, payload.message);
            } else {
                clearResults();
                showGraduateAlert(
                    'error',
                    'Nenhum finalista encontrado',
                    'Não encontrámos nenhum finalista com os dados indicados.'
                );
            }
        } catch {
            clearResults();
            showGraduateAlert(
                'error',
                'Erro de ligação',
                'Não foi possível contactar o servidor. Verifique a sua ligação à internet e tente novamente.'
            );
        } finally {
            setLoading(false);
        }
    });
}

/**
 * Liga os botões de impressão do site público (`[data-print-trigger]`) à acção `window.print()`.
 */
function initPrintTriggers() {
    document.addEventListener('click', (event) => {
        if (!event.target.closest('[data-print-trigger]')) {
            return;
        }
        window.print();
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initMobileMenu();
    initDismissibleAlerts();
    initPrintTriggers();
    initScrollEffects();
    initUppercaseInputs();
    const coursesList = loadCoursesData();
    const { selectCourseForEnrollment } = initCatalogAndEnrollment(coursesList);
    initHeroCarousel(coursesList, selectCourseForEnrollment);
    initEnrollmentLookup();
    initGraduateLookup();
});
