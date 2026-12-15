<section
    id="testimoni"
    class="scroll-mt-[76px] bg-white pt-[56px] md:pt-[72px] pb-[64px] md:pb-[80px] px-5 md:px-10 xl:px-[100px]"
>
    <div class="max-w-[1240px] mx-auto flex flex-col items-center gap-[18px]">
        <h2 class="type-section-heading text-black text-center">
            Apa Kata Pelanggan Kami
        </h2>

        <p class="max-w-[720px] type-label-small text-[#545454] text-center">
            Cerita nyata dari pelanggan setia Toko Roti Makmur Sejahtera Abadi yang menikmati roti segar dan kemudahan pemesanan mandiri setiap hari.
        </p>

        <article class="w-full max-w-[720px] bg-[#f8f8f8] rounded-[20px] px-6 sm:px-[34px] py-[30px] flex flex-col gap-[18px]">
            <div class="flex items-center justify-between gap-3">
                <div class="bg-[#eeeeec] rounded-[16px] px-[14px] py-[6px] inline-flex items-center">
                    <span class="type-label-small text-[#545454]" x-text="currentTestimonial.badge"></span>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="prevTestimonial()"
                        aria-label="Testimoni sebelumnya"
                        class="size-[44px] rounded-full inline-flex items-center justify-center hover:scale-105 transition-transform cursor-pointer"
                    >
                        <img src="/assets/figma/arrow-prev.svg" alt="" width="44" height="44" class="size-[40px]">
                    </button>
                    <button
                        type="button"
                        @click="nextTestimonial()"
                        aria-label="Testimoni berikutnya"
                        class="size-[44px] rounded-full inline-flex items-center justify-center hover:scale-105 transition-transform cursor-pointer"
                    >
                        <img src="/assets/figma/arrow-next.svg" alt="" width="44" height="44" class="size-[40px]">
                    </button>
                </div>
            </div>

            <div class="text-[16px] leading-[20px] font-medium tracking-[2px] text-[#421b11]" aria-label="Rating 5 dari 5 bintang">
                ★★★★★
            </div>

            <blockquote class="type-body-regular text-black min-h-[72px]" x-text="currentTestimonial.kutipan"></blockquote>

            <div class="flex items-center justify-between gap-4 pt-1">
                <div class="flex items-center gap-[12px]">
                    <div class="size-[40px] rounded-[20px] overflow-hidden shrink-0 bg-[#421b11] flex items-center justify-center text-[#fff3e7] font-semibold text-[14px]">
                        <template x-if="currentTestimonial.avatar">
                            <picture class="w-full h-full block">
                                <source :srcset="webpSrc(currentTestimonial.avatar)" type="image/webp">
                                <img
                                    :src="webpSrc(currentTestimonial.avatar)"
                                    :alt="'Foto profil ' + currentTestimonial.nama"
                                    width="40"
                                    height="40"
                                    loading="lazy"
                                    decoding="async"
                                    class="w-full h-full object-cover"
                                >
                            </picture>
                        </template>
                        <template x-if="!currentTestimonial.avatar">
                            <span x-text="currentTestimonial.inisial || 'TR'"></span>
                        </template>
                    </div>
                    <div>
                        <p class="type-card-heading text-black" x-text="currentTestimonial.nama"></p>
                        <p class="type-label-small text-[#545454]" x-text="currentTestimonial.peran"></p>
                    </div>
                </div>

                <!-- Indicator Dots -->
                <div class="flex items-center gap-0.5" aria-label="Pilih testimoni">
                    <template x-for="(t, idx) in testimoni" :key="t.id">
                        <button
                            type="button"
                            @click="activeTestimonial = idx"
                            :aria-label="'Tampilkan testimoni ' + (idx + 1)"
                            class="min-w-[24px] min-h-[24px] inline-flex items-center justify-center cursor-pointer"
                        >
                            <span
                                class="h-2.5 rounded-full transition-all block"
                                :class="activeTestimonial === idx ? 'w-6 bg-[#421b11]' : 'w-2.5 bg-[#a3a3a3]/50 hover:bg-[#545454]'"
                            ></span>
                        </button>
                    </template>
                </div>
            </div>
        </article>
    </div>
</section>
