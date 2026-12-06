<x-frontend-layout title="Favori Çiçeklerim — TazeBuketler.com">
    <div class="bg-slate-50 min-h-[75vh] py-8 sm:py-12"
         x-data="{
            products: [],
            loading: true,
            async loadFavorites() {
                const ids = $store.favorites.ids || [];
                if (ids.length === 0) {
                    this.products = [];
                    this.loading = false;
                    return;
                }
                this.loading = true;
                try {
                    const res = await fetch('{{ route('api.productsByIds') }}?ids=' + encodeURIComponent(ids.join(',')));
                    if (res.ok) {
                        const data = await res.json();
                        this.products = data.products || [];
                    }
                } catch (e) {}
                this.loading = false;
            },
            removeFavorite(id) {
                $store.favorites.toggle(id);
                this.products = this.products.filter(p => Number(p.id) !== Number(id));
            },
            formatPrice(val) {
                return Number(val || 0).toLocaleString('tr-TR');
            }
         }"
         x-init="loadFavorites()">
        <div class="max-w-[1536px] mx-auto px-4 sm:px-6 lg:px-16">

            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-7 pb-4 border-b border-slate-200">
                <div>
                    <span class="text-[11px] font-black uppercase text-rose-600 tracking-wider">Kayıtlı Seçimleriniz</span>
                    <h1 class="text-2xl sm:text-3xl font-black text-slate-900 mt-0.5">Favori Çiçeklerim</h1>
                    <p class="text-xs text-slate-500 mt-1" x-text="$store.favorites.count + ' ürün favorilerinizde kayıtlı'"></p>
                </div>
                <a href="{{ route('products.index') }}" class="text-xs font-black text-rose-600 hover:underline">
                    Tüm Çiçekleri Keşfet &rarr;
                </a>
            </div>

            <div x-show="loading" class="py-16 text-center text-sm text-slate-500">
                <i class="fas fa-spinner fa-spin mr-2 text-rose-600"></i> Favorileriniz yükleniyor...
            </div>

            <div x-show="!loading && products.length === 0" x-cloak class="bg-white border border-slate-200 rounded-md p-10 text-center max-w-md mx-auto">
                <div class="w-16 h-16 rounded-full bg-rose-50 text-rose-500 flex items-center justify-center text-2xl mx-auto mb-3">
                    <i class="far fa-heart"></i>
                </div>
                <h2 class="text-lg font-black text-slate-900">Favori Listeniz Henüz Boş</h2>
                <p class="text-xs text-slate-500 mt-1 mb-5">Beğendiğiniz buket ve orkidelerin sağ üstündeki kalp ikonuna dokunarak burada saklayabilirsiniz.</p>
                <a href="{{ route('products.index') }}" class="inline-block px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-black rounded-sm transition">
                    Çiçeklere Göz At
                </a>
            </div>

            <div x-show="!loading && products.length > 0" x-cloak class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3 sm:gap-5">
                <template x-for="prod in products" :key="'fav-' + prod.id">
                    <div class="bg-white rounded-md overflow-hidden border border-slate-200 hover:border-rose-300 shadow-2xs hover:shadow-lg transition flex flex-col justify-between relative group">
                        <span x-show="prod.discount_percent"
                              class="absolute top-2 left-2 z-10 bg-emerald-700 text-white text-[10px] font-black px-2 py-0.5 rounded-sm"
                              x-text="'-%' + prod.discount_percent"></span>

                        <button type="button" @click="removeFavorite(prod.id)" title="Favoriden Kaldır"
                                class="absolute top-2 right-2 z-10 w-8 h-8 rounded-full bg-white border border-rose-200 text-rose-600 hover:bg-rose-50 flex items-center justify-center cursor-pointer">
                            <i class="fas fa-heart text-xs"></i>
                        </button>

                        <a href="{{ route('products.index') }}" :href="prod.url" class="aspect-square bg-white p-2 block overflow-hidden">
                            <img :src="prod.image_url" alt="Favori çiçek" :alt="prod.name" width="320" height="320" loading="lazy" decoding="async" class="w-full h-full object-contain">
                        </a>

                        <div class="p-3 border-t border-slate-100 flex-1 flex flex-col justify-between">
                            <div>
                                <div class="text-[10px] font-bold text-rose-600 uppercase truncate" x-text="prod.category_name"></div>
                                <a :href="prod.url" class="text-xs sm:text-sm font-extrabold text-slate-900 line-clamp-2 mt-0.5 hover:text-rose-600" x-text="prod.name"></a>
                            </div>
                            <div class="mt-3 pt-2 border-t border-slate-100 flex items-center justify-between gap-2">
                                <div>
                                    <div x-show="prod.campaign_price" class="text-[10px] text-slate-400 line-through" x-text="'₺' + formatPrice(prod.price)"></div>
                                    <div class="text-sm sm:text-base font-black text-rose-600" x-text="'₺' + formatPrice(prod.effective_price)"></div>
                                </div>
                                <a :href="prod.url" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white rounded-sm text-xs font-black transition">
                                    Gönder
                                </a>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

        </div>
    </div>
</x-frontend-layout>
