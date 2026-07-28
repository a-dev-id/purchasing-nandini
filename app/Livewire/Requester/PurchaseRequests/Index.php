<?php

namespace App\Livewire\Requester\PurchaseRequests;

use App\Models\PurchaseRequest;
use App\Support\PurchaseRequestOptions;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('My Purchase Requests')]
class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $status = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', PurchaseRequest::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $search = trim($this->search);
        $referenceId = null;

        if (preg_match('/^PR-?0*(\d+)$/i', $search, $matches)) {
            $referenceId = (int) $matches[1];
        }

        $status = array_key_exists($this->status, PurchaseRequestOptions::PURCHASE_REQUEST_STATUSES)
            ? $this->status
            : null;

        return view('livewire.requester.purchase-requests.index', [
            'purchaseRequests' => PurchaseRequest::query()
                ->where('requester_id', auth()->id())
                ->withCount('items')
                ->when($search !== '', function ($query) use ($search, $referenceId): void {
                    $query->where(function ($query) use ($search, $referenceId): void {
                        $query->where('title', 'like', "%{$search}%")
                            ->when($referenceId, fn ($query) => $query->orWhere('id', $referenceId));
                    });
                })
                ->when($status, fn ($query) => $query->where('status', $status))
                ->latest()
                ->paginate(15),
            'statuses' => PurchaseRequestOptions::PURCHASE_REQUEST_STATUSES,
        ]);
    }
}
