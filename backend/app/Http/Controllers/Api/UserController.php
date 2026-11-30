<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    /**
     * GET /api/users
     * Lista de usuarios ordenada por nombre (solo admin).
     * La usa el frontend para el selector "Asignar a" del formulario de tareas.
     */
    public function index(): AnonymousResourceCollection
    {
        $users = User::query()
            ->orderBy('name')
            ->get();

        return UserResource::collection($users);
    }
}