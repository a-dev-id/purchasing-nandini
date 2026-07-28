<?php

namespace App\Livewire\Requester\PurchaseRequests;

use App\Models\Item;
use App\Support\PurchaseRequestOptions;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

abstract class PurchaseRequestForm extends Component
{
    use WithFileUploads;

    public string $title = '';

    public string $date_needed = '';

    public string $priority = PurchaseRequestOptions::NORMAL;

    public string $remarks = '';

    /** @var array<int, array<string, mixed>> */
    public array $items = [];

    /** @var array<int, array<int, array<string, mixed>>> */
    public array $suggestions = [];

    /** @var array<int, bool> */
    public array $suggestionsLoaded = [];

    public ?int $editingPurchaseRequestId = null;

    public function addItem(): void
    {
        if (count($this->items) >= 50) {
            $this->addError('items', 'A Purchase Request may contain no more than 50 items.');

            return;
        }

        $this->items[] = $this->emptyItem();
    }

    public function removeItem(int $index): void
    {
        if (! array_key_exists($index, $this->items)) {
            return;
        }

        unset($this->items[$index], $this->suggestions[$index], $this->suggestionsLoaded[$index]);
        $this->items = array_values($this->items);
        $this->suggestions = [];
        $this->suggestionsLoaded = [];
        $this->resetValidation('items');
    }

    public function updatedItems(mixed $value, ?string $key = null): void
    {
        if ($key !== null && preg_match('/^(\d+)\.name$/', $key, $matches)) {
            $this->loadSuggestions((int) $matches[1]);
        }
    }

