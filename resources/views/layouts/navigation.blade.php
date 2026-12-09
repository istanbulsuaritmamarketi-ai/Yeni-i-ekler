<!-- Sidebar -->
<aside :class="{'translate-x-0 pointer-events-auto': open, '-translate-x-full pointer-events-none lg:pointer-events-auto': !open}" class="bg-[#0a2217] text-white w-72 sm:w-64 space-y-4 py-5 px-3 fixed inset-y-0 left-0 transform lg:relative lg:translate-x-0 transition duration-200 ease-in-out z-50 flex flex-col border-r border-[#16422f] shadow-2xl lg:shadow-none">
    <!-- Logo & Mobile Close -->
    <div class="px-2 mb-1">
        <div class="flex items-start justify-between gap-2">
            <a href="{{ route('dashboard') }}" class="text-white flex flex-col items-start gap-1.5 group">
                <img src="/images/logo-light.png?v={{ @filemtime(public_path('images/logo-light.png')) ?: 5 }}" alt="TazeBuketler.com Logo" class="h-8 w-auto object-contain group-hover:scale-[1.02] transition-transform">
                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[9px] font-black uppercase tracking-wider bg-emerald-950/90 text-emerald-300 border border-emerald-800/80">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    Atölye Komuta Paneli
                </span>
            </a>
            <button type="button" @click="open = false" aria-label="Menüyü Kapat" class="lg:hidden w-8 h-8 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center shrink-0 cursor-pointer transition">
                <i class="fas fa-times text-sm"></i>
            </button>
        </div>

        <!-- Canlı Mağazayı Aç Butonu (Deste Çiçekçilik Tarzı) -->
        <a href="{{ route('home') }}" target="_blank" class="mt-3 w-full h-8 px-3 rounded-lg bg-white/10 hover:bg-white/15 text-[11px] font-semibold text-white/90 hover:text-white flex items-center justify-between transition border border-white/10">
            <span>Canlı Mağazayı Aç</span>
            <i class="fas fa-external-link-alt text-[10px]"></i>
        </a>
    </div>

    <!-- Nav Links -->
    <nav class="flex-1 overflow-y-auto space-y-1 pr-1 custom-scrollbar">
        
        <x-sidebar-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" icon="fas fa-tachometer-alt">
            Genel Bakış
        </x-sidebar-link>

        {{-- 1. SİPARİŞLER & ATÖLYE OPERASYONU --}}
        <div class="px-3 py-1.5 mt-3 text-[10px] font-bold text-emerald-300/60 uppercase tracking-wider">
            Sipariş &amp; Operasyon
        </div>

        <x-sidebar-link :href="route('admin.orders.index')" :active="request()->routeIs('admin.orders.*') && !request()->routeIs('admin.orders.bulkPrint')" icon="fas fa-shopping-bag">
            Siparişler &amp; Atölye
        </x-sidebar-link>

        <x-sidebar-link :href="route('admin.workshop.craftsman')" :active="request()->routeIs('admin.workshop.craftsman')" icon="fas fa-hammer">
            Usta KDS Ekranı
        </x-sidebar-link>

        <x-sidebar-link :href="route('admin.workshop.index')" :active="request()->routeIs('admin.workshop.index')" icon="fas fa-camera">
            Mobil Atölye &amp; Kamera
        </x-sidebar-link>

        {{-- 2. KATALOG & MEZAT YÖNETİMİ --}}
        <div class="px-3 py-1.5 mt-3 text-[10px] font-bold text-emerald-300/60 uppercase tracking-wider">
            Katalog &amp; Mezat
        </div>

        <x-sidebar-link :href="route('admin.products.index')" :active="request()->routeIs('admin.products.*')" icon="fas fa-spa">
            Çiçek &amp; Ürün Kataloğu
        </x-sidebar-link>

        <x-sidebar-link :href="route('admin.categories.index')" :active="request()->routeIs('admin.categories.*')" icon="fas fa-tags">
            Kategoriler
        </x-sidebar-link>

        <x-sidebar-link :href="route('admin.bouquet-items.index')" :active="request()->routeIs('admin.bouquet-items.*')" icon="fas fa-magic">
            Buket Malzemeleri &amp; Mezat
        </x-sidebar-link>

        <x-sidebar-link :href="route('admin.prices.index')" :active="request()->routeIs('admin.prices.*')" icon="fas fa-bolt">
            Özel Gün Fiyatları
        </x-sidebar-link>

        <x-sidebar-link :href="route('admin.gifts.index')" :active="request()->routeIs('admin.gifts.*')" icon="fas fa-gift">
            Hediyeler &amp; Çikolata
        </x-sidebar-link>

        {{-- 3. TESLİMAT & LOJİSTİK --}}
        <div class="px-3 py-1.5 mt-3 text-[10px] font-bold text-emerald-300/60 uppercase tracking-wider">
            Teslimat &amp; Lojistik
        </div>

        <x-sidebar-link :href="route('admin.regions.index')" :active="request()->routeIs('admin.regions.*')" icon="fas fa-map-marked-alt">
            Teslimat Bölgeleri &amp; Semtler
        </x-sidebar-link>

        <x-sidebar-link :href="route('admin.slots.index')" :active="request()->routeIs('admin.slots.*')" icon="fas fa-clock">
            Teslimat Saat Dilimleri
        </x-sidebar-link>

        {{-- 4. PAZARLAMA & MÜŞTERİ --}}
        <div class="px-3 py-1.5 mt-3 text-[10px] font-bold text-emerald-300/60 uppercase tracking-wider">
            Pazarlama &amp; Sosyal Kanıt
        </div>

        <x-sidebar-link :href="route('admin.marketing.popularShowcase')" :active="request()->routeIs('admin.marketing.popularShowcase*')" icon="fas fa-fire">
            Popüler Tasarımlar Vitrini
        </x-sidebar-link>

        <x-sidebar-link :href="route('admin.marketing.flashDeal')" :active="request()->routeIs('admin.marketing.flashDeal')" icon="fas fa-bolt">
            Taze İndirim Kutusu
        </x-sidebar-link>

        <x-sidebar-link :href="route('admin.reviews.index')" :active="request()->routeIs('admin.reviews.*')" icon="fas fa-comments">
            Müşteri &amp; Google Yorumları
        </x-sidebar-link>

        <x-sidebar-link :href="route('admin.coupons.index')" :active="request()->routeIs('admin.coupons.*')" icon="fas fa-ticket-alt">
            İndirim Kuponları
        </x-sidebar-link>

        <x-sidebar-link :href="route('admin.banners.index')" :active="request()->routeIs('admin.banners.*')" icon="fas fa-images">
            Slider &amp; Bannerlar
        </x-sidebar-link>

        <x-sidebar-link :href="route('admin.posts.index')" :active="request()->routeIs('admin.posts.*')" icon="fas fa-newspaper">
            Blog &amp; Çiçek Rehberi
        </x-sidebar-link>

        <x-sidebar-link :href="route('admin.customers.index')" :active="request()->routeIs('admin.customers.*')" icon="fas fa-users">
            Müşteri Listesi
        </x-sidebar-link>

        {{-- 4.5 REKLAM, ANALİTİK & GOOGLE --}}
        <div class="px-3 py-1.5 mt-3 text-[10px] font-bold text-emerald-300/60 uppercase tracking-wider">
            Reklam, Analitik &amp; Google
        </div>

        <x-sidebar-link :href="route('admin.marketing.analytics')" :active="request()->routeIs('admin.marketing.analytics')" icon="fas fa-chart-line">
            Analitik &amp; Trafik Rehberi
        </x-sidebar-link>

        <x-sidebar-link :href="route('admin.marketing.ads')" :active="request()->routeIs('admin.marketing.ads*')" icon="fas fa-bullhorn">
            Google Ads &amp; Reklamlar
        </x-sidebar-link>

        <x-sidebar-link :href="route('admin.marketing.merchant')" :active="request()->routeIs('admin.marketing.merchant*')" icon="fas fa-shopping-bag">
            Google Merchant Center
        </x-sidebar-link>

        <x-sidebar-link :href="route('admin.marketing.seo')" :active="request()->routeIs('admin.marketing.seo')" icon="fas fa-tags">
            Google Tag, Etiket &amp; SEO
        </x-sidebar-link>

        {{-- 5. SİSTEM & AYARLAR --}}
        <div class="px-3 py-1.5 mt-3 text-[10px] font-bold text-emerald-300/60 uppercase tracking-wider">
            Sistem &amp; Altyapı
        </div>

        <x-sidebar-link :href="route('admin.feature-flags.index')" :active="request()->routeIs('admin.feature-flags.*')" icon="fas fa-toggle-on">
            Modül Aç / Kapa
        </x-sidebar-link>

        <x-sidebar-link :href="route('admin.marketing.payment')" :active="request()->routeIs('admin.marketing.payment')" icon="fas fa-credit-card">
            PayTR Ödeme Ayarları
        </x-sidebar-link>

        <x-sidebar-link :href="route('admin.settings.index')" :active="request()->routeIs('admin.settings.index')" icon="fas fa-cog">
            Site &amp; İletişim Ayarları
        </x-sidebar-link>

        <x-sidebar-link :href="route('admin.pages.index')" :active="request()->routeIs('admin.pages.*')" icon="fas fa-balance-scale">
            KVKK &amp; Hukuki Sayfalar
        </x-sidebar-link>

        @can('manage-users')
        <x-sidebar-link :href="route('admin.users.index')" :active="request()->routeIs('admin.users.*')" icon="fas fa-user-shield">
            Yöneticiler &amp; Personel
        </x-sidebar-link>
        @endcan

    </nav>

    <!-- User Profile & Logout -->
    <div class="p-3 bg-[#05160e] rounded-2xl border border-[#16422f]">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-2.5 overflow-hidden">
                <div class="w-8 h-8 rounded-xl bg-forest-800 text-emerald-400 flex items-center justify-center font-bold text-xs shrink-0 border border-forest-700">
                    <i class="fas fa-user-check"></i>
                </div>
                <div class="overflow-hidden min-w-0">
                    <div class="text-xs font-bold text-white truncate">{{ auth()->user()->name ?? 'Taze Buketler Yönetici' }}</div>
                    <div class="text-[10px] text-emerald-300/70 truncate">{{ auth()->user()->email ?? 'admin@tazebuketler.com' }}</div>
                </div>
            </div>
            
            <a href="{{ route('logout') }}" 
               onclick="event.preventDefault(); document.getElementById('admin-sidebar-logout-form').submit();"
               title="Güvenli Çıkış" 
               class="p-2 text-emerald-400/70 hover:text-rose-400 transition-colors cursor-pointer">
                <i class="fas fa-power-off text-sm"></i>
            </a>
            <form id="admin-sidebar-logout-form" method="POST" action="{{ route('logout') }}" class="hidden">
                @csrf
            </form>
        </div>
    </div>
</aside>
