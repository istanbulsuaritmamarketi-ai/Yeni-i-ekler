@if(file_exists(public_path('images/logo-horizontal.png')))
    <img src="{{ asset('images/logo-horizontal.png') }}?v={{ @filemtime(public_path('images/logo-horizontal.png')) ?: 4 }}" alt="TazeBuketler.com" {{ $attributes->merge(['class' => 'h-14 w-auto object-contain']) }}>
@elseif(!empty($siteSettings['logo']))
    <img src="{{ asset('storage/' . $siteSettings['logo']) }}" alt="{{ config('app.name') }}" {{ $attributes->merge(['class' => 'h-14 w-auto object-contain']) }}>
@else
    <div {{ $attributes->merge(['class' => 'flex items-center gap-3']) }}>
        <img src="{{ asset('images/logo-badge.png') }}" class="w-12 h-12 rounded-2xl shadow-sm object-contain" alt="TazeBuketler.com">
        <div class="flex flex-col text-left">
            <span class="text-2xl font-black tracking-tight text-forest-700 whitespace-nowrap">Taze<span class="text-rose-600 font-extrabold italic">Buketler</span><span class="text-forest-600 text-sm font-bold">.com</span></span>
            <span class="text-[10px] text-slate-400 font-bold tracking-wider uppercase">
                Aynı Gün Taze Çiçek &amp; Hediye
            </span>
        </div>
    </div>
@endif
