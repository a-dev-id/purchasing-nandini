<?php

namespace App\Livewire\Requester\PurchaseRequests;

use App\Models\PurchaseRequest;
use App\Support\PurchaseRequestOptions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Purchase Request Details')]
class Show extends Component
{
    public PurchaseRequest $purchaseRequest;

    public function mount(PurchaseRequest $purchaseRequest): void
    {
        Gate::authorize('view', $purchaseRequest);
        $this->purchaseRequest = $purchaseRequest;
    }

    public function submitToPurchasing(): mixed
    {
        $submitted = DB::transaction(function (): bool {
            $purchaseRequest = PurchaseRequest::query()->lockForUpdate()->findOrFail($this->purchaseRequest->id);
            Gate::authorize('view', $purchaseRequest);

            if ($purchaseRequest->status !== PurchaseRequestOptions::DRAFT) {
                return false;
            }

            Gate::authorize('submit', $purchaseRequest);
            $purchaseRequest->load('items');

            Validator::make([
                'title' => $purchaseRequest->title,
                'date_needed' => $purchaseRequest->date_needed->toDateString(),
                'priority' => $purchaseRequest->priority,
                'remarks' => $purchaseRequest->remarks,
                'items' => $purchaseRequest->items->map(fn ($item) => [
                    'name' => $item->name,
                    'specification' => $item->specification,
                    'qty' => $item->qty,
                    'unit' => $item->unit,
                ])->all(),
            ], [
                'title' => ['required', 'string', 'max:255'],
                'date_needed' => ['required', 'date', 'after_or_equal:today'],
                'priority' => ['required', Rule::in(array_keys(PurchaseRequestOptions::PRIORITIES))],
                'remarks' => ['nullable', 'string', 'max:5000'],
                'items' => ['required', 'array', 'min:1', 'max:50'],
                'items.*.name' => ['required', 'string', 'max:255'],
                'items.*.specification' => ['nullable', 'string', 'max:5000'],
                'items.*.qty' => ['required', 'numeric', 'gt:0', 'decimal:0,3'],
                'items.*.unit' => ['required', 'string', 'max:100'],
            ])->validate();

            $purchaseRequest->update(['status' => PurchaseRequestOptions::PENDING_PURCHASING]);
            $purchaseRequest->items()->update(['status' => PurchaseRequestOptions::PENDING_PURCHASING]);

            return true;
        });

        session()->flash(
            $submitted ? 'success' : 'error',
            $submitted
                ? 'Purchase Request submitted to Purchasing successfully.'
                : 'This Purchase Request has already been submitted.',
        );

        return redirect()->route('purchase-requests.show', $this->purchaseRequest);
    }

    public function deleteDraft(): mixed
    {
        $paths = DB::transaction(function (): array {
            $purchaseRequest = PurchaseRequest::query()->lockForUpdate()->findOrFail($this->purchaseRequest->id);
            Gate::authorize('delete', $purchaseRequest);
            $paths = $purchaseRequest->items()->whereNotNull('file')->pluck('file')->all();
            $purchaseRequest->delete();

            return $paths;
        });

        if ($paths !== []) {
            Storage::disk('local')->delete($paths);
        }

        session()->flash('success', 'Purchase Request draft deleted successfully.');

        return redirect()->route('purchase-requests.index');
    }

    public function render()
    {
        Gate::authorize('view', $this->purchaseRequest);

        return view('livewire.requester.purchase-requests.show', [
            'purchaseRequest' => $this->purchaseRequest->fresh(['requester', 'department', 'items']),
        ]);
    }
}
