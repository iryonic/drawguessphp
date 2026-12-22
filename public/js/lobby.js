const avatarList = document.getElementById('avatar-list');
const avatarInput = document.getElementById('selected-avatar');
let avatars = [];

// Connectivity Tracking
let consecutiveFetchFailures = 0;
function handleFetchResult(success) {
    const banner = document.getElementById('conn-lost-banner');
    if (!banner) return;
    
    if (success) {
        consecutiveFetchFailures = 0;
        banner.classList.add('-translate-y-full');
    } else {
        consecutiveFetchFailures++;
        if (consecutiveFetchFailures >= 2) { 
            banner.classList.remove('-translate-y-full');
        }
    }
}

// Init Avatars
async function loadAvatars() {
    try {
        const res = await (await fetch(APP_ROOT + 'api/avatars')).json();
        handleFetchResult(true);
        console.log("Avatars Loaded:", res);

        if (res.success && res.data && Array.isArray(res.data) && res.data.length > 0) {
            avatars = res.data;
        } else {
            // Fallback
            avatars = ['🐱', '🐶', '🦁', '🦊', '🐸', '🐼', '🐨', '🐷'];
        }
        renderAvatars();
    } catch (e) {
        handleFetchResult(false);
        console.error("Failed to load avatars", e);
        avatars = ['🐱', '🐶', '🦁', '🦊', '🐸', '🐼', '🐨', '🐷'];
        renderAvatars();
    }
}

function updateAvatarPreviewBadge(av) {
    const preview = document.getElementById('lobby-selected-avatar-preview');
    if (preview) preview.textContent = av || '🐱';
}

function renderAvatars() {
    avatarList.innerHTML = '';
    avatars.forEach((av, index) => {
        const div = document.createElement('button');
        div.type = 'button';
        div.className = "avatar-tile flex-shrink-0";

        const currentVal = avatarInput.value;
        if ((index === 0 && (currentVal === '🐱' || currentVal === '')) || currentVal === av) {
            div.classList.add('selected');
            avatarInput.value = av;
            updateAvatarPreviewBadge(av);
        }

        div.innerText = av;

        div.onclick = () => {
            document.querySelectorAll('.avatar-tile').forEach(el => {
                el.classList.remove('selected');
            });
            div.classList.add('selected');
            avatarInput.value = av;
            updateAvatarPreviewBadge(av);
            try { sfx.play('pop'); } catch (e) { }
        };
        avatarList.appendChild(div);
    });
}

document.getElementById('avatar-scroll-left')?.addEventListener('click', () => {
    avatarList?.scrollBy({ left: -220, behavior: 'smooth' });
});
document.getElementById('avatar-scroll-right')?.addEventListener('click', () => {
    avatarList?.scrollBy({ left: 220, behavior: 'smooth' });
});

loadAvatars();

