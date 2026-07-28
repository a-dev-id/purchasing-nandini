<div>
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Forgot password</h1>
        <p class="mt-2 text-sm leading-6 text-slate-600">Enter your email address and we will send you a password reset link.</p>
    </div>

    @if ($status)
        <div role="status" class="mb-5 border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ $status }}
        </div>
    @endif

    <form wire:submit="sendResetLink" class="space-y-5">
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" wire:model="email" type="email" name="email" autocomplete="email" required autofocus />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <x-primary-button class="w-full" wire:loading.attr="disabled" wire:target="sendResetLink">
            <span wire:loading.remove wire:target="sendResetLink">Email password reset link</span>
            <span wire:loading wire:target="sendResetLink">Sending...</span>
        </x-primary-button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-600">
        <a href="{{ route('login') }}" wire:navigate class="rounded-sm font-medium text-blue-700 hover:text-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">
            Back to sign in
        </a>
    </p>
</div>
