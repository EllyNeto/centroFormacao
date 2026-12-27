<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\GraduateController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\Site\SiteController;
use App\Http\Controllers\Site\SiteEnrollmentController;
use App\Http\Controllers\Site\SiteGraduateController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rotas Web do Sistema de Gestão do Centro de Formação (Academia)
|--------------------------------------------------------------------------
|
| Controlo de acesso por níveis:
| - Site Público (`/`): acessível a todos os visitantes para consulta de cursos,
|   contactos e Inscrição online.
| - `admin`  (Administrador): acesso total + gestão de utilizadores.
| - `editor` (Editor): visualização + criação, edição, confirmação e eliminação operacional.
| - `viewer` (Visualizador): apenas leitura, relatórios, impressão A4 e exportação CSV.
|
*/

// Rotas Públicas do Site Institucional do Centro de Formação
Route::name('site.')->group(function (): void {
    Route::get('/', [SiteController::class, 'home'])->name('home');
    Route::get('/sobre', [SiteController::class, 'about'])->name('about');
    Route::get('/cursos', [SiteController::class, 'courses'])->name('courses.index');
    Route::get('/formadores', [SiteController::class, 'teachers'])->name('teachers.index');

    // Inscrição Online (página dedicada + submissão + comprovativo/recibo)
    Route::get('/pre-inscricao', [SiteEnrollmentController::class, 'create'])->name('enrollment.create');
    Route::post('/pre-inscricao', [SiteEnrollmentController::class, 'store'])
        ->middleware('throttle:site-forms')
        ->name('enrollment.store');
    Route::get('/pre-inscricao/confirmacao', [SiteEnrollmentController::class, 'confirmation'])->name('enrollment.confirmation');

    // Consulta de Estado da Inscrição (página dedicada + processamento da consulta)
    Route::get('/consultar-inscricao', [SiteEnrollmentController::class, 'consult'])->name('consult.index');
    Route::post('/consultar-inscricao', [SiteEnrollmentController::class, 'lookup'])
        ->middleware('throttle:site-forms')
        ->name('enrollment.lookup');

    // Pesquisa de Finalistas, Impressão de Certificado e Verificação via QR Code
    Route::get('/finalistas', [SiteGraduateController::class, 'index'])->name('graduates.index');
    Route::post('/finalistas/pesquisar', [SiteGraduateController::class, 'lookup'])
        ->middleware('throttle:site-forms')
        ->name('graduates.lookup');
    Route::get('/certificados/{code}/imprimir', [SiteGraduateController::class, 'printCertificate'])
        ->name('certificates.print');
    Route::get('/certificados/verificar/{code}', [SiteGraduateController::class, 'verifyCertificate'])
        ->name('certificates.verify');

    // Contactos e envio de mensagens por email para a secretaria
    Route::get('/contactos', [SiteController::class, 'contact'])->name('contact.index');
    Route::post('/contactos', [SiteController::class, 'sendContact'])
        ->middleware('throttle:site-forms')
        ->name('contact.send');
});

