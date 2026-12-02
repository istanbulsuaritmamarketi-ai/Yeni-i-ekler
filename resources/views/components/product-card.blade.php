@props([
    'product',
    'categoryLabel' => null,
])

@php
    $catName = $categoryLabel ?? ($product->category->name ?? 'Taze Çiçek');
    $revCount = $product->getAttribute('approved_reviews_count');
    $revAvg = $product->getAttribute('approved_reviews_avg');
@endphp

<div class="bg-white rounded-2xl overflow-hidden border border-slate-200/75 hover:border-rose-300/80 surface-soft surface-soft-hover flex flex-col group relative h-full">

    <!-- Sol Üst Rozetler -->
    <div class="absolute top-2.5 left-2.5 z-10 flex flex-col gap-1 items-start pointer-events-none">
        @if($product->custom_badge)
            <span class="bg-rose-600 text-white text-[9px] sm:text-[10px] font-black px-2.5 py-0.5 rounded-full shadow-xs uppercase tracking-wide">
                {{ $product->custom_badge }}
            </span>
        @endif
        @if($product->discount_percent)
            <span class="bg-emerald-700 text-white text-[9px] sm:text-[10px] font-black px-2.5 py-0.5 rounded-full shadow-xs">
                -%{{ $product->discount_percent }} İndirim
            </span>
        @endif
    </div>

    <!-- Sağ Üst Favori (Kalp) Butonu -->
    <button type="button"
            @click.prevent="$store.favorites.toggle({{ $product->id }})"
            :aria-label="$store.favorites.has({{ $product->id }}) ? 'Favorilerden çıkar' : 'Favorilere ekle'"
            class="absolute top-2 right-2 z-10 w-8 h-8 rounded-full bg-white/95 border border-slate-200 hover:border-rose-300 flex items-center justify-center transition shadow-2xs cursor-pointer"
            :class="$store.favorites.has({{ $product->id }}) ? 'text-rose-600 border-rose-200' : 'text-slate-400 hover:text-rose-600'">
        <i :class="$store.favorites.has({{ $product->id }}) ? 'fas fa-heart' : 'far fa-heart'" class="text-xs sm:text-sm"></i>
    </button>

    <!-- Kare Ürün Görseli (1:1 Stüdyo) -->
    <a href="{{ route('product.show', $product->slug) }}" class="relative aspect-square bg-white p-2 overflow-hidden block">
        <img src="{{ $product->image_url }}"
             alt="{{ $product->name }}"
             loading="lazy"
             decoding="async"
             class="w-full h-full object-contain group-hover:scale-105 transition-transform duration-300">
    </a>

    <!-- Kart İçeriği -->
    <div class="p-2.5 sm:p-3.5 flex-1 flex flex-col justify-between border-t border-slate-100">
        <div>
            <div class="flex items-center justify-between gap-1 mb-0.5">
                <span class="text-[9px] sm:text-[10px] font-bold text-rose-600 uppercase tracking-wider truncate">
                    {{ $catName }}
                </span>
                @if(!is_null($revCount) && $revCount > 0)
                    <span class="inline-flex items-center gap-0.5 text-[10px] font-bold text-amber-500 shrink-0">
                        <i class="fas fa-star text-[9px]"></i>
                        <span class="text-slate-700">{{ number_format((float) ($revAvg ?: 5.0), 1) }}</span>
                    </span>
                @endif
            </div>

            <h3 class="text-xs sm:text-sm font-extrabold text-slate-900 line-clamp-2 min-h-[2.25rem] sm:min-h-[2.5rem] leading-snug group-hover:text-rose-600 transition-colors">
                <a href="{{ route('product.show', $product->slug) }}">{{ $product->name }}</a>
            </h3>

            @if(!$product->in_stock)
                <div class="text-[10px] text-amber-700 font-bold mt-1 flex items-center gap-1">
                    <i class="fas fa-clock text-[9px]"></i>
                    <span>Geçici Tükendi • Alternatiflere Bak</span>
                </div>
            @elseif($product->same_day_delivery ?? true)
                <div class="text-[10px] text-emerald-700 font-bold mt-1 flex items-center gap-1">
                    <i class="fas fa-bolt text-[9px]"></i>
                    <span>Aynı Gün Ücretsiz Teslimat</span>
                </div>
            @else
                <div class="text-[10px] text-slate-600 font-bold mt-1 flex items-center gap-1">
                    <i class="fas fa-calendar-check text-[9px]"></i>
                    <span>Randevulu Ücretsiz Teslimat</span>
                </div>
            @endif
        </div>

        <div class="mt-2.5 pt-2.5 border-t border-slate-100 flex items-center justify-between gap-2">
            <div class="min-w-0">
                @if($product->campaign_price && $product->campaign_price < $product->price)
                    <div class="text-[10px] text-slate-400 line-through leading-none">₺{{ number_format($product->price, 0, ',', '.') }}</div>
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
