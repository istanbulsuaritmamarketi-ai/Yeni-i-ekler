@php
    $merchantEnabled = old('show_in_merchant', isset($product) ? ($product->show_in_merchant ?? true) : true);
    $merchantTitleVal = old('merchant_title', isset($product) ? $product->merchant_title : '');
    $merchantCategoryVal = old('merchant_category', isset($product) ? ($product->merchant_category ?? '680') : '680');
    $merchantLabelVal = old('merchant_custom_label', isset($product) ? $product->merchant_custom_label : '');
    $previewImgUrl = isset($product) ? ($product->image_url ?? url('/images/placeholder-flower.svg?v=2')) : url('/images/placeholder-flower.svg?v=2');
    $previewTitle = trim((string) $merchantTitleVal) !== '' ? $merchantTitleVal : (isset($product) ? $product->name : 'Yeni Çiçek Tasarımı');
    $previewPrice = isset($product) ? number_format((float) $product->effective_price, 2, ',', '.') : '799,00';
@endphp

<div class="bg-blue-50/50 p-6 rounded-3xl border border-blue-200/80 space-y-4 mt-6"
     x-data="{
        showMerchant: {{ $merchantEnabled ? 'true' : 'false' }},
        mTitle: @js($merchantTitleVal),
        mLabel: @js($merchantLabelVal)
     }">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-blue-100 pb-3">
        <div>
            <h3 class="font-black text-sm text-gray-900 flex items-center gap-2">
                <i class="fas fa-shopping-bag text-blue-600"></i> Google Merchant Center (Alışveriş Sekmesi)
            </h3>
            <p class="text-[11px] text-gray-600 mt-0.5">Bu ürünün Google Alışveriş sekmesinde ve Alışveriş/PMax reklamlarında nasıl listeleneceğini yönetin.</p>
        </div>
        <label class="inline-flex items-center gap-2.5 px-4 py-2 rounded-2xl border bg-white cursor-pointer hover:border-blue-400 transition-colors shrink-0">
            <input type="checkbox" name="show_in_merchant" value="1" x-model="showMerchant"
                   class="rounded border-gray-300 text-blue-600 shadow-sm w-4 h-4" {{ $merchantEnabled ? 'checked' : '' }}>
            <span class="text-xs font-black" :class="showMerchant ? 'text-blue-700' : 'text-gray-500'">
                Google Alışveriş'te Yayınla
            </span>
        </label>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">
        <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <label class="block text-gray-700 text-xs font-bold mb-1" for="merchant_title">
                    Google Alışveriş Başlığı (Opsiyonel — maks. 150 karakter)
                </label>
                <input class="border border-gray-300 bg-white rounded-2xl w-full py-2 px-3 text-gray-900 text-xs"
                       id="merchant_title" name="merchant_title" type="text" maxlength="150"
                       x-model="mTitle"
                       value="{{ $merchantTitleVal }}"
                       placeholder="Boş bırakırsanız normal ürün adı kullanılır (Örn: Vazoda 15 Kırmızı Gül Buketi - Aynı Gün Teslimat)">
            </div>
            <div>
                <label class="block text-gray-700 text-xs font-bold mb-1" for="merchant_category">Google Ürün Kategorisi</label>
                <select id="merchant_category" name="merchant_category" class="border border-gray-300 bg-white rounded-2xl w-full py-2 px-3 text-gray-900 text-xs font-bold">
                    <option value="680" {{ $merchantCategoryVal == '680' ? 'selected' : '' }}>680 — Kesme Çiçekler &amp; Buketler (Standart)</option>
                    <option value="721" {{ $merchantCategoryVal == '721' ? 'selected' : '' }}>721 — Saksı Bitkileri &amp; Orkideler</option>
                    <option value="677" {{ $merchantCategoryVal == '677' ? 'selected' : '' }}>677 — Çiçek Aranjmanları &amp; Kutulu Çiçekler</option>
                    <option value="99" {{ $merchantCategoryVal == '99' ? 'selected' : '' }}>99 — Hediyelik Sepet &amp; Çikolata Setleri</option>
                </select>
            </div>
            <div>
                <label class="block text-gray-700 text-xs font-bold mb-1" for="merchant_custom_label">Kampanya Etiketi (custom_label_0)</label>
                <input class="border border-gray-300 bg-white rounded-2xl w-full py-2 px-3 text-gray-900 text-xs"
                       id="merchant_custom_label" name="merchant_custom_label" type="text" maxlength="100"
                       x-model="mLabel"
                       value="{{ $merchantLabelVal }}"
                       placeholder="Örn: Yüksek Marjlı, Çok Satan, Açılış Çelengi">
            </div>
        </div>

        <!-- Canlı Google Alışveriş Önizlemesi -->
        <div class="bg-white rounded-2xl p-3.5 border border-gray-200 shadow-xs space-y-2">
            <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-wider text-gray-400">
                <span><i class="fab fa-google text-blue-500 mr-1"></i> Alışveriş Kartı Önizleme</span>
                <span x-show="showMerchant" class="text-emerald-600">Feed'de Aktif</span>
                <span x-show="!showMerchant" class="text-amber-600" x-cloak>Gizli</span>
            </div>
            <div class="flex items-center gap-3">
                <img src="{{ $previewImgUrl }}" alt="Merchant Preview" class="w-16 h-16 rounded-xl object-contain border border-gray-100 bg-white shrink-0">
                <div class="min-w-0">
                    <div class="text-xs font-bold text-blue-700 line-clamp-2" x-text="mTitle || @js($previewTitle)"></div>
                    <div class="text-sm font-black text-gray-900 mt-0.5">₺{{ $previewPrice }}</div>
                    <div class="text-[10px] text-emerald-700 font-bold">Ücretsiz kargo • TazeBuketler.com</div>
                </div>
            </div>
        </div>
    </div>
</div>
