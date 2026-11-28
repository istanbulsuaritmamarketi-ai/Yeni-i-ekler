<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-2xl bg-forest-500/10 text-forest-700 flex items-center justify-center text-lg shrink-0">
                    <i class="fas fa-clock"></i>
                </span>
                <div>
                    <h2 class="font-black text-xl text-slate-900 leading-tight">
                        Teslimat Saat Dilimleri
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">Sipariş tamamlama aşamasında müşteriye sunulan teslimat aralıkları ve VIP ekspres kurye ücretleri.</p>
                </div>
            </div>
            <div>
                <a href="{{ route('admin.slots.create') }}" class="h-11 px-5 rounded-2xl bg-forest-700 hover:bg-forest-800 text-white text-xs font-extrabold inline-flex items-center gap-2 transition shadow-sm active:scale-95">
                    <i class="fas fa-plus"></i>
                    <span>Yeni Saat Dilimi Ekle</span>
                </a>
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

            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-black text-slate-900">Tanımlı Teslimat Aralıkları ({{ $slots->count() }})</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Müşteriler sepet ve ödeme adımında bu aralıklardan birini seçerek sipariş verir.</p>
                    </div>
                    <span class="text-xs font-bold text-slate-600 px-3 py-1 rounded-xl bg-slate-100 border border-slate-200">
                        Aynı gün ve ileri tarihli siparişlerde geçerlidir
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-bold text-slate-500 uppercase tracking-wider border-b border-slate-100">
                            <tr>
                                <th class="py-4 px-6 text-center w-16">Sıra</th>
                                <th class="py-4 px-6">Aralık Başlığı</th>
                                <th class="py-4 px-6 text-center">Başlangıç</th>
                                <th class="py-4 px-6 text-center">Bitiş</th>
                                <th class="py-4 px-6 text-right">Ek Hizmet Ücreti</th>
                                <th class="py-4 px-6 text-center">VIP Durumu</th>
                                <th class="py-4 px-6 text-center">Durum</th>
                                <th class="py-4 px-6 text-right">İşlemler</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium">
                            @forelse($slots as $slot)
                                <tr class="hover:bg-slate-50/60 transition">
                                    <td class="py-4 px-6 text-center font-mono text-xs text-slate-500 font-bold">{{ $slot->sort_order }}</td>
                                    <td class="py-4 px-6 font-bold text-slate-900">
                                        {{ $slot->title }}
                                    </td>
                                    <td class="py-4 px-6 text-center font-mono text-xs font-bold text-slate-800">
                                        {{ $slot->start_time }}
                                    </td>
                                    <td class="py-4 px-6 text-center font-mono text-xs font-bold text-slate-800">
                                        {{ $slot->end_time }}
                                    </td>
                                    <td class="py-4 px-6 text-right">
                                        @if($slot->extra_fee == 0)
                                            <span class="text-xs text-slate-500 font-bold">Standart (0 ₺)</span>
                                        @else
                                            <span class="font-black text-rose-600">+{{ number_format($slot->extra_fee, 2, ',', '.') }} ₺</span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-6 text-center">
                                        @if($slot->is_vip)
                                            <span class="px-3 py-1 rounded-full text-xs font-black bg-amber-50 text-amber-700 border border-amber-200">
                                                VIP Özel Saat
                                            </span>
                                        @else
                                            <span class="text-xs text-slate-500 font-semibold">Normal</span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-6 text-center">
                                        <form method="POST" action="{{ route('admin.slots.toggle', $slot) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="px-3 py-1 rounded-full text-xs font-bold transition cursor-pointer {{ $slot->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-500 border border-slate-200 hover:bg-slate-200' }}">
                                                {{ $slot->is_active ? 'Aktif' : 'Pasif' }}
                                            </button>
                                        </form>
                                    </td>
                                    <td class="py-4 px-6 text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            <a href="{{ route('admin.slots.edit', $slot) }}" class="p-2 rounded-xl hover:bg-slate-100 text-slate-700 transition" title="Düzenle">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form method="POST" action="{{ route('admin.slots.destroy', $slot) }}" onsubmit="return confirm('Bu saat dilimini silmek istediğinizden emin misiniz?')" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-2 rounded-xl hover:bg-rose-50 text-rose-600 transition cursor-pointer" title="Sil">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-10 text-center text-sm text-slate-400">Henüz saat dilimi eklenmemiş.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
