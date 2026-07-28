<section aria-labelledby="purchase-requests-heading">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 id="purchase-requests-heading" class="text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">My Purchase Requests</h1>
            <p class="mt-2 text-sm leading-6 text-slate-600">Create and track your Purchase Requests.</p>
        </div>
        <x-primary-link href="{{ route('purchase-requests.create') }}" wire:navigate>Add Purchase Request</x-primary-link>
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:max-w-3xl">
        <div>
            <x-input-label for="search" value="Search" />
            <x-text-input id="search" wire:model.live.debounce.300ms="search" type="search" placeholder="PR reference or title" autocomplete="off" />
        </div>
        <div>
            <x-input-label for="status" value="Status" />
            <x-select-input id="status" wire:model.live="status">
                <option value="">All</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </x-select-input>
        </div>
    </div>

    @if ($purchaseRequests->isEmpty())
        <div class="mt-6 border border-slate-200 bg-white p-6 text-center shadow-sm">
            <p class="text-base font-medium text-slate-900">No Purchase Requests found.</p>
            <p class="mt-1 text-sm text-slate-600">Create your first Purchase Request or adjust the search filters.</p>
        </div>
    @else
        <div class="mt-6 hidden overflow-hidden border border-slate-200 bg-white shadow-sm lg:block">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        @foreach (['PR Reference', 'Title', 'Date Needed', 'Priority', 'Items', 'Status', 'Last Updated', 'Action'] as $heading)
                            <th scope="col" class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600 last:text-right">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($purchaseRequests as $purchaseRequest)
                        <tr wire:key="purchase-request-row-{{ $purchaseRequest->id }}">
                            <td class="whitespace-nowrap px-3 py-4 text-sm font-medium text-blue-700">{{ $purchaseRequest->reference() }}</td>
                            <td class="max-w-xs px-3 py-4 text-sm font-medium text-slate-900">{{ $purchaseRequest->title }}</td>
                            <td class="whitespace-nowrap px-3 py-4 text-sm text-slate-600">{{ $purchaseRequest->date_needed->format('d M Y') }}</td>
                            <td class="px-3 py-4 text-sm text-slate-600">{{ $purchaseRequest->priorityLabel() }}</td>
                            <td class="px-3 py-4 text-sm text-slate-600">{{ $purchaseRequest->items_count }}</td>
                            <td class="px-3 py-4 text-sm"><span class="inline-flex rounded-sm bg-blue-50 px-2 py-1 font-medium text-blue-800">{{ $purchaseRequest->statusLabel() }}</span></td>
                            <td class="whitespace-nowrap px-3 py-4 text-sm text-slate-600">{{ $purchaseRequest->updated_at->format('d M Y H:i') }}</td>
                            <td class="px-3 py-4 text-right"><a href="{{ route('purchase-requests.show', $purchaseRequest) }}" wire:navigate class="rounded-sm px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">View</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-6 space-y-3 lg:hidden">
            @foreach ($purchaseRequests as $purchaseRequest)
                <article wire:key="purchase-request-card-{{ $purchaseRequest->id }}" class="border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-blue-700">{{ $purchaseRequest->reference() }}</p>
                            <h2 class="mt-1 text-base font-semibold text-slate-900">{{ $purchaseRequest->title }}</h2>
                        </div>
                        <span class="shrink-0 rounded-sm bg-blue-50 px-2 py-1 text-xs font-medium text-blue-800">{{ $purchaseRequest->statusLabel() }}</span>
                    </div>
                    <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                        <div><dt class="font-medium text-slate-500">Date Needed</dt><dd class="mt-1 text-slate-800">{{ $purchaseRequest->date_needed->format('d M Y') }}</dd></div>
                        <div><dt class="font-medium text-slate-500">Priority</dt><dd class="mt-1 text-slate-800">{{ $purchaseRequest->priorityLabel() }}</dd></div>
                        <div><dt class="font-medium text-slate-500">Items</dt><dd class="mt-1 text-slate-800">{{ $purchaseRequest->items_count }}</dd></div>
                        <div><dt class="font-medium text-slate-500">Last Updated</dt><dd class="mt-1 text-slate-800">{{ $purchaseRequest->updated_at->format('d M Y H:i') }}</dd></div>
                    </dl>
                    <div class="mt-4 border-t border-slate-200 pt-3"><a href="{{ route('purchase-requests.show', $purchaseRequest) }}" wire:navigate class="inline-flex rounded-sm px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">View</a></div>
                </article>
            @endforeach
        </div>

        @if ($purchaseRequests->hasPages())
            <div class="mt-6">{{ $purchaseRequests->links() }}</div>
        @endif
    @endif
</section>
