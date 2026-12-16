@extends('layouts.landing')

@section('title', 'Toko Roti Makmur Sejahtera Abadi — Roti & Pastry Panggang Segar')

@section('content')
@if(session('restored_cart_items'))
<script>
    (function () {
        const restoredItems = @json(session('restored_cart_items'));
        const restoredCustomer = @json(session('restored_customer'));
        try {
            window.localStorage.setItem('trmsa_cart_v1', JSON.stringify(restoredItems));
            if (restoredCustomer) {
                window.localStorage.setItem('trmsa_checkout_draft_v1', JSON.stringify(restoredCustomer));
            }
        } catch (e) {}
    })();
</script>
@endif
<script>
    window.__BAKERY_INITIAL_DATA__ = @json($initialData ?? null);
</script>
<div x-data="bakeryApp()" class="min-h-screen flex flex-col bg-white">
    @include('partials.navbar')

    @if(session('info'))
        <div x-data="{ showInfo: true }"
             x-show="showInfo"
             x-cloak
             class="fixed top-20 inset-x-0 z-50 px-4 pointer-events-none">
            <div class="max-w-3xl mx-auto pointer-events-auto p-4 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-sm font-medium shadow-lg flex items-start justify-between gap-3">
                <span>{{ session('info') }}</span>
                <button type="button" @click="showInfo = false" aria-label="Tutup pemberitahuan" class="text-amber-700 hover:text-amber-950 font-bold px-1">&times;</button>
            </div>
        </div>
    @endif

    <main id="konten-utama" class="flex-1">
        @include('partials.hero')
        @include('partials.products')
        @include('partials.chef-spotlight')
        @include('partials.promotions')
        @include('partials.testimonials')
        @include('partials.order-cta')
    </main>

    <!-- Modals & Drawers SKPL (F.18 - F.22) -->
    @include('partials.modals.product-detail-modal')
    @include('partials.modals.cart-drawer')
    @include('partials.modals.checkout-modal')
    @include('partials.modals.invoice-modal')
    @include('partials.modals.order-status-modal')

    <!-- Floating Live Feedback Toast -->
    <div
        x-show="toastMessage"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-3"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-3"
        role="status"
        aria-live="polite"
        class="fixed bottom-5 right-5 z-[60] max-w-sm rounded-[16px] px-4 py-3 shadow-xl border flex items-center gap-3 text-[14px] font-medium"
        :class="toastType === 'error' ? 'bg-[#fdecea] text-[#c62828] border-[#f3b6b2]' : 'bg-[#421b11] text-[#fff3e7] border-[#fff47b]/40'"
    >
        <span class="flex-1" x-text="toastMessage"></span>
        <button type="button" @click="toastMessage = ''" aria-label="Tutup notifikasi" class="size-7 rounded-full hover:bg-black/10 inline-flex items-center justify-center cursor-pointer">&times;</button>
    </div>
</div>
@endsection
