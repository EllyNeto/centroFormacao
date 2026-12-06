<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\classroomController;
use App\Http\Controllers\courseController;
use App\Http\Controllers\dashboardController;
use App\Http\Controllers\enrollmentController;
use App\Http\Controllers\paymentController;
use App\Http\Controllers\registrationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\roomController;
use App\Http\Controllers\teacherController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rotas Web do Sistema de Gestão do Centro de Formação (Academia)
|--------------------------------------------------------------------------
|
| Controlo de acesso por níveis:
| - `admin`  (Administrador): acesso total + gestão de utilizadores.
| - `editor` (Editor): visualização + criação, edição, confirmação e eliminação operacional.
| - `viewer` (Visualizador): apenas leitura, relatórios, impressão A4 e exportação CSV.
|
*/

// Rotas de Autenticação e Recuperação de Palavra-passe
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.store');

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

// Rotas Protegidas do Painel Administrativo
Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Painel de Controlo Principal (acessível a admin, editor e viewer)
    Route::get('/', [dashboardController::class, 'index'])->name('dashboard.index');
    Route::redirect('/dashboard', '/');
    Route::redirect('/dashboard/index', '/');
    Route::redirect('/admin/dashboard/index', '/');

    // Operações de Escrita Académica e Financeira (apenas admin e editor — antes das rotas /{id})
    Route::middleware('role:admin,editor')->group(function (): void {
        // Cursos
        Route::get('/curso/adicionar', [courseController::class, 'create'])->name('course.create');
        Route::post('/curso', [courseController::class, 'store'])->name('course.store');
        Route::get('/curso/edit/{id}', [courseController::class, 'edit'])->name('course.edit');
        Route::put('/curso/update/{id}', [courseController::class, 'update'])->name('course.update');
        Route::delete('/curso/{id}', [courseController::class, 'destroy'])->name('course.destroy');

        // Salas de Aula
        Route::get('/sala/adicionar', [classroomController::class, 'create'])->name('classroom.create');
        Route::post('/sala', [classroomController::class, 'store'])->name('classroom.store');
        Route::get('/sala/edit/{id}', [classroomController::class, 'edit'])->name('classroom.edit');
        Route::put('/sala/update/{id}', [classroomController::class, 'update'])->name('classroom.update');
        Route::delete('/sala/{id}', [classroomController::class, 'destroy'])->name('classroom.destroy');

        // Formadores
        Route::get('/formador/adicionar', [teacherController::class, 'create'])->name('teacher.create');
        Route::post('/formador', [teacherController::class, 'store'])->name('teacher.store');
        Route::get('/formador/edit/{id}', [teacherController::class, 'edit'])->name('teacher.edit');
        Route::put('/formador/update/{id}', [teacherController::class, 'update'])->name('teacher.update');
        Route::delete('/formador/{id}', [teacherController::class, 'destroy'])->name('teacher.destroy');

        // Turmas
        Route::get('/turma/adicionar', [roomController::class, 'create'])->name('room.create');
        Route::post('/turma', [roomController::class, 'store'])->name('room.store');
        Route::get('/turma/edit/{id}', [roomController::class, 'edit'])->name('room.edit');
        Route::put('/turma/update/{id}', [roomController::class, 'update'])->name('room.update');
        Route::delete('/turma/{id}', [roomController::class, 'destroy'])->name('room.destroy');

        // Inscrições
        Route::get('/inscricao/adicionar', [enrollmentController::class, 'create'])->name('enrollment.create');
        Route::post('/inscricao', [enrollmentController::class, 'store'])->name('enrollment.store');
        Route::get('/inscricao/edit/{id}', [enrollmentController::class, 'edit'])->name('enrollment.edit');
        Route::put('/inscricao/update/{id}', [enrollmentController::class, 'update'])->name('enrollment.update');
        Route::delete('/inscricao/{id}', [enrollmentController::class, 'destroy'])->name('enrollment.destroy');

        // Matrículas
        Route::get('/matricula/adicionar', [registrationController::class, 'create'])->name('registration.create');
        Route::post('/matricula', [registrationController::class, 'store'])->name('registration.store');
        Route::get('/matricula/edit/{id}', [registrationController::class, 'edit'])->name('registration.edit');
        Route::put('/matricula/update/{id}', [registrationController::class, 'update'])->name('registration.update');
        Route::post('/matricula/{id}/confirmar', [registrationController::class, 'confirm'])->name('registration.confirm');
        Route::delete('/matricula/{id}', [registrationController::class, 'destroy'])->name('registration.destroy');

        // Pagamentos
        Route::get('/pagamento/adicionar', [paymentController::class, 'create'])->name('payment.create');
        Route::post('/pagamento', [paymentController::class, 'store'])->name('payment.store');
        Route::get('/pagamento/edit/{id}', [paymentController::class, 'edit'])->name('payment.edit');
        Route::put('/pagamento/update/{id}', [paymentController::class, 'update'])->name('payment.update');
        Route::post('/pagamento/{id}/confirmar', [paymentController::class, 'confirm'])->name('payment.confirm');
        Route::post('/pagamento/{id}/anular', [paymentController::class, 'annul'])->name('payment.annul');
        Route::delete('/pagamento/{id}', [paymentController::class, 'destroy'])->name('payment.destroy');
    });

    // Rotas de Leitura, Detalhes, Impressão A4 e Exportação CSV (admin, editor e viewer)
    Route::get('/curso/list', [courseController::class, 'index'])->name('course.index');
    Route::get('/curso/{id}', [courseController::class, 'show'])->name('course.show');

    Route::get('/sala/listar', [classroomController::class, 'index'])->name('classroom.index');
    Route::get('/sala/{id}', [classroomController::class, 'show'])->name('classroom.show');

    Route::get('/formador/listar', [teacherController::class, 'index'])->name('teacher.index');
    Route::get('/formador/{id}', [teacherController::class, 'show'])->name('teacher.show');

    Route::get('/turma/listar', [roomController::class, 'index'])->name('room.index');
    Route::get('/turma/{id}/imprimir-formandos', [roomController::class, 'printStudents'])->name('room.printStudents');
    Route::get('/turma/{id}/exportar-lista', [roomController::class, 'exportStudents'])->name('room.exportStudents');
    Route::get('/turma/{id}', [roomController::class, 'show'])->name('room.show');

    Route::get('/inscricao/listar', [enrollmentController::class, 'index'])->name('enrollment.index');
    Route::get('/inscricao/{id}', [enrollmentController::class, 'show'])->name('enrollment.show');

    Route::get('/matricula/listar', [registrationController::class, 'index'])->name('registration.index');
    Route::get('/matricula/{id}', [registrationController::class, 'show'])->name('registration.show');

    Route::get('/pagamento/listar', [paymentController::class, 'index'])->name('payment.index');
    Route::get('/pagamento/{id}/factura', [paymentController::class, 'invoice'])->name('payment.invoice');
    Route::get('/pagamento/{id}/recibo', [paymentController::class, 'receipt'])->name('payment.receipt');
    Route::get('/pagamento/{id}', [paymentController::class, 'show'])->name('payment.show');

    Route::get('/relatorios/adesao-cursos', [ReportController::class, 'courseAdoption'])->name('report.courseAdoption');
    Route::get('/relatorios/adesao-cursos/imprimir', [ReportController::class, 'printCourseAdoption'])->name('report.courseAdoption.print');
    Route::get('/relatorios/adesao-cursos/exportar', [ReportController::class, 'exportCourseAdoption'])->name('report.courseAdoption.export');

    // Gestão de Utilizadores (exclusivo para Administrador)
    Route::middleware('role:admin')->group(function (): void {
        Route::get('/utilizadores/listar', [UserController::class, 'index'])->name('user.index');
        Route::get('/utilizadores/adicionar', [UserController::class, 'create'])->name('user.create');
        Route::post('/utilizadores', [UserController::class, 'store'])->name('user.store');
        Route::get('/utilizadores/edit/{id}', [UserController::class, 'edit'])->name('user.edit');
        Route::put('/utilizadores/update/{id}', [UserController::class, 'update'])->name('user.update');
        Route::delete('/utilizadores/{id}', [UserController::class, 'destroy'])->name('user.destroy');
    });
});
