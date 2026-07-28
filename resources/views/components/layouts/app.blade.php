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
    <body class="min-h-screen overflow-x-hidden bg-slate-50 font-sans text-slate-900 antialiased">
        <div class="min-h-screen md:flex" x-data="{ navigationOpen: false }" @keydown.escape.window="navigationOpen = false">
            <aside class="hidden w-64 shrink-0 flex-col border-r border-slate-200 bg-white md:flex">
                <div class="border-b border-slate-200 px-6 py-5">
                    <p class="text-lg font-semibold tracking-tight text-slate-900">{{ config('app.name') }}</p>
                </div>

                <nav class="flex-1 px-3 py-4" aria-label="Main navigation">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        Dashboard
                    </x-nav-link>
                    @if (auth()->user()->isAdministrator())
                        <div class="mt-1 space-y-1">
                            <x-nav-link :href="route('admin.users.index')" :active="request()->routeIs('admin.users.*')">
                                Users
                            </x-nav-link>
                            <x-nav-link :href="route('admin.departments.index')" :active="request()->routeIs('admin.departments.*')">
                                Departments
                            </x-nav-link>
                        </div>
                    @endif
                    @if (auth()->user()->isRequester())
                        <div class="mt-1">
                            <x-nav-link :href="route('purchase-requests.index')" :active="request()->routeIs('purchase-requests.*')">
                                Purchase Requests
                            </x-nav-link>
                        </div>
                    @endif
                </nav>

                <div class="border-t border-slate-200 p-4">
                    <p class="truncate px-2 text-sm font-medium text-slate-900">{{ auth()->user()->name }}</p>
                    <p class="mb-3 truncate px-2 text-sm text-slate-500">{{ auth()->user()->email }}</p>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full rounded-sm px-2 py-2 text-left text-sm font-medium text-slate-700 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">
                            Sign out
                        </button>
                    </form>
                </div>
            </aside>

            <div class="min-w-0 flex-1">
                <header class="border-b border-slate-200 bg-white md:hidden">
                    <div class="flex min-h-16 items-center justify-between gap-4 px-4">
                        <p class="min-w-0 truncate text-base font-semibold text-slate-900">{{ config('app.name') }}</p>
                        <button
                            type="button"
                            class="shrink-0 rounded-sm border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2"
                            @click="navigationOpen = ! navigationOpen"
                            :aria-expanded="navigationOpen"
                            aria-controls="mobile-navigation"
                        >
                            Menu
                        </button>
                    </div>

                    <div id="mobile-navigation" x-cloak x-show="navigationOpen" class="border-t border-slate-200 px-4 py-4">
                        <nav aria-label="Mobile navigation">
                            <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                                Dashboard
                            </x-nav-link>
                            @if (auth()->user()->isAdministrator())
                                <div class="mt-1 space-y-1">
                                    <x-nav-link :href="route('admin.users.index')" :active="request()->routeIs('admin.users.*')">
                                        Users
                                    </x-nav-link>
                                    <x-nav-link :href="route('admin.departments.index')" :active="request()->routeIs('admin.departments.*')">
                                        Departments
                                    </x-nav-link>
                                </div>
                            @endif
                            @if (auth()->user()->isRequester())
                                <div class="mt-1">
                                    <x-nav-link :href="route('purchase-requests.index')" :active="request()->routeIs('purchase-requests.*')">
                                        Purchase Requests
                                    </x-nav-link>
                                </div>
                            @endif
                        </nav>

                        <div class="mt-4 border-t border-slate-200 pt-4">
                            <p class="truncate text-sm font-medium text-slate-900">{{ auth()->user()->name }}</p>
                            <p class="mb-3 truncate text-sm text-slate-500">{{ auth()->user()->email }}</p>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full rounded-sm py-2 text-left text-sm font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">
                                    Sign out
                                </button>
                            </form>
                        </div>
                    </div>
                </header>

                <main class="px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                    <div class="mx-auto max-w-6xl">
                        <x-flash-message />
                        {{ $slot }}
                    </div>
                </main>
            </div>
        </div>

        @livewireScripts
    </body>
</html>
