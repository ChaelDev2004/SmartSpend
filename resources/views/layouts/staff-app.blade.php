<x-layouts.base>
    @include('layouts.navbars.auth.sidebar')
    <main class="sa-main ease-soft-in-out xl:ml-68.5 relative h-full max-h-screen rounded-xl transition-all duration-200">
        @include('layouts.navbars.auth.nav')
        <div class="w-full px-6 py-6 mx-auto">
            @stack('styles')
            @yield('content')
            @include('layouts.footers.auth.footer')
        </div>
    </main>
    @stack('scripts')
</x-layouts.base>
