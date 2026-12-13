

import Alpine from 'alpinejs';

window.Alpine = Alpine;

window.tbScheduleHelper = {
    normalizeKey(raw) {
        return String(raw || '').replace(/\s+/g, '');
    },
    currentMinutes(cfg, bootEpochMs) {
        const elapsedMins = Math.floor(Math.max(0, Date.now() - (bootEpochMs || Date.now())) / 60000);
        return Number(cfg?.nowMinutes || 0) + elapsedMins;
    },
    availableSlots(cfg, dateStr, bootEpochMs) {
        if (!cfg || !dateStr || dateStr < cfg.todayIso) return [];
        if (dateStr === cfg.todayIso) {
            if (!cfg.sameDayAllowed) return [];
            const nowM = this.currentMinutes(cfg, bootEpochMs);
            return (cfg.slots || []).filter(s => nowM < Number(s.startMinutes));
        }
        return cfg.slots || [];
    },
    isDateAllowed(cfg, dateStr, bootEpochMs) {
        if (!cfg || !dateStr || dateStr < cfg.todayIso) return false;
        if (dateStr === cfg.todayIso) {
            return Boolean(cfg.sameDayAllowed) && this.availableSlots(cfg, dateStr, bootEpochMs).length > 0;
        }
        return true;
    },
    isSlotAvailable(cfg, slotOrKey, dateStr, bootEpochMs) {
        if (!this.isDateAllowed(cfg, dateStr, bootEpochMs)) return false;
        const norm = this.normalizeKey(slotOrKey);
        const found = (cfg.slots || []).find(s => s.key === norm);
        if (!found) return false;
        if (dateStr === cfg.todayIso) {
            return this.currentMinutes(cfg, bootEpochMs) < Number(found.startMinutes);
        }
        return true;
    },
    pickFirstSlot(cfg, dateStr, preferSpaced = false, bootEpochMs = Date.now()) {
        const list = this.availableSlots(cfg, dateStr, bootEpochMs);
        if (!list.length) return '';
        return preferSpaced ? list[0].label : list[0].key;
    },
};

document.addEventListener('alpine:init', () => {
    const readJson = (key, fallback) => {
        try {
            const raw = localStorage.getItem(key);
            return raw ? JSON.parse(raw) : fallback;
        } catch (e) {
            return fallback;
        }
    };

    Alpine.store('favorites', {
        ids: readJson('tb_favorites', []).map(Number).filter(n => !Number.isNaN(n)),
        has(id) {
            return this.ids.includes(Number(id));
        },
        toggle(id) {
            const num = Number(id);
            if (this.has(num)) {
                this.ids = this.ids.filter(x => x !== num);
            } else {
                this.ids = [num, ...this.ids];
            }
            try {
                localStorage.setItem('tb_favorites', JSON.stringify(this.ids));
            } catch (e) {}
        },
        get count() {
            return this.ids.length;
        }
    });

    Alpine.store('recent', {
        items: readJson('tb_recent_products', []),
        add(prod) {
            if (!prod || !prod.id) return;
            const list = this.items.filter(x => Number(x.id) !== Number(prod.id));
            list.unshift(prod);
            this.items = list.slice(0, 6);
            try {
                localStorage.setItem('tb_recent_products', JSON.stringify(this.items));
            } catch (e) {}
        }
    });

    Alpine.store('location', {
        regionId: null,
        label: '',
        city: '',
        district: '',
        initFromServer(data) {
            if (!data) return;
            if (data.region_id) this.regionId = Number(data.region_id);
            if (data.label) this.label = data.label;
            if (data.city) this.city = data.city;
            if (data.district) this.district = data.district;
        },
        async select(item) {
            if (!item || !item.region_id) return;
            this.regionId = Number(item.region_id);
            this.label = item.display_label || item.label;
            this.city = item.city || 'İstanbul';
            this.district = item.district || '';

            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                await fetch('/api/delivery-region', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                    body: JSON.stringify({
                        region_id: this.regionId,
                        display_label: this.label,
                        neighborhood: item.label || '',
                        full_address: item.full_address || '',
                    }),
                });
            } catch (e) {}
        }
    });
});

