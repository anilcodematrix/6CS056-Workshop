<x-layouts.app title="Log In">
    <h1>Log In</h1>

    <form action="{{ route('login') }}" method="POST">
        @csrf

        <x-form-input name="email" label="Email" type="email" autofocus />

        <x-form-input name="password" label="Password" type="password" />

        <button type="submit" class="btn">Log In</button>
        <a href="{{ route('register') }}">Don't have an account? Register</a>
    </form>
</x-layouts.app>
