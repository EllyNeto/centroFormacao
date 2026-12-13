/**
 * Motor de Navegação Instantânea (PJAX), Skeleton Loaders e Micro-Interacções
 * Centro de Formação Profissional — Design System Academia (public/js/academia-ui.js)
 *
 * Responsabilidades:
 * 1. Navegação instantânea entre separadores sem congelar o ecrã anterior nem mostrar ecrãs em branco.
 * 2. Exibição imediata (0ms) de Skeleton Loaders animados adaptados à estrutura de cada módulo
 *    (Dashboard, Listagens com/sem KPIs, Formulários, Detalhes e Relatórios).
 * 3. Substituição progressiva e suave pelos dados reais assim que o servidor responde,
 *    com carregamento automático de CSS/JS específicos da rota e re-hidratação via `cf:page-loaded`.
 * 4. Barra de pesquisa global (`/`), barra de progresso superior e contagem animada de KPIs.
 */
(function () {
    'use strict';

    var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var activeAbortController = null;
    var loadedScriptsMap = {};

    /**
     * Regista todos os scripts já presentes no documento inicial para evitar recarregamentos.
     */
    function indexInitialAssets() {
        document.querySelectorAll('script[src]').forEach(function (script) {
            var key = normalizeAssetPath(script.getAttribute('src'));
            if (key) {
                loadedScriptsMap[key] = true;
            }
        });
    }

    /**
     * Normaliza o caminho de um asset removendo domínio e query string (?v=...).
     */
    function normalizeAssetPath(rawUrl) {
        if (!rawUrl) {
            return '';
        }
        try {
            var u = new URL(rawUrl, window.location.origin);
            return u.pathname;
        } catch (e) {
            return rawUrl.split('?')[0];
        }
    }

    /**
     * Barra de progresso superior (#cfPageProgress).
     */
    function setProgressState(state) {
        var bar = document.getElementById('cfPageProgress');
        if (!bar) {
            return;
        }
        if (state === 'start') {
            bar.classList.remove('is-done');
            bar.classList.add('is-loading');
        } else {
            bar.classList.remove('is-loading');
            bar.classList.add('is-done');
            setTimeout(function () {
                bar.classList.remove('is-done');
            }, 260);
        }
    }

    /**
     * Limpa menus dropdown flutuantes e overlays do Select2 deixados pela página anterior.
     */
    function cleanupTransientOverlays() {
        document.querySelectorAll('body > .dropdown-menu.table-action-dropdown').forEach(function (el) {
            el.remove();
        });
        document.querySelectorAll('body > .select2-container--open').forEach(function (el) {
            el.remove();
        });
    }

    /**
     * Fecha o drawer móvel e a pesquisa global ao navegar.
     */
    function closeNavigationPopovers() {
        var wrapper = document.getElementById('main-wrapper');
        if (wrapper && window.innerWidth < 768) {
            wrapper.classList.remove('menu-toggle');
            var hamburger = document.querySelector('.hamburger');
            if (hamburger) {
                hamburger.classList.remove('is-active');
            }
        }
        var searchDropdown = document.getElementById('cfGlobalSearchResults');
        if (searchDropdown) {
            searchDropdown.classList.remove('is-open');
        }
    }

    /**
     * Determina o prefixo de módulo de um caminho para sincronizar instantaneamente o separador activo.
     */
    function resolveModuleKey(pathname) {
        var clean = (pathname || '/').replace(/\/+$/, '') || '/';
        if (clean === '/') {
            return 'dashboard';
        }
        if (clean.indexOf('/curso') === 0) return 'course';
        if (clean.indexOf('/sala') === 0) return 'classroom';
        if (clean.indexOf('/formador') === 0) return 'teacher';
        if (clean.indexOf('/turma') === 0) return 'room';
        if (clean.indexOf('/inscricao') === 0 || clean.indexOf('/inscricoes') === 0) return 'enrollment';
        if (clean.indexOf('/matricula') === 0) return 'registration';
        if (clean.indexOf('/formando') === 0) return 'student';
        if (clean.indexOf('/pagamento') === 0) return 'payment';
        if (clean.indexOf('/relatorio') === 0) return 'report';
        if (clean.indexOf('/utilizador') === 0) return 'user';
        return '';
    }

    /**
     * Actualiza optimista e instantaneamente o separador activo na Sidebar e na Bottom Nav móvel.
     */
    function syncActiveNavigation(targetUrl) {
        var targetPath;
        try {
            targetPath = new URL(targetUrl, window.location.origin).pathname;
        } catch (e) {
            return;
        }
        var targetKey = resolveModuleKey(targetPath);

        // 1. Sidebar Desktop / Drawer Mobile
        var sidebarItems = document.querySelectorAll('.dlabnav #menu > li');
        sidebarItems.forEach(function (li) {
            var anchor = li.querySelector('a[href]');
            if (!anchor) {
                return;
            }
            var linkKey = resolveModuleKey(new URL(anchor.href, window.location.origin).pathname);
            var isMatch = targetKey !== '' && linkKey === targetKey;
            li.classList.toggle('mm-active', isMatch);
            anchor.classList.toggle('mm-active', isMatch);
        });

        // 2. Barra de Navegação Inferior Mobile
        var bottomItems = document.querySelectorAll('.cf-mobile-bottom-nav .cf-bottom-nav-item');
        bottomItems.forEach(function (item) {
            var linkKey = resolveModuleKey(new URL(item.href, window.location.origin).pathname);
            var isMatch =
                linkKey === targetKey ||
                (linkKey === 'registration' && (targetKey === 'enrollment' || targetKey === 'student')) ||
                (linkKey === 'payment' && targetKey === 'report');
            item.classList.toggle('is-active', isMatch);
        });
    }

    /**
     * Determina o tipo estrutural do ecrã de destino para gerar o skeleton mais fiel possível.
     */
    function detectSkeletonKind(pathname) {
        var clean = (pathname || '/').replace(/\/+$/, '') || '/';
        if (clean === '/') {
            return 'dashboard';
        }
        if (clean.indexOf('/relatorio') === 0) {
            return 'report';
        }
        if (/\/(adicionar|criar|editar|create|edit)(\/|$)/i.test(clean)) {
            return 'form';
        }
        if (/\/(detalhes|ver|show)(\/|$)/i.test(clean) || /\/\d+$/.test(clean)) {
            return 'detail';
        }
        if (/^\/(pagamento|matricula|formando|turma|utilizador)/.test(clean)) {
            return 'list-metrics';
        }
        return 'list';
    }

    /**
     * Constrói o HTML do Skeleton Loader adequado ao layout do destino.
     */
    function buildSkeletonHtml(pathname) {
        var kind = detectSkeletonKind(pathname);

        if (kind === 'dashboard') {
            return (
                '<div class="content-body cf-skeleton-stage" aria-busy="true" aria-label="A carregar painel">' +
                '  <div class="container-fluid">' +
                '    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">' +
                '      <div><div class="cf-skel cf-skel-title mb-2"></div><div class="cf-skel cf-skel-subtitle"></div></div>' +
                '      <div class="d-flex gap-2"><div class="cf-skel cf-skel-btn"></div><div class="cf-skel cf-skel-btn"></div></div>' +
                '    </div>' +
                '    <div class="row g-3 mb-4">' +
                repeatHtml(4,
                    '<div class="col-6 col-xl-3">' +
                    '  <div class="cf-skel-card">' +
                    '    <div class="d-flex align-items-center gap-3">' +
                    '      <div class="cf-skel cf-skel-square"></div>' +
                    '      <div class="flex-grow-1"><div class="cf-skel cf-skel-line cf-w-55 mb-2"></div><div class="cf-skel cf-skel-kpi"></div></div>' +
                    '    </div>' +
                    '    <div class="d-flex justify-content-end mt-3"><div class="cf-skel cf-skel-line cf-w-35"></div></div>' +
                    '  </div>' +
                    '</div>'
                ) +
                '    </div>' +
                '    <div class="row g-3 mb-4">' +
                '      <div class="col-xl-5"><div class="cf-skel-card cf-skel-panel-lg">' +
                '        <div class="d-flex justify-content-between mb-3"><div class="cf-skel cf-skel-line cf-w-45"></div><div class="cf-skel cf-skel-pill"></div></div>' +
                '        <div class="cf-skel cf-skel-chart"></div>' +
                '      </div></div>' +
                '      <div class="col-xl-4"><div class="cf-skel-card cf-skel-panel-lg">' +
                '        <div class="d-flex justify-content-between mb-3"><div class="cf-skel cf-skel-line cf-w-55"></div><div class="cf-skel cf-skel-line cf-w-20"></div></div>' +
                repeatHtml(4,
                    '<div class="d-flex align-items-center gap-3 py-2">' +
                    '  <div class="cf-skel cf-skel-circle"></div>' +
                    '  <div class="flex-grow-1"><div class="cf-skel cf-skel-line cf-w-70 mb-2"></div><div class="cf-skel cf-skel-line-sm cf-w-45"></div></div>' +
                    '  <div class="cf-skel cf-skel-pill"></div>' +
                    '</div>'
                ) +
                '      </div></div>' +
                '      <div class="col-xl-3"><div class="cf-skel-card cf-skel-panel-lg">' +
                '        <div class="d-flex justify-content-between mb-3"><div class="cf-skel cf-skel-line cf-w-55"></div><div class="cf-skel cf-skel-line cf-w-25"></div></div>' +
                repeatHtml(3,
                    '<div class="d-flex align-items-start gap-2 py-2">' +
                    '  <div class="cf-skel cf-skel-dot mt-1"></div>' +
                    '  <div class="flex-grow-1"><div class="cf-skel cf-skel-line cf-w-50 mb-2"></div><div class="cf-skel cf-skel-line-sm cf-w-80"></div></div>' +
                    '</div>'
                ) +
                '      </div></div>' +
                '    </div>' +
                '    <div class="row g-3">' +
                repeatHtml(3,
                    '<div class="col-xl-4 col-md-6"><div class="cf-skel-card">' +
                    '  <div class="cf-skel cf-skel-line cf-w-50 mb-3"></div>' +
                    '  <div class="d-flex align-items-center gap-3">' +
                    '    <div class="cf-skel cf-skel-ring"></div>' +
                    '    <div class="flex-grow-1"><div class="cf-skel cf-skel-line cf-w-80 mb-2"></div><div class="cf-skel cf-skel-line cf-w-65 mb-2"></div><div class="cf-skel cf-skel-line cf-w-50"></div></div>' +
                    '  </div>' +
                    '</div></div>'
                ) +
                '    </div>' +
                '  </div>' +
                '</div>'
            );
        }

        if (kind === 'report') {
            return (
                '<div class="content-body cf-skeleton-stage" aria-busy="true" aria-label="A carregar relatório">' +
                '  <div class="container-fluid">' +
                '    <div class="cf-skel-card mb-4">' +
                '      <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">' +
                '        <div><div class="cf-skel cf-skel-title mb-2"></div><div class="cf-skel cf-skel-subtitle"></div></div>' +
                '        <div class="d-flex gap-2"><div class="cf-skel cf-skel-btn"></div><div class="cf-skel cf-skel-btn"></div></div>' +
                '      </div>' +
                '      <div class="row g-2">' +
                repeatHtml(4, '<div class="col-6 col-md-3"><div class="cf-skel cf-skel-input"></div></div>') +
                '      </div>' +
                '    </div>' +
                '    <div class="row g-3 mb-4">' +
                repeatHtml(4,
                    '<div class="col-6 col-xl-3"><div class="cf-skel-card">' +
                    '  <div class="cf-skel cf-skel-line cf-w-55 mb-2"></div><div class="cf-skel cf-skel-kpi"></div>' +
                    '</div></div>'
                ) +
                '    </div>' +
                '    <div class="cf-skel-card mb-4"><div class="cf-skel cf-skel-chart-tall"></div></div>' +
                buildTableRowsSkeleton(4) +
                '  </div>' +
                '</div>'
            );
        }

        if (kind === 'form') {
            return (
                '<div class="content-body cf-skeleton-stage" aria-busy="true" aria-label="A carregar formulário">' +
                '  <div class="container-fluid">' +
                '    <div class="cf-skel-card">' +
                '      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pb-3 mb-4 border-bottom">' +
                '        <div><div class="cf-skel cf-skel-title mb-2"></div><div class="cf-skel cf-skel-subtitle"></div></div>' +
                '        <div class="cf-skel cf-skel-btn"></div>' +
                '      </div>' +
                '      <div class="row g-4">' +
                repeatHtml(6,
                    '<div class="col-md-6">' +
                    '  <div class="cf-skel cf-skel-line-sm cf-w-35 mb-2"></div>' +
                    '  <div class="cf-skel cf-skel-input"></div>' +
                    '</div>'
                ) +
                '      </div>' +
                '      <div class="d-flex justify-content-end mt-4 pt-3 border-top">' +
                '        <div class="cf-skel cf-skel-btn"></div>' +
                '      </div>' +
                '    </div>' +
                '  </div>' +
                '</div>'
            );
        }

        if (kind === 'detail') {
            return (
                '<div class="content-body cf-skeleton-stage" aria-busy="true" aria-label="A carregar detalhes">' +
                '  <div class="container-fluid">' +
                '    <div class="cf-skel-card">' +
                '      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pb-3 mb-4 border-bottom">' +
                '        <div><div class="cf-skel cf-skel-title mb-2"></div><div class="cf-skel cf-skel-subtitle"></div></div>' +
                '        <div class="d-flex gap-2"><div class="cf-skel cf-skel-btn"></div><div class="cf-skel cf-skel-btn"></div></div>' +
                '      </div>' +
                '      <div class="cf-skel cf-skel-banner mb-4"></div>' +
                '      <div class="row g-3 mb-4">' +
                repeatHtml(4,
                    '<div class="col-md-6"><div class="cf-skel-subcard">' +
                    '  <div class="cf-skel cf-skel-line cf-w-45 mb-3"></div>' +
                    '  <div class="cf-skel cf-skel-line cf-w-80 mb-2"></div>' +
                    '  <div class="cf-skel cf-skel-line-sm cf-w-65"></div>' +
                    '</div></div>'
                ) +
                '      </div>' +
                buildTableRowsSkeleton(3, true) +
                '    </div>' +
                '  </div>' +
                '</div>'
            );
        }

        // Listagem com métricas no topo (Pagamentos, Matrículas, Turmas) ou listagem padrão
        var metricsStrip = kind === 'list-metrics'
            ? '<div class="row g-3 mb-4">' +
              repeatHtml(2,
                  '<div class="col-md-6"><div class="cf-skel-card d-flex justify-content-between align-items-center">' +
                  '  <div class="flex-grow-1"><div class="cf-skel cf-skel-line cf-w-45 mb-2"></div><div class="cf-skel cf-skel-kpi"></div></div>' +
                  '  <div class="cf-skel cf-skel-square"></div>' +
                  '</div></div>'
              ) +
              '</div>'
            : '';

        var filterStrip = kind === 'list-metrics'
            ? '<div class="row g-2 mb-4">' +
              repeatHtml(4, '<div class="col-6 col-md-3"><div class="cf-skel cf-skel-input"></div></div>') +
              '</div>'
            : '<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">' +
              '  <div class="cf-skel cf-skel-line cf-w-25"></div>' +
              '  <div class="cf-skel cf-skel-input cf-w-30"></div>' +
              '</div>';

        return (
            '<div class="content-body cf-skeleton-stage" aria-busy="true" aria-label="A carregar listagem">' +
            '  <div class="container-fluid">' +
            metricsStrip +
            '    <div class="cf-skel-card">' +
            '      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pb-3 mb-4 border-bottom">' +
            '        <div><div class="cf-skel cf-skel-title mb-2"></div><div class="cf-skel cf-skel-subtitle"></div></div>' +
            '        <div class="cf-skel cf-skel-btn"></div>' +
            '      </div>' +
            filterStrip +
            buildTableRowsSkeleton(6, true) +
            '    </div>' +
            '  </div>' +
            '</div>'
        );
    }

    function buildTableRowsSkeleton(rowCount, bare) {
        var rows = repeatHtml(rowCount,
            '<div class="cf-skel-table-row">' +
            '  <div class="cf-skel cf-skel-pill"></div>' +
            '  <div class="cf-skel cf-skel-line cf-w-30"></div>' +
            '  <div class="cf-skel cf-skel-line cf-w-20 d-none d-md-block"></div>' +
            '  <div class="cf-skel cf-skel-pill d-none d-sm-block"></div>' +
            '  <div class="cf-skel cf-skel-dot-sm ms-auto"></div>' +
            '</div>'
        );
        if (bare) {
            return '<div class="cf-skel-table">' + rows + '</div>';
        }
        return '<div class="cf-skel-card"><div class="cf-skel-table">' + rows + '</div></div>';
    }

    function repeatHtml(times, html) {
        var out = '';
        for (var i = 0; i < times; i++) {
            out += html;
        }
        return out;
    }

    /**
     * Carrega dinamicamente folhas de estilo específicas da rota ainda ausentes no <head>.
     */
    function ensureRouteStylesheets(parsedDoc) {
        var existingPaths = {};
        document.querySelectorAll('link[rel="stylesheet"]').forEach(function (link) {
            existingPaths[normalizeAssetPath(link.getAttribute('href'))] = true;
        });

        var pendingPromises = [];
        var themeLink = document.querySelector('link[href*="academia-theme.css"]');

        parsedDoc.querySelectorAll('head link[rel="stylesheet"]').forEach(function (link) {
            var href = link.getAttribute('href');
            var key = normalizeAssetPath(href);
            if (!key || existingPaths[key]) {
                return;
            }
            existingPaths[key] = true;

            var newLink = document.createElement('link');
            newLink.rel = 'stylesheet';
            newLink.href = href;

            var p = new Promise(function (resolve) {
                var done = false;
                var finish = function () {
                    if (!done) {
                        done = true;
                        resolve();
                    }
                };
                newLink.onload = finish;
                newLink.onerror = finish;
                setTimeout(finish, 600);
            });

            if (themeLink && themeLink.parentNode) {
                themeLink.parentNode.insertBefore(newLink, themeLink);
            } else {
                document.head.appendChild(newLink);
            }
            pendingPromises.push(p);
        });

        return Promise.all(pendingPromises);
    }

    /**
     * Carrega sequencialmente scripts específicos da rota ainda ausentes no documento.
     */
    function ensureRouteScripts(parsedDoc) {
        var scriptsToLoad = [];

        parsedDoc.querySelectorAll('script[src]').forEach(function (script) {
            var src = script.getAttribute('src');
            var key = normalizeAssetPath(src);
            if (!key || loadedScriptsMap[key]) {
                return;
            }
            scriptsToLoad.push({ src: src, key: key });
        });

        return scriptsToLoad.reduce(function (chain, item) {
            return chain.then(function () {
                return new Promise(function (resolve) {
                    if (loadedScriptsMap[item.key]) {
                        resolve();
                        return;
                    }
                    var el = document.createElement('script');
                    el.src = item.src;
                    el.async = false;
                    el.onload = function () {
                        loadedScriptsMap[item.key] = true;
                        resolve();
                    };
                    el.onerror = function () {
                        resolve();
                    };
                    document.body.appendChild(el);
                });
            });
        }, Promise.resolve());
    }

    /**
     * Decide se um clique numa ligação `<a>` deve usar navegação instantânea PJAX.
     */
    function shouldInterceptLink(link, event) {
        if (!link || event.defaultPrevented) {
            return false;
        }
        if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return false;
        }
        var href = link.getAttribute('href') || '';
        if (
            href === '' ||
            href.charAt(0) === '#' ||
            href.indexOf('javascript:') === 0 ||
            href.indexOf('mailto:') === 0 ||
            href.indexOf('tel:') === 0
        ) {
            return false;
        }
        if (
            link.getAttribute('target') === '_blank' ||
            link.hasAttribute('download') ||
            link.getAttribute('data-no-pjax') === 'true' ||
            link.hasAttribute('data-bs-toggle')
        ) {
            return false;
        }

        var url;
        try {
            url = new URL(link.href, window.location.origin);
        } catch (e) {
            return false;
        }

        if (url.origin !== window.location.origin) {
            return false;
        }

        // Exclui descargas CSV e páginas autónomas de impressão A4 (nunca /listar)
        if (/\/(exportar|imprimir|factura|recibo)/i.test(url.pathname)) {
            return false;
        }

        // Ignora ligações idênticas à página actual com âncora
        if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) {
            return false;
        }

        return true;
    }

    /**
     * Executa a navegação instantânea PJAX com Skeleton imediato e substituição fluida.
     */
    function navigateInstant(url, options) {
        options = options || {};
        var stage = document.querySelector('main.cf-page-stage');
        if (!stage || typeof window.fetch !== 'function' || typeof window.DOMParser !== 'function') {
            window.location.assign(url);
            return;
        }

        var targetUrl;
        try {
            targetUrl = new URL(url, window.location.origin);
        } catch (e) {
            window.location.assign(url);
            return;
        }

        // Cancela qualquer navegação anterior em curso (evita race conditions ao clicar rápido)
        if (activeAbortController) {
            try {
                activeAbortController.abort();
            } catch (err) {}
        }
        activeAbortController = typeof AbortController !== 'undefined' ? new AbortController() : null;
        var currentController = activeAbortController;

        // 1. Feedback imediato (0ms): separador activo, barra de progresso e skeleton correspondente
        cleanupTransientOverlays();
        closeNavigationPopovers();
        syncActiveNavigation(targetUrl.href);
        setProgressState('start');

        if (options.optimisticTitle) {
            var barTitle = document.querySelector('.header .dashboard_bar');
            if (barTitle) {
                barTitle.textContent = options.optimisticTitle;
            }
        }

        stage.classList.remove('cf-stage-enter');
        stage.innerHTML = buildSkeletonHtml(targetUrl.pathname);

        try {
            window.scrollTo({ top: 0, behavior: 'instant' });
        } catch (e) {
            window.scrollTo(0, 0);
        }

        if (options.pushHistory !== false) {
            window.history.pushState({ pjax: true, url: targetUrl.href }, '', targetUrl.href);
        }

        // 2. Pedido assíncrono em segundo plano enquanto o utilizador já vê a nova estrutura
        var fetchOptions = {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'text/html'
            }
        };
        if (currentController) {
            fetchOptions.signal = currentController.signal;
        }

        window.fetch(targetUrl.href, fetchOptions)
            .then(function (response) {
                var contentType = response.headers.get('content-type') || '';
                if (!response.ok || contentType.indexOf('text/html') === -1) {
                    throw new Error('Fallback to full navigation');
                }
                return response.text().then(function (html) {
                    return { html: html, finalUrl: response.url || targetUrl.href };
                });
            })
            .then(function (payload) {
                if (currentController && currentController.signal.aborted) {
                    return;
                }

                var parser = new DOMParser();
                var parsedDoc = parser.parseFromString(payload.html, 'text/html');
                var nextStage = parsedDoc.querySelector('main.cf-page-stage');

                if (!nextStage) {
                    window.location.assign(payload.finalUrl);
                    return;
                }

                // Garante que estilos da rota estão prontos antes de revelar o conteúdo real
                return ensureRouteStylesheets(parsedDoc).then(function () {
                    if (currentController && currentController.signal.aborted) {
                        return;
                    }

                    // Actualiza título do documento e barra superior mobile
                    if (parsedDoc.title) {
                        document.title = parsedDoc.title;
                    }
                    var nextBar = parsedDoc.querySelector('.header .dashboard_bar');
                    var currentBar = document.querySelector('.header .dashboard_bar');
                    if (nextBar && currentBar) {
                        currentBar.textContent = nextBar.textContent.trim();
                    }

                    // Sincroniza URL final (caso tenha havido redirect no servidor)
                    if (payload.finalUrl && payload.finalUrl !== window.location.href) {
                        window.history.replaceState({ pjax: true, url: payload.finalUrl }, '', payload.finalUrl);
                        syncActiveNavigation(payload.finalUrl);
                    }

                    // Substitui o skeleton pelos dados reais com transição suave fade + slide
                    stage.innerHTML = nextStage.innerHTML;
                    void stage.offsetWidth;
                    stage.classList.add('cf-stage-enter');

                    return ensureRouteScripts(parsedDoc).then(function () {
                        if (currentController && currentController.signal.aborted) {
                            return;
                        }
                        initCountUp();
                        setProgressState('done');
                        window.dispatchEvent(new CustomEvent('cf:page-loaded', { detail: { url: payload.finalUrl } }));
                    });
                });
            })
            .catch(function (err) {
                if (err && err.name === 'AbortError') {
                    return;
                }
                // Fallback seguro para navegação normal caso ocorra erro de rede ou resposta inesperada
                window.location.assign(targetUrl.href);
            });
    }

    /**
     * Liga interceptação de cliques, filtros GET e botões Voltar/Avançar do navegador.
     */
    function initInstantNavigation() {
        indexInitialAssets();

        // Guarda estado inicial no histórico para suportar popstate suave
        if (window.history && window.history.replaceState) {
            window.history.replaceState({ pjax: true, url: window.location.href }, '', window.location.href);
        }

        // 1. Intercepção de cliques em ligações internas
        document.addEventListener('click', function (e) {
            var link = e.target.closest('a[href]');
            if (!shouldInterceptLink(link, e)) {
                return;
            }
            e.preventDefault();

            var labelEl = link.querySelector('.nav-text, .cf-bottom-nav-label');
            var optimisticTitle = labelEl ? labelEl.textContent.trim() : '';

            navigateInstant(link.href, {
                pushHistory: true,
                optimisticTitle: optimisticTitle
            });
        });

        // 2. Intercepção de formulários GET (barras de filtro de listagens e relatórios)
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!form || form.tagName !== 'FORM') {
                return;
            }
            var method = (form.getAttribute('method') || 'GET').toUpperCase();
            if (method !== 'GET' || form.getAttribute('target') === '_blank' || form.getAttribute('data-no-pjax') === 'true') {
                return;
            }

            var action = form.getAttribute('action') || window.location.pathname;
            var targetUrl;
            try {
                targetUrl = new URL(action, window.location.origin);
            } catch (err) {
                return;
            }
            if (targetUrl.origin !== window.location.origin) {
                return;
            }

            e.preventDefault();
            var formData = new FormData(form);
            var params = new URLSearchParams();
            formData.forEach(function (val, key) {
                if (typeof val === 'string' && val !== '') {
                    params.append(key, val);
                }
            });
            targetUrl.search = params.toString();

            navigateInstant(targetUrl.href, { pushHistory: true });
        });

        // 3. Suporte aos botões Voltar / Avançar do navegador
        window.addEventListener('popstate', function () {
            navigateInstant(window.location.href, { pushHistory: false });
        });

        window.addEventListener('pageshow', function () {
            setProgressState('done');
        });
    }

    /**
     * Pesquisa Global Rápida na Barra Superior (Desktop).
     */
    function initGlobalSearch() {
        var box = document.getElementById('cfGlobalSearchBox');
        var input = document.getElementById('cfGlobalSearchInput');
        var dropdown = document.getElementById('cfGlobalSearchResults');

        if (!box || !input || !dropdown) {
            return;
        }

        var items = Array.prototype.slice.call(dropdown.querySelectorAll('.cf-search-result-item'));
        var focusedIndex = -1;

        function visibleItems() {
            return items.filter(function (el) {
                return !el.classList.contains('d-none');
            });
        }

        function updateFocus(nextIndex) {
            var vis = visibleItems();
            vis.forEach(function (el) { el.classList.remove('is-focused'); });
            if (vis.length === 0) {
                focusedIndex = -1;
                return;
            }
            focusedIndex = Math.max(0, Math.min(nextIndex, vis.length - 1));
            vis[focusedIndex].classList.add('is-focused');
            vis[focusedIndex].scrollIntoView({ block: 'nearest' });
        }

        function filterItems(query) {
            var term = (query || '').toLowerCase().trim();
            items.forEach(function (item) {
                var hay = ((item.getAttribute('data-keywords') || '') + ' ' + item.textContent).toLowerCase();
                if (!term || hay.indexOf(term) !== -1) {
                    item.classList.remove('d-none');
                } else {
                    item.classList.add('d-none');
                }
            });
            focusedIndex = -1;
        }

        function openDropdown() {
            filterItems(input.value);
            dropdown.classList.add('is-open');
        }

        function closeDropdown() {
            dropdown.classList.remove('is-open');
            focusedIndex = -1;
        }

        input.addEventListener('focus', openDropdown);
        input.addEventListener('input', openDropdown);

        input.addEventListener('keydown', function (e) {
            var vis = visibleItems();
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                updateFocus(focusedIndex + 1);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                updateFocus(focusedIndex - 1);
            } else if (e.key === 'Enter' && vis.length > 0) {
                e.preventDefault();
                var target = vis[focusedIndex >= 0 ? focusedIndex : 0];
                if (target && target.href) {
                    closeDropdown();
                    input.blur();
                    navigateInstant(target.href, { pushHistory: true });
                }
            } else if (e.key === 'Escape') {
                closeDropdown();
                input.blur();
            }
        });

        document.addEventListener('click', function (e) {
            if (!box.contains(e.target)) {
                closeDropdown();
            }
        });

        // Atalho de teclado `/` para focar rapidamente a pesquisa global
        document.addEventListener('keydown', function (e) {
            if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) {
                return;
            }
            var tag = (document.activeElement && document.activeElement.tagName) || '';
            if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || (document.activeElement && document.activeElement.isContentEditable)) {
                return;
            }
            e.preventDefault();
            input.focus();
        });
    }

    /**
     * Animação de contagem progressiva nos valores inteiros dos KPIs.
     */
    function initCountUp() {
        if (reducedMotion) {
            return;
        }

        var nodes = document.querySelectorAll('[data-count-up]');
        nodes.forEach(function (el) {
            var target = parseInt(el.getAttribute('data-count-up'), 10);
            if (isNaN(target) || target <= 1) {
                return;
            }

            var duration = 480;
            var startTime = null;

            function step(timestamp) {
                if (!startTime) {
                    startTime = timestamp;
                }
                var progress = Math.min(1, (timestamp - startTime) / duration);
                var eased = 1 - Math.pow(1 - progress, 3);
                el.textContent = Math.round(target * eased).toString();
                if (progress < 1) {
                    requestAnimationFrame(step);
                } else {
                    el.textContent = target.toString();
                }
            }

            requestAnimationFrame(step);
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initInstantNavigation();
        initGlobalSearch();
        initCountUp();
    });
})();
