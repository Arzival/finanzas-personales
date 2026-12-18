<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['categories' => Category::query()->orderBy('kind')->orderBy('position')->orderBy('name')->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        return response()->json(['category' => Category::create($this->validated($request))], 201);
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        $category->update($this->validated($request));

        return response()->json(['category' => $category->fresh()]);
    }

    public function destroy(Category $category): JsonResponse
    {
        $category->update(['archived' => true]);

        return response()->json(['archived' => true]);
    }

    private function validated(Request $request): array
    {
        return $request->validate(['name' => 'required|string|max:60', 'kind' => ['required', Rule::in(['ingreso', 'gasto'])], 'icon' => 'nullable|string|max:16', 'color' => 'sometimes|string|max:9', 'keywords' => 'nullable|array|max:30', 'keywords.*' => 'string|max:40', 'archived' => 'sometimes|boolean', 'position' => 'sometimes|integer|min:0']);
    }
}
