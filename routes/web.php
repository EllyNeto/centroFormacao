<?php

use App\Http\Controllers\classroomController;
use App\Http\Controllers\courseController;
use App\Http\Controllers\dashboardController;
use App\Http\Controllers\enrollmentController;
use App\Http\Controllers\registrationController;
use App\Http\Controllers\roomController;
use App\Http\Controllers\teacherController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', [dashboardController::class, 'index'])->name('dashboard.index');
Route::redirect('/dashboard', '/');
Route::redirect('/dashboard/index', '/');
Route::redirect('/admin/dashboard/index', '/');

// Rotas de Gestão de Cursos
Route::get('/curso/list', [courseController::class, 'index'])->name('course.index');
Route::get('/curso/adicionar', [courseController::class, 'create'])->name('course.create');
Route::post('/curso', [courseController::class, 'store'])->name('course.store');
Route::get('/curso/{id}', [courseController::class, 'show'])->name('course.show');
Route::get('/curso/edit/{id}', [courseController::class, 'edit'])->name('course.edit');
Route::put('/curso/update/{id}', [courseController::class, 'update'])->name('course.update');
Route::delete('/curso/{id}', [courseController::class, 'destroy'])->name('course.destroy');

// Rotas de Gestão de Salas
Route::get('/sala/listar', [classroomController::class, 'index'])->name('classroom.index');
Route::get('/sala/adicionar', [classroomController::class, 'create'])->name('classroom.create');
Route::post('/sala', [classroomController::class, 'store'])->name('classroom.store');
Route::get('/sala/{id}', [classroomController::class, 'show'])->name('classroom.show');
Route::get('/sala/edit/{id}', [classroomController::class, 'edit'])->name('classroom.edit');
Route::put('/sala/update/{id}', [classroomController::class, 'update'])->name('classroom.update');
Route::delete('/sala/{id}', [classroomController::class, 'destroy'])->name('classroom.destroy');

// Rotas de Gestão de Formadores
Route::get('/formador/listar', [teacherController::class, 'index'])->name('teacher.index');
Route::get('/formador/adicionar', [teacherController::class, 'create'])->name('teacher.create');
Route::post('/formador', [teacherController::class, 'store'])->name('teacher.store');
Route::get('/formador/{id}', [teacherController::class, 'show'])->name('teacher.show');
Route::get('/formador/edit/{id}', [teacherController::class, 'edit'])->name('teacher.edit');
Route::put('/formador/update/{id}', [teacherController::class, 'update'])->name('teacher.update');
Route::delete('/formador/{id}', [teacherController::class, 'destroy'])->name('teacher.destroy');

// Rotas de Gestão de Turmas
Route::get('/turma/listar', [roomController::class, 'index'])->name('room.index');
Route::get('/turma/adicionar', [roomController::class, 'create'])->name('room.create');
Route::post('/turma', [roomController::class, 'store'])->name('room.store');
Route::get('/turma/{id}', [roomController::class, 'show'])->name('room.show');
Route::get('/turma/{id}/imprimir-formandos', [roomController::class, 'printStudents'])->name('room.printStudents');
Route::get('/turma/edit/{id}', [roomController::class, 'edit'])->name('room.edit');
Route::put('/turma/update/{id}', [roomController::class, 'update'])->name('room.update');
Route::delete('/turma/{id}', [roomController::class, 'destroy'])->name('room.destroy');

// Rotas de Gestão de Formandos (Alunos)
// Route::get('/formando/listar', [StudentController::class, 'index'])->name('student.index');
// Route::get('/formando/adicionar', [StudentController::class, 'create'])->name('student.create');
// Route::post('/formando', [StudentController::class, 'store'])->name('student.store');
// Route::get('/formando/{id}', [StudentController::class, 'show'])->name('student.show');
// Route::get('/formando/edit/{id}', [StudentController::class, 'edit'])->name('student.edit');
// Route::put('/formando/update/{id}', [StudentController::class, 'update'])->name('student.update');
// Route::delete('/formando/{id}', [StudentController::class, 'destroy'])->name('student.destroy');

// Rotas de Gestão de Inscrições
Route::get('/inscricao/listar', [enrollmentController::class, 'index'])->name('enrollment.index');
Route::get('/inscricao/adicionar', [enrollmentController::class, 'create'])->name('enrollment.create');
Route::post('/inscricao', [enrollmentController::class, 'store'])->name('enrollment.store');
Route::get('/inscricao/{id}', [enrollmentController::class, 'show'])->name('enrollment.show');
Route::get('/inscricao/edit/{id}', [enrollmentController::class, 'edit'])->name('enrollment.edit');
Route::put('/inscricao/update/{id}', [enrollmentController::class, 'update'])->name('enrollment.update');
Route::delete('/inscricao/{id}', [enrollmentController::class, 'destroy'])->name('enrollment.destroy');
// Ação específica: efetivar inscrição com propina paga em formando oficial
// Route::post('/inscricao/{id}/efectivar', [StudentController::class, 'storeFromEnrollment'])->name('enrollment.enroll');

// Rotas de Gestão de Matrículas
Route::get('/matricula/listar', [registrationController::class, 'index'])->name('registration.index');
Route::get('/matricula/adicionar', [registrationController::class, 'create'])->name('registration.create');
Route::post('/matricula', [registrationController::class, 'store'])->name('registration.store');
Route::get('/matricula/{id}', [registrationController::class, 'show'])->name('registration.show');
Route::get('/matricula/edit/{id}', [registrationController::class, 'edit'])->name('registration.edit');
Route::put('/matricula/update/{id}', [registrationController::class, 'update'])->name('registration.update');
Route::delete('/matricula/{id}', [registrationController::class, 'destroy'])->name('registration.destroy');

// Rotas de Gestão de Pagamentos
// Route::get('/pagamento/listar', [PaymentController::class, 'index'])->name('payment.index');
// Route::get('/pagamento/adicionar', [PaymentController::class, 'create'])->name('payment.create');
// Route::post('/pagamento', [PaymentController::class, 'store'])->name('payment.store');
// Route::get('/pagamento/{id}', [PaymentController::class, 'show'])->name('payment.show');
// Route::get('/pagamento/edit/{id}', [PaymentController::class, 'edit'])->name('payment.edit');
// Route::put('/pagamento/update/{id}', [PaymentController::class, 'update'])->name('payment.update');
// Route::delete('/pagamento/{id}', [PaymentController::class, 'destroy'])->name('payment.destroy');
