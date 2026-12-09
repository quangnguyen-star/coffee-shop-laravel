<x-app-layout>
    <div class="max-w-6xl mx-auto px-4 py-8">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <h1 class="font-bold text-2xl text-app_primary">Menu admin</h1>
            <div class="flex gap-2">
                <a href="{{ route('admin.menu.create') }}"
                    class="inline-flex items-center px-4 py-2 bg-app_primary rounded-md font-semibold text-xs text-white uppercase tracking-widest">Add item</a>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <x-secondary-button type="submit">Log out</x-secondary-button>
                </form>
            </div>
        </div>

        @if (session('success'))
            <div role="status" data-testid="admin-flash" class="mb-4 p-4 bg-green-600 text-white rounded">{{ session('success') }}</div>
        @endif

        @forelse ($products as $product)
            @if ($loop->first)
                <ul class="space-y-3">
            @endif
            <li class="bg-white rounded shadow p-4 flex flex-col md:flex-row md:items-center md:justify-between gap-3"
                data-testid="menu-item-{{ $product->id }}">
                <div>
                    <p class="font-semibold" data-testid="menu-item-title-{{ $product->id }}">{{ $product->title }}</p>
                    <p class="text-sm text-gray-600">
                        {{ $product->category?->title }} &middot;
                        <span data-testid="menu-item-price-{{ $product->id }}">{{ $product->price }}</span>
                        @if ($product->hidden)
                            &middot; <span data-testid="menu-item-hidden-{{ $product->id }}" class="font-semibold">Hidden</span>
                        @endif
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('admin.menu.edit', $product->id) }}"
                        aria-label="Edit {{ $product->title }}" data-testid="edit-{{ $product->id }}"
                        class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md text-xs font-semibold uppercase">Edit</a>
                    <form method="POST" action="{{ route('admin.menu.toggle-hidden', $product->id) }}">
                        @csrf
                        <x-secondary-button type="submit" data-testid="toggle-hidden-{{ $product->id }}"
                            aria-label="{{ $product->hidden ? 'Unhide' : 'Hide' }} {{ $product->title }}">
                            {{ $product->hidden ? 'Unhide' : 'Hide' }}
                        </x-secondary-button>
                    </form>
                    <form method="POST" action="{{ route('admin.menu.destroy', $product->id) }}">
                        @csrf
                        @method('DELETE')
                        <x-danger-button data-testid="delete-{{ $product->id }}"
                            aria-label="Delete {{ $product->title }}">Delete</x-danger-button>
                    </form>
                </div>
            </li>
            @if ($loop->last)
                </ul>
            @endif
        @empty
            <p class="text-gray-600">No menu items yet. Use "Add item" to create the first one.</p>
        @endforelse

        <div class="mt-6">{{ $products->links() }}</div>
    </div>
</x-app-layout>
