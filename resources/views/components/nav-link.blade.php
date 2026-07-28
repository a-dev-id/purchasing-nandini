@props(['active' => false])

<a {{ $attributes->class([
    'block rounded-sm px-3 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2',
    'bg-blue-50 text-blue-800' => $active,
    'text-slate-700 hover:bg-slate-100' => ! $active,
]) }}>
    {{ $slot }}
</a>
