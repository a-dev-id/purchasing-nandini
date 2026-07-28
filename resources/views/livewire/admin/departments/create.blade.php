<section aria-labelledby="department-heading" class="max-w-2xl">
    <div>
        <h1 id="department-heading" class="text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Add Department</h1>
        <p class="mt-2 text-sm leading-6 text-slate-600">Create a department that can be assigned to users.</p>
    </div>

    <form wire:submit="save" class="mt-6 border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div>
            <x-input-label for="name" value="Department Name" />
            <x-text-input id="name" wire:model="name" type="text" autocomplete="organization" required autofocus />
            <x-input-error :messages="$errors->get('name')" />
        </div>

        <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <x-secondary-link href="{{ route('admin.departments.index') }}" wire:navigate>Cancel</x-secondary-link>
            <x-primary-button wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.remove wire:target="save">Create Department</span>
                <span wire:loading wire:target="save">Saving...</span>
            </x-primary-button>
        </div>
    </form>
</section>
