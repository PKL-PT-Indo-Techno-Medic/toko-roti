<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Masuk Panel - Toko Roti Makmur Sejahtera Abadi</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="alternate icon" href="/favicon.ico">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400..700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/admin.js'])
    <style>
        body.login-2d {
            font-family: 'DM Sans', system-ui, -apple-system, sans-serif;
        }
    </style>
</head>

<body class="login-2d bg-[#3B1A0D] text-[#38190C] antialiased selection:bg-[#F3D7B6] selection:text-[#38190C]">
    <div class="relative min-h-screen w-full overflow-hidden flex flex-col justify-between">
        <!-- Background Image -->
        <img
            src="{{ asset('images/login-bakery-bg.jpg') }}"
            alt=""
            aria-hidden="true"
            class="pointer-events-none absolute inset-0 h-full w-full object-cover object-center"
        >

        <!-- Flat 2D warm tint overlay (no blur, no gradient) so the floating card stays crisp -->
        <div class="pointer-events-none absolute inset-0 bg-[#3B1A0D]/30" aria-hidden="true"></div>

        <!-- Top-left Brand Lockup -->
        <header class="relative z-10 px-6 sm:px-10 pt-6 sm:pt-8">
            <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5 rounded-xl bg-[#FFFBF6] border border-[#C9A27E] px-3.5 py-2 focus:outline-none">
                <span class="size-7 rounded-lg bg-[#6B3318] text-[#FFF8EE] flex items-center justify-center">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3c4.97 0 9 3.58 9 8 0 2.76-1.5 5-4 6H7c-2.5-1-4-3.24-4-6 0-4.42 4.03-8 9-8Z" />
                        <path d="M8.5 8.5 10 13" />
                        <path d="M12 7.5v5.5" />
                        <path d="M15.5 8.5 14 13" />
                    </svg>
                </span>
                <span class="text-[14px] font-bold tracking-tight text-[#38190C]">
                    Toko Roti MSA
                </span>
            </a>
        </header>

        <!-- Centered Pure 2D Floating Login Box -->
        <main class="relative z-10 flex-1 flex items-center justify-center px-4 py-8">
            <div class="w-full max-w-[400px] rounded-2xl border-2 border-[#C9A27E] bg-[#FFFBF6] p-7 sm:p-8">

                <!-- Top Flat 2D Icon Badge -->
                <div class="flex justify-center">
                    <div class="size-11 rounded-xl bg-[#F7E9D7] border border-[#DFC1A3] flex items-center justify-center text-[#6B3318]">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4" />
                            <polyline points="10 17 15 12 10 7" />
                            <line x1="15" x2="3" y1="12" y2="12" />
                        </svg>
                    </div>
                </div>

                <!-- Heading & Subtitle -->
                <div class="mt-5 text-center">
                    <h1 class="text-[22px] font-bold tracking-tight text-[#38190C]">
                        Masuk ke Panel Toko
                    </h1>
                    <p class="mt-1.5 text-[13px] leading-relaxed text-[#7A553E]">
                        Kelola pesanan, produksi dapur, stok harian, dan kasir dalam satu dasbor.
                    </p>
                </div>

                <!-- Session Status -->
                <x-auth-session-status class="mt-4 text-center" :status="session('status')" />

                <!-- Login Form -->
                <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-3.5" x-data="{ showPassword: false }">
                    @csrf

                    <!-- Email -->
                    <div>
                        <label for="email" class="sr-only">Email</label>
                        <div class="flex items-center rounded-xl bg-[#FBF3E8] border transition-colors focus-within:bg-white focus-within:border-[#6B3318] {{ $errors->has('email') ? 'border-red-500 bg-red-50' : 'border-[#DFC6AD]' }}">
                            <span class="pl-3.5 text-[#8E6449] pointer-events-none">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect width="20" height="16" x="2" y="4" rx="2" />
                                    <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                                </svg>
                            </span>
                            <input
                                id="email"
                                type="email"
                                name="email"
                                value="{{ old('email') }}"
                                required
                                autofocus
                                autocomplete="username"
                                placeholder="Email"
                                class="w-full bg-transparent border-0 py-3 pl-2.5 pr-3.5 text-sm text-[#38190C] placeholder:text-[#A48169] focus:outline-none focus:ring-0">
                        </div>
                        <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
                    </div>

                    <!-- Password -->
                    <div>
                        <label for="password" class="sr-only">Password</label>
                        <div class="relative flex items-center rounded-xl bg-[#FBF3E8] border transition-colors focus-within:bg-white focus-within:border-[#6B3318] {{ $errors->has('password') ? 'border-red-500 bg-red-50' : 'border-[#DFC6AD]' }}">
                            <span class="pl-3.5 text-[#8E6449] pointer-events-none">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                                </svg>
                            </span>
                            <input
                                id="password"
                                type="password"
                                x-bind:type="showPassword ? 'text' : 'password'"
                                name="password"
                                required
                                autocomplete="current-password"
                                placeholder="Password"
                                class="w-full bg-transparent border-0 py-3 pl-2.5 pr-10 text-sm text-[#38190C] placeholder:text-[#A48169] focus:outline-none focus:ring-0">
                            <button
                                type="button"
                                x-on:click="showPassword = !showPassword"
                                x-bind:aria-label="showPassword ? 'Sembunyikan password' : 'Lihat password'"
                                class="absolute right-3 text-[#8E6449] hover:text-[#38190C] focus:outline-none cursor-pointer">
                                <svg x-show="!showPassword" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24" />
                                    <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68" />
                                    <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61" />
                                    <line x1="2" x2="22" y1="2" y2="22" />
                                </svg>
                                <svg x-show="showPassword" x-cloak class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                            </button>
                        </div>
                        <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
                    </div>

                    <!-- Remember Me & Forgot Password -->
                    <div class="flex items-center justify-between pt-0.5 text-xs">
                        <label for="remember_me" class="inline-flex items-center gap-2 text-[#7A553E] cursor-pointer select-none">
                            <input
                                id="remember_me"
                                type="checkbox"
                                name="remember"
                                class="size-3.5 rounded border-[#C9A27E] text-[#6B3318] focus:ring-0">
                            <span>Ingat saya</span>
                        </label>

                        @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}" class="font-medium text-[#7A553E] hover:text-[#38190C] transition-colors">
                            Lupa password?
                        </a>
                        @endif
                    </div>

                    <!-- Solid Flat Submit Button -->
                    <div class="pt-1">
                        <button
                            type="submit"
                            class="w-full py-3 px-4 rounded-xl bg-[#6B3318] hover:bg-[#52240F] text-[#FFF8EE] text-sm font-semibold transition-colors cursor-pointer">
                            Masuk
                        </button>
                    </div>
                </form>

                <!-- Flat Divider & Back Link -->
                <div class="mt-6 pt-5 border-t border-[#EBD8C3] space-y-3">
                    <p class="text-center text-[11px] font-medium text-[#8E6449]">
                        Akses Staff Toko Roti MSA
                    </p>
                    <a
                        href="{{ url('/') }}"
                        class="w-full py-2.5 px-4 rounded-xl border border-[#DFC6AD] bg-[#FBF3E8] hover:bg-[#F3E4D2] text-[#52240F] text-xs font-semibold inline-flex items-center justify-center gap-2 transition-colors">
                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m12 19-7-7 7-7" />
                            <path d="M19 12H5" />
                        </svg>
                        Kembali ke Katalog Toko Roti
                    </a>
                </div>
            </div>
        </main>

        <!-- Bottom Footer -->
        <footer class="relative z-10 pb-5 text-center">
            <span class="inline-block rounded-lg bg-[#FFFBF6]/95 border border-[#C9A27E] px-3 py-1 text-[11px] font-medium text-[#52240F]">
                &copy; {{ date('Y') }} Toko Roti Makmur Sejahtera Abadi
            </span>
        </footer>
    </div>
</body>

</html>