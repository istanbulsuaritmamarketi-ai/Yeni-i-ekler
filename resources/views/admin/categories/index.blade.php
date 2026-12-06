<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap justify-between items-center gap-3">
            <div>
                <h2 class="font-black text-2xl text-gray-800 leading-tight flex items-center gap-2">
                    <i class="fas fa-tags text-theme-primary"></i> Kategori Yönetimi &amp; Vitrin Bağlantıları
                </h2>
                <p class="text-xs text-gray-500 mt-1">Kategorileriniz sırasıyla üst menü ("Tümü"), resimli şerit ve kategori sayfalarında otomatik yayınlanır</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('categories.index') }}" target="_blank" class="bg-white border border-gray-300 hover:border-theme-primary text-gray-700 font-bold py-2.5 px-4 rounded-2xl text-xs flex items-center gap-1.5 shadow-2xs transition">
                    <i class="fas fa-external-link-alt text-[11px]"></i> Mağazada Gör
                </a>
                <a href="{{ route('admin.categories.create') }}" class="bg-theme-primary hover:bg-theme-primary-hover text-white font-black py-2.5 px-5 rounded-2xl text-xs flex items-center gap-2 shadow-xs transition-all">
                    <i class="fas fa-plus"></i> Yeni Kategori Ekle
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-5">

            <div class="bg-emerald-50/70 border border-emerald-200/80 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-emerald-950">
                <div class="flex items-start gap-2.5">
                    <i class="fas fa-link text-emerald-700 text-base mt-0.5 shrink-0"></i>
                    <div>
                        <strong class="block font-black">Canlı Vitrin Senkronizasyonu Aktif</strong>
                        <span class="text-emerald-800/90">Buradaki her kategorinin görseli, sırası, <strong>Üst Menü</strong> / <strong>Resimli Şerit</strong> anahtarları ve isteğe bağlı <strong>Otomatik Eşleştirme Kelimeleri</strong> doğrudan mağaza üst çubuğunu ve ana sayfa resimli kutularını yönetir.</span>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-3xl p-6 sm:p-8 border border-gray-200/80 shadow-sm">
                
                @if(session('success'))
                    <div class="mb-6 bg-emerald-50 border-l-4 border-emerald-500 p-4 text-emerald-800 rounded-r-2xl shadow-sm text-sm font-bold flex items-center gap-2">
                        <i class="fas fa-check-circle text-emerald-600 text-lg"></i>
                        {{ session('success') }}
                    </div>
                @endif

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100">
                        <thead>
                            <tr class="text-left text-[11px] font-black text-gray-400 uppercase tracking-wider">
                                <th class="py-3 px-3">Görsel</th>
                                <th class="py-3 px-3">Kategori Adı &amp; Etiket</th>
                                <th class="py-3 px-3">Bağlı Ürün</th>
                                <th class="py-3 px-3">Vitrin Bağlantıları</th>
                                <th class="py-3 px-3">Durum</th>
                                <th class="py-3 px-3">Sıra</th>
                                <th class="py-3 px-3 text-right">İşlemler</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($categories as $category)
                                <tr class="hover:bg-gray-50/50 transition-colors">
                                    <td class="py-3 px-3">
                                        <div class="w-12 h-12 rounded-xl bg-white border border-gray-200 flex items-center justify-center overflow-hidden shadow-2xs">
                                            <img src="{{ $category->image_url }}" alt="{{ $category->name }}" class="w-full h-full object-contain p-1">
                                        </div>
                                    </td>
                                    <td class="py-3 px-3">
                                        <div class="font-bold text-sm text-gray-900">{{ $category->name }}</div>
                                        <div class="font-mono text-[11px] text-gray-400">/kategori/{{ $category->slug }}</div>
                                        @if(! empty($category->parsedAutoKeywords()))
                                            <div class="flex flex-wrap gap-1 mt-1">
                                                <span class="text-[10px] font-bold text-rose-700 bg-rose-50 border border-rose-100 px-2 py-0.5 rounded-full">
                                                    Otomatik: {{ implode(', ', array_slice($category->parsedAutoKeywords(), 0, 4)) }}
                                                </span>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3">
                                        <a href="{{ route('admin.products.index', ['category_id' => $category->id]) }}"
                                           class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 hover:bg-rose-50 text-slate-800 hover:text-rose-700 text-xs font-extrabold border border-slate-200 transition">
                                            <span>{{ $category->matched_products_count ?? $category->products_count }} Ürün</span>
                                            <i class="fas fa-arrow-right text-[9px]"></i>
                                        </a>
                                    </td>
                                    <td class="py-3 px-3">
                                        <div class="flex flex-wrap gap-1.5">
                                            <form action="{{ route('admin.categories.toggleField', [$category, 'show_in_header']) }}" method="POST" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                        class="px-2.5 py-1 rounded-full text-[11px] font-bold border transition cursor-pointer {{ $category->show_in_header ? 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100' : 'bg-gray-100 text-gray-500 border-gray-200 hover:bg-gray-200' }}">
                                                    <i class="fas fa-bars text-[9px] mr-1"></i>Üst Menü: {{ $category->show_in_header ? 'Açık' : 'Kapalı' }}
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.categories.toggleField', [$category, 'show_in_quick_bar']) }}" method="POST" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                        class="px-2.5 py-1 rounded-full text-[11px] font-bold border transition cursor-pointer {{ $category->show_in_quick_bar ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-gray-100 text-gray-500 border-gray-200 hover:bg-gray-200' }}">
                                                    <i class="fas fa-images text-[9px] mr-1"></i>Resimli Şerit: {{ $category->show_in_quick_bar ? 'Açık' : 'Kapalı' }}
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                    <td class="py-3 px-3">
                                        <form action="{{ route('admin.categories.toggleField', [$category, 'is_active']) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="px-2.5 py-1 text-xs font-bold rounded-full cursor-pointer transition {{ $category->is_active ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                                                {{ $category->is_active ? 'Aktif' : 'Pasif' }}
                                            </button>
                                        </form>
                                    </td>
                                    <td class="py-3 px-3 text-xs font-bold text-gray-600">{{ $category->sort_order }}</td>
                                    <td class="py-3 px-3 text-right whitespace-nowrap space-x-1.5">
                                        @if($category->is_active)
                                            <a href="{{ route('category.show', $category->slug) }}" target="_blank"
                                               title="Kategori Sayfasını Aç"
                                               class="inline-flex items-center gap-1 bg-slate-100 hover:bg-slate-200 text-slate-700 px-2.5 py-1.5 rounded-xl text-xs font-bold transition-colors">
                                                <i class="fas fa-external-link-alt text-[10px]"></i> Gör
                                            </a>
                                        @endif
                                        <a href="{{ route('admin.categories.edit', $category) }}" class="inline-flex items-center gap-1 text-theme-primary hover:text-theme-primary-hover bg-theme-light px-3 py-1.5 rounded-xl text-xs font-bold transition-colors">
                                            <i class="fas fa-edit"></i> Düzenle
                                        </a>
                                        <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" class="inline-block" onsubmit="return confirm('Bu kategoriyi silmek istediğinize emin misiniz?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-800 bg-red-50 hover:bg-red-100 px-3 py-1.5 rounded-xl text-xs font-bold transition-colors cursor-pointer">
                                                <i class="fas fa-trash-alt"></i> Sil
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-8 text-center text-gray-400 text-xs font-medium">Henüz kategori eklenmemiş.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>
</x-app-layout>
