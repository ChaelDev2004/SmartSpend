@php
    $user = auth()->user();
@endphp

<style>
    .main-logo{
        border: 2px solid #000;
        border-radius: 50px;
        height: 70px;
        cursor: pointer;
    }
     .main-logo span{
        font-weight: 700;
     }

    #sidenav-main {
        display: flex !important;
        flex-direction: column !important;
        flex-wrap: nowrap !important;
        height: calc(100vh - 2rem);
        max-height: calc(100vh - 2rem);
        overflow: hidden !important;
        transition: max-width .22s ease, width .22s ease;
    }

    #sidenav-main .h-19.5 {
        flex: 0 0 auto;
    }

    #sidenav-main .h-sidenav,
    #sidenav-main .sa-sidenav-menu {
        flex: 1 1 auto;
        min-height: 0;
        width: 100%;
        max-height: none !important;
        height: auto !important;
        overflow-x: hidden;
        overflow-y: auto;
        align-items: stretch !important;
        padding-bottom: 0.75rem;
    }

    #sidenav-main ul a {
        border-radius: 0.75rem;
        color: #344767;
        transition: background-color .18s ease, color .18s ease, box-shadow .18s ease, transform .18s ease;
    }

    #sidenav-main ul a:hover {
        background-color: rgba(203, 12, 159, .08);
        color: #344767;
        transform: translateX(2px);
    }

    #sidenav-main ul a:hover > div {
        box-shadow: 0 4px 14px rgba(121, 40, 202, .18);
    }

    #sidenav-main ul a:hover > div i,
    #sidenav-main ul a:hover > div svg {
        color: #cb0c9f;
    }

    #sidenav-main ul a.shadow-soft-xl:hover {
        background-color: #fff;
        color: #344767;
        transform: none;
    }

    #sidenav-main ul a.shadow-soft-xl:hover > div i,
    #sidenav-main ul a.shadow-soft-xl:hover > div svg {
        color: #fff;
    }

    html.dark-mode #sidenav-main ul a {
        color: #cbd5e1;
    }

    html.dark-mode #sidenav-main ul a:hover {
        background-color: rgba(203, 12, 159, .16);
        color: #f8fafc;
    }

    html.dark-mode #sidenav-main ul a.shadow-soft-xl:hover {
        background-color: #1f2937;
        color: #e2e8f0;
    }

    .sa-sidenav-toggle {
        display: none;
        flex: 0 0 auto;
        position: static;
        margin: 0 auto 12px;
        width: 32px;
        height: 32px;
        border: 0;
        border-radius: 10px;
        background: rgba(203, 12, 159, .08);
        color: #7928ca;
        cursor: pointer;
        align-items: center;
        justify-content: center;
        z-index: 2;
        transition: background-color .18s ease, color .18s ease, transform .18s ease, box-shadow .18s ease;
    }

    .sa-sidenav-toggle:hover {
        background: linear-gradient(310deg, #7928ca, #ff0080);
        color: #fff;
        transform: scale(1.05);
        box-shadow: 0 4px 14px rgba(121, 40, 202, .28);
    }

    html.dark-mode .sa-sidenav-toggle {
        background: rgba(203, 12, 159, .18);
        color: #f0abfc;
    }

    html.dark-mode .sa-sidenav-toggle:hover {
        background: linear-gradient(310deg, #7928ca, #ff0080);
        color: #fff;
    }

    @media (min-width: 1280px) {
        .sa-sidenav-toggle {
            display: inline-flex;
        }

        html.sa-sidenav-collapsed #sidenav-main {
            max-width: 5.75rem;
            width: 5.75rem;
        }

        html.sa-sidenav-collapsed #sidenav-main .sa-sidenav-brand-text,
        html.sa-sidenav-collapsed #sidenav-main ul a > span,
        html.sa-sidenav-collapsed #sidenav-main h6 {
            display: none !important;
        }

        html.sa-sidenav-collapsed #sidenav-main ul a {
            justify-content: center;
            margin-left: 0.45rem;
            margin-right: 0.45rem;
            padding-left: 0.35rem;
            padding-right: 0.35rem;
        }

        html.sa-sidenav-collapsed #sidenav-main ul a > div {
            margin-right: 0 !important;
        }

        html.sa-sidenav-collapsed #sidenav-main .h-19.5 a {
            padding: 1.25rem 0.5rem;
            text-align: center;
        }

        html.sa-sidenav-collapsed #sidenav-main .main-logo {
            height: 42px;
        }

        html.sa-sidenav-collapsed #sidenav-main .sa-sidenav-toggle {
            margin-left: auto;
            margin-right: auto;
        }

        html.sa-sidenav-collapsed #sidenav-main .sa-sidenav-toggle i {
            transform: rotate(180deg);
        }

        html.sa-sidenav-collapsed .sa-main,
        html.sa-sidenav-collapsed main.ease-soft-in-out {
            margin-left: 7rem !important;
        }
    }
</style>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

@if (Request::is('virtual-reality'))
<aside
  id="sidenav-main"
  class="fixed inset-y-0 xl:animate-fade-up z-990 xl:scale-60 xl:left-[18%] flex-wrap items-center justify-between block w-full p-0 my-4 xl:ml-4 overflow-y-auto antialiased transition-transform duration-200 -translate-x-full bg-white border-0 shadow-none max-w-62.5 ease-nav-brand rounded-2xl xl:translate-x-0 dark-mode:bg-gray-900 dark-mode:border-gray-800">
@else
<aside id="sidenav-main" class="max-w-62.5 ease-nav-brand z-990 fixed inset-y-0 my-4 block w-full flex-wrap items-center justify-between overflow-y-auto rounded-2xl border-0 bg-white p-0 antialiased shadow-none transition-transform duration-200
    {{ (Request::is('rtl') ? 'xl:right-0 mr-4 translate-x-full' : 'xl:left-0 ml-4 -translate-x-full ') }} xl:translate-x-0 xl:bg-transparent
    dark-mode:bg-gray-900 dark-mode:border-gray-800 dark-mode:xl:bg-transparent">
@endif

    <div class="h-19.5">
      <i class="absolute top-0 right-0 hidden p-4 opacity-50 cursor-pointer fas fa-times text-slate-400 xl:hidden dark-mode:text-gray-500"
        sidenav-close></i>
      <a class="block px-8 py-6 m-0 text-size-sm whitespace-nowrap text-slate-700 dark-mode:text-gray-300" href="{{ url('/') }}" target="_blank">
