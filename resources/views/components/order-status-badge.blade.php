@props(['status', 'metode' => 'ambil_toko'])
<x-status-badge :status="$status" :metode="$metode" {{ $attributes }} />
