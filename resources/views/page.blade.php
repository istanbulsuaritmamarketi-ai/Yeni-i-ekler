@php
    $plainPageDesc = trim(preg_replace('/\s+/', ' ', strip_tags($page->content)));
    $pageDesc = mb_strlen($plainPageDesc) >= 120
        ? Str::limit($plainPageDesc, 155, '')
        : Str::limit($page->title . ' — TazeBuketler.com müşteri bilgilendirme, sipariş güvencesi, aynı gün teslimat ve yasal haklar rehberi.', 155, '');
@endphp
<x-frontend-layout 
    :title="$page->title . ' — TazeBuketler.com'" 
    :description="$pageDesc">
    @php
        $hasHtmlContent = (string) $page->content !== strip_tags((string) $page->content);
        $legalCompany = trim((string) ($siteSettings['company_name'] ?? '')) ?: 'Yunus Uzar — TazeBuketler.com';
        $legalPhone = $siteSettings['phone'] ?? '+90 850 302 06 51';
        $legalEmail = $siteSettings['email'] ?? 'tazebuketler@gmail.com';
        $legalAddress = $siteSettings['address'] ?? 'Sultaniye Mah. Doğan Araslı Blv. No: 152 A, Esenyurt / İstanbul';
    @endphp
    <div class="bg-[#fbf9fa] py-10 sm:py-12 min-h-screen">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white surface-soft rounded-2xl overflow-hidden border border-slate-200/75 p-6 sm:p-10">
                <span class="inline-block text-[11px] font-black uppercase tracking-wider text-rose-600 mb-2">TazeBuketler.com Resmi Bilgilendirme</span>
                <h1 class="text-2xl sm:text-3xl font-black text-slate-900 mb-6 border-b border-slate-100 pb-4">{{ $page->title }}</h1>
                <div class="prose prose-slate max-w-none text-sm leading-relaxed text-slate-700 [&_h2]:text-lg [&_h2]:font-black [&_h2]:text-slate-900 [&_h2]:mt-6 [&_h2]:mb-2 [&_p]:mb-3">
                    @if($hasHtmlContent)
                        {!! $page->content !!}
                    @else
                        {!! nl2br(e($page->content)) !!}
                    @endif
                </div>

                <div class="mt-8 pt-6 border-t border-slate-200/80 grid grid-cols-1 sm:grid-cols-3 gap-4 bg-rose-50/50 rounded-2xl p-5 border">
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-wider text-slate-400 block">Satıcı / Veri Sorumlusu</span>
                        <span class="text-xs font-black text-slate-900">{{ $legalCompany }}</span>
                        <p class="text-[11px] text-slate-600 mt-1">{{ $legalAddress }}</p>
                    </div>
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-wider text-slate-400 block">Müşteri Hizmetleri &amp; WhatsApp</span>
                        <a href="tel:+{{ preg_replace('/\D+/', '', $legalPhone) }}" class="text-xs font-extrabold text-rose-600 hover:underline block mt-0.5">{{ $legalPhone }}</a>
                    </div>
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-wider text-slate-600 block">E-Posta İletişim</span>
                        <!--email_off--><a href="mailto:{{ $legalEmail }}" class="text-xs font-extrabold text-rose-700 hover:underline block mt-0.5">{{ $legalEmail }}</a><!--/email_off-->
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-center gap-3 text-xs font-bold text-slate-600">
                <a href="{{ route('page.show', 'mesafeli-satis-sozlesmesi') }}" class="px-3 py-1.5 rounded-full bg-white border border-slate-200 hover:border-rose-300 hover:text-rose-600 transition">Mesafeli Satış Sözleşmesi</a>
                <a href="{{ route('page.show', 'teslimat-ve-iade-sartlari') }}" class="px-3 py-1.5 rounded-full bg-white border border-slate-200 hover:border-rose-300 hover:text-rose-600 transition">Teslimat &amp; İade Koşulları</a>
                <a href="{{ route('page.show', 'kvkk-aydinlatma-metni') }}" class="px-3 py-1.5 rounded-full bg-white border border-slate-200 hover:border-rose-300 hover:text-rose-600 transition">KVKK Aydınlatma Metni</a>
                <a href="{{ route('page.show', 'gizlilik-ve-cerez-politikasi') }}" class="px-3 py-1.5 rounded-full bg-white border border-slate-200 hover:border-rose-300 hover:text-rose-600 transition">Gizlilik &amp; Çerez Politikası</a>
                <a href="{{ route('contact') }}" class="px-3 py-1.5 rounded-full bg-white border border-slate-200 hover:border-rose-300 hover:text-rose-600 transition">İletişim</a>
            </div>
        </div>
    </div>
</x-frontend-layout>
