class SoundManager {
    constructor() {
        this.enabled = true;
        this.ctx = null;
        this.unlocked = false;
        this.bgm = null;
        this.bgmEnabled = true;
        this.config = null;
        this.activeClips = {};

        if (typeof APP_ROOT !== 'undefined') {
            this.loadConfig();
        }

        const unlock = async () => {
            this.init();
            if (this.ctx) {
                try {
                    if (this.ctx.state !== 'running') {
                        await this.ctx.resume();
                    }
                    if (this.ctx.state === 'running') {
                        this.unlocked = true;
                        if (!this.config) {
                            this.loadConfig();
                        }
                        document.removeEventListener('click', unlock);
                        document.removeEventListener('touchstart', unlock);
                        document.removeEventListener('keydown', unlock);
                    }
                } catch (e) {
                    console.error("Audio unlock failed", e);
                }
            }
        };

        document.addEventListener('click', unlock);
        document.addEventListener('touchstart', unlock);
        document.addEventListener('keydown', unlock);
    }

    normalizeCue(name) {
        if (name === 'win') return 'results';
        return String(name || '').toLowerCase();
    }

    clamp01(value, fallback = 1) {
        const parsed = parseFloat(value);
        if (Number.isNaN(parsed)) return fallback;
        return Math.max(0, Math.min(1, parsed));
    }

    async loadConfig() {
        if (typeof APP_ROOT === 'undefined') return;
        try {
            const res = await (await fetch(APP_ROOT + 'api/settings')).json();
            if (res.success && res.data && res.data.settings) {
                this.config = res.data.settings;
                this.bgmEnabled = this.config.lobby_music_enabled === '1';
                this.enabled = this.config.sfx_enabled !== '0';
            }
        } catch (e) { }
    }

    init() {
        if (!this.ctx) {
            try {
                const AudioContext = window.AudioContext || window.webkitAudioContext;
                this.ctx = new AudioContext();
            } catch (e) { return; }
        }
    }

    isCueEnabled(name, overrideConfig = null) {
        const cfg = overrideConfig || this.config || {};
        if (!overrideConfig && !this.enabled) return false;
        if (cfg.sfx_enabled === '0') return false;
        const cue = this.normalizeCue(name);
        return cfg[`sfx_cue_${cue}_enabled`] !== '0';
    }

    play(name, overrideConfig = null) {
        const cue = this.normalizeCue(name);
        const cfg = overrideConfig || this.config || {};
        if (!this.isCueEnabled(cue, cfg)) return;

        const globalVol = this.clamp01(cfg.sfx_volume, 0.8);
        const cueVol = this.clamp01(cfg[`sfx_cue_${cue}_volume`], 1);
        const combinedScale = this.clamp01(globalVol * cueVol, 0.8);
        if (combinedScale <= 0) return;

        const customUrl = String(cfg[`sfx_cue_${cue}_url`] || '').trim();
        if (customUrl !== '') {
            this.playCustomClip(cue, customUrl, combinedScale);
            return;
        }

        this.init();
        if (this.ctx && this.ctx.state === 'suspended') {
            this.ctx.resume().then(() => this.trigger(cue, cfg, combinedScale)).catch(() => { });
        } else {
            this.trigger(cue, cfg, combinedScale);
        }
    }

    playCustomClip(cue, rawUrl, volume) {
        try {
            this.stopCue(cue);
            const root = typeof APP_ROOT !== 'undefined' ? APP_ROOT : '/';
            const resolvedUrl = /^https?:\/\//i.test(rawUrl) ? rawUrl : (root + rawUrl.replace(/^\/+/, ''));
            const audio = new Audio(resolvedUrl);
            audio.volume = this.clamp01(volume, 0.8);
            this.activeClips[cue] = audio;
            audio.addEventListener('ended', () => {
                if (this.activeClips[cue] === audio) {
                    delete this.activeClips[cue];
                }
            });
            audio.play().catch(err => {
                console.warn(`SFX clip play failed for ${cue}:`, err);
            });
        } catch (e) { }
    }

    stopCue(name) {
        const cue = this.normalizeCue(name);
        const clip = this.activeClips[cue];
        if (clip) {
            try {
                clip.pause();
                clip.currentTime = 0;
            } catch (e) { }
            delete this.activeClips[cue];
        }
    }