<img src="{{ asset('images/default-avatar.png') }}"
     class="inline h-full max-w-full transition-all duration-200 ease-nav-brand max-h-8 main-logo"
     alt="main_logo">
        <span
          class="sa-sidenav-brand-text {{ (Request::is('rtl') ? 'mr-1' : 'ml-1') }} font-semibold transition-all duration-200 ease-nav-brand dark-mode:text-white">{{ config('app.name', 'SmartSpend') }}</span>
      </a>
    </div>

    <hr
      class="h-px mt-0 bg-transparent {{ (Request::is('virtual-reality') ? 'bg-gradient-horizontal-dark' : 'via-black/40 bg-gradient-to-r from-transparent to-transparent') }} dark-mode:via-gray-600" />

    <div class="sa-sidenav-menu items-center block w-auto overflow-auto h-sidenav grow basis-full dark-mode:text-gray-300">
      <ul class="flex flex-col pl-0 mb-0">
        <li class="mt-0.5 w-full">
          @php
            $saDashboardActive = request()->routeIs('super-admin.dashboard') || (auth()->user()?->role !== 'super_admin' && Request::is('dashboard'));
            $saDashboardHref = auth()->user()?->role === 'super_admin'
              ? route('super-admin.dashboard')
              : url('dashboard');
          @endphp
          <a class="py-2.7 text-size-sm ease-nav-brand my-0 mx-4 flex items-center whitespace-nowrap px-4 transition-colors
                {{ ($saDashboardActive ? 'shadow-soft-xl rounded-lg bg-white font-semibold text-slate-700 dark-mode:bg-gray-800 dark-mode:text-gray-300' : 'dark-mode:hover:bg-gray-800 dark-mode:text-gray-400') }}"
            href="{{ $saDashboardHref }}">

            <div
              class="{{ ($saDashboardActive ? ' bg-gradient-fuchsia' : 'dark-mode:bg-gray-700') }} shadow-soft-2xl mr-2 flex h-8 w-8 items-center justify-center rounded-lg bg-white bg-center stroke-0 text-center xl:p-2.5">
              <x-icon-dashboard style="width:14px;height:14px;" class="{{ $saDashboardActive ? 'text-white' : 'text-dark dark-mode:text-gray-300' }}" />
            </div>
            <span
              class="{{ (Request::is('rtl') ? 'mr-1' : 'ml-1') }} duration-300 opacity-100 pointer-events-none ease-soft dark-mode:text-gray-300">Dashboard</span>
          </a>
        </li>



        <li class="mt-0.5 w-full">
          <a class="py-2.7 text-size-sm ease-nav-brand my-0 mx-4 flex items-center whitespace-nowrap px-4 transition-colors
              {{ (request()->routeIs('profile') || request()->routeIs('account.profile') || Request::is('user-profile') ? 'shadow-soft-xl rounded-lg bg-white font-semibold text-slate-700 dark-mode:bg-gray-800 dark-mode:text-gray-300' : 'dark-mode:hover:bg-gray-800 dark-mode:text-gray-400') }}"
            href="{{ route('profile') }}">
            <div
              class="{{ (request()->routeIs('profile') || request()->routeIs('account.profile') || Request::is('user-profile') ? ' bg-gradient-fuchsia' : 'dark-mode:bg-gray-700') }} shadow-soft-2xl mr-2 flex h-8 w-8 items-center justify-center rounded-lg bg-white bg-center stroke-0 text-center xl:p-2.5">
              <x-icon-profile style="width:14px;height:14px;" class="{{ (request()->routeIs('profile') || request()->routeIs('account.profile') || Request::is('user-profile') ? 'text-white' : 'text-dark dark-mode:text-gray-300') }}" />
            </div>
            <span
              class="{{ (Request::is('rtl') ? 'mr-1' : 'ml-1') }} duration-300 opacity-100 pointer-events-none ease-soft dark-mode:text-gray-300">User
              Profile</span>
          </a>
        </li>

   <li class="mt-0.5 w-full">
  <a
    class="py-2.7 text-size-sm ease-nav-brand my-0 mx-4 flex items-center whitespace-nowrap px-4 transition-colors
    {{ Request::is('user-management') ? 'shadow-soft-xl rounded-lg bg-white font-semibold text-slate-700 dark-mode:bg-gray-800 dark-mode:text-gray-300' : 'dark-mode:hover:bg-gray-800 dark-mode:text-gray-400' }}"
    href="{{ url('user-management') }}">

    <div
      class="mr-2 flex h-8 w-8 items-center justify-center rounded-lg shadow-soft-2xl
      {{ Request::is('user-management') ? 'bg-gradient-fuchsia' : 'bg-white dark-mode:bg-gray-700' }}">

      <i
        class="fa-solid fa-users text-sm
        {{ Request::is('user-management') ? 'text-white' : 'text-dark dark-mode:text-gray-300' }}"
        aria-hidden="true">
      </i>

    </div>

    <span
      class="{{ Request::is('rtl') ? 'mr-1' : 'ml-1' }} duration-300 opacity-100 pointer-events-none ease-soft dark-mode:text-gray-300">
      User Management
    </span>
  </a>
</li>

   <li class="mt-0.5 w-full">
  <a
    class="py-2.7 text-size-sm ease-nav-brand my-0 mx-4 flex items-center whitespace-nowrap px-4 transition-colors
    {{ Request::is('superadmin/users-archive') ? 'shadow-soft-xl rounded-lg bg-white font-semibold text-slate-700 dark-mode:bg-gray-800 dark-mode:text-gray-300' : 'dark-mode:hover:bg-gray-800 dark-mode:text-gray-400' }}"
    href="{{ route('superadmin.users.archive') }}">

    <div
      class="mr-2 flex h-8 w-8 items-center justify-center rounded-lg shadow-soft-2xl
      {{ Request::is('superadmin/users-archive') ? 'bg-gradient-fuchsia' : 'bg-white dark-mode:bg-gray-700' }}">

      <i
        class="fa-solid fa-box-archive text-sm
        {{ Request::is('superadmin/users-archive') ? 'text-white' : 'text-dark dark-mode:text-gray-300' }}"
        aria-hidden="true">
      </i>

    </div>

    <span
      class="{{ Request::is('rtl') ? 'mr-1' : 'ml-1' }} duration-300 opacity-100 pointer-events-none ease-soft dark-mode:text-gray-300">
      User Archive
    </span>
  </a>
</li>

