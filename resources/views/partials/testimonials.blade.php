<section
    id="testimoni"
    class="scroll-mt-[76px] bg-white pt-[56px] md:pt-[72px] pb-[64px] md:pb-[80px] relative overflow-hidden"
>
    <div class="max-w-[1240px] mx-auto px-5 md:px-10 xl:px-0 flex flex-col items-center gap-[14px]">
        <h2 class="type-section-heading text-black text-center">
            Apa Kata Pelanggan Kami
        </h2>

        <p class="max-w-[680px] type-label-small text-[#545454] text-center">
            Cerita nyata dari pelanggan setia Toko Roti Makmur Sejahtera Abadi yang menikmati roti segar dan kemudahan pemesanan mandiri setiap hari.
        </p>
    </div>

    <!-- Auto-Scrolling Marquee Ticker (Seamless infinite loop, pauses on hover, supports drag & swipe) -->
    <div class="relative mt-8 md:mt-10 max-w-[1440px] mx-auto">
        <!-- Soft Edge Fade Overlays (Desktop) -->
        <div class="hidden md:block pointer-events-none absolute inset-y-0 left-0 w-[10%] lg:w-[14%] bg-gradient-to-r from-white via-white/75 to-transparent z-10" aria-hidden="true"></div>
        <div class="hidden md:block pointer-events-none absolute inset-y-0 right-0 w-[10%] lg:w-[14%] bg-gradient-to-l from-white via-white/75 to-transparent z-10" aria-hidden="true"></div>

        <div
            data-testimonial-viewport
            class="overflow-x-auto no-scrollbar overscroll-x-contain px-5 md:px-12 pb-2 select-none cursor-grab active:cursor-grabbing"
        >
            <div data-testimonial-track class="flex flex-nowrap gap-[20px] lg:gap-[24px] items-stretch w-max">
                <template x-for="(item, idx) in testimoni" :key="'primary-' + item.id">
                    <article
                        :data-testimonial-primary-start="idx === 0 ? '1' : null"
                        class="w-[300px] sm:w-[360px] md:w-[420px] lg:w-[460px] shrink-0 bg-[#f8f8f8] rounded-[20px] border border-black/8 px-6 sm:px-7 py-6 sm:py-7 flex flex-col justify-between gap-5 transition-shadow duration-200 hover:shadow-[var(--shadow-card-hover)]"
                    >
                        <div class="space-y-4">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-1 text-[#ffa726] text-[17px] leading-none" aria-label="Rating 5 dari 5 bintang">
                                    <span>&#9733;</span><span>&#9733;</span><span>&#9733;</span><span>&#9733;</span><span>&#9733;</span>
                                </div>

                                <span class="rounded-full border border-black/15 bg-white px-3.5 py-1 text-[12px] sm:text-[13px] font-medium text-[#545454]" x-text="item.badge"></span>
                            </div>

                            <blockquote class="text-[15px] md:text-[16px] leading-[1.65] font-medium text-black min-h-[104px]" x-text="item.kutipan"></blockquote>
                        </div>

                        <div class="pt-4 border-t border-black/10 flex items-center gap-3">
                            <div class="size-[42px] rounded-full overflow-hidden shrink-0 bg-[#421b11] flex items-center justify-center text-[#fff3e7] font-semibold text-[14px]">
                                <template x-if="item.avatar">
                                    <img
                                        :src="item.avatar"
                                        :alt="'Foto profil ' + item.nama"
                                        width="42"
                                        height="42"
                                        loading="lazy"
                                        decoding="async"
                                        class="w-full h-full object-cover"
                                    >
                                </template>
                                <template x-if="!item.avatar">
                                    <span x-text="item.inisial || 'TR'"></span>
                                </template>
                            </div>
                            <div>
                                <p class="text-[15px] font-semibold text-black leading-snug" x-text="item.nama"></p>
                                <p class="text-[13px] text-[#545454]" x-text="item.peran"></p>
                            </div>
                        </div>
                    </article>
                </template>

                <!-- Duplicated Set for Seamless Infinite Marquee Loop -->
                <template x-for="(item, idx) in testimoni" :key="'clone-' + item.id">
                    <article
                        aria-hidden="true"
                        :data-testimonial-clone-start="idx === 0 ? '1' : null"
                        class="w-[300px] sm:w-[360px] md:w-[420px] lg:w-[460px] shrink-0 bg-[#f8f8f8] rounded-[20px] border border-black/8 px-6 sm:px-7 py-6 sm:py-7 flex flex-col justify-between gap-5 transition-shadow duration-200 hover:shadow-[var(--shadow-card-hover)]"
                    >
                        <div class="space-y-4">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-1 text-[#ffa726] text-[17px] leading-none">
                                    <span>&#9733;</span><span>&#9733;</span><span>&#9733;</span><span>&#9733;</span><span>&#9733;</span>
                                </div>

                                <span class="rounded-full border border-black/15 bg-white px-3.5 py-1 text-[12px] sm:text-[13px] font-medium text-[#545454]" x-text="item.badge"></span>
                            </div>

                            <blockquote class="text-[15px] md:text-[16px] leading-[1.65] font-medium text-black min-h-[104px]" x-text="item.kutipan"></blockquote>
                        </div>

                        <div class="pt-4 border-t border-black/10 flex items-center gap-3">
                            <div class="size-[42px] rounded-full overflow-hidden shrink-0 bg-[#421b11] flex items-center justify-center text-[#fff3e7] font-semibold text-[14px]">
                                <template x-if="item.avatar">
                                    <img
                                        :src="item.avatar"
                                        alt=""
                                        width="42"
                                        height="42"
                                        loading="lazy"
                                        decoding="async"
                                        class="w-full h-full object-cover"
                                    >
                                </template>
                                <template x-if="!item.avatar">
                                    <span x-text="item.inisial || 'TR'"></span>
                                </template>
                            </div>
                            <div>
                                <p class="text-[15px] font-semibold text-black leading-snug" x-text="item.nama"></p>
                                <p class="text-[13px] text-[#545454]" x-text="item.peran"></p>
                            </div>
                        </div>
                    </article>
                </template>
            </div>
        </div>
    </div>
</section>
