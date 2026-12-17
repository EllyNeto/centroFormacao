{{-- Formulário Público de Pré-Inscrição Online (site/enrollment/create/index.blade.php) --}}
@extends('site.layout.main')

@section('title', 'Pré-Inscrição Online | Centro de Formação')

@section('content')
    <div class="page-title-wrapp">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <h1 class="page-title-01">Pré-Inscrição Online</h1>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-12">
                    <ul class="breadcrumbs">
                        <li class="active">
                            <a href="{{ route('site.home') }}">Início</a>
                        </li>
                        <li>Pré-Inscrição</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="content-box-01 padding-top-33 padding-bottom-78">
        <div class="container">
            <div class="row">
                {{-- Formulário Principal --}}
                <div class="col-md-8">
                    <div class="site-enrollment-card">
                        <h2 class="site-enrollment-card__title">Registe a Sua Candidatura Online</h2>
                        <p class="site-enrollment-card__subtitle">
                            Preencha os seus dados abaixo para realizar a pré-inscrição sem enfrentar filas no centro.
                            Receberá imediatamente um email com o código oficial da inscrição e os próximos passos.
                        </p>

                        @if ($errors->any())
                            <div class="site-alert site-alert--error">
                                <strong>Por favor, corrija os seguintes erros antes de continuar:</strong>
                                <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if (session('error'))
                            <div class="site-alert site-alert--error">
                                {{ session('error') }}
                            </div>
                        @endif

                        <form action="{{ route('site.enrollment.store') }}" method="POST" novalidate>
                            @csrf

                            <div class="row">
                                <div class="col-sm-12">
                                    <div class="site-form-group">
                                        <label for="name" class="site-form-label">
                                            Nome Completo <span class="required">*</span>
                                        </label>
                                        <input
                                            type="text"
                                            id="name"
                                            name="name"
                                            class="site-form-control @error('name') is-invalid @enderror"
                                            value="{{ old('name') }}"
                                            placeholder="Ex.: Ana Maria dos Santos"
                                            required
                                        >
                                        @error('name')
                                            <span class="site-field-error">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-sm-6">
                                    <div class="site-form-group">
                                        <label for="number_of_identify" class="site-form-label">
                                            Número do BI <span class="required">*</span>
                                        </label>
                                        <input
                                            type="text"
                                            id="number_of_identify"
                                            name="number_of_identify"
                                            class="site-form-control @error('number_of_identify') is-invalid @enderror"
                                            value="{{ old('number_of_identify') }}"
                                            placeholder="Ex.: 007654321LA045"
                                            required
                                        >
                                        <span class="site-form-hint">Formato angolano (9 dígitos + 2 letras + 3 dígitos).</span>
                                        @error('number_of_identify')
                                            <span class="site-field-error">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-sm-6">
                                    <div class="site-form-group">
                                        <label for="gender" class="site-form-label">
                                            Género <span class="required">*</span>
                                        </label>
                                        <select
                                            id="gender"
                                            name="gender"
                                            class="site-form-control @error('gender') is-invalid @enderror"
                                            required
                                        >
                                            <option value="">Seleccione o género</option>
                                            @foreach ($genders as $gender)
                                                <option value="{{ $gender }}" @selected(old('gender') === $gender)>
                                                    {{ $gender }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('gender')
                                            <span class="site-field-error">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-sm-6">
                                    <div class="site-form-group">
                                        <label for="email" class="site-form-label">
                                            Endereço de Email <span class="required">*</span>
                                        </label>
                                        <input
                                            type="email"
                                            id="email"
                                            name="email"
                                            class="site-form-control @error('email') is-invalid @enderror"
                                            value="{{ old('email') }}"
                                            placeholder="Ex.: seu.email@exemplo.com"
                                            required
                                        >
                                        <span class="site-form-hint">Enviaremos o código da inscrição para este email.</span>
                                        @error('email')
                                            <span class="site-field-error">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-sm-6">
                                    <div class="site-form-group">
                                        <label for="phone" class="site-form-label">
                                            Telefone / WhatsApp <span class="required">*</span>
                                        </label>
                                        <input
                                            type="text"
                                            id="phone"
                                            name="phone"
                                            class="site-form-control @error('phone') is-invalid @enderror"
                                            value="{{ old('phone') }}"
                                            placeholder="Ex.: 923123456"
                                            required
                                        >
                                        @error('phone')
                                            <span class="site-field-error">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-sm-7">
                                    <div class="site-form-group">
                                        <label for="course_id" class="site-form-label">
                                            Curso Pretendido <span class="required">*</span>
                                        </label>
                                        <select
                                            id="course_id"
                                            name="course_id"
                                            class="site-form-control @error('course_id') is-invalid @enderror"
                                            required
                                        >
                                            <option value="">Seleccione um curso disponível</option>
                                            @foreach ($courses as $course)
                                                <option
                                                    value="{{ $course->id }}"
                                                    @selected((string) old('course_id', $selectedCourseId) === (string) $course->id)
                                                >
                                                    {{ $course->name }} — {{ number_format((float) $course->value, 0, ',', '.') }} Kz ({{ $course->duration }}h)
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('course_id')
                                            <span class="site-field-error">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-sm-5">
                                    <div class="site-form-group">
                                        <label for="shift" class="site-form-label">
                                            Turno Preferencial <span class="required">*</span>
                                        </label>
                                        <select
                                            id="shift"
                                            name="shift"
                                            class="site-form-control @error('shift') is-invalid @enderror"
                                            required
                                        >
                                            <option value="">Seleccione o turno</option>
                                            @foreach ($shifts as $shift)
                                                <option
                                                    value="{{ $shift }}"
                                                    @selected(old('shift', $selectedShift) === $shift)
                                                >
                                                    {{ $shift }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('shift')
                                            <span class="site-field-error">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-sm-12" style="margin-top: 10px;">
                                    <button type="submit" class="btn-01">
                                        Submeter Pré-Inscrição
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- Barra Lateral Informativa --}}
                <div class="col-md-4">
                    <div class="site-sidebar-box">
                        <h4>Como Funciona</h4>
                        <ul class="site-steps-list">
                            <li>
                                <span class="site-step-num">1</span>
                                <strong>Registo Online:</strong> Submete os seus dados e escolhe o curso e turno pretendidos.
                            </li>
                            <li>
                                <span class="site-step-num">2</span>
                                <strong>Confirmação por Email:</strong> Recebe imediatamente o código de inscrição (ex.: INS-0001) no seu email.
                            </li>
                            <li>
                                <span class="site-step-num">3</span>
                                <strong>Validação Financeira:</strong> Apresenta o código na tesouraria ou efectua o pagamento conforme instruções recebidas.
                            </li>
                            <li>
                                <span class="site-step-num">4</span>
                                <strong>Matrícula Activa:</strong> Recebe por email o recibo, número de estudante e horário oficial da turma.
                            </li>
                        </ul>
                    </div>

                    <div class="site-sidebar-box">
                        <h4>Precisa de Ajuda?</h4>
                        <p style="font-size: 13px; color: #556473; line-height: 1.6;">
                            Tem dúvidas sobre documentação, horários ou propinas? Envie-nos uma mensagem directamente pela página de contactos.
                        </p>
                        <a href="{{ route('site.contact.index') }}" class="btn-01" style="margin-top: 8px;">
                            Falar com a Secretaria
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