@if(auth()->user()?->role === 'super_admin')
<li class="mt-0.5 w-full">
  <a
    class="py-2.7 text-size-sm ease-nav-brand my-0 mx-4 flex items-center whitespace-nowrap px-4 transition-colors
    {{ request()->routeIs('superadmin.events.post') ? 'shadow-soft-xl rounded-lg bg-white font-semibold text-slate-700 dark-mode:bg-gray-800 dark-mode:text-gray-300' : 'dark-mode:hover:bg-gray-800 dark-mode:text-gray-400' }}"
    href="{{ route('superadmin.events.post') }}">
    <div
      class="mr-2 flex h-8 w-8 items-center justify-center rounded-lg shadow-soft-2xl
      {{ request()->routeIs('superadmin.events.post') ? 'bg-gradient-fuchsia' : 'bg-white dark-mode:bg-gray-700' }}">
      <i class="fa-solid fa-bullhorn text-sm {{ request()->routeIs('superadmin.events.post') ? 'text-white' : 'text-dark dark-mode:text-gray-300' }}" aria-hidden="true"></i>
    </div>
    <span class="{{ Request::is('rtl') ? 'mr-1' : 'ml-1' }} duration-300 opacity-100 pointer-events-none ease-soft dark-mode:text-gray-300">
      Post Events
    </span>
  </a>
</li>
<li class="mt-0.5 w-full">
  <a class="py-2.7 text-size-sm ease-nav-brand my-0 mx-4 flex items-center whitespace-nowrap px-4 transition-colors {{ request()->routeIs('superadmin.events.members*') ? 'shadow-soft-xl rounded-lg bg-white font-semibold text-slate-700 dark-mode:bg-gray-800 dark-mode:text-gray-300' : 'dark-mode:hover:bg-gray-800 dark-mode:text-gray-400' }}"
    href="{{ route('superadmin.events.members') }}">
    <div class="mr-2 flex h-8 w-8 items-center justify-center rounded-lg shadow-soft-2xl {{ request()->routeIs('superadmin.events.members*') ? 'bg-gradient-fuchsia' : 'bg-white dark-mode:bg-gray-700' }}">
      <i class="fa-solid fa-ticket text-sm {{ request()->routeIs('superadmin.events.members*') ? 'text-white' : 'text-dark dark-mode:text-gray-300' }}" aria-hidden="true"></i>
    </div>
    <span class="ml-1 duration-300 opacity-100 pointer-events-none ease-soft dark-mode:text-gray-300">Event Members</span>
  </a>
</li>
<li class="mt-0.5 w-full">
  <a class="py-2.7 text-size-sm ease-nav-brand my-0 mx-4 flex items-center whitespace-nowrap px-4 transition-colors {{ request()->routeIs('superadmin.franchise.requests') ? 'shadow-soft-xl rounded-lg bg-white font-semibold text-slate-700 dark-mode:bg-gray-800 dark-mode:text-gray-300' : 'dark-mode:hover:bg-gray-800 dark-mode:text-gray-400' }}"
    href="{{ route('superadmin.franchise.requests') }}">
    <div class="mr-2 flex h-8 w-8 items-center justify-center rounded-lg shadow-soft-2xl {{ request()->routeIs('superadmin.franchise.requests') ? 'bg-gradient-fuchsia' : 'bg-white dark-mode:bg-gray-700' }}">
      <i class="fa-solid fa-store text-sm {{ request()->routeIs('superadmin.franchise.requests') ? 'text-white' : 'text-dark dark-mode:text-gray-300' }}" aria-hidden="true"></i>
    </div>
    <span class="ml-1 duration-300 opacity-100 pointer-events-none ease-soft dark-mode:text-gray-300">Apply Requests</span>
  </a>
</li>
<li class="mt-0.5 w-full">
  <a class="py-2.7 text-size-sm ease-nav-brand my-0 mx-4 flex items-center whitespace-nowrap px-4 transition-colors {{ request()->routeIs('superadmin.franchise.applications*') || request()->routeIs('superadmin.franchise.show') ? 'shadow-soft-xl rounded-lg bg-white font-semibold text-slate-700 dark-mode:bg-gray-800 dark-mode:text-gray-300' : 'dark-mode:hover:bg-gray-800 dark-mode:text-gray-400' }}"
    href="{{ route('superadmin.franchise.applications') }}">
    <div class="mr-2 flex h-8 w-8 items-center justify-center rounded-lg shadow-soft-2xl {{ request()->routeIs('superadmin.franchise.applications*') || request()->routeIs('superadmin.franchise.show') ? 'bg-gradient-fuchsia' : 'bg-white dark-mode:bg-gray-700' }}">
      <i class="fa-solid fa-briefcase text-sm {{ request()->routeIs('superadmin.franchise.applications*') || request()->routeIs('superadmin.franchise.show') ? 'text-white' : 'text-dark dark-mode:text-gray-300' }}" aria-hidden="true"></i>
    </div>
    <span class="ml-1 duration-300 opacity-100 pointer-events-none ease-soft dark-mode:text-gray-300">Franchise Applications</span>
  </a>
</li>
<li class="mt-0.5 w-full">
  <a class="py-2.7 text-size-sm ease-nav-brand my-0 mx-4 flex items-center whitespace-nowrap px-4 transition-colors {{ request()->routeIs('superadmin.content.*') ? 'shadow-soft-xl rounded-lg bg-white font-semibold text-slate-700 dark-mode:bg-gray-800 dark-mode:text-gray-300' : 'dark-mode:hover:bg-gray-800 dark-mode:text-gray-400' }}"
    href="{{ route('superadmin.content.pending') }}">
    <div class="mr-2 flex h-8 w-8 items-center justify-center rounded-lg shadow-soft-2xl {{ request()->routeIs('superadmin.content.*') ? 'bg-gradient-fuchsia' : 'bg-white dark-mode:bg-gray-700' }}">
      <i class="fa-solid fa-file-circle-check text-sm {{ request()->routeIs('superadmin.content.*') ? 'text-white' : 'text-dark dark-mode:text-gray-300' }}" aria-hidden="true"></i>
    </div>
    <span class="ml-1 duration-300 opacity-100 pointer-events-none ease-soft dark-mode:text-gray-300">Content</span>
  </a>
</li>
<li class="mt-0.5 w-full">
  <a class="py-2.7 text-size-sm ease-nav-brand my-0 mx-4 flex items-center whitespace-nowrap px-4 transition-colors {{ request()->routeIs('superadmin.modules.*') ? 'shadow-soft-xl rounded-lg bg-white font-semibold text-slate-700 dark-mode:bg-gray-800 dark-mode:text-gray-300' : 'dark-mode:hover:bg-gray-800 dark-mode:text-gray-400' }}"
    href="{{ route('superadmin.modules.index') }}">
    <div class="mr-2 flex h-8 w-8 items-center justify-center rounded-lg shadow-soft-2xl {{ request()->routeIs('superadmin.modules.*') ? 'bg-gradient-fuchsia' : 'bg-white dark-mode:bg-gray-700' }}">
      <i class="fa-solid fa-book-open text-sm {{ request()->routeIs('superadmin.modules.*') ? 'text-white' : 'text-dark dark-mode:text-gray-300' }}" aria-hidden="true"></i>
    </div>
    <span class="ml-1 duration-300 opacity-100 pointer-events-none ease-soft dark-mode:text-gray-300">Modules</span>
  </a>
