<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? config('app.name') }} - {{ config('app.name') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
        <main class="flex min-h-screen items-center justify-center px-4 py-10 sm:px-6">
            <div class="w-full max-w-md">
                <div class="mb-6 text-center">
                    <a href="{{ route('login') }}" class="inline-flex rounded-sm text-xl font-semibold tracking-tight text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-4">
                        {{ config('app.name') }}
                    </a>
                </div>

                <div class="border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                    <x-flash-message />
                    {{ $slot }}
                </div>
            </div>
        </main>

        @livewireScripts
    </body>
</html>
