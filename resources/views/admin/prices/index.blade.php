<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-2xl bg-amber-500/10 text-amber-600 flex items-center justify-center text-lg shrink-0">
                    <i class="fas fa-tags"></i>
                </span>
                <div>
                    <h2 class="font-black text-xl text-slate-900 leading-tight">
                        Özel Gün Toplu Fiyatlandırma &amp; Rollback
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">Sevgililer Günü, Anneler Günü veya mezat artışlarında tek tıkla % artış uygulayın ve tek tıkla eski fiyatlara geri dönün.</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 border border-slate-200">
                    Aktif Ürün Sayısı: <strong>{{ $totalProductCount }}</strong>
                </span>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-[1536px] mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold flex items-center justify-between shadow-xs">
                    <div class="flex items-center gap-2">
                        <i class="fas fa-check-circle text-emerald-600 text-lg"></i>
                        <span>{{ session('status') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-900 font-bold">✕</button>
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-medium shadow-xs">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- 1. AKTİF ÖZEL GÜN FİYATLANDIRMASI BANNERI --}}
            @if($activeSnapshot)
                <div class="bg-gradient-to-r from-amber-500 via-amber-600 to-amber-700 rounded-3xl p-6 sm:p-8 text-white shadow-lg relative overflow-hidden">
                    <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
                        <div class="space-y-2">
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-black/20 text-xs font-extrabold uppercase tracking-wider text-amber-100">
                                <span class="w-2.5 h-2.5 rounded-full bg-emerald-300 animate-pulse"></span>
                                Şu Anda Yürürlükte
                            </div>
                            <h2 class="text-2xl sm:text-3xl font-black tracking-tight">
                                {{ $activeSnapshot->title }}
                            </h2>
                            <p class="text-xs sm:text-sm text-amber-100 leading-relaxed max-w-2xl">
                                Bu özel gün fiyat artışı <strong>{{ $activeSnapshot->applied_at ? $activeSnapshot->applied_at->format('d.m.Y H:i') : '' }}</strong> tarihinde 
                                <strong>{{ count($activeSnapshot->snapshot_data ?? []) }}</strong> adet ürüne uygulandı. 
                                Kapsam: <strong>{{ $activeSnapshot->category?->name ?? 'Tüm Çiçek Kataloğu' }}</strong>.
                            </p>
                        </div>

                        <div class="shrink-0">
                            <form action="{{ route('admin.prices.rollback', $activeSnapshot) }}" method="POST" onsubmit="return confirm('Özel gün fiyatları sonlandırılarak tüm ürünlerin fiyatları orijinal haline geri döndürülecektir. Onaylıyor musunuz?')">
                                @csrf
                                <button type="submit" class="h-12 px-6 rounded-2xl bg-white text-slate-900 font-black text-sm hover:bg-amber-50 shadow-md transition flex items-center gap-2 cursor-pointer active:scale-95">
                                    <i class="fas fa-undo text-amber-600"></i>
                                    <span>Tek Tıkla Eski Fiyatlara Geri Dön (Rollback)</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endif

            {{-- 2. YENİ ÖZEL GÜN FİYAT ARTIŞI FORMU --}}
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 sm:p-8">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between border-b border-slate-100 pb-5 mb-6 gap-2">
                    <div>
                        <h3 class="text-lg font-black text-slate-900">Özel Gün Toplu Zam Uygula</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Sevgililer Günü, Anneler Günü veya mezat artışlarında tüm ürünlere veya seçili kategoriye anında fiyat uygulayın.</p>
                    </div>
                </div>

                {{-- Hızlı Şablon Butonları (Presets) --}}
                <div class="mb-6 bg-slate-50 rounded-2xl p-4 border border-slate-200/60">
                    <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2.5">
                        <i class="fas fa-magic text-rose-500 mr-1"></i> Özel Gün Hızlı Şablonları:
                    </label>
                    <div class="flex flex-wrap gap-2.5">
                        <button type="button" onclick="fillPreset('14 Şubat Sevgililer Günü %25 Zam', 'sevgililer_gunu', 'percentage', 25)" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-rose-50 hover:border-rose-300 text-xs font-bold text-slate-800 transition shadow-2xs cursor-pointer">
                            🌹 14 Şubat Sevgililer Günü (%25)
                        </button>
                        <button type="button" onclick="fillPreset('Anneler Günü %20 Özel Fiyatlandırma', 'anneler_gunu', 'percentage', 20)" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-rose-50 hover:border-rose-300 text-xs font-bold text-slate-800 transition shadow-2xs cursor-pointer">
                            💐 Anneler Günü (%20)
                        </button>
                        <button type="button" onclick="fillPreset('Öğretmenler Günü +150 TL Artış', 'ogretmenler_gunu', 'fixed', 150)" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-rose-50 hover:border-rose-300 text-xs font-bold text-slate-800 transition shadow-2xs cursor-pointer">
                            🌸 Öğretmenler Günü (+150 ₺)
                        </button>
                        <button type="button" onclick="fillPreset('Kadınlar Günü %15 Fiyat Güncellemesi', 'kadinlar_gunu', 'percentage', 15)" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-rose-50 hover:border-rose-300 text-xs font-bold text-slate-800 transition shadow-2xs cursor-pointer">
                            🌷 8 Mart Dünya Kadınlar Günü (%15)
                        </button>
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.prices.store') }}" class="space-y-6">
                    @csrf

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="title" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Başlık / Kampanya Adı *</label>
                            <input type="text" id="title" name="title" value="{{ old('title') }}" required placeholder="Örn: 14 Şubat Sevgililer Günü %25 Fiyat Artışı" class="w-full h-12 px-4 rounded-xl border border-slate-200 text-sm font-semibold text-slate-900 focus:border-rose-600 focus:ring-rose-600">
                        </div>

                        <div>
                            <label for="category_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Kapsam / Kategori</label>
                            <select id="category_id" name="category_id" class="w-full h-12 px-4 rounded-xl border border-slate-200 text-sm font-semibold text-slate-900 focus:border-rose-600 focus:ring-rose-600">
                                <option value="">Tüm Katalog Ürünleri (Genel Artış)</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                        <div>
                            <label for="action_type" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Artış Tipi *</label>
                            <select id="action_type" name="action_type" class="w-full h-12 px-4 rounded-xl border border-slate-200 text-sm font-semibold text-slate-900 focus:border-rose-600 focus:ring-rose-600">
                                <option value="percentage" {{ old('action_type', 'percentage') === 'percentage' ? 'selected' : '' }}>Yüzdelik Artış (%)</option>
                                <option value="fixed" {{ old('action_type') === 'fixed' ? 'selected' : '' }}>Sabit TL Artışı (₺)</option>
                            </select>
                        </div>

                        <div>
                            <label for="action_value" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Artış Değeri *</label>
                            <div class="relative">
                                <input type="number" step="0.01" min="0.01" id="action_value" name="action_value" value="{{ old('action_value', '20') }}" required placeholder="20" class="w-full h-12 px-4 rounded-xl border border-slate-200 text-sm font-extrabold text-slate-900 focus:border-rose-600 focus:ring-rose-600">
                                <span id="value_unit" class="absolute right-4 top-1/2 -translate-y-1/2 text-xs font-black text-slate-400">%</span>
                            </div>
                        </div>

                        <div>
                            <label for="special_occasion" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Özel Gün Etiketi</label>
                            <input type="text" id="special_occasion" name="special_occasion" value="{{ old('special_occasion') }}" placeholder="sevgililer_gunu" class="w-full h-12 px-4 rounded-xl border border-slate-200 text-sm text-slate-900 focus:border-rose-600 focus:ring-rose-600">
                        </div>
                    </div>

                    <div class="pt-4 flex items-center justify-end">
                        <button type="submit" class="h-12 px-8 rounded-2xl bg-rose-600 hover:bg-rose-700 text-white font-extrabold text-sm shadow-md transition cursor-pointer active:scale-95 flex items-center gap-2">
                            <i class="fas fa-bolt"></i>
                            <span>Fiyatları Anında Uygula &amp; Kaydet</span>
                        </button>
                    </div>
                </form>
            </div>

            {{-- 3. GEÇMİŞ ÖZEL GÜN FİYATLANDIRMALARI TABLOSU --}}
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-black text-slate-900">Geçmiş Fiyatlandırma Kayıtları (Snapshots)</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Uygulanan tüm geçmiş zam ve indirim kayıtları güvenle saklanır.</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-bold text-slate-500 uppercase tracking-wider border-b border-slate-100">
                            <tr>
                                <th class="py-4 px-6">Başlık</th>
                                <th class="py-4 px-6">Kapsam</th>
                                <th class="py-4 px-6 text-center">Artış</th>
                                <th class="py-4 px-6 text-center">Etkilenen Ürün</th>
                                <th class="py-4 px-6 text-center">Uygulanma</th>
                                <th class="py-4 px-6 text-center">Durum</th>
                                <th class="py-4 px-6 text-right">İşlem</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium">
                            @forelse($snapshots as $snap)
                                <tr class="hover:bg-slate-50/60 transition">
                                    <td class="py-4 px-6 font-bold text-slate-900">
                                        {{ $snap->title }}
                                    </td>
                                    <td class="py-4 px-6 text-xs text-slate-600">
                                        {{ $snap->category?->name ?? 'Tüm Ürünler' }}
                                    </td>
                                    <td class="py-4 px-6 text-center font-extrabold text-rose-600">
                                        {{ $snap->action_type === 'percentage' ? '%' . number_format($snap->action_value, 0) : '+' . number_format($snap->action_value, 2, ',', '.') . ' ₺' }}
                                    </td>
                                    <td class="py-4 px-6 text-center text-xs font-bold text-slate-700">
                                        {{ count($snap->snapshot_data ?? []) }} Ürün
                                    </td>
                                    <td class="py-4 px-6 text-center text-xs text-slate-500">
                                        {{ $snap->applied_at ? $snap->applied_at->format('d.m.Y H:i') : '-' }}
                                    </td>
                                    <td class="py-4 px-6 text-center">
                                        @if($snap->isActive())
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                                Yürürlükte
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-500 border border-slate-200">
                                                Geri Alındı
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-6 text-right">
                                        @if($snap->isActive())
                                            <form action="{{ route('admin.prices.rollback', $snap) }}" method="POST" onsubmit="return confirm('Eski fiyatlara dönmek istediğinizden emin misiniz?')" class="inline">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-bold border border-amber-200 transition cursor-pointer">
                                                    Geri Al (Rollback)
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-xs text-slate-400">Arşivlendi</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-10 text-center text-sm text-slate-400">
                                        Henüz kaydedilmiş bir özel gün fiyatlandırması bulunmuyor.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($snapshots->hasPages())
                    <div class="p-6 border-t border-slate-100">
                        {{ $snapshots->links() }}
                    </div>
                @endif
            </div>

        </div>
    </div>

    <script>
        function fillPreset(title, occasion, type, val) {
            document.getElementById('title').value = title;
            document.getElementById('special_occasion').value = occasion;
            document.getElementById('action_type').value = type;
            document.getElementById('action_value').value = val;
            updateUnit();
        }

        function updateUnit() {
            const type = document.getElementById('action_type').value;
            document.getElementById('value_unit').innerText = type === 'percentage' ? '%' : '₺';
        }

        document.getElementById('action_type').addEventListener('change', updateUnit);
    </script>
</x-app-layout>