</li>
@endif

@if(auth()->user()?->role === 'admin' && \Illuminate\Support\Facades\Route::has('superadmin.attendance-qr'))
<li class="mt-0.5 w-full">
  <a class="py-2.7 text-size-sm ease-nav-brand my-0 mx-4 flex items-center whitespace-nowrap px-4 transition-colors {{ request()->routeIs('superadmin.attendance-qr*') ? 'shadow-soft-xl rounded-lg bg-white font-semibold text-slate-700 dark-mode:bg-gray-800 dark-mode:text-gray-300' : 'dark-mode:hover:bg-gray-800 dark-mode:text-gray-400' }}"
    href="{{ route('superadmin.attendance-qr') }}">
    <div class="mr-2 flex h-8 w-8 items-center justify-center rounded-lg shadow-soft-2xl {{ request()->routeIs('superadmin.attendance-qr*') ? 'bg-gradient-fuchsia' : 'bg-white dark-mode:bg-gray-700' }}">
      <i class="fa-solid fa-qrcode text-sm {{ request()->routeIs('superadmin.attendance-qr*') ? 'text-white' : 'text-dark dark-mode:text-gray-300' }}" aria-hidden="true"></i>
    </div>
    <span class="ml-1 duration-300 opacity-100 pointer-events-none ease-soft dark-mode:text-gray-300">Attendance QR</span>
  </a>
</li>
@endif

@if(in_array(auth()->user()?->role, ['super_admin', 'admin'], true))
<li class="mt-0.5 w-full">
  <a class="py-2.7 text-size-sm ease-nav-brand my-0 mx-4 flex items-center whitespace-nowrap px-4 transition-colors {{ request()->routeIs('superadmin.documents.*') ? 'shadow-soft-xl rounded-lg bg-white font-semibold text-slate-700 dark-mode:bg-gray-800 dark-mode:text-gray-300' : 'dark-mode:hover:bg-gray-800 dark-mode:text-gray-400' }}"
    href="{{ route('superadmin.documents.index') }}">
    <div class="mr-2 flex h-8 w-8 items-center justify-center rounded-lg shadow-soft-2xl {{ request()->routeIs('superadmin.documents.*') ? 'bg-gradient-fuchsia' : 'bg-white dark-mode:bg-gray-700' }}">
      <i class="fa-solid fa-folder-open text-sm {{ request()->routeIs('superadmin.documents.*') ? 'text-white' : 'text-dark dark-mode:text-gray-300' }}" aria-hidden="true"></i>
    </div>
    <span class="ml-1 duration-300 opacity-100 pointer-events-none ease-soft dark-mode:text-gray-300">Documents</span>
  </a>
</li>
@endif

@if(auth()->user()?->role === 'dean')
{{-- Academics only (dean). Hidden from admin and super admin. --}}
<li class="w-full mt-4">
  <h6 class="{{ (Request::is('rtl') ? 'pr-6 mr-2' : 'pl-6 ml-2') }} font-bold leading-tight uppercase text-size-xs opacity-60 dark-mode:text-gray-500">
    Academics
  </h6>
</li>

<li class="mt-0.5 w-full">
  <a class="py-2.7 text-size-sm ease-nav-brand my-0 mx-4 flex items-center whitespace-nowrap px-4 transition-colors
    {{ request()->routeIs('franchisingAdmin.content.index', 'franchising.content.index') ? 'shadow-soft-xl rounded-lg bg-white font-semibold text-slate-700 dark-mode:bg-gray-800 dark-mode:text-gray-300' : 'dark-mode:hover:bg-gray-800 dark-mode:text-gray-400' }}"
    href="{{ route('franchisingAdmin.content.index') }}">
    <div class="mr-2 flex h-8 w-8 items-center justify-center rounded-lg shadow-soft-2xl {{ request()->routeIs('franchisingAdmin.content.index', 'franchising.content.index') ? 'bg-gradient-fuchsia' : 'bg-white dark-mode:bg-gray-700' }}">
      <i class="fa-solid fa-file-lines text-sm {{ request()->routeIs('franchisingAdmin.content.index', 'franchising.content.index') ? 'text-white' : 'text-dark dark-mode:text-gray-300' }}"></i>
    </div>
    <span class="{{ Request::is('rtl') ? 'mr-1' : 'ml-1' }} duration-300 opacity-100 pointer-events-none ease-soft dark-mode:text-gray-300">Content</span>
  </a>
</li>

<li class="mt-0.5 w-full">
  <a class="py-2.7 text-size-sm ease-nav-brand my-0 mx-4 flex items-center whitespace-nowrap px-4 transition-colors
    {{ request()->routeIs('franchisingAdmin.content.create', 'franchising.content.create') ? 'shadow-soft-xl rounded-lg bg-white font-semibold text-slate-700 dark-mode:bg-gray-800 dark-mode:text-gray-300' : 'dark-mode:hover:bg-gray-800 dark-mode:text-gray-400' }}"
    href="{{ route('franchisingAdmin.content.create') }}">
    <div class="mr-2 flex h-8 w-8 items-center justify-center rounded-lg shadow-soft-2xl {{ request()->routeIs('franchisingAdmin.content.create', 'franchising.content.create') ? 'bg-gradient-fuchsia' : 'bg-white dark-mode:bg-gray-700' }}">
      <i class="fa-solid fa-plus text-sm {{ request()->routeIs('franchisingAdmin.content.create', 'franchising.content.create') ? 'text-white' : 'text-dark dark-mode:text-gray-300' }}"></i>
    </div>
    <span class="{{ Request::is('rtl') ? 'mr-1' : 'ml-1' }} duration-300 opacity-100 pointer-events-none ease-soft dark-mode:text-gray-300">Create Content</span>
  </a>
</li>

<li class="mt-0.5 w-full">
  <a class="py-2.7 text-size-sm ease-nav-brand my-0 mx-4 flex items-center whitespace-nowrap px-4 transition-colors
    {{ request()->routeIs('franchisingAdmin.pending', 'franchising.content.pending') ? 'shadow-soft-xl rounded-lg bg-white font-semibold text-slate-700 dark-mode:bg-gray-800 dark-mode:text-gray-300' : 'dark-mode:hover:bg-gray-800 dark-mode:text-gray-400' }}"
    href="{{ route('franchisingAdmin.pending') }}">
    <div class="mr-2 flex h-8 w-8 items-center justify-center rounded-lg shadow-soft-2xl {{ request()->routeIs('franchisingAdmin.pending', 'franchising.content.pending') ? 'bg-gradient-fuchsia' : 'bg-white dark-mode:bg-gray-700' }}">
      <i class="fa-solid fa-clock text-sm {{ request()->routeIs('franchisingAdmin.pending', 'franchising.content.pending') ? 'text-white' : 'text-dark dark-mode:text-gray-300' }}"></i>
    </div>
    <span class="{{ Request::is('rtl') ? 'mr-1' : 'ml-1' }} duration-300 opacity-100 pointer-events-none ease-soft dark-mode:text-gray-300">Pending Approval</span>
  </a>
