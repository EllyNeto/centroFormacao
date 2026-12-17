{{-- Rodapé Institucional do Site (site/layout/footer.blade.php) --}}
@php
    $contactEmail = config('mail.contact_address') ?: config('mail.from.address', 'secretaria@academia.ao');
@endphp
<footer class="wrapp-footer">
    <div class="footer-box-01">
        <div class="container">
            <div class="row">
                <div class="col-sm-3 col-md-3 col-lg-3">
                    <a href="{{ route('site.home') }}" class="footer-logo">
                        <img src="{{ asset('site/img/logo_white.png') }}" alt="{{ config('app.name', 'Centro de Formação') }}">
                    </a>
                    <ul class="widget-contact">
                        <li>
                            <h4 class="widget-contact__title">Localização:</h4>
                            <p class="widget-contact__text">Luanda, Angola</p>
                        </li>
                        <li>
                            <h4 class="widget-contact__title">Horário de Atendimento:</h4>
                            <p class="widget-contact__text">Segunda a Sexta: 08:00 - 17:00</p>
                        </li>
                        <li>
                            <h4 class="widget-contact__title">Telefone:</h4>
                            <p class="widget-contact__text">+244 923 000 000</p>
                        </li>
                        <li>
                            <h4 class="widget-contact__title">Email:</h4>
                            <p class="widget-contact__text">
                                <a class="widget-contact__text-email" href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>
                            </p>
                        </li>
                    </ul>
                </div>
                <div class="col-sm-3 col-md-3 col-lg-3">
                    <div class="widget-link">
                        <h3 class="widget-title">Explorar</h3>
                        <ul class="widget-list">
                            <li>
                                <a href="{{ route('site.home') }}">Página Inicial</a>
                            </li>
                            <li>
                                <a href="{{ route('site.about') }}">Sobre o Centro</a>
                            </li>
                            <li>
                                <a href="{{ route('site.courses.index') }}">Catálogo de Cursos</a>
                            </li>
                            <li>
                                <a href="{{ route('site.teachers.index') }}">Equipa de Formadores</a>
                            </li>
                            <li>
                                <a href="{{ route('site.contact.index') }}">Contactos e Localização</a>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="col-sm-3 col-md-3 col-lg-3">
                    <div class="widget-link">
                        <h3 class="widget-title">Admissões Online</h3>
                        <ul class="widget-list">
                            <li>
                                <a href="{{ route('site.enrollment.create') }}">Fazer Pré-Inscrição</a>
                            </li>
                            <li>
                                <a href="{{ route('site.courses.index') }}">Consultar Propina e Duração</a>
                            </li>
                            <li>
                                <a href="{{ route('site.contact.index') }}">Tirar Dúvidas por Email</a>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="col-sm-3 col-md-3 col-lg-3">
                    <div class="widget-link">
                        <h3 class="widget-title">Turnos Disponíveis</h3>
                        <ul class="widget-list">
                            <li>
                                <a href="{{ route('site.enrollment.create', ['shift' => 'Manhã']) }}">Turno da Manhã</a>
                            </li>
                            <li>
                                <a href="{{ route('site.enrollment.create', ['shift' => 'Tarde']) }}">Turno da Tarde</a>
                            </li>
                            <li>
                                <a href="{{ route('site.enrollment.create', ['shift' => 'Noite']) }}">Turno da Noite</a>
                            </li>
                            <li>
                                <a href="{{ route('site.courses.index') }}">Ver Turmas Abertas</a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="footer-box-02">
        <div class="container">
            <div class="row">
                <div class="col-sm-4 col-md-4 col-lg-4">
                    <p class="copy-info">&copy; {{ date('Y') }} Centro de Formação. Todos os direitos reservados.</p>
                </div>
                <div class="col-sm-4 col-md-4 col-lg-4 text-center">
                    <ul class="social-list-01">
                        <li>
                            <a href="{{ route('site.contact.index') }}" aria-label="Facebook">
                                <i class="fa fa-facebook" aria-hidden="true"></i>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('site.contact.index') }}" aria-label="Instagram">
                                <i class="fa fa-instagram" aria-hidden="true"></i>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('site.contact.index') }}" aria-label="LinkedIn">
                                <i class="fa fa-linkedin" aria-hidden="true"></i>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('site.contact.index') }}" aria-label="Email">
                                <i class="fa fa-envelope" aria-hidden="true"></i>
                            </a>
                        </li>
                    </ul>
                </div>
                <div class="col-sm-4 col-md-4 col-lg-4">
                    <div class="footer-info">
                        <a class="footer-info__01" href="{{ route('site.enrollment.create') }}">Pré-Inscrição Online</a>
                        <a class="footer-info__02" href="{{ route('site.contact.index') }}">Contactos</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <a href="#" class="back2top" title="Voltar ao Topo">Voltar ao Topo</a>
</footer>
