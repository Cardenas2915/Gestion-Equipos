<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\ActivityLogController;
use Illuminate\Support\Facades\Route;

/*
| Rutas de la API
| Todas estas rutas llevan el prefijo /api automáticamente.
*/

// ── Autenticación ────────────────────────────────────────────
Route::prefix('auth')->group(function () {

    // Público. throttle:5,1 = máximo 5 intentos por minuto (frena ataques de fuerza bruta)
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    // Público: acepta un token vencido para cambiarlo por uno nuevo
    Route::post('refresh', [AuthController::class, 'refresh']);

    // Requieren un token válido
    Route::middleware('auth:api')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
    });
});

// ── Rutas protegidas ─────────────────────────────────────────
Route::middleware('auth:api')->group(function () {

    // Solo administradores
    Route::middleware('role:admin')->group(function () {
        // CRUD completo de proyectos: index, store, show, update, destroy
        Route::apiResource('projects', ProjectController::class);

        // Lista de usuarios
        Route::get('users', [UserController::class, 'index']);
    });

    // Tareas: admin y member. Los permisos los controla TaskPolicy.
    Route::apiResource('tasks', TaskController::class);

        // Cambio de estado con validación de transiciones
    Route::patch('tasks/{task}/status', [TaskController::class, 'changeStatus']);

    // Comentarios de una tarea
    Route::get('tasks/{task}/comments', [CommentController::class, 'index']);
    Route::post('tasks/{task}/comments', [CommentController::class, 'store']);

    
    // Historial de actividad de una tarea
    Route::get('tasks/{task}/activity', [ActivityLogController::class, 'index']);

        // Resumen del dashboard (contadores y próximas a vencer)
    Route::get('dashboard', DashboardController::class);
});