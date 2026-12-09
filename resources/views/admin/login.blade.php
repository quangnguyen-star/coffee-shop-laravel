<x-app-layout>
    <div class="flex flex-col items-center py-12 w-full">
        <div class="w-full px-4 md:px-0 md:w-1/2 lg:w-1/3">
            <h1 class="mb-4 font-bold text-2xl text-app_primary">Staff login</h1>

            <form method="POST" action="{{ route('admin.login.store') }}" data-testid="admin-login-form">
                @csrf

                <div class="mb-4">
                    <label for="email" class="block text-gray-700 font-bold mb-2">Email</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus
                        autocomplete="username"
                        class="w-full p-2 border-2 bg-app_cream border-gray-300 focus:ring-0 focus:outline-none focus:border-app_primary rounded">
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>

                <div class="mb-4">
                    <label for="password" class="block text-gray-700 font-bold mb-2">Password</label>
                    <input type="password" name="password" id="password" required autocomplete="current-password"
                        class="w-full p-2 border-2 bg-app_cream border-gray-300 focus:ring-0 focus:outline-none focus:border-app_primary rounded">
                    <x-input-error :messages="$errors->get('password')" class="mt-2" />
                </div>

                <x-primary-button>Log in</x-primary-button>
            </form>
        </div>
    </div>
</x-app-layout>