</li>

<li class="mt-0.5 w-full">
  <a class="py-2.7 text-size-sm ease-nav-brand my-0 mx-4 flex items-center whitespace-nowrap px-4 transition-colors
    {{ request()->routeIs('franchisingAdmin.events.index') ? 'shadow-soft-xl rounded-lg bg-white font-semibold text-slate-700 dark-mode:bg-gray-800 dark-mode:text-gray-300' : 'dark-mode:hover:bg-gray-800 dark-mode:text-gray-400' }}"
    href="{{ route('franchisingAdmin.events.index') }}">
    <div class="mr-2 flex h-8 w-8 items-center justify-center rounded-lg shadow-soft-2xl {{ request()->routeIs('franchisingAdmin.events.index') ? 'bg-gradient-fuchsia' : 'bg-white dark-mode:bg-gray-700' }}">
      <i class="fa-solid fa-calendar-days text-sm {{ request()->routeIs('franchisingAdmin.events.index') ? 'text-white' : 'text-dark dark-mode:text-gray-300' }}"></i>
    </div>
    <span class="{{ Request::is('rtl') ? 'mr-1' : 'ml-1' }} duration-300 opacity-100 pointer-events-none ease-soft dark-mode:text-gray-300">Events</span>
  </a>
</li>

<li class="mt-0.5 w-full">
  <a class="py-2.7 text-size-sm ease-nav-brand my-0 mx-4 flex items-center whitespace-nowrap px-4 transition-colors
    {{ request()->routeIs('franchisingAdmin.events.create') ? 'shadow-soft-xl rounded-lg bg-white font-semibold text-slate-700 dark-mode:bg-gray-800 dark-mode:text-gray-300' : 'dark-mode:hover:bg-gray-800 dark-mode:text-gray-400' }}"
    href="{{ route('franchisingAdmin.events.create') }}">
    <div class="mr-2 flex h-8 w-8 items-center justify-center rounded-lg shadow-soft-2xl {{ request()->routeIs('franchisingAdmin.events.create') ? 'bg-gradient-fuchsia' : 'bg-white dark-mode:bg-gray-700' }}">
      <i class="fa-solid fa-calendar-plus text-sm {{ request()->routeIs('franchisingAdmin.events.create') ? 'text-white' : 'text-dark dark-mode:text-gray-300' }}"></i>
    </div>
    <span class="{{ Request::is('rtl') ? 'mr-1' : 'ml-1' }} duration-300 opacity-100 pointer-events-none ease-soft dark-mode:text-gray-300">Create Event</span>
  </a>
</li>

<li class="mt-0.5 w-full">
  <a class="py-2.7 text-size-sm ease-nav-brand my-0 mx-4 flex items-center whitespace-nowrap px-4 transition-colors
    {{ request()->routeIs('franchising.engagement.*') ? 'shadow-soft-xl rounded-lg bg-white font-semibold text-slate-700 dark-mode:bg-gray-800 dark-mode:text-gray-300' : 'dark-mode:hover:bg-gray-800 dark-mode:text-gray-400' }}"
    href="{{ route('franchising.engagement.index') }}">
    <div class="mr-2 flex h-8 w-8 items-center justify-center rounded-lg shadow-soft-2xl {{ request()->routeIs('franchising.engagement.*') ? 'bg-gradient-fuchsia' : 'bg-white dark-mode:bg-gray-700' }}">
      <i class="fa-solid fa-heart text-sm {{ request()->routeIs('franchising.engagement.*') ? 'text-white' : 'text-dark dark-mode:text-gray-300' }}"></i>
    </div>
    <span class="{{ Request::is('rtl') ? 'mr-1' : 'ml-1' }} duration-300 opacity-100 pointer-events-none ease-soft dark-mode:text-gray-300">Engagement</span>
  </a>
</li>

<li class="mt-0.5 w-full">
  <a class="py-2.7 text-size-sm ease-nav-brand my-0 mx-4 flex items-center whitespace-nowrap px-4 transition-colors
    {{ request()->routeIs('franchisingAdmin.reports') ? 'shadow-soft-xl rounded-lg bg-white font-semibold text-slate-700 dark-mode:bg-gray-800 dark-mode:text-gray-300' : 'dark-mode:hover:bg-gray-800 dark-mode:text-gray-400' }}"
    href="{{ route('franchisingAdmin.reports') }}">
    <div class="mr-2 flex h-8 w-8 items-center justify-center rounded-lg shadow-soft-2xl {{ request()->routeIs('franchisingAdmin.reports') ? 'bg-gradient-fuchsia' : 'bg-white dark-mode:bg-gray-700' }}">
      <i class="fa-solid fa-chart-column text-sm {{ request()->routeIs('franchisingAdmin.reports') ? 'text-white' : 'text-dark dark-mode:text-gray-300' }}"></i>
    </div>
    <span class="{{ Request::is('rtl') ? 'mr-1' : 'ml-1' }} duration-300 opacity-100 pointer-events-none ease-soft dark-mode:text-gray-300">Reports</span>
  </a>
