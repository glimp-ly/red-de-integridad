<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\YoutubeController;
use App\Http\Controllers\Admin\PublicationController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\CorreoController;
use App\Http\Controllers\Admin\ObservatoryController;
use App\Http\Controllers\Admin\ActividadController;
use App\Http\Controllers\OecePerfilProvController;

// Páginas públicas (ya tienen el middleware "web" por defecto)
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/buscador-obras', [PageController::class, 'buscadorObras'])->name('buscador-obras');
Route::get('/infobras', [PageController::class, 'buscadorObras'])->name('infobras');
Route::get('/quienes-somos', [PageController::class, 'about'])->name('about');
Route::get('/que-hacemos', [PageController::class, 'services'])->name('services');
Route::get('/publicaciones', [PageController::class, 'publications'])->name('publications');
Route::get('/observatorio', [PageController::class, 'observatory'])->name('observatory');
Route::get('/contacto', [PageController::class, 'contact'])->name('contact');
Route::post('/contacto', [PageController::class, 'processContact'])->name('contact.process');
Route::get('/actividades', [PageController::class, 'actividades'])->name('actividades');

// OECE - consulta de proveedor por CUI/identificador (endpoints aislados)
Route::get('/oece', [OecePerfilProvController::class, 'form'])->name('oece.form');
Route::get('/oece/proveedor', [OecePerfilProvController::class, 'consultar'])->name('oece.proveedor.consultar');
Route::get('/oece/proveedor/{cui}', [OecePerfilProvController::class, 'show'])->name('oece.proveedor.show');

// Autenticación
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');

// Logout (normalmente con auth)
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Rutas ADMIN (protegidas por middleware 'admin')
Route::middleware(['admin'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Publicaciones Admin
    Route::resource('publications', PublicationController::class)
        ->names('admin.publications');

    Route::post('publications/refresh-videos', [PublicationController::class, 'refreshVideos'])
        ->name('admin.publications.refresh-videos');

    // Usuarios Admin
    Route::resource('users', UserController::class)
        ->names('admin.users');

    // Actividades Admin
    Route::resource('admin/actividades', ActividadController::class)
        ->names('admin.actividades')
        ->parameters(['actividades' => 'actividad']);

    // Observatorio Admin
    Route::resource('admin/observatorios', ObservatoryController::class)
        ->names('admin.observatorios')
        ->parameters(['observatorios' => 'observatorio']);


    // Youtube / Videos
    Route::get('/videos', [YoutubeController::class, 'index'])
        ->name('videos.index');
    // /videos?limit=12
    // /videos?refresh=1

    // CORREO (antes WEBMAIL)
    Route::get('/correo/login', [CorreoController::class, 'login'])->name('admin.webmail.login');
    Route::post('/correo/connect', [CorreoController::class, 'connect'])->name('admin.webmail.connect');
    Route::get('/correo', [CorreoController::class, 'index'])->name('admin.webmail.index');
    Route::get('/correo/compose', [CorreoController::class, 'compose'])->name('admin.webmail.compose');
    Route::post('/correo/send', [CorreoController::class, 'send'])->name('admin.webmail.send');
    Route::get('/correo/message/{uid}', [CorreoController::class, 'show'])->name('admin.webmail.show');
    Route::delete('/correo/message/{uid}', [CorreoController::class, 'delete'])->name('admin.webmail.delete');
    Route::post('/correo/conversation/delete', [CorreoController::class, 'deleteConversation'])->name('admin.webmail.deleteConversation');
    Route::post('/correo/logout', [CorreoController::class, 'logout'])->name('admin.webmail.logout');
});

// API INFOBRAS (Consumida por el Observatorio y componentes interactivos de la web)
Route::prefix('api/infobras')->name('web.api.infobras.')->group(function () {
    Route::get('/cui/{cui}', [\App\Http\Controllers\Api\InfobrasApiController::class, 'consultar'])->name('cui');
    Route::post('/consultar', [\App\Http\Controllers\Api\InfobrasApiController::class, 'consultar'])->name('consultar');
    Route::post('/consultar-lote', [\App\Http\Controllers\Api\InfobrasApiController::class, 'consultarLote'])->name('consultar-lote');
    Route::get('/estado', [\App\Http\Controllers\Api\InfobrasApiController::class, 'estadoServicio'])->name('estado');
});


