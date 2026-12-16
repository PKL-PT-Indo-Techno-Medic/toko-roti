<section
    id="pemesanan"
    class="scroll-mt-[76px] bg-[#ea3d2c] pt-[64px] md:pt-[72px] overflow-hidden"
>
    <div data-cta-parallax="content" class="max-w-[1240px] mx-auto px-5 md:px-10 xl:px-0 flex flex-col items-center gap-[18px] text-center">
        <h2 class="type-section-heading text-[#fff3e7]">
            {{ $bakery['order_cta']['judul'] ?? 'Siap Menikmati Roti Hangat?' }}
        </h2>

        <p class="max-w-[680px] type-label-small text-[#fff3e7]">
            {{ $bakery['order_cta']['deskripsi'] ?? 'Manjakan diri Anda hari ini! Jelajahi katalog kami dan pesan aneka roti serta kue panggangan segar langsung untuk acara atau keluarga di rumah.' }}
        </p>

        <div class="flex flex-wrap items-center justify-center gap-3 pt-1">
            <button
                type="button"
                @click="openCheckoutModal()"
                class="min-h-[54px] min-w-[208px] px-[24px] rounded-[100px] bg-[#fafa96] hover:bg-[#f3f36d] active:scale-[0.99] text-black type-control inline-flex items-center justify-center transition-all cursor-pointer"
            >
                {{ $bakery['order_cta']['cta_label'] ?? 'Pesan Sekarang' }}
            </button>

            <button
                type="button"
                @click="openStatusModal()"
                class="min-h-[54px] px-[22px] rounded-[100px] border border-[#fff3e7] text-[#fff3e7] hover:bg-[#fff3e7] hover:text-[#ea3d2c] type-control inline-flex items-center justify-center transition-colors cursor-pointer"
            >
                {{ $bakery['order_cta']['track_label'] ?? 'Cek Status Pesanan' }}
            </button>
        </div>

        <p class="flex flex-wrap items-center justify-center gap-x-5 gap-y-1 text-[13px] text-[#fff3e7]/90 pt-1">
            <span class="font-semibold">{{ $bakery['brand']['nama_resmi'] ?? 'Toko Roti Makmur Sejahtera Abadi' }}</span>
            <span>{{ $bakery['brand']['alamat'] ?? 'Jl. Ahmad Yani No. 128, Bandung' }}</span>
            <span>{{ $bakery['brand']['jam_operasional'] ?? 'Setiap Hari, 07.00 - 21.00 WIB' }}</span>
        </p>
    </div>

    <div data-cta-parallax="pastries" class="w-full mt-8 md:mt-10 overflow-hidden select-none pointer-events-none">
        <picture class="w-full block">
            <source srcset="/assets/figma/cta-pastries.webp?v=3" type="image/webp">
            <img
                src="/assets/figma/cta-pastries.png?v=3"
                alt="Deretan roti, croissant, dan pastry panggangan hangat Toko Roti Makmur Sejahtera Abadi"
                width="1920"
                height="549"
                loading="lazy"
                decoding="async"
                class="w-full h-[140px] sm:h-[190px] md:h-[250px] lg:h-[300px] xl:h-[340px] object-cover object-top block"
            >
        </picture>
    </div>
</section>