async function apiRequest(endpoint, data) {
    try {
        const res = await fetch(APP_ROOT + `api/${endpoint}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams(data)
        });
        const json = await res.json();
        handleFetchResult(true);
        return json;
    } catch (e) {
        handleFetchResult(false);
        return { success: false, error: 'Network error or invalid JSON' };
    }
}

function showError(msg) {
    const el = document.getElementById('error-msg');
    const textEl = document.getElementById('error-text');
    if (textEl) {
        textEl.innerText = msg;
    } else if (el) {
        el.innerText = msg;
    }
    if (el) {
        el.classList.remove('hidden');
        clearTimeout(window.__lobbyErrTimer);
        window.__lobbyErrTimer = setTimeout(() => el.classList.add('hidden'), 4000);
    }
}

let isLobbySubmitting = false;

async function confirmCreateRoom() {
    if (isLobbySubmitting) return;
    const username = document.getElementById('username').value.trim();
    if (!username) return showError("Please enter a username");

    const avatar = document.getElementById('selected-avatar').value;
    const maxRounds = document.getElementById('crs-rounds').value;
    const duration = document.getElementById('crs-time').value;
    const maxPlayers = document.getElementById('crs-players') ? document.getElementById('crs-players').value : 8;
    const wordDifficulty = document.getElementById('crs-difficulty') ? document.getElementById('crs-difficulty').value : 'mixed';
    const isPublic = document.getElementById('crs-is-public') ? document.getElementById('crs-is-public').value : '0';
    const roomName = document.getElementById('crs-room-name') ? document.getElementById('crs-room-name').value.trim() : '';
    const wordCategory = document.getElementById('crs-category') ? document.getElementById('crs-category').value : 'all';
    const customWords = document.getElementById('crs-custom-words') ? document.getElementById('crs-custom-words').value : '';
    const allowMidgameJoin = document.getElementById('crs-allow-midgame') ? document.getElementById('crs-allow-midgame').value : '1';

    const btn = document.getElementById('confirm-create-btn');
    isLobbySubmitting = true;
    if (btn) {
        btn.disabled = true;
        btn.dataset.originalHtml = btn.innerHTML;
        btn.textContent = 'Creating Room...';
    }

    const res = await apiRequest('rooms', {
        username,
        avatar,
        max_rounds: maxRounds,
        round_duration: duration,
        max_players: maxPlayers,
        word_difficulty: wordDifficulty,
        is_public: isPublic,
        allow_midgame_join: allowMidgameJoin,
        room_name: roomName,
        word_category: wordCategory,
        custom_words: customWords
    });

    if (res.success) {
        sfx.play('start');
        sessionStorage.setItem('dg_player', JSON.stringify(res.data));
        window.location.href = APP_ROOT + 'room/' + res.data.room_code;
    } else {
        isLobbySubmitting = false;
        if (btn) {
            btn.disabled = false;
            if (btn.dataset.originalHtml) {
                btn.innerHTML = btn.dataset.originalHtml;
            } else {
                btn.textContent = 'Create & Enter Room';
            }
        }
        if (typeof closeCreateModal === 'function') closeCreateModal();
        showError(res.error || 'Failed to create room');
    }
}

async function joinRoom() {
    if (isLobbySubmitting) return;
    sfx.play('pop');
    const username = document.getElementById('username').value.trim();
    const roomCode = document.getElementById('room-code-input').value.trim().toUpperCase();

    if (!username) {
        document.getElementById('username')?.focus();
        return showError("Please enter a username");
    }
    if (!roomCode) {
        document.getElementById('room-code-input')?.focus();
        return showError("Please enter a room code");
    }

    const avatar = document.getElementById('selected-avatar').value;
    const btn = document.getElementById('lobby-join-btn');
    isLobbySubmitting = true;
    if (btn) btn.disabled = true;

    const res = await apiRequest('rooms/join', {
        username,
        room_code: roomCode,
        avatar
    });

    if (res.success) {
        sfx.play('start');
        sessionStorage.setItem('dg_player', JSON.stringify(res.data));
        window.location.href = APP_ROOT + 'room/' + res.data.room_code;
    } else {
        isLobbySubmitting = false;
        if (btn) btn.disabled = false;
        showError(res.error || 'Failed to join room');
    }
}

document.getElementById('username')?.addEventListener('keydown', (e) => {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    const code = document.getElementById('room-code-input')?.value.trim();
    if (code) joinRoom();
    else if (typeof openCreateModal === 'function') openCreateModal();
});

document.getElementById('room-code-input')?.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') {
        e.preventDefault();
        joinRoom();
    }
});

// Handle auto-join from URL parameter
(function() {
    const urlParams = new URLSearchParams(window.location.search);
    const inviteCode = urlParams.get('join');
    if (inviteCode) {
        const normalized = inviteCode.trim().toUpperCase();
        const roomInput = document.getElementById('room-code-input');
        if (roomInput) {
            roomInput.value = normalized;
            roomInput.classList.add('bg-pop-blue/15', 'border-ink');
        }
        const inviteBanner = document.getElementById('invite-banner');
        const inviteBadge = document.getElementById('invite-code-badge');
        if (inviteBanner && inviteBadge) {
            inviteBadge.textContent = normalized;
            inviteBanner.classList.remove('hidden');
        }
        document.getElementById('username')?.focus();
    }
})();

function escapeLobbyHtml(str) {
    return String(str || '').replace(/[&<>"']/g, m => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;',
    })[m]);
}

async function quickPlay() {
    if (isLobbySubmitting) return;
    try { sfx.play('pop'); } catch (e) { }
    const username = document.getElementById('username')?.value.trim() || '';
    if (!username) {
        document.getElementById('username')?.focus();
        return showError('Wait! Give us a nickname before Quick Play.');
    }

    const avatar = document.getElementById('selected-avatar')?.value || '🐱';
    const btn = document.getElementById('lobby-quickplay-btn');
    isLobbySubmitting = true;
    if (btn) btn.disabled = true;

    const res = await apiRequest('rooms/quick-play', { username, avatar });
    if (res.success && res.data && res.data.room_code) {
        try { sfx.play('start'); } catch (e) { }
        sessionStorage.setItem('dg_player', JSON.stringify(res.data));
        window.location.href = APP_ROOT + 'room/' + res.data.room_code;
    } else {
        isLobbySubmitting = false;
        if (btn) btn.disabled = false;
        showError(res.error || 'Unable to find or open a public room right now.');
    }
}

async function joinPublicRoom(roomCode) {
    const username = document.getElementById('username')?.value.trim() || '';
    if (!username) {
        document.getElementById('username')?.focus();
        return showError('Enter your nickname first, then click Join!');
    }
    const codeInput = document.getElementById('room-code-input');
    if (codeInput) codeInput.value = roomCode;
    return joinRoom();
}

async function loadPublicRooms(manual = false) {
    const listEl = document.getElementById('public-rooms-list');
    const countEl = document.getElementById('public-rooms-count');
    if (!listEl) return;

    if (manual) {
        try { sfx.play('pop'); } catch (e) { }
    }

    try {
        const res = await (await fetch(APP_ROOT + 'api/rooms/public')).json();
        const rooms = (res.success && res.data && Array.isArray(res.data.rooms)) ? res.data.rooms : [];
        if (countEl) countEl.textContent = String(rooms.length);

        if (rooms.length === 0) {
            listEl.innerHTML = `
                <div class="text-center py-5 px-3 text-xs font-bold text-ink/50 bg-paper border-2 border-dashed border-ink/15 rounded-xl">
                    No open public rooms right now — toggle <strong>Public</strong> in Create Room or hit <strong>Quick Play</strong>!
                </div>
            `;
            return;
        }

        listEl.innerHTML = rooms.map(r => {
            const customTag = r.has_custom_words
                ? '<span class="font-mono text-[9px] font-black px-1.5 py-0.5 rounded bg-pop-purple/60 border border-ink">CUSTOM</span>'
                : '';
            const statusTag = r.is_playing
                ? `<span class="inline-flex items-center gap-1 font-mono text-[9px] font-black px-1.5 py-0.5 rounded bg-pop-green border border-ink"><span class="w-1.5 h-1.5 rounded-full bg-green-700 animate-pulse"></span>LIVE &middot; R${Number(r.current_round || 1)}/${Number(r.max_rounds || 1)}</span>`
                : '<span class="font-mono text-[9px] font-black px-1.5 py-0.5 rounded bg-pop-blue/40 border border-ink">OPEN</span>';
            const btnClass = r.is_playing
                ? 'btn-pop bg-pop-green hover:bg-green-300 px-4 py-1.5 rounded-xl text-xs font-black uppercase tracking-wider shrink-0'
                : 'btn-pop bg-pop-pink hover:bg-pink-300 px-4 py-1.5 rounded-xl text-xs font-black uppercase tracking-wider shrink-0';
            const btnText = r.is_playing ? 'Join Game &rarr;' : 'Join &rarr;';
            return `
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 p-3 rounded-xl border-2 border-ink bg-paper hover:bg-pop-yellow/15 transition-colors shadow-[2px_2px_0px_#1e1e1e]">
                    <div class="min-w-0 flex-1 space-y-1">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="text-lg leading-none shrink-0">${escapeLobbyHtml(r.host_avatar || '🎨')}</span>
                            <span class="font-black text-sm text-ink truncate">${escapeLobbyHtml(r.room_name)}</span>
                            <span class="font-mono text-[10px] font-black px-1.5 py-0.5 rounded bg-white border border-ink">${escapeLobbyHtml(r.room_code)}</span>
                            ${statusTag}
                            ${customTag}
                        </div>
                        <div class="flex items-center gap-2 flex-wrap text-[11px] font-bold text-ink/60">
                            <span>Host: ${escapeLobbyHtml(r.host_name)}</span>
                            <span>&bull;</span>
                            <span class="font-mono">${r.players_count}/${r.max_players} players</span>
                            <span>&bull;</span>
                            <span>${r.max_rounds}R &middot; ${r.round_duration}s &middot; ${escapeLobbyHtml(r.word_difficulty)} (${escapeLobbyHtml(r.word_category_label)})</span>
                        </div>
                    </div>
                    <button type="button" onclick="joinPublicRoom('${escapeLobbyHtml(r.room_code)}')"
                        class="${btnClass}">
                        ${btnText}
                    </button>
                </div>
            `;
        }).join('');
    } catch (e) {
        if (countEl) countEl.textContent = '0';
    }
}

if (document.getElementById('public-rooms-list')) {
    loadPublicRooms(false);
    setInterval(() => {
        if (document.visibilityState === 'visible') {
            loadPublicRooms(false);
        }
    }, 10000);
}
