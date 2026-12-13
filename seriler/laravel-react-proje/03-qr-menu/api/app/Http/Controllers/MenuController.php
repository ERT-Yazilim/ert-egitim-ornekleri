<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\JsonResponse;

class MenuController extends Controller
{
    /** GET /api/menu: müşterinin gördüğü menü. Yalnız satıştaki ürünler. */
    public function __invoke(): JsonResponse
    {
        $categories = Category::query()
            ->orderBy('position')->orderBy('id')
            ->with(['items' => fn ($q) => $q->where('is_available', true)])
            ->get()
            ->filter(fn (Category $c) => $c->items->isNotEmpty())
            ->map(fn (Category $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'items' => $c->items->map->only(['id', 'name', 'description', 'price'])->values(),
            ])
            ->values();

        return response()->json(['categories' => $categories]);
    }
}
