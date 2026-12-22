class SoundManager {
    constructor() {
        this.enabled = true;
        this.ctx = null;
        this.unlocked = false;
        this.bgm = null;
        this.bgmUrl = null;
        this.bgmEnabled = true;
        this.resultsBgm = null;
        this.resultsBgmUrl = null;
        this.resultsBgmDesired = false;
        this.resultsUnlockHandler = null;
        this.config = null;
        this.activeClips = {};
        this.brokenAudioUrls = new Set();
        this.chatSfxMuted = false;
        try {
            this.chatSfxMuted = localStorage.getItem('dg_chat_sfx_muted') === '1';
        } catch (e) { }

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
        if (cfg.sfx_enabled === '0' || cfg.sfx_enabled === false) return false;
        const cue = this.normalizeCue(name);
        if (cue === 'chat' && !overrideConfig) {
            const chatMode = String(cfg.chat_sfx_mode || 'enabled').toLowerCase();
            if (chatMode !== 'enabled' || this.chatSfxMuted) return false;
        }
        const cueVal = cfg[`sfx_cue_${cue}_enabled`];
        return cueVal !== '0' && cueVal !== false;
    }

    syncConfigFromPayload(features) {
        if (!features || typeof features !== 'object') return;
        this.config = { ...(this.config || {}), ...features };
        this.enabled = features.sfx_enabled !== '0' && features.sfx_enabled !== false;

        if (this.bgm) {
            this.bgm.volume = this.clamp01(this.config.music_volume, 0.3);
        }

        if (this.resultsBgmDesired) {
            if (this.isResultsMusicEnabled()) {
                this.startResultsMusic();
            } else {
                this.stopResultsMusic();
            }
        }
    }

    getChatSfxMode() {
        const cfg = this.config || {};
        const mode = String(cfg.chat_sfx_mode || 'enabled').toLowerCase();
        return ['enabled', 'disabled', 'hidden'].includes(mode) ? mode : 'enabled';
    }

    toggleChatSfx() {
        if (this.getChatSfxMode() !== 'enabled') return false;
        this.chatSfxMuted = !this.chatSfxMuted;
        try {
            localStorage.setItem('dg_chat_sfx_muted', this.chatSfxMuted ? '1' : '0');
        } catch (e) { }
        return !this.chatSfxMuted;
    }

    isChatSfxActive() {
        return this.getChatSfxMode() === 'enabled' && !this.chatSfxMuted && this.isCueEnabled('chat');
    }

    isResultsMusicEnabled(overrideConfig = null) {
        const cfg = overrideConfig || this.config || {};
        const val = cfg.results_music_enabled;
        return val === undefined ? true : (val === '1' || val === true || val === 1);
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
            this.playCustomClip(cue, customUrl, combinedScale, cfg);
            return;
        }

        this.triggerSynth(cue, cfg, combinedScale);
    }

    triggerSynth(cue, cfg = null, combinedScale = 0.8) {
        this.init();
        if (this.ctx && this.ctx.state === 'suspended') {
            this.ctx.resume().then(() => this.trigger(cue, cfg, combinedScale)).catch(() => { });
        } else {
            this.trigger(cue, cfg, combinedScale);
        }
    }

    resolveAudioUrl(rawUrl) {
        const root = typeof APP_ROOT !== 'undefined' ? APP_ROOT : '/';
        return /^https?:\/\//i.test(rawUrl) ? rawUrl : (root + String(rawUrl || '').replace(/^\/+/, ''));
    }

    playCustomClip(cue, rawUrl, volume, cfg = null) {
        try {
            const resolvedUrl = this.resolveAudioUrl(rawUrl);
            if (!resolvedUrl || this.brokenAudioUrls.has(resolvedUrl)) {
                this.triggerSynth(cue, cfg, volume);
                return;
            }

            this.stopCue(cue);
            const audio = new Audio(resolvedUrl);
            audio.volume = this.clamp01(volume, 0.8);
            this.activeClips[cue] = audio;

            let fellBack = false;
            const handleBroken = () => {
                if (fellBack) return;
                fellBack = true;
                this.brokenAudioUrls.add(resolvedUrl);
                if (this.activeClips[cue] === audio) {
                    delete this.activeClips[cue];
                }
                this.triggerSynth(cue, cfg, volume);
            };

            audio.addEventListener('error', handleBroken, { once: true });
            audio.addEventListener('ended', () => {
                if (this.activeClips[cue] === audio) {
                    delete this.activeClips[cue];
                }
            });
            audio.play().catch(() => {
                if (audio.error || audio.networkState === 3) {
                    handleBroken();
                }
            });
        } catch (e) {
            this.triggerSynth(cue, cfg, volume);
        }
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
            case 'chat':
                // Subtle, unobtrusive message ping
                this.tone(620, oscType, 0.055, 0.10 * scale);
                setTimeout(() => this.tone(880, oscType, 0.065, 0.08 * scale), 32);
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
        if (this.resultsBgmDesired || !this.bgmEnabled || !this.config || this.config.lobby_music_enabled === '0' || this.config.lobby_music_enabled === false) return;

        const url = this.config.lobby_music_url;
        if (!url) return;
        const fullUrl = this.resolveAudioUrl(url);
        if (!fullUrl || this.brokenAudioUrls.has(fullUrl)) return;

        if (this.bgm) {
            if (this.bgmUrl !== fullUrl) {
                this.stopBGM();
            } else {
                this.bgm.volume = this.clamp01(this.config.music_volume, 0.3);
                return;
            }
        }

        this.bgmUrl = fullUrl;
        this.bgm = new Audio(fullUrl);
        this.bgm.loop = true;
        this.bgm.volume = this.clamp01(this.config.music_volume, 0.3);
        this.bgm.addEventListener('error', () => {
            this.brokenAudioUrls.add(fullUrl);
            this.stopBGM();
        }, { once: true });

        if (this.ctx && this.ctx.state === 'suspended') {
            this.ctx.resume().catch(() => { });
        }

        this.bgm.play().catch(() => { });
    }

    stopBGM() {
        if (this.bgm) {
            try { this.bgm.pause(); } catch (e) { }
            this.bgm = null;
            this.bgmUrl = null;
        }
    }

    startResultsMusic() {
        const cfg = this.config || (typeof window !== 'undefined' && window.GAME_CONFIG ? window.GAME_CONFIG : {});
        if (!this.isResultsMusicEnabled(cfg)) {
            this.stopResultsMusic();
            return;
        }

        // Result screen music must play exclusively with no lobby BGM overlap
        this.stopBGM();
        this.resultsBgmDesired = true;

        const defaultPath = 'assets/music/results_celebration.wav';
        const rawUrl = String(cfg.results_music_url || defaultPath).trim() || defaultPath;
        let fullUrl = this.resolveAudioUrl(rawUrl);
        const defaultFullUrl = this.resolveAudioUrl(defaultPath);
        if (this.brokenAudioUrls.has(fullUrl)) {
            if (fullUrl === defaultFullUrl || this.brokenAudioUrls.has(defaultFullUrl)) {
                return;
            }
            fullUrl = defaultFullUrl;
        }
        const vol = this.clamp01(cfg.results_music_volume, 0.45);

        if (this.resultsBgm && this.resultsBgmUrl === fullUrl) {
            this.resultsBgm.volume = vol;
            if (this.resultsBgm.paused && this.resultsBgmDesired) {
                this.resultsBgm.play().catch(() => this.attachResultsUnlockRetry());
            }
            return;
        }

        this.clearResultsBgmInstance();
        this.resultsBgmUrl = fullUrl;
        const audio = new Audio(fullUrl);
        audio.loop = true;
        audio.volume = vol;
        this.resultsBgm = audio;

        audio.addEventListener('error', () => {
            this.brokenAudioUrls.add(fullUrl);
            if (this.resultsBgm === audio) {
                this.clearResultsBgmInstance();
                if (fullUrl !== defaultFullUrl && !this.brokenAudioUrls.has(defaultFullUrl) && this.resultsBgmDesired) {
                    this.startResultsMusic();
                }
            }
        }, { once: true });

        if (this.ctx && this.ctx.state === 'suspended') {
            this.ctx.resume().catch(() => { });
        }

        audio.play().catch(() => {
            if (!audio.error && audio.networkState !== 3) {
                this.attachResultsUnlockRetry();
            }
        });
    }

    attachResultsUnlockRetry() {
        if (this.resultsUnlockHandler || !this.resultsBgmDesired) return;
        const retry = () => {
            document.removeEventListener('pointerdown', retry);
            document.removeEventListener('touchstart', retry);
            document.removeEventListener('keydown', retry);
            this.resultsUnlockHandler = null;
            if (this.resultsBgmDesired && this.resultsBgm && this.isResultsMusicEnabled()) {
                this.resultsBgm.play().catch(() => { });
            }
        };
        this.resultsUnlockHandler = retry;
        document.addEventListener('pointerdown', retry, { once: true });
        document.addEventListener('touchstart', retry, { once: true });
        document.addEventListener('keydown', retry, { once: true });
    }

    clearResultsBgmInstance() {
        if (this.resultsUnlockHandler) {
            document.removeEventListener('pointerdown', this.resultsUnlockHandler);
            document.removeEventListener('touchstart', this.resultsUnlockHandler);
            document.removeEventListener('keydown', this.resultsUnlockHandler);
            this.resultsUnlockHandler = null;
        }
        if (this.resultsBgm) {
            try {
                this.resultsBgm.pause();
                this.resultsBgm.currentTime = 0;
            } catch (e) { }
            this.resultsBgm = null;
            this.resultsBgmUrl = null;
        }
    }

    stopResultsMusic() {
        this.resultsBgmDesired = false;
        this.clearResultsBgmInstance();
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
