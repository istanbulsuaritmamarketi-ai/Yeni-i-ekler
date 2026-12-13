<x-frontend-layout title="Sipariş Devam Seçimi — TazeBuketler">
    <div class="bg-slate-50 min-h-[70vh] py-10 sm:py-14">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="text-center mb-8">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-rose-50 text-rose-700 border border-rose-200 rounded-sm text-[11px] font-black uppercase tracking-wider mb-3">
                    <i class="fas fa-lock"></i> Güvenli Sipariş Adımı
                </span>
                <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">Nasıl Devam Etmek İstersiniz?</h1>
                <p class="text-sm text-slate-500 mt-1.5">Üye girişi yapabilir veya üye olmadan saniyeler içinde siparişinizi tamamlayabilirsiniz.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-stretch">

                <!-- MİSAFİR OLARAK DEVAM ET (ÖNERİLEN / HIZLI) -->
                <div class="bg-white border-2 border-rose-600 rounded-md p-6 sm:p-8 shadow-sm flex flex-col justify-between relative">
                    <span class="absolute -top-3 left-6 px-2.5 py-0.5 bg-rose-600 text-white text-[10px] font-black uppercase tracking-wider rounded-sm">
                        En Hızlı Yöntem
                    </span>

                    <div>
                        <div class="w-11 h-11 rounded-sm bg-rose-50 text-rose-600 flex items-center justify-center text-lg mb-4 border border-rose-100">
                            <i class="fas fa-bolt"></i>
                        </div>
                        <h2 class="text-xl font-black text-slate-900 mb-2">Üye Olmadan Devam Et</h2>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed mb-5">
                            Hesap oluşturmanıza gerek kalmadan alıcı, teslimat ve kart notu bilgilerinizi girerek siparişinizi hemen tamamlayın.
                        </p>

                        <ul class="space-y-2.5 text-xs text-slate-600 mb-6">
                            <li class="flex items-center gap-2">
                                <i class="fas fa-check text-emerald-600 text-[11px]"></i>
                                <span>Sipariş numaranızla 7/24 canlı kurye & fotoğraf takibi</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <i class="fas fa-check text-emerald-600 text-[11px]"></i>
                                <span>Hazırlanan çiçeğin WhatsApp & SMS ile fotoğraf onayı</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <i class="fas fa-check text-emerald-600 text-[11px]"></i>
                                <span>256-bit SSL korumalı PayTR ile güvenli kart &amp; taksit ödemesi</span>
                            </li>
                        </ul>
                    </div>

                    <form action="{{ route('checkout.guest') }}" method="POST">
                        @csrf
                        <button type="submit"
                                class="w-full py-3.5 px-5 bg-rose-600 hover:bg-rose-700 text-white font-black text-sm rounded-sm transition cursor-pointer flex items-center justify-center gap-2 shadow-xs">
                            <span>Üye Olmadan Devam Et</span>
                            <i class="fas fa-arrow-right text-xs"></i>
                        </button>
                    </form>
                </div>

                <!-- ÜYE GİRİŞİ / ÜYE OL -->
                <div class="bg-white border border-slate-200 rounded-md p-6 sm:p-8 shadow-2xs flex flex-col justify-between">
                    <div>
                        <div class="w-11 h-11 rounded-sm bg-emerald-50 text-emerald-700 flex items-center justify-center text-lg mb-4 border border-emerald-100">
                            <i class="fas fa-user-check"></i>
                        </div>
                        <h2 class="text-xl font-black text-slate-900 mb-2">Giriş Yap / Üye Ol</h2>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed mb-5">
                            Hesabınıza giriş yaparak kayıtlı adreslerinizi kullanabilir, geçmiş siparişlerinizi ve özel gün hatırlatmalarınızı yönetebilirsiniz.
                        </p>

                        @if(Route::has('login'))
                            <form action="{{ route('login') }}" method="POST" class="space-y-3 mb-5">
                                @csrf
                                <input type="hidden" name="redirect_to" value="checkout">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">E-posta Adresi</label>
                                    <input type="email" name="email" required value="{{ old('email') }}"
                                           placeholder="ornek@eposta.com"
                                           class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-sm focus:border-emerald-700 focus:ring-0">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Şifre</label>
                                    <input type="password" name="password" required
                                           placeholder="••••••••"
                                           class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-sm focus:border-emerald-700 focus:ring-0">
                                </div>
                                <button type="submit"
                                        class="w-full py-3 px-4 bg-emerald-800 hover:bg-emerald-900 text-white font-bold text-sm rounded-sm transition cursor-pointer">
                                    Giriş Yap ve Devam Et
                                </button>
                            </form>
                        @endif
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex items-center justify-between text-xs">
                        <a href="{{ route('cart.index') }}" class="font-bold text-slate-500 hover:text-slate-800 transition">
                            ← Sepete Dön
                        </a>
                        @if(Route::has('register'))
                            <a href="{{ route('register') }}" class="font-black text-emerald-700 hover:underline">
                                Yeni Üyelik Oluştur →
                            </a>
                        @endif
                    </div>
                </div>

            </div>

        </div>
    </div>
</x-frontend-layout>
