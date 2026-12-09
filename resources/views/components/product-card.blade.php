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
    @endphp

<div class="bg-white rounded-2xl overflow-hidden border border-slate-200/75 hover:border-rose-300/80 surface-soft surface-soft-hover flex flex-col group relative h-full"
     @if($hoverImgUrl) x-data="{ hoverLoaded: false }" @endif>

    <!-- Sağ Üst Favori (Kalp) Butonu (Composited transform only - zero color transition repaint) -->
    <button type="button"
            @click.prevent="$store.favorites.toggle({{ $product->id }})"
            :aria-label="$store.favorites.has({{ $product->id }}) ? 'Favorilerden çıkar' : 'Favorilere ekle'"
            class="absolute top-2 right-2 z-10 w-8 h-8 rounded-full bg-white/95 border border-slate-200 hover:border-rose-300 flex items-center justify-center shadow-2xs cursor-pointer transition-transform duration-150 active:scale-95"
            :class="$store.favorites.has({{ $product->id }}) ? 'text-rose-600 border-rose-200' : 'text-slate-600 hover:text-rose-600'">
        <i :class="$store.favorites.has({{ $product->id }}) ? 'fas fa-heart' : 'far fa-heart'" class="text-xs sm:text-sm"></i>
    </button>

    <!-- Kare Ürün Görseli (Öne Çıkan Stüdyo Ortam Sıfıra Sıfır + Hover'da Yüklenen Beyaz Kesim) -->
    <a href="{{ route('product.show', $product->slug) }}"
       @if($hoverImgUrl) @mouseenter.once="hoverLoaded = true" @touchstart.passive.once="hoverLoaded = true" @endif
       class="relative block w-full aspect-square bg-white overflow-hidden">
        <img src="{{ $primaryImgUrl }}"
             @if($primarySrcset) srcset="{{ $primarySrcset }}" sizes="(max-width: 639px) 44vw, (max-width: 1023px) 30vw, 290px" @endif
             alt="{{ $product->name }}"
             width="320"
             height="320"
             loading="lazy"
             decoding="async"
             class="w-full h-full block {{ $primaryIsLifestyle ? 'object-cover scale-[1.01]' : 'object-contain p-2' }} transition-opacity duration-300 {{ $hoverImgUrl ? 'group-hover:opacity-0' : '' }}">
        @if($hoverImgUrl)
            <template x-if="hoverLoaded">
                <img src="{{ $hoverImgUrl }}"
                     alt="{{ $primaryIsLifestyle ? $product->name . ' beyaz arka plan stüdyo kesimi' : $product->name . ' stüdyo çekimi' }}"
                     width="320"
                     height="320"
                     decoding="async"
                     class="absolute inset-0 w-full h-full block {{ $primaryIsLifestyle ? 'bg-white object-contain p-2' : 'object-cover scale-[1.01]' }} opacity-0 group-hover:opacity-100 transition-opacity duration-300 pointer-events-none">
            </template>
        @endif
    </a>

    <!-- Kart İçeriği -->
    <div class="p-2.5 sm:p-3.5 flex-1 flex flex-col justify-between {{ $primaryIsLifestyle ? '' : 'border-t border-slate-100' }}">
        <div>
            <div class="flex items-center justify-between gap-1 mb-0.5">
                <span class="text-[9px] sm:text-[10px] font-bold text-rose-600 uppercase tracking-wider truncate">
                    {{ $catName }}
                </span>
                @if(!is_null($revCount) && $revCount > 0)
                    <span class="inline-flex items-center gap-0.5 text-[10px] font-bold text-amber-600 shrink-0">
                        <i class="fas fa-star text-[9px]"></i>
                        <span class="text-slate-700">{{ number_format((float) ($revAvg ?: 5.0), 1) }}</span>
                    </span>
                @endif
            </div>

            <h3 class="text-xs sm:text-sm font-extrabold text-slate-900 line-clamp-2 min-h-[2.25rem] sm:min-h-[2.5rem] leading-snug group-hover:text-rose-600">
                <a href="{{ route('product.show', $product->slug) }}">{{ $product->name }}</a>
            </h3>

            @if(!$product->in_stock)
                <div class="text-[10px] text-amber-800 font-bold mt-1 flex items-center gap-1">
                    <i class="fas fa-clock text-[9px]"></i>
                    <span>Geçici Tükendi • Alternatiflere Bak</span>
                </div>
            @endif
        </div>

        <div class="mt-2.5 pt-2.5 border-t border-slate-100 flex items-center justify-between gap-2">
            <div class="min-w-0">
                @if($product->campaign_price && $product->campaign_price < $product->price)
                    <div class="text-[10px] text-slate-600 line-through leading-none">₺{{ number_format($product->price, 0, ',', '.') }}</div>
                    <div class="text-sm sm:text-base font-black text-rose-600 leading-tight mt-0.5">₺{{ number_format($product->campaign_price, 0, ',', '.') }}</div>
                @else
                    <div class="text-sm sm:text-base font-black text-slate-900 leading-tight">₺{{ number_format($product->price, 0, ',', '.') }}</div>
                @endif
            </div>

            <a href="{{ route('product.show', $product->slug) }}"
               class="px-3 sm:px-3.5 py-1.5 sm:py-2 bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white rounded-full text-[11px] sm:text-xs font-black transition-all flex items-center gap-1 shrink-0 border border-rose-200/70 hover:border-rose-600">
                <span>Gönder</span>
                <i class="fas fa-chevron-right text-[9px]"></i>
            </a>
        </div>
    </div>
</div>
