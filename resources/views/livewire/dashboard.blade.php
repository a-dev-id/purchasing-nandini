<section aria-labelledby="dashboard-heading">
    <h1 id="dashboard-heading" class="text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Purchase Request Dashboard</h1>

    <div class="mt-6 border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-lg font-semibold text-slate-900">Welcome, {{ $user->name }}</h2>
        <dl class="mt-3 space-y-2 text-sm text-slate-700 sm:flex sm:gap-8 sm:space-y-0">
            <div>
                <dt class="font-medium text-slate-500">Role</dt>
                <dd class="mt-0.5">{{ $user->roleLabel() }}</dd>
            </div>
            <div>
                <dt class="font-medium text-slate-500">Department</dt>
                <dd class="mt-0.5">{{ $user->department?->name ?? 'No department assigned' }}</dd>
            </div>
        </dl>
        <p class="mt-5 border-t border-slate-200 pt-5 text-base leading-7 text-slate-700">The Purchase Request modules will be added in the next development parts.</p>
    </div>
</section>
