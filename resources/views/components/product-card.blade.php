@props([
    'product',
    'categoryLabel' => null,
])

    @php
        $catName = $categoryLabel ?? ($product->category->name ?? 'Taze Çiçek');
        $revCount = $product->getAttribute('approved_reviews_count');
        $revAvg = $product->getAttribute('approved_reviews_avg');
        $primaryIsLifestyle = (bool) $product->lifestyle_image_url;
        $primaryImgUrl = $product->featured_card_src;
        $primarySrcset = $product->featured_card_srcset;
        $hoverImgUrl = $product->secondary_card_src ?: $product->secondary_image_url;

        $cardSelectedRegion = \App\Models\Region::resolveSelectedFromSession();
        $cardEffectivePrice = (float) ($product->effective_price ?? $product->price ?? 0);
        if ($cardSelectedRegion) {
            $isCardDeliveryFree = $cardSelectedRegion->isFreeForAmount($cardEffectivePrice);
        } else {
            $hasPaidRegionCard = \App\Services\RegionShippingService::hasAnyPaidActiveRegion();
            $maxThresholdCard = \App\Services\RegionShippingService::maxActiveThreshold();
            $isCardDeliveryFree = ! $hasPaidRegionCard || ($maxThresholdCard > 0 && $cardEffectivePrice >= $maxThresholdCard);
        }
    @endphp

<div class="bg-white rounded-2xl overflow-hidden border border-slate-200/75 hover:border-rose-300/80 surface-soft surface-soft-hover flex flex-col group relative h-full">

    <!-- Sağ Üst Favori (Kalp) Butonu (Zero per-card Alpine binding, SVG heart eliminates fa-regular font) -->
    <button type="button"
            data-fav-toggle="{{ $product->id }}"
            onclick="window.tbToggleFav && window.tbToggleFav({{ $product->id }})"
            aria-label="Favorilere ekle"
            class="absolute top-2 right-2 z-10 w-8 h-8 rounded-full bg-white/95 border border-slate-200 hover:border-rose-300 text-slate-600 hover:text-rose-600 flex items-center justify-center shadow-2xs cursor-pointer transition-transform duration-150 active:scale-95">
        <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
    </button>

    <!-- Kare Ürün Görseli (Öne Çıkan Stüdyo Ortam Sıfıra Sıfır + Hover'da Delegasyonla Yüklenen 2. Görsel) -->
    <a href="{{ route('product.show', $product->slug) }}"
       class="relative block w-full aspect-square bg-white overflow-hidden">
        <img src="{{ $primaryImgUrl }}"
             @if($primarySrcset) srcset="{{ $primarySrcset }}" sizes="(max-width: 639px) 44vw, (max-width: 1023px) 30vw, 290px" @endif
             alt="{{ $product->name }}"
             width="320"
             height="320"
             loading="lazy"
             decoding="async"
             @if($hoverImgUrl)
                 data-hover-src="{{ $hoverImgUrl }}"
                 data-hover-alt="{{ $primaryIsLifestyle ? $product->name . ' beyaz arka plan stüdyo kesimi' : $product->name . ' stüdyo çekimi' }}"
                 data-hover-cls="absolute inset-0 w-full h-full block {{ $primaryIsLifestyle ? 'bg-white object-contain p-2' : 'object-cover scale-[1.01]' }} opacity-0 group-hover:opacity-100 transition-opacity duration-300 pointer-events-none"
             @endif
             class="w-full h-full block {{ $primaryIsLifestyle ? 'object-cover scale-[1.01]' : 'object-contain p-2' }} transition-opacity duration-300 {{ $hoverImgUrl ? 'group-hover:opacity-0' : '' }}">
    </a>

    <!-- Kart İçeriği (Yalın DOM: kart başına -4 düğüm = anasayfada ~172 daha az DOM elemanı) -->
    <div class="p-2.5 sm:p-3.5 flex-1 flex flex-col {{ $primaryIsLifestyle ? '' : 'border-t border-slate-100' }}">
        @if(!is_null($revCount) && $revCount > 0)
            <div class="flex items-center justify-between gap-1 mb-0.5">
                <span class="text-[9px] sm:text-[10px] font-bold text-rose-600 uppercase tracking-wider truncate">{{ $catName }}</span>
                <span class="inline-flex items-center gap-0.5 text-[10px] font-bold text-amber-600 shrink-0"><i class="fas fa-star text-[9px]"></i><span class="text-slate-700">{{ number_format((float) ($revAvg ?: 5.0), 1) }}</span></span>
            </div>
        @else
            <span class="block text-[9px] sm:text-[10px] font-bold text-rose-600 uppercase tracking-wider truncate mb-0.5">{{ $catName }}</span>
        @endif

        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900 line-clamp-2 min-h-[2.25rem] sm:min-h-[2.5rem] leading-snug group-hover:text-rose-600 mb-1">
            <a href="{{ route('product.show', $product->slug) }}">{{ $product->name }}</a>
        </h3>

        @if($isCardDeliveryFree)
            <div class="text-[10px] sm:text-[11px] font-bold text-emerald-700 leading-tight mb-2 truncate">{{ ($product->same_day_delivery ?? true) ? 'Ücretsiz Teslimat • Aynı Gün' : 'Ücretsiz Teslimat' }}</div>
        @else
            <div class="text-[10px] sm:text-[11px] font-bold text-slate-600 leading-tight mb-2 truncate">{{ ($product->same_day_delivery ?? true) ? 'Aynı Gün Teslimat' : 'Planlı Çiçek Kuryesi' }}</div>
        @endif

        @if(!$product->in_stock)
            <div class="text-[10px] text-amber-800 font-bold mb-2 flex items-center gap-1"><i class="fas fa-clock text-[9px]"></i>Geçici Tükendi • Alternatiflere Bak</div>
        @endif

        <div class="mt-auto pt-2 border-t border-slate-100 flex items-center justify-between gap-1.5">
            <div class="min-w-0">
                @if($product->campaign_price && $product->campaign_price < $product->price)
                    <div class="text-[10px] text-slate-600 line-through leading-none">₺{{ number_format($product->price, 0, ',', '.') }}</div>
                    <div class="text-sm sm:text-base font-black text-rose-600 leading-tight mt-0.5">₺{{ number_format($product->campaign_price, 0, ',', '.') }}</div>
                @else
                    <div class="text-sm sm:text-base font-black text-slate-900 leading-tight">₺{{ number_format($product->price, 0, ',', '.') }}</div>
                @endif
            </div>

            @if($product->in_stock)
                <button type="button"
                        onclick="window.tbQuickAddToCart && window.tbQuickAddToCart({{ $product->id }}, this)"
                        data-product-name="{{ e($product->name) }}"
                        data-product-price="{{ (float) $product->effective_price }}"
                        class="px-2.5 sm:px-3 py-1.5 sm:py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-full text-[10px] sm:text-xs font-black transition-all inline-flex items-center gap-1 shrink-0 cursor-pointer shadow-2xs active:scale-95 whitespace-nowrap">Sepete Ekle</button>
            @else
                <a href="{{ route('product.show', $product->slug) }}"
                   class="px-2.5 sm:px-3 py-1.5 sm:py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-full text-[10px] sm:text-xs font-black transition-all inline-flex items-center gap-1 shrink-0 whitespace-nowrap">İncele &rsaquo;</a>
            @endif
        </div>
    </div>
</div>
