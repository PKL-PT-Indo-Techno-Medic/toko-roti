<section
    id="keunggulan"
    class="scroll-mt-[76px] bg-[#f8fd97] px-5 md:px-10 xl:px-[100px] py-[48px] md:py-[64px] relative overflow-hidden"
>
    <div class="max-w-[1240px] mx-auto">
        <h2 class="sr-only">Keunggulan Kami</h2>
        <!-- Desktop Pinned 3-Stage View (hidden on mobile <768px & reduced-motion stacked view) -->
        <div x-show="isDesktopPinned" class="hidden md:flex items-center gap-[28px] lg:gap-[64px]">
            <!-- Left 420x420 Showcase Card with Dark Caption Overlay -->
            <div class="w-[260px] lg:w-[420px] h-[340px] lg:h-[420px] rounded-[24px] overflow-hidden relative shrink-0 bg-[#f0f586]">
                <template x-for="(item, idx) in keunggulanTahap" :key="'img-' + item.tahap">
                    <div
                        class="absolute inset-0 transition-all duration-400"
                        :class="activeChefStage === idx ? 'opacity-100 scale-100' : 'opacity-0 scale-[1.03] pointer-events-none'"
                    >
                        <picture class="block w-full">
                            <source :srcset="webpSrc(item.foto_utama)" type="image/webp">
                            <img
                                :src="webpSrc(item.foto_utama)"
                                :alt="item.foto_utama_alt"
                                width="420"
                                height="296"
                                loading="lazy"
                                decoding="async"
                                class="w-full h-[212px] lg:h-[296px] object-cover object-top bg-[#f5f6bd]"
                            >
                        </picture>
                        <div class="absolute inset-x-0 bottom-0 h-[128px] lg:h-[136px] bg-[#290f0a] px-[20px] lg:px-[24px] py-[14px] lg:py-[16px] flex flex-col justify-center">
                            <p class="text-[17px] lg:text-[20px] leading-[23px] lg:leading-[26px] font-semibold tracking-[-0.25px] text-[#fff3e7]">
                                <template x-for="(line, lIdx) in item.caption_baris" :key="lIdx">
                                    <span class="block" x-text="line"></span>
                                </template>
                            </p>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Right Story & 3-Stage Step Indicator -->
            <div class="flex-1 min-w-0 flex flex-col gap-[14px] lg:gap-[16px]">
                <!-- Stage Indicator Header (TAMBAHAN untuk Pinned 3 Tahap) -->
                <div class="flex flex-wrap items-center justify-between gap-2.5">
                    <div class="flex flex-wrap items-center gap-1.5 lg:gap-2" role="tablist" aria-label="Tahapan keunggulan Toko Roti Makmur">
                        <template x-for="(item, idx) in keunggulanTahap" :key="'tab-' + item.tahap">
                            <button
                                type="button"
                                role="tab"
                                :aria-selected="(activeChefStage === idx).toString()"
                                @click="selectChefStage(idx)"
                                class="min-h-[44px] px-3 lg:px-4 rounded-full text-[13px] lg:text-[14px] font-medium transition-colors cursor-pointer inline-flex items-center gap-1.5 lg:gap-2"
                                :class="activeChefStage === idx ? 'bg-[#421b11] text-white' : 'bg-white/75 text-black hover:bg-white'"
                            >
                                <span class="font-semibold tabular-nums" x-text="item.kode_tahap"></span>
                                <span x-text="item.label_singkat"></span>
                            </button>
                        </template>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <span class="text-[13px] font-semibold text-[#421b11] tabular-nums">
                            Tahap <span x-text="'0' + (activeChefStage + 1)">01</span> / 03
                        </span>
                        <div class="w-20 lg:w-24 h-1.5 rounded-full bg-[#421b11]/15 overflow-hidden">
                            <div
                                data-chef-progress
                                class="w-full h-full bg-[#f85322] origin-left"
                                style="transform: scaleX(0.333);"
                            ></div>
                        </div>
                    </div>
                </div>

                <!-- Stage Panels Stacked in Single CSS Grid Cell (animates only opacity & transform) -->
                <div class="grid">
                    <template x-for="(item, idx) in keunggulanTahap" :key="'panel-' + item.tahap">
                        <div
                            data-chef-stage
                            class="col-start-1 row-start-1 flex flex-col gap-[14px] lg:gap-[18px] transition-all duration-300"
                            :class="activeChefStage === idx ? 'opacity-100 translate-y-0 pointer-events-auto' : 'opacity-0 translate-y-3 pointer-events-none'"
                        >
                            <h3 class="text-[32px] lg:text-[48px] leading-[1.18] font-semibold tracking-[-1px] lg:tracking-[-1.3px] text-black" x-text="item.judul"></h3>

                            <p class="text-[15px] lg:text-[16px] leading-[22px] lg:leading-[24px] tracking-[-0.2px] text-black max-w-[756px]" x-text="item.deskripsi"></p>

                            <div>
                                <a
                                    :href="item.cta_target"
                                    @click="if (item.cta_target === '#pemesanan') { $event.preventDefault(); openCheckoutModal(); }"
                                    class="min-h-[48px] lg:min-h-[54px] min-w-[164px] px-[24px] rounded-[100px] bg-[#f85322] hover:bg-[#e14416] text-white type-control inline-flex items-center justify-center transition-colors"
                                    x-text="item.cta_label"
                                ></a>
                            </div>

                            <div class="flex items-center gap-[16px] lg:gap-[24px] pt-1">
                                <div class="flex-1 min-w-0 flex flex-col gap-[4px] lg:gap-[6px]">
                                    <p class="type-card-heading text-black" x-text="item.tokoh_nama"></p>
                                    <p class="type-label-small text-black/80" x-text="item.tokoh_peran"></p>
                                    <p class="text-[14px] lg:text-[16px] leading-[21px] lg:leading-[24px] tracking-[-0.2px] text-black" x-text="item.tokoh_bio"></p>
                                </div>
                                <div class="size-[104px] lg:size-[158px] rounded-[18px] overflow-hidden shrink-0 bg-white/60">
                                    <picture class="w-full h-full block">
                                        <source :srcset="webpSrc(item.foto_pendamping)" type="image/webp">
                                        <img
                                            :src="webpSrc(item.foto_pendamping)"
                                            :alt="item.foto_pendamping_alt"
                                            width="158"
                                            height="158"
                                            loading="lazy"
                                            decoding="async"
                                            class="w-full h-full object-cover"
                                        >
                                    </picture>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <!-- Mobile (<768px) & Reduced-Motion Vertical Stacked 3 Stages -->
        <div x-show="!isDesktopPinned" x-cloak class="flex flex-col gap-6">
            <div class="text-center md:text-left">
                <span class="inline-block px-3.5 py-1 rounded-full bg-[#421b11] text-white text-[13px] font-medium">
                    3 Keunggulan Toko Roti Makmur Sejahtera Abadi
                </span>
            </div>

            <div class="grid grid-cols-1 gap-6">
                <template x-for="item in keunggulanTahap" :key="'stack-' + item.tahap">
                    <article class="rounded-[24px] bg-white/65 border border-[#421b11]/10 p-5 sm:p-6 flex flex-col md:flex-row gap-6 items-start">
                        <div class="w-full md:w-[260px] rounded-[18px] overflow-hidden bg-[#290f0a] shrink-0">
                            <picture class="block w-full">
                                <source :srcset="webpSrc(item.foto_utama)" type="image/webp">
                                <img
                                    :src="webpSrc(item.foto_utama)"
                                    :alt="item.foto_utama_alt"
                                    width="260"
                                    height="200"
                                    loading="lazy"
                                    decoding="async"
                                    class="w-full h-[200px] object-cover object-top"
                                >
                            </picture>
                            <div class="px-4 py-3 text-[#fff3e7]">
                                <span class="text-[12px] font-semibold uppercase tracking-wider text-[#fff47b]" x-text="'Tahap ' + item.kode_tahap"></span>
                                <p class="font-semibold text-[16px] leading-snug mt-0.5" x-text="item.caption_baris.join(' ')"></p>
                            </div>
                        </div>

                        <div class="flex-1 min-w-0 flex flex-col gap-3">
                            <h3 class="text-[26px] sm:text-[32px] leading-tight font-semibold tracking-[-0.8px] text-black" x-text="item.judul"></h3>
                            <p class="type-body-regular text-black" x-text="item.deskripsi"></p>
                            <div class="pt-1 flex items-center gap-4">
                                <picture class="size-[64px] rounded-[12px] overflow-hidden shrink-0 bg-white block">
                                    <source :srcset="webpSrc(item.foto_pendamping)" type="image/webp">
                                    <img
                                        :src="webpSrc(item.foto_pendamping)"
                                        :alt="item.foto_pendamping_alt"
                                        width="64"
                                        height="64"
                                        loading="lazy"
                                        decoding="async"
                                        class="w-full h-full object-cover"
                                    >
                                </picture>
                                <div>
                                    <p class="font-semibold text-[16px] text-black" x-text="item.tokoh_nama"></p>
                                    <p class="text-[14px] text-[#545454]" x-text="item.tokoh_peran"></p>
                                </div>
                            </div>
                            <div class="pt-2">
                                <a
                                    :href="item.cta_target"
                                    @click="if (item.cta_target === '#pemesanan') { $event.preventDefault(); openCheckoutModal(); }"
                                    class="min-h-[44px] px-6 rounded-[100px] bg-[#f85322] hover:bg-[#e14416] text-white type-control inline-flex items-center justify-center transition-colors"
                                    x-text="item.cta_label"
                                ></a>
                            </div>
                        </div>
                    </article>
                </template>
            </div>
        </div>
    </div>
</section>
