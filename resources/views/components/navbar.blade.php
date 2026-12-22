@php
    $linkClasses = 'rounded-md px-3 py-2 text-sm font-medium transition-colors';
    $activeClasses = 'bg-gray-700 text-white';
    $inactiveClasses = 'text-gray-300 hover:bg-gray-800 hover:text-white';
@endphp

<nav class="bg-gray-900 text-white" aria-label="Main navigation">
    {{-- Mobile: brand above the links. Medium screens and up: one horizontal row. --}}
    <div class="mx-auto flex max-w-6xl flex-col gap-3 px-4 py-4 sm:px-6 md:flex-row md:items-center md:justify-between lg:px-8">
        <a href="{{ url('/') }}" class="text-lg font-bold tracking-tight text-white">Training Institute</a>

        <div class="flex flex-wrap items-center gap-1 md:gap-2">
            @auth
                <a href="{{ route('courses.index') }}"
                   class="{{ $linkClasses }} {{ request()->routeIs('courses.*') ? $activeClasses : $inactiveClasses }}"
                   @if(request()->routeIs('courses.*')) aria-current="page" @endif>
                    Courses
                </a>
                <a href="{{ route('students.index') }}"
                   class="{{ $linkClasses }} {{ request()->routeIs('students.*') ? $activeClasses : $inactiveClasses }}"
                   @if(request()->routeIs('students.*')) aria-current="page" @endif>
                    Students
                </a>

                <span class="px-3 py-2 text-sm text-gray-400">{{ auth()->user()->name }} ({{ auth()->user()->role }})</span>

                <form action="{{ route('logout') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="{{ $linkClasses }} {{ $inactiveClasses }} cursor-pointer">Log Out</button>
                </form>
            @endauth

            @guest
                <a href="{{ route('register') }}"
                   class="{{ $linkClasses }} {{ request()->routeIs('register') ? $activeClasses : $inactiveClasses }}"
                   @if(request()->routeIs('register')) aria-current="page" @endif>
                    Register
                </a>
                <a href="{{ route('login') }}"
                   class="{{ $linkClasses }} {{ request()->routeIs('login') ? $activeClasses : $inactiveClasses }}"
                   @if(request()->routeIs('login')) aria-current="page" @endif>
                    Login
                </a>
            @endguest
        </div>
    </div>
</nav>
