(function () {
    'use strict';

    window.TazeVillainBell = {
        audio: null,
        src: '/audio/siparis-geldi-villain.mp3',
        unlocked: false,
        playGen: 0,
        bound: false,

        ensureAudio(src) {
            if (src) {
                this.src = src;
            }
            if (!this.audio) {
                this.audio = new Audio(this.src);
                this.audio.preload = 'auto';
                this.audio.volume = 1.0;
            } else if (src && this.audio.dataset.baseSrc !== src) {
                this.audio.src = src;
            }
            if (src && this.audio) {
                this.audio.dataset.baseSrc = src;
            }
            return this.audio;
        },

        unlock() {
            if (this.unlocked) {
                return;
            }
            const audio = this.ensureAudio();
            if (!audio || !audio.paused) {
                return;
            }
            const gen = this.playGen;
            try {
                const prevMuted = audio.muted;
                audio.muted = true;
                const p = audio.play();
                if (p && typeof p.then === 'function') {
                    p.then(() => {
                        if (this.playGen === gen) {
                            audio.pause();
                            audio.currentTime = 0;
                            audio.muted = prevMuted;
                        }
                        this.unlocked = true;
                    }).catch(() => {
                        if (this.playGen === gen) {
                            audio.muted = prevMuted;
                        }
                    });
                }
            } catch (e) {}
        },

        bindAutoUnlock(src) {
            this.ensureAudio(src);
            if (this.bound) {
                return;
            }
            this.bound = true;
            const onInteract = (ev) => {
                if (ev.target && ev.target.closest && ev.target.closest('[data-villain-bell-control]')) {
                    return;
                }
                this.unlock();
                if (this.unlocked) {
                    document.removeEventListener('pointerdown', onInteract);
                    document.removeEventListener('keydown', onInteract);
                }
            };
            document.addEventListener('pointerdown', onInteract, { passive: true });
            document.addEventListener('keydown', onInteract, { passive: true });
        },

        play(src) {
            this.playGen += 1;
            const audio = this.ensureAudio(src);
            try {
                audio.muted = false;
                audio.volume = 1.0;
                audio.pause();
                audio.currentTime = 0;
                const playPromise = audio.play();
                if (playPromise && typeof playPromise.then === 'function') {
                    playPromise.then(() => {
                        this.unlocked = true;
                    }).catch(() => {
                        this.playFallback();
                    });
                }
            } catch (e) {
                this.playFallback();
            }
        },

        stop() {
            this.playGen += 1;
            if (this.audio) {
                try {
                    this.audio.pause();
                    this.audio.currentTime = 0;
                } catch (e) {}
            }
            if ('speechSynthesis' in window) {
                try {
                    window.speechSynthesis.cancel();
                } catch (e) {}
            }
        },

        playFallback() {
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (AudioCtx) {
                    const ctx = new AudioCtx();
                    if (ctx.state === 'suspended') {
                        ctx.resume().catch(() => {});
                    }
                    const notes = [
                        { f: 440.0, start: 0.0, dur: 0.18, type: 'triangle', gain: 0.3 },
                        { f: 311.13, start: 0.14, dur: 0.35, type: 'triangle', gain: 0.35 },
                    ];
                    notes.forEach((n) => {
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = n.type;
                        osc.frequency.setValueAtTime(n.f, ctx.currentTime + n.start);
                        gain.gain.setValueAtTime(0.0001, ctx.currentTime + n.start);
                        gain.gain.linearRampToValueAtTime(n.gain, ctx.currentTime + n.start + 0.015);
                        gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + n.start + n.dur);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start(ctx.currentTime + n.start);
                        osc.stop(ctx.currentTime + n.start + n.dur);
                    });
                }

                if ('speechSynthesis' in window) {
                    window.speechSynthesis.cancel();
                    const u = new SpeechSynthesisUtterance('Siparişiniz geldi! Ha ha ha ha ha!');
                    u.lang = 'tr-TR';
                    u.pitch = 0.6;
                    u.rate = 0.92;
                    window.speechSynthesis.speak(u);
                }
            } catch (err) {}
        },
    };
})();