    public function loadSuggestions(int $index): void
    {
        $query = trim((string) data_get($this->items, "{$index}.name", ''));

        if (mb_strlen($query) < 2) {
            $this->suggestions[$index] = [];
            $this->suggestionsLoaded[$index] = false;

            return;
        }

        $matches = Item::query()
            ->whereHas('purchaseRequest', fn ($query) => $query->where('requester_id', auth()->id()))
            ->when($this->editingPurchaseRequestId, fn ($query, $id) => $query->where('purchase_request_id', '!=', $id))
            ->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($query).'%'])
            ->latest('items.created_at')
            ->limit(50)
            ->get(['id', 'name', 'specification', 'qty', 'unit', 'file'])
            ->unique(fn (Item $item) => mb_strtolower(trim($item->name)))
            ->take(10)
            ->map(fn (Item $item) => [
                'id' => $item->id,
                'name' => $item->name,
                'specification' => $item->specification,
                'qty' => $item->qty,
                'unit' => $item->unit,
                'has_file' => filled($item->file),
            ])
            ->values()
            ->all();

        $this->suggestions[$index] = $matches;
        $this->suggestionsLoaded[$index] = true;
    }

    public function selectSuggestion(int $index, int $sourceItemId): void
    {
        if (! array_key_exists($index, $this->items)) {
            return;
        }

        $source = $this->reusableSourceQuery()->find($sourceItemId);

        abort_unless($source, 404);

        $this->items[$index]['name'] = $source->name;
        $this->items[$index]['specification'] = $source->specification ?? '';
        $this->items[$index]['qty'] = $source->qty;
        $this->items[$index]['unit'] = $source->unit;
        $this->items[$index]['reuse_source_item_id'] = $source->id;
        $this->items[$index]['has_reusable_file'] = filled($source->file);
        $this->items[$index]['reuse_file'] = false;
        $this->suggestions[$index] = [];
        $this->suggestionsLoaded[$index] = false;
    }

    /** @return array<string, mixed> */
    protected function validatedForm(): array
    {
        $this->normalizeInput();

        return $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'date_needed' => ['required', 'date', 'after_or_equal:today'],
            'priority' => ['required', Rule::in(array_keys(PurchaseRequestOptions::PRIORITIES))],
            'remarks' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.specification' => ['nullable', 'string', 'max:5000'],
            'items.*.qty' => ['required', 'numeric', 'gt:0', 'decimal:0,3'],
            'items.*.unit' => ['required', 'string', 'max:100'],
            'items.*.upload' => [
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png,webp',
                'mimetypes:application/pdf,image/jpeg,image/png,image/webp',
                'max:5120',
            ],
            'items.*.remove_file' => ['boolean'],
            'items.*.reuse_source_item_id' => ['nullable', 'integer'],
            'items.*.reuse_file' => ['boolean'],
        ], [], $this->validationAttributes());
    }

    /**
     * @param  array<string, mixed>  $itemData
     * @param  list<string>  $newPaths
     */
    protected function resolveItemFile(array $itemData, ?Item $existingItem, array &$newPaths): ?string
    {
        $upload = $itemData['upload'] ?? null;

        if ($upload instanceof TemporaryUploadedFile) {
            $path = $upload->store('purchase-request-items', 'local');

            if (! is_string($path)) {
                throw ValidationException::withMessages([
                    'items' => 'The supporting file could not be stored.',
                ]);
            }

            $newPaths[] = $path;

            return $path;
        }

        if ((bool) ($itemData['remove_file'] ?? false)) {
            return null;
        }

        if ((bool) ($itemData['reuse_file'] ?? false) && ($itemData['reuse_source_item_id'] ?? null)) {
            $source = $this->reusableSourceQuery()->find((int) $itemData['reuse_source_item_id']);

            abort_unless($source, 404);

            if (! $source->file || ! Storage::disk('local')->exists($source->file)) {
                throw ValidationException::withMessages([
                    'items' => 'The previous supporting file is no longer available.',
                ]);
            }

            $extension = pathinfo($source->file, PATHINFO_EXTENSION);
            $newPath = 'purchase-request-items/'.Str::uuid().($extension ? ".{$extension}" : '');

            if (! Storage::disk('local')->copy($source->file, $newPath)) {
                throw ValidationException::withMessages([
                    'items' => 'The previous supporting file could not be copied.',
                ]);
            }

            $newPaths[] = $newPath;

            return $newPath;
        }

        return $existingItem?->file;
    }

    /** @param list<string> $paths */
    protected function deleteFiles(array $paths): void
    {
        if ($paths !== []) {
            Storage::disk('local')->delete(array_values(array_unique(array_filter($paths))));
        }
    }

    protected function reusableSourceQuery()
    {
        return Item::query()
            ->whereHas('purchaseRequest', fn ($query) => $query->where('requester_id', auth()->id()))
            ->when($this->editingPurchaseRequestId, fn ($query, $id) => $query->where('purchase_request_id', '!=', $id));
    }

    /** @return array<string, mixed> */
    protected function emptyItem(): array
    {
        return [
            'id' => null,
            'name' => '',
            'specification' => '',
            'qty' => '',
            'unit' => '',
            'upload' => null,
            'file_path' => null,
            'remove_file' => false,
            'reuse_source_item_id' => null,
            'has_reusable_file' => false,
            'reuse_file' => false,
        ];
    }

    private function normalizeInput(): void
    {
        $this->title = trim($this->title);
        $this->remarks = trim($this->remarks);

        foreach ($this->items as $index => $item) {
            $this->items[$index]['name'] = trim((string) ($item['name'] ?? ''));
            $this->items[$index]['specification'] = trim((string) ($item['specification'] ?? ''));
            $this->items[$index]['unit'] = trim((string) ($item['unit'] ?? ''));
        }
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        $attributes = [];

        foreach (array_keys($this->items) as $index) {
            $number = $index + 1;
            $attributes["items.{$index}.name"] = "item {$number} name";
            $attributes["items.{$index}.specification"] = "item {$number} specification";
            $attributes["items.{$index}.qty"] = "item {$number} quantity";
            $attributes["items.{$index}.unit"] = "item {$number} unit";
            $attributes["items.{$index}.upload"] = "item {$number} supporting file";
        }

        return $attributes;
    }
}
