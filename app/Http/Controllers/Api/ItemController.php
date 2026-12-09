<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Middleware\ApiAuth;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ItemController extends Controller
{
    private function present(Product $product): array
    {
        $product->loadMissing('category');

        return [
            'id' => $product->id,
            'title' => $product->title,
            'description' => $product->description,
            'price' => $product->price,
            'image_url' => $product->image_url,
            'category_id' => $product->category_id,
            'category' => $product->category
                ? ['id' => $product->category->id, 'title' => $product->category->title]
                : null,
            'hidden' => (bool) $product->hidden,
        ];
    }

    private function isStaff(Request $request): bool
    {
        return ApiAuth::resolve($request)?->isStaff() ?? false;
    }

    public function index(Request $request): JsonResponse
    {
        $query = Product::with('category')->orderBy('id');
        if (! $this->isStaff($request)) {
            $query->visible();
        }

        return response()->json(['data' => $query->get()->map(fn ($p) => $this->present($p))->values()]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $product = Product::find($id);
        if (! $product || ($product->hidden && ! $this->isStaff($request))) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        return response()->json($this->present($product));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'price' => ['required', 'integer', 'min:0'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'image_url' => ['nullable', 'string'],
            'hidden' => ['nullable', 'boolean'],
        ]);
        $data['image_url'] = $data['image_url'] ?? '';
        $data['hidden'] = $data['hidden'] ?? false;

        return response()->json($this->present(Product::create($data)), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $product = Product::find($id);
        if (! $product) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'required', 'string'],
            'price' => ['sometimes', 'required', 'integer', 'min:0'],
            'category_id' => ['sometimes', 'required', 'integer', 'exists:categories,id'],
            'image_url' => ['sometimes', 'nullable', 'string'],
            'hidden' => ['sometimes', 'required', 'boolean'],
        ]);
        if (array_key_exists('image_url', $data)) {
            $data['image_url'] = $data['image_url'] ?? '';
        }
        $product->update($data);

        return response()->json($this->present($product->refresh()));
    }

    public function destroy(int $id): Response|JsonResponse
    {
        $product = Product::find($id);
        if (! $product) {
            return response()->json(['message' => 'Not found.'], 404);
        }
        $product->delete();

        return response()->noContent();
    }
}
