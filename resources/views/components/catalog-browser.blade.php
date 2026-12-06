@props([
    'products',
    'categories',
    'actionUrl',
    'lockedCategory' => null,
])

@php
    use App\Services\CatalogFilterService;

    $designTypes = CatalogFilterService::DESIGN_TYPES;
    $occasions = CatalogFilterService::OCCASIONS;
    $colors = CatalogFilterService::COLORS;
    $budgetPresets = CatalogFilterService::BUDGET_PRESETS;
    $sortOptions = CatalogFilterService::SORT_OPTIONS;

    $selectedCategories = (array) request('categories', []);
    if (request('category')) {
        $selectedCategories[] = request('category');
    }
    $selectedDesignTypes = (array) request('design_types', []);
    $selectedOccasions = (array) request('occasions', []);
    $selectedColors = (array) request('colors', []);
    $sameDayActive = request()->boolean('same_day');

    $hasActiveFilters = request()->filled('search')
        || !empty($selectedCategories)
        || !empty($selectedDesignTypes)
        || !empty($selectedOccasions)
        || !empty($selectedColors)
        || request()->filled('min_price')
        || request()->filled('max_price')
        || $sameDayActive
        || request()->filled('badge');

    $savedDistrict = session('flower_delivery.recipient_district');
@endphp