</li>
@endif

        {{-- <li class="w-full mt-4">
          <h6
            class="{{ (Request::is('rtl') ? 'pr-6 mr-2' : 'pl-6 ml-2') }} font-bold leading-tight uppercase text-size-xs opacity-60 dark-mode:text-gray-500">
            Page examples</h6>
        </li>

        <li class="mt-0.5 w-full">
          <a class="py-2.7 text-size-sm ease-nav-brand my-0 mx-4 flex items-center whitespace-nowrap px-4 transition-colors
              {{ (Request::is('tables') ? 'shadow-soft-xl rounded-lg bg-white font-semibold text-slate-700 dark-mode:bg-gray-800 dark-mode:text-gray-300' : 'dark-mode:hover:bg-gray-800 dark-mode:text-gray-400') }}"
            href="{{ url('tables') }}">
            <div
              class="{{ (Request::is('tables') ? ' bg-gradient-fuchsia' : 'dark-mode:bg-gray-700') }} shadow-soft-2xl mr-2 flex h-8 w-8 items-center justify-center rounded-lg bg-white bg-center stroke-0 text-center xl:p-2.5">

              <svg width="12px" height="12px" viewBox="0 0 42 42" version="1.1" xmlns="http://www.w3.org/2000/svg"
                xmlns:xlink="http://www.w3.org/1999/xlink">
                <title>office</title>
                <g stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
                  <g transform="translate(-1869.000000, -293.000000)" fill="#FFFFFF" fill-rule="nonzero">
                    <g transform="translate(1716.000000, 291.000000)">
                      <g transform="translate(153.000000, 2.000000)">
                        <path class="{{ (Request::is('tables') ? '' : 'fill-slate-800 dark-mode:fill-gray-300') }}"
                          d="M12.25,17.5 L8.75,17.5 L8.75,1.75 C8.75,0.78225 9.53225,0 10.5,0 L31.5,0 C32.46775,0 33.25,0.78225 33.25,1.75 L33.25,12.25 L29.75,12.25 L29.75,3.5 L12.25,3.5 L12.25,17.5 Z">
                        </path>
                        <path class="{{ (Request::is('tables') ? '' : 'fill-slate-800 dark-mode:fill-gray-300') }}"
                          d="M40.25,14 L24.5,14 C23.53225,14 22.75,14.78225 22.75,15.75 L22.75,38.5 L19.25,38.5 L19.25,22.75 C19.25,21.78225 18.46775,21 17.5,21 L1.75,21 C0.78225,21 0,21.78225 0,22.75 L0,40.25 C0,41.21775 0.78225,42 1.75,42 L40.25,42 C41.21775,42 42,41.21775 42,40.25 L42,15.75 C42,14.78225 41.21775,14 40.25,14 Z M12.25,36.75 L7,36.75 L7,33.25 L12.25,33.25 L12.25,36.75 Z M12.25,29.75 L7,29.75 L7,26.25 L12.25,26.25 L12.25,29.75 Z M35,36.75 L29.75,36.75 L29.75,33.25 L35,33.25 L35,36.75 Z M35,29.75 L29.75,29.75 L29.75,26.25 L35,26.25 L35,29.75 Z M35,22.75 L29.75,22.75 L29.75,19.25 L35,19.25 L35,22.75 Z">
                        </path>
                      </g>
                    </g>
                  </g>
                </g>
              </svg>

            </div>
            <span
              class="{{ (Request::is('rtl') ? 'mr-1' : 'ml-1') }} duration-300 opacity-100 pointer-events-none ease-soft dark-mode:text-gray-300">Tables</span>
          </a>
        </li>

        <li class="mt-0.5 w-full">
          <a class="py-2.7 text-size-sm ease-nav-brand my-0 mx-4 flex items-center whitespace-nowrap px-4 transition-colors
              {{ (Request::is('billing') ? 'shadow-soft-xl rounded-lg bg-white font-semibold text-slate-700 dark-mode:bg-gray-800 dark-mode:text-gray-300' : 'dark-mode:hover:bg-gray-800 dark-mode:text-gray-400') }}"
            href="{{ url('billing') }}">
            <div
              class="{{ (Request::is('billing') ? ' bg-gradient-fuchsia' : 'dark-mode:bg-gray-700') }} shadow-soft-2xl mr-2 flex h-8 w-8 items-center justify-center rounded-lg bg-white bg-center stroke-0 text-center xl:p-2.5">

              <svg width="12px" height="12px" viewBox="0 0 43 36" version="1.1" xmlns="http://www.w3.org/2000/svg"
                xmlns:xlink="http://www.w3.org/1999/xlink">
                <title>credit-card</title>
                <g stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
                  <g transform="translate(-2169.000000, -745.000000)" fill="#FFFFFF" fill-rule="nonzero">
                    <g transform="translate(1716.000000, 291.000000)">
                      <g transform="translate(453.000000, 454.000000)">
                        <path class="{{ (Request::is('billing') ? '' : 'fill-slate-800 dark-mode:fill-gray-300') }}"
                          d="M43,10.7482083 L43,3.58333333 C43,1.60354167 41.3964583,0 39.4166667,0 L3.58333333,0 C1.60354167,0 0,1.60354167 0,3.58333333 L0,10.7482083 L43,10.7482083 Z">
                        </path>
                        <path class="{{ (Request::is('billing') ? '' : 'fill-slate-800 dark-mode:fill-gray-300') }}"
                          d="M0,16.125 L0,32.25 C0,34.2297917 1.60354167,35.8333333 3.58333333,35.8333333 L39.4166667,35.8333333 C41.3964583,35.8333333 43,34.2297917 43,32.25 L43,16.125 L0,16.125 Z M19.7083333,26.875 L7.16666667,26.875 L7.16666667,23.2916667 L19.7083333,23.2916667 L19.7083333,26.875 Z M35.8333333,26.875 L28.6666667,26.875 L28.6666667,23.2916667 L35.8333333,23.2916667 L35.8333333,26.875 Z">
                        </path>
                      </g>
                    </g>
                  </g>
                </g>
              </svg>

            </div>
            <span
              class="{{ (Request::is('rtl') ? 'mr-1' : 'ml-1') }} duration-300 opacity-100 pointer-events-none ease-soft dark-mode:text-gray-300">Billing</span>
          </a>
        </li>

        <li class="mt-0.5 w-full">
          <a class="py-2.7 text-size-sm ease-nav-brand my-0 mx-4 flex items-center whitespace-nowrap px-4 transition-colors
              {{ (Request::is('virtual-reality') ? 'shadow-soft-xl rounded-lg bg-white font-semibold text-slate-700 dark-mode:bg-gray-800 dark-mode:text-gray-300' : 'dark-mode:hover:bg-gray-800 dark-mode:text-gray-400') }}"
            href="{{ url('virtual-reality') }}">
            <div
              class="{{ (Request::is('virtual-reality') ? ' bg-gradient-fuchsia' : 'dark-mode:bg-gray-700') }} shadow-soft-2xl mr-2 flex h-8 w-8 items-center justify-center rounded-lg bg-white bg-center stroke-0 text-center xl:p-2.5">

              <svg width="12px" height="12px" viewBox="0 0 42 42" version="1.1" xmlns="http://www.w3.org/2000/svg"
                xmlns:xlink="http://www.w3.org/1999/xlink">
                <title>box-3d-50</title>
                <g stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
                  <g transform="translate(-2319.000000, -291.000000)" fill="#FFFFFF" fill-rule="nonzero">
                    <g transform="translate(1716.000000, 291.000000)">
                      <g transform="translate(603.000000, 0.000000)">
                        <path class="{{ (Request::is('virtual-reality') ? '' : 'fill-slate-800 dark-mode:fill-gray-300') }}"
                          d="M22.7597136,19.3090182 L38.8987031,11.2395234 C39.3926816,10.9925342 39.592906,10.3918611 39.3459167,9.89788265 C39.249157,9.70436312 39.0922432,9.5474453 38.8987261,9.45068056 L20.2741875,0.1378125 L20.2741875,0.1378125 C19.905375,-0.04725 19.469625,-0.04725 19.0995,0.1378125 L3.1011696,8.13815822 C2.60720568,8.38517662 2.40701679,8.98586148 2.6540352,9.4798254 C2.75080129,9.67332903 2.90771305,9.83023153 3.10122239,9.9269862 L21.8652864,19.3090182 C22.1468139,19.4497819 22.4781861,19.4497819 22.7597136,19.3090182 Z">
                        </path>
                        <path class="{{ (Request::is('virtual-reality') ? '' : 'fill-slate-800 dark-mode:fill-gray-300') }}"
                          d="M23.625,22.429159 L23.625,39.8805372 C23.625,40.4328219 24.0727153,40.8805372 24.625,40.8805372 C24.7802551,40.8805372 24.9333778,40.8443874 25.0722402,40.7749511 L41.2741875,32.673375 L41.2741875,32.673375 C41.719125,32.4515625 42,31.9974375 42,31.5 L42,14.241659 C42,13.6893742 41.5522847,13.241659 41,13.241659 C40.8447549,13.241659 40.6916418,13.2778041 40.5527864,13.3472318 L24.1777864,21.5347318 C23.8390024,21.7041238 23.625,22.0503869 23.625,22.429159 Z">
                        </path>
                        <path class="{{ (Request::is('virtual-reality') ? '' : 'fill-slate-800 dark-mode:fill-gray-300') }}"
                          d="M20.4472136,21.5347318 L1.4472136,12.0347318 C0.953235098,11.7877425 0.352562058,11.9879669 0.105572809,12.4819454 C0.0361450918,12.6208008 6.47121774e-16,12.7739139 0,12.929159 L0,30.1875 L0,30.1875 C0,30.6849375 0.280875,31.1390625 0.7258125,31.3621875 L19.5528096,40.7750766 C20.0467945,41.0220531 20.6474623,40.8218132 20.8944388,40.3278283 C20.963859,40.1889789 21,40.0358742 21,39.8806379 L21,22.429159 C21,22.0503869 20.7859976,21.7041238 20.4472136,21.5347318 Z">
                        </path>
                      </g>
                    </g>
                  </g>
                </g>
              </svg>

            </div>
            <span
              class="{{ (Request::is('rtl') ? 'mr-1' : 'ml-1') }} duration-300 opacity-100 pointer-events-none ease-soft dark-mode:text-gray-300">Virtual
              Reality</span>
          </a>
        </li>

        <li class="mt-0.5 w-full">
          <a class="py-2.7 text-size-sm ease-nav-brand my-0 mx-4 flex items-center whitespace-nowrap px-4 transition-colors
              {{ (Request::is('rtl') ? 'shadow-soft-xl rounded-lg bg-white font-semibold text-slate-700 dark-mode:bg-gray-800 dark-mode:text-gray-300' : 'dark-mode:hover:bg-gray-800 dark-mode:text-gray-400') }}"
            href="{{ url('rtl') }}">
            <div
              class="{{ (Request::is('rtl') ? ' bg-gradient-fuchsia' : 'dark-mode:bg-gray-700') }} shadow-soft-2xl mr-2 flex h-8 w-8 items-center justify-center rounded-lg bg-white bg-center stroke-0 text-center xl:p-2.5">

              <svg width="12px" height="12px" viewBox="0 0 40 40" version="1.1" xmlns="http://www.w3.org/2000/svg"
                xmlns:xlink="http://www.w3.org/1999/xlink">
                <title>settings</title>
                <g stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
                  <g transform="translate(-2020.000000, -442.000000)" fill="#FFFFFF" fill-rule="nonzero">
                    <g transform="translate(1716.000000, 291.000000)">
                      <g transform="translate(304.000000, 151.000000)">
                        <polygon class="{{ (Request::is('rtl') ? '' : 'fill-slate-800 dark-mode:fill-gray-300') }}"
                          points="18.0883333 15.7316667 11.1783333 8.82166667 13.3333333 6.66666667 6.66666667 0 0 6.66666667 6.66666667 13.3333333 8.82166667 11.1783333 15.315 17.6716667">
                        </polygon>
                        <path class="{{ (Request::is('rtl') ? '' : 'fill-slate-800 dark-mode:fill-gray-300') }}"
                          d="M31.5666667,23.2333333 C31.0516667,23.2933333 30.53,23.3333333 30,23.3333333 C29.4916667,23.3333333 28.9866667,23.3033333 28.48,23.245 L22.4116667,30.7433333 L29.9416667,38.2733333 C32.2433333,40.575 35.9733333,40.575 38.275,38.2733333 L38.275,38.2733333 C40.5766667,35.9716667 40.5766667,32.2416667 38.275,29.94 L31.5666667,23.2333333 Z">
                        </path>
                        <path class="{{ (Request::is('rtl') ? '' : 'fill-slate-800 dark-mode:fill-gray-300') }}"
                          d="M33.785,11.285 L28.715,6.215 L34.0616667,0.868333333 C32.82,0.315 31.4483333,0 30,0 C24.4766667,0 20,4.47666667 20,10 C20,10.99 20.1483333,11.9433333 20.4166667,12.8466667 L2.435,27.3966667 C0.95,28.7083333 0.0633333333,30.595 0.00333333333,32.5733333 C-0.0583333333,34.5533333 0.71,36.4916667 2.11,37.89 C3.47,39.2516667 5.27833333,40 7.20166667,40 C9.26666667,40 11.2366667,39.1133333 12.6033333,37.565 L27.1533333,19.5833333 C28.0566667,19.8516667 29.01,20 30,20 C35.5233333,20 40,15.5233333 40,10 C40,8.55166667 39.685,7.18 39.1316667,5.93666667 L33.785,11.285 Z">
                        </path>
                      </g>
                    </g>
                  </g>
                </g>
              </svg>

            </div>
            <span
              class="{{ (Request::is('rtl') ? 'mr-1' : 'ml-1') }} duration-300 opacity-100 pointer-events-none ease-soft dark-mode:text-gray-300">RTL</span>
          </a>
        </li> --}}

        <li class="w-full mt-4">
          <h6
            class="{{ (Request::is('rtl') ? 'pr-6 mr-2' : 'pl-6 ml-2') }} font-bold leading-tight uppercase text-size-xs opacity-60 dark-mode:text-gray-500">
            Account pages</h6>
        </li>
{{--
        <li class="mt-0.5 w-full">
          <a class="py-2.7 text-size-sm ease-nav-brand my-0 mx-4 flex items-center whitespace-nowrap px-4 transition-colors
              {{ (Request::is('profile') ? 'shadow-soft-xl rounded-lg bg-white font-semibold text-slate-700 dark-mode:bg-gray-800 dark-mode:text-gray-300' : 'dark-mode:hover:bg-gray-800 dark-mode:text-gray-400') }}"
            href="{{ url('profile') }}">
            <div
              class="{{ (Request::is('profile') ? ' bg-gradient-fuchsia' : 'dark-mode:bg-gray-700') }} shadow-soft-2xl mr-2 flex h-8 w-8 items-center justify-center rounded-lg bg-white bg-center stroke-0 text-center xl:p-2.5">

              <svg width="12px" height="12px" viewBox="0 0 46 42" version="1.1" xmlns="http://www.w3.org/2000/svg"
                xmlns:xlink="http://www.w3.org/1999/xlink">
                <title>customer-support</title>
                <g stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
                  <g transform="translate(-1717.000000, -291.000000)" fill="#FFFFFF" fill-rule="nonzero">
                    <g transform="translate(1716.000000, 291.000000)">
                      <g transform="translate(1.000000, 0.000000)">
                        <path class="{{ (Request::is('profile') ? '' : 'fill-slate-800 dark-mode:fill-gray-300') }}"
                          d="M45,0 L26,0 C25.447,0 25,0.447 25,1 L25,20 C25,20.379 25.214,20.725 25.553,20.895 C25.694,20.965 25.848,21 26,21 C26.212,21 26.424,20.933 26.6,20.8 L34.333,15 L45,15 C45.553,15 46,14.553 46,14 L46,1 C46,0.447 45.553,0 45,0 Z">
                        </path>
                        <path class="{{ (Request::is('profile') ? '' : 'fill-slate-800 dark-mode:fill-gray-300') }}"
                          d="M22.883,32.86 C20.761,32.012 17.324,31 13,31 C8.676,31 5.239,32.012 3.116,32.86 C1.224,33.619 0,35.438 0,37.494 L0,41 C0,41.553 0.447,42 1,42 L25,42 C25.553,42 26,41.553 26,41 L26,37.494 C26,35.438 24.776,33.619 22.883,32.86 Z">
                        </path>
                        <path class="{{ (Request::is('profile') ? '' : 'fill-slate-800 dark-mode:fill-gray-300') }}"
                          d="M13,28 C17.432,28 21,22.529 21,18 C21,13.589 17.411,10 13,10 C8.589,10 5,13.589 5,18 C5,22.529 8.568,28 13,28 Z">
                        </path>
                      </g>
                    </g>
                  </g>
                </g>
              </svg>

            </div>
            <span
              class="{{ (Request::is('rtl') ? 'mr-1' : 'ml-1') }} duration-300 opacity-100 pointer-events-none ease-soft dark-mode:text-gray-300">Profile</span>
          </a>
        </li> --}}
