<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-2xl bg-rose-500/10 text-rose-600 flex items-center justify-center text-lg shrink-0">
                    <i class="fas fa-toggle-on"></i>
                </span>
                <div>
                    <h2 class="font-black text-xl text-slate-900 leading-tight">
                        Modül &amp; Özellik Yönetimi (Feature Flags)
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">Taze Buketler platformundaki gelişmiş özellikleri kod değiştirmeden tek tıkla açıp kapatın.</p>
                </div>
            </div>
            <div>
                <span class="px-3.5 py-1.5 rounded-xl text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                    {{ $flags->where('is_enabled', true)->count() }} / {{ $flags->count() }} Modül Aktif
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

            <div class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-7 shadow-xs">
                <div class="flex items-start gap-4">
                    <div class="w-10 h-10 rounded-2xl bg-forest-50 text-forest-700 flex items-center justify-center text-lg shrink-0">
                        <i class="fas fa-lightbulb"></i>
                    </div>
                    <div class="space-y-1">
                        <h3 class="text-base font-black text-slate-900">Çiçekçilik Operasyon Esnekliği</h3>
                        <p class="text-xs text-slate-600 leading-relaxed max-w-3xl">
                            Yoğun günlerde (örneğin 14 Şubat Sevgililer Günü, Anneler Günü veya bayram arifelerinde) atölye iş yükünü dengelemek için "Kendi Buketini Tasarla" veya "Yapay Zeka Kart Notu" gibi modülleri geçici olarak kapatabilir, normal günlerde anında tekrar aktif edebilirsiniz.
                        </p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-bold text-slate-500 uppercase tracking-wider border-b border-slate-100">
                            <tr>
                                <th class="py-4 px-6 w-16 text-center">#</th>
                                <th class="py-4 px-6">Modül / Özellik Adı</th>
                                <th class="py-4 px-6">Açıklama</th>
                                <th class="py-4 px-6 font-mono text-xs text-slate-400">Teknik Key</th>
                                <th class="py-4 px-6 text-center">Durum</th>
                                <th class="py-4 px-6 text-right">İşlem</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium">
                            @foreach($flags as $flag)
                                <tr class="hover:bg-slate-50/60 transition">
                                    <td class="py-4 px-6 text-center font-mono text-xs text-slate-400">{{ $loop->iteration }}</td>
                                    <td class="py-4 px-6 font-bold text-slate-900">
                                        {{ $flag->name }}
                                    </td>
                                    <td class="py-4 px-6 text-xs text-slate-600 max-w-md">
                                        {{ $flag->description }}
                                    </td>
                                    <td class="py-4 px-6 font-mono text-xs text-slate-500">
                                        <code>{{ $flag->key }}</code>
                                    </td>
                                    <td class="py-4 px-6 text-center">
                                        @if($flag->is_enabled)
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                                Aktif
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-500 border border-slate-200">
                                                Kapalı
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-6 text-right">
                                        <form method="POST" action="{{ route('admin.feature-flags.toggle', $flag) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="px-4 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer active:scale-95 {{ $flag->is_enabled ? 'bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200' : 'bg-forest-50 text-forest-700 hover:bg-forest-100 border border-forest-200' }}">
                                                {{ $flag->is_enabled ? 'Kapat' : 'Aktif Et' }}
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
