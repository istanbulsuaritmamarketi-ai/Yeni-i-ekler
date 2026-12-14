<!DOCTYPE html>
<html lang="tr" class="min-h-full bg-[#0b170e]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f1f13">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Usta KDS">
    <title>Usta Atölye Ekranı (KDS) — {{ config('app.name', 'TazeBuketler.com') }}</title>

    @php
        $favVer = file_exists(public_path('favicon.ico')) ? filemtime(public_path('favicon.ico')) : time();
        $groups = \App\Http\Controllers\Admin\WorkshopController::STATUS_GROUPS;
        $whatsappRaw = preg_replace('/[^0-9]/', '', $settings['whatsapp'] ?? '905013798236');
        $onlineSalesOpen = \App\Models\FeatureFlag::enabled('online_sales', true);
        $villainAudioVer = @filemtime(public_path('audio/siparis-geldi-villain.mp3')) ?: 1;
        $villainJsVer = @filemtime(public_path('js/villain-order-sound.js')) ?: 1;
    @endphp
    <link rel="icon" type="image/x-icon" href="/favicon.ico?v={{ $favVer }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="{{ asset('js/villain-order-sound.js') }}?v={{ $villainJsVer }}"></script>

    <style>
        [x-cloak] { display: none !important; }
        body {
            background-color: #0b170e;
            color: #f0fdf4;
            touch-action: manipulation;
        }
        .kds-card {
            background: #142419;
            border: 1px solid rgba(255, 255, 255, 0.12);
            transition: transform 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .kds-card:hover {
            border-color: rgba(74, 222, 128, 0.4);
        }
        .pulse-urgent {
            animation: pulse-urgent 1.6s infinite;
        }
        @keyframes pulse-urgent {
            0%, 100% { border-color: rgba(245, 158, 11, 0.85); box-shadow: 0 0 18px rgba(245, 158, 11, 0.28); }
            50% { border-color: rgba(245, 158, 11, 0.25); box-shadow: 0 0 4px rgba(245, 158, 11, 0.08); }
        }
        .pulse-ready {
            animation: pulse-green 1.6s infinite;
        }
        @keyframes pulse-green {
            0%, 100% { border-color: rgba(34, 197, 94, 0.9); box-shadow: 0 0 18px rgba(34, 197, 94, 0.28); }
            50% { border-color: rgba(34, 197, 94, 0.3); box-shadow: 0 0 4px rgba(34, 197, 94, 0.08); }
        }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>

    <script>
        window.craftsmanApp = function () {
            return {
                currentTime: '--:--:--',
                wakeLockActive: false,
                wakeLockSentinel: null,
                soundEnabled: true,
                bellAudioUrl: '{{ asset('audio/siparis-geldi-villain.mp3') }}?v={{ $villainAudioVer }}',
                speechEnabled: true,
                fullscreenActive: false,
                searchFilter: '{{ addcslashes((string) ($search ?? ''), "\\'") }}',
                lastKnownId: {{ (int) ($latestOrderId ?? 0) }},
                alarmModalOpen: false,
                latestAlarmOrder: null,
                flashingAlert: false,
                toastMessage: '',
                toastError: '',
                targetUploadOrderId: null,
                preparingOrderId: null,
                productPreviewOpen: false,
                previewOrder: null,
                previewActiveIdx: 0,
                previewStatusUpdated: false,
                reloadOnPreviewClose: false,
                currentTab: '{{ addcslashes((string) ($tab ?? 'active'), "\\'") }}',
                pendingRedirectTab: null,
                pendingRedirectOrderId: null,
                focusedOrderId: {{ (int) request('focus_order', 0) }},
                counts: @json($counts),

                navigateAfterAction(orderId, serverKdsTab = null) {
                    const keepCurrent = this.currentTab === 'active' || this.currentTab === 'today';
                    const isCompletedJump = serverKdsTab === 'active' && !keepCurrent;
                    const nextTab = keepCurrent
                        ? this.currentTab
                        : (serverKdsTab || this.currentTab || 'active');

                    const url = new URL('{{ route('admin.workshop.craftsman') }}', window.location.origin);
                    url.searchParams.set('tab', isCompletedJump ? 'active' : nextTab);
                    if (orderId && serverKdsTab !== 'active') {
                        url.searchParams.set('focus_order', String(orderId));
                    }
                    if (this.searchFilter) {
                        url.searchParams.set('search', this.searchFilter);
                    }
                    window.location.href = url.toString();
                },

                get currentPreviewItem() {
                    if (!this.previewOrder || !Array.isArray(this.previewOrder.items) || !this.previewOrder.items.length) {
                        return null;
                    }
                    return this.previewOrder.items[this.previewActiveIdx] || this.previewOrder.items[0];
                },

                openProductPreview(orderId, itemIdx = 0, statusUpdated = false) {
                    const payload = (window.__kdsOrderPayloads || {})[orderId];
                    if (!payload || !Array.isArray(payload.items) || payload.items.length === 0) {
                        return false;
                    }
                    this.previewOrder = payload;
                    this.previewActiveIdx = Number(itemIdx) || 0;
                    this.previewStatusUpdated = !!statusUpdated;
                    if (statusUpdated) {
                        this.reloadOnPreviewClose = true;
                    }
                    this.productPreviewOpen = true;
                    return true;
                },

                closeProductPreview(shouldSyncReload = true) {
                    this.productPreviewOpen = false;
                    const needsReload = shouldSyncReload && this.reloadOnPreviewClose;
                    this.reloadOnPreviewClose = false;
                    if (needsReload) {
                        this.navigateAfterAction(this.pendingRedirectOrderId, this.pendingRedirectTab);
                    }
                },

                initApp() {
                    this.updateClock();
                    setInterval(() => this.updateClock(), 1000);

                    if (localStorage.getItem('craftsman_sound') !== null) {
                        this.soundEnabled = localStorage.getItem('craftsman_sound') === 'true';
                    }

                    if (window.TazeVillainBell) {
                        window.TazeVillainBell.bindAutoUnlock(this.bellAudioUrl);
                    }

                    this.requestWakeLock();

                    this.$nextTick(() => {
                        const activeTabEl = document.querySelector('[data-active-kds-tab="true"]');
                        if (activeTabEl) {
                            activeTabEl.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
                        }
                        if (this.focusedOrderId) {
                            const focusedCard = document.getElementById('craftsman-order-' + this.focusedOrderId);
                            if (focusedCard) {
                                focusedCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            }
                        }
                    });

                    setInterval(() => {
                        this.pollNewOrders();
                    }, 5000);

                    if ('Notification' in window && Notification.permission === 'default') {
                        document.addEventListener('click', () => {
                            Notification.requestPermission().catch(() => {});
                        }, { once: true });
                    }
                },

                updateClock() {
                    const now = new Date();
                    this.currentTime = now.toLocaleTimeString('tr-TR', { hour12: false });
                },

                async requestWakeLock() {
                    if ('wakeLock' in navigator) {
                        try {
                            this.wakeLockSentinel = await navigator.wakeLock.request('screen');
                            this.wakeLockActive = true;
                            this.wakeLockSentinel.addEventListener('release', () => {
                                this.wakeLockActive = false;
                            });
                        } catch (e) {}
                    }
                },

                async toggleWakeLock() {
                    if (this.wakeLockActive && this.wakeLockSentinel) {
                        await this.wakeLockSentinel.release();
                        this.wakeLockSentinel = null;
                        this.wakeLockActive = false;
                    } else {
                        await this.requestWakeLock();
                    }
                },

                toggleFullscreen() {
                    if (!document.fullscreenElement) {
                        document.documentElement.requestFullscreen().then(() => {
                            this.fullscreenActive = true;
                        }).catch(() => {});
                    } else if (document.exitFullscreen) {
                        document.exitFullscreen().then(() => {
                            this.fullscreenActive = false;
                        }).catch(() => {});
                    }
                },

                playChime() {
                    if (window.TazeVillainBell) {
                        window.TazeVillainBell.play(this.bellAudioUrl);
                        return;
                    }
                    try {
                        const audio = new Audio(this.bellAudioUrl);
                        audio.play().catch(() => {});
                    } catch (e) {}
                },

                toggleSound() {
                    this.soundEnabled = !this.soundEnabled;
                    localStorage.setItem('craftsman_sound', this.soundEnabled);
                    if (this.soundEnabled) {
                        this.playChime();
                    } else if (window.TazeVillainBell) {
                        window.TazeVillainBell.stop();
                    }
                },

                speakSpeech(text) {
                    if ('speechSynthesis' in window && this.speechEnabled) {
                        try {
                            window.speechSynthesis.cancel();
                            const u = new SpeechSynthesisUtterance(text);
                            u.lang = 'tr-TR';
                            u.rate = 1.0;
                            u.pitch = 1.05;
                            window.speechSynthesis.speak(u);
                        } catch (e) {}
                    }
                },

                pollNewOrders() {
                    fetch('{{ route("admin.workshop.craftsman.check") }}?last_id=' + this.lastKnownId, {
                        headers: { 'Accept': 'application/json' },
                        credentials: 'same-origin'
                    })
                    .then(r => r.ok ? r.json() : null)
                    .then(data => {
                        if (!data) return;
                        if (data.counts) {
                            this.counts = data.counts;
                        }
                        if (data.has_new && data.orders && data.orders.length > 0) {
                            this.lastKnownId = data.latest_id;
                            const newest = data.orders[0];
                            this.latestAlarmOrder = newest;
                            this.alarmModalOpen = true;
                            this.flashingAlert = true;

                            if (this.soundEnabled) {
                                this.playChime();
                            }
                            if (this.soundEnabled && newest.speech_text) {
                                setTimeout(() => this.speakSpeech(newest.speech_text), 4600);
                            }
                            if ('vibrate' in navigator) {
                                navigator.vibrate([400, 200, 400]);
                            }
                            if ('Notification' in window && Notification.permission === 'granted') {
                                new Notification('YENİ ÇİÇEK SİPARİŞİ!', {
                                    body: '#' + newest.order_number + ' — ' + newest.recipient_district + ' • ' + newest.product_name,
                                    icon: newest.product_image || '/images/logo-badge.png'
                                });
                            }
                        }
                    })
                    .catch(() => {});
                },

                dismissAlarm() {
                    if (window.TazeVillainBell) {
                        window.TazeVillainBell.stop();
                    }
                    this.alarmModalOpen = false;
                    this.flashingAlert = false;
                    window.location.reload();
                },

                matchesFilter(text) {
                    if (!this.searchFilter) return true;
                    return text.includes(this.searchFilter.toLowerCase());
                },

                triggerCameraUpload(orderId) {
                    this.targetUploadOrderId = orderId;
                    const input = document.getElementById('craftsmanCameraInput');
                    if (input) {
                        input.value = '';
                        input.click();
                    }
                },

                onFileSelected(event) {
                    const file = event.target.files[0];
                    if (!file || !this.targetUploadOrderId) return;

                    const orderId = this.targetUploadOrderId;
                    const formData = new FormData();
                    formData.append('preparation_photo', file);
                    formData.append('status', 'Atölyede Hazırlanıyor');
                    formData.append('_token', '{{ csrf_token() }}');

                    const targetCard = document.getElementById('craftsman-order-' + orderId);
                    if (targetCard) targetCard.classList.add('opacity-50');

                    fetch('/admin/atolye/' + orderId + '/foto', {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(r => r.json())
                    .then(res => {
                        if (targetCard) targetCard.classList.remove('opacity-50');
                        if (res.success) {
                            this.navigateAfterAction(orderId, res.kds_tab || 'preparing');
                        } else {
                            this.toastError = res.message || 'Fotoğraf yüklenemedi.';
                        }
                    })
                    .catch(() => {
                        if (targetCard) targetCard.classList.remove('opacity-50');
                        this.toastError = 'Fotoğraf yüklenirken bir sorun oluştu.';
                    });
                },

                quickUpdateStatus(orderId, orderNumber, newStatus, requireConfirm = false, requirePhoto = false) {
                    if (requireConfirm && !confirm('#' + orderNumber + ' siparişini "' + newStatus + '" durumuna almak istiyor musunuz?')) {
                        return;
                    }

                    const formData = new FormData();
                    formData.append('status', newStatus);
                    if (requirePhoto) {
                        formData.append('require_photo', '1');
                    }
                    formData.append('_token', '{{ csrf_token() }}');

                    const targetCard = document.getElementById('craftsman-order-' + orderId);
                    if (targetCard) targetCard.classList.add('opacity-50');

                    fetch('/admin/atolye/' + orderId + '/durum', {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(r => r.json())
                    .then(res => {
                        if (res.success) {
                            this.toastMessage = res.message || ('#' + orderNumber + ' güncellendi.');
                            this.navigateAfterAction(orderId, res.kds_tab);
                        } else {
                            if (targetCard) targetCard.classList.remove('opacity-50');
                            this.toastError = res.message || 'Durum güncellenemedi.';
                        }
                    })
                    .catch(() => {
                        if (targetCard) targetCard.classList.remove('opacity-50');
                        this.toastError = 'Durum güncellenirken hata oluştu.';
                    });
                },

                startPreparing(orderId, orderNumber) {
                    if (this.preparingOrderId === orderId) return;
                    this.preparingOrderId = orderId;

                    const formData = new FormData();
                    formData.append('status', 'Atölyede Hazırlanıyor');
                    formData.append('_token', '{{ csrf_token() }}');

                    const targetCard = document.getElementById('craftsman-order-' + orderId);
                    if (targetCard) targetCard.classList.add('opacity-50');

                    fetch('/admin/atolye/' + orderId + '/durum', {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(r => r.json())
                    .then(res => {
                        this.preparingOrderId = null;
                        if (targetCard) targetCard.classList.remove('opacity-50');
                        if (res.success) {
                            this.pendingRedirectOrderId = orderId;
                            this.pendingRedirectTab = res.kds_tab || 'preparing';
                            this.toastMessage = '#' + orderNumber + ' hazırlanıyor durumuna alındı.';
                            if (!this.openProductPreview(orderId, 0, true)) {
                                this.navigateAfterAction(orderId, this.pendingRedirectTab);
                            }
                        } else {
                            this.toastError = res.message || 'Durum güncellenemedi.';
                        }
                    })
                    .catch(() => {
                        this.preparingOrderId = null;
                        if (targetCard) targetCard.classList.remove('opacity-50');
                        this.toastError = 'Durum güncellenirken hata oluştu.';
                    });
                }
            };
        };
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col antialiased bg-[#0b170e] text-[#f0fdf4]"
      x-data="craftsmanApp()"
      x-init="initApp()">

    <!-- CANLI ALARM FLASI -->
    <div x-show="flashingAlert" x-cloak class="fixed inset-0 pointer-events-none z-[9998] ring-8 ring-emerald-400/40 transition-opacity"></div>

    <!-- ============================================================== -->
    <!-- 1. ÜST KOKPİT ÇUBUĞU (DESTE ÇİÇEKÇİLİK TARZI KOYU ZÜMRÜT KDS)  -->
    <!-- ============================================================== -->
    <header class="bg-[#0f1f13] border-b border-white/10 px-4 sm:px-6 py-3 sticky top-0 z-40 shadow-md">
        <div class="max-w-[1760px] mx-auto flex flex-wrap items-center justify-between gap-3">
            <!-- Sol: Logo & KDS Rozeti -->
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 shrink-0">
                    <img src="{{ asset('images/logo-light.png') }}?v={{ @filemtime(public_path('images/logo-light.png')) ?: 5 }}"
                         alt="{{ config('app.name', 'TazeBuketler.com') }}"
                         class="h-8 w-auto object-contain">
                </a>
                <span class="text-[11px] font-black px-2.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 tracking-wider uppercase shrink-0">
                    ATÖLYE KDS
                </span>
                <span class="text-xs text-white/55 hidden xl:inline truncate">
                    Sipariş Hazırlama Masası • {{ config('app.name', 'TazeBuketler.com') }}
                </span>
            </div>

            <!-- Sağ: Canlı Saat, Wake Lock, Ses, Tam Ekran & Navigasyon -->
            <div class="flex flex-wrap items-center gap-2">
                <div class="font-mono text-sm sm:text-base font-extrabold text-emerald-400 bg-black/40 px-3 py-1.5 rounded-lg border border-white/10" x-text="currentTime">
                    --:--:--
                </div>

                <button type="button"
                        @click="toggleWakeLock()"
                        :title="wakeLockActive ? 'Ekran açık kalıyor' : 'Uyku kilidini aç'"
                        class="h-9 px-3 rounded-lg text-xs font-bold transition flex items-center gap-1.5 cursor-pointer border"
                        :class="wakeLockActive ? 'bg-amber-500/20 text-amber-200 border-amber-400/40' : 'bg-white/10 hover:bg-white/15 text-white/80 border-white/10'">
                    <i class="fas" :class="wakeLockActive ? 'fa-sun text-amber-300' : 'fa-moon text-white/60'"></i>
                    <span class="hidden md:inline" x-text="wakeLockActive ? 'Ekran Açık' : 'Uyku Kilidi'"></span>
                </button>

                <button type="button"
                        data-villain-bell-control
                        @click="toggleSound()"
                        class="h-9 px-3 rounded-lg text-xs font-bold transition flex items-center gap-1.5 cursor-pointer border"
                        :class="soundEnabled ? 'bg-emerald-700 hover:bg-emerald-600 text-white border-emerald-500/40' : 'bg-white/10 hover:bg-white/15 text-white/60 border-white/10'"
                        title="Yeni sipariş düştüğünde kötü adam gülüşlü zil ve Türkçe sesli anons">
                    <i class="fas" :class="soundEnabled ? 'fa-volume-up' : 'fa-volume-mute'"></i>
                    <span x-text="soundEnabled ? 'Ses: Açık' : 'Ses: Kapalı'"></span>
                </button>

                <button type="button"
                        data-villain-bell-control
                        @click="playChime()"
                        title="Sipariş zil sesini test et (Siparişiniz geldi... haha)"
                        class="h-9 px-2.5 rounded-lg bg-white/10 hover:bg-white/20 text-white text-xs font-semibold flex items-center gap-1.5 transition cursor-pointer border border-white/10">
                    <i class="fas fa-bell text-emerald-300"></i>
                    <span class="hidden lg:inline">Test</span>
                </button>

                <button type="button"
                        @click="toggleFullscreen()"
                        class="h-9 px-3 rounded-lg bg-white/10 hover:bg-white/20 text-white text-xs font-semibold hidden sm:flex items-center gap-1.5 transition cursor-pointer border border-white/10"
                        title="Tablette tam ekran yap">
                    <i class="fas" :class="fullscreenActive ? 'fa-compress' : 'fa-expand'"></i>
                    <span class="hidden lg:inline" x-text="fullscreenActive ? 'Küçült' : 'Tam Ekran'"></span>
                </button>

                <a href="{{ route('admin.workshop.index') }}"
                   class="h-9 px-3 rounded-lg bg-white/10 hover:bg-white/20 text-white text-xs font-semibold flex items-center gap-1.5 transition border border-white/10">
                    <i class="fas fa-camera text-emerald-300"></i>
                    <span class="hidden md:inline">Mobil Atölye</span>
                </a>

                <a href="{{ route('admin.orders.index') }}"
                   class="h-9 px-3 rounded-lg bg-white/10 hover:bg-white/20 text-white text-xs font-semibold flex items-center gap-1.5 transition border border-white/10">
                    <span>Siparişler</span>
                </a>

                <a href="{{ route('dashboard') }}"
                   class="h-9 px-3 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold flex items-center gap-1.5 transition shadow-sm">
                    <span>Yönetim ↗</span>
                </a>
            </div>
        </div>
    </header>

    <!-- ============================================================== -->
    <!-- 2. DURUM SEKMELERİ & ANLIK ARAMA ÇUBUĞU (SİPARİŞ SİSTEMİ UYUMLU) -->
    <!-- ============================================================== -->
    <nav class="bg-[#0c180f]/95 backdrop-blur-sm border-b border-white/10 px-4 sm:px-6 py-2.5 sticky top-[57px] z-30">
        <div class="max-w-[1760px] mx-auto flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
            <div class="flex items-center gap-1.5 overflow-x-auto lg:overflow-visible lg:flex-wrap no-scrollbar py-0.5">
                @php
                    $tabs = [
                        ['key' => 'active', 'label' => 'Tümü (Aktif)', 'countKey' => 'active', 'activeClass' => 'bg-emerald-600 text-white shadow-sm', 'idleClass' => 'bg-white/5 text-white/75 hover:bg-white/10 hover:text-white'],
                        ['key' => 'pending', 'label' => 'Yeni Siparişler', 'countKey' => 'pending', 'activeClass' => 'bg-amber-600 text-white shadow-sm', 'idleClass' => 'bg-white/5 text-amber-300/85 hover:bg-white/10'],
                        ['key' => 'preparing', 'label' => 'Hazırlanıyor', 'countKey' => 'preparing', 'activeClass' => 'bg-sky-600 text-white shadow-sm', 'idleClass' => 'bg-white/5 text-sky-300/85 hover:bg-white/10'],
                        ['key' => 'photo_review', 'label' => 'Fotoğraf Onayında', 'countKey' => 'photo_review', 'activeClass' => 'bg-indigo-600 text-white shadow-sm', 'idleClass' => 'bg-white/5 text-indigo-300/85 hover:bg-white/10'],
                        ['key' => 'on_delivery', 'label' => 'Kuryede', 'countKey' => 'on_delivery', 'activeClass' => 'bg-teal-600 text-white shadow-sm', 'idleClass' => 'bg-white/5 text-teal-300/85 hover:bg-white/10'],
                        ['key' => 'payment_pending', 'label' => 'Ödeme Bekleyen', 'countKey' => 'payment_pending', 'activeClass' => 'bg-rose-600 text-white shadow-sm', 'idleClass' => 'bg-white/5 text-rose-300/85 hover:bg-white/10'],
                        ['key' => 'today', 'label' => 'Bugünkü Tümü', 'countKey' => 'today', 'activeClass' => 'bg-emerald-700 text-white shadow-sm', 'idleClass' => 'bg-white/5 text-emerald-300/85 hover:bg-white/10'],
                    ];
                @endphp

                @foreach($tabs as $t)
                    <a href="{{ route('admin.workshop.craftsman', ['tab' => $t['key']]) }}"
                       @if($tab === $t['key']) data-active-kds-tab="true" @endif
                       class="px-3 py-1.5 rounded-lg text-xs font-bold transition shrink-0 flex items-center gap-1.5 whitespace-nowrap {{ $tab === $t['key'] ? $t['activeClass'] : $t['idleClass'] }}">
                        <span>{{ $t['label'] }}</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono bg-black/25 text-white/90"
                              x-text="counts.{{ $t['countKey'] }} ?? 0">{{ $counts[$t['countKey']] ?? 0 }}</span>
                    </a>
                @endforeach
            </div>

            <!-- Canlı Arama -->
            <div class="relative w-full lg:w-56 shrink-0">
                <input type="text"
                       x-model="searchFilter"
                       placeholder="Sipariş no, alıcı, semt ara..."
                       class="w-full pl-8 pr-8 py-1.5 bg-black/30 border border-white/15 rounded-lg text-xs font-medium text-white placeholder-white/40 focus:outline-none focus:border-emerald-400">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-white/40 text-xs"></i>
                <button type="button" x-show="searchFilter" x-cloak @click="searchFilter = ''"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-white/50 hover:text-white text-xs cursor-pointer">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
    </nav>

    <!-- BİLDİRİMLER & ONLINE SATIŞ DURUM UYARISI -->
    @if(! $onlineSalesOpen)
        <div class="max-w-[1760px] mx-auto w-full px-4 sm:px-6 pt-3">
            <div class="p-3 rounded-xl bg-amber-950/70 border border-amber-500/40 text-amber-200 text-xs font-semibold flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <i class="fas fa-info-circle text-amber-400"></i>
                    <span>Vitrinde <strong>Online Satış &amp; Sepet Alımı</strong> şu an kapalı modda (sadece WhatsApp/Manuel sipariş akışı aktif). Online sepeti açmak için Modül Aç / Kapa panelini kullanabilirsiniz.</span>
                </div>
                <a href="{{ route('admin.feature-flags.index') }}" class="px-3 py-1 rounded-lg bg-amber-500/20 hover:bg-amber-500/30 text-amber-100 text-[11px] font-bold border border-amber-400/30 transition shrink-0">
                    Modül Ayarlarını Aç ↗
                </a>
            </div>
        </div>
    @endif

    <div x-show="toastMessage" x-cloak class="max-w-[1760px] mx-auto w-full px-4 sm:px-6 pt-3">
        <div class="p-3 rounded-xl bg-emerald-950/80 border border-emerald-500/40 text-emerald-200 text-xs font-bold flex items-center justify-between">
            <span x-text="toastMessage"></span>
            <button type="button" @click="toastMessage = ''" class="text-emerald-300 hover:text-white cursor-pointer">✕</button>
        </div>
    </div>

    <div x-show="toastError" x-cloak class="max-w-[1760px] mx-auto w-full px-4 sm:px-6 pt-3">
        <div class="p-3 rounded-xl bg-rose-950/80 border border-rose-500/40 text-rose-200 text-xs font-bold flex items-center justify-between">
            <span x-text="toastError"></span>
            <button type="button" @click="toastError = ''" class="text-rose-300 hover:text-white cursor-pointer">✕</button>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- 3. KDS SİPARİŞ KARTLARI IZGARASI                               -->
    <!-- ============================================================== -->
    <main class="flex-1 p-4 sm:p-6 max-w-[1760px] mx-auto w-full">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4 gap-5 items-start">
            @php $craftsmanOrderPayloads = []; @endphp
            @forelse($orders as $order)
                @php
                    $firstItem = $order->items->first();
                    $isVip = $order->delivery_fee > 0;
                    $isToday = $order->delivery_date && \Carbon\Carbon::parse($order->delivery_date)->isToday();
                    $resolvedStage = \App\Services\OrderWorkflowService::resolveStage($order->status);
                    $kdsWizardStep = \App\Services\OrderWorkflowService::wizardStepForOrder($order);
                    $isPendingStage = $resolvedStage === 'pending';
                    $isPreparingStage = $resolvedStage === 'preparing';
                    $isPhotoStage = $resolvedStage === 'photo_review';
                    $isCourierStage = $resolvedStage === 'on_delivery';
                    $isPaymentPendingStage = $resolvedStage === 'payment_pending';
                    $isCompletedStage = $resolvedStage === 'completed';

                    $cardClass = 'kds-card rounded-2xl p-4 flex flex-col justify-between space-y-4 shadow-lg';
                    if ($isVip || $isToday) {
                        $cardClass .= ' pulse-urgent border-amber-500/60';
                    } elseif ($isPhotoStage) {
                        $cardClass .= ' pulse-ready border-emerald-500/60';
                    }

                    $statusBadge = match (true) {
                        $isPaymentPendingStage => 'bg-rose-500/20 text-rose-200 border-rose-500/40',
                        $isPendingStage => 'bg-amber-500/20 text-amber-200 border-amber-500/40',
                        $isPreparingStage => 'bg-sky-500/20 text-sky-200 border-sky-500/40',
                        $isPhotoStage => 'bg-indigo-500/20 text-indigo-200 border-indigo-500/40',
                        $isCourierStage => 'bg-teal-500/20 text-teal-200 border-teal-500/40',
                        $isCompletedStage => 'bg-emerald-500/20 text-emerald-200 border-emerald-500/40',
                        default => 'bg-white/10 text-white/80 border-white/20',
                    };

                    $cleanPhone = preg_replace('/[^0-9]/', '', (string) $order->customer_phone);
                    if (str_starts_with($cleanPhone, '0')) {
                        $cleanPhone = '90' . substr($cleanPhone, 1);
                    } elseif ($cleanPhone !== '' && ! str_starts_with($cleanPhone, '90')) {
                        $cleanPhone = '90' . $cleanPhone;
                    }
                    $trackLink = url('/siparis-takip?order_number=' . $order->order_number . '&phone=' . $order->customer_phone);
                    $waPhotoMsg = "Merhaba *{$order->customer_name}*,\n*#{$order->order_number}* numaralı çiçeğiniz atölyemizde özenle hazırlandı ve fotoğrafı çekildi! 🌸\n\nCanlı fotoğrafı ve teslimat durumunu hemen inceleyin:\n{$trackLink}";
                    $waDeliveredMsg = "Merhaba *{$order->customer_name}*,\n*#{$order->order_number}* numaralı siparişiniz *{$order->recipient_name}* kişisine başarıyla teslim edilmiştir. 💐 TazeBuketler.com'u tercih ettiğiniz için teşekkür ederiz!";
                    $waPhotoUrl = $cleanPhone ? ('https://wa.me/' . $cleanPhone . '?text=' . urlencode($waPhotoMsg)) : null;
                    $waDeliveredUrl = $cleanPhone ? ('https://wa.me/' . $cleanPhone . '?text=' . urlencode($waDeliveredMsg)) : null;

                    $hasCustomBouquet = $order->items->contains(fn($item) => $item->item_type === 'custom_bouquet' || !empty($item->options['stems']));
                    $customItem = $order->items->firstWhere('item_type', 'custom_bouquet');
                    $options = $customItem ? ($customItem->options ?? []) : [];
                    $districtName = $order->recipient_district ?: ($order->region->name ?? 'İstanbul');
                    $searchHaystack = strtolower($order->order_number . ' ' . $order->recipient_name . ' ' . $order->customer_name . ' ' . $districtName . ' ' . ($firstItem->product->name ?? ''));

                    $craftsmanOrderPayloads[$order->id] = [
                        'order_id' => $order->id,
                        'order_number' => $order->order_number,
                        'recipient_name' => $order->recipient_name ?: $order->customer_name,
                        'district' => $districtName,
                        'delivery_slot' => ($isToday ? 'Bugün' : ($order->delivery_date ? \Carbon\Carbon::parse($order->delivery_date)->format('d.m.Y') : 'Tarihsiz')) . ' • ' . ($order->delivery_time_slot ?: 'Standart Aralık'),
                        'card_note' => (string) ($order->card_note ?? ''),
                        'notes' => (string) ($order->notes ?? ''),
                        'items' => $order->items->map(function ($it) {
                            return [
                                'name' => $it->product->name ?? 'Özel Çiçek Tasarımı',
                                'image' => $it->product?->image_url ?? asset('images/products/6.png'),
                                'quantity' => (int) ($it->quantity ?? 1),
                                'variant' => (string) ($it->options['variant_label'] ?? ''),
                            ];
                        })->values()->all(),
                        'custom_bouquet' => ($hasCustomBouquet && ! empty($options['stems'])) ? [
                            'total_stems' => $options['total_stems'] ?? count($options['stems']),
                            'package_color' => $options['package_color'] ?? 'Standart',
                            'ribbon_color' => $options['ribbon_color'] ?? 'Standart',
                            'stems' => array_values($options['stems']),
                        ] : null,
                    ];
                @endphp

                <div id="craftsman-order-{{ $order->id }}"
                     x-show="matchesFilter('{{ addcslashes($searchHaystack, "\\'") }}')"
                     :class="focusedOrderId === {{ $order->id }} ? 'ring-2 ring-emerald-400 shadow-emerald-500/30' : ''"
                     class="{{ $cardClass }}">

                    <div class="space-y-3">
                        <!-- KART BAŞLIĞI -->
                        <div class="flex items-start justify-between gap-2 border-b border-white/10 pb-3">
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-base font-black tracking-wide text-white font-mono">
                                        #{{ $order->order_number }}
                                    </span>
                                    @if($isVip)
                                        <span class="bg-amber-500 text-slate-950 text-[10px] font-black px-2 py-0.5 rounded-md flex items-center gap-1">
                                            <i class="fas fa-bolt text-[9px]"></i> VIP 2 SAAT
                                        </span>
                                    @endif
                                </div>
                                <span class="text-[11px] font-semibold text-emerald-400 mt-0.5 block">
                                    {{ $districtName }} • {{ $order->created_at->diffForHumans() }}
                                </span>
                            </div>

                            <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold border shrink-0 {{ $statusBadge }}">
                                {{ $order->status }}
                            </span>
                        </div>

                        <!-- ORTAK 4 AŞAMA İLERLEME ÇUBUĞU (SİPARİŞ İNCELE İLE EŞİT) -->
                        @php
                            $kdsStages = [
                                1 => 'Onay',
                                2 => 'Hazırlık',
                                3 => 'Foto/Onay',
                                4 => $isCompletedStage ? 'Teslim' : 'Kurye',
                            ];
                        @endphp
                        <div class="grid grid-cols-4 gap-1 text-[10px] font-extrabold">
                            @foreach($kdsStages as $stepNum => $stepLabel)
                                @php
                                    $isStepDone = $isCompletedStage || $kdsWizardStep > $stepNum;
                                    $isStepCurr = ! $isCompletedStage && $kdsWizardStep === $stepNum;
                                @endphp
                                <div class="px-1.5 py-1 rounded-lg text-center border truncate {{ $isStepCurr ? 'bg-emerald-500/25 border-emerald-400 text-emerald-200' : ($isStepDone ? 'bg-white/10 border-white/15 text-emerald-300/90' : 'bg-black/20 border-white/5 text-white/35') }}">
                                    {{ $stepNum }}. {{ $stepLabel }}
                                </div>
                            @endforeach
                        </div>

                        <!-- TESLİMAT ZAMANI, ALICI & ÖDEME BİLGİSİ -->
                        <div class="bg-black/30 rounded-xl p-3 border border-white/10 space-y-1.5 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-white/55">Teslimat:</span>
                                <span class="font-extrabold text-amber-300 text-right">
                                    {{ $isToday ? 'Bugün' : ($order->delivery_date ? \Carbon\Carbon::parse($order->delivery_date)->format('d.m.Y') : 'Tarihsiz') }}
                                    • {{ $order->delivery_time_slot ?: 'Standart Aralık' }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-white/55">Alıcı:</span>
                                <span class="font-bold text-white truncate">{{ $order->recipient_name ?: $order->customer_name }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-white/55">Gönderici:</span>
                                <span class="font-semibold text-sky-200 truncate">
                                    {{ $order->customer_name }}{{ $order->customer_phone ? ' • ' . $order->customer_phone : '' }}
                                    @if($order->is_anonymous) (Kartta Gizli) @endif
                                </span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-white/55">Ödeme:</span>
                                @php $kdsPay = $order->resolvePaymentSummary(); @endphp
                                @if($kdsPay['state'] === 'cod')
                                    <span class="font-black text-amber-300 bg-amber-500/20 px-2 py-0.5 rounded border border-amber-400/30">
                                        KAPIDA TAHSİL: {{ number_format((float) $order->total_amount, 0, ',', '.') }} ₺
                                    </span>
                                @elseif($kdsPay['state'] === 'paid')
                                    <span class="font-bold text-emerald-300">
                                        ✓ {{ $kdsPay['status_label'] }} ({{ number_format((float) $order->total_amount, 0, ',', '.') }} ₺)
                                    </span>
                                @elseif($kdsPay['state'] === 'failed')
                                    <span class="font-bold text-red-300">
                                        ✕ {{ $kdsPay['status_label'] }} ({{ number_format((float) $order->total_amount, 0, ',', '.') }} ₺)
                                    </span>
                                @else
                                    <span class="font-bold text-amber-300">
                                        ⏳ {{ $kdsPay['status_label'] }} ({{ number_format((float) $order->total_amount, 0, ',', '.') }} ₺)
                                    </span>
                                @endif
                            </div>
                            <div class="pt-1.5 border-t border-white/10 text-[11px] text-white/60 leading-snug">
                                <i class="fas fa-map-marker-alt text-emerald-400 mr-1"></i>{{ $order->address }}
                            </div>
                        </div>

                        <!-- HAZIRLANACAK ÇİÇEKLER & ÜRÜNLER -->
                        <div class="space-y-2">
                            <span class="text-[10px] uppercase tracking-wider font-extrabold text-white/40 block">
                                Hazırlanacak Çiçek &amp; Kalemler:
                            </span>
                            @foreach($order->items as $itemIdx => $item)
                                <button type="button"
                                        @click="openProductPreview({{ $order->id }}, {{ $itemIdx }}, false)"
                                        class="w-full text-left p-2 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 hover:border-emerald-400/40 flex items-center justify-between gap-2.5 transition cursor-pointer group">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="w-11 h-11 rounded-lg bg-white overflow-hidden shrink-0 flex items-center justify-center relative">
                                            @if($item->product && $item->product->image_url)
                                                <img src="{{ $item->product->image_url }}" alt="{{ $item->product->name }}" class="w-full h-full object-contain p-0.5">
                                                <span class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center text-white text-[11px]">
                                                    <i class="fas fa-search-plus"></i>
                                                </span>
                                            @else
                                                <i class="fas fa-spa text-emerald-700"></i>
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <p class="font-bold text-white text-xs leading-snug line-clamp-2 group-hover:text-emerald-300 transition-colors">
                                                {{ $item->product->name ?? 'Özel Çiçek Tasarımı' }}
                                            </p>
                                            @if(!empty($item->options['variant_label']))
                                                <span class="text-[10px] text-emerald-300 font-semibold block">
                                                    {{ $item->options['variant_label'] }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                    <span class="shrink-0 text-xs font-black px-2.5 py-1 rounded-lg bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 font-mono">
                                        {{ $item->quantity }}x
                                    </span>
                                </button>
                            @endforeach
                        </div>

                        <!-- ÖZEL BUKET REÇETESİ -->
                        @if($hasCustomBouquet && isset($options['stems']))
                            <div class="bg-sky-950/60 border border-sky-500/30 rounded-xl p-2.5 space-y-1.5 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-sky-300 text-[11px] flex items-center gap-1.5">
                                        <i class="fas fa-receipt"></i> Özel Buket Reçetesi
                                    </span>
                                    <span class="bg-black/30 border border-sky-400/30 text-sky-200 text-[10px] font-mono font-bold px-2 py-0.5 rounded">
                                        {{ $options['total_stems'] ?? count($options['stems']) }} Dal
                                    </span>
                                </div>
                                <div class="flex flex-wrap gap-1">
                                    @foreach($options['stems'] as $stem)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-white/10 text-[11px] font-semibold text-white">
                                            <span class="text-sky-300 font-mono">{{ $stem['quantity'] }}x</span> {{ $stem['name'] }}
                                        </span>
                                    @endforeach
                                </div>
                                <div class="grid grid-cols-2 gap-2 text-[10px] pt-1 border-t border-white/10 text-white/75">
                                    <div>Ambalaj: <strong class="text-white">{{ $options['package_color'] ?? 'Standart' }}</strong></div>
                                    <div>Kurdele: <strong class="text-white">{{ $options['ribbon_color'] ?? 'Standart' }}</strong></div>
                                </div>
                            </div>
                        @elseif($order->notes)
                            <div class="p-2.5 rounded-xl bg-white/5 border border-white/10 text-[11px] text-white/75 space-y-0.5">
                                <span class="text-[10px] uppercase font-bold text-white/40 block">Sipariş &amp; Operasyon Notu:</span>
                                <p class="leading-relaxed">{{ $order->notes }}</p>
                            </div>
                        @endif

                        <!-- KART NOTU -->
                        @if($order->card_note)
                            <div class="p-3 rounded-xl bg-[#2b2518] border border-amber-500/30 text-amber-100 space-y-1">
                                <div class="flex items-center justify-between text-[10px] font-bold text-amber-400 uppercase tracking-wider">
                                    <span><i class="fas fa-envelope-open-text mr-1"></i> Zarflı Kart Notu</span>
                                    <span>{{ $order->is_anonymous ? 'Gizli Gönderici' : ($order->sender_name ?: $order->customer_name) }}</span>
                                </div>
                                <p class="font-serif italic text-xs leading-relaxed text-amber-50">
                                    "{{ $order->card_note }}"
                                </p>
                            </div>
                        @endif

                        <!-- HAZIRLANAN ÇİÇEK FOTOĞRAFI ÖNİZLEMESİ -->
                        @if($order->preparation_photo)
                            @php $proofUrl = \App\Support\MediaUrl::resolve($order->preparation_photo); @endphp
                            <div class="space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[10px] uppercase tracking-wider font-extrabold text-white/40">
                                        Atölyede Çekilen Fotoğraf:
                                    </span>
                                    @if($isPreparingStage)
                                        <span class="text-[10px] font-bold text-emerald-300 bg-emerald-500/15 border border-emerald-500/30 px-2 py-0.5 rounded-full">
                                            ✓ Hazır / Onay Açıldı
                                        </span>
                                    @endif
                                </div>
                                <div class="relative rounded-xl overflow-hidden border border-white/15 h-36 group bg-black/30">
                                    <img src="{{ $proofUrl }}" alt="Hazırlanan Çiçek" class="w-full h-full object-cover">
                                    <a href="{{ $proofUrl }}" target="_blank"
                                       class="absolute inset-0 bg-black/45 opacity-0 group-hover:opacity-100 transition flex items-center justify-center text-xs font-bold text-white">
                                        Büyük Boyutta Aç ↗
                                    </a>
                                </div>
                                @if($waPhotoUrl && ! $isPreparingStage && ! $isCourierStage && ! $isCompletedStage)
                                        <a href="{{ $waPhotoUrl }}" target="_blank" rel="noopener"
                                           class="w-full h-9 rounded-xl bg-[#25D366] hover:bg-[#20ba5a] text-white text-xs font-bold flex items-center justify-center gap-1.5 transition">
                                            <i class="fab fa-whatsapp text-sm"></i>
                                            <span>Göndericiye Canlı Fotoğrafı Gönder ↗</span>
                                        </a>
                                @endif
                            </div>
                        @endif
                    </div>

                    <!-- DOKUNMATİK KDS AKSİYON BUTONLARI -->
                    <div class="space-y-2 pt-3 border-t border-white/10">
                        @if($isPaymentPendingStage)
                            <button type="button"
                                    @click="quickUpdateStatus({{ $order->id }}, '{{ $order->order_number }}', 'Ödeme Alındı (Onaylandı)', true)"
                                    class="w-full h-11 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs shadow-md transition flex items-center justify-center gap-2 cursor-pointer">
                                <i class="fas fa-check-circle"></i>
                                <span>Ödemeyi Onayla &amp; Atölyeye Al</span>
                            </button>
                        @elseif($isPendingStage)
                            <button type="button"
                                    @click="startPreparing({{ $order->id }}, '{{ $order->order_number }}')"
                                    :disabled="preparingOrderId === {{ $order->id }}"
                                    class="w-full h-11 rounded-xl bg-blue-600 hover:bg-blue-500 disabled:opacity-60 text-white font-extrabold text-xs shadow-md transition flex items-center justify-center gap-2 cursor-pointer">
                                <i class="fas" :class="preparingOrderId === {{ $order->id }} ? 'fa-spinner fa-spin' : 'fa-play text-[10px]'"></i>
                                <span x-text="preparingOrderId === {{ $order->id }} ? 'Açılıyor...' : 'Hazırlamaya Başla'">Hazırlamaya Başla</span>
                            </button>
                        @elseif($isPreparingStage)
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <button type="button"
                                        @click="triggerCameraUpload({{ $order->id }})"
                                        class="h-11 px-3 rounded-xl {{ $order->preparation_photo ? 'bg-white/10 hover:bg-white/20 border border-white/15' : 'bg-indigo-600 hover:bg-indigo-500 shadow-md' }} text-white font-extrabold text-xs transition flex items-center justify-center gap-1.5 cursor-pointer">
                                    <i class="fas fa-camera"></i>
                                    <span>{{ $order->preparation_photo ? 'Yeniden Çek' : 'Fotoğraf Çek' }}</span>
                                </button>
                                @if($order->preparation_photo)
                                    <button type="button"
                                            @click="quickUpdateStatus({{ $order->id }}, '{{ $order->order_number }}', 'Fotoğraf Onayında', false, true)"
                                            class="h-11 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-extrabold text-xs shadow-md transition flex items-center justify-center gap-1.5 cursor-pointer">
                                        <i class="fas fa-check"></i>
                                        <span>Hazır / Onay</span>
                                    </button>
                                @else
                                    <button type="button"
                                            disabled
                                            title="Hazır / Onay için önce fotoğraf çekin"
                                            class="h-11 px-3 rounded-xl bg-white/5 text-white/40 border border-white/10 font-bold text-xs flex items-center justify-center gap-1.5 cursor-not-allowed">
                                        <i class="fas fa-lock text-[10px]"></i>
                                        <span>Hazır / Onay</span>
                                    </button>
                                @endif
                            </div>
                            @unless($order->preparation_photo)
                                <p class="text-[10px] text-amber-300/85 font-semibold text-center">
                                    <i class="fas fa-camera mr-1"></i>Hazır / Onay verebilmek için önce fotoğraf çekin.
                                </p>
                            @endunless
                        @elseif($isPhotoStage)
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <button type="button"
                                        @click="triggerCameraUpload({{ $order->id }})"
                                        class="h-10 px-3 rounded-xl bg-white/10 hover:bg-white/20 text-white font-bold text-xs transition flex items-center justify-center gap-1.5 cursor-pointer">
                                    <i class="fas fa-camera"></i>
                                    <span>{{ $order->preparation_photo ? 'Yeniden Çek' : 'Fotoğraf Çek' }}</span>
                                </button>
                                <button type="button"
                                        @click="quickUpdateStatus({{ $order->id }}, '{{ $order->order_number }}', 'Kuryede / Dağıtımda')"
                                        class="h-10 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-extrabold text-xs shadow-md transition flex items-center justify-center gap-1.5 cursor-pointer">
                                    <i class="fas fa-motorcycle"></i>
                                    <span>Kuryeye Ver</span>
                                </button>
                            </div>
                        @elseif($isCourierStage)
                            <button type="button"
                                    @click="quickUpdateStatus({{ $order->id }}, '{{ $order->order_number }}', 'Teslim Edildi', true)"
                                    class="w-full h-11 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-extrabold text-xs shadow-md transition flex items-center justify-center gap-2 cursor-pointer">
                                <i class="fas fa-check-double"></i>
                                <span>Teslim Edildi (Siparişi Tamamla)</span>
                            </button>
                        @elseif($isCompletedStage && $waDeliveredUrl)
                            <a href="{{ $waDeliveredUrl }}" target="_blank" rel="noopener"
                               class="w-full h-10 rounded-xl bg-[#25D366] hover:bg-[#20ba5a] text-white font-bold text-xs flex items-center justify-center gap-1.5 transition">
                                <i class="fab fa-whatsapp text-sm"></i>
                                <span>WhatsApp Teslim Mesajı Gönder ↗</span>
                            </a>
                        @endif

                        <!-- Alt Yardımcılar: A4 Bölmeli Fiş & Sipariş Detay -->
                        <div class="grid grid-cols-2 gap-2">
                            <a href="{{ route('admin.orders.printA4', $order) }}" target="_blank"
                               class="h-9 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold transition flex items-center justify-center gap-1.5">
                                <i class="fas fa-print text-white/70"></i>
                                <span>A4 Fiş &amp; Kart</span>
                            </a>
                            <a href="{{ route('admin.orders.show', $order) }}"
                               class="h-9 rounded-xl bg-white/10 hover:bg-white/20 text-white/85 hover:text-white text-xs font-bold transition flex items-center justify-center gap-1.5">
                                <i class="fas fa-external-link-alt text-[10px]"></i>
                                <span>Sipariş Detay</span>
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full py-16">
                    <div class="max-w-md mx-auto text-center p-8 rounded-2xl bg-[#142419] border border-white/10 space-y-3 shadow-lg">
                        <div class="w-14 h-14 rounded-2xl bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 flex items-center justify-center text-2xl mx-auto">
                            <i class="fas fa-spa"></i>
                        </div>
                        <h3 class="text-base font-bold text-white">Bu Sekmede Bekleyen Sipariş Yok</h3>
                        <p class="text-xs text-white/60 leading-relaxed">
                            Atölyeye hazır sipariş düştüğünde zil çalacak ve Türkçe sesli anonsla burada otomatik görünecektir.
                        </p>
                    </div>
                </div>
            @endforelse
        </div>
    </main>

    <!-- GİZLİ KAMERA INPUT -->
    <input type="file"
           id="craftsmanCameraInput"
           accept="image/*"
           capture="environment"
           class="hidden"
           @change="onFileSelected($event)">

    <!-- YENİ SİPARİŞ ALARM MODALI -->
    <div x-show="alarmModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-xs">
        <div class="bg-[#142419] rounded-3xl max-w-md w-full p-6 sm:p-8 shadow-2xl border border-emerald-500/40 space-y-5 text-center">
            <div class="w-16 h-16 rounded-2xl bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 flex items-center justify-center text-2xl mx-auto">
                <i class="fas fa-bell animate-bounce"></i>
            </div>
            <div>
                <span class="inline-block px-3 py-1 rounded-full text-[11px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 uppercase tracking-wider mb-2">
                    Yeni Çiçek Siparişi Düştü!
                </span>
                <h2 class="text-2xl font-black text-white font-mono" x-text="'#' + (latestAlarmOrder ? latestAlarmOrder.order_number : '')"></h2>
            </div>

            <template x-if="latestAlarmOrder">
                <div class="bg-black/30 p-3.5 rounded-2xl border border-white/10 text-left space-y-2">
                    <div class="flex items-center gap-3">
                        <img :src="latestAlarmOrder.product_image" alt="" class="w-12 h-12 rounded-xl object-contain bg-white border border-white/15 shrink-0">
                        <div class="min-w-0 flex-1">
                            <h4 class="font-bold text-xs text-white truncate" x-text="latestAlarmOrder.product_name"></h4>
                            <div class="text-[11px] text-emerald-300 font-bold mt-0.5" x-text="latestAlarmOrder.recipient_district + ' • ' + latestAlarmOrder.recipient_name"></div>
                            <div class="text-[11px] text-amber-300 font-semibold mt-0.5" x-text="latestAlarmOrder.delivery_time_slot"></div>
                        </div>
                    </div>
                    <template x-if="latestAlarmOrder.card_note">
                        <div class="pt-2 border-t border-white/10 text-xs text-amber-100 italic font-serif">
                            "<span x-text="latestAlarmOrder.card_note"></span>"
                        </div>
                    </template>
                </div>
            </template>

            <div class="flex flex-col sm:flex-row items-center gap-2 pt-2">
                <button type="button"
                        @click="dismissAlarm()"
                        class="w-full py-3.5 px-5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-md transition cursor-pointer flex items-center justify-center gap-2">
                    <i class="fas fa-check"></i>
                    <span>Sesi Kapat &amp; Ekranı Güncelle</span>
                </button>
                <button type="button"
                        @click="alarmModalOpen = false; flashingAlert = false; if(latestAlarmOrder) triggerCameraUpload(latestAlarmOrder.id);"
                        class="w-full sm:w-auto py-3.5 px-4 rounded-xl bg-white/10 hover:bg-white/20 text-white font-bold text-xs transition border border-white/15 cursor-pointer flex items-center justify-center gap-1.5">
                    <i class="fas fa-camera text-emerald-300"></i>
                    <span>Kamera</span>
                </button>
            </div>
        </div>
    </div>

    <script>
        window.__kdsOrderPayloads = @json($craftsmanOrderPayloads ?? []);
    </script>

    <!-- ÜRÜN GÖRSELİ & REÇETE ÖNİZLEME MODALI (HAZIRLAMAYA BAŞLA & BÜYÜT) -->
    <div x-show="productPreviewOpen"
         x-cloak
         @keydown.escape.window="if (productPreviewOpen) closeProductPreview(true)"
         @click="closeProductPreview(true)"
         class="fixed inset-0 z-[60] flex items-center justify-center p-3 sm:p-6 bg-black/85 backdrop-blur-sm">
        <div @click.stop
             class="bg-[#142419] border border-emerald-500/40 rounded-3xl max-w-2xl w-full overflow-hidden shadow-2xl flex flex-col max-h-[92vh]">

            <!-- Modal Üst Başlık -->
            <div class="px-5 py-3.5 bg-[#0f1f13] border-b border-white/10 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="font-mono font-black text-base text-white"
                              x-text="'#' + (previewOrder ? previewOrder.order_number : '')"></span>
                        <span x-show="previewStatusUpdated"
                              class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                            <i class="fas fa-check text-[9px]"></i>
                            Hazırlanmaya Başlandı
                        </span>
                        <span x-show="!previewStatusUpdated"
                              class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-white/10 text-white/80 border border-white/15">
                            Ürün Görseli
                        </span>
                    </div>
                    <div class="text-[11px] text-emerald-300 font-semibold mt-0.5 truncate"
                         x-text="previewOrder ? (previewOrder.recipient_name + ' • ' + previewOrder.district + ' • ' + previewOrder.delivery_slot) : ''"></div>
                </div>

                <button type="button"
                        @click="closeProductPreview(true)"
                        aria-label="Kapat"
                        class="w-9 h-9 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-sm transition cursor-pointer shrink-0">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <!-- Modal İçerik: Büyük Ürün Fotoğrafı & Detay -->
            <div class="p-4 sm:p-5 overflow-y-auto space-y-4 flex-1">
                <template x-if="currentPreviewItem">
                    <div class="space-y-3">
                        <div class="bg-white rounded-2xl p-3 flex items-center justify-center border border-emerald-500/20 shadow-inner min-h-[240px] sm:min-h-[300px]">
                            <img :src="currentPreviewItem.image"
                                 :alt="currentPreviewItem.name"
                                 class="max-h-[48vh] w-auto max-w-full object-contain rounded-xl">
                        </div>

                        <div class="flex items-center justify-between gap-3 bg-black/30 rounded-xl p-3 border border-white/10">
                            <div class="min-w-0">
                                <h3 class="font-black text-white text-sm sm:text-base leading-snug"
                                    x-text="currentPreviewItem.name"></h3>
                                <p x-show="currentPreviewItem.variant"
                                   class="text-xs font-bold text-emerald-300 mt-0.5"
                                   x-text="currentPreviewItem.variant"></p>
                            </div>
                            <span class="shrink-0 text-sm font-black px-3 py-1.5 rounded-xl bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 font-mono"
                                  x-text="currentPreviewItem.quantity + 'x'"></span>
                        </div>
                    </div>
                </template>

                <!-- Birden fazla ürün varsa hızlı seçim butonları -->
                <template x-if="previewOrder && previewOrder.items && previewOrder.items.length > 1">
                    <div class="space-y-1.5">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-white/45 block">
                            Siparişteki Diğer Ürünler (<span x-text="previewOrder.items.length"></span> Kalem):
                        </span>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="(it, idx) in previewOrder.items" :key="idx">
                                <button type="button"
                                        @click="previewActiveIdx = idx"
                                        class="flex items-center gap-2 p-1.5 pr-3 rounded-xl border text-left transition cursor-pointer"
                                        :class="previewActiveIdx === idx ? 'bg-emerald-500/20 border-emerald-400 text-white' : 'bg-white/5 border-white/10 text-white/70 hover:bg-white/10'">
                                    <img :src="it.image" alt="" class="w-9 h-9 rounded-lg object-contain bg-white shrink-0">
                                    <span class="text-xs font-bold max-w-[160px] truncate" x-text="it.quantity + 'x ' + it.name"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </template>

                <!-- Reçete / Operasyon / Kart Notu Referansı -->
                <template x-if="previewOrder && previewOrder.custom_bouquet">
                    <div class="bg-sky-950/60 border border-sky-500/30 rounded-xl p-3 space-y-2 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-sky-300"><i class="fas fa-receipt mr-1"></i> Özel Buket Reçetesi</span>
                            <span class="font-mono font-bold text-sky-200" x-text="previewOrder.custom_bouquet.total_stems + ' Dal'"></span>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="(st, sIdx) in previewOrder.custom_bouquet.stems" :key="sIdx">
                                <span class="px-2 py-0.5 rounded bg-white/10 text-[11px] font-semibold text-white">
                                    <span class="text-sky-300 font-mono" x-text="st.quantity + 'x'"></span>
                                    <span x-text="' ' + st.name"></span>
                                </span>
                            </template>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-[11px] pt-1 border-t border-white/10 text-white/80">
                            <div>Ambalaj: <strong class="text-white" x-text="previewOrder.custom_bouquet.package_color"></strong></div>
                            <div>Kurdele: <strong class="text-white" x-text="previewOrder.custom_bouquet.ribbon_color"></strong></div>
                        </div>
                    </div>
                </template>

                <template x-if="previewOrder && previewOrder.notes && !previewOrder.custom_bouquet">
                    <div class="p-3 rounded-xl bg-white/5 border border-white/10 text-xs text-white/80">
                        <span class="text-[10px] uppercase font-bold text-white/45 block mb-0.5">Sipariş Notu:</span>
                        <span x-text="previewOrder.notes"></span>
                    </div>
                </template>

                <template x-if="previewOrder && previewOrder.card_note">
                    <div class="p-3 rounded-xl bg-[#2b2518] border border-amber-500/30 text-amber-100 text-xs italic font-serif">
                        <span class="not-italic font-sans text-[10px] uppercase font-bold text-amber-400 block mb-0.5">Kart Notu:</span>
                        "<span x-text="previewOrder.card_note"></span>"
                    </div>
                </template>
            </div>

            <!-- Modal Alt Aksiyonlar -->
            <div class="p-4 bg-[#0f1f13] border-t border-white/10 grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <button type="button"
                        @click="const oid = previewOrder ? previewOrder.order_id : null; closeProductPreview(false); if (oid) triggerCameraUpload(oid);"
                        class="h-11 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-extrabold text-xs shadow-md transition flex items-center justify-center gap-2 cursor-pointer">
                    <i class="fas fa-camera"></i>
                    <span>Hazırladım, Fotoğraf Çek</span>
                </button>
                <button type="button"
                        @click="closeProductPreview(true)"
                        class="h-11 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-extrabold text-xs shadow-md transition flex items-center justify-center gap-2 cursor-pointer">
                    <i class="fas fa-check"></i>
                    <span x-text="reloadOnPreviewClose ? 'Tamam, Listeyi Güncelle' : 'Kapat'">Kapat</span>
                </button>
            </div>
        </div>
    </div>
</body>
</html>
