<section aria-labelledby="purchase-request-heading">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <p class="text-sm font-medium text-blue-700">{{ $purchaseRequest->reference() }}</p>
            <h1 id="purchase-request-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">{{ $purchaseRequest->title }}</h1>
            <p class="mt-2 text-sm text-slate-600">Created {{ $purchaseRequest->created_at->format('d M Y H:i') }}</p>
        </div>
        <span class="inline-flex self-start rounded-sm bg-blue-50 px-3 py-2 text-sm font-semibold text-blue-800">{{ $purchaseRequest->statusLabel() }}</span>
    </div>

    <div class="mt-6 border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-lg font-semibold text-slate-900">Request Details</h2>
        <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
            <div><dt class="font-medium text-slate-500">Requester</dt><dd class="mt-1 text-slate-900">{{ $purchaseRequest->requester->name }}</dd></div>
            <div><dt class="font-medium text-slate-500">Department</dt><dd class="mt-1 text-slate-900">{{ $purchaseRequest->department->name }}</dd></div>
            <div><dt class="font-medium text-slate-500">Date Needed</dt><dd class="mt-1 text-slate-900">{{ $purchaseRequest->date_needed->format('d M Y') }}</dd></div>
            <div><dt class="font-medium text-slate-500">Priority</dt><dd class="mt-1 text-slate-900">{{ $purchaseRequest->priorityLabel() }}</dd></div>
            <div><dt class="font-medium text-slate-500">Updated</dt><dd class="mt-1 text-slate-900">{{ $purchaseRequest->updated_at->format('d M Y H:i') }}</dd></div>
            <div class="sm:col-span-2 lg:col-span-3"><dt class="font-medium text-slate-500">Remarks</dt><dd class="mt-1 whitespace-pre-line text-slate-900">{{ $purchaseRequest->remarks ?: 'No remarks' }}</dd></div>
        </dl>
    </div>

    <div class="mt-6">
        <h2 class="text-lg font-semibold text-slate-900">Items</h2>
        <div class="mt-4 space-y-3">
            @foreach ($purchaseRequest->items as $item)
                <article class="border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                        <div><p class="text-sm font-medium text-slate-500">Item {{ $loop->iteration }}</p><h3 class="mt-1 text-base font-semibold text-slate-900">{{ $item->name }}</h3></div>
                        <span class="inline-flex self-start rounded-sm bg-blue-50 px-2 py-1 text-xs font-medium text-blue-800">{{ $item->statusLabel() }}</span>
                    </div>
                    <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-3">
                        <div class="sm:col-span-3"><dt class="font-medium text-slate-500">Specification</dt><dd class="mt-1 whitespace-pre-line text-slate-900">{{ $item->specification ?: 'No specification' }}</dd></div>
                        <div><dt class="font-medium text-slate-500">Quantity</dt><dd class="mt-1 text-slate-900">{{ $item->qty }}</dd></div>
                        <div><dt class="font-medium text-slate-500">Unit</dt><dd class="mt-1 text-slate-900">{{ $item->unit }}</dd></div>
                        <div><dt class="font-medium text-slate-500">Supporting File</dt><dd class="mt-1">@if ($item->file)<a href="{{ route('purchase-requests.items.file', $item) }}" target="_blank" class="rounded-sm font-medium text-blue-700 hover:text-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">Open file</a>@else<span class="text-slate-600">No file</span>@endif</dd></div>
                    </dl>
                </article>
            @endforeach
        </div>
    </div>

    <div class="mt-6 flex flex-col-reverse gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:justify-end">
        <x-secondary-link href="{{ route('purchase-requests.index') }}" wire:navigate>Back to List</x-secondary-link>
        @if ($purchaseRequest->status === \App\Support\PurchaseRequestOptions::DRAFT)
            <x-secondary-link href="{{ route('purchase-requests.edit', $purchaseRequest) }}" wire:navigate>Edit</x-secondary-link>
            <x-danger-button wire:click="deleteDraft" wire:confirm="Delete this draft Purchase Request? This action cannot be undone." wire:loading.attr="disabled">Delete Draft</x-danger-button>
            <x-primary-button wire:click="submitToPurchasing" wire:confirm="Submit this Purchase Request to Purchasing? You will not be able to edit it after submission." wire:loading.attr="disabled">Submit to Purchasing</x-primary-button>
        @endif
    </div>
</section>
