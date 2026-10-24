{{-- Super Admin shell for former Franchising Admin CMS pages (@section compatible) --}}
<x-layouts.app>
    @hasSection('title')
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-800 dark-mode:text-white m-0">
                    @yield('title')
                </h1>
                @hasSection('subtitle')
                    <p class="text-sm text-slate-500 mt-1 mb-0">@yield('subtitle')</p>
                @endif
            </div>
            @hasSection('header-actions')
                <div class="flex flex-wrap gap-2">
                    @yield('header-actions')
                </div>
            @endif
        </div>
    @endif

    @yield('content')
</x-layouts.app>
