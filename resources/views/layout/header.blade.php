{{-- Cabeçalho de marca e barra superior do painel (layout/header.blade.php) --}}
        <div class="nav-header">
            {{-- Logótipo e ligação para o painel principal --}}
            <a href="{{ route('dashboard.index') }}" class="brand-logo" aria-label="Página Inicial Academia">
                <div class="cf-brand-mark">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                        <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                    </svg>
                </div>
                <div class="brand-title">
                    <span class="logo-text">Academia</span>
                    <small class="cf-brand-subtitle">Centro de Formação</small>
                </div>
            </a>

            {{-- Botão para expandir/recolher o menu lateral em desktop e mobile --}}
            <div class="nav-control">
                <div class="hamburger" role="button" tabindex="0" aria-label="Alternar menu lateral">
                    <span class="line"></span><span class="line"></span><span class="line"></span>
                    <svg class="cf-hamburger-chevron d-none d-md-block" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="15 18 9 12 15 6"></polyline>
                    </svg>
                    <svg class="cf-hamburger-mobile d-md-none" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                    </svg>
                </div>
            </div>
        </div>

        {{-- Barra superior fixa com pesquisa rápida, notificações, tema e sessão do utilizador --}}
        <div class="header">
            <div class="header-content">
                <nav class="navbar navbar-expand">
                    <div class="collapse navbar-collapse justify-content-between">
                        <div class="header-left d-flex align-items-center gap-3">
                            {{-- Título da página visível em mobile/tablet compacto --}}
                            <div class="dashboard_bar d-lg-none">
                                @yield('title', 'Academia')
                            </div>

                            {{-- Barra de Pesquisa Global Rápida (Desktop — fiel à referência Academia) --}}
                            <div class="cf-global-search d-none d-lg-block" id="cfGlobalSearchBox">
                                <div class="cf-global-search-input-wrap">
                                    <svg class="cf-global-search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="11" cy="11" r="8"></circle>
                                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                    </svg>
                                    <input
                                        type="search"
                                        id="cfGlobalSearchInput"
                                        class="cf-global-search-input"
                                        placeholder="Pesquisar cursos, formandos, matrículas..."
                                        autocomplete="off"
                                        aria-label="Pesquisa rápida de módulos e acções"
                                    >
                                    <kbd class="cf-search-kbd">/</kbd>
                                </div>
                                <div id="cfGlobalSearchResults" class="cf-global-search-dropdown" role="listbox" aria-label="Atalhos rápidos">
                                    <a href="{{ route('dashboard.index') }}" class="cf-search-result-item" data-keywords="dashboard inicio painel resumo kpi receita">
                                        <span class="cf-search-item-icon"><i class="fa fa-home"></i></span>
                                        <span><strong>Dashboard</strong><small>Visão geral e indicadores</small></span>
                                    </a>
                                    <a href="{{ route('course.index') }}" class="cf-search-result-item" data-keywords="cursos formacao catalogo precos carga horaria">
                                        <span class="cf-search-item-icon"><i class="fa fa-book-open"></i></span>
                                        <span><strong>Cursos</strong><small>Gerir catálogo e propinas</small></span>
                                    </a>
                                    <a href="{{ route('enrollment.index') }}" class="cf-search-result-item" data-keywords="inscricoes candidatos formandos candidaturas">
                                        <span class="cf-search-item-icon"><i class="fa fa-clipboard-list"></i></span>
                                        <span><strong>Inscrições / Formandos</strong><small>Lista de candidatos</small></span>
                                    </a>
                                    @if (Auth::user()?->canEdit())
                                        <a href="{{ route('enrollment.create') }}" class="cf-search-result-item" data-keywords="nova inscricao registar candidato registar formando">
                                            <span class="cf-search-item-icon"><i class="fa fa-file-signature"></i></span>
                                            <span><strong>Nova Inscrição</strong><small>Registar novo candidato</small></span>
                                        </a>
                                    @endif
                                    <a href="{{ route('registration.index') }}" class="cf-search-result-item" data-keywords="matriculas estudantes numero estudante est">
                                        <span class="cf-search-item-icon"><i class="fa fa-id-card"></i></span>
                                        <span><strong>Matrículas</strong><small>Confirmação e números de estudante</small></span>
                                    </a>
                                    <a href="{{ route('student.index') }}" class="cf-search-result-item" data-keywords="formandos alunos estudantes matriculados confirmados">
                                        <span class="cf-search-item-icon"><i class="fa fa-user-graduate"></i></span>
                                        <span><strong>Formandos</strong><small>Formandos com matrícula confirmada</small></span>
                                    </a>
                                    <a href="{{ route('room.index') }}" class="cf-search-result-item" data-keywords="turmas listas nominais horarios vagas">
                                        <span class="cf-search-item-icon"><i class="fa fa-users"></i></span>
                                        <span><strong>Turmas &amp; Listas Nominais</strong><small>Listas nominais, CSV e lotação</small></span>
                                    </a>
                                    <a href="{{ route('classroom.index') }}" class="cf-search-result-item" data-keywords="salas aula espacos capacidade">
                                        <span class="cf-search-item-icon"><i class="fa fa-door-open"></i></span>
                                        <span><strong>Salas de Aula</strong><small>Espaços físicos e capacidade</small></span>
                                    </a>
                                    <a href="{{ route('teacher.index') }}" class="cf-search-result-item" data-keywords="formadores professores docentes">
                                        <span class="cf-search-item-icon"><i class="fa fa-chalkboard-user"></i></span>
                                        <span><strong>Formadores</strong><small>Corpo docente e especializações</small></span>
                                    </a>
                                    <a href="{{ route('payment.index') }}" class="cf-search-result-item" data-keywords="pagamentos facturas recibos financeiro tesouraria">
                                        <span class="cf-search-item-icon"><i class="fa fa-money-bill-wave"></i></span>
                                        <span><strong>Pagamentos &amp; Facturas</strong><small>Cobranças e emissão A4</small></span>
                                    </a>
                                    @if (Auth::user()?->canEdit())
                                        <a href="{{ route('payment.create') }}" class="cf-search-result-item" data-keywords="registar pagamento cobrar propina factura">
                                            <span class="cf-search-item-icon"><i class="fa fa-credit-card"></i></span>
                                            <span><strong>Registar Pagamento</strong><small>Nova cobrança e factura</small></span>
                                        </a>
                                    @endif
                                    <a href="{{ route('report.courseAdoption') }}" class="cf-search-result-item" data-keywords="relatorios adesao cursos graficos conversao csv">
                                        <span class="cf-search-item-icon"><i class="fa fa-chart-pie"></i></span>
                                        <span><strong>Adesão aos Cursos</strong><small>Relatório analítico e exportação</small></span>
                                    </a>
                                    @if (Auth::user()?->canManageUsers())
                                        <a href="{{ route('user.index') }}" class="cf-search-result-item" data-keywords="utilizadores usuarios contas acessos administrador">
                                            <span class="cf-search-item-icon"><i class="fa fa-user-shield"></i></span>
                                            <span><strong>Utilizadores</strong><small>Contas e níveis de acesso</small></span>
                                        </a>
                                        <a href="{{ route('user.create') }}" class="cf-search-result-item" data-keywords="novo utilizador cadastrar usuario criar conta">
                                            <span class="cf-search-item-icon"><i class="fa fa-user-plus"></i></span>
                                            <span><strong>Cadastrar Utilizador</strong><small>Cadastrar acesso ao sistema</small></span>
                                        </a>
                                        <a href="{{ route('activity-log.index') }}" class="cf-search-result-item" data-keywords="logs auditoria historico actividade utilizadores">
                                            <span class="cf-search-item-icon"><i class="fa fa-clock-rotate-left"></i></span>
                                            <span><strong>Logs de Utilizador</strong><small>Histórico de actividade e auditoria</small></span>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <ul class="navbar-nav header-right align-items-center">
                            {{-- Atalho de Pagamentos Pendentes (Sino de Alertas da Referência) 
                            <li class="nav-item dropdown notification_dropdown">
                                <a class="nav-link cf-header-bell-btn" href="{{ route('payment.index', ['status' => 'Pendente']) }}" title="Ver pagamentos pendentes" aria-label="Ver pagamentos pendentes">
                                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                                        <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                                    </svg>
                                    <span class="cf-bell-dot" aria-hidden="true"></span>
                                </a>
                            </li>--}}

                            {{-- Alternador de Modo Claro / Escuro 
                            <li class="nav-item dropdown notification_dropdown">
                                <a class="nav-link dz-theme-mode cf-theme-toggle-btn" href="javascript:void(0);" role="button" aria-label="Alternar tema claro/escuro" title="Alternar Modo Claro / Escuro">
                                    <svg id="icon-light" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="12" cy="12" r="5"></circle>
                                        <line x1="12" y1="1" x2="12" y2="3"></line>
                                        <line x1="12" y1="21" x2="12" y2="23"></line>
                                        <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                                        <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                                        <line x1="1" y1="12" x2="3" y2="12"></line>
                                        <line x1="21" y1="12" x2="23" y2="12"></line>
                                        <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                                        <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                                    </svg>
                                    <svg id="icon-dark" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                                    </svg>
                                    <span id="cf-theme-label" class="cf-theme-label d-none d-xl-inline">Modo Escuro</span>
                                </a>
                            </li>--}}

                            {{-- Botão de Ecrã Inteiro 
                            <li class="nav-item dropdown notification_dropdown d-none d-md-flex">
                                <a class="nav-link dz-fullscreen" href="javascript:void(0);" role="button" aria-label="Alternar ecrã inteiro" title="Ecrã Inteiro">
                                    <svg id="icon-full" viewBox="0 0 24 24" width="18" height="18" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"></path>
                                    </svg>
                                </a>
                            </li>--}}

                            {{-- Identificação do Utilizador --}}
                            <li class="nav-item ps-1 d-flex align-items-center gap-2">
                                <div class="cf-header-profile" title="{{ Auth::check() ? Auth::user()->email : 'Secretaria Académica' }}">
                                    <div class="cf-header-avatar">
                                        <span>{{ Auth::check() ? mb_strtoupper(mb_substr(Auth::user()->name, 0, 2)) : 'AD' }}</span>
                                    </div>
                                    <div class="cf-header-info d-none d-md-block">
                                        <span class="cf-header-name">{{ Auth::check() ? Auth::user()->name : 'Administração' }}</span>
                                        <small class="cf-header-role">{{ Auth::check() ? Auth::user()->roleLabel() : 'Administrador' }}</small>
                                    </div>
                                </div>

                                @auth
                                    <form action="{{ route('logout') }}" method="POST" class="d-inline m-0" data-no-pjax="true">
                                        @csrf
                                        <button type="submit" class="cf-logout-btn" title="Terminar Sessão" aria-label="Terminar Sessão">
                                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                                                <polyline points="16 17 21 12 16 7"></polyline>
                                                <line x1="21" y1="12" x2="9" y2="12"></line>
                                            </svg>
                                            <span class="d-none d-xl-inline">Sair</span>
                                        </button>
                                    </form>
                                @endauth
                            </li>
                        </ul>
                    </div>
                </nav>
            </div>
        </div>
        {{-- Fim da barra superior --}}
