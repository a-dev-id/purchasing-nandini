<?php

namespace App\Policies;

use App\Models\PurchaseRequest;
use App\Models\User;
use App\Support\PurchaseRequestOptions;

class PurchaseRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRequester();
    }

    public function create(User $user): bool
    {
        return $user->isRequester();
    }

    public function view(User $user, PurchaseRequest $purchaseRequest): bool
    {
        return $user->isRequester() && $purchaseRequest->requester_id === $user->id;
    }

    public function update(User $user, PurchaseRequest $purchaseRequest): bool
    {
        return $this->view($user, $purchaseRequest)
            && $purchaseRequest->status === PurchaseRequestOptions::DRAFT;
    }

    public function delete(User $user, PurchaseRequest $purchaseRequest): bool
    {
        return $this->update($user, $purchaseRequest);
    }

    public function submit(User $user, PurchaseRequest $purchaseRequest): bool
    {
        return $this->update($user, $purchaseRequest);
    }
}
