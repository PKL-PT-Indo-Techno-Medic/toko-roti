@if (session('status') || session('success'))
    <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm font-medium text-emerald-800">
        {{ session('status') ?? session('success') }}
    </div>
@endif

@if (session('error'))
    <div class="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm font-medium text-red-700">
        {{ session('error') }}
    </div>
@endif
