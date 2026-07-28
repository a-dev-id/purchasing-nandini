<article wire:key="item-row-{{ $index }}-{{ $item['id'] ?? 'new' }}" class="border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
    <div class="flex items-center justify-between gap-4">
        <h3 class="text-base font-semibold text-slate-900">Item {{ $index + 1 }}</h3>
        @if (count($items) > 1)
            <x-danger-button wire:click="removeItem({{ $index }})">Remove Item</x-danger-button>
        @endif
    </div>

    <div class="mt-5 grid gap-5 sm:grid-cols-2">
        <div
            class="relative sm:col-span-2"
            x-data="{ open: false, active: -1 }"
            @click.outside="open = false; active = -1"
        >
            <x-input-label for="items_{{ $index }}_name" value="Item Name" />
            <x-text-input
                id="items_{{ $index }}_name"
                wire:model.live.debounce.300ms="items.{{ $index }}.name"
                type="text"
                autocomplete="off"
                required
                @focus="open = true"
                @input="open = true; active = -1"
                @keydown.arrow-down.prevent="open = true; active = Math.min(active + 1, {{ max(count($itemSuggestions) - 1, 0) }})"
                @keydown.arrow-up.prevent="active = Math.max(active - 1, 0)"
                @keydown.escape="open = false; active = -1"
                @keydown.enter.prevent="if (open && active >= 0) { const choices = $refs.list?.querySelectorAll('[data-suggestion-id]'); if (choices && choices[active]) { $wire.selectSuggestion({{ $index }}, Number(choices[active].dataset.suggestionId)); open = false; active = -1; } }"
            />
            <x-input-error :messages="$errors->get('items.'.$index.'.name')" />

            @if (mb_strlen(trim((string) ($item['name'] ?? ''))) >= 2)
                <div x-show="open" x-cloak x-ref="list" class="absolute z-20 mt-1 max-h-64 w-full overflow-y-auto border border-slate-200 bg-white shadow-lg">
                    <div wire:loading wire:target="items.{{ $index }}.name" class="px-4 py-3 text-sm text-slate-600">Searching previous items...</div>
                    <div wire:loading.remove wire:target="items.{{ $index }}.name">
                        @forelse ($itemSuggestions as $suggestionIndex => $suggestion)
                            <button
                                type="button"
                                data-suggestion-id="{{ $suggestion['id'] }}"
                                wire:click="selectSuggestion({{ $index }}, {{ $suggestion['id'] }})"
                                @click="open = false; active = -1"
                                @mouseenter="active = {{ $suggestionIndex }}"
                                :class="active === {{ $suggestionIndex }} ? 'bg-blue-50' : 'bg-white'"
                                class="block w-full border-b border-slate-100 px-4 py-3 text-left last:border-0 hover:bg-blue-50 focus:bg-blue-50 focus:outline-none"
                            >
                                <span class="block text-sm font-medium text-slate-900">{{ $suggestion['name'] }}</span>
                                <span class="mt-1 block text-xs text-slate-600">
                                    {{ $suggestion['qty'] }} {{ $suggestion['unit'] }}{{ $suggestion['has_file'] ? ' · Previous file available' : '' }}
                                </span>
                            </button>
                        @empty
                            @if ($suggestionsWereLoaded)
                                <p class="px-4 py-3 text-sm text-slate-600">No previous matching items found.</p>
                            @endif
                        @endforelse
                    </div>
                </div>
            @endif
        </div>

        <div class="sm:col-span-2">
            <x-input-label for="items_{{ $index }}_specification" value="Specification" />
            <textarea id="items_{{ $index }}_specification" wire:model="items.{{ $index }}.specification" rows="3" class="mt-1 block w-full rounded-sm border border-slate-300 bg-white px-3 py-2 text-base text-slate-900 shadow-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/25 sm:text-sm"></textarea>
            <x-input-error :messages="$errors->get('items.'.$index.'.specification')" />
        </div>

        <div>
            <x-input-label for="items_{{ $index }}_qty" value="Quantity" />
            <x-text-input id="items_{{ $index }}_qty" wire:model="items.{{ $index }}.qty" type="number" min="0.001" step="0.001" inputmode="decimal" required />
            <x-input-error :messages="$errors->get('items.'.$index.'.qty')" />
        </div>
        <div>
            <x-input-label for="items_{{ $index }}_unit" value="Unit" />
            <x-text-input id="items_{{ $index }}_unit" wire:model="items.{{ $index }}.unit" type="text" required />
            <x-input-error :messages="$errors->get('items.'.$index.'.unit')" />
        </div>

        <div class="sm:col-span-2">
            <x-input-label for="items_{{ $index }}_upload" value="Supporting File (optional)" />
            <input id="items_{{ $index }}_upload" wire:model="items.{{ $index }}.upload" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp" class="mt-1 block w-full rounded-sm border border-slate-300 bg-white text-sm text-slate-700 file:mr-4 file:border-0 file:bg-slate-100 file:px-4 file:py-3 file:text-sm file:font-medium file:text-slate-700 hover:file:bg-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">
            <p class="mt-1.5 text-sm text-slate-500">PDF, JPG, PNG or WebP up to 5 MB.</p>
            <div wire:loading wire:target="items.{{ $index }}.upload" class="mt-1.5 text-sm text-blue-700">Uploading file...</div>
            <x-input-error :messages="$errors->get('items.'.$index.'.upload')" />

            @if ($item['file_path'] ?? null)
                <div class="mt-3 flex flex-wrap items-center gap-4 text-sm">
                    <a href="{{ route('purchase-requests.items.file', $item['id']) }}" target="_blank" class="rounded-sm font-medium text-blue-700 hover:text-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">Open current file</a>
                    <label class="flex items-center gap-2 text-slate-700">
                        <input wire:model="items.{{ $index }}.remove_file" type="checkbox" class="size-4 rounded-sm border-slate-300 text-blue-700 focus:ring-blue-600">
                        <span>Remove current file</span>
                    </label>
                </div>
            @endif

            @if ($item['has_reusable_file'] ?? false)
                <label class="mt-3 flex items-center gap-2 text-sm text-slate-700">
                    <input wire:model="items.{{ $index }}.reuse_file" type="checkbox" class="size-4 rounded-sm border-slate-300 text-blue-700 focus:ring-blue-600">
                    <span>Copy the previous supporting file to this item</span>
                </label>
            @endif
        </div>
    </div>
</article>
