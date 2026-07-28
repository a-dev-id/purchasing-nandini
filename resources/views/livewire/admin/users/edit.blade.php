<section aria-labelledby="user-heading" class="max-w-3xl">
    <div>
        <h1 id="user-heading" class="text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Edit User</h1>
        <p class="mt-2 text-sm leading-6 text-slate-600">Update account access, department and role.</p>
    </div>

    <form wire:submit="save" class="mt-6 space-y-6 border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <x-input-label for="name" value="Name" />
                <x-text-input id="name" wire:model="name" type="text" autocomplete="name" required autofocus />
                <x-input-error :messages="$errors->get('name')" />
            </div>
            <div>
                <x-input-label for="email" value="Email" />
                <x-text-input id="email" wire:model="email" type="email" autocomplete="email" required />
                <x-input-error :messages="$errors->get('email')" />
            </div>
            <div>
                <x-input-label for="department_id" value="Department" />
                <x-select-input id="department_id" wire:model="department_id">
                    <option value="">No department assigned</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}">{{ $department->name }}</option>
                    @endforeach
                </x-select-input>
                <x-input-error :messages="$errors->get('department_id')" />
            </div>
            <div>
                <x-input-label for="role" value="Role" />
                <x-select-input id="role" wire:model="role" required>
                    @foreach ($roles as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </x-select-input>
                <x-input-error :messages="$errors->get('role')" />
            </div>
            <div>
                <x-input-label for="password" value="New Password" />
                <x-text-input id="password" wire:model="password" type="password" autocomplete="new-password" />
                <p class="mt-1.5 text-sm text-slate-500">Leave blank to keep the current password.</p>
                <x-input-error :messages="$errors->get('password')" />
            </div>
            <div>
                <x-input-label for="password_confirmation" value="Confirm New Password" />
                <x-text-input id="password_confirmation" wire:model="password_confirmation" type="password" autocomplete="new-password" />
            </div>
        </div>

        <div>
            <label class="flex items-center gap-3 text-sm text-slate-700">
                <input wire:model="is_active" type="checkbox" class="size-4 rounded-sm border-slate-300 text-blue-700 focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">
                <span>Active</span>
            </label>
            <x-input-error :messages="$errors->get('is_active')" />
        </div>

        <div class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:justify-end">
            <x-secondary-link href="{{ route('admin.users.index') }}" wire:navigate>Cancel</x-secondary-link>
            <x-primary-button wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.remove wire:target="save">Save Changes</span>
                <span wire:loading wire:target="save">Saving...</span>
            </x-primary-button>
        </div>
    </form>
</section>
