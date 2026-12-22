<x-layouts.app title="Register">
    <div class="mx-auto w-full max-w-md">
        <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm sm:p-8">
            <h1 class="text-2xl font-bold text-gray-900">Register</h1>
            <p class="mt-1 text-sm text-gray-500">Create an account to start managing courses.</p>

            <form action="{{ route('register') }}" method="POST" class="mt-6 space-y-5">
                @csrf

                <x-form-input name="name" label="Name" autofocus />

                <x-form-input name="email" label="Email" type="email" />

                <x-form-input name="password" label="Password" type="password" />

                <x-form-input name="password_confirmation" label="Confirm Password" type="password" />

                <button type="submit"
                        class="inline-flex w-full cursor-pointer items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">Register</button>
            </form>

            <p class="mt-6 text-center text-sm text-gray-600">
                <a href="{{ route('login') }}" class="font-medium text-blue-600 hover:underline">Already registered? Log in</a>
            </p>
        </div>
    </div>
</x-layouts.app>
