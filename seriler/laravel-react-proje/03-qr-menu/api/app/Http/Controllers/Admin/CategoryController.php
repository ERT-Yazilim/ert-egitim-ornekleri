<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        // Yönetim ekranı tükenen ürünleri de görmeli.
        return response()->json(Category::with('items')->orderBy('position')->orderBy('id')->get());
    }

    public function store(Request $request): JsonResponse
    {
        return response()->json(Category::create($this->validated($request)), 201);
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        $category->update($this->validated($request, partial: true));

        return response()->json($category);
    }

    public function destroy(Category $category): JsonResponse
    {
        $category->delete(); // Ürünleri de silinir (cascadeOnDelete)

        return response()->json(null, 204);
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'name' => [$required, 'string', 'max:100'],
            'position' => ['sometimes', 'integer', 'min:0', 'max:1000'],
        ]);
    }
}
