<x-frontend-layout 
    title="Çiçek Bakım Kılavuzu &amp; Buket Rehberi — TazeBuketler.com" 
    description="Gül, orkide, papatya ve vazo çiçeklerinin bakımı nasıl yapılır? Çiçek ömrünü uzatma ipuçları, özel gün önerileri ve kart notu fikirleri TazeBuketler.com'da.">
    <!-- Hero / Başlık Bölümü -->
    <div class="bg-rose-700 text-white py-8 sm:py-12 border-b border-rose-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight mb-3">Çiçek Bakım Kılavuzu &amp; Hediye Rehberi</h1>
            <p class="text-rose-100 text-sm sm:text-base max-w-2xl mx-auto">
                Kesme çiçeklerin tazeliğini günlerce koruma yöntemleri, saksı orkide bakımı, anlamlı buket seçimleri ve özel gün not önerileri.
            </p>

            <!-- Arama Kutusu & Hızlı Etiketler -->
            <div class="mt-6 max-w-xl mx-auto">
                <form action="{{ route('blog.index') }}" method="GET" class="relative flex items-center bg-white rounded-full shadow-xl p-1.5 border border-rose-200/50">
                    <span class="pl-3.5 pr-2 text-slate-400">
                        <i class="fas fa-search"></i>
                    </span>
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Çiçek bakımı, orkide, gül veya hediye rehberi ara..."
                        class="w-full bg-transparent border-0 text-slate-900 placeholder-slate-400 text-xs sm:text-sm font-medium focus:ring-0 py-2">
                    <button type="submit" class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-full text-xs font-black transition-all flex items-center gap-1.5 shadow-md shrink-0 cursor-pointer">
                        <i class="fas fa-search text-[11px]"></i>
                        <span>Ara</span>
                    </button>
                </form>

                <!-- Popüler Konular -->
                <div class="mt-3 flex items-center justify-center flex-wrap gap-1.5 text-xs text-rose-100">
                    <span class="font-semibold text-rose-200 mr-1"><i class="fas fa-seedling text-emerald-300"></i> Popüler:</span>
                    <a href="{{ route('blog.index', ['search' => 'gül']) }}" class="px-2.5 py-0.5 rounded-full bg-white/10 hover:bg-white/20 text-white transition-colors">Gül Bakımı</a>
                    <a href="{{ route('blog.index', ['search' => 'orkide']) }}" class="px-2.5 py-0.5 rounded-full bg-white/10 hover:bg-white/20 text-white transition-colors">Orkide Sulama</a>
                    <a href="{{ route('blog.index', ['search' => 'vazo']) }}" class="px-2.5 py-0.5 rounded-full bg-white/10 hover:bg-white/20 text-white transition-colors">Vazo Ömrü</a>
                    <a href="{{ route('blog.index', ['search' => 'not']) }}" class="px-2.5 py-0.5 rounded-full bg-white/10 hover:bg-white/20 text-white transition-colors">Kart Notları</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Blog Listesi -->
    <div class="bg-slate-50 py-12 min-h-[65vh]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @if(request('search'))
                <div class="mb-6 flex items-center justify-between">
                    <p class="text-slate-600 text-sm">
                        "<strong>{{ request('search') }}</strong>" için arama sonuçları ({{ $posts->total() }} yazı bulundu)
                    </p>
                    <a href="{{ route('blog.index') }}" class="text-rose-600 text-sm font-medium hover:underline flex items-center gap-1">
                        <i class="fas fa-times-circle"></i> Aramayı Temizle
                    </a>
                </div>
            @endif

            @if($posts->count() > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                    @foreach($posts as $post)
                        <article class="bg-white rounded-2xl shadow-2xs border border-rose-100/75 overflow-hidden hover:shadow-md transition-all duration-300 flex flex-col group">
                            <a href="{{ route('blog.show', $post->slug) }}" class="block relative aspect-[16/9] overflow-hidden bg-slate-100">
                                @if($post->image)
                                    <img src="{{ asset('storage/' . $post->image) }}" alt="{{ $post->title }}" width="480" height="270" loading="lazy" decoding="async"
                                        class="w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full bg-gradient-to-br from-rose-500 to-rose-700 flex items-center justify-center text-white">
                                        <i class="fas fa-spa text-4xl opacity-50"></i>
                                    </div>
                                @endif
                                <div class="absolute top-3 right-3 bg-white/90 backdrop-blur-sm text-slate-700 text-xs font-semibold px-2.5 py-1 rounded-full shadow-sm flex items-center gap-1">
                                    <i class="far fa-clock text-rose-600"></i> {{ $post->estimated_reading_time }} dk okuma
                                </div>
                            </a>

                            <div class="p-6 flex-1 flex flex-col justify-between">
                                <div>
                                    <div class="text-xs text-slate-400 mb-2 flex items-center gap-3">
                                        <span><i class="far fa-calendar-alt mr-1"></i> {{ $post->created_at->translatedFormat('d F Y') }}</span>
                                        <span><i class="far fa-eye mr-1"></i> {{ $post->views_count }} okuma</span>
                                    </div>

                                    <h2 class="text-lg font-bold text-slate-900 group-hover:text-rose-600 transition-colors line-clamp-2 mb-2 leading-snug">
                                        <a href="{{ route('blog.show', $post->slug) }}">{{ $post->title }}</a>
                                    </h2>

                                    <p class="text-slate-600 text-sm line-clamp-3 mb-4 leading-relaxed">
                                        {{ $post->excerpt ?: Str::limit(strip_tags($post->content), 120) }}
                                    </p>
                                </div>

                                <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                                    <a href="{{ route('blog.show', $post->slug) }}" class="text-rose-600 text-sm font-bold inline-flex items-center gap-1 group-hover:gap-2 transition-all">
                                        Devamını Oku <i class="fas fa-arrow-right text-xs"></i>
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                <!-- Sayfalama -->
                <div class="mt-10">
                    {{ $posts->links() }}
                </div>
            @else
                <div class="text-center py-14 bg-white rounded-3xl border border-rose-100 p-8 max-w-lg mx-auto shadow-2xs">
                    <div class="w-16 h-16 bg-rose-50 text-rose-600 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl">
                        <i class="fas fa-spa"></i>
                    </div>
                    <h2 class="text-lg font-black text-slate-900 mb-1">Yeni Çiçek Rehberleri Hazırlanıyor</h2>
                    <p class="text-slate-500 text-sm mb-6">Aradığınız kriterde rehber yazısı bulunamadı. Aynı gün teslimata hazır taze çiçek tasarımlarımızı inceleyebilirsiniz.</p>
                    <a href="{{ route('products.index') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-rose-600 text-white text-xs font-black rounded-full hover:bg-rose-700 transition-colors">
                        <i class="fas fa-store"></i> Tüm Çiçekleri İncele
                    </a>
                </div>
            @endif
        </div>
    </div>
</x-frontend-layout>