// Rotas de Autenticação e Recuperação de Palavra-passe (acessíveis apenas a utilizadores não autenticados)
Route::middleware('guest')->group(function (): void {
    // Formulário e submissão de início de sessão com limitação de tentativas
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.store');

    // Fluxo de pedido de link e redefinição de palavra-passe com limitação de pedidos
    Route::get('/recuperar-palavra-passe', [PasswordResetController::class, 'showLinkRequestForm'])
        ->name('password.request');
    Route::post('/recuperar-palavra-passe', [PasswordResetController::class, 'sendResetLinkEmail'])
        ->middleware('throttle:password-reset')
        ->name('password.email');
    Route::get('/redefinir-palavra-passe/{token}', [PasswordResetController::class, 'showResetForm'])
        ->name('password.reset');
    Route::post('/redefinir-palavra-passe', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:password-reset')
        ->name('password.update');
});

// Rotas Protegidas do Painel Administrativo (exigem sessão autenticada)
Route::middleware('auth')->group(function (): void {
    // Encerramento da sessão autenticada
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Painel de Controlo Principal e redireccionamentos legados (acessível a admin, editor e viewer)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
    Route::redirect('/admin', '/dashboard');
    Route::redirect('/dashboard/index', '/dashboard');
    Route::redirect('/admin/dashboard/index', '/dashboard');

    // Operações de Escrita Académica e Financeira (apenas admin e editor — antes das rotas /{id})
    Route::middleware('role:admin,editor')->group(function (): void {
        // Cursos
        Route::get('/curso/adicionar', [CourseController::class, 'create'])->name('course.create');
        Route::post('/curso', [CourseController::class, 'store'])->name('course.store');
        Route::get('/curso/edit/{id}', [CourseController::class, 'edit'])->name('course.edit');
        Route::put('/curso/update/{id}', [CourseController::class, 'update'])->name('course.update');
        Route::delete('/curso/{id}', [CourseController::class, 'destroy'])->name('course.destroy');

        // Salas de Aula
        Route::get('/sala/adicionar', [ClassroomController::class, 'create'])->name('classroom.create');
        Route::post('/sala', [ClassroomController::class, 'store'])->name('classroom.store');
        Route::get('/sala/edit/{id}', [ClassroomController::class, 'edit'])->name('classroom.edit');
        Route::put('/sala/update/{id}', [ClassroomController::class, 'update'])->name('classroom.update');
        Route::delete('/sala/{id}', [ClassroomController::class, 'destroy'])->name('classroom.destroy');

        // Formadores
        Route::get('/formador/adicionar', [TeacherController::class, 'create'])->name('teacher.create');
        Route::post('/formador', [TeacherController::class, 'store'])->name('teacher.store');
        Route::get('/formador/edit/{id}', [TeacherController::class, 'edit'])->name('teacher.edit');
        Route::put('/formador/update/{id}', [TeacherController::class, 'update'])->name('teacher.update');
        Route::delete('/formador/{id}', [TeacherController::class, 'destroy'])->name('teacher.destroy');

        // Turmas
        Route::get('/turma/adicionar', [RoomController::class, 'create'])->name('room.create');
        Route::post('/turma', [RoomController::class, 'store'])->name('room.store');
        Route::get('/turma/edit/{id}', [RoomController::class, 'edit'])->name('room.edit');
        Route::put('/turma/update/{id}', [RoomController::class, 'update'])->name('room.update');
        Route::delete('/turma/{id}', [RoomController::class, 'destroy'])->name('room.destroy');

        // Inscrições
        Route::get('/inscricao/adicionar', [EnrollmentController::class, 'create'])->name('enrollment.create');
        Route::post('/inscricao', [EnrollmentController::class, 'store'])->name('enrollment.store');
        Route::get('/inscricao/edit/{id}', [EnrollmentController::class, 'edit'])->name('enrollment.edit');
        Route::put('/inscricao/update/{id}', [EnrollmentController::class, 'update'])->name('enrollment.update');
        Route::delete('/inscricao/{id}', [EnrollmentController::class, 'destroy'])->name('enrollment.destroy');

        // Matrículas
        Route::get('/matricula/adicionar', [RegistrationController::class, 'create'])->name('registration.create');
        Route::post('/matricula', [RegistrationController::class, 'store'])->name('registration.store');
        Route::get('/matricula/edit/{id}', [RegistrationController::class, 'edit'])->name('registration.edit');
        Route::put('/matricula/update/{id}', [RegistrationController::class, 'update'])->name('registration.update');
        Route::post('/matricula/{id}/confirmar', [RegistrationController::class, 'confirm'])->name('registration.confirm');
        Route::delete('/matricula/{id}', [RegistrationController::class, 'destroy'])->name('registration.destroy');

        // Pagamentos
        Route::get('/pagamento/adicionar', [PaymentController::class, 'create'])->name('payment.create');
        Route::post('/pagamento', [PaymentController::class, 'store'])->name('payment.store');
        Route::get('/pagamento/edit/{id}', [PaymentController::class, 'edit'])->name('payment.edit');
        Route::put('/pagamento/update/{id}', [PaymentController::class, 'update'])->name('payment.update');
        Route::post('/pagamento/{id}/confirmar', [PaymentController::class, 'confirm'])->name('payment.confirm');
        Route::post('/pagamento/{id}/anular', [PaymentController::class, 'annul'])->name('payment.annul');
        Route::delete('/pagamento/{id}', [PaymentController::class, 'destroy'])->name('payment.destroy');
    });

    // Rotas de Leitura, Detalhes, Impressão A4 e Exportação CSV (admin, editor e viewer)
    // Cursos: listagem, relatório imprimível/CSV e ficha de detalhes
    Route::get('/curso/list', [CourseController::class, 'index'])->name('course.index');
    Route::get('/curso/imprimir-relatorio', [CourseController::class, 'printReport'])->name('course.report');
    Route::get('/curso/exportar-relatorio', [CourseController::class, 'exportReport'])->name('course.report.export');
    Route::get('/curso/{id}', [CourseController::class, 'show'])->name('course.show');

    // Salas de Aula: listagem, relatório imprimível/CSV e ficha de detalhes
    Route::get('/sala/listar', [ClassroomController::class, 'index'])->name('classroom.index');
    Route::get('/sala/imprimir-relatorio', [ClassroomController::class, 'printReport'])->name('classroom.report');
    Route::get('/sala/exportar-relatorio', [ClassroomController::class, 'exportReport'])->name('classroom.report.export');
    Route::get('/sala/{id}', [ClassroomController::class, 'show'])->name('classroom.show');

    // Formadores: listagem, relatório imprimível/CSV e ficha de detalhes
    Route::get('/formador/listar', [TeacherController::class, 'index'])->name('teacher.index');
    Route::get('/formador/imprimir-relatorio', [TeacherController::class, 'printReport'])->name('teacher.report');
    Route::get('/formador/exportar-relatorio', [TeacherController::class, 'exportReport'])->name('teacher.report.export');
    Route::get('/formador/{id}', [TeacherController::class, 'show'])->name('teacher.show');

    // Turmas: listagem, relatório geral, impressão/exportação da pauta de formandos e ficha de detalhes
    Route::get('/turma/listar', [RoomController::class, 'index'])->name('room.index');
    Route::get('/turma/imprimir-relatorio', [RoomController::class, 'printReport'])->name('room.report');
    Route::get('/turma/exportar-relatorio', [RoomController::class, 'exportReport'])->name('room.report.export');
    Route::get('/turma/{id}/imprimir-formandos', [RoomController::class, 'printStudents'])->name('room.printStudents');
    Route::get('/turma/{id}/exportar-lista', [RoomController::class, 'exportStudents'])->name('room.exportStudents');
    Route::get('/turma/{id}', [RoomController::class, 'show'])->name('room.show');

    // Inscrições: listagem, relatório imprimível/CSV e ficha de detalhes
    Route::get('/inscricao/listar', [EnrollmentController::class, 'index'])->name('enrollment.index');
    Route::get('/inscricao/imprimir-relatorio', [EnrollmentController::class, 'printReport'])->name('enrollment.report');
    Route::get('/inscricao/exportar-relatorio', [EnrollmentController::class, 'exportReport'])->name('enrollment.report.export');
    Route::get('/inscricao/{id}', [EnrollmentController::class, 'show'])->name('enrollment.show');

    // Matrículas: listagem, relatório imprimível/CSV e ficha de detalhes
    Route::get('/matricula/listar', [RegistrationController::class, 'index'])->name('registration.index');
    Route::get('/matricula/imprimir-relatorio', [RegistrationController::class, 'printReport'])->name('registration.report');
    Route::get('/matricula/exportar-relatorio', [RegistrationController::class, 'exportReport'])->name('registration.report.export');
    Route::get('/matricula/{id}', [RegistrationController::class, 'show'])->name('registration.show');

    // Formandos: listagem de formandos com matrícula confirmada, relatório imprimível/CSV e ficha individual
    Route::get('/formando/listar', [StudentController::class, 'index'])->name('student.index');
    Route::get('/formando/imprimir-relatorio', [StudentController::class, 'printReport'])->name('student.report');
    Route::get('/formando/exportar-relatorio', [StudentController::class, 'exportReport'])->name('student.report.export');
    Route::get('/formando/{id}', [StudentController::class, 'show'])->name('student.show');

    // Finalistas: pesquisa de finalistas e emissão/impressão do certificado oficial com QR Code
    Route::get('/finalista/listar', [GraduateController::class, 'index'])->name('graduate.index');
    Route::get('/finalista/{id}/certificado', [GraduateController::class, 'certificate'])->name('graduate.certificate');

    // Pagamentos: listagem, relatório imprimível/CSV, emissão de factura/recibo em A4 e ficha de detalhes
    Route::get('/pagamento/listar', [PaymentController::class, 'index'])->name('payment.index');
    Route::get('/pagamento/imprimir-relatorio', [PaymentController::class, 'printReport'])->name('payment.report');
    Route::get('/pagamento/exportar-relatorio', [PaymentController::class, 'exportReport'])->name('payment.report.export');
    Route::get('/pagamento/{id}/factura', [PaymentController::class, 'invoice'])->name('payment.invoice');
    Route::get('/pagamento/{id}/recibo', [PaymentController::class, 'receipt'])->name('payment.receipt');
    Route::get('/pagamento/{id}', [PaymentController::class, 'show'])->name('payment.show');

    // Relatórios: adesão aos cursos, versão para impressão e exportação CSV
    Route::get('/relatorios/adesao-cursos', [ReportController::class, 'courseAdoption'])->name('report.courseAdoption');
    Route::get('/relatorios/adesao-cursos/imprimir', [ReportController::class, 'printCourseAdoption'])->name('report.courseAdoption.print');
    Route::get('/relatorios/adesao-cursos/exportar', [ReportController::class, 'exportCourseAdoption'])->name('report.courseAdoption.export');

    // Gestão de Utilizadores e Auditoria (exclusivo para Administrador)
    Route::middleware('role:admin')->group(function (): void {
        // CRUD completo de utilizadores do sistema e relatório imprimível/CSV
        Route::get('/utilizadores/listar', [UserController::class, 'index'])->name('user.index');
        Route::get('/utilizadores/imprimir-relatorio', [UserController::class, 'printReport'])->name('user.report');
        Route::get('/utilizadores/exportar-relatorio', [UserController::class, 'exportReport'])->name('user.report.export');
        Route::get('/utilizadores/adicionar', [UserController::class, 'create'])->name('user.create');
        Route::post('/utilizadores', [UserController::class, 'store'])->name('user.store');
        Route::get('/utilizadores/edit/{id}', [UserController::class, 'edit'])->name('user.edit');
        Route::put('/utilizadores/update/{id}', [UserController::class, 'update'])->name('user.update');
        Route::delete('/utilizadores/{id}', [UserController::class, 'destroy'])->name('user.destroy');

        // Consulta e relatório do histórico de actividades (logs de auditoria)
        Route::get('/utilizadores/logs', [ActivityLogController::class, 'index'])->name('activity-log.index');
        Route::get('/utilizadores/logs/imprimir-relatorio', [ActivityLogController::class, 'printReport'])->name('activity-log.report');
        Route::get('/utilizadores/logs/exportar-relatorio', [ActivityLogController::class, 'exportReport'])->name('activity-log.report.export');
    });
});
