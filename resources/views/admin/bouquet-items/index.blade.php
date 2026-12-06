<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-2.5 min-w-0">
            <span class="w-8 h-8 rounded-xl bg-emerald-700 text-white flex items-center justify-center text-xs shadow-xs shrink-0">
                <i class="fas fa-seedling"></i>
            </span>
            <h2 class="font-black text-base sm:text-lg text-slate-900 leading-tight truncate">
                Buket Malzemeleri &amp; Mezat
            </h2>
        </div>
    </x-slot>

    @php
        $initialTab = in_array(request('tab'), ['stems', 'sizes', 'packages', 'ribbons'], true) ? request('tab') : 'stems';

        $sections = [
            'stems' => [
                'tabLabel' => 'Çiçekler & Dal Fiyatı',
                'title' => 'Tekli Dal Çiçekler (Müşteri Bunları Seçer)',
                'emptyText' => 'Kayıtlı çiçek çeşidi bulunamadı.',
                'priceSuffix' => '₺/dal',
                'togglePrefix' => 'stem',
                'toggleUrlBase' => url('admin/buket-malzemeleri/cicekler'),
                'destroyRoute' => 'admin.bouquet-items.stems.destroy',
                'items' => $stems,
                'modalFn' => 'openStemModal',
            ],
            'sizes' => [
                'tabLabel' => 'Buket Boyutları',
                'title' => 'Buket Boyut & Dolgunluk Seçenekleri',
                'emptyText' => 'Kayıtlı buket boyutu bulunamadı.',
                'priceSuffix' => '₺',
                'togglePrefix' => 'size',
                'toggleUrlBase' => url('admin/buket-malzemeleri/boyutlar'),
                'destroyRoute' => 'admin.bouquet-items.sizes.destroy',
                'items' => $sizes,
                'modalFn' => 'openSizeModal',
            ],
            'packages' => [
                'tabLabel' => 'Ambalaj Kağıtları',
                'title' => 'Ambalaj / Kağıt Seçenekleri',
                'emptyText' => 'Kayıtlı ambalaj kağıdı bulunamadı.',
                'priceSuffix' => '₺',
                'togglePrefix' => 'pkg',
                'toggleUrlBase' => url('admin/buket-malzemeleri/ambalajlar'),
                'destroyRoute' => 'admin.bouquet-items.packages.destroy',
                'items' => $packages,
                'modalFn' => 'openPackageModal',
            ],
            'ribbons' => [
                'tabLabel' => 'Kurdeleler',
                'title' => 'Süsleme Kurdeleleri',
                'emptyText' => 'Kayıtlı kurdele bulunamadı.',
                'priceSuffix' => '₺',
                'togglePrefix' => 'rib',
                'toggleUrlBase' => url('admin/buket-malzemeleri/kurdeleler'),
                'destroyRoute' => 'admin.bouquet-items.ribbons.destroy',
                'items' => $ribbons,
                'modalFn' => 'openRibbonModal',
            ],
        ];
    @endphp

    <div class="space-y-5"
         x-data="bouquetAdminManager(@js($initialTab))"
         @bouquet-open-create.window="openCreateForActiveTab()">
        <div class="max-w-7xl mx-auto space-y-5">

            @if($errors->any())
                <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-2xl text-xs font-bold space-y-1">
                    @foreach($errors->all() as $error)
                        <div>• {{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <!-- DESTE TARZI SAYFA ÜST ŞERİDİ -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <p class="text-xs text-slate-600">
                    Müşterilerin "Kendi Buketini Oluştur" sayfasında seçebileceği dal çiçekler, boyutlar, ambalaj kağıtları ve kurdele fiyatlarını buradan yönetebilirsiniz.
                </p>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a href="{{ route('admin.settings.index') }}"
                       class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5 transition">
                        <i class="fas fa-arrow-left text-[10px]"></i>
                        <span>Ayarlara Dön</span>
                    </a>
                    <a href="{{ route('custom-bouquet.index') }}" target="_blank"
                       class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5 transition">
                        <i class="fas fa-external-link-alt text-[10px]"></i>
                        <span>Canlı Atölyeyi Gör</span>
                    </a>
                    <button type="button"
                            @click="openCreateForActiveTab()"
                            class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-black shadow-xs inline-flex items-center gap-2 transition cursor-pointer">
                        <i class="fas fa-plus"></i>
                        <span>Yeni Malzeme Ekle</span>
                    </button>
                </div>
            </div>

            <!-- DESTE TARZI ÜST BAR: MİNİMUM DAL ŞARTI & SİHİRBAZ DURUMU -->
            <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4 shadow-2xs">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0 border border-emerald-100">
                        <i class="fas fa-sliders-h"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-black text-slate-900">Buket Tasarımı Minimum Dal Şartı &amp; Sihirbaz Durumu</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Müşteri kendi buketini oluştururken sepette en az bu kadar çiçek dalı bulundurmalıdır.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.bouquet-items.settings.save') }}" class="flex flex-wrap items-center gap-3">
                    @csrf
                    <input type="hidden" name="redirect_tab" :value="tab">

                    <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
                        <input type="hidden" name="custom_bouquet_enabled" value="0">
                        <input type="checkbox" name="custom_bouquet_enabled" value="1" {{ $isEnabled ? 'checked' : '' }}
                               class="rounded text-emerald-700 focus:ring-emerald-600 w-4 h-4">
                        <span class="text-xs font-bold text-slate-800">Sihirbaz Aktif</span>
                    </label>

                    <div class="flex items-center gap-1.5">
                        <span class="text-xs font-bold text-slate-500">Min. Dal:</span>
                        <input type="number"
                               name="custom_bouquet_min_stems"
                               value="{{ $minStems }}"
                               min="1"
                               max="101"
                               required
                               class="w-20 h-9 px-2.5 rounded-xl border border-slate-300 text-xs font-black text-center text-slate-900 focus:ring-emerald-600 focus:border-emerald-600">
                    </div>

                    <button type="submit"
                            class="h-9 px-4 rounded-xl bg-slate-900 hover:bg-emerald-800 text-white text-xs font-black transition cursor-pointer shadow-2xs">
                        Kaydet
                    </button>
                </form>
            </div>

            <!-- DESTE TARZI SEKMELER -->
            <div class="inline-flex flex-wrap gap-1 bg-slate-100 p-1 rounded-2xl border border-slate-200">
                @foreach($sections as $key => $section)
                    <button type="button"
                            @click="tab = '{{ $key }}'"
                            :class="tab === '{{ $key }}' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                            class="px-3.5 py-2 rounded-xl text-xs font-bold transition cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap">
                        <span>{{ $section['tabLabel'] }}</span>
                        <span class="px-1.5 py-0.5 rounded-md text-[10px] font-black"
                              :class="tab === '{{ $key }}' ? 'bg-emerald-50 text-emerald-800' : 'bg-white/80 text-slate-600'">
                            {{ $section['items']->count() }}
                        </span>
                    </button>
                @endforeach
            </div>

            <!-- DESTE TARZI SATIR BAZLI LİSTE KONTEYNERLERİ -->
            @foreach($sections as $key => $section)
                <div x-show="tab === '{{ $key }}'" x-cloak class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs">
                    <div class="px-5 py-3.5 bg-slate-50/70 border-b border-slate-200 flex items-center justify-between gap-3">
                        <span class="text-xs font-black text-slate-700 uppercase tracking-wider">{{ $section['title'] }}</span>
                        <button type="button"
                                @click="{{ $section['modalFn'] }}()"
                                class="px-3 py-1.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-black inline-flex items-center gap-1.5 transition cursor-pointer">
                            <i class="fas fa-plus text-[10px]"></i>
                            <span>Bu Sekmeye Ekle</span>
                        </button>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @forelse($section['items'] as $item)
                            @php
                                $subtitle = $key === 'stems' ? ($item->meaning ?: 'Taze Dal Çiçek') : ($item->description ?: '');
                                $hasSwatch = in_array($key, ['stems', 'packages', 'ribbons'], true) && !empty($item->color_hex);
                            @endphp
                            <div class="p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4 hover:bg-slate-50/60 transition">
                                <div class="flex items-center gap-3.5 min-w-0 flex-1">
                                    <!-- 56x56 Önizleme -->
                                    @if($key === 'stems')
                                        <div class="w-14 h-14 rounded-xl bg-white overflow-hidden border border-slate-200 shrink-0 flex items-center justify-center p-1">
                                            <img src="{{ $item->image_url }}" alt="{{ $item->name }}" class="w-full h-full object-contain">
                                        </div>
                                    @elseif($key === 'sizes')
                                        <div class="w-14 h-14 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-100 shrink-0 flex items-center justify-center text-lg">
                                            @if(str_contains($item->icon ?? '', 'fa-'))
                                                <i class="{{ $item->icon }}"></i>
                                            @else
                                                <span>{{ $item->icon ?: '💐' }}</span>
                                            @endif
                                        </div>
                                    @else
                                        <div class="w-14 h-14 rounded-xl overflow-hidden border border-slate-200 shrink-0 flex items-center justify-center"
                                             style="background-color: {{ $item->color_hex ?: '#f8fafc' }};">
                                            @if($item->image_path && $item->image_url)
                                                <img src="{{ $item->image_url }}" alt="{{ $item->name }}" class="w-full h-full object-cover">
                                            @else
                                                <i class="fas {{ $key === 'packages' ? 'fa-box-open' : 'fa-ribbon' }} {{ in_array(strtolower((string)$item->color_hex), ['#ffffff', '#fff', '#f8fafc']) ? 'text-slate-400' : 'text-white/90' }} text-base"></i>
                                            @endif
                                        </div>
                                    @endif

                                    @if($hasSwatch)
                                        <span class="w-5 h-5 rounded-full border border-slate-300 shrink-0 shadow-2xs"
                                              style="background-color: {{ $item->color_hex }};"
                                              title="{{ $item->color_hex }}"></span>
                                    @endif

                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h4 class="text-sm font-black text-slate-900 leading-snug">{{ $item->name }}</h4>
                                            @if($key === 'sizes' && !empty($item->badge))
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-50 text-emerald-800 border border-emerald-200">
                                                    {{ $item->badge }}
                                                </span>
                                            @endif
                                            <span id="{{ $section['togglePrefix'] }}-badge-{{ $item->id }}"
                                                  class="px-2 py-0.5 rounded-full text-[10px] font-black {{ $item->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-red-50 text-red-700 border border-red-200' }}">
                                                {{ $item->is_active ? 'Aktif' : 'Pasif (Stok Dışı)' }}
                                            </span>
                                        </div>
                                        @if($subtitle)
                                            <p class="text-xs text-slate-500 mt-0.5 line-clamp-1">{{ $subtitle }}</p>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex items-center gap-1.5 shrink-0 flex-wrap sm:flex-nowrap">
                                    <!-- Satır İçi Hızlı Fiyat Güncelleme -->
                                    <form method="POST" action="{{ route('admin.bouquet-items.quick-price', ['type' => $key, 'id' => $item->id]) }}"
                                          class="flex items-center gap-1.5">
                                        @csrf
                                        @method('PATCH')
                                        <div class="relative w-24">
                                            <input type="number"
                                                   step="0.50"
                                                   min="0"
                                                   name="price"
                                                   value="{{ (float) $item->price }}"
                                                   required
                                                   class="w-full h-9 pl-2 pr-10 rounded-xl border border-slate-300 text-xs font-black font-mono text-slate-900 text-right focus:border-emerald-600 focus:ring-emerald-600">
                                            <span class="absolute right-2 top-2.5 text-[10px] font-bold text-slate-400 pointer-events-none">{{ $section['priceSuffix'] }}</span>
                                        </div>
                                        <button type="submit"
                                                class="h-9 px-2.5 rounded-xl bg-slate-50 hover:bg-emerald-50 border border-slate-200 hover:border-emerald-200 text-xs font-black text-emerald-800 transition cursor-pointer">
                                            Kaydet
                                        </button>
                                    </form>

                                    <!-- Düzenle Modalı -->
                                    <button type="button"
                                            @click="{{ $section['modalFn'] }}(@js($item))"
                                            class="h-9 px-2.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-xs font-bold text-slate-700 transition inline-flex items-center gap-1 cursor-pointer">
                                        <i class="fas fa-pen text-[10px] text-slate-400"></i>
                                        <span>Düzenle</span>
                                    </button>

                                    <!-- Aktif / Pasif Toggle -->
                                    <button type="button"
                                            id="{{ $section['togglePrefix'] }}-btn-{{ $item->id }}"
                                            onclick="toggleBouquetItem('{{ $section['togglePrefix'] }}', '{{ $section['toggleUrlBase'] }}', {{ $item->id }})"
                                            class="h-9 px-2.5 rounded-xl text-xs font-black transition cursor-pointer {{ $item->is_active ? 'bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200' }}">
                                        <span id="{{ $section['togglePrefix'] }}-text-{{ $item->id }}">{{ $item->is_active ? 'Pasif Yap' : 'Aktif Yap' }}</span>
                                    </button>

                                    <!-- Sil -->
                                    <form method="POST" action="{{ route($section['destroyRoute'], $item) }}"
                                          onsubmit="return confirm('Bu malzemeyi silmek istediğinize emin misiniz?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                title="Sil"
                                                class="w-9 h-9 rounded-xl bg-white hover:bg-red-50 text-red-600 border border-slate-200 hover:border-red-200 transition flex items-center justify-center cursor-pointer">
                                            <i class="fas fa-trash-alt text-xs"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <div class="p-10 text-center space-y-3">
                                <p class="text-xs font-bold text-slate-500">{{ $section['emptyText'] }}</p>
                                <button type="button" @click="{{ $section['modalFn'] }}()"
                                        class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-black inline-flex items-center gap-1.5">
                                    <i class="fas fa-plus text-[10px]"></i>
                                    <span>İlk Kaydı Ekle</span>
                                </button>
                            </div>
                        @endforelse
                    </div>
                </div>
            @endforeach

        </div>

        <!-- ============================================================== -->
        <!-- MODAL 1: TEKLİ ÇİÇEK EKLE / DÜZENLE -->
        <!-- ============================================================== -->
        <div x-show="stemModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div @click.outside="stemModal = false" class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 space-y-5">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="font-black text-base text-slate-900 flex items-center gap-2">
                        <i class="fas fa-spa text-emerald-700"></i>
                        <span x-text="editingStem ? 'Çiçeği Düzenle' : 'Yeni Tekli Çiçek Ekle'"></span>
                    </h3>
                    <button type="button" @click="stemModal = false" class="w-8 h-8 rounded-xl bg-slate-100 text-slate-500 hover:text-slate-800 flex items-center justify-center cursor-pointer">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form :action="editingStem ? '{{ url('admin/buket-malzemeleri/cicekler') }}/' + editingStem.id : '{{ route('admin.bouquet-items.stems.store') }}'"
                      method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <template x-if="editingStem"><input type="hidden" name="_method" value="PUT"></template>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="col-span-2">
                            <label class="block text-xs font-black text-slate-700 mb-1">Çiçek Adı *</label>
                            <input type="text" name="name" x-model="stemForm.name" required placeholder="Örn: Ekvador Kırmızı Gül"
                                   class="w-full py-2.5 px-3.5 rounded-xl border border-slate-300 text-xs font-bold focus:ring-emerald-600 focus:border-emerald-600">
                        </div>

                        <div>
                            <label class="block text-xs font-black text-slate-700 mb-1">Dal Birim Fiyatı (₺) *</label>
                            <input type="number" step="0.50" min="0" name="price" x-model="stemForm.price" required placeholder="55"
                                   class="w-full py-2.5 px-3.5 rounded-xl border border-slate-300 text-xs font-black focus:ring-emerald-600 focus:border-emerald-600">
                        </div>

                        <div>
                            <label class="block text-xs font-black text-slate-700 mb-1">Renk Kodu (Hex)</label>
                            <input type="text" name="color_hex" x-model="stemForm.color_hex" placeholder="#e11d48"
                                   class="w-full py-2.5 px-3.5 rounded-xl border border-slate-300 text-xs font-mono font-bold focus:ring-emerald-600 focus:border-emerald-600">
                        </div>

                        <div>
                            <label class="block text-xs font-black text-slate-700 mb-1">Simge / Emoji</label>
                            <input type="text" name="icon" x-model="stemForm.icon" placeholder="🌹"
                                   class="w-full py-2.5 px-3.5 rounded-xl border border-slate-300 text-xs font-bold text-center focus:ring-emerald-600 focus:border-emerald-600">
                        </div>

                        <div>
                            <label class="block text-xs font-black text-slate-700 mb-1">Sıralama</label>
                            <input type="number" name="sort_order" x-model="stemForm.sort_order"
                                   class="w-full py-2.5 px-3.5 rounded-xl border border-slate-300 text-xs font-bold text-center focus:ring-emerald-600 focus:border-emerald-600">
                        </div>

                        <div class="col-span-2">
                            <label class="block text-xs font-black text-slate-700 mb-1">Anlamı / Kısa Açıklaması</label>
                            <input type="text" name="meaning" x-model="stemForm.meaning" placeholder="Örn: Tutkulu aşk, asalet ve zarafet"
                                   class="w-full py-2.5 px-3.5 rounded-xl border border-slate-300 text-xs font-medium focus:ring-emerald-600 focus:border-emerald-600">
                        </div>

                        <div class="col-span-2">
                            <label class="block text-xs font-black text-slate-700 mb-1">Çiçek Görseli (800 × 800 px Kare Önerilir)</label>
                            <input type="file" name="image" accept="image/*"
                                   class="block w-full text-xs text-slate-600 border border-slate-300 rounded-xl p-2 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-black file:bg-emerald-50 file:text-emerald-800">
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                        <button type="button" @click="stemModal = false" class="py-2.5 px-4 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 cursor-pointer">Vazgeç</button>
                        <button type="submit" class="py-2.5 px-5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-black text-xs shadow-xs cursor-pointer">
                            <span x-text="editingStem ? 'Güncelle' : 'Çiçeği Kaydet'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- MODAL 2: BUKET BOYUTU EKLE / DÜZENLE -->
        <!-- ============================================================== -->
        <div x-show="sizeModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div @click.outside="sizeModal = false" class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 space-y-5">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="font-black text-base text-slate-900 flex items-center gap-2">
                        <i class="fas fa-layer-group text-emerald-700"></i>
                        <span x-text="editingSize ? 'Buket Boyutunu Düzenle' : 'Yeni Buket Boyutu Ekle'"></span>
                    </h3>
                    <button type="button" @click="sizeModal = false" class="w-8 h-8 rounded-xl bg-slate-100 text-slate-500 hover:text-slate-800 flex items-center justify-center cursor-pointer">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form :action="editingSize ? '{{ url('admin/buket-malzemeleri/boyutlar') }}/' + editingSize.id : '{{ route('admin.bouquet-items.sizes.store') }}'"
                      method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <template x-if="editingSize"><input type="hidden" name="_method" value="PUT"></template>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="col-span-2">
                            <label class="block text-xs font-black text-slate-700 mb-1">Boyut Adı *</label>
                            <input type="text" name="name" x-model="sizeForm.name" required placeholder="Örn: Dolgun Boy (Deluxe)"
                                   class="w-full py-2.5 px-3.5 rounded-xl border border-slate-300 text-xs font-bold focus:ring-emerald-600 focus:border-emerald-600">
                        </div>

                        <div>
                            <label class="block text-xs font-black text-slate-700 mb-1">Ek Ücret (₺) *</label>
                            <input type="number" step="0.50" min="0" name="price" x-model="sizeForm.price" required
                                   class="w-full py-2.5 px-3.5 rounded-xl border border-slate-300 text-xs font-black focus:ring-emerald-600 focus:border-emerald-600">
                        </div>

                        <div>
                            <label class="block text-xs font-black text-slate-700 mb-1">Rozet / Etiket</label>
                            <input type="text" name="badge" x-model="sizeForm.badge" placeholder="En Popüler"
                                   class="w-full py-2.5 px-3.5 rounded-xl border border-slate-300 text-xs font-bold focus:ring-emerald-600 focus:border-emerald-600">
                        </div>

                        <div>
                            <label class="block text-xs font-black text-slate-700 mb-1">İkon</label>
                            <input type="text" name="icon" x-model="sizeForm.icon" placeholder="fas fa-layer-group"
                                   class="w-full py-2.5 px-3.5 rounded-xl border border-slate-300 text-xs font-bold text-center focus:ring-emerald-600 focus:border-emerald-600">
                        </div>

                        <div>
                            <label class="block text-xs font-black text-slate-700 mb-1">Sıralama</label>
                            <input type="number" name="sort_order" x-model="sizeForm.sort_order"
                                   class="w-full py-2.5 px-3.5 rounded-xl border border-slate-300 text-xs font-bold text-center focus:ring-emerald-600 focus:border-emerald-600">
                        </div>

                        <div class="col-span-2">
                            <label class="block text-xs font-black text-slate-700 mb-1">Açıklama</label>
                            <input type="text" name="description" x-model="sizeForm.description" placeholder="Örn: Ekstra dolgun yeşillik ve geniş katmanlı sarım"
                                   class="w-full py-2.5 px-3.5 rounded-xl border border-slate-300 text-xs font-medium focus:ring-emerald-600 focus:border-emerald-600">
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                        <button type="button" @click="sizeModal = false" class="py-2.5 px-4 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 cursor-pointer">Vazgeç</button>
                        <button type="submit" class="py-2.5 px-5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-black text-xs shadow-xs cursor-pointer">
                            <span x-text="editingSize ? 'Güncelle' : 'Boyutu Kaydet'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- MODAL 3: AMBALAJ KAĞIDI EKLE / DÜZENLE -->
        <!-- ============================================================== -->
        <div x-show="packageModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div @click.outside="packageModal = false" class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 space-y-5">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="font-black text-base text-slate-900 flex items-center gap-2">
                        <i class="fas fa-box-open text-emerald-700"></i>
                        <span x-text="editingPackage ? 'Ambalajı Düzenle' : 'Yeni Ambalaj Kağıdı Ekle'"></span>
                    </h3>
                    <button type="button" @click="packageModal = false" class="w-8 h-8 rounded-xl bg-slate-100 text-slate-500 hover:text-slate-800 flex items-center justify-center cursor-pointer">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form :action="editingPackage ? '{{ url('admin/buket-malzemeleri/ambalajlar') }}/' + editingPackage.id : '{{ route('admin.bouquet-items.packages.store') }}'"
                      method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <template x-if="editingPackage"><input type="hidden" name="_method" value="PUT"></template>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="col-span-2">
                            <label class="block text-xs font-black text-slate-700 mb-1">Ambalaj Adı *</label>
                            <input type="text" name="name" x-model="packageForm.name" required placeholder="Örn: Mat Lüks Siyah Kağıt"
                                   class="w-full py-2.5 px-3.5 rounded-xl border border-slate-300 text-xs font-bold focus:ring-emerald-600 focus:border-emerald-600">
                        </div>

                        <div>
                            <label class="block text-xs font-black text-slate-700 mb-1">Ek Fiyat (₺)</label>
                            <input type="number" step="0.50" min="0" name="price" x-model="packageForm.price"
                                   class="w-full py-2.5 px-3.5 rounded-xl border border-slate-300 text-xs font-black focus:ring-emerald-600 focus:border-emerald-600">
                        </div>

                        <div>
                            <label class="block text-xs font-black text-slate-700 mb-1">Renk Kodu (Hex)</label>
                            <input type="text" name="color_hex" x-model="packageForm.color_hex" placeholder="#fbcfe8"
                                   class="w-full py-2.5 px-3.5 rounded-xl border border-slate-300 text-xs font-mono font-bold focus:ring-emerald-600 focus:border-emerald-600">
                        </div>

                        <div class="col-span-2">
                            <label class="block text-xs font-black text-slate-700 mb-1">Kısa Açıklaması</label>
                            <input type="text" name="description" x-model="packageForm.description" placeholder="Örn: Yumuşak romantik pastel tonlar"
                                   class="w-full py-2.5 px-3.5 rounded-xl border border-slate-300 text-xs font-medium focus:ring-emerald-600 focus:border-emerald-600">
                        </div>

                        <div class="col-span-2">
                            <label class="block text-xs font-black text-slate-700 mb-1">Ambalaj Fotoğrafı (Opsiyonel)</label>
                            <input type="file" name="image" accept="image/*"
                                   class="block w-full text-xs text-slate-600 border border-slate-300 rounded-xl p-2 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-black file:bg-emerald-50 file:text-emerald-800">
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                        <button type="button" @click="packageModal = false" class="py-2.5 px-4 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 cursor-pointer">Vazgeç</button>
                        <button type="submit" class="py-2.5 px-5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-black text-xs shadow-xs cursor-pointer">
                            <span x-text="editingPackage ? 'Güncelle' : 'Ambalajı Kaydet'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- MODAL 4: KURDELE EKLE / DÜZENLE -->
        <!-- ============================================================== -->
        <div x-show="ribbonModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div @click.outside="ribbonModal = false" class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 space-y-5">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="font-black text-base text-slate-900 flex items-center gap-2">
                        <i class="fas fa-ribbon text-emerald-700"></i>
                        <span x-text="editingRibbon ? 'Kurdeleyi Düzenle' : 'Yeni Kurdele Ekle'"></span>
                    </h3>
                    <button type="button" @click="ribbonModal = false" class="w-8 h-8 rounded-xl bg-slate-100 text-slate-500 hover:text-slate-800 flex items-center justify-center cursor-pointer">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form :action="editingRibbon ? '{{ url('admin/buket-malzemeleri/kurdeleler') }}/' + editingRibbon.id : '{{ route('admin.bouquet-items.ribbons.store') }}'"
                      method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <template x-if="editingRibbon"><input type="hidden" name="_method" value="PUT"></template>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="col-span-2">
                            <label class="block text-xs font-black text-slate-700 mb-1">Kurdele Adı *</label>
                            <input type="text" name="name" x-model="ribbonForm.name" required placeholder="Örn: Bordo Saten Kurdele"
                                   class="w-full py-2.5 px-3.5 rounded-xl border border-slate-300 text-xs font-bold focus:ring-emerald-600 focus:border-emerald-600">
                        </div>

                        <div>
                            <label class="block text-xs font-black text-slate-700 mb-1">Ek Fiyat (₺)</label>
                            <input type="number" step="0.50" min="0" name="price" x-model="ribbonForm.price"
                                   class="w-full py-2.5 px-3.5 rounded-xl border border-slate-300 text-xs font-black focus:ring-emerald-600 focus:border-emerald-600">
                        </div>

                        <div>
                            <label class="block text-xs font-black text-slate-700 mb-1">Renk Kodu (Hex)</label>
                            <input type="text" name="color_hex" x-model="ribbonForm.color_hex" placeholder="#e11d48"
                                   class="w-full py-2.5 px-3.5 rounded-xl border border-slate-300 text-xs font-mono font-bold focus:ring-emerald-600 focus:border-emerald-600">
                        </div>

                        <div class="col-span-2">
                            <label class="block text-xs font-black text-slate-700 mb-1">Kurdele Fotoğrafı (Opsiyonel)</label>
                            <input type="file" name="image" accept="image/*"
                                   class="block w-full text-xs text-slate-600 border border-slate-300 rounded-xl p-2 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-black file:bg-emerald-50 file:text-emerald-800">
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                        <button type="button" @click="ribbonModal = false" class="py-2.5 px-4 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 cursor-pointer">Vazgeç</button>
                        <button type="submit" class="py-2.5 px-5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-black text-xs shadow-xs cursor-pointer">
                            <span x-text="editingRibbon ? 'Güncelle' : 'Kurdeleyi Kaydet'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    <script>
        function bouquetAdminManager(initialTab) {
            return {
                tab: initialTab || 'stems',
                stemModal: false,
                sizeModal: false,
                packageModal: false,
                ribbonModal: false,
                editingStem: null,
                editingSize: null,
                editingPackage: null,
                editingRibbon: null,
                stemForm: { name: '', price: '55', meaning: '', icon: '🌸', color_hex: '#e11d48', sort_order: 0 },
                sizeForm: { name: '', price: '0', badge: '', description: '', icon: 'fas fa-layer-group', sort_order: 0 },
                packageForm: { name: '', price: '0', description: '', color_hex: '#fbcfe8', sort_order: 0 },
                ribbonForm: { name: '', price: '0', color_hex: '#e11d48', sort_order: 0 },

                openCreateForActiveTab() {
                    if (this.tab === 'sizes') return this.openSizeModal();
                    if (this.tab === 'packages') return this.openPackageModal();
                    if (this.tab === 'ribbons') return this.openRibbonModal();
                    return this.openStemModal();
                },

                openStemModal(item = null) {
                    this.editingStem = item;
                    this.stemForm = item
                        ? { name: item.name || '', price: item.price ?? '0', meaning: item.meaning || '', icon: item.icon || '🌸', color_hex: item.color_hex || '#e11d48', sort_order: item.sort_order ?? 0 }
                        : { name: '', price: '55', meaning: '', icon: '🌸', color_hex: '#e11d48', sort_order: 0 };
                    this.stemModal = true;
                },

                openSizeModal(item = null) {
                    this.editingSize = item;
                    this.sizeForm = item
                        ? { name: item.name || '', price: item.price ?? '0', badge: item.badge || '', description: item.description || '', icon: item.icon || 'fas fa-layer-group', sort_order: item.sort_order ?? 0 }
                        : { name: '', price: '0', badge: '', description: '', icon: 'fas fa-layer-group', sort_order: 0 };
                    this.sizeModal = true;
                },

                openPackageModal(item = null) {
                    this.editingPackage = item;
                    this.packageForm = item
                        ? { name: item.name || '', price: item.price ?? '0', description: item.description || '', color_hex: item.color_hex || '#fbcfe8', sort_order: item.sort_order ?? 0 }
                        : { name: '', price: '0', description: '', color_hex: '#fbcfe8', sort_order: 0 };
                    this.packageModal = true;
                },

                openRibbonModal(item = null) {
                    this.editingRibbon = item;
                    this.ribbonForm = item
                        ? { name: item.name || '', price: item.price ?? '0', color_hex: item.color_hex || '#e11d48', sort_order: item.sort_order ?? 0 }
                        : { name: '', price: '0', color_hex: '#e11d48', sort_order: 0 };
                    this.ribbonModal = true;
                }
            };
        }

        function toggleBouquetItem(prefix, urlBase, id) {
            fetch(urlBase + '/' + id + '/toggle', {
                method: 'PATCH',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (!data.success) return;

                const btn = document.getElementById(prefix + '-btn-' + id);
                const txt = document.getElementById(prefix + '-text-' + id);
                const badge = document.getElementById(prefix + '-badge-' + id);

                if (data.is_active) {
                    if (btn) btn.className = 'h-9 px-3 rounded-xl text-xs font-black transition cursor-pointer bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200';
                    if (txt) txt.innerText = 'Pasif Yap';
                    if (badge) {
                        badge.className = 'px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-50 text-emerald-700 border border-emerald-200';
                        badge.innerText = 'Aktif';
                    }
                } else {
                    if (btn) btn.className = 'h-9 px-3 rounded-xl text-xs font-black transition cursor-pointer bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200';
                    if (txt) txt.innerText = 'Aktif Yap';
                    if (badge) {
                        badge.className = 'px-2 py-0.5 rounded-full text-[10px] font-black bg-red-50 text-red-700 border border-red-200';
                        badge.innerText = 'Pasif (Stok Dışı)';
                    }
                }
            });
        }
    </script>
</x-app-layout>
