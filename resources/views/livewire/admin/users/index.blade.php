<section aria-labelledby="users-heading">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 id="users-heading" class="text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Users</h1>
            <p class="mt-2 text-sm leading-6 text-slate-600">Manage user access, department assignments and roles.</p>
        </div>
        <x-primary-link href="{{ route('admin.users.create') }}" wire:navigate>
            Add User
        </x-primary-link>
    </div>

    <div class="mt-6 max-w-md">
        <x-input-label for="search" value="Search users" />
        <x-text-input id="search" wire:model.live.debounce.300ms="search" type="search" placeholder="Search by name or email" autocomplete="off" />
    </div>

    @if ($users->isEmpty())
        <div class="mt-6 border border-slate-200 bg-white p-6 text-center shadow-sm">
            <p class="text-base font-medium text-slate-900">No users found.</p>
            <p class="mt-1 text-sm text-slate-600">Try another search or add a new user.</p>
        </div>
    @else
        <div class="mt-6 hidden overflow-hidden border border-slate-200 bg-white shadow-sm md:block">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Name</th>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Email</th>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Department</th>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Role</th>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">Status</th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-600">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($users as $user)
                        <tr wire:key="user-row-{{ $user->id }}">
                            <td class="px-4 py-4 text-sm font-medium text-slate-900">{{ $user->name }}</td>
                            <td class="px-4 py-4 text-sm text-slate-600">{{ $user->email }}</td>
                            <td class="px-4 py-4 text-sm text-slate-600">{{ $user->department?->name ?? 'No department assigned' }}</td>
                            <td class="px-4 py-4 text-sm"><span class="inline-flex rounded-sm bg-blue-50 px-2 py-1 font-medium text-blue-800">{{ $user->roleLabel() }}</span></td>
                            <td class="px-4 py-4 text-sm">
                                <span @class([
                                    'inline-flex rounded-sm px-2 py-1 font-medium',
                                    'bg-emerald-50 text-emerald-800' => $user->is_active,
                                    'bg-red-50 text-red-800' => ! $user->is_active,
                                ])>{{ $user->is_active ? 'Active' : 'Inactive' }}</span>
                            </td>
                            <td class="px-4 py-4 text-right"><a href="{{ route('admin.users.edit', $user) }}" wire:navigate class="rounded-sm px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">Edit</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-6 space-y-3 md:hidden">
            @foreach ($users as $user)
                <article wire:key="user-card-{{ $user->id }}" class="border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="truncate text-base font-semibold text-slate-900">{{ $user->name }}</h2>
                            <p class="mt-1 break-all text-sm text-slate-600">{{ $user->email }}</p>
                        </div>
                        <span @class([
                            'shrink-0 rounded-sm px-2 py-1 text-xs font-medium',
                            'bg-emerald-50 text-emerald-800' => $user->is_active,
                            'bg-red-50 text-red-800' => ! $user->is_active,
                        ])>{{ $user->is_active ? 'Active' : 'Inactive' }}</span>
                    </div>
                    <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                        <div>
                            <dt class="font-medium text-slate-500">Department</dt>
                            <dd class="mt-1 text-slate-800">{{ $user->department?->name ?? 'None' }}</dd>
                        </div>
                        <div>
                            <dt class="font-medium text-slate-500">Role</dt>
                            <dd class="mt-1 text-slate-800">{{ $user->roleLabel() }}</dd>
                        </div>
                    </dl>
                    <div class="mt-4 border-t border-slate-200 pt-3">
                        <a href="{{ route('admin.users.edit', $user) }}" wire:navigate class="inline-flex rounded-sm px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">Edit</a>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($users->hasPages())
            <div class="mt-6">{{ $users->links() }}</div>
        @endif
    @endif
</section>
