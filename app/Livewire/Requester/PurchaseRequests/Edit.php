<?php

namespace App\Livewire\Requester\PurchaseRequests;

use App\Models\Item;
use App\Models\PurchaseRequest;
use App\Support\PurchaseRequestOptions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('components.layouts.app')]
#[Title('Edit Purchase Request')]
class Edit extends PurchaseRequestForm
{
    public PurchaseRequest $purchaseRequest;

    public function mount(PurchaseRequest $purchaseRequest): void
    {
        Gate::authorize('update', $purchaseRequest);

        $this->purchaseRequest = $purchaseRequest->load('items');
        $this->editingPurchaseRequestId = $purchaseRequest->id;
        $this->title = $purchaseRequest->title;
        $this->date_needed = $purchaseRequest->date_needed->toDateString();
        $this->priority = $purchaseRequest->priority;
        $this->remarks = $purchaseRequest->remarks ?? '';
        $this->items = $purchaseRequest->items->map(fn (Item $item) => [
            'id' => $item->id,
            'name' => $item->name,
            'specification' => $item->specification ?? '',
            'qty' => $item->qty,
            'unit' => $item->unit,
            'upload' => null,
            'file_path' => $item->file,
            'remove_file' => false,
            'reuse_source_item_id' => null,
            'has_reusable_file' => false,
            'reuse_file' => false,
        ])->values()->all();
    }

    public function saveDraft(): mixed
    {
        return $this->persist(PurchaseRequestOptions::DRAFT);
    }

    public function submitToPurchasing(): mixed
    {
        return $this->persist(PurchaseRequestOptions::PENDING_PURCHASING);
    }

    private function persist(string $status): mixed
    {
        $validated = $this->validatedForm();
        $newPaths = [];
        $oldPaths = [];

        try {
            DB::transaction(function () use ($validated, $status, &$newPaths, &$oldPaths): void {
                $purchaseRequest = PurchaseRequest::query()->lockForUpdate()->findOrFail($this->purchaseRequest->id);
                Gate::authorize('update', $purchaseRequest);

                $purchaseRequest->update([
                    'title' => $validated['title'],
                    'date_needed' => $validated['date_needed'],
                    'priority' => $validated['priority'],
                    'remarks' => $validated['remarks'] ?: null,
                    'status' => $status,
                ]);

                $existingItems = $purchaseRequest->items()->lockForUpdate()->get()->keyBy('id');

                foreach ($validated['items'] as $itemData) {
                    $item = null;

                    if ($itemData['id'] ?? null) {
                        $item = $existingItems->pull((int) $itemData['id']);

                        if (! $item) {
                            abort(403);
                        }
                    }

                    $file = $this->resolveItemFile($itemData, $item, $newPaths);

                    if ($item && $item->file && $item->file !== $file) {
                        $oldPaths[] = $item->file;
                    }

                    $attributes = [
                        'name' => $itemData['name'],
                        'file' => $file,
                        'specification' => $itemData['specification'] ?: null,
                        'qty' => $itemData['qty'],
                        'unit' => $itemData['unit'],
                        'status' => $status,
                    ];

                    $item
                        ? $item->update($attributes)
                        : $purchaseRequest->items()->create($attributes);
                }

                foreach ($existingItems as $removedItem) {
                    if ($removedItem->file) {
                        $oldPaths[] = $removedItem->file;
                    }

                    $removedItem->delete();
                }
            });
        } catch (\Throwable $exception) {
            $this->deleteFiles($newPaths);

            throw $exception;
        }

        $this->deleteFiles($oldPaths);
        session()->flash(
            'success',
            $status === PurchaseRequestOptions::DRAFT
                ? 'Purchase Request draft saved successfully.'
                : 'Purchase Request submitted to Purchasing successfully.',
        );

        return redirect()->route('purchase-requests.show', $this->purchaseRequest);
    }

    public function render()
    {
        return view('livewire.requester.purchase-requests.edit', [
            'priorities' => PurchaseRequestOptions::PRIORITIES,
            'requester' => auth()->user()->loadMissing('department'),
        ]);
    }
}
