<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TaskController extends Controller
{
    /** GET /api/tasks: en yeni görev en üstte. */
    public function index(): JsonResponse
    {
        return response()->json(Task::latest()->get());
    }

    /** POST /api/tasks */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
        ]);

        return response()->json(Task::create($data), 201);
    }

    /** PATCH /api/tasks/{task}: başlığı ya da tamamlanma durumunu değiştirir. */
    public function update(Request $request, Task $task): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:200'],
            'done' => ['sometimes', 'boolean'],
        ]);

        $task->update($data);

        return response()->json($task);
    }

    /** DELETE /api/tasks/{task} */
    public function destroy(Task $task): Response
    {
        $task->delete();

        return response()->noContent();
    }
}
