<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Customer;
use App\Models\FeatureFlag;
use App\Models\Gift;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Region;
use App\Models\Setting;
use App\Services\DeliveryScheduleService;
use App\Services\PayTRService;
use App\Services\RegionShippingService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index()
    {
        $cart = session()->get('cart', []);
        $couponData = session()->get('coupon', null);
        $flowerDelivery = session()->get('flower_delivery', []);

        $subtotal = 0;
        foreach ($cart as $item) {
            $subtotal += $item['price'] * $item['quantity'];
        }

        $discount = 0;
        if ($couponData && ! empty($cart)) {
            $coupon = Coupon::where('code', $couponData['code'])->first();
            if ($coupon && $coupon->isValidForAmount($subtotal)) {
                $discount = $coupon->calculateDiscount($subtotal);
            } else {
                session()->forget('coupon');
                $couponData = null;
            }
        }

        $selectedRegion = Region::resolveSelectedFromSession();
        $shippingMeta = RegionShippingService::shippingMetaForRegion($selectedRegion, (float) $subtotal);
        $regionShippingFee = $selectedRegion ? (float) $shippingMeta['fee'] : 0.0;
        $total = max(0, $subtotal - $discount + $regionShippingFee);
        $upsellProducts = Product::where('is_active', true)
            ->whereHas('category', fn ($q) => $q->where('slug', 'cikolata-ve-hediye-eslikcileri'))
            ->whereNotIn('id', collect($cart)->pluck('id')->filter()->unique()->values()->all())
            ->take(4)
            ->get();

        return view('cart.index', compact(
            'cart',
            'subtotal',
            'discount',
            'total',
            'couponData',
            'flowerDelivery',
            'upsellProducts',
            'selectedRegion',
            'shippingMeta',
            'regionShippingFee'
        ));
    }

    public function add(Request $request, $id)
    {
        if (! FeatureFlag::enabled('online_sales', true)) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Online sipariş alımı şu an kapalıdır. Çok yakında hizmetinizdeyiz.'], 403);
            }

            $targetProduct = Product::find($id);

            return ($targetProduct
                ? redirect()->route('product.show', $targetProduct->slug)
                : redirect()->route('cart.index'))
                ->with('error', 'Online sipariş alımı şu an geçici olarak kapalıdır. Çok yakında hizmetinizdeyiz.');
        }

        $product = Product::findOrFail($id);
        if (! $product->in_stock) {
            $msg = 'Bu tasarım geçici olarak tükenmiştir. Alternatif tasarımlarımızı inceleyebilirsiniz.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return $this->redirectToProductOrSource($request, $product)->with('error', $msg);
        }

        if ($request->filled('region_id')) {
            $regionAllowed = Region::where('id', $request->input('region_id'))
                ->where('is_active', true)
                ->exists();
            if (! $regionAllowed) {
                $regionErr = 'Seçilen ilçe şu anda teslimata ve siparişe kapalıdır.';
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => $regionErr], 422);
                }

                return $this->redirectToProductOrSource($request, $product)->withInput()->with('error', $regionErr)->withErrors(['region_id' => $regionErr]);
            }
        }

        if ($scheduleError = DeliveryScheduleService::validateSelection(
            $request->input('delivery_date'),
            $request->input('delivery_time_slot'),
            (bool) ($product->same_day_delivery ?? true)
        )) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $scheduleError], 422);
            }

            return $this->redirectToProductOrSource($request, $product)->withInput()->with('error', $scheduleError)->withErrors(['delivery_time_slot' => $scheduleError]);
        }

        $cart = session()->get('cart', []);
        $quantity = max(1, (int) $request->input('quantity', 1));
        $selectedVariant = $product->resolveVariant($request->input('variant_key'));

        if ($selectedVariant) {
            $cartKey = $product->id.'-'.$selectedVariant['key'];
            $itemName = $product->name.' ('.$selectedVariant['label'].')';
            $unitPrice = $selectedVariant['effective_price'];
            $originalPrice = $selectedVariant['price'];
            $campaignPrice = $selectedVariant['campaign_price'];
            $itemOptions = [
                'variant_key' => $selectedVariant['key'],
                'variant_label' => $selectedVariant['label'],
                'variant_subtitle' => $selectedVariant['subtitle'] ?? '',
            ];
        } else {
            $cartKey = (string) $product->id;
            $itemName = $product->name;
            $unitPrice = $product->effective_price;
            $originalPrice = $product->price;
            $campaignPrice = $product->campaign_price;
            $itemOptions = null;
        }

        if (isset($cart[$cartKey])) {
            $cart[$cartKey]['quantity'] += $quantity;
        } else {
            $cart[$cartKey] = [
                'id' => $product->id,
                'name' => $itemName,
                'price' => $unitPrice,
                'original_price' => $originalPrice,
                'campaign_price' => $campaignPrice,
                'quantity' => $quantity,
                'image' => $product->image_path,
                'slug' => $product->slug,
                'options' => $itemOptions,
            ];
        }

        // Çiçek teslimat ve kart notu tercihlerini oturumda sakla
        if (
            $request->filled('region_id')
            || $request->filled('delivery_date')
            || $request->filled('card_note')
            || $request->filled('delivery_time_slot')
            || $request->filled('recipient_district')
            || $request->filled('display_label')
            || $request->filled('full_address')
        ) {
            $flowerDelivery = session()->get('flower_delivery', []);
            $resolvedLabel = $request->input('display_label') ?: $request->input('recipient_district');
            $flowerDelivery = array_merge($flowerDelivery, array_filter([
                'region_id' => $request->input('region_id'),
                'delivery_date' => $request->input('delivery_date'),
                'delivery_time_slot' => $request->input('delivery_time_slot'),
                'recipient_district' => $resolvedLabel,
                'neighborhood' => $request->input('neighborhood'),
                'full_address' => $request->input('full_address'),
                'card_note' => $request->input('card_note'),
                'card_template_id' => $request->input('card_template_id'),
                'sender_name' => $request->input('sender_name'),
                'is_anonymous' => $request->boolean('is_anonymous'),
            ], fn ($v) => ! is_null($v) && $v !== ''));
            session()->put('flower_delivery', $flowerDelivery);
        }

        // Çapraz satış (Upsell) ürünlerini sepete ekle
        if ($request->has('upsell_products') && is_array($request->upsell_products)) {
            foreach ($request->upsell_products as $upsellId) {
                $upsellProd = Product::find($upsellId);
                if ($upsellProd) {
                    if (isset($cart[$upsellProd->id])) {
                        $cart[$upsellProd->id]['quantity']++;
                    } else {
                        $cart[$upsellProd->id] = [
                            'id' => $upsellProd->id,
                            'name' => $upsellProd->name,
                            'price' => $upsellProd->effective_price,
                            'original_price' => $upsellProd->price,
                            'campaign_price' => $upsellProd->campaign_price,
                            'quantity' => 1,
                            'image' => $upsellProd->image_path,
                            'slug' => $upsellProd->slug,
                            'is_upsell' => true,
                        ];
                    }
                }
            }
        }

        session()->put('cart', $cart);

        if ($request->ajax() || $request->wantsJson()) {
            $totalQuantity = array_sum(array_map(fn ($row) => (int) ($row['quantity'] ?? 1), $cart));

            return response()->json([
                'status' => 'success',
                'message' => 'Ürün sepete eklendi!',
                'cartCount' => $totalQuantity,
                'cartUrl' => route('cart.index'),
                'cart' => $cart,
            ]);
        }

        if ($request->input('redirect_to') === 'checkout') {
            if (! auth()->check() && ! session('checkout_guest')) {
                return redirect()->route('checkout.gate');
            }

            return redirect()->route('checkout');
        }

        return redirect()->route('cart.index')->with('success', 'Ürün sepete eklendi!');
    }

    public function update(Request $request, $id)
    {
        $cart = session()->get('cart', []);
        $action = $request->input('action');

        if (isset($cart[$id])) {
            if ($action === 'increase') {
                $cart[$id]['quantity']++;
            } elseif ($action === 'decrease') {
                $cart[$id]['quantity']--;
                if ($cart[$id]['quantity'] <= 0) {
                    unset($cart[$id]);
                }
            } elseif ($request->has('quantity')) {
                $qty = (int) $request->input('quantity');
                if ($qty > 0) {
                    $cart[$id]['quantity'] = $qty;
                } else {
                    unset($cart[$id]);
                }
            }
            session()->put('cart', $cart);
        }

        return redirect()->route('cart.index')->with('success', 'Sepet güncellendi.');
    }

    public function remove($id)
    {
        $cart = session()->get('cart', []);
        if (isset($cart[$id])) {
            unset($cart[$id]);
            session()->put('cart', $cart);
        }

        return redirect()->route('cart.index')->with('success', 'Ürün sepetten kaldırıldı.');
    }

    public function clear()
    {
        session()->forget(['cart', 'coupon', 'flower_delivery']);

        return redirect()->route('cart.index')->with('success', 'Sepetiniz temizlendi.');
    }

    public function applyCoupon(Request $request)
    {
        $request->validate([
            'code' => 'required|string',
        ]);

        $cart = session()->get('cart', []);
        if (empty($cart)) {
            return back()->with('error', 'Sepetiniz boşken kupon uygulayamazsınız.');
        }

        $subtotal = 0;
        foreach ($cart as $item) {
            $subtotal += $item['price'] * $item['quantity'];
        }

        $code = strtoupper(trim($request->code));
        $coupon = Coupon::where('code', $code)->first();

        if (! $coupon) {
            return back()->with('error', 'Geçersiz veya bulunamayan kupon kodu.');
        }

        if (! $coupon->isValidForAmount($subtotal)) {
            if ($coupon->min_order_amount > $subtotal) {
                return back()->with('error', "Bu kuponu kullanabilmek için sepet tutarınız en az {$coupon->min_order_amount} TL olmalıdır.");
            }
            if ($coupon->expires_at && $coupon->expires_at->isPast()) {
                return back()->with('error', 'Bu kuponun kullanım süresi dolmuştur.');
            }
            if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
                return back()->with('error', 'Bu kupon maksimum kullanım limitine ulaşmıştır.');
            }

            return back()->with('error', 'Kupon şu anda kullanılamıyor.');
        }

        $discount = $coupon->calculateDiscount($subtotal);

        session()->put('coupon', [
            'code' => $coupon->code,
            'type' => $coupon->type,
            'value' => $coupon->value,
            'discount' => $discount,
        ]);

        return back()->with('success', "Tebrikler! \"{$coupon->code}\" kuponu uygulandı ve {$discount} TL indirim kazandınız.");
    }

    public function removeCoupon()
    {
        session()->forget('coupon');

        return back()->with('success', 'Kupon sepetten kaldırıldı.');
    }

    public function checkoutGate()
    {
        if (! FeatureFlag::enabled('online_sales', true)) {
            return redirect()->route('cart.index')->with('error', 'Online sipariş alımı şu an geçici olarak kapalıdır. Çok yakında hizmetinizdeyiz.');
        }

        $cart = session()->get('cart', []);
        if (empty($cart)) {
            return redirect()->route('cart.index')
                ->with('error', 'Sepetinizde henüz ürün bulunmuyor veya oturum süreniz yenilendi. Lütfen ürününüzü sepete ekleyip devam edin.');
        }

        if (auth()->check() || session('checkout_guest')) {
            return redirect()->route('checkout');
        }

        return view('cart.gate');
    }

    public function continueAsGuest()
    {
        session(['checkout_guest' => true]);

        return redirect()->route('checkout');
    }

    public function checkout(Request $request)
    {
        if (! FeatureFlag::enabled('online_sales', true)) {
            return redirect()->route('cart.index')->with('error', 'Online sipariş alımı şu an geçici olarak kapalıdır. Çok yakında hizmetinizdeyiz.');
        }

        $cart = session()->get('cart', []);
        if (empty($cart) && $request->filled('retry')) {
            $retryOrder = Order::with('items.product')
                ->where('order_number', trim((string) $request->input('retry')))
                ->first();

            if ($retryOrder && ! $retryOrder->resolvePaymentSummary()['is_paid']) {
                $restoredCart = $this->restoreCartFromOrder($retryOrder);
                if (! empty($restoredCart)) {
                    $cart = $restoredCart;
                    session()->put('cart', $cart);
                    session(['checkout_guest' => true]);
                }
            }
        }

        if (empty($cart)) {
            return redirect()->route('cart.index')
                ->with('error', 'Sepetinizde henüz ürün bulunmuyor veya oturum süreniz yenilendi. Sipariş vermek istediğiniz ürünü sepete ekleyebilirsiniz.');
        }

        if (! auth()->check() && ! session('checkout_guest')) {
            return redirect()->route('checkout.gate');
        }

        $couponData = session()->get('coupon', null);
        $subtotal = 0;
        foreach ($cart as $item) {
            $subtotal += $item['price'] * $item['quantity'];
        }
        $discount = 0;
        if ($couponData) {
            $coupon = Coupon::where('code', $couponData['code'])->first();
            if ($coupon && $coupon->isValidForAmount($subtotal)) {
                $discount = $coupon->calculateDiscount($subtotal);
            }
        }
        $total = max(0, $subtotal - $discount);

        $regions = Region::where('is_active', true)->orderBy('city')->orderBy('name')->get();
        $flowerDelivery = session()->get('flower_delivery', []);
        $selectedRegion = ! empty($flowerDelivery['region_id'])
            ? Region::where('is_active', true)->find($flowerDelivery['region_id'])
            : null;
        $upsellGifts = Gift::active()->get();
        $readyNotes = $this->getReadyNotes();

        $timeSlots = DeliveryScheduleService::slotLabels();
        $cartAllowsSameDay = $this->cartAllowsSameDayDelivery($cart);
        $checkoutScheduleConfig = DeliveryScheduleService::clientConfig($cartAllowsSameDay);
        $resolvedCheckoutSchedule = DeliveryScheduleService::resolveDefaultSchedule(
            old('delivery_date', $flowerDelivery['delivery_date'] ?? null),
            old('delivery_time_slot', $flowerDelivery['delivery_time_slot'] ?? null),
            $cartAllowsSameDay,
            null,
            true
        );

        $expressCourierActive = (bool) Setting::get('express_courier_active', '1');
        $expressCourierFee = (float) Setting::get('express_courier_fee', '150');
        $expressCourierTitle = Setting::get('express_courier_title', 'VIP Hızlı Kurye (60-90 Dk)');
        $expressCourierSubtitle = Setting::get('express_courier_subtitle', 'Öncelikli atölye hazırlığı & ekspres motorlu kurye');

        $regionShippingSlogan = RegionShippingService::slogan();
        $regionShippingDescription = RegionShippingService::description();
        $maxShippingThreshold = RegionShippingService::maxActiveThreshold();
        $hasAnyPaidActiveRegion = RegionShippingService::hasAnyPaidActiveRegion();

        $publicCoupons = Coupon::where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->where(function ($q) {
                $q->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit');
            })
            ->orderBy('min_order_amount')
            ->get();

        return view('cart.checkout', compact(
            'cart',
            'regions',
            'selectedRegion',
            'upsellGifts',
            'readyNotes',
            'subtotal',
            'discount',
            'total',
            'couponData',
            'flowerDelivery',
            'timeSlots',
            'checkoutScheduleConfig',
            'resolvedCheckoutSchedule',
            'expressCourierActive',
            'expressCourierFee',
            'expressCourierTitle',
            'expressCourierSubtitle',
            'regionShippingSlogan',
            'regionShippingDescription',
            'maxShippingThreshold',
            'hasAnyPaidActiveRegion',
            'publicCoupons'
        ));
    }

    public function processCheckout(Request $request)
    {
        if (! FeatureFlag::enabled('online_sales', true)) {
            return redirect()->route('cart.index')->with('error', 'Online sipariş alımı şu an geçici olarak kapalıdır. Çok yakında hizmetinizdeyiz.');
        }

        $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:255',
            'address' => 'required|string',
            'region_id' => [
                'required',
                \Illuminate\Validation\Rule::exists('regions', 'id')->where('is_active', true),
            ],
            'recipient_name' => 'nullable|string|max:255',
            'recipient_phone' => 'nullable|string|max:255',
            'recipient_institution' => 'nullable|string|max:255',
            'delivery_date' => 'nullable|string',
            'delivery_time_slot' => 'nullable|string',
            'card_note' => 'nullable|string|max:1000',
            'delivery_type' => 'nullable|string|in:standard,express',
            'is_express_courier' => 'nullable|boolean',
            'payment_method' => 'nullable|string|in:paytr',
            'selected_gifts' => 'nullable|array',
            'selected_gifts.*' => 'integer|exists:gifts,id',
            'billing_type' => 'nullable|string|in:individual,corporate',
            'company_name' => 'nullable|string|max:255',
            'tax_office' => 'nullable|string|max:255',
            'tax_number' => 'nullable|string|max:50',
            'billing_address' => 'nullable|string|max:500',
            'customer_email' => 'nullable|email|max:255',
            'card_occasion' => 'nullable|string|max:100',
        ], [
            'region_id.exists' => 'Seçilen ilçe için şu anda teslimat hizmeti verilmemektedir.',
        ]);

        $cart = session()->get('cart', []);
        if (empty($cart)) {
            return redirect()->route('cart.index')
                ->with('error', 'Sepetiniz boş veya oturumunuz yenilendi. Lütfen sepetinizi kontrol edip ödemeye tekrar geçin.');
        }

        $cartAllowsSameDay = $this->cartAllowsSameDayDelivery($cart);

        if ($scheduleError = DeliveryScheduleService::validateSelection(
            $request->input('delivery_date'),
            $request->input('delivery_time_slot'),
            $cartAllowsSameDay
        )) {
            return redirect()->route('checkout')->withInput()->withErrors(['delivery_time_slot' => $scheduleError]);
        }

        // Calculate total amount and total cost
        $subtotal = 0;
        $totalCost = 0;
        foreach ($cart as $item) {
            $subtotal += $item['price'] * $item['quantity'];

            $product = Product::find($item['id']);
            if ($product && $product->cost_price) {
                $totalCost += $product->cost_price * $item['quantity'];
            }
        }

        // Ek Ürünler (Hediye & Çikolata & Balon)
        $selectedGiftIds = $request->input('selected_gifts', []);
        $selectedGifts = ! empty($selectedGiftIds)
            ? Gift::active()->whereIn('id', $selectedGiftIds)->get()
            : collect();
        foreach ($selectedGifts as $gift) {
            $subtotal += (float) $gift->price;
        }

        // Apply coupon if exists
        $couponData = session()->get('coupon', null);
        $discount = 0;
        $couponCode = null;
        if ($couponData) {
            $coupon = Coupon::where('code', $couponData['code'])->first();
            if ($coupon && $coupon->isValidForAmount($subtotal)) {
                $discount = $coupon->calculateDiscount($subtotal);
                $couponCode = $coupon->code;
                $coupon->increment('used_count');
            }
        }

        // Bölge Gönderim Ücreti + VIP Hızlı Kurye Hesaplama
        $selectedRegion = Region::where('is_active', true)->findOrFail($request->region_id);
        $regionShippingFee = $selectedRegion->calculateShippingFee((float) $subtotal);
        $regionCourierCost = round((float) ($selectedRegion->courier_cost ?? 0), 2);

        $isExpressCourier = $request->input('delivery_type') === 'express' || $request->boolean('is_express_courier');
        $expressActive = (bool) Setting::get('express_courier_active', '1');
        $deliveryFee = 0;
        $expressTitle = Setting::get('express_courier_title', 'VIP Hızlı Kurye (60-90 Dk)');

        if ($isExpressCourier && $expressActive) {
            $deliveryFee = (float) Setting::get('express_courier_fee', 150);
        }

        $totalAmount = max(0, $subtotal - $discount + $regionShippingFee + $deliveryFee);

        // Handle Customer
        $cleanPhone = preg_replace('/[^0-9]/', '', $request->customer_phone);
        $customer = Customer::where('phone', $request->customer_phone)
            ->orWhere('phone', $cleanPhone)
            ->first();

        if ($customer) {
            $customer->update([
                'name' => $request->customer_name ?: $customer->name,
                'address' => $request->address ?: $customer->address,
                'region_id' => $request->region_id ?: $customer->region_id,
            ]);
        } else {
            $customer = Customer::create([
                'name' => $request->customer_name,
                'phone' => $request->customer_phone,
                'email' => $request->input('customer_email'),
                'address' => $request->address,
                'region_id' => $request->region_id,
            ]);
        }

        $utmData = session('utm_data', []);
        if (empty($utmData) && $request->filled('tb_attribution')) {
            $clientAttr = json_decode((string) $request->input('tb_attribution'), true);
            if (is_array($clientAttr)) {
                $utmData = $clientAttr;
            }
        }
        $landingChannel = $utmData['landing_channel'] ?? \App\Services\TrackingService::classifyChannel(
            $utmData,
            parse_url((string) $request->headers->get('referer'), PHP_URL_HOST) ?: null,
            $request->getHost()
        );
        $flowerSession = session('flower_delivery', []);

        $resolvedSchedule = DeliveryScheduleService::resolveDefaultSchedule(
            $request->input('delivery_date') ?: ($flowerSession['delivery_date'] ?? null),
            $request->input('delivery_time_slot') ?: ($flowerSession['delivery_time_slot'] ?? null),
            $cartAllowsSameDay,
            null,
            true
        );
        $deliveryDate = $resolvedSchedule['date'];
        $deliveryTimeSlot = $resolvedSchedule['slot'];
        $recipientName = $request->input('recipient_name') ?: $request->customer_name;
        $recipientPhone = $request->input('recipient_phone') ?: $request->customer_phone;
        $recipientInstitution = trim((string) $request->input('recipient_institution', ''));
        $fullAddress = $recipientInstitution !== ''
            ? "Kurum/Yer: {$recipientInstitution} — {$request->address}"
            : $request->address;
        $cardNote = $request->input('card_note') ?: ($flowerSession['card_note'] ?? null);
        $senderName = $request->input('sender_name') ?: ($flowerSession['sender_name'] ?? $request->customer_name);
        $isAnonymous = $request->boolean('is_anonymous') ?: ($flowerSession['is_anonymous'] ?? false);

        $notes = $request->notes;
        if ($recipientInstitution !== '') {
            $notes = ($notes ? $notes.' | ' : '')."🏢 Kurum/Bölüm: {$recipientInstitution}";
        }
        if ($regionShippingFee > 0) {
            $notes = ($notes ? $notes.' | ' : '').'🚚 [Bölge Gönderim Ücreti ('.$selectedRegion->name.'): +'.$regionShippingFee.' TL]';
        }
        if ($deliveryFee > 0) {
            $notes = ($notes ? $notes.' | ' : '')."⚡ [{$expressTitle} (+{$deliveryFee} TL)]";
        }
        if ($couponCode) {
            $notes = ($notes ? $notes.' | ' : '')."Kupon: {$couponCode} (-{$discount} TL)";
        }
        if ($cardNote) {
            $occasionLabel = $request->filled('card_occasion') ? ' ['.$request->input('card_occasion').']' : '';
            $notes = ($notes ? $notes.' | ' : '')."🌸 Kart Notu{$occasionLabel}: \"{$cardNote}\"";
        }
        if ($isAnonymous) {
            $notes = ($notes ? $notes.' | ' : '')." [İsim Gizli Gönderim]";
        }
        if ($selectedGifts->isNotEmpty()) {
            $giftLabels = $selectedGifts->map(fn ($g) => $g->name.' (+'.number_format((float) $g->price, 0, ',', '.').' TL)')->implode(', ');
            $notes = ($notes ? $notes.' | ' : '')."🎁 Ek Ürünler: {$giftLabels}";
        }
        if ($request->input('billing_type') === 'corporate' && $request->filled('company_name')) {
            $notes = ($notes ? $notes.' | ' : '').'🧾 Kurumsal Fatura: '.$request->input('company_name')
                .' (VD: '.$request->input('tax_office').', VKN/TCKN: '.$request->input('tax_number').')';
        }

        // Özel Tasarım Buket Reçetesini Sipariş Notlarına Ekle (Atölye, fiş ve kurye için)
        foreach ($cart as $item) {
            if (!empty($item['is_custom_bouquet']) && !empty($item['options']['summary'])) {
                $notes = ($notes ? $notes . " | \n" : '') . "🌸 [ÖZEL BUKET REÇETESİ]: " . $item['options']['summary'];
                if (!empty($item['options']['instructions'])) {
                    $notes .= " (Müşteri Notu: " . $item['options']['instructions'] . ")";
                }
            }
        }

        $districtName = $selectedRegion ? $selectedRegion->name : null;

        $paymentMethod = 'paytr';
        $isPayTR = true;
        $orderStatus = 'Ödeme Bekliyor (PayTR)';

        $order = Order::create([
            'order_number' => 'ORD'.strtoupper(uniqid()),
            'customer_id' => $customer->id,
            'customer_name' => $request->customer_name,
            'customer_phone' => $request->customer_phone,
            'address' => $fullAddress,
            'region_id' => $request->region_id,
            'recipient_name' => $recipientName,
            'recipient_phone' => $recipientPhone,
            'recipient_district' => $districtName,
            'delivery_date' => $deliveryDate,
            'delivery_time_slot' => $deliveryTimeSlot,
            'delivery_fee' => $deliveryFee,
            'region_shipping_fee' => $regionShippingFee,
            'region_courier_cost' => $regionCourierCost,
            'card_note' => $cardNote,
            'sender_name' => $senderName,
            'is_anonymous' => $isAnonymous,
            'payment_method' => $paymentMethod,
            'payment_status' => 'pending',
            'paid_at' => null,
            'total_amount' => $totalAmount,
            'total_cost' => $totalCost,
            'status' => $orderStatus,
            'wants_service' => false,
            'notes' => $notes,
            'utm_source' => $utmData['utm_source'] ?? null,
            'utm_medium' => $utmData['utm_medium'] ?? null,
            'utm_campaign' => $utmData['utm_campaign'] ?? null,
            'utm_content' => $utmData['utm_content'] ?? null,
            'gclid' => $utmData['gclid'] ?? ($utmData['wbraid'] ?? ($utmData['gbraid'] ?? null)),
            'utm_term' => $utmData['utm_term'] ?? null,
            'landing_channel' => $landingChannel,
            'customer_ip' => $request->ip(),
            'customer_user_agent' => $request->userAgent(),
            'kvkk_accepted_at' => now(),
            'contract_accepted_at' => now(),
        ]);

        foreach ($cart as $item) {
            $itemType = 'product';
            if (isset($item['is_upsell']) && $item['is_upsell']) {
                $itemType = 'upsell';
            } elseif (isset($item['is_custom_bouquet']) && $item['is_custom_bouquet']) {
                $itemType = 'custom_bouquet';
            }

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $item['id'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['price'],
                'item_type' => $itemType,
                'options' => $item['options'] ?? null,
            ]);
        }

        // PayTR ile Kredi Kartı Ödemesi
        if ($isPayTR) {
            $payTRService = app(PayTRService::class);
            if ($payTRService->isEnabled()) {
                $paytrResult = $payTRService->createPaymentUrl($order, $cart, $request->ip());

                if ($paytrResult['status'] === 'success') {
                    // Sepeti ödeme tamamlanmadan silme: müşteri PayTR ekranından geri döner veya hata alırsa ana sayfaya düşmeden devam edebilsin
                    session()->put('pending_paytr_order', $order->order_number);

                    return redirect()->away($paytrResult['payment_url']);
                }

                $order->items()->delete();
                $order->delete();

                return redirect()->route('checkout')->withInput()->with('error', 'PayTR ödeme sayfası başlatılamadı: ' . ($paytrResult['reason'] ?? 'Lütfen bilgilerinizi kontrol edip tekrar deneyin.'));
            }
        }

        try {
            app(\App\Services\NetgsmWhatsappService::class)->notifyOrderCreated($order);
        } catch (\Throwable) {
        }

        session()->forget(['cart', 'coupon', 'flower_delivery', 'pending_paytr_order']);

        return redirect()->route('cart.success', $order->order_number);
    }

    public function success(Order $order)
    {
        session()->forget(['cart', 'coupon', 'flower_delivery', 'pending_paytr_order']);
        $order->loadMissing('items.product');

        return view('cart.success', compact('order'));
    }

    private function getReadyNotes(): array
    {
        return [
            'Sevgi & Aşk' => [
                'Hayatımın anlamı, varlığınla dünyama bahar getirdin. Seni çok seviyorum.',
                'Gözlerinin güzelliği bu çiçeklerin hepsinden daha parlak. İyi ki varsın birtanem.',
                'Her geçen gün sana olan sevgim daha da büyüyor. Sonsuza kadar seninle...',
                'Kalbimin tek sahibine, en taze çiçekler gibi solmayan sonsuz bir aşkla...',
            ],
            'Doğum Günü' => [
                'Yeni yaşın sana sağlık, mutluluk ve kalbinin dilediği tüm güzellikleri getirsin. İyi ki doğdun!',
                'Gülüşün gibi aydınlık, çiçekler kadar renkli bir yaş dilerim. Doğum günün kutlu olsun!',
                'Dünyanın en harika insanına en tatlı yaş dileklerimle... Nice mutlu senelere!',
            ],
            'Yıldönümü' => [
                'Seninle geçen her gün ilk günkü gibi taze ve heyecan verici. Yıldönümümüz kutlu olsun sevgilim.',
                'Birlikte yazdığımız bu güzel hikayenin nice mutlu sayfalarında el ele olmak dileğiyle...',
            ],
            'Özür Dilerim' => [
                'Seni kırdığım için çok üzgünüm. Lütfen bu çiçekleri barışmamızın ilk adımı kabul et...',
                'Kalbimdeki yerini hiçbir şey değiştiremez. Beni affetmen dileğiyle, çok özür dilerim.',
            ],
            'Yeni İş & Terfi' => [
                'Yeni işinde ve kariyer yolculuğunda üstün başarılar dilerim. Hak ettiğin tüm güzellikler seninle olsun!',
                'Yeni görevin hayırlı olsun, başarılarının katlanarak artmasını dilerim.',
            ],
            'Açılış & Kutlama' => [
                'Yeni başlangıçların hayırlı, kazancınız bol, yolunuz her zaman açık olsun. Tebrikler!',
                'Bu güzel günde yanınızda olmanın mutluluğuyla hayırlı işler ve başarılar dileriz.',
            ],
            'Geçmiş Olsun' => [
                'En kısa zamanda sağlığına kavuşup aramıza dönmen dileğiyle. Çok geçmiş olsun!',
                'Dualarımız ve sevgimiz seninle. Çiçekler gibi hızla canlanıp iyileşmen dileğiyle...',
            ],
            'Yeni Bebek' => [
                'Hoş geldin minik mucize! Ailenize sağlık, huzur ve ömür boyu mutluluk getirmen dileğiyle.',
                'Gözünüz aydın! Bebeğinizle birlikte sağlıklı ve sevgi dolu bir ömür dileriz.',
            ],
            'Teşekkür' => [
                'Her şey için içtenlikle teşekkür ederim. İyi ki varsın!',
                'Desteğin ve inceliğin için çok teşekkürler, yüzünden gülümseme hiç eksik olmasın.',
            ],
            'Nikah & Düğün' => [
                'Bir ömür boyu sevgi, saygı ve mutluluk içinde el ele yürümeniz dileğiyle. Tebrikler!',
                'Hayatınızın en güzel yolculuğunda sonsuz mutluluklar dileriz.',
            ],
            'Başsağlığı & Çelenk' => [
                'Acınızı derinden paylaşıyor, sabır ve başsağlığı diliyoruz. Mekanı cennet olsun.',
                'Merhuma Allah\'tan rahmet, kederli ailesine ve tüm sevenlerine sabır dileriz.',
            ],
        ];
    }

    /**
     * Check whether every standard catalog item in the cart permits same-day delivery.
     */
    private function cartAllowsSameDayDelivery(array $cart): bool
    {
        $productIds = collect($cart)
            ->pluck('id')
            ->filter(fn ($id) => is_numeric($id) && (int) $id > 0)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($productIds->isEmpty()) {
            return true;
        }

        return ! Product::whereIn('id', $productIds->all())
            ->where('same_day_delivery', false)
            ->exists();
    }

    /**
     * Redirect validation failures back to the product or source storefront URL without falling back to home.
     */
    private function redirectToProductOrSource(Request $request, Product $product): \Illuminate\Http\RedirectResponse
    {
        $referer = (string) $request->headers->get('referer', '');
        $refPath = trim((string) parse_url($referer, PHP_URL_PATH), '/');
        if ($referer !== '' && $refPath !== '' && ! str_starts_with($refPath, 'sepet/ekle')) {
            return redirect()->to($referer);
        }

        return redirect()->route('product.show', $product->slug);
    }

    /**
     * Restore cart items and delivery context from an unpaid/failed PayTR order when retrying checkout.
     */
    private function restoreCartFromOrder(Order $order): array
    {
        $cart = [];
        foreach ($order->items as $item) {
            $prod = $item->product;
            if (! $prod) {
                continue;
            }
            $options = is_array($item->options) ? $item->options : null;
            $isCustom = $item->item_type === 'custom_bouquet' || ! empty($options['custom_bouquet']);
            $cartKey = $isCustom
                ? ('custom_'.$item->id)
                : ($prod->id.(! empty($options['variant_key']) ? '-'.$options['variant_key'] : ''));

            $cart[$cartKey] = [
                'id' => $prod->id,
                'name' => ! empty($options['variant_label']) ? ($prod->name.' ('.$options['variant_label'].')') : $prod->name,
                'price' => (float) $item->unit_price,
                'original_price' => (float) ($prod->price ?: $item->unit_price),
                'campaign_price' => $prod->campaign_price ? (float) $prod->campaign_price : null,
                'quantity' => max(1, (int) $item->quantity),
                'image' => $prod->image_path,
                'slug' => $isCustom ? 'kendi-buketini-olustur' : $prod->slug,
                'is_upsell' => $item->item_type === 'upsell',
                'is_custom_bouquet' => $isCustom,
                'options' => $options,
            ];
        }

        if (! empty($cart)) {
            session()->put('flower_delivery', array_filter([
                'region_id' => $order->region_id,
                'delivery_date' => $order->delivery_date?->format('Y-m-d'),
                'delivery_time_slot' => $order->delivery_time_slot,
                'recipient_district' => $order->recipient_district,
                'full_address' => $order->address,
                'card_note' => $order->card_note,
                'sender_name' => $order->sender_name ?: $order->customer_name,
                'is_anonymous' => (bool) $order->is_anonymous,
            ], fn ($v) => ! is_null($v) && $v !== ''));
        }

        return $cart;
    }
}
