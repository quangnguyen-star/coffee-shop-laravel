<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function index()
    {
        $products = Product::with('category')->orderBy('id', 'desc')->paginate(15);

        return view('admin.menu.index', ['products' => $products]);
    }

    public function create()
    {
        return view('admin.menu.form', [
            'product' => new Product(),
            'categories' => Category::all(),
        ]);
    }

    public function store(Request $request)
    {
        $product = new Product();
        $this->fill($product, $this->validated($request));
        $product->save();

        return redirect()->route('admin.menu.index')->with('success', 'Menu item added.');
    }

    public function edit($id)
    {
        return view('admin.menu.form', [
            'product' => Product::findOrFail($id),
            'categories' => Category::all(),
        ]);
    }

    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        $this->fill($product, $this->validated($request));
        $product->save();

        return redirect()->route('admin.menu.index')->with('success', 'Menu item updated.');
    }

    public function toggleHidden($id)
    {
        $product = Product::findOrFail($id);
        $product->hidden = !$product->hidden;
        $product->save();

        return redirect()->route('admin.menu.index')
            ->with('success', $product->hidden ? 'Menu item hidden.' : 'Menu item is visible again.');
    }

    public function destroy($id)
    {
        Product::findOrFail($id)->delete();

        return redirect()->route('admin.menu.index')->with('success', 'Menu item deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'price' => ['required', 'integer', 'min:0'],
            'category_id' => ['required', 'exists:categories,id'],
            'image_url' => ['required', 'url'],
            'hidden' => ['nullable', 'boolean'],
        ]);
    }

    private function fill(Product $product, array $data): void
    {
        $product->title = $data['title'];
        $product->description = $data['description'];
        $product->price = $data['price'];
        $product->category_id = $data['category_id'];
        $product->image_url = $data['image_url'];
        $product->hidden = !empty($data['hidden']);
    }
}
