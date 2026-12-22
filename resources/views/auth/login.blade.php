<x-layouts.app title="Log In">
    <div class="mx-auto w-full max-w-md">
        <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm sm:p-8">
            <h1 class="text-2xl font-bold text-gray-900">Log In</h1>
            <p class="mt-1 text-sm text-gray-500">Sign in to manage courses and students.</p>

            <form action="{{ route('login') }}" method="POST" class="mt-6 space-y-5">
                @csrf

                <x-form-input name="email" label="Email" type="email" autofocus />

                <x-form-input name="password" label="Password" type="password" />

                <button type="submit"
                        class="inline-flex w-full cursor-pointer items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">Log In</button>
            </form>

            <p class="mt-6 text-center text-sm text-gray-600">
                <a href="{{ route('register') }}" class="font-medium text-blue-600 hover:underline">Don't have an account? Register</a>
            </p>
        </div>
    </div>
</x-layouts.app>
