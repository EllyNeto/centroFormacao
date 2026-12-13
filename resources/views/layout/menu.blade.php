{{-- Barra lateral de navegação principal do sistema (layout/menu.blade.php) --}}
<div class="dlabnav">
    <div class="dlabnav-scroll d-flex flex-column justify-content-between">
        {{-- Lista hierárquica de módulos agrupada por área e perfil de acesso --}}
        <ul class="metismenu" id="menu">
            {{-- Dashboard Principal --}}
            <li class="{{ request()->routeIs('dashboard.*') ? 'mm-active' : '' }}">
                <a href="{{ route('dashboard.index') }}" aria-expanded="false">
                    <svg class="cf-nav-svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <polyline points="9 22 9 12 15 12 15 22"></polyline>
                    </svg>
                    <span class="nav-text">Dashboard</span>
                </a>
            </li>

          @if (Auth::user()?->canManageUsers())
                {{-- Administração --}}
                <li class="cf-nav-section-title">Administração:</li>
                <li class="{{ request()->routeIs('user.*') ? 'mm-active' : '' }}">
                    <a href="{{ route('user.index') }}" aria-expanded="false">
                        <svg class="cf-nav-svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                        <span class="nav-text">Utilizadores</span>
                    </a>
                </li>
                {{-- <li class="{{ request()->routeIs('activity-log.*') ? 'mm-active' : '' }}">
                    <a href="{{ route('activity-log.index') }}" aria-expanded="false">
                        <svg class="cf-nav-svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path>
                            <path d="M3 3v5h5"></path>
                            <path d="M12 7v5l4 2"></path>
                        </svg>
                        <span class="nav-text">Logs de Utilizador</span>
                    </a>
                </li> --}}
            @endif

            {{-- Gestão Académica --}}
            <li class="cf-nav-section-title">Gestão Académica:</li>
            <li class="{{ request()->routeIs('course.*') ? 'mm-active' : '' }}">
                <a href="{{ route('course.index') }}" aria-expanded="false">
                    <svg class="cf-nav-svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path>
                        <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path>
                    </svg>
                    <span class="nav-text">Cursos</span>
                </a>
            </li>

            <li class="{{ request()->routeIs('classroom.*') ? 'mm-active' : '' }}">
                <a href="{{ route('classroom.index') }}" aria-expanded="false">
                    <svg class="cf-nav-svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                        <line x1="8" y1="21" x2="16" y2="21"></line>
                        <line x1="12" y1="17" x2="12" y2="21"></line>
                    </svg>
                    <span class="nav-text">Salas</span>
                </a>
            </li>

            <li class="{{ request()->routeIs('teacher.*') ? 'mm-active' : '' }}">
                <a href="{{ route('teacher.index') }}" aria-expanded="false">
                    <svg class="cf-nav-svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                        <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                    </svg>
                    <span class="nav-text">Formadores</span>
                </a>
            </li>

            <li class="{{ request()->routeIs('room.*') ? 'mm-active' : '' }}">
                <a href="{{ route('room.index') }}" aria-expanded="false">
                    <svg class="cf-nav-svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                    </svg>
                    <span class="nav-text">Turmas</span>
                </a>
            </li>

            {{-- Secretaria --}}
            <li class="cf-nav-section-title">Secretaria:</li>
            <li class="{{ request()->routeIs('enrollment.*') ? 'mm-active' : '' }}">
                <a href="{{ route('enrollment.index') }}" aria-expanded="false">
                    <svg class="cf-nav-svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"></path>
                        <path d="M14 2v4a2 2 0 0 0 2 2h4"></path>
                        <path d="M10 9H8"></path>
                        <path d="M16 13H8"></path>
                        <path d="M16 17H8"></path>
                    </svg>
                    <span class="nav-text">Inscrições</span>
                </a>
            </li>

            <li class="{{ request()->routeIs('registration.*') ? 'mm-active' : '' }}">
                <a href="{{ route('registration.index') }}" aria-expanded="false">
                    <svg class="cf-nav-svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <line x1="19" y1="8" x2="19" y2="14"></line>
                        <line x1="22" y1="11" x2="16" y2="11"></line>
                    </svg>
                    <span class="nav-text">Matrículas</span>
                </a>
            </li>

            <li class="{{ request()->routeIs('student.*') ? 'mm-active' : '' }}">
                <a href="{{ route('student.index') }}" aria-expanded="false">
                    <svg class="cf-nav-svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <polyline points="16 11 18 13 22 9"></polyline>
                    </svg>
                    <span class="nav-text">Formandos</span>
                </a>
            </li>

            {{-- Financeiro --}}
            <li class="cf-nav-section-title">Financeiro:</li>
            <li class="{{ request()->routeIs('payment.*') ? 'mm-active' : '' }}">
                <a href="{{ route('payment.index') }}" aria-expanded="false">
                    <svg class="cf-nav-svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                        <line x1="2" y1="10" x2="22" y2="10"></line>
                    </svg>
                    <span class="nav-text">Pagamentos</span>
                </a>
            </li>

            {{-- Relatórios --}}
            <li class="cf-nav-section-title">Relatórios:</li>
            <li class="{{ request()->routeIs('report.*') ? 'mm-active' : '' }}">
                <a href="{{ route('report.courseAdoption') }}" aria-expanded="false">
                    <svg class="cf-nav-svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="18" y1="20" x2="18" y2="10"></line>
                        <line x1="12" y1="20" x2="12" y2="4"></line>
                        <line x1="6" y1="20" x2="6" y2="14"></line>
                    </svg>
                    <span class="nav-text">Relatórios</span>
                </a>
            </li>
        </ul>

        {{-- Rodapé de Perfil na Barra Lateral (fiel à referência Academia) --}}
        <div class="cf-sidebar-footer">
            <div class="cf-sidebar-user">
                <div class="cf-sidebar-user-avatar">
                    {{ Auth::check() ? mb_strtoupper(mb_substr(Auth::user()->name, 0, 2)) : 'AD' }}
                </div>
                <div class="cf-sidebar-user-meta">
                    <strong>{{ Auth::check() ? Auth::user()->name : 'Administração' }}</strong>
                    <small>{{ Auth::check() ? Auth::user()->roleLabel() : 'Administrador' }}</small>
                </div>
            </div>
        </div>
    </div>
</div>
{{-- Fim da barra lateral de navegação --}}
