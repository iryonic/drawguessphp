/**
 * DrawGuess WebRTC Peer-to-Peer Voice Chat Manager
 * Enforces admin scope controls (always, lobby_only, game_only, disabled),
 * auto-mutes active drawer when configured, and signals over Laravel DB API.
 */
class VoiceChatManager {
    constructor() {
        const cfg = (typeof window !== 'undefined' && window.GAME_CONFIG) ? window.GAME_CONFIG : {};
        this.scope = cfg.voiceScope || 'always';
        this.allowedNow = cfg.voiceEnabled !== false && cfg.voiceAllowedNow !== false && this.scope !== 'disabled';
        this.muteDrawer = cfg.voiceMuteDrawer !== false;
        this.maxParticipants = Number(cfg.voiceMaxParticipants || 12);
        this.iceServers = Array.isArray(cfg.voiceIceServers) && cfg.voiceIceServers.length > 0
            ? cfg.voiceIceServers
            : [{ urls: ['stun:stun.l.google.com:19302', 'stun:stun1.l.google.com:19302'] }];

        this.myPlayerId = (typeof player !== 'undefined' && player && (player.id || player.player_id))
            ? Number(player.id || player.player_id)
            : null;
        this.joined = false;
        this.joining = false;
        this.muted = false;
        this.drawerForceMuted = false;
        this.dictationPrivacyMute = false;
        this.listenOnly = false;
        this.localStream = null;

        this.peers = new Map();
        this.locallyMutedPeers = new Set();
        this.outboundSignals = [];
        this.lastSignalId = 0;
        this.syncTimer = null;
        this.syncInFlight = false;
        this.lastPlayersSnapshot = [];
        this.lastStatus = 'lobby';
    }

    apiHeaders(extra = {}) {
        const p = (typeof player !== 'undefined' && player) ? player : {};
        return {
            'X-Player-Token': p.token || '',
            ...extra
        };
    }

    rootUrl() {
        return typeof APP_ROOT !== 'undefined' ? APP_ROOT : '/';
    }

    syncFromGameState(data) {
        if (!data || typeof data !== 'object') return;
        this.myPlayerId = data.me ? Number(data.me) : this.myPlayerId;
        this.lastStatus = (data.round && data.round.status) ? data.round.status : (data.room?.status || 'lobby');

        const f = data.features || {};
        if (f.voice_chat_enabled === false) {
            this.scope = 'disabled';
            this.allowedNow = false;
        } else {
            if (typeof f.voice_chat_scope === 'string') this.scope = f.voice_chat_scope;
            if (typeof f.voice_allowed_now === 'boolean') this.allowedNow = f.voice_allowed_now;
        }
        if (typeof f.voice_mute_drawer === 'boolean') this.muteDrawer = f.voice_mute_drawer;
        if (f.voice_max_participants !== undefined) this.maxParticipants = Number(f.voice_max_participants) || 12;
        if (Array.isArray(f.voice_ice_servers) && f.voice_ice_servers.length > 0) {
            this.iceServers = f.voice_ice_servers;
        }

        const players = Array.isArray(data.players) ? data.players : [];
        this.lastPlayersSnapshot = players;

        const isMeDrawer = data.me !== undefined && data.round && Number(data.me) === Number(data.round.drawer_id);
        this.drawerForceMuted = Boolean(
            this.muteDrawer &&
            isMeDrawer &&
            ['countdown', 'drawing'].includes(this.lastStatus)
        );

        if (this.joined && (!this.allowedNow || this.scope === 'disabled')) {
            const msg = this.scope === 'disabled'
                ? 'Audio chat was disabled by administrator.'
                : (this.scope === 'lobby_only'
                    ? 'Voice chat disconnected — Waiting Lobby Only mode is active.'
                    : 'Voice chat disconnected for this match phase.');
            this.leaveVoice(false, msg);
        } else if (this.joined) {
            this.applyLocalTrackMute();
            this.reconcilePeers(players.filter(p => p.voice_joined && Number(p.id) !== Number(this.myPlayerId)));
        }

        this.updateUI(players);
    }

    applyLocalTrackMute() {
        if (!this.localStream) return;
        const effectiveMuted = this.muted || this.drawerForceMuted || this.dictationPrivacyMute;
        this.localStream.getAudioTracks().forEach(track => {
            track.enabled = !effectiveMuted;
        });
    }

