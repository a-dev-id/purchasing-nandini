<?php

namespace App\Livewire\Requester\PurchaseRequests;

use App\Models\PurchaseRequest;
use App\Models\User;
use App\Support\PurchaseRequestOptions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('components.layouts.app')]
#[Title('Add Purchase Request')]
class Create extends PurchaseRequestForm
{
    public function mount(): void
    {
        Gate::authorize('create', PurchaseRequest::class);

        /** @var User $user */
        $user = auth()->user();

        if (! $user->department_id) {
            session()->flash('error', 'A department must be assigned to your account before you can create a Purchase Request.');
            $this->redirectRoute('purchase-requests.index', navigate: true);

            return;
        }

        $this->items = [$this->emptyItem()];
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

        try {
            $purchaseRequest = DB::transaction(function () use ($validated, $status, &$newPaths) {
                /** @var User $user */
                $user = auth()->user();

                if (! $user->department_id) {
                    abort(403);
                }

                $purchaseRequest = PurchaseRequest::query()->create([
                    'department_id' => $user->department_id,
                    'requester_id' => $user->id,
                    'title' => $validated['title'],
                    'date_needed' => $validated['date_needed'],
                    'priority' => $validated['priority'],
                    'remarks' => $validated['remarks'] ?: null,
                    'status' => $status,
                ]);

                foreach ($validated['items'] as $itemData) {
                    $purchaseRequest->items()->create([
                        'name' => $itemData['name'],
                        'file' => $this->resolveItemFile($itemData, null, $newPaths),
                        'specification' => $itemData['specification'] ?: null,
                        'qty' => $itemData['qty'],
                        'unit' => $itemData['unit'],
                        'status' => $status,
                    ]);
                }

                return $purchaseRequest;
            });
        } catch (\Throwable $exception) {
            $this->deleteFiles($newPaths);

            throw $exception;
        }

        session()->flash(
            'success',
            $status === PurchaseRequestOptions::DRAFT
                ? 'Purchase Request draft saved successfully.'
                : 'Purchase Request submitted to Purchasing successfully.',
        );

        return redirect()->route('purchase-requests.show', $purchaseRequest);
    }

    public function render()
    {
        return view('livewire.requester.purchase-requests.create', [
            'priorities' => PurchaseRequestOptions::PRIORITIES,
            'requester' => auth()->user()->loadMissing('department'),
        ]);
    }
}
