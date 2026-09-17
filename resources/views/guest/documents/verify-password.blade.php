@extends('layouts.guest')

@section('title', 'Protected document')

@section('content')
<div class="max-w-lg mx-auto">
    <a href="{{ route('guest.documents.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-gray-500 hover:text-emerald-700 mb-6">
        <i class="fas fa-arrow-left"></i> Back to documents
    </a>

    <div class="rounded-3xl border border-gray-100 bg-white shadow-sm overflow-hidden">
        <div class="relative px-6 sm:px-8 pt-8 pb-6 bg-gradient-to-br from-amber-50 via-white to-emerald-50 border-b border-gray-100">
            <div class="absolute top-4 right-4 w-12 h-12 rounded-2xl bg-amber-100 text-amber-600 flex items-center justify-center">
                <i class="fas fa-lock"></i>
            </div>
            <p class="text-xs font-bold uppercase tracking-wider text-amber-600 mb-2">Password required</p>
            <h1 class="text-2xl font-extrabold tracking-tight text-gray-900 pr-14">{{ $document->title }}</h1>
            <p class="text-sm text-gray-500 mt-2 leading-relaxed">
                This document is protected. Enter the password shared by the publisher to continue.
            </p>
        </div>

        <div class="px-6 sm:px-8 py-7">
            @if(session('error'))
                <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 text-rose-700 text-sm font-semibold px-4 py-3" role="alert">
                    {{ session('error') }}
                </div>
            @endif
            @if(session('info'))
                <div class="mb-4 rounded-xl border border-sky-200 bg-sky-50 text-sky-800 text-sm font-semibold px-4 py-3" role="alert">
                    {{ session('info') }}
                </div>
            @endif
            @if(session('success'))
                <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-800 text-sm font-semibold px-4 py-3" role="alert">
                    {{ session('success') }}
                </div>
            @endif

            <div class="mb-5 flex items-start gap-3 rounded-2xl bg-gray-50 border border-gray-100 px-4 py-3">
                <div class="w-9 h-9 rounded-xl bg-white border border-gray-200 text-gray-500 flex items-center justify-center shrink-0">
                    <i class="fas fa-file-alt"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-bold text-gray-800 truncate">{{ $document->file_name ?? $document->title }}</p>
                    <p class="text-xs text-gray-400 mt-0.5">
                        {{ strtoupper($document->file_type ?? 'FILE') }}
                        @if(!empty($document->category)) · {{ $document->category }} @endif
                    </p>
                </div>
            </div>

            <form method="POST" action="{{ route('guest.documents.verify-password.submit', $document) }}" class="space-y-4">
                @csrf
                <div>
                    <label for="doc-password" class="block text-xs font-bold uppercase tracking-wider text-gray-400 mb-2">Document password</label>
                    <div class="relative">
                        <input
                            id="doc-password"
                            type="password"
                            name="password"
                            required
                            autofocus
                            autocomplete="current-password"
                            placeholder="Enter password"
                            class="w-full rounded-2xl border border-gray-200 bg-gray-50 px-4 py-3.5 pr-12 text-sm text-gray-900 outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-4 focus:ring-emerald-100 @error('password') border-rose-400 bg-rose-50 @enderror"
                        >
                        <button type="button" id="togglePassword" class="absolute right-3 top-1/2 -translate-y-1/2 w-8 h-8 rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100" aria-label="Show password">
                            <i class="fas fa-eye" id="togglePasswordIcon"></i>
                        </button>
                    </div>
                    @error('password')
                        <p class="text-rose-600 text-xs font-semibold mt-2">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-sm px-4 py-3.5 shadow-sm transition">
                    <i class="fas fa-unlock-alt"></i>
                    Unlock document
                </button>
            </form>

            <p class="text-center text-xs text-gray-400 mt-5 leading-relaxed">
                Don’t have the password? Ask the document owner or an administrator.
            </p>
        </div>
    </div>
</div>

@push('scripts')
<script>
(() => {
    const input = document.getElementById('doc-password');
    const btn = document.getElementById('togglePassword');
    const icon = document.getElementById('togglePasswordIcon');
    btn?.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        icon.classList.toggle('fa-eye', !show);
        icon.classList.toggle('fa-eye-slash', show);
        btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
})();
</script>
@endpush
@endsection
