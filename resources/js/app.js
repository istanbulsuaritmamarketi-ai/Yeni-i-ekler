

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
                    }),
                });
            } catch (e) {}
        }
    });
});

Alpine.start();
