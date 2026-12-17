@extends(auth()->user()->role === 'admin' ? 'layouts.admin' : 'layouts.kasir')
@section('title', 'Pengaturan Akun & Kata Sandi')
@section('heading', 'Pengaturan Akun & Ubah Kata Sandi')

@section('content')
<div class="max-w-3xl space-y-6">
    @if (session('status') === 'profile-updated')
        <div class="p-4 rounded-xl bg-[#2F8F64]/10 border border-[#2F8F64] text-[#2F8F64] text-sm font-medium">
            Informasi profil akun berhasil diperbarui.
        </div>
    @endif

    @if (session('status') === 'password-updated')
        <div class="p-4 rounded-xl bg-[#2F8F64]/10 border border-[#2F8F64] text-[#2F8F64] text-sm font-medium">
            Kata sandi berhasil diperbarui. Gunakan kata sandi baru pada sesi login berikutnya.
        </div>
    @endif

    <!-- Kartu 1: Informasi Profil -->
    <div class="bg-white p-6 rounded-2xl border shadow-sm space-y-5">
        <div class="border-b pb-3">
            <h2 class="text-lg font-semibold text-[#1659A7]">Informasi Profil Akun</h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Perbarui nama tampilan (muncul sebagai nama Kasir/PIC di struk &amp; WhatsApp) serta alamat email login Anda.
            </p>
        </div>

        <form method="POST" action="{{ route('profile.update') }}" class="space-y-4 text-sm">
            @csrf
            @method('PATCH')

            <div>
                <label for="name" class="block font-medium text-gray-700 mb-1">Nama Lengkap</label>
                <input id="name" name="name" type="text"
                       value="{{ old('name', $user->name) }}"
                       required autocomplete="name"
                       class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-[#1659A7]/30 focus:border-[#1659A7]">
                @error('name')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="block font-medium text-gray-700 mb-1">Alamat Email</label>
                <input id="email" name="email" type="email"
                       value="{{ old('email', $user->email) }}"
                       required autocomplete="username"
                       class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-[#1659A7]/30 focus:border-[#1659A7]">
                @error('email')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-1 flex items-center justify-between">
                <span class="text-xs text-gray-400">
                    Peran aktif: <strong class="uppercase text-[#1659A7]">{{ $user->role }}</strong>
                </span>
                <button type="submit"
                        class="px-5 py-2.5 bg-[#1659A7] hover:bg-[#12488a] text-white rounded-xl font-medium text-sm transition">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>

    <!-- Kartu 2: Ubah Kata Sandi (REQ-1.3: Wajib Sandi Lama + Minimal 8 Karakter) -->
    <div class="bg-white p-6 rounded-2xl border shadow-sm space-y-5">
        <div class="border-b pb-3">
            <h2 class="text-lg font-semibold text-[#1659A7]">Ubah Kata Sandi</h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Gunakan kombinasi huruf besar, kecil, angka, dan simbol minimal 8 karakter agar akun aman di server produksi.
            </p>
        </div>

        <form method="POST" action="{{ route('password.update') }}" class="space-y-4 text-sm">
            @csrf
            @method('PUT')

            <div>
                <label for="update_password_current_password" class="block font-medium text-gray-700 mb-1">Kata Sandi Saat Ini</label>
                <input id="update_password_current_password" name="current_password" type="password"
                       required autocomplete="current-password"
                       class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-[#1659A7]/30 focus:border-[#1659A7]">
                @error('current_password', 'updatePassword')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="update_password_password" class="block font-medium text-gray-700 mb-1">Kata Sandi Baru</label>
                    <input id="update_password_password" name="password" type="password"
                           required minlength="8" autocomplete="new-password"
                           class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-[#1659A7]/30 focus:border-[#1659A7]">
                    @error('password', 'updatePassword')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="update_password_password_confirmation" class="block font-medium text-gray-700 mb-1">Konfirmasi Kata Sandi Baru</label>
                    <input id="update_password_password_confirmation" name="password_confirmation" type="password"
                           required minlength="8" autocomplete="new-password"
                           class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-[#1659A7]/30 focus:border-[#1659A7]">
                    @error('password_confirmation', 'updatePassword')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="pt-1 flex justify-end">
                <button type="submit"
                        class="px-5 py-2.5 bg-[#2F8F64] hover:bg-[#257451] text-white rounded-xl font-medium text-sm transition">
                    Perbarui Kata Sandi
                </button>
            </div>
        </form>
    </div>
</div>
@endsection