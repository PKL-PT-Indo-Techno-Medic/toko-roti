@props(['status', 'metode' => 'ambil_toko'])

@php
    $isDiantar = $metode === 'diantar';
    $styles = [
        'menunggu_dp'   => ['bg' => 'bg-amber-100 text-amber-800 border-amber-200', 'label' => 'Menunggu DP'],
        'masuk_antrean' => ['bg' => 'bg-orange-100 text-orange-800 border-orange-200', 'label' => 'Masuk Antrean'],
        'diproses'      => ['bg' => 'bg-[#F2E0CE] text-[#6B3318] border-[#DFC6AD]', 'label' => $isDiantar ? 'Persiapan & Baking' : 'Sedang Dibuat'],
        'siap_diambil'  => ['bg' => 'bg-purple-100 text-[#6B4EB5] border-purple-200', 'label' => 'Ready / Siap Diambil'],
        'dikirim'       => ['bg' => 'bg-indigo-100 text-indigo-800 border-indigo-200', 'label' => 'Sedang Diantar'],
        'selesai'       => ['bg' => 'bg-[#2F8F64]/15 text-[#2F8F64] border-[#2F8F64]/30', 'label' => 'Selesai'],
        'batal'         => ['bg' => 'bg-red-100 text-red-700 border-red-200', 'label' => 'Batal'],
    ];
    $item = $styles[$status] ?? ['bg' => 'bg-gray-100 text-gray-700 border-gray-200', 'label' => ucfirst((string) $status)];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {$item['bg']}"]) }}>
    {{ $item['label'] }}
</span>