    setDictationPrivacyMute(active) {
        this.dictationPrivacyMute = Boolean(active);
        this.applyLocalTrackMute();
    }

    async toggleJoin() {
        if (this.joining) return;
        if (this.joined) {
            await this.leaveVoice(true);
            return;
        }
        await this.joinVoice();
    }

    async joinVoice() {
        if (this.joined || this.joining) return;
        if (!this.allowedNow || this.scope === 'disabled') {
            this.notify(this.phaseRestrictionMessage());
            return;
        }

        if (typeof RTCPeerConnection === 'undefined') {
            if (typeof dgAlert === 'function') {
                dgAlert('Your browser does not support WebRTC audio chat.', { title: 'Audio Chat Unsupported', icon: 'mic' });
            }
            return;
        }

        this.joining = true;
        this.listenOnly = false;
        this.updateUI(this.lastPlayersSnapshot);

        let stream = null;
        try {
            if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
                stream = await navigator.mediaDevices.getUserMedia({
                    audio: {
                        echoCancellation: true,
                        noiseSuppression: true,
                        autoGainControl: true
                    }
                });
            } else {
                this.listenOnly = true;
                this.muted = true;
                this.notify('Microphone requires HTTPS or localhost — joined voice in listen-only mode.');
            }
        } catch (err) {
            this.listenOnly = true;
            this.muted = true;
            const hint = !window.isSecureContext
                ? 'Microphone requires HTTPS on LAN — joined voice in listen-only mode.'
                : 'Microphone unavailable or denied — joined voice in listen-only mode.';
            this.notify(hint);
        }