<li class="mt-0.5 w-full">
  <a
    class="py-2.7 text-size-sm ease-nav-brand my-0 mx-4 flex items-center whitespace-nowrap px-4 transition-colors
    {{ request()->routeIs('superadmin.chat.*') || Request::is('superadmin/chat*')
        ? 'shadow-soft-xl rounded-lg bg-white font-semibold text-slate-700 dark-mode:bg-gray-800 dark-mode:text-gray-300'
        : 'dark-mode:hover:bg-gray-800 dark-mode:text-gray-400' }}"
    href="{{ route('superadmin.chat.index') }}"
  >
    <div
      class="{{ request()->routeIs('superadmin.chat.*') || Request::is('superadmin/chat*')
          ? 'bg-gradient-fuchsia'
          : 'dark-mode:bg-gray-700' }}
      shadow-soft-2xl mr-2 flex h-8 w-8 items-center justify-center rounded-lg bg-white bg-center stroke-0 text-center xl:p-2.5"
    >

      <x-icon-message style="width:14px;height:14px;" class="{{ request()->routeIs('superadmin.chat.*') || Request::is('superadmin/chat*') ? 'text-white' : 'text-dark dark-mode:text-gray-300' }}" />

    </div>

    <span
      class="{{ Request::is('rtl') ? 'mr-1' : 'ml-1' }} duration-300 opacity-100 pointer-events-none ease-soft dark-mode:text-gray-300">
      Message
    </span>
  </a>
