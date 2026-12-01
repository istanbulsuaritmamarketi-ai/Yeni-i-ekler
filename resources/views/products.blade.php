<x-frontend-layout
    title="Tüm Çiçekler &amp; Özel Hediye Buketleri — TazeBuketler.com"
    description="Gül buketleri, kraliyet orkideleri, saksı çiçekleri, vazoda aranjmanlar ve hediyeler. Aynı gün hızlı teslimat ve fotoğraflı onay garantisiyle.">

    <div class="bg-slate-50 min-h-screen py-6 sm:py-10">
        <div class="max-w-[1720px] mx-auto px-3 sm:px-6 lg:px-8 xl:px-12 space-y-5">

            <!-- Breadcrumb & Sayfa Başlığı -->
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 pb-4 border-b border-slate-200">
                <div>
                    <nav class="flex items-center gap-2 text-[11px] font-bold text-slate-400 mb-1">
                        <a href="{{ route('home') }}" class="hover:text-rose-600">TazeBuketler</a>
                        <i class="fas fa-chevron-right text-[8px]"></i>
                        <span class="text-slate-700">Tüm Çiçekler</span>
                    </nav>
                    <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                        @if(request('search'))
                            "<span class="text-rose-600">{{ request('search') }}</span>" İçin Çiçekler
                        @elseif(request('category'))
                            {{ $categories->firstWhere('slug', request('category'))?->name ?? 'Çiçekler' }}
                        @elseif(request('badge'))
                            {{ request('badge') }} Çiçekler
                        @else
                            Tüm Çiçek &amp; Hediye Koleksiyonu
                        @endif
                    </h1>
                    <p class="text-xs text-slate-500 mt-0.5">Toplam {{ $products->total() }} taze tasarım listeleniyor</p>
                </div>
            </div>

            <x-catalog-browser
                :products="$products"
                :categories="$categories"
                :action-url="route('products.index')" />

        </div>
    </div>
</x-frontend-layout>
