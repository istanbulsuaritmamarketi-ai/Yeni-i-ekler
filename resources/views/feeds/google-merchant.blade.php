<?= '<?xml version="1.0" encoding="UTF-8"?>' ?>
<rss xmlns:g="http://base.google.com/ns/1.0" version="2.0">
    <channel>
        <title>{{ $settings['site_name'] ?? config('app.name', 'TazeBuketler.com') }}</title>
        <link>{{ url('/') }}</link>
        <description>{{ $settings['seo_description'] ?? 'Taze buket, en uygun çiçekler ve en uygun buketler aynı gün ücretsiz teslimatla TazeBuketler.com\'da.' }}</description>

        @php
            $ensureAbsUrl = static function (?string $raw): ?string {
                $val = trim((string) $raw);
                if ($val === '') {
                    return null;
                }
                if (str_starts_with($val, 'http://') || str_starts_with($val, 'https://')) {
                    return $val;
                }

                return url('/'.ltrim($val, '/'));
            };
        @endphp

        @foreach($products as $product)
            @php
                $rawTitle = trim((string) ($product->merchant_title ?: $product->name));
                $merchantTitle = mb_substr($rawTitle, 0, 150);
                $cleanDesc = trim(strip_tags($product->short_description ?: $product->description ?: $product->name));
                $cleanDesc = mb_substr($cleanDesc, 0, 4900);
                $mainImg = $ensureAbsUrl($product->image_path ? $product->image_url : '/images/placeholder-flower.svg?v=2');
                $lifestyleImg = $product->images->first(fn ($img) => str_contains((string) $img->image_path, 'studio-lifestyle/'));
                $lifestyleUrl = $lifestyleImg ? $ensureAbsUrl($lifestyleImg->image_url) : null;
                $customLabel0 = trim((string) ($product->merchant_custom_label ?: ($product->same_day_delivery ? 'Aynı Gün Teslimat' : 'Taze Çiçek')));
                $hasCampaign = ! empty($product->campaign_price) && (float) $product->campaign_price < (float) $product->price;
            @endphp
            <item>
                <g:id>{{ $product->id }}</g:id>
                <g:title><![CDATA[{{ $merchantTitle }}]]></g:title>
                <g:description><![CDATA[{{ $cleanDesc }}]]></g:description>
                <g:link>{{ route('product.show', $product->slug) }}</g:link>
                <g:image_link>{{ $mainImg }}</g:image_link>

                @if($lifestyleUrl && $lifestyleUrl !== $mainImg)
                    <g:lifestyle_image_link>{{ $lifestyleUrl }}</g:lifestyle_image_link>
                @endif

                @php $extraCount = 0; @endphp
                @foreach($product->images as $extraImg)
                    @php $extraUrl = $ensureAbsUrl($extraImg->image_url); @endphp
                    @if($extraUrl && $extraUrl !== $mainImg && $extraUrl !== $lifestyleUrl && $extraCount < 10)
                        <g:additional_image_link>{{ $extraUrl }}</g:additional_image_link>
                        @php $extraCount++; @endphp
                    @endif
                @endforeach

                <g:availability>{{ $product->in_stock ? 'in_stock' : 'out_of_stock' }}</g:availability>
                <g:price>{{ number_format((float) $product->price, 2, '.', '') }} TRY</g:price>

                @if($hasCampaign)
                    <g:sale_price>{{ number_format((float) $product->campaign_price, 2, '.', '') }} TRY</g:sale_price>
                @endif

                <g:brand><![CDATA[{{ $settings['site_name'] ?? config('app.name', 'TazeBuketler.com') }}]]></g:brand>
                <g:condition>new</g:condition>
                <g:google_product_category>{{ trim((string) ($product->merchant_category ?: '680')) }}</g:google_product_category>
                <g:product_type><![CDATA[{{ $product->category->name ?? 'Taze Çiçek Buketleri' }}]]></g:product_type>
                <g:identifier_exists>no</g:identifier_exists>
                <g:custom_label_0><![CDATA[{{ $customLabel0 }}]]></g:custom_label_0>
                <g:custom_label_1>{{ $hasCampaign ? 'İndirimli' : 'Standart' }}</g:custom_label_1>

                <g:shipping>
                    <g:country>TR</g:country>
                    <g:service>Aynı Gün Çiçek Kuryesi ile Teslimat</g:service>
                    <g:price>0.00 TRY</g:price>
                </g:shipping>
            </item>
        @endforeach
    </channel>
</rss>
