<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.slots.index') }}" class="p-2 rounded-xl hover:bg-slate-100 text-slate-500 transition">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div>
                <h2 class="font-black text-xl text-slate-900 leading-tight">
                    Yeni Saat Dilimi Ekle
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">Sipariş tamamlama aşamasında müşteriye gösterilecek teslimat aralığını tanımlayın.</p>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 sm:p-8">
                <form method="POST" action="{{ route('admin.slots.store') }}" class="space-y-6">
                    @csrf

                    <div>
                        <label for="title" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Aralık Başlığı *</label>
                        <input type="text" id="title" name="title" value="{{ old('title') }}" required placeholder="Örn: 09:00 – 12:00 (Sabah Teslimatı)" class="w-full h-12 px-4 rounded-xl border border-slate-200 text-sm font-semibold text-slate-900 focus:border-forest-600 focus:ring-forest-600">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="start_time" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Başlangıç Saati *</label>
                            <input type="time" id="start_time" name="start_time" value="{{ old('start_time', '09:00') }}" required class="w-full h-12 px-4 rounded-xl border border-slate-200 text-sm font-semibold text-slate-900 focus:border-forest-600 focus:ring-forest-600">
                        </div>

                        <div>
                            <label for="end_time" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Bitiş Saati *</label>
                            <input type="time" id="end_time" name="end_time" value="{{ old('end_time', '12:00') }}" required class="w-full h-12 px-4 rounded-xl border border-slate-200 text-sm font-semibold text-slate-900 focus:border-forest-600 focus:ring-forest-600">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="extra_fee" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Ek Hizmet / Kurye Ücreti (₺)</label>
                            <input type="number" step="0.01" min="0" id="extra_fee" name="extra_fee" value="{{ old('extra_fee', '0.00') }}" placeholder="0.00" class="w-full h-12 px-4 rounded-xl border border-slate-200 text-sm font-extrabold text-slate-900 focus:border-forest-600 focus:ring-forest-600">
                            <p class="text-[11px] text-slate-400 mt-1">Standart aralıklarda 0 bırakabilirsiniz.</p>
                        </div>

                        <div>
                            <label for="sort_order" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Sıralama</label>
                            <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', '0') }}" class="w-full h-12 px-4 rounded-xl border border-slate-200 text-sm font-semibold text-slate-900 focus:border-forest-600 focus:ring-forest-600">
                        </div>
                    </div>

                    <div class="space-y-3 pt-2">
                        <label class="flex items-center gap-3 cursor-pointer">
                            <input type="checkbox" name="is_vip" value="1" {{ old('is_vip') ? 'checked' : '' }} class="w-5 h-5 rounded-lg border-slate-300 text-amber-600 focus:ring-amber-500">
                            <div>
                                <span class="text-sm font-bold text-slate-800">VIP / Ekspres Özel Saat Aralığı</span>
                                <p class="text-xs text-slate-400">Bu aralık müşteriye özel kurye ayrıcalığı olarak sunulur.</p>
                            </div>
                        </label>

                        <label class="flex items-center gap-3 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }} class="w-5 h-5 rounded-lg border-slate-300 text-forest-600 focus:ring-forest-500">
                            <span class="text-sm font-bold text-slate-800">Bu saat aralığı şu an aktif olsun</span>
                        </label>
                    </div>

                    <div class="pt-4 flex items-center justify-end gap-3">
                        <a href="{{ route('admin.slots.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-200 text-sm font-bold text-slate-600 hover:bg-slate-50 transition">
                            Vazgeç
                        </a>
                        <button type="submit" class="px-8 py-3 rounded-2xl bg-forest-700 hover:bg-forest-800 text-white font-extrabold text-sm shadow-md transition cursor-pointer active:scale-95">
                            Saat Dilimini Kaydet
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