<div x-data="{
        openFilter: null,
        mobileFilterOpen: false,
        desktopCols: Number(localStorage.getItem('tb_grid_desktop') || 5),
        mobileCols: Number(localStorage.getItem('tb_grid_mobile') || 2),
        setDesktopCols(n) {
            this.desktopCols = n;
            try { localStorage.setItem('tb_grid_desktop', String(n)); } catch (e) {}
        },
        setMobileCols(n) {
            this.mobileCols = n;
            try { localStorage.setItem('tb_grid_mobile', String(n)); } catch (e) {}
        },
        get gridClasses() {
            const mClass = this.mobileCols === 1 ? 'grid-cols-1' : 'grid-cols-2';
            const dMap = {
                2: 'lg:grid-cols-2',
                3: 'lg:grid-cols-3',
                4: 'lg:grid-cols-4',
                5: 'lg:grid-cols-5',
            };
            return mClass + ' sm:grid-cols-3 ' + (dMap[this.desktopCols] || 'lg:grid-cols-5');
        }
     }"
     @click.away="openFilter = null"
     class="space-y-5">

    <!-- TESLİMAT BÖLGESİ KUTUSU & 3 GÜVEN ROZETİ (İstanbul Çiçekleri / Çiçeksepeti Stili) -->
    <div class="bg-white border border-slate-200/75 rounded-2xl p-3.5 sm:p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4 surface-soft">
        <button type="button" @click="$dispatch('open-location-modal')"
                class="flex items-center justify-between sm:justify-start gap-3 px-4 py-2.5 rounded-2xl border transition text-left cursor-pointer"
                :class="$store.location.label ? 'border-emerald-200 bg-emerald-50/70 hover:bg-emerald-50' : 'border-slate-200 bg-slate-50/70 hover:border-rose-300'">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-full bg-white text-rose-600 border border-slate-200/80 flex items-center justify-center shrink-0 shadow-2xs">
                    <i class="fas fa-map-marker-alt text-sm"></i>
                </div>
                <div class="min-w-0">
                    <div class="text-[10px] font-bold uppercase text-slate-500">Teslimat Yeri</div>
                    <div class="text-xs sm:text-sm font-black text-slate-900 truncate max-w-[260px] sm:max-w-sm"
                         x-text="$store.location.label || 'Gönderim Yeri Seçin (Mahalle, AVM, Okul, Hastane...)'">
                        {{ $savedDistrict ?: 'Gönderim Yeri Seçin (Mahalle, AVM, Okul, Hastane...)' }}
                    </div>
                </div>
            </div>
            <span class="px-3 py-1 text-[11px] font-black text-rose-600 bg-white border border-rose-200 rounded-full shrink-0"
                  x-text="$store.location.label ? 'Düzenle' : 'Seç'">
                {{ $savedDistrict ? 'Düzenle' : 'Seç' }}
            </span>
        </button>

        <div class="grid grid-cols-3 gap-2 sm:gap-5 text-[11px] font-bold text-slate-600 border-t lg:border-t-0 pt-2.5 lg:pt-0 border-slate-100">
            <div class="flex items-center gap-1.5">
                <i class="fas fa-truck-fast text-emerald-600"></i>
                <span class="truncate">Hızlı &amp; Güvenli Teslimat</span>
            </div>
            <div class="flex items-center gap-1.5">
                <i class="fas fa-seedling text-emerald-600"></i>
                <span class="truncate">Üstün Tazelik Standardı</span>
            </div>
            <div class="flex items-center gap-1.5">
                <i class="fas fa-camera text-rose-600"></i>
                <span class="truncate">Fotoğraflı Onay</span>
            </div>
        </div>
    </div>

    <!-- FİLTRE VE SIRALAMA ÇUBUĞU (MASAÜSTÜ + MOBİL) -->
    <form action="{{ $actionUrl }}" method="GET" id="catalog-filter-form" class="bg-white border border-slate-200/75 rounded-2xl p-3 sm:p-4 surface-soft space-y-3">
        @if(request()->filled('search'))<input type="hidden" name="search" value="{{ request('search') }}">@endif
        @if(request()->filled('badge'))<input type="hidden" name="badge" value="{{ request('badge') }}">@endif

        <!-- Masaüstü Yatay Filtre Satırı -->
        <div class="hidden md:flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 relative">

                <!-- Müstakil Aynı Gün Teslimat Hızlı Toggle Hapı -->
                <label class="px-3.5 py-2 text-xs font-black border rounded-full flex items-center gap-1.5 cursor-pointer transition select-none {{ $sameDayActive ? 'border-emerald-700 bg-emerald-700 text-white shadow-xs' : 'border-emerald-200 bg-emerald-50/70 text-emerald-800 hover:bg-emerald-100' }}">
                    <input type="checkbox" name="same_day" value="1" onchange="this.form.submit()" class="hidden" {{ $sameDayActive ? 'checked' : '' }}>
                    <i class="fas fa-bolt text-[11px] {{ $sameDayActive ? 'text-amber-300' : 'text-emerald-600' }}"></i>
                    <span>Aynı Gün Teslimat</span>
                </label>

                @if(!$lockedCategory)
                    <!-- Çiçek Çeşitleri / Kategoriler -->
                    <div class="relative">
                        <button type="button" @click="openFilter = (openFilter === 'cat' ? null : 'cat')"
                                class="px-3.5 py-2 text-xs font-bold border rounded-full flex items-center gap-2 cursor-pointer transition"
                                :class="openFilter === 'cat' || {{ !empty($selectedCategories) ? 'true' : 'false' }} ? 'border-rose-500 bg-rose-50 text-rose-700' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'">
                            <span>Çiçek Çeşitleri</span>
                            <i class="fas fa-chevron-down text-[10px]"></i>
                        </button>
                        <div x-show="openFilter === 'cat'" x-cloak class="absolute left-0 top-full mt-2 w-60 bg-white border border-slate-200/80 rounded-2xl shadow-2xl p-3.5 z-40 space-y-2.5">
                            <div class="max-h-56 overflow-y-auto space-y-1.5">
                                @foreach($categories as $cat)
                                    <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer hover:text-rose-600">
                                        <input type="checkbox" name="categories[]" value="{{ $cat->slug }}"
                                               {{ in_array($cat->slug, $selectedCategories) ? 'checked' : '' }}
                                               class="rounded-sm text-rose-600">
                                        <span>{{ $cat->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <button type="submit" class="w-full py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-black rounded-xl cursor-pointer transition">Uygula</button>
                        </div>
                    </div>
                @endif

                <!-- Tasarım Tipi -->
                <div class="relative">
                    <button type="button" @click="openFilter = (openFilter === 'design' ? null : 'design')"
                            class="px-3.5 py-2 text-xs font-bold border rounded-full flex items-center gap-2 cursor-pointer transition"
                            :class="openFilter === 'design' || {{ !empty($selectedDesignTypes) ? 'true' : 'false' }} ? 'border-rose-500 bg-rose-50 text-rose-700' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'">
                        <span>Tasarım Tipi</span>
                        <i class="fas fa-chevron-down text-[10px]"></i>
                    </button>
                    <div x-show="openFilter === 'design'" x-cloak class="absolute left-0 top-full mt-2 w-56 bg-white border border-slate-200/80 rounded-2xl shadow-2xl p-3.5 z-40 space-y-2.5">
                        @foreach($designTypes as $key => $cfg)
                            <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                                <input type="checkbox" name="design_types[]" value="{{ $key }}"
                                       {{ in_array($key, $selectedDesignTypes) ? 'checked' : '' }}
                                       class="rounded-sm text-rose-600">
                                <span>{{ $cfg['label'] }}</span>
                            </label>
                        @endforeach
                        <button type="submit" class="w-full py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-black rounded-xl cursor-pointer transition">Uygula</button>
                    </div>
                </div>

                <!-- Fiyat Aralığı -->
                <div class="relative">
                    <button type="button" @click="openFilter = (openFilter === 'price' ? null : 'price')"
                            class="px-3.5 py-2 text-xs font-bold border rounded-full flex items-center gap-2 cursor-pointer transition"
                            :class="openFilter === 'price' || {{ request()->filled('min_price') || request()->filled('max_price') ? 'true' : 'false' }} ? 'border-rose-500 bg-rose-50 text-rose-700' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'">
                        <span>Fiyat</span>
                        <i class="fas fa-chevron-down text-[10px]"></i>
                    </button>
                    <div x-show="openFilter === 'price'" x-cloak class="absolute left-0 top-full mt-2 w-64 bg-white border border-slate-200/80 rounded-2xl shadow-2xl p-3.5 z-40 space-y-2.5">
                        <div class="text-[10px] font-black uppercase tracking-wider text-slate-400">Hızlı Bütçe Seçimi</div>
                        <div class="grid grid-cols-2 gap-1.5">
                            @foreach($budgetPresets as $bp)
                                @php
                                    $isPresetActive = request()->filled('min_price')
                                        && (string) request('min_price') === (string) $bp['min']
                                        && (string) request('max_price', '') === (string) ($bp['max'] ?? '');
                                @endphp
                                <button type="button"
                                        @click="const f = $el.closest('form'); f.querySelector('[name=min_price]').value = '{{ $bp['min'] }}'; f.querySelector('[name=max_price]').value = '{{ $bp['max'] ?? '' }}'; f.submit();"
                                        class="px-2 py-1.5 rounded-full text-[11px] font-bold border text-center transition cursor-pointer {{ $isPresetActive ? 'border-rose-600 bg-rose-600 text-white' : 'border-slate-200 bg-slate-50 text-slate-700 hover:border-rose-300 hover:text-rose-700' }}">
                                    {{ $bp['label'] }}
                                </button>
                            @endforeach
                        </div>
                        <div class="grid grid-cols-2 gap-2 pt-1 border-t border-slate-100">
                            <input type="number" name="min_price" value="{{ request('min_price') }}" placeholder="En az ₺"
                                   class="px-2.5 py-1.5 text-xs border border-slate-200 rounded-xl w-full">
                            <input type="number" name="max_price" value="{{ request('max_price') }}" placeholder="En fazla ₺"
                                   class="px-2.5 py-1.5 text-xs border border-slate-200 rounded-xl w-full">
                        </div>
                        <button type="submit" class="w-full py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-black rounded-xl cursor-pointer transition">Uygula</button>
                    </div>
                </div>

                <!-- Gönderim Amacı -->
                <div class="relative">
                    <button type="button" @click="openFilter = (openFilter === 'occasion' ? null : 'occasion')"
                            class="px-3.5 py-2 text-xs font-bold border rounded-full flex items-center gap-2 cursor-pointer transition"
                            :class="openFilter === 'occasion' || {{ !empty($selectedOccasions) ? 'true' : 'false' }} ? 'border-rose-500 bg-rose-50 text-rose-700' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'">
                        <span>Gönderim Amacı</span>
                        <i class="fas fa-chevron-down text-[10px]"></i>
                    </button>
                    <div x-show="openFilter === 'occasion'" x-cloak class="absolute left-0 top-full mt-2 w-56 bg-white border border-slate-200/80 rounded-2xl shadow-2xl p-3.5 z-40 space-y-2.5">
                        @foreach($occasions as $key => $cfg)
                            <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                                <input type="checkbox" name="occasions[]" value="{{ $key }}"
                                       {{ in_array($key, $selectedOccasions) ? 'checked' : '' }}
                                       class="rounded-sm text-rose-600">
                                <span>{{ $cfg['label'] }}</span>
                            </label>
                        @endforeach
                        <button type="submit" class="w-full py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-black rounded-xl cursor-pointer transition">Uygula</button>
                    </div>
                </div>

                <!-- Renk -->
                <div class="relative">
                    <button type="button" @click="openFilter = (openFilter === 'color' ? null : 'color')"
                            class="px-3.5 py-2 text-xs font-bold border rounded-full flex items-center gap-2 cursor-pointer transition"
                            :class="openFilter === 'color' || {{ !empty($selectedColors) ? 'true' : 'false' }} ? 'border-rose-500 bg-rose-50 text-rose-700' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'">
                        <span>Renk</span>
                        <i class="fas fa-chevron-down text-[10px]"></i>
                    </button>
                    <div x-show="openFilter === 'color'" x-cloak class="absolute left-0 top-full mt-2 w-56 bg-white border border-slate-200/80 rounded-2xl shadow-2xl p-3.5 z-40 space-y-2.5">
                        @foreach($colors as $key => $cfg)
                            <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                                <input type="checkbox" name="colors[]" value="{{ $key }}"
                                       {{ in_array($key, $selectedColors) ? 'checked' : '' }}
                                       class="rounded-sm text-rose-600">
                                <span class="w-3.5 h-3.5 rounded-full border border-slate-300 inline-block shrink-0" style="background-color: {{ $cfg['swatch'] }};"></span>
                                <span>{{ $cfg['label'] }}</span>
                            </label>
                        @endforeach
                        <button type="submit" class="w-full py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-black rounded-xl cursor-pointer transition">Uygula</button>
                    </div>
                </div>

                @if($hasActiveFilters)
                    <a href="{{ $actionUrl }}" class="px-2.5 py-2 text-xs font-bold text-rose-600 hover:underline">
                        Temizle
                    </a>
                @endif
            </div>

            <!-- Sağ Taraf: Sırala + 2/3/4/5 Sütun Seçici -->
            <div class="flex items-center gap-3">
                <div class="flex items-center gap-1.5">
                    <span class="text-xs font-bold text-slate-500">Sırala:</span>
                    <select name="sort" onchange="this.form.submit()"
                            class="bg-white border border-slate-200 rounded-full pl-3.5 pr-8 py-1.5 text-xs font-bold text-slate-800 focus:border-rose-500 focus:outline-none cursor-pointer">
                        @foreach($sortOptions as $sKey => $sLabel)
                            <option value="{{ $sKey }}" {{ request('sort', 'popular') === $sKey ? 'selected' : '' }}>
                                {{ $sLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- 2 / 3 / 4 / 5 Sütun Seçici (Desktop) -->
                <div class="hidden lg:flex items-center border border-slate-300 rounded-sm overflow-hidden bg-white">
                    @foreach([2, 3, 4, 5] as $colCount)
                        <button type="button" @click="setDesktopCols({{ $colCount }})"
                                title="{{ $colCount }} Sütun"
                                class="px-2.5 py-1.5 text-[11px] font-black transition cursor-pointer"
                                :class="desktopCols === {{ $colCount }} ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'">
                            {{ $colCount }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Mobil Kontrol Çubuğu -->
        <div class="flex md:hidden items-center justify-between gap-2">
            <button type="button" @click="mobileFilterOpen = true"
                    class="flex-1 py-2 px-3 border border-slate-300 rounded-sm bg-white text-xs font-black text-slate-800 flex items-center justify-center gap-1.5">
                <i class="fas fa-sliders-h text-rose-600"></i>
                <span>Filtrele</span>
            </button>

            <select name="sort" onchange="this.form.submit()"
                    class="flex-1 py-2 px-2.5 border border-slate-300 rounded-sm bg-white text-xs font-bold text-slate-800">
                @foreach($sortOptions as $sKey => $sLabel)
                    <option value="{{ $sKey }}" {{ request('sort', 'popular') === $sKey ? 'selected' : '' }}>
                        {{ $sLabel }}
                    </option>
                @endforeach
            </select>

            <div class="flex items-center border border-slate-300 rounded-sm overflow-hidden bg-white shrink-0">
                <button type="button" @click="setMobileCols(2)" class="px-2.5 py-2 text-[11px] font-black"
                        :class="mobileCols === 2 ? 'bg-slate-900 text-white' : 'text-slate-600'">2</button>
                <button type="button" @click="setMobileCols(1)" class="px-2.5 py-2 text-[11px] font-black"
                        :class="mobileCols === 1 ? 'bg-slate-900 text-white' : 'text-slate-600'">1</button>
            </div>
        </div>
    </form>

    <!-- ÜRÜN LİSTESİ -->
    @if($products->isEmpty())
        <div class="bg-white rounded-md p-12 text-center border border-slate-200 max-w-md mx-auto">
            <div class="w-16 h-16 rounded-full bg-rose-50 text-rose-500 flex items-center justify-center text-3xl mx-auto mb-3">
                <i class="fas fa-search"></i>
            </div>
            <h2 class="text-base font-black text-slate-900">Aradığınız Kriterde Çiçek Bulunamadı</h2>
            <p class="text-xs text-slate-500 mt-1 mb-4">Seçtiğiniz filtreleri gevşeterek tüm tasarımlara göz atabilirsiniz.</p>
            <a href="{{ $actionUrl }}" class="px-5 py-2.5 bg-rose-600 text-white text-xs font-black rounded-sm inline-block">
                Filtreleri Temizle
            </a>
        </div>
    @else
        <h2 class="sr-only">{{ $lockedCategory ? $lockedCategory->name . ' Modelleri' : 'Çiçek ve Buket Modelleri' }}</h2>
        <div class="grid gap-3 sm:gap-4" :class="gridClasses">
            @foreach($products as $prod)
                <x-product-card :product="$prod" :category-label="$lockedCategory?->name" />
            @endforeach
        </div>

        <div class="pt-4">
            {{ $products->links() }}
        </div>
    @endif

    <!-- MOBİL FİLTRE ÇEKMECESİ -->
    <div x-show="mobileFilterOpen" x-cloak class="fixed inset-0 z-50 md:hidden flex justify-end">
        <div @click="mobileFilterOpen = false" class="fixed inset-0 bg-slate-900/60"></div>
        <div class="relative w-[88%] max-w-sm bg-white h-full overflow-y-auto z-10 flex flex-col justify-between">
            <form action="{{ $actionUrl }}" method="GET" class="flex-1 flex flex-col justify-between">
                @if(request()->filled('search'))<input type="hidden" name="search" value="{{ request('search') }}">@endif
                @if(request()->filled('sort'))<input type="hidden" name="sort" value="{{ request('sort') }}">@endif

                <div class="p-4 space-y-5">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <span class="text-sm font-black text-slate-900">Filtrele</span>
                        <button type="button" @click="mobileFilterOpen = false" class="p-1 text-slate-500"><i class="fas fa-times text-lg"></i></button>
                    </div>

                    <label class="flex items-center justify-between p-3 rounded-sm border {{ $sameDayActive ? 'border-emerald-600 bg-emerald-50 text-emerald-900' : 'border-slate-200 bg-slate-50 text-slate-800' }} cursor-pointer">
                        <span class="text-xs font-black flex items-center gap-2">
                            <i class="fas fa-bolt text-emerald-600"></i> Sadece Aynı Gün Teslimat
                        </span>
                        <input type="checkbox" name="same_day" value="1" {{ $sameDayActive ? 'checked' : '' }} class="rounded-sm text-emerald-600">
                    </label>

                    @if(!$lockedCategory)
                        <div>
                            <div class="text-xs font-black uppercase text-slate-500 mb-2">Çiçek Çeşitleri</div>
                            <div class="space-y-1.5">
                                @foreach($categories as $cat)
                                    <label class="flex items-center gap-2 text-xs font-bold text-slate-700">
                                        <input type="checkbox" name="categories[]" value="{{ $cat->slug }}" {{ in_array($cat->slug, $selectedCategories) ? 'checked' : '' }} class="rounded-sm text-rose-600">
                                        <span>{{ $cat->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div>
                        <div class="text-xs font-black uppercase text-slate-500 mb-2">Fiyat Aralığı (₺)</div>
                        <div class="grid grid-cols-2 gap-1.5 mb-2">
                            @foreach($budgetPresets as $bp)
                                <button type="button"
                                        @click="const f = $el.closest('form'); f.querySelector('[name=min_price]').value = '{{ $bp['min'] }}'; f.querySelector('[name=max_price]').value = '{{ $bp['max'] ?? '' }}';"
                                        class="px-2 py-1.5 rounded-sm text-[11px] font-bold border border-slate-200 bg-slate-50 hover:border-rose-400 text-slate-700 text-center">
                                    {{ $bp['label'] }}
                                </button>
                            @endforeach
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="number" name="min_price" value="{{ request('min_price') }}" placeholder="En az" class="px-3 py-2 text-xs border border-slate-300 rounded-sm">
                            <input type="number" name="max_price" value="{{ request('max_price') }}" placeholder="En fazla" class="px-3 py-2 text-xs border border-slate-300 rounded-sm">
                        </div>
                    </div>

                    <div>
                        <div class="text-xs font-black uppercase text-slate-500 mb-2">Tasarım Tipi</div>
                        <div class="space-y-1.5">
                            @foreach($designTypes as $key => $cfg)
                                <label class="flex items-center gap-2 text-xs font-bold text-slate-700">
                                    <input type="checkbox" name="design_types[]" value="{{ $key }}" {{ in_array($key, $selectedDesignTypes) ? 'checked' : '' }} class="rounded-sm text-rose-600">
                                    <span>{{ $cfg['label'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <div class="text-xs font-black uppercase text-slate-500 mb-2">Gönderim Amacı</div>
                        <div class="space-y-1.5">
                            @foreach($occasions as $key => $cfg)
                                <label class="flex items-center gap-2 text-xs font-bold text-slate-700">
                                    <input type="checkbox" name="occasions[]" value="{{ $key }}" {{ in_array($key, $selectedOccasions) ? 'checked' : '' }} class="rounded-sm text-rose-600">
                                    <span>{{ $cfg['label'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <div class="text-xs font-black uppercase text-slate-500 mb-2">Renk</div>
                        <div class="grid grid-cols-2 gap-1.5">
                            @foreach($colors as $key => $cfg)
                                <label class="flex items-center gap-2 text-xs font-bold text-slate-700">
                                    <input type="checkbox" name="colors[]" value="{{ $key }}" {{ in_array($key, $selectedColors) ? 'checked' : '' }} class="rounded-sm text-rose-600">
                                    <span>{{ $cfg['label'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="p-4 border-t border-slate-200 bg-slate-50 flex gap-2 sticky bottom-0">
                    <a href="{{ $actionUrl }}" class="flex-1 py-2.5 text-center border border-slate-300 bg-white text-slate-700 text-xs font-bold rounded-sm">Temizle</a>
                    <button type="submit" class="flex-1 py-2.5 bg-rose-600 text-white text-xs font-black rounded-sm">Uygula</button>
                </div>
            </form>
        </div>
    </div>

</div>
