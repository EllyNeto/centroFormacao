<!--**********************************
    Sidebar start
***********************************-->
<div class="dlabnav">
    <div class="dlabnav-scroll">
        <ul class="metismenu" id="menu">
            {{-- Visão Geral --}}
            <li class="cf-nav-section-title">Visão Geral</li>
            <li class="{{ request()->routeIs('dashboard.*') ? 'mm-active' : '' }}">
                <a href="{{ route('dashboard.index') }}" aria-expanded="false">
                    <i class="fa fa-home"></i>
                    <span class="nav-text">Painel de Controlo</span>
                </a>
            </li>

            {{-- Gestão Académica --}}
            <li class="cf-nav-section-title">Gestão Académica</li>
            <li class="{{ request()->routeIs('course.*') ? 'mm-active' : '' }}">
                <a href="{{ route('course.index') }}" aria-expanded="false">
                    <i class="fa fa-book"></i>
                    <span class="nav-text">Cursos</span>
                </a>
            </li>

            <li class="{{ request()->routeIs('room.*') ? 'mm-active' : '' }}">
                <a href="{{ route('room.index') }}" aria-expanded="false">
                    <i class="fa fa-users"></i>
                    <span class="nav-text">Turmas</span>
                </a>
            </li>

            <li class="{{ request()->routeIs('teacher.*') ? 'mm-active' : '' }}">
                <a href="{{ route('teacher.index') }}" aria-expanded="false">
                    <i class="fa fa-user"></i>
                    <span class="nav-text">Formadores</span>
                </a>
            </li>

            <li class="{{ request()->routeIs('classroom.*') ? 'mm-active' : '' }}">
                <a href="{{ route('classroom.index') }}" aria-expanded="false">
                    <i class="fa fa-building"></i>
                    <span class="nav-text">Salas de Aula</span>
                </a>
            </li>

            {{-- Secretaria e Admissões --}}
            <li class="cf-nav-section-title">Secretaria e Admissões</li>
            <li class="{{ request()->routeIs('enrollment.*') ? 'mm-active' : '' }}">
                <a href="{{ route('enrollment.index') }}" aria-expanded="false">
                    <i class="fa fa-file-text-o"></i>
                    <span class="nav-text">Inscrições</span>
                </a>
            </li>

            <li class="{{ request()->routeIs('registration.*') ? 'mm-active' : '' }}">
                <a href="{{ route('registration.index') }}" aria-expanded="false">
                    <i class="fa fa-id-card"></i>
                    <span class="nav-text">Matrículas</span>
                </a>
            </li>
        </ul>
    </div>
</div>
<!--**********************************
    Sidebar end
***********************************-->
