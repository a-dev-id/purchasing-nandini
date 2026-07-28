<section aria-labelledby="purchase-request-heading" class="max-w-5xl">
    <div>
        <p class="text-sm font-medium text-blue-700">{{ $purchaseRequest->reference() }}</p>
        <h1 id="purchase-request-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Edit Purchase Request</h1>
        <p class="mt-2 text-sm leading-6 text-slate-600">Update this draft before submitting it to Purchasing.</p>
    </div>

    @include('livewire.requester.purchase-requests.partials.form')
</section>
