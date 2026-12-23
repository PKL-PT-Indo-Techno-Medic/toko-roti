<section
    id="promo"
    class="scroll-mt-[76px] bg-white px-5 md:px-10 xl:px-[100px] py-[56px] md:py-[72px] overflow-hidden"
>
    <h2 class="sr-only">Promo Hari Ini</h2>
    <div class="max-w-[1240px] mx-auto grid grid-cols-1 lg:grid-cols-3 gap-[24px] items-stretch">
        <template x-for="promo in promosi" :key="promo.id">
            <article
                data-promo-card
                class="relative rounded-[12px] p-[22px] min-h-[240px] flex items-start justify-between gap-[14px] overflow-hidden transition-transform duration-200 hover:-translate-y-1 will-change-transform"
                :class="promo.variant === 'espresso' ? 'bg-[#421b11] text-[#fff3e7]' : 'bg-[#f2d2b6] text-black'"
            >
                <div class="relative z-10 flex-1 min-w-0 flex flex-col gap-[10px] pr-2">
                    <h3 class="type-card-heading" x-text="promo.judul"></h3>
                    <p class="type-label-small opacity-95" x-text="promo.deskripsi"></p>
                    <div class="pt-2">
                        <button
                            type="button"
                            @click="handlePromoAction(promo)"
                            class="min-h-[44px] inline-flex items-center font-medium text-[16px] leading-[20px] tracking-[-0.25px] underline underline-offset-4 cursor-pointer transition-opacity hover:opacity-80"
                            x-text="promo.cta_label"
                        ></button>
                    </div>
                </div>

                <!-- Visual matching each card variant in Figma -->
                <div data-promo-media class="shrink-0 self-end pointer-events-none will-change-transform">
                    <template x-if="promo.id === 'promo-1'">
                        <picture>
                            <source :srcset="webpSrc(promo.image)" type="image/webp">
                            <img
                                :src="webpSrc(promo.image)"
                                :alt="promo.image_alt"
                                width="118"
                                height="138"
                                loading="lazy"
                                decoding="async"
                                class="w-[118px] h-[138px] object-contain -mb-2 -mr-1"
                            >
                        </picture>
                    </template>
                    <template x-if="promo.id === 'promo-2'">
                        <img
                            :src="promo.image"
                            :alt="promo.image_alt"
                            width="100"
                            height="100"
                            loading="lazy"
                            decoding="async"
                            class="w-[100px] h-[100px] object-contain self-start mb-12"
                        >
                    </template>
                    <template x-if="promo.id === 'promo-3'">
                        <picture>
                            <source :srcset="webpSrc(promo.image)" type="image/webp">
                            <img
                                :src="webpSrc(promo.image)"
                                :alt="promo.image_alt"
                                width="132"
                                height="132"
                                loading="lazy"
                                decoding="async"
                                class="w-[126px] h-[126px] object-contain mix-blend-multiply"
                            >
                        </picture>
                    </template>
                </div>
            </article>
        </template>
    </div>
</section>
