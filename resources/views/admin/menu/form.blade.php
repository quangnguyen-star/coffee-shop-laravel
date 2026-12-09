@php($editing = $product->exists)
<x-app-layout>
    <div class="max-w-2xl mx-auto px-4 py-8">
        <h1 class="mb-6 font-bold text-2xl text-app_primary">{{ $editing ? 'Edit menu item' : 'Add menu item' }}</h1>

        <form method="POST" data-testid="menu-form"
            action="{{ $editing ? route('admin.menu.update', $product->id) : route('admin.menu.store') }}">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <div class="mb-4">
                <label for="title" class="block text-gray-700 font-bold mb-2">Title</label>
                <input type="text" name="title" id="title" value="{{ old('title', $product->title) }}" required
                    class="w-full p-2 border-2 bg-app_cream border-gray-300 rounded">
                <x-input-error :messages="$errors->get('title')" class="mt-2" />
            </div>

            <div class="mb-4">
                <label for="description" class="block text-gray-700 font-bold mb-2">Description</label>
                <textarea name="description" id="description" rows="3" required
                    class="w-full p-2 border-2 bg-app_cream border-gray-300 rounded">{{ old('description', $product->description) }}</textarea>
                <x-input-error :messages="$errors->get('description')" class="mt-2" />
            </div>

            <div class="mb-4">
                <label for="price" class="block text-gray-700 font-bold mb-2">Price</label>
                <input type="number" step="1" min="0" name="price" id="price" value="{{ old('price', $product->price) }}" required
                    class="w-full p-2 border-2 bg-app_cream border-gray-300 rounded">
                <x-input-error :messages="$errors->get('price')" class="mt-2" />
            </div>

            <div class="mb-4">
                <label for="category_id" class="block text-gray-700 font-bold mb-2">Category</label>
                <select name="category_id" id="category_id" required
                    class="w-full p-2 border-2 bg-app_cream border-gray-300 rounded">
                    <option value="">Select a category</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id) === (string) $category->id)>{{ $category->title }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
            </div>

            <div class="mb-4">
                <label for="image_url" class="block text-gray-700 font-bold mb-2">Image URL</label>
                <input type="url" name="image_url" id="image_url" value="{{ old('image_url', $product->image_url) }}" required
                    class="w-full p-2 border-2 bg-app_cream border-gray-300 rounded">
                <x-input-error :messages="$errors->get('image_url')" class="mt-2" />
            </div>

            <div class="mb-6">
                <input type="hidden" name="hidden" value="0">
                <label for="hidden" class="inline-flex items-center">
                    <input type="checkbox" name="hidden" id="hidden" value="1" class="rounded border-gray-300"
                        @checked(old('hidden', $product->hidden))>
                    <span class="ms-2 text-gray-700">Hidden from the public menu</span>
                </label>
            </div>

            <div class="flex gap-2">
                <x-primary-button>{{ $editing ? 'Save changes' : 'Add item' }}</x-primary-button>
                <a href="{{ route('admin.menu.index') }}"
                    class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md text-xs font-semibold uppercase">Cancel</a>
            </div>
        </form>
    </div>
</x-app-layout>