    trigger(name, overrideConfig = null, combinedScale = null) {
        const cue = this.normalizeCue(name);
        const cfg = overrideConfig || this.config || {};
        const profile = cfg.sfx_profile ? cfg.sfx_profile : 'playful';
        const oscType = profile === 'arcade' ? 'square' : (profile === 'soft' ? 'triangle' : 'sine');
        const profileScale = profile === 'arcade' ? 0.65 : (profile === 'soft' ? 0.75 : 1);

        const globalVol = this.clamp01(cfg.sfx_volume, 0.8);
        const cueVol = this.clamp01(cfg[`sfx_cue_${cue}_volume`], 1);
        const volumeScale = combinedScale !== null ? combinedScale : this.clamp01(globalVol * cueVol, 0.8);
        const scale = volumeScale * profileScale;

        switch (cue) {
            case 'pop':
                this.tone(800, oscType, 0.09, 0.16 * scale);
                break;
            case 'ding':
                this.tone(1046.5, oscType, 0.75, 0.2 * scale);
                this.tone(523.25, oscType, 0.75, 0.18 * scale);
                break;
            case 'tick':
                this.tone(1200, profile === 'arcade' ? 'square' : 'triangle', 0.03, 0.09 * scale);
                break;
            case 'start':
                this.arpeggio([523.25, 659.25, 783.99, 1046.5], 0.08, oscType, 0.18, 0.14 * scale);
                break;
            case 'achieve':
                this.arpeggio([523.25, 659.25, 783.99, 1046.5], 0.075, oscType, 0.22, 0.16 * scale);
                break;
            case 'success':
                this.arpeggio([659.25, 830.61, 987.77, 1318.51], 0.065, oscType, 0.22, 0.16 * scale);
                setTimeout(() => this.tone(1318.51, oscType, 0.35, 0.15 * scale), 260);
                break;
            case 'results':
                // Celebratory podium fanfare cadence + warm major sustain
                this.arpeggio([523.25, 659.25, 783.99, 1046.5, 1318.51, 1567.98], 0.085, oscType, 0.24, 0.16 * scale);
                setTimeout(() => {
                    this.tone(1046.5, oscType, 0.65, 0.2 * scale);
                    this.tone(1318.51, oscType, 0.65, 0.14 * scale);
                    this.tone(523.25, oscType, 0.7, 0.14 * scale);
                }, 540);
                break;
        }
    }

    playBGM() {
        if (!this.bgmEnabled || !this.config || this.bgm) return;

        const url = this.config.lobby_music_url;
        if (!url) return;
        const fullUrl = /^https?:\/\//i.test(url) ? url : (APP_ROOT + url.replace(/^\/+/, ''));

        this.bgm = new Audio(fullUrl);
        this.bgm.loop = true;
        this.bgm.volume = this.clamp01(this.config.music_volume, 0.3);

        if (this.ctx && this.ctx.state === 'suspended') {
            this.ctx.resume().catch(() => { });
        }

        this.bgm.play().catch(e => {
            console.warn("BGM play blocked or failed", e);
        });
    }

    stopBGM() {
        if (this.bgm) {
            this.bgm.pause();
            this.bgm = null;
        }
    }

    toggleBGM() {
        this.bgmEnabled = !this.bgmEnabled;
        if (this.bgmEnabled) {
            this.playBGM();
        } else {
            this.stopBGM();
        }
        return this.bgmEnabled;
    }

    getBGMStatus() {
        return this.bgmEnabled;
    }

    tone(freq, type, duration, vol) {
        if (!this.ctx || !this.enabled) return;
        try {
            const safeVol = Math.max(0.001, Math.min(0.9, vol));
            const t = this.ctx.currentTime;
            const osc = this.ctx.createOscillator();
            const gain = this.ctx.createGain();
            osc.type = type;
            osc.frequency.setValueAtTime(freq, t);
            gain.gain.setValueAtTime(0, t);
            gain.gain.linearRampToValueAtTime(safeVol, t + 0.012);
            gain.gain.exponentialRampToValueAtTime(0.001, t + duration);
            osc.connect(gain);
            gain.connect(this.ctx.destination);
            osc.start(t);
            osc.stop(t + duration + 0.1);
        } catch (e) { }
    }

    arpeggio(notes, interval, type = 'sine', noteDuration = 0.2, noteVol = 0.12) {
        notes.forEach((n, i) => {
            setTimeout(() => this.tone(n, type, noteDuration, noteVol), i * 1000 * interval);
        });
    }
}

const sfx = new SoundManager();
