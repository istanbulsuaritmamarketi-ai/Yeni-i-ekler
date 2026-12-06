@php
    $plainPostDesc = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($post->meta_description ?: $post->content))));
    $postDesc = mb_strlen($plainPostDesc) >= 120
        ? Str::limit($plainPostDesc, 155, '')
        : Str::limit($post->title . ' — Çiçek bakımı, vazo suyu yenileme ve taze buket hazırlık önerileri TazeBuketler.com rehberinde.', 155, '');
@endphp
<x-frontend-layout 
    :title="Str::limit($post->title, 42, '') . ' — TazeBuketler.com'" 
    :description="$postDesc"
    :image="$post->image ? asset('storage/' . $post->image) : asset('images/logo-badge.png')"
    ogType="article">
    <!-- Schema.org BlogPosting JSON-LD -->
    @php
        $blogSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $post->title,
            'image' => $post->image ? asset('storage/' . $post->image) : asset('images/logo-badge.png'),
            'datePublished' => $post->created_at->toIso8601String(),
            'dateModified' => $post->updated_at->toIso8601String(),
            'author' => [
                '@type' => 'Organization',
                'name' => 'TazeBuketler.com'
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => 'TazeBuketler.com'
            ],
            'description' => $postDesc
        ];
    @endphp
    <script type="application/ld+json">
    {!! json_encode($blogSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
    </script>

    <!-- Breadcrumb -->
    <div class="bg-rose-50/50 py-3 border-b border-rose-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <nav class="flex text-xs sm:text-sm text-slate-500 font-medium overflow-x-auto whitespace-nowrap">
                <a href="{{ route('home') }}" class="hover:text-rose-600">Ana Sayfa</a>
                <span class="mx-2">/</span>
                <a href="{{ route('blog.index') }}" class="hover:text-rose-600">Çiçek Rehberi</a>
                <span class="mx-2">/</span>
                <span class="text-slate-900 truncate">{{ $post->title }}</span>
            </nav>
        </div>
    </div>

    <!-- Makale İçeriği -->
    <div class="bg-white py-10 sm:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10">

                <!-- Sol Ana Makale -->
                <main class="lg:col-span-8">
                    <article>
                        <!-- Başlık & Meta -->
                        <header class="mb-8">
                            <div class="flex flex-wrap items-center gap-3 text-xs sm:text-sm text-slate-500 mb-3">
                                <span class="bg-rose-50 text-rose-700 font-semibold px-2.5 py-0.5 rounded-full border border-rose-100">
                                    <i class="fas fa-seedling mr-1 text-xs"></i> Çiçek Bakım Rehberi
                                </span>
                                <span><i class="far fa-calendar-alt mr-1"></i> {{ $post->created_at->translatedFormat('d F Y') }}</span>
                                <span><i class="far fa-clock mr-1"></i> {{ $post->estimated_reading_time }} dk okuma</span>
                                <span><i class="far fa-eye mr-1"></i> {{ $post->views_count }} görüntülenme</span>
                            </div>

                            <h1 class="text-2xl sm:text-4xl font-extrabold text-slate-900 leading-tight mb-4">
                                {{ $post->title }}
                            </h1>

                            @if($post->excerpt)
                                <p class="text-base sm:text-lg text-slate-600 leading-relaxed font-medium bg-rose-50/50 p-4 rounded-xl border-l-4 border-rose-600">
                                    {{ $post->excerpt }}
                                </p>
                            @endif
                        </header>

                        <!-- Kapak Görseli -->
                        @if($post->image)
                            <div class="mb-8 rounded-2xl overflow-hidden shadow-sm aspect-[16/9] bg-slate-100">
                                <img src="{{ asset('storage/' . $post->image) }}" alt="{{ $post->title }}" width="800" height="450" decoding="async" class="w-full h-full object-cover">
                            </div>
                        @endif

                        <!-- İçerik -->
                        <div class="prose prose-lg max-w-none text-slate-700 leading-relaxed space-y-4">
                            {!! $post->content !!}
                        </div>

                        <!-- Sosyal Paylaşım & CTA -->
                        <div class="mt-12 pt-6 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-4 bg-slate-50 p-6 rounded-2xl">
                            <div>
                                <h2 class="font-bold text-slate-900 text-sm">Bu çiçek rehberini paylaşın:</h2>
                                <p class="text-xs text-slate-500">Sevdiklerinizle taze çiçek bakım ipuçlarını paylaşabilirsiniz.</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <a href="https://api.whatsapp.com/send?text={{ urlencode($post->title . ' - ' . url()->current()) }}" target="_blank" rel="noopener" aria-label="WhatsApp ile Paylaş" class="w-10 h-10 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white flex items-center justify-center transition-colors">
                                    <i class="fab fa-whatsapp"></i>
                                </a>
                                <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url()->current()) }}" target="_blank" rel="noopener" aria-label="Facebook ile Paylaş" class="w-10 h-10 rounded-full bg-blue-600 hover:bg-blue-700 text-white flex items-center justify-center transition-colors">
                                    <i class="fab fa-facebook-f"></i>
                                </a>
                                <a href="https://twitter.com/intent/tweet?url={{ urlencode(url()->current()) }}&text={{ urlencode($post->title) }}" target="_blank" rel="noopener" aria-label="X ile Paylaş" class="w-10 h-10 rounded-full bg-slate-900 hover:bg-slate-800 text-white flex items-center justify-center transition-colors">
                                    <i class="fab fa-x-twitter"></i>
                                </a>
                            </div>
                        </div>

                        <!-- Hızlı Sipariş / Özel Buket Çağrısı -->
                        <div class="mt-8 bg-gradient-to-r from-rose-600 to-rose-800 text-white p-6 sm:p-8 rounded-2xl shadow-md flex flex-col sm:flex-row items-center justify-between gap-6">
                            <div>
                                <h2 class="text-xl font-bold mb-1">Aynı Gün Taze Çiçek Siparişi Vermek İster misiniz?</h2>
                                <p class="text-rose-100 text-sm">Fotoğraflı teslimat onayı ve mühürlü zarf kart notuyla sevdiklerinize hemen mutluluk gönderin.</p>
                            </div>
                            <div class="flex gap-3 whitespace-nowrap">
                                <a href="{{ route('products.index') }}" class="px-5 py-2.5 bg-white text-rose-700 font-bold text-sm rounded-xl hover:bg-rose-50 transition-colors shadow">
                                    Çiçekleri İncele
                                </a>
                                <a href="{{ route('custom-bouquet.index') }}" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm rounded-xl transition-colors shadow">
                                    Buket Tasarla
                                </a>
                            </div>
                        </div>
                    </article>
                </main>

                <!-- Sağ Kenar Çubuğu -->
                <aside class="lg:col-span-4 space-y-8">
                    <div class="bg-slate-50 rounded-2xl p-5 border border-rose-100 shadow-2xs">
                        <h2 class="font-black text-slate-900 text-xs uppercase tracking-wider mb-3 flex items-center gap-2">
                            <i class="fas fa-search text-rose-600"></i> Rehberde Ara
                        </h2>
                        <form action="{{ route('blog.index') }}" method="GET" class="relative">
                            <input type="text" name="search" placeholder="Çiçek bakımı veya konu ara..."
                                class="w-full text-xs py-2.5 pl-3.5 pr-10 border border-slate-200 rounded-xl bg-white focus:ring-rose-500 focus:border-rose-500 font-medium">
                            <button type="submit" aria-label="Rehberde ara" class="absolute right-1.5 top-1/2 -translate-y-1/2 w-7 h-7 bg-rose-600 text-white rounded-lg flex items-center justify-center hover:bg-rose-700 transition-colors cursor-pointer">
                                <i class="fas fa-search text-[10px]"></i>
                            </button>
                        </form>
                    </div>

                    @if(isset($featuredProducts) && $featuredProducts->count() > 0)
                        <div class="bg-slate-50 rounded-2xl p-6 border border-rose-100">
                            <h2 class="font-extrabold text-slate-900 text-base mb-4 flex items-center gap-2">
                                <i class="fas fa-star text-amber-500"></i> Popüler Çiçek Tasarımları
                            </h2>
                            <div class="space-y-4">
                                @foreach($featuredProducts as $item)
                                    <div class="flex gap-3 bg-white p-3 rounded-xl border border-slate-100 hover:border-rose-200 transition-all group">
                                        <a href="{{ route('product.show', $item->slug) }}" class="w-16 h-16 rounded-lg bg-slate-50 shrink-0 overflow-hidden flex items-center justify-center">
                                            <img src="{{ $item->image_url }}" alt="{{ $item->name }}" width="64" height="64" loading="lazy" decoding="async" class="w-full h-full object-contain">
                                        </a>
                                        <div class="flex-1 min-w-0">
                                            <h3 class="text-xs font-bold text-slate-900 truncate group-hover:text-rose-600">
                                                <a href="{{ route('product.show', $item->slug) }}">{{ $item->name }}</a>
                                            </h3>
                                            <div class="mt-1 text-sm font-extrabold text-rose-600">
                                                ₺{{ number_format($item->effective_price ?? $item->price, 0, ',', '.') }}
                                            </div>
                                            <a href="{{ route('product.show', $item->slug) }}" class="text-[11px] text-slate-500 hover:text-rose-600 font-semibold inline-flex items-center gap-1 mt-1">
                                                İncele <i class="fas fa-chevron-right text-[9px]"></i>
                                            </a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if(isset($recentPosts) && $recentPosts->count() > 0)
                        <div class="bg-slate-50 rounded-2xl p-6 border border-rose-100">
                            <h2 class="font-extrabold text-slate-900 text-base mb-4 flex items-center gap-2">
                                <i class="fas fa-book-reader text-rose-600"></i> Diğer Çiçek Rehberleri
                            </h2>
                            <ul class="divide-y divide-slate-100">
                                @foreach($recentPosts as $rPost)
                                    <li class="py-3 first:pt-0 last:pb-0">
                                        <a href="{{ route('blog.show', $rPost->slug) }}" class="group block">
                                            <h3 class="text-sm font-semibold text-slate-800 group-hover:text-rose-600 transition-colors leading-snug">
                                                {{ $rPost->title }}
                                            </h3>
                                            <div class="text-[11px] text-slate-400 mt-1 flex items-center gap-2">
                                                <span>{{ $rPost->created_at->translatedFormat('d M Y') }}</span>
                                                <span>•</span>
                                                <span>{{ $rPost->estimated_reading_time }} dk</span>
                                            </div>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </aside>

            </div>
        </div>
    </div>
</x-frontend-layout>
