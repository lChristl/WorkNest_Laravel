@extends('layouts.guest')

@section('title', 'Log in - WorkNest')

@section('content')
    <div class="rounded-3xl bg-cream p-8">

        @if (session('status'))
            <div class="mb-4 rounded-2xl bg-leaf px-4 py-3 text-sm font-bold">
                {{ session('status') }}
            </div>
        @endif

        {{-- Problems reported by the Microsoft sign-in (cancelled, wrong school account...) --}}
        @error('email')
            <div class="mb-4 rounded-2xl bg-red-100 px-4 py-3 text-sm text-red-800">
                {{ $message }}
            </div>
        @enderror

        <p class="mb-4 text-center">Sign in with your school Microsoft account to continue.</p>

        <a href="{{ route('microsoft.redirect') }}"
           class="flex w-full items-center justify-center gap-3 rounded-full bg-white py-3 text-lg font-bold hover:brightness-95">
            <svg class="h-5 w-5" viewBox="0 0 21 21" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <rect x="1" y="1" width="9" height="9" fill="#f25022"/>
                <rect x="11" y="1" width="9" height="9" fill="#7fba00"/>
                <rect x="1" y="11" width="9" height="9" fill="#00a4ef"/>
                <rect x="11" y="11" width="9" height="9" fill="#ffb900"/>
            </svg>
            Sign in with Microsoft
        </a>
    </div>
@endsection