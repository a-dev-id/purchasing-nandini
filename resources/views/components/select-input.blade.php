<select {{ $attributes->merge(['class' => 'mt-1 block min-h-11 w-full rounded-sm border border-slate-300 bg-white px-3 py-2 text-base text-slate-900 shadow-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/25 disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-500 sm:text-sm']) }}>
    {{ $slot }}
</select>
