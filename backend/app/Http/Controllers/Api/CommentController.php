<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comment\IndexCommentRequest;
use App\Http\Requests\Comment\StoreCommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CommentController extends Controller
{
    /**
     * GET /api/tasks/{task}/comments
     * Lista los comentarios de la tarea, del más reciente al más antiguo, paginados.
     */
    public function index(IndexCommentRequest $request, Task $task): AnonymousResourceCollection
    {
        $comments = $task->comments()
            ->with('user')
            ->latest()
            ->latest('id') // desempate si dos comentarios tienen la misma hora
            ->paginate($request->integer('per_page', 10));

        return CommentResource::collection($comments);
    }

    /**
     * POST /api/tasks/{task}/comments
     * Agrega un comentario a la tarea. El autor es el usuario del token.
     */
    public function store(StoreCommentRequest $request, Task $task): JsonResponse
    {
        $comment = $task->comments()->create([
            'body' => $request->validated('body'),
            'user_id' => $request->user()->id,
        ]);

        return CommentResource::make($comment->load('user'))
            ->response()
            ->setStatusCode(201);
    }
}