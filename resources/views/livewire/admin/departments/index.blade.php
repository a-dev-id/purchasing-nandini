<section aria-labelledby="departments-heading">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 id="departments-heading" class="text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Departments</h1>
            <p class="mt-2 text-sm leading-6 text-slate-600">Manage the departments available when assigning users.</p>
        </div>
        <x-primary-link href="{{ route('admin.departments.create') }}" wire:navigate>
            Add Department
        </x-primary-link>
    </div>

    @if ($departments->isEmpty())
        <div class="mt-6 border border-slate-200 bg-white p-6 text-center shadow-sm">
            <p class="text-base font-medium text-slate-900">No departments have been added.</p>
            <p class="mt-1 text-sm text-slate-600">Add the first department to begin assigning users.</p>
        </div>
    @else
        <div class="mt-6 hidden overflow-hidden border border-slate-200 bg-white shadow-sm md:block">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Department name</th>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Users</th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-600">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($departments as $department)
                        <tr wire:key="department-row-{{ $department->id }}">
                            <td class="px-4 py-4 text-sm font-medium text-slate-900">{{ $department->name }}</td>
                            <td class="px-4 py-4 text-sm text-slate-600">{{ $department->users_count }}</td>
                            <td class="px-4 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.departments.edit', $department) }}" wire:navigate class="rounded-sm px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">Edit</a>
                                    @if ($department->users_count === 0 && $department->purchase_requests_count === 0)
                                        <x-danger-button wire:click="delete({{ $department->id }})" wire:confirm="Are you sure you want to delete this department?">
                                            Delete
                                        </x-danger-button>
                                    @else
                                        <span class="px-3 py-2 text-sm text-slate-500">In use</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-6 space-y-3 md:hidden">
            @foreach ($departments as $department)
                <article wire:key="department-card-{{ $department->id }}" class="border border-slate-200 bg-white p-4 shadow-sm">
                    <h2 class="text-base font-semibold text-slate-900">{{ $department->name }}</h2>
                    <p class="mt-1 text-sm text-slate-600">{{ $department->users_count }} {{ Str::plural('user', $department->users_count) }}</p>
                    <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-200 pt-3">
                        <a href="{{ route('admin.departments.edit', $department) }}" wire:navigate class="rounded-sm px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">Edit</a>
                        @if ($department->users_count === 0 && $department->purchase_requests_count === 0)
                            <x-danger-button wire:click="delete({{ $department->id }})" wire:confirm="Are you sure you want to delete this department?">
                                Delete
                            </x-danger-button>
                        @else
                            <span class="px-3 py-2 text-sm text-slate-500">In use</span>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        @if ($departments->hasPages())
            <div class="mt-6">{{ $departments->links() }}</div>
        @endif
    @endif
</section>
