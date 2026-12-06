@php
    $catTitle = (mb_strlen($category->name) > 22 ? $category->name . ' Fiyatları' : $category->name . ' Modelleri') . ' — TazeBuketler.com';
    $rawCatDesc = trim(preg_replace('/\s+/', ' ', strip_tags((string) $category->description)));
    $catDesc = mb_strlen($rawCatDesc) >= 120
        ? Str::limit($rawCatDesc, 158, '')
        : Str::limit($category->name . ' kategorisindeki en taze butik buketler, gül aranjmanları ve özel tasarım çiçekler. Aynı gün teslimat ve fotoğraflı onayla sipariş verin.', 158, '');
@endphp
<x-frontend-layout
    :title="$catTitle"
    :description="$catDesc">

    <div class="bg-slate-50 min-h-screen py-6 sm:py-10">
        <div class="max-w-[1720px] mx-auto px-3 sm:px-6 lg:px-8 xl:px-12 space-y-6">

            <!-- Breadcrumb & Sade Kategori Başlığı -->
            <div class="pb-4 border-b border-slate-200">
                <nav class="flex items-center gap-2 text-[11px] font-bold text-slate-400 mb-1.5">
                    <a href="{{ route('home') }}" class="hover:text-rose-600">TazeBuketler</a>
                    <i class="fas fa-chevron-right text-[8px]"></i>
                    <a href="{{ route('categories.index') }}" class="hover:text-rose-600">Kategoriler</a>
                    <i class="fas fa-chevron-right text-[8px]"></i>
                    <span class="text-slate-700">{{ $category->name }}</span>
                </nav>
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
                    <div>
                        <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                            {{ $category->name }} Fiyatları &amp; Çeşitleri
                        </h1>
                        @if($category->description)
                            <p class="text-xs sm:text-sm text-slate-500 mt-1 max-w-3xl">{{ $category->description }}</p>
                        @endif
                    </div>
                    <span class="text-xs font-black text-slate-600 shrink-0">{{ $products->total() }} Tasarım Listeleniyor</span>
                </div>
            </div>

            <x-catalog-browser
                :products="$products"
                :categories="$categories"
                :locked-category="$category"
                :action-url="route('category.show', $category->slug)" />

            <!-- DİĞER KATEGORİLER -->
            @if(isset($otherCategories) && $otherCategories->isNotEmpty())
                <div class="bg-white border border-slate-200 rounded-md p-5 shadow-2xs">
                    <h2 class="text-sm sm:text-base font-black text-slate-900 mb-4">Diğer Çiçek Kategorilerini Keşfedin</h2>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        @foreach($otherCategories as $oc)
                            <a href="{{ route('category.show', $oc->slug) }}"
                               class="flex items-center gap-3 p-3 border border-slate-200 hover:border-rose-400 rounded-sm transition group bg-slate-50/50 hover:bg-white">
                                <img src="{{ $oc->image_url }}" alt="{{ $oc->name }}" width="44" height="44" loading="lazy" decoding="async" class="w-11 h-11 object-contain bg-white rounded-sm border border-slate-100 shrink-0">
                                <span class="text-xs font-extrabold text-slate-800 group-hover:text-rose-600 line-clamp-2">{{ $oc->name }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- KATEGORİ ALIM & BAKIM REHBERİ (SEO) -->
            <div class="bg-white border border-slate-200 rounded-md p-5 sm:p-7 shadow-2xs space-y-4 text-xs sm:text-sm text-slate-600 leading-relaxed">
                <h2 class="text-base sm:text-lg font-black text-slate-900">{{ $category->name }} Seçimi ve Bakım İpuçları</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="p-4 bg-slate-50 border border-slate-200 rounded-sm">
                        <h3 class="text-xs font-black text-slate-900 mb-1.5">1. Aynı Gün Taze Teslimat</h3>
                        <p class="text-xs text-slate-600">Tüm {{ mb_strtolower($category->name) }} siparişleriniz seçtiğiniz tarih ve saat aralığında İstanbul geneline özel çiçek kuryesiyle ulaştırılır.</p>
                    </div>
                    <div class="p-4 bg-slate-50 border border-slate-200 rounded-sm">
                        <h3 class="text-xs font-black text-slate-900 mb-1.5">2. Gönderim Öncesi Fotoğraf Onayı</h3>
                        <p class="text-xs text-slate-600">Hazırlanan buket veya aranjmanınızın gerçek fotoğrafı yola çıkmadan önce onayınıza sunulur ve Sipariş Takip ekranında görüntülenir.</p>
                    </div>
                    <div class="p-4 bg-slate-50 border border-slate-200 rounded-sm">
                        <h3 class="text-xs font-black text-slate-900 mb-1.5">3. Uzun Ömürlü Çiçek Bakımı</h3>
                        <p class="text-xs text-slate-600">Çiçeklerinizi doğrudan yakıcı güneş ve kalorifer ısısından uzak, aydınlık ortamda tutarak su tazeliğini 2 günde bir yenileyin.</p>
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-frontend-layout>
