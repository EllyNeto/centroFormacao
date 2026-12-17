{{-- Comprovativo de Pré-Inscrição Submetida (site/enrollment/details/index.blade.php) --}}
@extends('site.layout.main')

@section('title', 'Pré-Inscrição Confirmada | Centro de Formação')

@section('content')
    <div class="page-title-wrapp">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <h1 class="page-title-01">Pré-Inscrição Recebida</h1>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-12">
                    <ul class="breadcrumbs">
                        <li class="active">
                            <a href="{{ route('site.home') }}">Início</a>
                        </li>
                        <li class="active">
                            <a href="{{ route('site.enrollment.create') }}">Pré-Inscrição</a>
                        </li>
                        <li>Confirmação</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="content-box-01 padding-top-33 padding-bottom-78">
        <div class="container">
            <div class="row">
                <div class="col-md-8 col-md-offset-2">
                    <div class="site-enrollment-card text-center">
                        <div class="site-alert site-alert--success text-left">
                            <strong>Candidatura registada com sucesso!</strong>
                            Enviámos uma cópia destes dados para o endereço de email <strong>{{ $enrollment->email }}</strong>.
                        </div>

                        <p style="margin-bottom: 6px; color: #6c7a89; font-size: 14px;">Código Oficial da Pré-Inscrição</p>
                        <div class="site-confirmation-code">{{ $enrollment->formattedCode() }}</div>

                        <table class="site-summary-table">
                            <tbody>
                                <tr>
                                    <th>Candidato</th>
                                    <td>{{ $enrollment->name }}</td>
                                </tr>
                                <tr>
                                    <th>Número do BI</th>
                                    <td>{{ $enrollment->number_of_identify }}</td>
                                </tr>
                                <tr>
                                    <th>Email</th>
                                    <td>{{ $enrollment->email }}</td>
                                </tr>
                                <tr>
                                    <th>Telefone</th>
                                    <td>{{ $enrollment->phone }}</td>
                                </tr>
                                <tr>
                                    <th>Curso Seleccionado</th>
                                    <td>{{ $enrollment->course->name ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Turno Preferencial</th>
                                    <td>{{ $enrollment->shift }}</td>
                                </tr>
                                <tr>
                                    <th>Propina do Curso</th>
                                    <td>{{ number_format($enrollment->netCourseFee(), 2, ',', '.') }} Kz</td>
                                </tr>
                                <tr>
                                    <th>Estado Actual</th>
                                    <td><strong>{{ $enrollment->status }}</strong></td>
                                </tr>
                            </tbody>
                        </table>

                        <p style="font-size: 13px; color: #556473; margin-bottom: 24px;">
                            Guarde o código <strong>{{ $enrollment->formattedCode() }}</strong> para apresentar à secretaria na fase de confirmação do pagamento e matrícula.
                        </p>

                        <div>
                            <a href="{{ route('site.courses.index') }}" class="btn-01">Ver Outros Cursos</a>
                            <a href="{{ route('site.home') }}" class="btn-01" style="margin-left: 10px;">Voltar ao Início</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
