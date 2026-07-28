<div>
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Reset password</h1>
        <p class="mt-2 text-sm leading-6 text-slate-600">Choose a new password for your account.</p>
    </div>

    <form wire:submit="resetPassword" class="space-y-5">
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" wire:model="email" type="email" name="email" autocomplete="email" required autofocus />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div>
            <x-input-label for="password" value="Password" />
            <x-text-input id="password" wire:model="password" type="password" name="password" autocomplete="new-password" required />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Confirm password" />
            <x-text-input id="password_confirmation" wire:model="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required />
        </div>

        <x-primary-button class="w-full" wire:loading.attr="disabled" wire:target="resetPassword">
            <span wire:loading.remove wire:target="resetPassword">Reset password</span>
            <span wire:loading wire:target="resetPassword">Resetting...</span>
        </x-primary-button>
    </form>
</div>
