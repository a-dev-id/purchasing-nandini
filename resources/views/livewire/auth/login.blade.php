<div>
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Sign in</h1>
        <p class="mt-2 text-sm leading-6 text-slate-600">Use your email and password to access the internal system.</p>
    </div>

    <form wire:submit="login" class="space-y-5">
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" wire:model="email" type="email" name="email" autocomplete="email" required autofocus />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div>
            <div class="flex items-center justify-between gap-4">
                <x-input-label for="password" value="Password" />
                <a href="{{ route('password.request') }}" wire:navigate class="rounded-sm text-sm font-medium text-blue-700 hover:text-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">
                    Forgot password?
                </a>
            </div>
            <x-text-input id="password" wire:model="password" type="password" name="password" autocomplete="current-password" required />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <label class="flex items-center gap-3 text-sm text-slate-700">
            <input wire:model="remember" type="checkbox" name="remember" class="size-4 rounded-sm border-slate-300 text-blue-700 focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">
            <span>Remember me</span>
        </label>

        <x-primary-button class="w-full" wire:loading.attr="disabled" wire:target="login">
            <span wire:loading.remove wire:target="login">Sign in</span>
            <span wire:loading wire:target="login">Signing in...</span>
        </x-primary-button>
    </form>
</div>
