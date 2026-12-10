<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\CatalogController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\InstitutionLogoController;
use App\Http\Controllers\Legal\ConsentController;
use App\Http\Controllers\Legal\MyDataController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\Teaching\AttendanceController;
use App\Http\Controllers\Teaching\GradeController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('welcome'))->name('inicio');
Route::view('/privacidad', 'legal.privacy')->name('legal.privacy');
Route::view('/terminos', 'legal.terms')->name('legal.terms');
Route::get('/institucion/escudo', InstitutionLogoController::class)->name('institution.logo');

Route::middleware(['guest', 'throttle:auth'])->group(function () {
    Route::get('/ingresar', [LoginController::class, 'create'])->name('login');
    Route::post('/ingresar', [LoginController::class, 'store'])->name('login.store');

    Route::get('/recuperar', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/recuperar', [PasswordResetController::class, 'email'])->name('password.email');
    Route::get('/restablecer/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/restablecer', [PasswordResetController::class, 'update'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/panel', PanelController::class)->name('panel');
    Route::post('/salir', [LoginController::class, 'destroy'])->name('logout');
    Route::post('/salir/otros-dispositivos', [LoginController::class, 'destroyOthers'])
        ->middleware('throttle:auth')
        ->name('logout.others');

    Route::get('/autorizacion', [ConsentController::class, 'create'])->name('consent.create');
    Route::post('/autorizacion', [ConsentController::class, 'store'])->name('consent.store');
    Route::get('/mis-datos', [MyDataController::class, 'show'])->name('my-data.show');
    Route::get('/mis-datos/descargar', [MyDataController::class, 'download'])
        ->middleware('throttle:exports')
        ->name('my-data.download');
});

Route::middleware('auth')->group(function () {
    Route::get('/estudiantes/{student}', [StudentController::class, 'show'])->name('students.show');
    Route::get('/estudiantes/{student}/boletin', [StudentController::class, 'report'])->name('students.report');
});

Route::middleware(['auth', 'role:administrador,docente', 'throttle:writes'])->group(function () {
    Route::get('/asistencia', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::get('/asistencia/{courseSubject}', [AttendanceController::class, 'edit'])->name('attendance.edit');
    Route::put('/asistencia/{courseSubject}', [AttendanceController::class, 'update'])->name('attendance.update');

    Route::get('/notas', [GradeController::class, 'index'])->name('grades.index');
    Route::get('/notas/{courseSubject}', [GradeController::class, 'edit'])->name('grades.edit');
    Route::put('/notas/{courseSubject}/{period}', [GradeController::class, 'update'])->name('grades.update');
});

Route::middleware(['auth', 'role:administrador', 'throttle:writes'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('usuarios', UserController::class)->except('show')
        ->parameters(['usuarios' => 'user'])->names('users');
    Route::resource('asignaturas', SubjectController::class)->except('show')
        ->parameters(['asignaturas' => 'subject'])->names('subjects');

    Route::get('/auditoria', [AuditController::class, 'index'])->name('audit.index');
    Route::get('/auditoria/exportar', [AuditController::class, 'export'])->middleware('throttle:exports')->name('audit.export');

    Route::get('/institucion', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/institucion', [SettingsController::class, 'update'])->name('settings.update');

    Route::get('/catalogos/{catalog}', [CatalogController::class, 'index'])->name('catalogs.index');
    Route::get('/catalogos/{catalog}/nuevo', [CatalogController::class, 'create'])->name('catalogs.create');
    Route::post('/catalogos/{catalog}', [CatalogController::class, 'store'])->name('catalogs.store');
    Route::get('/catalogos/{catalog}/{id}/editar', [CatalogController::class, 'edit'])->whereNumber('id')->name('catalogs.edit');
    Route::put('/catalogos/{catalog}/{id}', [CatalogController::class, 'update'])->whereNumber('id')->name('catalogs.update');
    Route::delete('/catalogos/{catalog}/{id}', [CatalogController::class, 'destroy'])->whereNumber('id')->name('catalogs.destroy');
});
