<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-black text-2xl text-slate-900 leading-tight flex items-center gap-2">
                    <span class="w-9 h-9 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center text-base">
                        <i class="fas fa-users"></i>
                    </span>
                    <span>{{ __('Müşteri Rehberi') }}</span>
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">Kayıtlı müşteriler, iletişim bilgileri ve çiçek sipariş geçmişleri</p>
            </div>
            <a href="{{ route('admin.customers.export') }}"
               class="bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs px-4 py-2.5 rounded-2xl shadow-sm transition-all flex items-center gap-2">
                <i class="fas fa-file-excel"></i> Müşterileri Excel'e Aktar
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xs rounded-3xl border border-slate-200/80">
                <div class="p-6 text-slate-900">
                    <p class="text-xs text-slate-500 mb-5">Müşteriler, sipariş geçmişlerine ve telefon numaralarına göre otomatik gruplandırılır.</p>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100 text-left">
                            <thead class="bg-slate-50/80 text-[11px] font-black text-slate-500 uppercase tracking-wider">
                                <tr>
                                    <th scope="col" class="px-5 py-3.5">Müşteri Adı</th>
                                    <th scope="col" class="px-5 py-3.5">Telefon</th>
                                    <th scope="col" class="px-5 py-3.5">İlçe / Bölge</th>
                                    <th scope="col" class="px-5 py-3.5">Sipariş Sayısı</th>
                                    <th scope="col" class="px-5 py-3.5">Toplam Tutar</th>
                                    <th scope="col" class="px-5 py-3.5">Kayıt Tarihi</th>
                                    <th scope="col" class="relative px-5 py-3.5 text-right"><span class="sr-only">İşlemler</span></th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-slate-100 text-xs">
                                @forelse($customers as $customer)
                                    <tr class="hover:bg-rose-50/30 transition-colors">
                                        <td class="px-5 py-4 whitespace-nowrap font-bold text-slate-900">{{ $customer->name }}</td>
                                        <td class="px-5 py-4 whitespace-nowrap font-mono font-semibold text-slate-600">{{ $customer->phone }}</td>
                                        <td class="px-5 py-4 whitespace-nowrap text-slate-600">{{ $customer->region->name ?? '-' }}</td>
                                        <td class="px-5 py-4 whitespace-nowrap">
                                            <span class="px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 font-black">
                                                {{ $customer->orders_count }} Sipariş
                                            </span>
                                        </td>
                                        <td class="px-5 py-4 whitespace-nowrap font-black text-slate-900">
                                            ₺{{ number_format((float) ($customer->orders_sum_total_amount ?? 0), 2, ',', '.') }}
                                        </td>
                                        <td class="px-5 py-4 whitespace-nowrap text-slate-500">{{ $customer->created_at->format('d.m.Y') }}</td>
                                        <td class="px-5 py-4 whitespace-nowrap text-right font-medium">
                                            <a href="{{ route('admin.customers.show', $customer) }}"
                                               class="text-rose-700 hover:text-white hover:bg-rose-600 bg-rose-50 border border-rose-200 px-3.5 py-1.5 rounded-xl text-xs font-black transition">
                                                Detay &amp; Çiçek Geçmişi
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-6 py-8 text-center text-slate-400">Henüz kayıtlı bir müşteri bulunmuyor.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $customers->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