        try {
            const response = await fetch(`${this.rootUrl()}api/voice/state`, {
                method: 'POST',
                headers: this.apiHeaders({ 'Content-Type': 'application/x-www-form-urlencoded' }),
                body: new URLSearchParams({
                    joined: '1',
                    muted: (this.muted || this.listenOnly) ? '1' : '0'
                })
            });
            const res = await response.json().catch(() => null);
            if (!response.ok || !res || !res.success) {
                if (stream) stream.getTracks().forEach(t => t.stop());
                this.listenOnly = false;
                this.notify((res && res.error) ? res.error : 'Unable to join audio chat right now.');
                return;
            }

            this.localStream = stream;
            this.joined = true;
            this.lastSignalId = 0;
            this.outboundSignals = [];
            if (res.data && res.data.player_id) {
                this.myPlayerId = Number(res.data.player_id);
            }
            this.applyLocalTrackMute();

            try { if (typeof sfx !== 'undefined') sfx.play('pop'); } catch (e) { }
            if (typeof sfx !== 'undefined' && sfx.bgm) {
                sfx.bgm.volume = Math.min(sfx.bgm.volume, 0.12);
            }

            const peers = (res.data && Array.isArray(res.data.peers)) ? res.data.peers : [];
            this.reconcilePeers(peers);
            this.startSyncLoop();
        } catch (err) {
            if (stream) stream.getTracks().forEach(t => t.stop());
            this.listenOnly = false;
            this.notify('Network error while connecting to audio chat.');
        } finally {
            this.joining = false;
            this.updateUI(this.lastPlayersSnapshot);
        }
    }

    async leaveVoice(notifyServer = true, toastReason = null, keepalive = false) {
        const wasJoined = this.joined;
        this.joined = false;
        this.joining = false;
        this.listenOnly = false;

        if (this.syncTimer) {
            clearInterval(this.syncTimer);
            this.syncTimer = null;
        }

        if (this.localStream) {
            this.localStream.getTracks().forEach(track => {
                try { track.stop(); } catch (e) { }
            });
            this.localStream = null;
        }

        Array.from(this.peers.keys()).forEach(peerId => this.closePeer(peerId));
        this.outboundSignals = [];

        if (typeof sfx !== 'undefined' && sfx.bgm && sfx.config) {
            sfx.bgm.volume = sfx.clamp01(sfx.config.music_volume, 0.3);
        }

        this.updateUI(this.lastPlayersSnapshot);

        if (toastReason) {
            this.notify(toastReason);
        }

        if (notifyServer && wasJoined) {
            try {
                await fetch(`${this.rootUrl()}api/voice/state`, {
                    method: 'POST',
                    keepalive: Boolean(keepalive),
                    headers: this.apiHeaders({ 'Content-Type': 'application/x-www-form-urlencoded' }),
                    body: new URLSearchParams({ joined: '0', muted: '0' })
                });
            } catch (e) { }
        }
    }

    async toggleMute() {
        if (!this.joined) return;
        if (this.listenOnly) {
            this.notify('Microphone cannot unmute in listen-only mode (requires mic permission + HTTPS/localhost).');
            return;
        }
        if (this.drawerForceMuted) {
            this.notify('Your microphone is auto-muted while you are drawing!');
            return;
        }

        this.muted = !this.muted;
        this.applyLocalTrackMute();
        this.updateUI(this.lastPlayersSnapshot);
        try { if (typeof sfx !== 'undefined') sfx.play('pop'); } catch (e) { }

        try {
            await fetch(`${this.rootUrl()}api/voice/state`, {
                method: 'POST',
                headers: this.apiHeaders({ 'Content-Type': 'application/x-www-form-urlencoded' }),
                body: new URLSearchParams({ muted: this.muted ? '1' : '0' })
            });
        } catch (e) { }
    }

    toggleLocalPeerMute(peerId) {
        const pid = Number(peerId);
        if (!pid) return;
        if (this.locallyMutedPeers.has(pid)) {
            this.locallyMutedPeers.delete(pid);
        } else {
            this.locallyMutedPeers.add(pid);
        }

        const peer = this.peers.get(pid);
        if (peer && peer.audioEl) {
            peer.audioEl.muted = this.locallyMutedPeers.has(pid);
        }
        if (typeof updatePlayers === 'function' && Array.isArray(this.lastPlayersSnapshot)) {
            const drawerId = typeof gameState !== 'undefined' ? null : null;
            this.refreshRenderedCards();
        }
    }

    refreshRenderedCards() {
        document.querySelectorAll('[data-voice-peer-btn]').forEach(btn => {
            const pid = Number(btn.getAttribute('data-voice-peer-btn'));
            const locallyMuted = this.locallyMutedPeers.has(pid);
            const peerMuted = btn.getAttribute('data-voice-peer-muted') === '1';
            btn.innerHTML = this.renderIcon((locallyMuted || peerMuted) ? 'mic-off' : 'mic', 'w-3.5 h-3.5 shrink-0');
            btn.classList.toggle('bg-pop-green', !locallyMuted && !peerMuted);
            btn.classList.toggle('bg-gray-100', locallyMuted || peerMuted);
        });
    }

    startSyncLoop() {
        if (this.syncTimer) clearInterval(this.syncTimer);
        this.pollVoiceSync();
        this.syncTimer = setInterval(() => this.pollVoiceSync(), 700);
    }

    async pollVoiceSync() {
        if (!this.joined || this.syncInFlight) return;
        this.syncInFlight = true;

        const batch = this.outboundSignals.splice(0, 35);
        try {
            const params = new URLSearchParams();
            params.append('last_signal_id', String(this.lastSignalId || 0));
            batch.forEach((sig, idx) => {
                params.append(`outbound[${idx}][target_id]`, String(sig.target_id));
                params.append(`outbound[${idx}][type]`, String(sig.type));
                if (sig.payload !== undefined && sig.payload !== null) {
                    params.append(`outbound[${idx}][payload]`, String(sig.payload));
                }
            });

            const response = await fetch(`${this.rootUrl()}api/voice/sync`, {
                method: 'POST',
                headers: this.apiHeaders({ 'Content-Type': 'application/x-www-form-urlencoded' }),
                body: params
            });
            const res = await response.json().catch(() => null);

            if (response.status === 403) {
                await this.leaveVoice(false, (res && res.error) ? res.error : this.phaseRestrictionMessage());
                return;
            }
            if (!response.ok || !res || !res.success || !res.data) {
                this.outboundSignals = batch.concat(this.outboundSignals);
                return;
            }

            if (res.data.max_signal_id && Number(res.data.max_signal_id) > this.lastSignalId) {
                this.lastSignalId = Number(res.data.max_signal_id);
            }

            const peers = Array.isArray(res.data.peers) ? res.data.peers : [];
            if (this.joined) {
                this.reconcilePeers(peers);
                const signals = Array.isArray(res.data.signals) ? res.data.signals : [];
                for (const sig of signals) {
                    await this.handleSignal(sig);
                }
            }
        } catch (err) {
            this.outboundSignals = batch.concat(this.outboundSignals);
        } finally {
            this.syncInFlight = false;
        }
    }

    reconcilePeers(activePeers) {
        if (!this.joined) return;
        const activeIds = new Set(activePeers.map(p => Number(p.id)));

        for (const existingId of Array.from(this.peers.keys())) {
            if (!activeIds.has(existingId)) {
                this.closePeer(existingId);
            }
        }

        for (const peerObj of activePeers) {
            const peerId = Number(peerObj.id);
            if (!peerId || peerId === Number(this.myPlayerId)) continue;
            if (!this.peers.has(peerId)) {
                this.createPeerConnection(peerId, Number(this.myPlayerId) > peerId);
            }
        }
    }

    createPeerConnection(peerId, shouldInitiateOffer) {
        const pc = new RTCPeerConnection({ iceServers: this.iceServers });
        const state = {
            pc,
            audioEl: null,
            pendingIce: [],
            iceRestarted: false,
            offering: false
        };
        this.peers.set(peerId, state);

        if (this.localStream) {
            this.localStream.getTracks().forEach(track => pc.addTrack(track, this.localStream));
        } else {
            try {
                pc.addTransceiver('audio', { direction: 'recvonly' });
            } catch (e) { }
        }

        pc.onicecandidate = (evt) => {
            if (evt.candidate && this.joined) {
                this.outboundSignals.push({
                    target_id: peerId,
                    type: 'ice',
                    payload: JSON.stringify(evt.candidate)
                });
            }
        };

        pc.ontrack = (evt) => {
            const stream = (evt.streams && evt.streams[0]) ? evt.streams[0] : new MediaStream([evt.track]);
            this.attachRemoteAudio(peerId, stream);
        };

        pc.oniceconnectionstatechange = () => {
            if (!this.joined || !this.peers.has(peerId)) return;
            if (pc.iceConnectionState === 'failed' && !state.iceRestarted) {
                state.iceRestarted = true;
                if (Number(this.myPlayerId) > peerId && typeof pc.restartIce === 'function') {
                    try {
                        pc.restartIce();
                        this.sendOfferToPeer(peerId);
                    } catch (e) { }
                }
            }
        };

        if (shouldInitiateOffer) {
            this.sendOfferToPeer(peerId);
        }

        return state;
    }

    async sendOfferToPeer(peerId) {
        const state = this.peers.get(peerId);
        if (!state || !state.pc || state.offering || !this.joined) return;
        state.offering = true;
        try {
            const offer = await state.pc.createOffer();
            await state.pc.setLocalDescription(offer);
            this.outboundSignals.push({
                target_id: peerId,
                type: 'offer',
                payload: JSON.stringify(offer)
            });
            setTimeout(() => this.pollVoiceSync(), 20);
        } catch (err) {
            console.warn('Voice offer failed:', err);
        } finally {
            state.offering = false;
        }
    }

    async handleSignal(sig) {
        const peerId = Number(sig.sender_id);
        if (!peerId || !this.joined) return;

        if (sig.type === 'bye') {
            this.closePeer(peerId);
            return;
        }

        let state = this.peers.get(peerId);
        if (!state) {
            state = this.createPeerConnection(peerId, false);
        }
        const pc = state.pc;

        try {
            if (sig.type === 'offer') {
                const desc = JSON.parse(sig.payload || '{}');
                if (pc.signalingState !== 'stable') {
                    await Promise.all([
                        pc.setLocalDescription({ type: 'rollback' }).catch(() => {}),
                        pc.setRemoteDescription(new RTCSessionDescription(desc))
                    ]);
                } else {
                    await pc.setRemoteDescription(new RTCSessionDescription(desc));
                }
                const answer = await pc.createAnswer();
                await pc.setLocalDescription(answer);
                this.outboundSignals.push({
                    target_id: peerId,
                    type: 'answer',
                    payload: JSON.stringify(answer)
                });
                await this.flushPendingIce(state);
                setTimeout(() => this.pollVoiceSync(), 20);
            } else if (sig.type === 'answer') {
                const desc = JSON.parse(sig.payload || '{}');
                if (pc.signalingState === 'have-local-offer') {
                    await pc.setRemoteDescription(new RTCSessionDescription(desc));
                    await this.flushPendingIce(state);
                }
            } else if (sig.type === 'ice' && sig.payload) {
                const cand = JSON.parse(sig.payload);
                if (pc.remoteDescription && pc.remoteDescription.type) {
                    await pc.addIceCandidate(new RTCIceCandidate(cand));
                } else {
                    state.pendingIce.push(cand);
                }
            }
        } catch (err) {
            console.warn('Voice signal error:', err);
        }
    }

    async flushPendingIce(state) {
        if (!state || !state.pendingIce || state.pendingIce.length === 0) return;
        const queued = state.pendingIce.splice(0);
        for (const cand of queued) {
            try {
                await state.pc.addIceCandidate(new RTCIceCandidate(cand));
            } catch (e) { }
        }
    }

    attachRemoteAudio(peerId, stream) {
        const state = this.peers.get(peerId);
        if (!state) return;

        let container = document.getElementById('voice-audio-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'voice-audio-container';
            container.className = 'hidden';
            document.body.appendChild(container);
        }

        if (!state.audioEl) {
            const audio = document.createElement('audio');
            audio.id = `voice-audio-${peerId}`;
            audio.autoplay = true;
            audio.playsInline = true;
            audio.muted = this.locallyMutedPeers.has(peerId);
            container.appendChild(audio);
            state.audioEl = audio;
        }

        if (state.audioEl.srcObject !== stream) {
            state.audioEl.srcObject = stream;
        }
        state.audioEl.play().catch(() => { });
    }

    closePeer(peerId) {
        const state = this.peers.get(peerId);
        if (!state) return;
        if (state.audioEl) {
            try {
                state.audioEl.pause();
                state.audioEl.srcObject = null;
                state.audioEl.remove();
            } catch (e) { }
        }
        if (state.pc) {
            try {
                state.pc.onicecandidate = null;
                state.pc.ontrack = null;
                state.pc.oniceconnectionstatechange = null;
                state.pc.close();
            } catch (e) { }
        }
        this.peers.delete(peerId);
    }

    renderIcon(name, className = 'w-4 h-4 shrink-0') {
        if (typeof window.dgIcon === 'function') {
            return window.dgIcon(name, className);
        }
        return '';
    }

    renderPlayerBadge(p) {
        if (!p || !p.voice_joined || this.scope === 'disabled') return '';
        const pid = Number(p.id);
        const isMe = Boolean(p.is_me || (this.myPlayerId && pid === Number(this.myPlayerId)));
        const locallyMuted = !isMe && this.locallyMutedPeers.has(pid);
        const remoteMuted = Boolean(p.voice_effective_muted || p.voice_muted);
        const isMuted = locallyMuted || remoteMuted;
        const icon = this.renderIcon(isMuted ? 'mic-off' : 'mic', 'w-3.5 h-3.5 shrink-0');
        const bgClass = isMuted ? 'bg-gray-100' : 'bg-pop-green';

        if (isMe) {
            return `<span title="${isMuted ? 'Your mic is muted' : 'You are in voice chat'}" class="shrink-0 w-6 h-6 rounded-md border border-ink ${bgClass} flex items-center justify-center text-xs leading-none">${icon}</span>`;
        }

        const safeName = String(p.username || 'Player').replace(/"/g, '&quot;');
        return `<button type="button" data-voice-peer-btn="${pid}" data-voice-peer-muted="${remoteMuted ? '1' : '0'}" onclick="voiceChat.toggleLocalPeerMute(${pid})" title="Toggle audio for ${safeName}" aria-label="Toggle audio for ${safeName}" class="shrink-0 w-6 h-6 rounded-md border border-ink ${bgClass} hover:bg-pop-yellow flex items-center justify-center text-xs leading-none transition-colors">${icon}</button>`;
    }

    phaseRestrictionMessage() {
        if (this.scope === 'disabled') return 'Audio chat is currently disabled by administrator.';
        if (this.scope === 'lobby_only') return 'Audio chat is allowed only in the waiting lobby.';
        if (this.scope === 'game_only') return 'Audio chat unlocks once the main game starts.';
        return 'Audio chat is unavailable right now.';
    }

    updateUI(players = []) {
        const joinBtn = document.getElementById('voice-join-btn');
        const joinIcon = document.getElementById('voice-join-icon');
        const joinLabel = document.getElementById('voice-join-label');
        const countBadge = document.getElementById('voice-peer-count');
        const muteBtn = document.getElementById('voice-mute-btn');
        const muteIcon = document.getElementById('voice-mute-icon');
        const lobbyHint = document.getElementById('voice-lobby-hint');

        const activeCount = Array.isArray(players)
            ? players.filter(p => p.voice_joined).length
            : 0;

        if (joinBtn) {
            if (this.scope === 'disabled') {
                joinBtn.classList.add('hidden');
            } else {
                joinBtn.classList.remove('hidden');
                joinBtn.disabled = Boolean(this.joining || (!this.joined && !this.allowedNow));
                joinBtn.classList.toggle('bg-pop-green', this.joined);
                joinBtn.classList.toggle('bg-white', !this.joined);
                joinBtn.classList.toggle('opacity-55', !this.joined && !this.allowedNow);
                joinBtn.classList.toggle('cursor-not-allowed', !this.joined && !this.allowedNow);

                if (joinIcon) joinIcon.innerHTML = this.renderIcon(this.joined ? 'headphones' : 'mic', 'w-4 h-4 shrink-0');
                if (joinLabel) {
                    if (this.joining) joinLabel.textContent = 'Joining...';
                    else if (this.joined) joinLabel.textContent = 'Leave Voice';
                    else if (!this.allowedNow && this.scope === 'lobby_only') joinLabel.textContent = 'Lobby Only';
                    else if (!this.allowedNow && this.scope === 'game_only') joinLabel.textContent = 'Game Only';
                    else joinLabel.textContent = 'Voice';
                }
                if (countBadge) {
                    countBadge.textContent = String(activeCount);
                    countBadge.classList.toggle('hidden', activeCount <= 0);
                }
                joinBtn.title = this.joined
                    ? 'Leave audio chat'
                    : (this.allowedNow ? 'Join room audio chat' : this.phaseRestrictionMessage());
                    pus
            }
        }

        if (muteBtn) {
            const showMute = this.joined && this.scope !== 'disabled' && this.allowedNow;
            muteBtn.classList.toggle('hidden', !showMute);
            if (showMute) {
                const effMuted = this.muted || this.drawerForceMuted || this.listenOnly;
                if (muteIcon) muteIcon.innerHTML = this.renderIcon(effMuted ? 'mic-off' : 'mic', 'w-4 h-4 shrink-0');
                muteBtn.classList.toggle('bg-pop-red', effMuted);
                muteBtn.classList.toggle('bg-pop-green', !effMuted);
                muteBtn.disabled = Boolean(this.drawerForceMuted || this.listenOnly);
                muteBtn.title = this.drawerForceMuted
                    ? 'Auto-muted while drawing (admin setting)'
                    : (this.listenOnly ? 'Listen-only mode' : (this.muted ? 'Unmute microphone' : 'Mute microphone'));
            }
        }

        if (lobbyHint) {
            if (this.scope === 'disabled' || this.lastStatus !== 'lobby') {
                lobbyHint.classList.add('hidden');
            } else {
                lobbyHint.classList.remove('hidden');
                const hintText = document.getElementById('voice-lobby-hint-text');
                const hintBtn = document.getElementById('voice-lobby-hint-btn');
                if (hintText) {
                    if (!this.allowedNow && this.scope === 'game_only') {
                        hintText.textContent = 'Audio chat unlocks as soon as the match starts';
                    } else if (this.joined) {
                        hintText.textContent = `Connected to audio chat (${activeCount} active)`;
                    } else if (this.scope === 'lobby_only') {
                        hintText.textContent = `Waiting lobby audio chat available (${activeCount} active)`;
                    } else {
                        hintText.textContent = `Room audio chat ready (${activeCount} active)`;
                    }
                }
                if (hintBtn) {
                    hintBtn.classList.toggle('hidden', !this.allowedNow);
                    hintBtn.textContent = this.joined ? 'Leave Voice' : 'Join Voice';
                }
            }
        }
    }

    notify(message) {
        if (!message) return;
        if (typeof showToast === 'function') {
            showToast({ type: 'system', username: 'Voice', message });
        } else if (typeof dgAlert === 'function') {
            dgAlert(message, { title: 'Audio Chat', icon: 'mic' });
        }
    }
}

window.voiceChat = new VoiceChatManager();
