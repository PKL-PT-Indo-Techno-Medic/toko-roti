@props(['status'])

@php
    $map = [
        'diproses' => ['label' => 'Diproses', 'class' => 'bg-amber-100 text-amber-800 border-amber-200'],
        'siap_diambil' => ['label' => 'Siap Diambil', 'class' => 'bg-emerald-100 text-emerald-800 border-emerald-200'],
        'selesai' => ['label' => 'Selesai', 'class' => 'bg-gray-100 text-gray-800 border-gray-200'],
        'batal' => ['label' => 'Dibatalkan', 'class' => 'bg-red-100 text-red-700 border-red-200'],
    ];
    $item = $map[$status] ?? ['label' => ucfirst((string) $status), 'class' => 'bg-gray-100 text-gray-700 border-gray-200'];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border '.$item['class']]) }}>
    {{ $item['label'] }}
</span>