</li>

{{-- message to bro habah --}}

        <li class="mt-0.5 w-full">
          <a class="py-2.7 text-size-sm ease-nav-brand my-0 mx-4 flex items-center whitespace-nowrap px-4 transition-colors
              {{ (request()->routeIs('staff.expenses.*') ? 'shadow-soft-xl rounded-lg bg-white font-semibold text-slate-700 dark-mode:bg-gray-800 dark-mode:text-gray-300' : 'dark-mode:hover:bg-gray-800 dark-mode:text-gray-400') }}"
            href="{{ route('staff.expenses.index') }}">
            <div
              class="{{ (request()->routeIs('staff.expenses.*') ? ' bg-gradient-fuchsia' : 'dark-mode:bg-gray-700') }} shadow-soft-2xl mr-2 flex h-8 w-8 items-center justify-center rounded-lg bg-white bg-center stroke-0 text-center xl:p-2.5">
              <i class="fa-solid fa-wallet text-sm {{ request()->routeIs('staff.expenses.*') ? 'text-white' : 'text-dark dark-mode:text-gray-300' }}" aria-hidden="true"></i>
            </div>
            <span
              class="{{ (Request::is('rtl') ? 'mr-1' : 'ml-1') }} duration-300 opacity-100 pointer-events-none ease-soft dark-mode:text-gray-300">Expenses / Milestones</span>
          </a>
        </li>

      </ul>
    </div>

    <button type="button" class="sa-sidenav-toggle" id="saSidenavToggle" title="Collapse sidebar" aria-label="Collapse sidebar" aria-pressed="false">
      <i class="fas fa-angles-left"></i>
    </button>

    <!-- pro btn  -->

  </aside>

  <!-- end sidenav -->
<script>
(function () {
  function apply(collapsed) {
    document.documentElement.classList.toggle('sa-sidenav-collapsed', collapsed);
    try {
      localStorage.setItem('sa_sidenav', collapsed ? 'collapsed' : 'expanded');
    } catch (e) {}
    document.querySelectorAll('#saSidenavToggle').forEach(function (btn) {
      btn.setAttribute('aria-pressed', collapsed ? 'true' : 'false');
      btn.title = collapsed ? 'Expand sidebar' : 'Collapse sidebar';
      btn.setAttribute('aria-label', btn.title);
    });
  }

  function toggle(e) {
    if (e) e.preventDefault();
    apply(!document.documentElement.classList.contains('sa-sidenav-collapsed'));
  }

  document.getElementById('saSidenavToggle')?.addEventListener('click', toggle);

  document.querySelectorAll('#sidenav-main ul a').forEach(function (a) {
    var label = (a.querySelector('span') && a.querySelector('span').textContent || '').replace(/\s+/g, ' ').trim();
    if (label) a.setAttribute('title', label);
  });

  apply(document.documentElement.classList.contains('sa-sidenav-collapsed'));
})();
</script>
