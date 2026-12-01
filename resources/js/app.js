

import Alpine from 'alpinejs';

window.Alpine = Alpine;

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