Alpine.start();

// Lightweight delegated handlers for product-card hover images and favorite toggles (eliminates ~40 per-card Alpine x-data scopes)
(() => {
    const paintFavBtn = (btn, active) => {
        btn.dataset.favActive = active ? '1' : '0';
        btn.setAttribute('aria-label', active ? 'Favorilerden çıkar' : 'Favorilere ekle');
        btn.classList.toggle('text-rose-600', active);
        btn.classList.toggle('border-rose-200', active);
        btn.classList.toggle('text-slate-600', !active);
        const svg = btn.querySelector('svg');
        if (svg) svg.setAttribute('fill', active ? 'currentColor' : 'none');
    };

    const syncFavorites = () => {
        const store = window.Alpine?.store?.('favorites');
        if (!store || !store.ids || store.ids.length === 0) return;
        document.querySelectorAll('[data-fav-toggle]').forEach((btn) => {
            const id = Number(btn.dataset.favToggle);
            if (store.has(id)) paintFavBtn(btn, true);
        });
    };

    const loadHoverImg = (trigger) => {
        if (!trigger || trigger.dataset.hoverLoaded === '1') return;
        const src = trigger.dataset.hoverSrc;
        const container = trigger.tagName === 'IMG' ? trigger.parentElement : trigger;
        if (!src || !container) return;
        trigger.dataset.hoverLoaded = '1';
        const img = document.createElement('img');
        img.src = src;
        img.alt = trigger.dataset.hoverAlt || '';
        img.width = 320;
        img.height = 320;
        img.decoding = 'async';
        img.className = trigger.dataset.hoverCls || 'absolute inset-0 w-full h-full block object-contain p-2 bg-white opacity-0 group-hover:opacity-100 transition-opacity duration-300 pointer-events-none';
        container.appendChild(img);
    };

    window.tbToggleFav = (id) => {
        const numId = Number(id);
        const store = window.Alpine?.store?.('favorites');
        if (!store || Number.isNaN(numId)) return;
        store.toggle(numId);
        const active = store.has(numId);
        document.querySelectorAll(`[data-fav-toggle="${numId}"]`).forEach((el) => paintFavBtn(el, active));
    };

    const resolveHoverTrigger = (target) => {
        const direct = target?.closest?.('[data-hover-src]');
        if (direct) return direct;
        return target?.closest?.('a')?.querySelector?.('[data-hover-src]') || null;
    };

    document.addEventListener('pointerover', (e) => {
        const trigger = resolveHoverTrigger(e.target);
        if (trigger) loadHoverImg(trigger);
    }, { passive: true });

    document.addEventListener('touchstart', (e) => {
        const trigger = resolveHoverTrigger(e.target);
        if (trigger) loadHoverImg(trigger);
    }, { passive: true });

    const scheduleSync = window.requestIdleCallback || ((cb) => setTimeout(cb, 60));
    scheduleSync(syncFavorites);

    window.tbUpdateCartBadges = (count) => {
        const num = Number(count || 0);
        document.querySelectorAll('[data-cart-badge]').forEach((el) => {
            el.textContent = String(num);
            el.classList.toggle('hidden', num <= 0);
            if (num > 0) {
                if (!el.classList.contains('flex') && !el.classList.contains('inline-flex')) {
                    el.classList.add('inline-flex');
                }
            }
        });
    };

    let toastTimer = null;
    window.tbShowCartToast = (message, cartUrl = '/sepet', isError = false) => {
        let el = document.getElementById('tb-cart-toast');
        if (!el) {
            el = document.createElement('div');
            el.id = 'tb-cart-toast';
            el.className = 'fixed bottom-20 lg:bottom-6 left-1/2 -translate-x-1/2 z-[90] px-4 py-3 rounded-2xl shadow-2xl border flex items-center gap-3 text-xs font-bold transition-all';
            document.body.appendChild(el);
        }
        el.className = isError
            ? 'fixed bottom-20 lg:bottom-6 left-1/2 -translate-x-1/2 z-[90] px-4 py-3 rounded-2xl shadow-2xl border border-rose-300 bg-rose-600 text-white flex items-center gap-3 text-xs font-bold'
            : 'fixed bottom-20 lg:bottom-6 left-1/2 -translate-x-1/2 z-[90] px-4 py-3 rounded-2xl shadow-2xl border border-emerald-200 bg-slate-900 text-white flex items-center gap-3 text-xs font-bold';
        el.innerHTML = '';
        const text = document.createElement('span');
        text.textContent = message;
        el.appendChild(text);
        if (!isError) {
            const link = document.createElement('a');
            link.href = cartUrl;
            link.textContent = 'Sepete Git →';
            link.className = 'px-3 py-1 rounded-full bg-emerald-600 hover:bg-emerald-500 text-white font-black whitespace-nowrap';
            el.appendChild(link);
        }
        el.style.display = 'flex';
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => { el.style.display = 'none'; }, 3500);
    };

    window.tbQuickAddToCart = async (productId, btn) => {
        if (!productId || (btn && btn.dataset.busy === '1')) return;
        const originalText = btn ? btn.textContent : 'Sepete Ekle';
        if (btn) {
            btn.dataset.busy = '1';
            btn.textContent = 'Ekleniyor...';
        }
        try {
            const postQuickAdd = async (csrfToken) => {
                return fetch('/sepet/ekle/' + encodeURIComponent(productId), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ quantity: 1 }),
                });
            };
            let token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            let res = await postQuickAdd(token);
            if (res.status === 419 && typeof window.tbRefreshCsrfToken === 'function') {
                const fresh = await window.tbRefreshCsrfToken();
                if (fresh) {
                    res = await postQuickAdd(fresh);
                }
            }
            const data = await res.json().catch(() => ({}));
            if (res.ok && data.status === 'success') {
                window.tbUpdateCartBadges(data.cartCount);
                const price = Number(btn?.dataset?.productPrice || 0);
                const name = btn?.dataset?.productName || '';
                if (typeof window.tbTrack === 'function') {
                    window.tbTrack('add_to_cart', { product_id: Number(productId), value: price });
                }
                if (typeof window.gtag === 'function') {
                    window.gtag('event', 'add_to_cart', { currency: 'TRY', value: price, items: [{ item_id: 'FLW-' + productId, item_name: name, price, quantity: 1 }] });
                    const atcConv = window.tbTagConfig?.conversions?.add_to_cart;
                    if (atcConv) {
                        window.gtag('event', 'conversion', { send_to: atcConv, value: price, currency: 'TRY' });
                    }
                }
                if (typeof window.fbq === 'function') {
                    window.fbq('track', 'AddToCart', { content_ids: ['FLW-' + productId], content_type: 'product', value: price, currency: 'TRY' });
                }
                if (btn) {
                    btn.textContent = 'Eklendi ✓';
                    btn.classList.remove('bg-rose-600', 'hover:bg-rose-700');
                    btn.classList.add('bg-emerald-700', 'hover:bg-emerald-800');
                    setTimeout(() => {
                        btn.textContent = originalText;
                        btn.classList.remove('bg-emerald-700', 'hover:bg-emerald-800');
                        btn.classList.add('bg-rose-600', 'hover:bg-rose-700');
                        btn.dataset.busy = '0';
                    }, 1600);
                }
                window.tbShowCartToast((name ? name + ' sepete eklendi!' : 'Ürün sepete eklendi!'), data.cartUrl || '/sepet', false);
            } else {
                if (btn) {
                    btn.textContent = originalText;
                    btn.dataset.busy = '0';
                }
                window.tbShowCartToast(data.message || 'Sepete eklenemedi, lütfen tekrar deneyin.', '/sepet', true);
            }
        } catch (e) {
            if (btn) {
                btn.textContent = originalText;
                btn.dataset.busy = '0';
            }
            window.tbShowCartToast('Bağlantı hatası oluştu, lütfen tekrar deneyin.', '/sepet', true);
        }
    };
})();
