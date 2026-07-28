<form class="mt-6 space-y-6">
    <section aria-labelledby="request-details-heading" class="border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 id="request-details-heading" class="text-lg font-semibold text-slate-900">Request Details</h2>

        <dl class="mt-4 grid gap-3 border-b border-slate-200 pb-5 text-sm sm:grid-cols-2">
            <div>
                <dt class="font-medium text-slate-500">Requester</dt>
                <dd class="mt-1 text-slate-900">{{ $requester->name }}</dd>
            </div>
            <div>
                <dt class="font-medium text-slate-500">Department</dt>
                <dd class="mt-1 text-slate-900">{{ $requester->department?->name ?? 'No department assigned' }}</dd>
            </div>
        </dl>

        <div class="mt-5 grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <x-input-label for="title" value="Title" />
                <x-text-input id="title" wire:model="title" type="text" required autofocus />
                <x-input-error :messages="$errors->get('title')" />
            </div>
            <div>
                <x-input-label for="date_needed" value="Date Needed" />
                <x-text-input id="date_needed" wire:model="date_needed" type="date" min="{{ now()->toDateString() }}" required />
                <x-input-error :messages="$errors->get('date_needed')" />
            </div>
            <div>
                <x-input-label for="priority" value="Priority" />
                <x-select-input id="priority" wire:model="priority" required>
                    @foreach ($priorities as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </x-select-input>
                <x-input-error :messages="$errors->get('priority')" />
            </div>
            <div class="sm:col-span-2">
                <x-input-label for="remarks" value="Remarks" />
                <textarea id="remarks" wire:model="remarks" rows="4" class="mt-1 block w-full rounded-sm border border-slate-300 bg-white px-3 py-2 text-base text-slate-900 shadow-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/25 sm:text-sm"></textarea>
                <x-input-error :messages="$errors->get('remarks')" />
            </div>
        </div>
    </section>

    <section aria-labelledby="items-heading">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 id="items-heading" class="text-lg font-semibold text-slate-900">Items</h2>
                <p class="mt-1 text-sm text-slate-600">Add between 1 and 50 requested items.</p>
            </div>
            <x-secondary-link href="#items-heading" wire:click.prevent="addItem" :aria-disabled="count($items) >= 50">
                Add Item
            </x-secondary-link>
        </div>
        <x-input-error :messages="$errors->get('items')" />

        <div class="mt-4 space-y-4">
            @foreach ($items as $index => $item)
                @include('livewire.requester.purchase-requests.partials.item-row', [
                    'index' => $index,
                    'item' => $item,
                    'itemSuggestions' => $suggestions[$index] ?? [],
                    'suggestionsWereLoaded' => $suggestionsLoaded[$index] ?? false,
                ])
            @endforeach
        </div>
    </section>

    <div class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:justify-end">
        <x-secondary-link href="{{ isset($purchaseRequest) ? route('purchase-requests.show', $purchaseRequest) : route('purchase-requests.index') }}" wire:navigate>
            Cancel
        </x-secondary-link>
        <x-primary-button type="button" wire:click="saveDraft" wire:loading.attr="disabled" wire:target="saveDraft,submitToPurchasing">
            <span wire:loading.remove wire:target="saveDraft">Save Draft</span>
            <span wire:loading wire:target="saveDraft">Saving...</span>
        </x-primary-button>
        <x-primary-button
            type="button"
            wire:click="submitToPurchasing"
            wire:confirm="Submit this Purchase Request to Purchasing? You will not be able to edit it after submission."
            wire:loading.attr="disabled"
            wire:target="saveDraft,submitToPurchasing"
        >
            <span wire:loading.remove wire:target="submitToPurchasing">Submit to Purchasing</span>
            <span wire:loading wire:target="submitToPurchasing">Submitting...</span>
        </x-primary-button>
    </div>
</form>
