// --- Layout Constants & Global State ---
const MOBILE_BREAKPOINT = 1024;
const DEFAULT_MOBILE_PANEL_H = '45vh';
window.currentTab = (window.innerWidth < MOBILE_BREAKPOINT) ? 'chat' : 'draw';
let currentTab = window.currentTab;

// Security Helper
function escapeHTML(str) {
    if (!str) return "";
    return String(str)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

const player = JSON.parse(sessionStorage.getItem('dg_player') || '{}');

// Recovery: Check URL for room code and compare with session
const urlParams = window.location.pathname.split('/').filter(Boolean);
const urlRoom = urlParams[urlParams.length - 1] || '';

if (urlRoom && player.token && player.room_code && player.room_code !== urlRoom.toUpperCase()) {
    sessionStorage.removeItem('dg_player');
    window.location.href = APP_ROOT + '?join=' + urlRoom;
} else if (!player.token && urlRoom) {
    window.location.href = APP_ROOT + '?join=' + urlRoom;
} else if (!player.token && !urlRoom) {
    window.location.href = APP_ROOT || './';
}

function apiHeaders(extra = {}) {
    return {
        'X-Player-Token': player.token || '',
        ...extra
    };
}

// Fail-safe for SFX engine (prevents crashes if sounds.js fails)
if (typeof sfx === 'undefined') {
    window.sfx = { 
        play: () => {}, playBGM: () => {}, stopBGM: () => {}, 
        getBGMStatus: () => false, toggleBGM: () => false 
    };
}

// Global scope initialization for HTML event handlers (CRITICAL TOP-LEVEL)
// (Functions will be mapped to window at the bottom of the file)

// UI Element Cache with Lazy Hooks
const getEl = (id) => document.getElementById(id);
const ui = {
    get roomCode() { return getEl('room-code-display'); },
    get players() { return getEl('player-list'); },
    get canvas() { return getEl('game-canvas'); },
    get overlay() { return getEl('overlay'); },
    get overlayTitle() { return getEl('overlay-title'); },
    get overlaySubtitle() { return getEl('overlay-subtitle'); },
    get wordSelect() { return getEl('word-selection'); },
    get startBtn() { return getEl('start-btn'); },
    get wordDisplay() { return getEl('word-display'); },
    get wordLen() { return getEl('word-len'); },
    get roundText() { return getEl('current-round'); },
    get maxRounds() { return getEl('max-rounds'); },
    get timer() { return getEl('timer'); },
    get timerProgress() { return getEl('timer-progress'); },
    get turnNotif() { return getEl('turn-notification'); },
    get floatingHud() { return getEl('floating-word-hud'); },
    get resultsScreen() { return getEl('results-screen'); },
    get podium() { return getEl('podium'); },
    get reactionBar() { return getEl('reaction-bar'); },
    get chatBox() { return getEl('chat-box') || getEl('chat-box-mobile'); },
    get chatInput() { return getEl('chat-input') || getEl('chat-input-mobile'); }
};

const canvas = ui.canvas;
const ctx = canvas ? canvas.getContext('2d') : null;
const liveCanvas = getEl('game-canvas-live');
const liveCtx = liveCanvas ? liveCanvas.getContext('2d') : null;

// Throttling Logic
let isTabActive = !document.hidden;
document.addEventListener('visibilitychange', () => {
    isTabActive = !document.hidden;
    if (isTabActive && typeof syncState === 'function') {
        cachedCanvasRect = null;
        syncState();
        syncDraw(true);
        syncChat();
    }
});

function canPoll(type) {
    if (type === 'state') return true;
    return isTabActive;
}

// Mobile Tabs
const tabBtns = {
    draw: getEl('tab-draw'),
    chat: getEl('tab-chat'),
    rank: getEl('tab-rank')
};

// Game State Object
let processedMsgIds = new Set();
let seenStrokeIds = new Set();
let seenOpKeys = new Set();
let unreadChatCount = 0;
const INITIAL_BRUSH_COLOR = (window.GAME_CONFIG && window.GAME_CONFIG.defaultColor) ? window.GAME_CONFIG.defaultColor : '#000000';
const INITIAL_BRUSH_SIZE = (window.GAME_CONFIG && window.GAME_CONFIG.defaultBrushSize) ? Number(window.GAME_CONFIG.defaultBrushSize) : 5;
const INITIAL_CANVAS_BG = (window.GAME_CONFIG && window.GAME_CONFIG.canvasBg) ? window.GAME_CONFIG.canvasBg : '#ffffff';
const GAME_SHOW_CONFETTI = !window.GAME_CONFIG || window.GAME_CONFIG.showConfetti !== false;
const GAME_ALLOW_DOWNLOAD = !window.GAME_CONFIG || window.GAME_CONFIG.enableDownload !== false;
let skipTurnEnabled = !window.GAME_CONFIG || window.GAME_CONFIG.skipTurnEnabled !== false;
let lastDrawingPaletteColor = INITIAL_BRUSH_COLOR;
let isEraserActive = false;
let serverClockOffsetMs = 0;
let resultsEndTimestampMs = 0;
let resultsCountdownInterval = null;
let isReturningToLobby = false;
let gameState = {
    status: 'lobby',
    roundId: 0,
    lastStrokeId: 0,
    lastMsgId: 0,
    isDrawer: false,
    drawerName: '',
    currentWord: '',
    color: INITIAL_BRUSH_COLOR,
    size: INITIAL_BRUSH_SIZE,
    myTurn: false,
    endTime: 0,
    endTimestampMs: 0,
    totalTime: 60,
    tool: 'pen'   // 'pen' | 'fill' | 'line' | 'rect' | 'circle'
};

function getScaledWidth(rawSize, logicalWidth) {
    const base = Math.max(1, Number(rawSize) || 5);
    const scale = Math.max(0.45, Math.min(1.6, logicalWidth / 800));
    return Math.max(1.25, base * scale);
}

// Connectivity Tracking
let consecutiveFetchFailures = 0;
function handleFetchResult(success) {
    const banner = document.getElementById('conn-lost-banner');
    if (!banner) return;
    
    if (success) {
        if (consecutiveFetchFailures >= 3) {
            console.log("Connection Restored.");
        }
        consecutiveFetchFailures = 0;
        banner.classList.add('-translate-y-full');
    } else {
        consecutiveFetchFailures++;
        if (consecutiveFetchFailures >= 3) {
            banner.classList.remove('-translate-y-full');
        }
    }
}

// Game Persist Logic
function updatePersist() {
    sessionStorage.setItem('dg_lastStrokeId', gameState.lastStrokeId);
    sessionStorage.setItem('dg_lastMsgId', gameState.lastMsgId);
}

// Drawing State
let painting = false;
let pointsBuffer = [];
let outboundDrawQueue = [];
let isFlushingDrawQueue = false;
let drawRetryTimer = null;
let penFlushTimer = null;
let drawPollTimer = null;
let isSyncingDraw = false;
let pendingSyncDraw = false;
let hasSyncedCurrentRoundStrokes = false;
let endedDrawSynced = false;
let lastTouchTimestamp = 0;
let activePointerId = null;
let cachedCanvasRect = null;
let lastPos = { x: 0, y: 0 };
let liveSmoothState = null;
let liveRtStreamBuffer = [];
let liveRtRafScheduled = false;
let liveStrokeCounter = 0;
let currentLiveStrokeId = 0;
let lastRealtimeStrokeAt = 0;
let strokeHistory = [];
let lastSendTime = 0;
let timerInterval = null;
let isFirstBatchOfStroke = true;
let strokeSeq = 0;
let hasLoadedInitialChat = false;
let initialChatPromise = null;

// Geometric Shape & Shortcut Constants
const SHAPE_TOOL_PREFIX = { line: 'LINE', rect: 'RECT', circle: 'CIRC' };
const MIN_NORM_POINT_DIST_SQ = 0.0000010; // ~0.8px on 800px canvas for high stroke fidelity
const DRAW_FLUSH_MS = 85;
const DRAW_FLUSH_POINTS = 14;
let shapeStartPos = null;
let shapeCurrentPos = null;
let shapeBaseCanvas = null;
let lastGalleryPayload = [];

function clearLiveCanvas() {
    if (!liveCtx || !liveCanvas) return;
    liveCtx.save();
    liveCtx.setTransform(1, 0, 0, 1, 0, 0);
    liveCtx.clearRect(0, 0, liveCanvas.width, liveCanvas.height);
    liveCtx.restore();
}

function roundCoord(v) {
    return Math.round(v * 10000) / 10000;
}

function isSpecialBatch(batch) {
    if (!batch || typeof batch.color !== 'string') return true;
    return batch.color === 'CLEAR'
        || batch.color === 'UNDO'
        || batch.color.startsWith('FILL:')
        || Boolean(parseShapeColor(batch.color));
}

function refreshCanvasRect() {
    cachedCanvasRect = canvas ? canvas.getBoundingClientRect() : null;
    return cachedCanvasRect;
}

function parseShapeColor(colorStr) {
    if (typeof colorStr !== 'string') return null;
    const match = colorStr.match(/^(LINE|RECT|CIRC):(#[0-9a-fA-F]{6})$/);
    return match ? { kind: match[1], color: match[2] } : null;
}

function replayStrokeListToCanvas(targetCanvas, list, compositeWhite = false) {
    if (!targetCanvas) return;
    const targetCtx = targetCanvas.getContext('2d');
    if (!targetCtx) return;

    const dpr = targetCanvas === canvas ? (window.devicePixelRatio || 1) : 1;
    const logicalW = targetCanvas.width / dpr;
    const logicalH = targetCanvas.height / dpr;
    targetCtx.save();
    targetCtx.setTransform(dpr, 0, 0, dpr, 0, 0);
    targetCtx.clearRect(0, 0, logicalW, logicalH);

    // Flatten history resolving CLEAR / UNDO accurately for gallery thumbnails & exports
    const effective = [];
    (Array.isArray(list) ? list : []).forEach(batch => {
        if (!batch) return;
        if (batch.color === 'CLEAR') {
            effective.length = 0;
            return;
        }
        if (batch.color === 'UNDO') {
            if (effective.length > 0) {
                let popped;
                do {
                    popped = effective.pop();
                } while (effective.length > 0 && popped && !popped.is_start);
            }
            return;
        }
        effective.push(batch);
    });

    // Merge contiguous pen batches visually while preserving special ops
    const renderList = [];
    effective.forEach(batch => {
        if (typeof batch.color === 'string' && batch.color.startsWith('FILL:')) {
            renderList.push(batch);
            return;
        }
        const prev = renderList[renderList.length - 1];
        if (
            prev
            && !isSpecialBatch(prev)
            && !isSpecialBatch(batch)
            && !batch.is_start
            && prev.color === batch.color
            && Number(prev.size) === Number(batch.size)
            && Array.isArray(batch.points)
            && batch.points.length > 0
        ) {
            const lastPrevPt = prev.points[prev.points.length - 1];
            const firstNewPt = batch.points[0];
            const extraPts = (lastPrevPt && firstNewPt && lastPrevPt.x === firstNewPt.x && lastPrevPt.y === firstNewPt.y)
                ? batch.points.slice(1)
                : batch.points;
            prev.points = prev.points.concat(extraPts);
        } else {
            renderList.push({
                ...batch,
                points: Array.isArray(batch.points) ? [...batch.points] : [],
            });
        }
    });

    renderList.forEach(batch => {
        if (typeof batch.color === 'string' && batch.color.startsWith('FILL:')) {
            const fillColor = batch.color.slice(5);
            const pt = Array.isArray(batch.points) && batch.points[0] ? batch.points[0] : null;
            if (pt) floodFillOnContext(targetCtx, targetCanvas, pt.x, pt.y, fillColor);
        } else {
            drawStrokeBatchOnContext(targetCtx, targetCanvas, batch);
        }
    });

    if (compositeWhite) {
        targetCtx.globalCompositeOperation = 'destination-over';
        targetCtx.fillStyle = INITIAL_CANVAS_BG;
        targetCtx.fillRect(0, 0, logicalW, logicalH);
    }
    targetCtx.restore();
}

function clearCanvasPixels() {
    clearLiveCanvas();
    if (!ctx || !canvas) return;
    ctx.save();
    ctx.setTransform(1, 0, 0, 1, 0, 0);
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    ctx.restore();
}

function replayStrokeHistory() {
    if (!ctx || !canvas) return;
    replayStrokeListToCanvas(canvas, strokeHistory, false);
    if (painting && !SHAPE_TOOL_PREFIX[gameState.tool] && pointsBuffer.length > 0) {
        drawStrokeBatch({
            color: gameState.color,
            size: gameState.size,
            points: pointsBuffer,
            is_start: isFirstBatchOfStroke
        });
    }
}

// --- Initialization ---
if (ui.roomCode) ui.roomCode.innerText = player.room_code || '????';

function resizeCanvas() {
    if (!canvas) return;
    const container = getEl('canvas-container');
    if (!container) return;
    const wrapper = container.querySelector('.canvas-wrapper') || container;

    const dpr = window.devicePixelRatio || 1;
    const w = wrapper.clientWidth;
    const h = wrapper.clientHeight;
    if (w <= 0 || h <= 0) return;

    const targetW = Math.round(w * dpr);
    const targetH = Math.round(h * dpr);
    if (canvas.width === targetW && canvas.height === targetH) {
        if (liveCanvas && (liveCanvas.width !== targetW || liveCanvas.height !== targetH)) {
            liveCanvas.width = targetW;
            liveCanvas.height = targetH;
            if (liveCtx) {
                liveCtx.setTransform(dpr, 0, 0, dpr, 0, 0);
                liveCtx.imageSmoothingEnabled = true;
                liveCtx.imageSmoothingQuality = 'high';
            }
        }
        refreshCanvasRect();
        return;
    }

    canvas.width = targetW;
    canvas.height = targetH;
    canvas.style.width = w + 'px';
    canvas.style.height = h + 'px';

    if (liveCanvas) {
        liveCanvas.width = targetW;
        liveCanvas.height = targetH;
        liveCanvas.style.width = w + 'px';
        liveCanvas.style.height = h + 'px';
        if (liveCtx) {
            liveCtx.setTransform(dpr, 0, 0, dpr, 0, 0);
            liveCtx.imageSmoothingEnabled = true;
            liveCtx.imageSmoothingQuality = 'high';
        }
    }

    if (ctx) {
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = 'high';
    }

    shapeBaseCanvas = null;
    refreshCanvasRect();

    if (strokeHistory.length > 0) {
        replayStrokeHistory();
    } else if (typeof syncDraw === 'function') {
        syncDraw();
    }
}

let mobileBaselineHeight = window.innerHeight || document.documentElement.clientHeight || 0;
let mobileKbResizeRaf = null;

function updateMobileKeyboardState() {
    const isMobile = window.innerWidth < MOBILE_BREAKPOINT;
    const vv = window.visualViewport;
    const visibleH = vv ? vv.height : window.innerHeight;
    const activeId = document.activeElement ? document.activeElement.id : '';
    const inputFocused = activeId === 'chat-input-mobile' || activeId === 'chat-input';

    if (!isMobile) {
        document.body.classList.remove('mobile-kb-open');
        document.body.style.height = '';
        document.body.style.top = '';
        return;
    }

    if (!inputFocused && (mobileBaselineHeight === 0 || visibleH > mobileBaselineHeight || Math.abs(mobileBaselineHeight - visibleH) < 40)) {
        mobileBaselineHeight = visibleH;
    }

    const shrunkByKeyboard = (mobileBaselineHeight - visibleH) > 120;
    const kbOpen = shrunkByKeyboard || inputFocused;

    document.body.classList.toggle('mobile-kb-open', kbOpen);

    if (kbOpen) {
        document.body.style.height = Math.round(visibleH) + 'px';
        document.body.style.top = vv ? Math.round(vv.offsetTop) + 'px' : '0px';
        window.scrollTo(0, 0);
    } else {
        document.body.style.height = '';
        document.body.style.top = '';
    }

    if (mobileKbResizeRaf) cancelAnimationFrame(mobileKbResizeRaf);
    mobileKbResizeRaf = requestAnimationFrame(() => {
        resizeCanvas();
        const chatMobile = getEl('chat-box-mobile');
        if (chatMobile && kbOpen) {
            chatMobile.scrollTop = 0;
        }
    });
}

function dismissMobileKeyboard() {
    getEl('chat-input-mobile')?.blur();
    updateMobileKeyboardState();
}

window.addEventListener('resize', () => {
    cachedCanvasRect = null;
    resizeCanvas();
    updateMobileKeyboardState();
});
window.addEventListener('scroll', () => {
    cachedCanvasRect = null;
}, { passive: true });
window.addEventListener('orientationchange', () => {
    mobileBaselineHeight = 0;
    setTimeout(updateMobileKeyboardState, 300);
});
if (window.visualViewport) {
    window.visualViewport.addEventListener('resize', updateMobileKeyboardState);
    window.visualViewport.addEventListener('scroll', () => {
        if (document.body.classList.contains('mobile-kb-open')) {
            updateMobileKeyboardState();
        }
    });
}
const mobileChatInputEl = getEl('chat-input-mobile');
if (mobileChatInputEl) {
    mobileChatInputEl.addEventListener('focus', () => {
        updateMobileKeyboardState();
        setTimeout(updateMobileKeyboardState, 220);
    });
    mobileChatInputEl.addEventListener('blur', () => {
        setTimeout(updateMobileKeyboardState, 120);
    });
}

if (canvas) {
    setTimeout(resizeCanvas, 150);
    const wrapperEl = document.querySelector('.canvas-wrapper');
    if (wrapperEl && typeof ResizeObserver !== 'undefined') {
        let resizeRaf = null;
        const ro = new ResizeObserver(() => {
            if (resizeRaf) cancelAnimationFrame(resizeRaf);
            resizeRaf = requestAnimationFrame(resizeCanvas);
        });
        ro.observe(wrapperEl);
    }
    
    // Bind Drawing Events: unified low-latency Pointer Events with coalesced high-Hz capture
    if (window.PointerEvent) {
        canvas.addEventListener('pointerdown', (e) => {
            if (e.pointerType === 'mouse' && e.button !== 0) return;
            if (painting && activePointerId !== null && e.pointerId !== activePointerId) return;

            if (document.activeElement && document.activeElement.id === 'chat-input-mobile') {
                document.activeElement.blur();
            }

            if (gameState.myTurn) e.preventDefault();
            activePointerId = e.pointerId;
            refreshCanvasRect();
            try { canvas.setPointerCapture(e.pointerId); } catch (err) { }
            startDraw(e);
        }, { passive: false });

        canvas.addEventListener('pointermove', (e) => {
            if (!painting || !gameState.myTurn) return;
            if (activePointerId !== null && e.pointerId !== activePointerId) return;

            e.preventDefault();
            const samples = typeof e.getCoalescedEvents === 'function' ? e.getCoalescedEvents() : null;
            if (samples && samples.length > 1) {
                for (let i = 0; i < samples.length; i++) {
                    draw(samples[i], false);
                }
                schedulePenFlush();
            } else {
                draw(e, true);
            }
        }, { passive: false });

        const handlePointerFinish = (e) => {
            if (activePointerId !== null && e.pointerId !== activePointerId) return;
            activePointerId = null;
            try {
                if (canvas.hasPointerCapture && canvas.hasPointerCapture(e.pointerId)) {
                    canvas.releasePointerCapture(e.pointerId);
                }
            } catch (err) { }
            endDraw();
        };

        canvas.addEventListener('pointerup', handlePointerFinish);
        canvas.addEventListener('pointercancel', handlePointerFinish);
        canvas.addEventListener('lostpointercapture', handlePointerFinish);
    } else {
        canvas.addEventListener('mousedown', (e) => {
            if (Date.now() - lastTouchTimestamp < 600) return;
            refreshCanvasRect();
            startDraw(e);
        });
        canvas.addEventListener('mousemove', (e) => {
            if (Date.now() - lastTouchTimestamp < 600) return;
            draw(e, true);
        });
        window.addEventListener('mousemove', (e) => {
            if (!painting || e.target === canvas || Date.now() - lastTouchTimestamp < 600) return;
            draw(e, true);
        });
        canvas.addEventListener('mouseup', () => {
            if (Date.now() - lastTouchTimestamp < 600) return;
            endDraw();
        });
        window.addEventListener('mouseup', () => {
            if (painting) endDraw();
        });

        canvas.addEventListener('touchstart', (e) => {
            lastTouchTimestamp = Date.now();
            if (document.activeElement && document.activeElement.id === 'chat-input-mobile') {
                document.activeElement.blur();
            }
            if (gameState.myTurn) e.preventDefault();
            refreshCanvasRect();
            const touch = e.touches[0];
            if (touch) startDraw({ clientX: touch.clientX, clientY: touch.clientY });
        }, { passive: false });

        canvas.addEventListener('touchmove', (e) => {
            lastTouchTimestamp = Date.now();
            if (gameState.myTurn) e.preventDefault();
            const touch = e.touches[0];
            if (touch) draw({ clientX: touch.clientX, clientY: touch.clientY }, true);
        }, { passive: false });

        canvas.addEventListener('touchend', () => {
            lastTouchTimestamp = Date.now();
            endDraw();
        });
        canvas.addEventListener('touchcancel', () => {
            lastTouchTimestamp = Date.now();
            endDraw();
        });
    }

    window.addEventListener('blur', () => {
        activePointerId = null;
        if (painting) endDraw();
    });
}

// (Polling and engine start moved to bottom)

// --- Functions --- //
updateBrushPreview();

// --- Core Actions & UI Logic ---

// Initial Mobile View
if (window.innerWidth < MOBILE_BREAKPOINT) {
    setTimeout(() => { if (typeof switchTab === 'function') window.switchTab('chat'); }, 100);
}

let lastRenderedTimerSec = null;
let lastRenderedTimerStatus = '';

function getAuthoritativeSecondsRemaining() {
    const serverNowMs = Date.now() + serverClockOffsetMs;
    const deadlineMs = gameState.endTimestampMs > 0
        ? gameState.endTimestampMs
        : (gameState.endTime > 0 ? gameState.endTime * 1000 : 0);
    return deadlineMs > 0 ? Math.max(0, Math.ceil((deadlineMs - serverNowMs) / 1000)) : 0;
}

function syncChoosingCountdownUI(left, isDrawerOverride = null) {
    if (!ui.overlaySubtitle) return;
    const role = (isDrawerOverride === null ? Boolean(gameState.isDrawer) : Boolean(isDrawerOverride))
        ? 'drawer'
        : 'guesser';
    const promptText = role === 'drawer' ? 'Choose a word' : 'Picking a secret word';
    const urgent = left > 0 && left <= 3;
    const badgeClasses = `ml-1 inline-block px-2 py-0.5 rounded border border-ink font-mono text-sm font-black tabular-nums transition-colors ${urgent ? 'bg-pop-red text-white' : 'bg-pop-yellow text-ink'}`;

    const existingSpan = ui.overlaySubtitle.querySelector('[data-choosing-countdown]');
    if (existingSpan && existingSpan.dataset.choosingRole === role) {
        const nextText = `${left}s`;
        if (existingSpan.textContent !== nextText) {
            existingSpan.textContent = nextText;
        }
        existingSpan.className = badgeClasses;
    } else {
        ui.overlaySubtitle.innerHTML = `${promptText} <span data-choosing-countdown data-choosing-role="${role}" class="${badgeClasses}">${left}s</span>`;
    }
    ui.overlaySubtitle.classList.remove('hidden');
}

function updateLocalTimer() {
    // If not in a state with a timer, clear timer visual
    const statesWithTimer = ['drawing', 'choosing', 'countdown', 'ended', 'game_over'];
    if (!statesWithTimer.includes(gameState.status)) {
        lastRenderedTimerSec = null;
        lastRenderedTimerStatus = gameState.status || '';
        if (ui.timer) ui.timer.innerText = "--";
        if (ui.timerProgress) ui.timerProgress.style.strokeDashoffset = 0;
        return;
    }

    const left = getAuthoritativeSecondsRemaining();
    const secChanged = (left !== lastRenderedTimerSec || gameState.status !== lastRenderedTimerStatus);
    lastRenderedTimerSec = left;
    lastRenderedTimerStatus = gameState.status;

    const timings = gameState.timings || {};
    const warnSec = timings.countdown_warning_seconds !== undefined ? Number(timings.countdown_warning_seconds) : 10;

    if (ui.timer && secChanged) {
        ui.timer.innerText = left;
        if (warnSec > 0 && left <= warnSec && left > 0 && gameState.status === 'drawing') {
            ui.timer.classList.add('text-red-600');
            try { sfx.play('tick'); } catch (e) { }
        } else if (warnSec > 0 && left <= warnSec && left > 0) {
            ui.timer.classList.add('text-red-600');
        } else {
            ui.timer.classList.remove('text-red-600');
        }
    }

    if (gameState.status === 'choosing' && secChanged) {
        syncChoosingCountdownUI(left);
    }

    if ((gameState.status === 'finished' || gameState.status === 'game_over') && secChanged) {
        updateResultsCountdownUI();
    }

    if (ui.timerProgress && secChanged) {
        let total = gameState.totalTime || 60;
        if (gameState.status === 'choosing') total = Math.max(5, Number(timings.choosing_duration || 15));
        if (gameState.status === 'countdown') total = Math.max(1, Number(timings.countdown_duration || 3));
        if (gameState.status === 'ended') total = Math.max(3, Number(timings.round_end_duration || 8));
        if (gameState.status === 'game_over' || gameState.status === 'finished') {
            total = Math.max(5, Number(timings.results_countdown_seconds || 15));
        }

        const pct = Math.min(1, Math.max(0, left / total));
        const offset = 100 - (pct * 100);
        ui.timerProgress.style.strokeDashoffset = offset;
    }
}

function getNormalizedPos(evt) {
    const rect = cachedCanvasRect || refreshCanvasRect();
    if (!rect || rect.width <= 0 || rect.height <= 0) {
        return { x: 0.5, y: 0.5 };
    }
    const nx = (evt.clientX - rect.left) / rect.width;
    const ny = (evt.clientY - rect.top) / rect.height;
    return {
        x: roundCoord(Math.max(0, Math.min(1, Number.isFinite(nx) ? nx : 0.5))),
        y: roundCoord(Math.max(0, Math.min(1, Number.isFinite(ny) ? ny : 0.5)))
    };
}

function captureShapeBaseSnapshot() {
    if (!canvas || canvas.width <= 0 || canvas.height <= 0) return null;
    const off = document.createElement('canvas');
    off.width = canvas.width;
    off.height = canvas.height;
    const offCtx = off.getContext('2d');
    if (!offCtx) return null;
    offCtx.drawImage(canvas, 0, 0);
    return off;
}

function restoreShapeBaseSnapshot() {
    if (!ctx || !canvas) return false;
    if (!shapeBaseCanvas) return false;
    ctx.save();
    ctx.setTransform(1, 0, 0, 1, 0, 0);
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    ctx.drawImage(shapeBaseCanvas, 0, 0);
    ctx.restore();
    return true;
}

function drawDot(nx, ny, color, size, targetCtx = ctx, targetCanvas = canvas) {
    if (!targetCtx || !targetCanvas) return;
    const dpr = (targetCanvas === canvas || targetCanvas === liveCanvas) ? (window.devicePixelRatio || 1) : 1;
    const w = targetCanvas.width / dpr;
    const h = targetCanvas.height / dpr;
    if (w <= 0 || h <= 0) return;
    targetCtx.beginPath();
    targetCtx.arc(nx * w, ny * h, getScaledWidth(size, w) / 2, 0, Math.PI * 2);
    targetCtx.fillStyle = color;
    targetCtx.fill();
}

function drawShapeOnContext(targetCtx, targetCanvas, kind, color, size, points) {
    if (!targetCtx || !targetCanvas || !Array.isArray(points) || points.length < 2) return;

    const dpr = (targetCanvas === canvas || targetCanvas === liveCanvas) ? (window.devicePixelRatio || 1) : 1;
    const w = targetCanvas.width / dpr;
    const h = targetCanvas.height / dpr;
    const x1 = points[0].x * w;
    const y1 = points[0].y * h;
    const x2 = points[1].x * w;
    const y2 = points[1].y * h;

    targetCtx.save();
    targetCtx.beginPath();
    targetCtx.lineWidth = getScaledWidth(size, w);
    targetCtx.lineCap = 'round';
    targetCtx.lineJoin = 'round';
    targetCtx.strokeStyle = color;

    if (kind === 'LINE') {
        targetCtx.moveTo(x1, y1);
        targetCtx.lineTo(x2, y2);
        targetCtx.stroke();
    } else if (kind === 'RECT') {
        const rx = Math.min(x1, x2);
        const ry = Math.min(y1, y2);
        const rw = Math.abs(x2 - x1);
        const rh = Math.abs(y2 - y1);
        targetCtx.strokeRect(rx, ry, rw, rh);
    } else if (kind === 'CIRC') {
        const cx = (x1 + x2) / 2;
        const cy = (y1 + y2) / 2;
        const radiusX = Math.max(0.5, Math.abs(x2 - x1) / 2);
        const radiusY = Math.max(0.5, Math.abs(y2 - y1) / 2);
        targetCtx.ellipse(cx, cy, radiusX, radiusY, 0, 0, Math.PI * 2);
        targetCtx.stroke();
    }
    targetCtx.restore();
}

function advanceSplinePoint(targetCtx, targetCanvas, state, pt, color, size) {
    if (!pt || !targetCtx || !targetCanvas) return state;
    if (!state || state.count === 0) {
        return { prevPt: pt, prevMid: pt, count: 1, color, size };
    }

    const dpr = (targetCanvas === canvas || targetCanvas === liveCanvas) ? (window.devicePixelRatio || 1) : 1;
    const w = targetCanvas.width / dpr;
    const h = targetCanvas.height / dpr;
    if (w <= 0 || h <= 0) return state;

    targetCtx.lineWidth = getScaledWidth(size, w);
    targetCtx.lineCap = 'round';
    targetCtx.lineJoin = 'round';
    targetCtx.strokeStyle = color;

    if (state.count === 1) {
        const mid1 = {
            x: (state.prevPt.x + pt.x) * 0.5,
            y: (state.prevPt.y + pt.y) * 0.5,
        };
        targetCtx.beginPath();
        targetCtx.moveTo(state.prevPt.x * w, state.prevPt.y * h);
        targetCtx.lineTo(mid1.x * w, mid1.y * h);
        targetCtx.stroke();
        return { prevPt: pt, prevMid: mid1, count: 2, color, size };
    }

    const nextMid = {
        x: (state.prevPt.x + pt.x) * 0.5,
        y: (state.prevPt.y + pt.y) * 0.5,
    };
    targetCtx.beginPath();
    targetCtx.moveTo(state.prevMid.x * w, state.prevMid.y * h);
    targetCtx.quadraticCurveTo(state.prevPt.x * w, state.prevPt.y * h, nextMid.x * w, nextMid.y * h);
    targetCtx.stroke();
    return { prevPt: pt, prevMid: nextMid, count: state.count + 1, color, size };
}

function finishSpline(targetCtx, targetCanvas, state, fallbackColor, fallbackSize) {
    if (!state || state.count === 0 || !targetCtx || !targetCanvas) return;
    const color = state.color || fallbackColor;
    const size = state.size || fallbackSize;
    const dpr = (targetCanvas === canvas || targetCanvas === liveCanvas) ? (window.devicePixelRatio || 1) : 1;
    const w = targetCanvas.width / dpr;
    const h = targetCanvas.height / dpr;
    if (w <= 0 || h <= 0) return;

    if (state.count === 1) {
        targetCtx.beginPath();
        targetCtx.arc(state.prevPt.x * w, state.prevPt.y * h, getScaledWidth(size, w) / 2, 0, Math.PI * 2);
        targetCtx.fillStyle = color;
        targetCtx.fill();
        return;
    }

    targetCtx.lineWidth = getScaledWidth(size, w);
    targetCtx.lineCap = 'round';
    targetCtx.lineJoin = 'round';
    targetCtx.strokeStyle = color;
    targetCtx.beginPath();
    targetCtx.moveTo(state.prevMid.x * w, state.prevMid.y * h);
    targetCtx.lineTo(state.prevPt.x * w, state.prevPt.y * h);
    targetCtx.stroke();
}

function drawStrokeBatchOnContext(targetCtx, targetCanvas, s) {
    if (!targetCtx || !targetCanvas || !s || !s.points || s.points.length === 0) return;

    const shapeInfo = parseShapeColor(s.color);
    if (shapeInfo) {
        drawShapeOnContext(targetCtx, targetCanvas, shapeInfo.kind, shapeInfo.color, s.size, s.points);
        return;
    }

    const points = s.points;
    let state = null;
    for (let i = 0; i < points.length; i++) {
        state = advanceSplinePoint(targetCtx, targetCanvas, state, points[i], s.color, s.size);
    }
    finishSpline(targetCtx, targetCanvas, state, s.color, s.size);
}

function drawStrokeBatch(s) {
    drawStrokeBatchOnContext(ctx, canvas, s);
}

function queueLiveRtPoint(pt, isStart, isEnd) {
    if (!pt || !gameState.roundId) return;
    liveRtStreamBuffer.push({ pt, start: Boolean(isStart), end: Boolean(isEnd) });
    if (isEnd) {
        flushLiveRtStream();
        return;
    }
    if (!liveRtRafScheduled) {
        liveRtRafScheduled = true;
        requestAnimationFrame(() => {
            liveRtRafScheduled = false;
            flushLiveRtStream();
        });
    }
}

function flushLiveRtStream() {
    if (liveRtStreamBuffer.length === 0 || !gameState.roundId) return;
    const batch = liveRtStreamBuffer.splice(0, liveRtStreamBuffer.length);
    const pts = [];
    let hasStart = false;
    let hasEnd = false;
    batch.forEach(item => {
        if (item.start) hasStart = true;
        if (item.end) hasEnd = true;
        if (item.pt) pts.push(item.pt);
    });
    if (pts.length === 0) return;

    if (window.rtCanvasMesh) {
        window.rtCanvasMesh.broadcast({
            t: 'live',
            r: Number(gameState.roundId),
            s: currentLiveStrokeId,
            c: gameState.color,
            z: Number(gameState.size),
            p: pts,
            start: hasStart,
            end: hasEnd,
        });
    }
}

function schedulePenFlush() {
    if (!painting || !gameState.myTurn || gameState.status !== 'drawing') return;
    if (pointsBuffer.length < 2) return;

    const now = Date.now();
    if (pointsBuffer.length >= DRAW_FLUSH_POINTS || (!isFlushingDrawQueue && (now - lastSendTime >= DRAW_FLUSH_MS))) {
        if (penFlushTimer) {
            clearTimeout(penFlushTimer);
            penFlushTimer = null;
        }
        flushPenBuffer(false);
        lastSendTime = now;
        return;
    }

    if (!penFlushTimer) {
        penFlushTimer = setTimeout(() => {
            penFlushTimer = null;
            if (painting && gameState.myTurn && pointsBuffer.length >= 2) {
                flushPenBuffer(false);
                lastSendTime = Date.now();
            }
        }, DRAW_FLUSH_MS);
    }
}

function startDraw(e) {
    if (!gameState.myTurn) return;

    const pos = getNormalizedPos(e);

    // Fill tool: run bucket fill on click, don't start a paint stroke
    if (gameState.tool === 'fill') {
        fillAction(pos.x, pos.y);
        return;
    }

    // Geometric shape tools (line / rect / circle)
    if (SHAPE_TOOL_PREFIX[gameState.tool]) {
        painting = true;
        shapeStartPos = pos;
        shapeCurrentPos = pos;
        shapeBaseCanvas = captureShapeBaseSnapshot();
        return;
    }

    painting = true;
    lastPos = pos;
    currentLiveStrokeId = ++liveStrokeCounter;
    liveSmoothState = advanceSplinePoint(ctx, canvas, null, pos, gameState.color, gameState.size);
    pointsBuffer = [lastPos];
    isFirstBatchOfStroke = true;
    lastSendTime = Date.now();
    drawDot(lastPos.x, lastPos.y, gameState.color, gameState.size);
    queueLiveRtPoint(pos, true, false);
}

function draw(e, autoFlush = true) {
    if (!painting || !gameState.myTurn) return;
    const pos = getNormalizedPos(e);

    if (SHAPE_TOOL_PREFIX[gameState.tool] && shapeStartPos) {
        shapeCurrentPos = pos;
        if (!restoreShapeBaseSnapshot()) {
            replayStrokeHistory();
        }
        drawShapeOnContext(ctx, canvas, SHAPE_TOOL_PREFIX[gameState.tool], gameState.color, gameState.size, [shapeStartPos, shapeCurrentPos]);
        return;
    }

    const dx = pos.x - lastPos.x;
    const dy = pos.y - lastPos.y;
    if ((dx * dx + dy * dy) < MIN_NORM_POINT_DIST_SQ) {
        return;
    }

    liveSmoothState = advanceSplinePoint(ctx, canvas, liveSmoothState, pos, gameState.color, gameState.size);
    lastPos = pos;
    pointsBuffer.push(pos);
    queueLiveRtPoint(pos, false, false);

    if (autoFlush) {
        schedulePenFlush();
    }
}

function endDraw() {
    if (!painting) return;
    painting = false;
    activePointerId = null;
    if (penFlushTimer) {
        clearTimeout(penFlushTimer);
        penFlushTimer = null;
    }

    const shapeKind = SHAPE_TOOL_PREFIX[gameState.tool];
    if (shapeKind && shapeStartPos) {
        const endPt = shapeCurrentPos || shapeStartPos;
        restoreShapeBaseSnapshot();
        shapeBaseCanvas = null;
        const shapeColor = `${shapeKind}:${gameState.color}`;
        const pts = [shapeStartPos, endPt];
        shapeStartPos = null;
        shapeCurrentPos = null;

        flushPenBuffer(true);

        const batch = {
            color: shapeColor,
            size: gameState.size,
            points: pts,
            is_start: true
        };
        drawShapeOnContext(ctx, canvas, shapeKind, gameState.color, gameState.size, pts);
        strokeHistory.push(batch);
        enqueueDrawOp('api/draw/strokes', {
            color: batch.color,
            size: batch.size,
            points: JSON.stringify(batch.points),
            seq: ++strokeSeq,
            is_start: 'true'
        }, gameState.roundId);
        return;
    }

    if (liveSmoothState) {
        finishSpline(ctx, canvas, liveSmoothState, gameState.color, gameState.size);
        liveSmoothState = null;
    }
    queueLiveRtPoint(lastPos, false, true);

    flushPenBuffer(true);
}

function enqueueDrawOp(endpoint, payload, targetRoundId) {
    if (!targetRoundId || targetRoundId <= 0) return;
    const opId = `${targetRoundId}_${++strokeSeq}_${Math.random().toString(36).slice(2, 8)}`;

    if (window.rtCanvasMesh) {
        let parsedPts = [];
        try {
            parsedPts = payload.points ? JSON.parse(payload.points) : [];
        } catch (err) {
            parsedPts = [];
        }
        if (endpoint === 'api/draw/strokes') {
            window.rtCanvasMesh.broadcast({
                t: 'op',
                r: Number(targetRoundId),
                op_id: opId,
                stroke: {
                    id: null,
                    op_id: opId,
                    color: payload.color,
                    size: Number(payload.size),
                    points: parsedPts,
                    seq: Number(payload.seq || 0),
                    is_start: String(payload.is_start) === 'true'
                }
            });
        } else if (endpoint === 'api/draw/clear') {
            window.rtCanvasMesh.broadcast({
                t: 'op',
                r: Number(targetRoundId),
                op_id: opId,
                stroke: { id: null, op_id: opId, color: 'CLEAR', size: 0, points: [], seq: 999999, is_start: false }
            });
        } else if (endpoint === 'api/draw/undo') {
            window.rtCanvasMesh.broadcast({
                t: 'op',
                r: Number(targetRoundId),
                op_id: opId,
                stroke: { id: null, op_id: opId, color: 'UNDO', size: 0, points: [], seq: 888888, is_start: false }
            });
        } else if (endpoint === 'api/draw/fill') {
            window.rtCanvasMesh.broadcast({
                t: 'op',
                r: Number(targetRoundId),
                op_id: opId,
                stroke: {
                    id: null,
                    op_id: opId,
                    color: 'FILL:' + payload.color,
                    size: 0,
                    points: [{ x: Number(payload.x), y: Number(payload.y) }],
                    seq: 0,
                    is_start: true
                }
            });
        }
    }

    outboundDrawQueue.push({
        endpoint,
        payload,
        roundId: targetRoundId,
        opId,
        attempts: 0
    });
    flushOutboundDrawQueue();
}

async function flushOutboundDrawQueue() {
    if (isFlushingDrawQueue) return;
    isFlushingDrawQueue = true;

    if (drawRetryTimer) {
        clearTimeout(drawRetryTimer);
        drawRetryTimer = null;
    }

    try {
        while (outboundDrawQueue.length > 0) {
            const op = outboundDrawQueue[0];
            if (Number(op.roundId) !== Number(gameState.roundId)) {
                outboundDrawQueue.shift();
                continue;
            }

            try {
                const body = new URLSearchParams({ ...op.payload, op_id: op.opId });
                const response = await fetch(`${APP_ROOT}${op.endpoint}`, {
                    method: 'POST',
                    headers: apiHeaders({ 'Content-Type': 'application/x-www-form-urlencoded' }),
                    body
                });

                let res = null;
                try { res = await response.json(); } catch (parseErr) { res = null; }

                if (response.status === 400 || response.status === 403 || response.status === 422) {
                    handleFetchResult(true);
                    outboundDrawQueue.shift();
                    if (response.status === 400 || response.status === 403) {
                        outboundDrawQueue = outboundDrawQueue.filter(item => Number(item.roundId) !== Number(op.roundId));
                    }
                    continue;
                }

                if (!response.ok || !res || !res.success) {
                    throw new Error(`Draw sync HTTP ${response.status}`);
                }

                handleFetchResult(true);
                if (res.data && res.data.id) {
                    const sid = parseInt(res.data.id, 10);
                    if (!Number.isNaN(sid)) {
                        seenStrokeIds.add(sid);
                        if (sid > (gameState.lastStrokeId || 0)) {
                            gameState.lastStrokeId = sid;
                            updatePersist();
                        }
                    }
                }
                outboundDrawQueue.shift();
            } catch (err) {
                handleFetchResult(false);
                op.attempts = (op.attempts || 0) + 1;
                const delayMs = Math.min(1500, 220 * op.attempts);
                drawRetryTimer = setTimeout(() => {
                    drawRetryTimer = null;
                    flushOutboundDrawQueue();
                }, delayMs);
                break;
            }
        }
    } finally {
        isFlushingDrawQueue = false;
    }

    // Pipeline newly accumulated points immediately once previous HTTP POST settles
    if (
        outboundDrawQueue.length === 0
        && !drawRetryTimer
        && painting
        && gameState.myTurn
        && gameState.status === 'drawing'
        && pointsBuffer.length >= 2
    ) {
        flushPenBuffer(false);
        lastSendTime = Date.now();
    }
}

function flushPenBuffer(isEndOfStroke = false) {
    if (pointsBuffer.length === 0) {
        if (isEndOfStroke) isFirstBatchOfStroke = true;
        return;
    }
    if (!isEndOfStroke && painting && pointsBuffer.length === 1) return;

    // Avoid sending duplicate overlap dot when ending a multi-batch stroke
    if (isEndOfStroke && !isFirstBatchOfStroke && pointsBuffer.length === 1) {
        pointsBuffer = [];
        isFirstBatchOfStroke = true;
        return;
    }

    const targetRoundId = gameState.roundId;
    if (!targetRoundId || gameState.status !== 'drawing' || !gameState.myTurn) {
        pointsBuffer = [];
        if (isEndOfStroke) isFirstBatchOfStroke = true;
        return;
    }

    const rawPoints = [...pointsBuffer];
    const continueStroke = Boolean(!isEndOfStroke && painting);
    if (continueStroke && rawPoints.length > 0) {
        pointsBuffer = [rawPoints[rawPoints.length - 1]];
    } else {
        pointsBuffer = [];
    }

    const MAX_CHUNK = 250;
    let offset = 0;
    while (offset < rawPoints.length) {
        const end = Math.min(rawPoints.length, offset + MAX_CHUNK);
        const chunk = rawPoints.slice(offset, end);
        const chunkStart = Boolean(isFirstBatchOfStroke && offset === 0);
        isFirstBatchOfStroke = false;

        const batchEntry = {
            color: gameState.color,
            size: gameState.size,
            points: chunk,
            is_start: chunkStart
        };
        strokeHistory.push(batchEntry);

        enqueueDrawOp('api/draw/strokes', {
            color: batchEntry.color,
            size: batchEntry.size,
            points: JSON.stringify(batchEntry.points),
            seq: ++strokeSeq,
            is_start: chunkStart ? 'true' : 'false'
        }, targetRoundId);

        if (end >= rawPoints.length) break;
        offset = end - 1;
    }

    if (isEndOfStroke) {
        isFirstBatchOfStroke = true;
    }
}

async function sendStrokes(isEnd = false) {
    flushPenBuffer(isEnd);
}


async function syncState() {
    try {
        const response = await fetch(`${APP_ROOT}api/game/sync`, {
            method: 'POST',
            headers: apiHeaders({ 'Content-Type': 'application/x-www-form-urlencoded' }),
            body: new URLSearchParams({})
        });
        const res = await response.json();

        // Handle Session Error with Grace
        if (res.error === 'Invalid Session' || res.error === 'Room not found') {
            console.error("Session Integrity Check Failed:", res.error);
            window.sessionFailCount = (window.sessionFailCount || 0) + 1;
            if (window.sessionFailCount > 3) {
                sessionStorage.removeItem('dg_player'); 
                const redirectUrl = urlRoom ? APP_ROOT + '?join=' + urlRoom : APP_ROOT;
                window.location.href = redirectUrl;
            }
            handleFetchResult(true);
            return;
        }
        window.sessionFailCount = 0; 

        if (res.data && res.data.room) {
            if (ui.roomCode) ui.roomCode.textContent = res.data.room.room_code || '????';
        }

        if (!res.data) {
            handleFetchResult(true);
            return;
        }
        const data = res.data;

        if (typeof data.server_time_ms === 'number') {
            serverClockOffsetMs = data.server_time_ms - Date.now();
        }

        if (data.features && typeof data.features === 'object') {
            if (typeof sfx.syncConfigFromPayload === 'function') {
                sfx.syncConfigFromPayload(data.features);
            }
            skipTurnEnabled = data.features.skip_turn_enabled !== false;
            if (typeof syncVoiceGuessConfig === 'function') {
                syncVoiceGuessConfig(data.features);
            }
            syncChatSfxButtonsUI();
        }

        if (data.round && typeof data.round.word_len === 'number') {
            gameState.currentWordLen = data.round.word_len;
        } else if (!data.round || !['countdown', 'drawing'].includes(data.round.status)) {
            gameState.currentWordLen = 0;
        }

        // Round Change / Data Sync
        const incomingRoundId = (data.round && data.round.id) ? parseInt(data.round.id) : 0;
        if (incomingRoundId !== gameState.roundId) {
            painting = false;
            activePointerId = null;
            liveSmoothState = null;
            liveRtStreamBuffer = [];
            pointsBuffer = [];
            outboundDrawQueue = [];
            isFirstBatchOfStroke = true;
            shapeStartPos = null;
            shapeCurrentPos = null;
            shapeBaseCanvas = null;
            clearGuesserStreamState();
            if (penFlushTimer) {
                clearTimeout(penFlushTimer);
                penFlushTimer = null;
            }
            if (drawRetryTimer) {
                clearTimeout(drawRetryTimer);
                drawRetryTimer = null;
            }
            seenStrokeIds.clear();
            seenOpKeys.clear();
            hasSyncedCurrentRoundStrokes = false;
            endedDrawSynced = false;
            lastRealtimeStrokeAt = 0;

            if (incomingRoundId > 0) {
                gameState.lastStrokeId = 0;
                strokeHistory = [];
                strokeQueue = [];
                clearCanvasPixels();
                updatePersist();
                if (gameState.roundId !== 0) {
                    try { sfx.play('start'); } catch (e) { }
                }
            }
            gameState.roundId = incomingRoundId;
        }

        const oldStatus = gameState.status;
        const nextStatus = (data.round && data.round.status) ? data.round.status : 'lobby';
        if (oldStatus === 'drawing' && nextStatus !== 'drawing' && gameState.myTurn && painting) {
            endDraw();
        }
        gameState.status = nextStatus;

        if (oldStatus !== 'drawing' && gameState.status === 'drawing') {
            endedDrawSynced = false;
        }

        if (oldStatus === 'choosing' && gameState.status !== 'choosing') {
            if (ui.wordSelect) ui.wordSelect.innerHTML = '';
        }

        if (oldStatus === 'drawing' && gameState.status === 'ended') {
            try { sfx.play('ding'); } catch (e) { }
            endedDrawSynced = false;
            setTimeout(() => syncDraw(true), 25);
        }

        if (data.room && data.room.current_round && ui.roundText) ui.roundText.textContent = data.room.current_round;
        if (data.room && data.room.max_rounds && ui.maxRounds) ui.maxRounds.textContent = data.room.max_rounds;

        // Exclusive Result Screen Music vs Lobby/Breaks BGM
        const isResultsPhase = gameState.status === 'finished' || gameState.status === 'game_over';
        if (isResultsPhase) {
            sfx.stopBGM();
            if (typeof sfx.startResultsMusic === 'function') {
                sfx.startResultsMusic();
            }
        } else {
            if (typeof sfx.stopResultsMusic === 'function') {
                sfx.stopResultsMusic();
            }
            const bgmScope = (typeof sfx !== 'undefined' && sfx.config && sfx.config.music_play_scope)
                ? sfx.config.music_play_scope
                : 'breaks';
            const shouldPlayBgm = bgmScope === 'always'
                || (bgmScope === 'lobby_only' && gameState.status === 'lobby')
                || (bgmScope === 'breaks' && ['lobby', 'ended'].includes(gameState.status));
            if (shouldPlayBgm) {
                sfx.playBGM();
            } else {
                sfx.stopBGM();
            }
        }

        const musicIcon = getEl('music-icon');
        if (musicIcon) musicIcon.innerHTML = renderUiIcon(sfx.getBGMStatus() ? 'volume-on' : 'volume-off', 'w-4 h-4 sm:w-5 sm:h-5');

        if (data.timings && typeof data.timings === 'object') {
            gameState.timings = data.timings;
        }

        if (data.round && data.round.end_timestamp_ms) {
            gameState.endTimestampMs = Number(data.round.end_timestamp_ms);
            gameState.endTime = Math.floor(gameState.endTimestampMs / 1000);
        } else if (data.round && data.round.time_left !== undefined) {
            const serverNowSec = Math.floor((Date.now() + serverClockOffsetMs) / 1000);
            gameState.endTime = serverNowSec + Number(data.round.time_left);
            gameState.endTimestampMs = gameState.endTime * 1000;
        }
        if (data.room && data.room.round_duration) gameState.totalTime = parseInt(data.room.round_duration);

        const isMe = data.me == data.round.drawer_id;
        const wasMe = gameState.myTurn;
        gameState.isDrawer = Boolean(isMe);
        gameState.myTurn = (gameState.status === 'drawing' && isMe);
        const meObj = Array.isArray(data.players) ? data.players.find(p => p.is_me) : null;
        const drawerObj = Array.isArray(data.players)
            ? data.players.find(p => String(p.id) === String(data.round?.drawer_id))
            : null;
        gameState.drawerName = drawerObj ? drawerObj.username : (isMe ? (player.username || 'player') : 'player');
        gameState.currentWord = (isMe || gameState.status === 'ended')
            ? String((data.round && data.round.word) || '')
            : '';
        const amHost = Boolean((meObj && meObj.is_host) || (data.room && String(data.room.host_id) === String(data.me)));
        updatePlayers(data.players, data.round.drawer_id, amHost);
        if (window.voiceChat) window.voiceChat.syncFromGameState(data);
        if (window.rtCanvasMesh) {
            window.rtCanvasMesh.syncPeers(data.me, data.room?.room_code, data.players, data.features?.voice_ice_servers);
        }

        const hostSkipBtn = getEl('host-skip-btn');
        if (hostSkipBtn) {
            const canSkip = skipTurnEnabled && amHost && ['choosing', 'countdown', 'drawing'].includes(gameState.status);
            hostSkipBtn.classList.toggle('hidden', !canSkip);
        }

        const downloadBtn = getEl('canvas-download-btn');
        if (downloadBtn) {
            const canDownload = GAME_ALLOW_DOWNLOAD && ['drawing', 'ended'].includes(gameState.status);
            downloadBtn.classList.toggle('hidden', !canDownload);
        }

        updateBrushPreview();
        syncChatInputState();

        if (gameState.myTurn && !wasMe && gameState.status === 'drawing') {
            showTurnNotification();
            try { sfx.play('start'); } catch (e) { }
            if (window.innerWidth < MOBILE_BREAKPOINT) {
                switchTab('draw');
            }
        } else if (!gameState.myTurn && wasMe && window.innerWidth < MOBILE_BREAKPOINT) {
            switchTab('chat');
        }

        const tools = getEl('drawing-tools');
        if (tools) {
            const wasHidden = tools.classList.contains('hidden');
            if (gameState.myTurn) tools.classList.remove('hidden');
            else tools.classList.add('hidden');
            if (wasHidden !== tools.classList.contains('hidden')) {
                setTimeout(resizeCanvas, 30);
            }
        }

        if (ui.reactionBar) {
            const reactionsAllowed = data.features
                ? data.features.reactions_enabled !== false
                : !(typeof sfx !== 'undefined' && sfx.config && sfx.config.reactions_enabled === '0');
            const showReactions = (gameState.status === 'drawing' && !gameState.myTurn && reactionsAllowed);
            ui.reactionBar.classList.toggle('hidden', !showReactions);
        }

        if (ui.floatingHud) {
            ui.floatingHud.style.display = (gameState.status === 'drawing') ? 'flex' : 'none';
        }

        // Overlays
        if (gameState.status !== 'finished' && gameState.status !== 'game_over') {
            hideResults();
        }

        if (gameState.status === 'lobby') {
            if (ui.overlay) ui.overlay.classList.remove('hidden');
            if (ui.overlayTitle) ui.overlayTitle.textContent = "WAITING FOR PLAYERS";
            if (ui.overlaySubtitle) {
                const count = Array.isArray(data.players) ? data.players.length : 0;
                const diff = data.room.word_difficulty || 'mixed';
                const diffText = diff === 'mixed' ? 'Mixed words' : `${diff.charAt(0).toUpperCase() + diff.slice(1)} words only`;
                ui.overlaySubtitle.textContent = `${count} player${count === 1 ? '' : 's'} ready · ${diffText} · Code: ${data.room.room_code || '????'}`;
                ui.overlaySubtitle.classList.remove('hidden');
            }
            if (ui.wordSelect) ui.wordSelect.classList.add('hidden');

            const mePlayer = data.players.find(p => p.is_me);
            const isHost = mePlayer ? mePlayer.is_host : false;
            if (ui.startBtn) {
                if (isHost) ui.startBtn.classList.remove('hidden');
                else ui.startBtn.classList.add('hidden');
            }
        } else if (gameState.status === 'choosing') {
            if (ui.overlay) ui.overlay.classList.remove('hidden');
            if (ui.startBtn) ui.startBtn.classList.add('hidden');
            const left = getAuthoritativeSecondsRemaining();
            if (isMe) {
                if (ui.overlayTitle) ui.overlayTitle.textContent = "IT'S YOUR TURN!";
                syncChoosingCountdownUI(left, true);
                if (ui.wordSelect) {
                    ui.wordSelect.classList.remove('hidden');
                    const options = data.round.options || data.words || [];
                    if (options.length > 0 && ui.wordSelect.children.length === 0) {
                        options.forEach(w => {
                            const btn = document.createElement('button');
                            btn.className = "w-full neo-btn py-2.5 px-4 rounded-xl bg-white hover:bg-pop-yellow flex justify-between items-center font-bold text-sm sm:text-base";
                            btn.innerHTML = `<span>${escapeHTML(w.word)}</span><span class="font-mono text-[10px] border border-ink px-2 py-0.5 rounded-full bg-paper uppercase">${escapeHTML(w.difficulty)}</span>`;
                            btn.onclick = () => selectWord(w.id);
                            ui.wordSelect.appendChild(btn);
                        });
                    }
                }
            } else {
                const drawer = data.players.find(p => p.id == data.round.drawer_id);
                const drawerName = drawer ? drawer.username.toUpperCase() : "DRAWER";
                if (ui.overlayTitle) ui.overlayTitle.textContent = `${drawerName} IS CHOOSING`;
                syncChoosingCountdownUI(left, false);
                if (ui.wordSelect) ui.wordSelect.classList.add('hidden');
            }
        } else if (gameState.status === 'countdown') {
            if (ui.overlay) ui.overlay.classList.remove('hidden');
            if (ui.overlayTitle) ui.overlayTitle.textContent = "GET READY!";
            if (ui.overlaySubtitle) {
                ui.overlaySubtitle.textContent = "Drawing starts shortly...";
                ui.overlaySubtitle.classList.remove('hidden');
            }
            if (ui.wordSelect) ui.wordSelect.classList.add('hidden');
            if (ui.startBtn) ui.startBtn.classList.add('hidden');
            if (ui.wordDisplay) ui.wordDisplay.textContent = data.round.word || ""; 
            if (ui.wordLen) {
                if (data.round.word_len > 0) {
                    ui.wordLen.textContent = data.round.word_len;
                    ui.wordLen.classList.remove('hidden');
                } else {
                    ui.wordLen.classList.add('hidden');
                }
            }
            clearCanvasPixels();

        } else if (gameState.status === 'drawing') {
            if (ui.overlay) ui.overlay.classList.add('hidden');
            if (ui.wordDisplay) ui.wordDisplay.textContent = data.round.word || "";
            if (gameState.myTurn) {
                if (!hasSyncedCurrentRoundStrokes) syncDraw(true);
            } else if (oldStatus !== 'drawing' || (!drawPollTimer && !isSyncingDraw)) {
                syncDraw(true);
            }
            if (ui.wordLen) {
                if (data.round.word_len > 0) {
                    ui.wordLen.textContent = data.round.word_len;
                    ui.wordLen.classList.remove('hidden');
                } else {
                    ui.wordLen.classList.add('hidden');
                }
            }
        } else if (gameState.status === 'ended') {
            if (ui.overlay) ui.overlay.classList.remove('hidden');
            if (ui.overlayTitle) ui.overlayTitle.textContent = `ROUND OVER!`;
            if (ui.overlaySubtitle) {
                ui.overlaySubtitle.textContent = data.round.word ? `The word was: ${data.round.word}` : 'Round complete!';
                ui.overlaySubtitle.classList.remove('hidden');
            }
            if (ui.wordSelect) ui.wordSelect.classList.add('hidden');
            if (ui.startBtn) ui.startBtn.classList.add('hidden');
            if (ui.wordLen) ui.wordLen.classList.add('hidden');

        } else if (gameState.status === 'finished' || gameState.status === 'game_over') {
            if (ui.wordLen) ui.wordLen.classList.add('hidden');
            if (ui.wordDisplay) ui.wordDisplay.textContent = "GAME OVER";
            resultsEndTimestampMs = data.round && data.round.end_timestamp_ms
                ? Number(data.round.end_timestamp_ms)
                : (Date.now() + serverClockOffsetMs + (Number(gameState.timings?.results_countdown_seconds || 15) * 1000));
            showResults(data.players, data.room, data.gallery || []);
            refreshResultsLiveState(data.players, data.room);
            clearCanvasPixels();
            if (data.round && data.round.auto_return === true && !isReturningToLobby) {
                returnToLobby();
            }
        }

        updateLocalTimer();
        handleFetchResult(true);
    } catch (e) {
        console.error("SyncState Error:", e);
        handleFetchResult(false);
    }
}

let resultsConfettiInterval = null;
let resultsConfettiTimeout = null;
let resultsScoreRafIds = [];

function clearResultsEffects() {
    if (resultsCountdownInterval) {
        clearInterval(resultsCountdownInterval);
        resultsCountdownInterval = null;
    }
    if (resultsConfettiTimeout) {
        clearTimeout(resultsConfettiTimeout);
        resultsConfettiTimeout = null;
    }
    if (resultsConfettiInterval) {
        clearInterval(resultsConfettiInterval);
        resultsConfettiInterval = null;
    }
    if (resultsScoreRafIds.length) {
        resultsScoreRafIds.forEach(id => cancelAnimationFrame(id));
        resultsScoreRafIds = [];
    }
}

function updateResultsCountdownUI() {
    if (!ui.resultsScreen || ui.resultsScreen.classList.contains('hidden')) return;
    const badge = document.getElementById('results-return-countdown');
    const fallbackSec = (gameState.timings && gameState.timings.results_countdown_seconds)
        ? Number(gameState.timings.results_countdown_seconds)
        : ((window.GAME_CONFIG && window.GAME_CONFIG.resultsCountdownSeconds) ? Number(window.GAME_CONFIG.resultsCountdownSeconds) : 15);
    if (!resultsEndTimestampMs) {
        resultsEndTimestampMs = Date.now() + serverClockOffsetMs + (fallbackSec * 1000);
    }
    const left = Math.max(0, Math.ceil((resultsEndTimestampMs - (Date.now() + serverClockOffsetMs)) / 1000));
    if (badge) {
        badge.textContent = `${left}s`;
        badge.classList.toggle('bg-pop-red', left <= 5);
        badge.classList.toggle('bg-pop-yellow', left > 5);
    }
    if (left <= 0 && !isReturningToLobby) {
        returnToLobby();
    }
}

function refreshResultsLiveState(players, room = null) {
    const list = Array.isArray(players) ? players : [];
    const myId = typeof player !== 'undefined' && player ? player.id : null;
    const mePlayer = list.find(p => Boolean(p.is_me) || (myId !== null && String(p.id) === String(myId))) || null;
    const amHost = Boolean((mePlayer && mePlayer.is_host) || (room && mePlayer && String(room.host_id) === String(mePlayer.id)));

    const playAgainBtn = document.getElementById('results-play-again-btn');
    const waitNoteEl = document.getElementById('results-wait-note');
    if (playAgainBtn) playAgainBtn.classList.toggle('hidden', !amHost);
    if (waitNoteEl) waitNoteEl.classList.toggle('hidden', amHost);

    updateResultsCountdownUI();
}

function hideResults() {
    clearResultsEffects();
    resultsEndTimestampMs = 0;
    try {
        sfx.stopCue('results');
        if (typeof sfx.stopResultsMusic === 'function') sfx.stopResultsMusic();
    } catch (e) { }
    if (!ui.resultsScreen) return;
    ui.resultsScreen.classList.remove('results-active');
    ui.resultsScreen.classList.add('hidden');
}

function animateScoreValue(el, targetValue, durationMs = 850, delayMs = 0) {
    if (!el) return;
    const target = Math.max(0, Math.round(Number(targetValue) || 0));
    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReduced || target === 0) {
        el.textContent = String(target);
        return;
    }

    el.textContent = '0';
    const startAt = performance.now() + delayMs;

    function tick(now) {
        if (now < startAt) {
            const id = requestAnimationFrame(tick);
            resultsScoreRafIds.push(id);
            return;
        }
        const elapsed = now - startAt;
        const progress = Math.min(1, elapsed / durationMs);
        const eased = 1 - Math.pow(1 - progress, 3);
        el.textContent = String(Math.round(target * eased));
        if (progress < 1) {
            const id = requestAnimationFrame(tick);
            resultsScoreRafIds.push(id);
        } else {
            el.textContent = String(target);
        }
    }

    const initialId = requestAnimationFrame(tick);
    resultsScoreRafIds.push(initialId);
}

function showResults(players, room = null, gallery = []) {
    if (!ui.resultsScreen || !ui.resultsScreen.classList.contains('hidden')) return;

    clearResultsEffects();
    lastGalleryPayload = Array.isArray(gallery) ? gallery : [];

    const list = Array.isArray(players) ? players : [];
    const sorted = [...list].sort((a, b) => (Number(b.score) || 0) - (Number(a.score) || 0));
    const totalPlayers = sorted.length;
    const topScore = totalPlayers > 0 ? (Number(sorted[0].score) || 0) : 0;
    const topWinners = topScore > 0 ? sorted.filter(p => (Number(p.score) || 0) === topScore) : [];

    const maxRounds = Number(room?.max_rounds || gameState.maxRounds || 3);
    const roundMetaEl = document.getElementById('results-round-meta');
    if (roundMetaEl) {
        roundMetaEl.textContent = `${maxRounds} Round${maxRounds === 1 ? '' : 's'} Complete`;
    }

    const headlineEl = document.getElementById('results-winner-headline');
    if (headlineEl) {
        if (totalPlayers === 0) {
            headlineEl.innerHTML = 'Match <span class="marker-highlight-results">Complete!</span>';
        } else if (topScore <= 0) {
            headlineEl.innerHTML = 'Friendly <span class="marker-highlight-results">Draw!</span>';
        } else if (topWinners.length === 2) {
            headlineEl.innerHTML = `${escapeHTML(topWinners[0].username)} &amp; ${escapeHTML(topWinners[1].username)} <span class="marker-highlight-results">Tied for 1st!</span>`;
        } else if (topWinners.length > 2) {
            headlineEl.innerHTML = `${topWinners.length}-Way <span class="marker-highlight-results">Champion Tie!</span>`;
        } else {
            headlineEl.innerHTML = `${escapeHTML(sorted[0].username)} <span class="marker-highlight-results">Wins!</span>`;
        }
    }

    const myId = typeof player !== 'undefined' && player ? player.id : null;
    const meIndex = sorted.findIndex(p => Boolean(p.is_me) || (myId !== null && String(p.id) === String(myId)));
    const mePlayer = meIndex >= 0 ? sorted[meIndex] : null;
    const myRank = meIndex >= 0 ? meIndex + 1 : null;
    const myScore = mePlayer ? (Number(mePlayer.score) || 0) : 0;

    const subtitleEl = document.getElementById('results-subtitle');
    if (subtitleEl) {
        if (mePlayer) {
            if (myRank === 1 && topWinners.length <= 1) {
                subtitleEl.textContent = `You claimed 1st place with ${myScore} points!`;
            } else if (topScore > 0 && myScore === topScore) {
                subtitleEl.textContent = `You tied for 1st place with ${myScore} points!`;
            } else {
                const gap = Math.max(0, topScore - myScore);
                subtitleEl.textContent = `You placed #${myRank} of ${totalPlayers} with ${myScore} pts (${gap} pts behind 1st)`;
            }
        } else {
            subtitleEl.textContent = `Final standings across ${totalPlayers} player${totalPlayers === 1 ? '' : 's'}.`;
        }
    }

    const delayByRank = { 1: 420, 2: 260, 3: 140 };
    for (let i = 1; i <= 3; i++) {
        const p = sorted[i - 1];
        const slotEl = document.getElementById(`winner-${i}-slot`);
        const nameEl = document.getElementById(`winner-${i}-name`);
        const scoreEl = document.getElementById(`winner-${i}-score`);
        const avatarEl = document.getElementById(`winner-${i}-avatar`);
        const youEl = document.getElementById(`winner-${i}-you`);
        const isMe = Boolean(p && (p.is_me || (myId !== null && String(p.id) === String(myId))));

        if (p) {
            if (slotEl) slotEl.classList.remove('opacity-40');
            if (nameEl) nameEl.textContent = p.username || 'Player';
            if (avatarEl && p.avatar) avatarEl.textContent = p.avatar;
            if (scoreEl) animateScoreValue(scoreEl, Number(p.score) || 0, 850, delayByRank[i]);
            if (youEl) youEl.classList.toggle('hidden', !isMe);
        } else {
            if (slotEl) slotEl.classList.add('opacity-40');
            if (nameEl) nameEl.textContent = '---';
            if (avatarEl) avatarEl.textContent = '—';
            if (scoreEl) scoreEl.textContent = '0';
            if (youEl) youEl.classList.add('hidden');
        }
    }

    const statPlayersEl = document.getElementById('results-stat-players');
    const statTopEl = document.getElementById('results-stat-top');
    const statRankEl = document.getElementById('results-stat-rank');
    if (statPlayersEl) statPlayersEl.textContent = String(totalPlayers);
    if (statTopEl) statTopEl.textContent = String(topScore);
    if (statRankEl) statRankEl.textContent = myRank ? `#${myRank}` : '—';

    const restWrapEl = document.getElementById('results-rest-wrap');
    const restListEl = document.getElementById('results-rest-list');
    const rest = sorted.slice(3);
    if (restWrapEl && restListEl) {
        if (rest.length > 0) {
            restListEl.innerHTML = rest.map((p, idx) => {
                const rank = idx + 4;
                const isMe = Boolean(p.is_me || (myId !== null && String(p.id) === String(myId)));
                const rowDelay = 480 + idx * 60;
                const youPill = isMe ? '<span class="ml-1.5 text-[10px] font-bold bg-pop-yellow border border-ink px-1.5 py-0.5 rounded uppercase">You</span>' : '';
                return `
                    <div class="results-rest-row flex items-center justify-between gap-2 px-3 py-2 bg-white border-2 border-ink rounded-lg shadow-[2px_2px_0px_#1e1e1e]" style="animation-delay: ${rowDelay}ms">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="font-mono font-bold text-xs text-ink/70 w-6 shrink-0">#${rank}</span>
                            <span class="text-lg leading-none shrink-0">${escapeHTML(p.avatar || '🎨')}</span>
                            <span class="font-bold text-sm text-ink truncate">${escapeHTML(p.username || 'Player')}${youPill}</span>
                        </div>
                        <span class="font-mono font-bold text-sm text-ink shrink-0 tabular-nums">${Number(p.score) || 0} pts</span>
                    </div>
                `;
            }).join('');
            restWrapEl.classList.remove('hidden');
        } else {
            restListEl.innerHTML = '';
            restWrapEl.classList.add('hidden');
        }
    }

    const playAgainBtn = document.getElementById('results-play-again-btn');
    const waitNoteEl = document.getElementById('results-wait-note');
    const amHost = Boolean((mePlayer && mePlayer.is_host) || (room && mePlayer && String(room.host_id) === String(mePlayer.id)));
    if (playAgainBtn) playAgainBtn.classList.toggle('hidden', !amHost);
    if (waitNoteEl) waitNoteEl.classList.toggle('hidden', amHost);

    renderResultsGallery(lastGalleryPayload);

    ui.resultsScreen.classList.remove('results-active');
    ui.resultsScreen.classList.remove('hidden');
    void ui.resultsScreen.offsetWidth;
    ui.resultsScreen.classList.add('results-active');

    updateResultsCountdownUI();
    if (resultsCountdownInterval) clearInterval(resultsCountdownInterval);
    resultsCountdownInterval = setInterval(updateResultsCountdownUI, 250);

    try {
        if (typeof sfx.startResultsMusic === 'function') {
            sfx.startResultsMusic();
        }
    } catch (e) {}

    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (GAME_SHOW_CONFETTI && !prefersReduced && typeof confetti === 'function') {
        const defaults = { startVelocity: 32, spread: 75, ticks: 70, zIndex: 1000 };
        const duration = 4500;
        const randomInRange = (min, max) => Math.random() * (max - min) + min;

        resultsConfettiTimeout = setTimeout(() => {
            confetti({ ...defaults, particleCount: 55, origin: { x: 0.5, y: 0.35 }, spread: 100 });
            confetti({ ...defaults, particleCount: 35, angle: 60, origin: { x: 0.15, y: 0.65 } });
            confetti({ ...defaults, particleCount: 35, angle: 120, origin: { x: 0.85, y: 0.65 } });

            const animationEnd = Date.now() + duration;
            resultsConfettiInterval = setInterval(() => {
                const timeLeft = animationEnd - Date.now();
                if (timeLeft <= 0) {
                    clearInterval(resultsConfettiInterval);
                    resultsConfettiInterval = null;
                    return;
                }
                const particleCount = Math.max(10, Math.round(32 * (timeLeft / duration)));
                confetti({ ...defaults, spread: 360, startVelocity: 26, particleCount, origin: { x: randomInRange(0.1, 0.35), y: Math.random() - 0.15 } });
                confetti({ ...defaults, spread: 360, startVelocity: 26, particleCount, origin: { x: randomInRange(0.65, 0.9), y: Math.random() - 0.15 } });
            }, 300);
        }, 420);
    }

    try { sfx.play('results'); } catch (e) {}
}

function renderUiIcon(name, className = 'w-4 h-4 shrink-0') {
    return typeof window.dgIcon === 'function' ? window.dgIcon(name, className) : '';
}

function toggleMusicUI() {
    const enabled = sfx.toggleBGM();
    const icon = document.getElementById('music-icon');
    if (icon) {
        icon.innerHTML = renderUiIcon(enabled ? 'volume-on' : 'volume-off', 'w-4 h-4 sm:w-5 sm:h-5');
    }
}

// Global scope (Moved to top for safety)

function showTurnNotification() {
    if (ui.turnNotif) {
        ui.turnNotif.classList.remove('opacity-0');
        setTimeout(() => {
            if (ui.turnNotif) ui.turnNotif.classList.add('opacity-0');
        }, 1000);
    }
}

function syncChatInputState() {
    const locked = Boolean(gameState.isDrawer && (gameState.status === 'drawing' || gameState.status === 'countdown'));
    if (locked && typeof stopVoiceGuess === 'function') {
        stopVoiceGuess(true);
    }
    const inputs = [getEl('chat-input'), getEl('chat-input-mobile')];
    const btns = [getEl('chat-send-btn'), getEl('chat-send-btn-mobile')];

    inputs.forEach(el => {
        if (!el) return;
        el.disabled = locked;
        if (typeof voiceGuessState === 'undefined' || !voiceGuessState.listening) {
            el.placeholder = locked ? "You're drawing — chat disabled" : "Type or speak guess...";
        }
        el.classList.toggle('bg-gray-100', locked);
        el.classList.toggle('text-gray-400', locked);
    });
    btns.forEach(btn => {
        if (!btn) return;
        btn.disabled = locked;
        btn.classList.toggle('opacity-50', locked);
        btn.classList.toggle('cursor-not-allowed', locked);
    });
    if (typeof syncVoiceGuessUI === 'function') {
        syncVoiceGuessUI();
    }
}

function updatePlayers(players, drawerId, amHost = false) {
    const lists = [document.getElementById('player-list'), document.getElementById('player-list-mobile')];

    // Sort players by score descending
    players.sort((a, b) => b.score - a.score);
    const maxScore = Math.max(100, players[0]?.score || 100);

    const desktopCountEl = getEl('player-count-desktop');
    const mobileCountEl = getEl('player-count-mobile');
    if (desktopCountEl) desktopCountEl.textContent = String(players.length);
    if (mobileCountEl) mobileCountEl.textContent = String(players.length);

    lists.forEach(list => {
        if (!list) return;
        list.innerHTML = '';
        players.forEach((p, index) => {
            const isDrawer = p.id == drawerId;
            const div = document.createElement('div');
            const rankBadge = index === 0
                ? `<span class="inline-flex items-center justify-center text-amber-600" title="1st Place">${renderUiIcon('crown', 'w-4 h-4 shrink-0')}</span>`
                : `#${index + 1}`;
            const isMe = p.is_me;
            const isHost = p.is_host;
            const barPct = Math.min(100, Math.round((Math.max(0, Number(p.score) || 0) / maxScore) * 100));
            const kickBtn = (amHost && !isMe)
                ? `<button type="button" data-kick-id="${Number(p.id)}" data-kick-name="${escapeHTML(p.username || 'Player')}" onclick="kickPlayerAction(Number(this.dataset.kickId), this.dataset.kickName)" title="Kick player" aria-label="Kick ${escapeHTML(p.username || 'Player')}" class="shrink-0 w-6 h-6 rounded-md border border-ink/40 bg-red-50 hover:bg-pop-red text-ink font-black text-xs flex items-center justify-center">&times;</button>`
                : '';
            const voiceBadge = (window.voiceChat && typeof window.voiceChat.renderPlayerBadge === 'function')
                ? window.voiceChat.renderPlayerBadge(p)
                : '';

            div.className = `relative px-3 py-2.5 rounded-xl flex items-center gap-3 transition-colors border-2 shadow-[2px_2px_0px_#1e1e1e]
                ${isDrawer ? 'bg-pop-yellow/25 border-ink' : (isMe ? 'bg-pop-blue/15 border-ink' : 'bg-white border-ink/80')}`;

            div.innerHTML = `
                <div class="font-mono text-xs font-black w-6 text-center shrink-0 tabular-nums">${rankBadge}</div>
                <div class="text-2xl sm:text-3xl shrink-0 leading-none">${escapeHTML(p.avatar)}</div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-1.5 mb-1 min-w-0">
                        <span class="font-black text-ink truncate text-sm">${escapeHTML(p.username)}</span>
                        ${isMe ? '<span class="shrink-0 text-[9px] font-black bg-pop-blue border border-ink px-1.5 rounded">YOU</span>' : ''}
                        ${isHost ? '<span class="shrink-0 text-[9px] font-black bg-ink text-white px-1.5 rounded">HOST</span>' : ''}
                        ${isDrawer ? '<span class="shrink-0 text-[9px] font-black bg-pop-yellow border border-ink px-1.5 rounded">DRAW</span>' : ''}
                        ${p.can_draw === false ? '<span class="shrink-0 text-[9px] font-black bg-paper border border-ink/50 text-ink/70 px-1.5 rounded">GUESS</span>' : ''}
                    </div>
                    <div class="flex items-center gap-2">
                        <div class="h-1.5 flex-1 bg-gray-100 rounded-full overflow-hidden border border-ink/20">
                            <div class="h-full bg-pop-purple transition-all duration-500" style="width: ${barPct}%"></div>
                        </div>
                        <span class="text-xs font-black font-mono text-ink shrink-0 tabular-nums">${p.score} <span class="text-[10px] font-bold text-gray-500">pts</span></span>
                    </div>
                </div>
                ${voiceBadge}
                ${kickBtn}
            `;
            list.appendChild(div);
        });
    });
}

async function selectWord(wid) {
    try { sfx.play('pop'); } catch (e) { }
    try {
        const res = await fetch(`${APP_ROOT}api/game/select-word`, {
            method: 'POST',
            headers: apiHeaders({ 'Content-Type': 'application/x-www-form-urlencoded' }),
            body: new URLSearchParams({ word_id: wid })
        }).then(r => r.json());
        if (res && res.success) {
            try { sfx.play('success'); } catch (e) { }
            syncState();
        }
    } catch (e) { }
}

async function startGame() {
    try { sfx.play('pop'); } catch (e) { }
    try {
        const res = await fetch(`${APP_ROOT}api/game/start`, {
            method: 'POST',
            headers: apiHeaders({ 'Content-Type': 'application/x-www-form-urlencoded' }),
            body: new URLSearchParams({})
        }).then(r => r.json());
        if (res && res.success) {
            syncState();
        } else if (res && !res.success && res.error) {
            showToast({ type: 'system', username: 'System', message: res.error });
        }
    } catch (e) {
        console.error('Start game error:', e);
    }
}

// Queue for incoming strokes & instant zero-lag spline rendering + P2P DataChannel Mesh
let strokeQueue = [];
let guesserCommitSpline = null;
let guesserCommitTailTimer = null;
let liveOverlayStrokeId = 0;
let liveOverlaySpline = null;

function clearGuesserStreamState() {
    if (guesserCommitTailTimer) {
        clearTimeout(guesserCommitTailTimer);
        guesserCommitTailTimer = null;
    }
    guesserCommitSpline = null;
    liveOverlayStrokeId = 0;
    liveOverlaySpline = null;
    clearLiveCanvas();
}

function finalizeGuesserSpline() {
    if (guesserCommitTailTimer) {
        clearTimeout(guesserCommitTailTimer);
        guesserCommitTailTimer = null;
    }
    if (guesserCommitSpline) {
        finishSpline(ctx, canvas, guesserCommitSpline);
        guesserCommitSpline = null;
    }
}

let chatPollTimer = null;
let isSyncingChat = false;
let pendingSyncChat = false;
let lastRealtimeChatAt = 0;
let chatClientSeq = 0;
let lastTypingBroadcastAt = 0;
let isLocallyTyping = false;
let typingPruneTimer = null;
const activeTypers = new Map();
const chatScrolledUnread = { desktop: 0, mobile: 0 };

function updateChatLiveBadge(online = true) {
    const dot = document.getElementById('chat-live-dot');
    const label = document.getElementById('chat-live-label');
    if (!dot || !label) return;

    const p2pOpen = Boolean(window.rtCanvasMesh && window.rtCanvasMesh.hasOpenPeer());
    const recentRt = (Date.now() - lastRealtimeChatAt) < 15000;

    if (!online) {
        dot.className = 'w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse';
        label.textContent = 'Sync';
        return;
    }

    if (p2pOpen) {
        dot.className = 'w-1.5 h-1.5 rounded-full bg-emerald-500';
        label.textContent = 'P2P';
    } else if (recentRt) {
        dot.className = 'w-1.5 h-1.5 rounded-full bg-emerald-500';
        label.textContent = 'Fast';
    } else {
        dot.className = 'w-1.5 h-1.5 rounded-full bg-emerald-500';
        label.textContent = 'Live';
    }
}

function renderTypingIndicators() {
    const now = Date.now();
    for (const [pid, info] of activeTypers.entries()) {
        if (!info || info.expiresAt <= now) {
            activeTypers.delete(pid);
        }
    }

    const names = Array.from(activeTypers.values()).map(i => i.username).filter(Boolean);
    let text = '';
    if (names.length === 1) {
        text = `${names[0]} is typing...`;
    } else if (names.length === 2) {
        text = `${names[0]} and ${names[1]} are typing...`;
    } else if (names.length > 2) {
        text = `${names.length} players are typing...`;
    }

    const isDictating = typeof voiceGuessState !== 'undefined' && Boolean(voiceGuessState.listening);
    const listeningDesktop = isDictating && voiceGuessState.activeKind === 'desktop';
    const listeningMobile = isDictating && voiceGuessState.activeKind === 'mobile';

    const desktopEl = document.getElementById('chat-typing-desktop');
    if (desktopEl) {
        desktopEl.textContent = listeningDesktop ? 'Listening — speak your guess...' : text;
        desktopEl.classList.toggle('text-pop-red', listeningDesktop);
    }

    const mobileEl = document.getElementById('chat-typing-mobile');
    if (mobileEl) {
        mobileEl.textContent = listeningMobile ? 'Listening — speak your guess...' : text;
        mobileEl.classList.toggle('text-pop-red', listeningMobile);
    }

    const mobileMeta = document.getElementById('chat-meta-mobile');
    const mobileCount = document.getElementById('chat-char-count-mobile');
    if (mobileMeta) {
        const countVisible = Boolean(mobileCount && !mobileCount.classList.contains('hidden'));
        mobileMeta.classList.toggle('hidden', !listeningMobile && !text && !countVisible);
    }
}

function clearTypingIndicator(playerId) {
    if (!playerId) return;
    const key = String(playerId);
    if (activeTypers.delete(key)) {
        renderTypingIndicators();
    }
}

function handleRemoteTypingPacket(msg) {
    const pid = Number(msg.p || 0);
    const myId = Number(player.id || player.player_id || 0);
    if (!pid || (myId && pid === myId)) return;

    if (
        Number(gameState.drawerId || 0) === pid
        && (gameState.status === 'drawing' || gameState.status === 'countdown')
    ) {
        return;
    }

    const key = String(pid);
    if (msg.active) {
        activeTypers.set(key, {
            username: String(msg.u || 'Player').slice(0, 24),
            expiresAt: Date.now() + 2800,
        });
        if (!typingPruneTimer) {
            typingPruneTimer = setInterval(() => {
                renderTypingIndicators();
                if (activeTypers.size === 0 && typingPruneTimer) {
                    clearInterval(typingPruneTimer);
                    typingPruneTimer = null;
                }
            }, 600);
        }
    } else {
        activeTypers.delete(key);
    }
    renderTypingIndicators();
}

function broadcastTypingState(active) {
    if (
        gameState.isDrawer
        && (gameState.status === 'drawing' || gameState.status === 'countdown')
    ) {
        return;
    }

    const myId = Number(player.id || player.player_id || 0);
    if (!myId || !window.rtCanvasMesh) return;

    const now = Date.now();
    if (active) {
        if (isLocallyTyping && (now - lastTypingBroadcastAt) < 1300) return;
        isLocallyTyping = true;
        lastTypingBroadcastAt = now;
    } else {
        if (!isLocallyTyping) return;
        isLocallyTyping = false;
        lastTypingBroadcastAt = 0;
    }

    const rc = String((window.rtCanvasMesh && window.rtCanvasMesh.roomCode) || player.room_code || '').trim().toUpperCase();
    window.rtCanvasMesh.broadcast({
        t: 'typing',
        rc,
        p: myId,
        u: String(player.username || 'Player').slice(0, 24),
        active: Boolean(active),
    });
}

function handleLiveRtPacket(msg) {
    if (!msg || typeof msg !== 'object') return;

    const activeRoomCode = String((window.rtCanvasMesh && window.rtCanvasMesh.roomCode) || player.room_code || '').trim().toUpperCase();
    const packetRoomCode = String(msg.rc || '').trim().toUpperCase();
    if (packetRoomCode && activeRoomCode && packetRoomCode !== activeRoomCode) return;

    if (msg.t === 'chat' && Array.isArray(msg.messages)) {
        lastRealtimeChatAt = Date.now();
        updateChatLiveBadge(true);
        const canAudioPing = hasLoadedInitialChat;
        let playedPing = false;
        msg.messages.forEach(item => {
            if (!item) return;
            clearTypingIndicator(item.player_id);
            if (handleIncomingMessage(item, canAudioPing, !playedPing)) {
                playedPing = true;
            }
        });
        updatePersist();
        return;
    }

    if (msg.t === 'reaction' && msg.reaction) {
        lastRealtimeChatAt = Date.now();
        updateChatLiveBadge(true);
        handleIncomingMessage(msg.reaction, true, false);
        return;
    }

    if (msg.t === 'typing') {
        handleRemoteTypingPacket(msg);
        return;
    }

    if (Number(msg.r) !== Number(gameState.roundId)) return;
    if (gameState.myTurn) return;

    lastRealtimeStrokeAt = Date.now();

    if (msg.t === 'live' && liveCtx && liveCanvas) {
        const pts = Array.isArray(msg.p) ? msg.p : [];
        if (pts.length === 0) return;

        const sid = Number(msg.s || 0);
        if (msg.start || sid !== liveOverlayStrokeId) {
            liveOverlayStrokeId = sid;
            liveOverlaySpline = null;
        }
        for (let i = 0; i < pts.length; i++) {
            if (!liveOverlaySpline) {
                drawDot(pts[i].x, pts[i].y, msg.c, msg.z, liveCtx, liveCanvas);
            }
            liveOverlaySpline = advanceSplinePoint(liveCtx, liveCanvas, liveOverlaySpline, pts[i], msg.c, msg.z);
        }
        if (msg.end && liveOverlaySpline) {
            finishSpline(liveCtx, liveCanvas, liveOverlaySpline, msg.c, msg.z);
            liveOverlaySpline = null;
        }
        return;
    }

    if (msg.t === 'op' && msg.stroke) {
        const s = msg.stroke;
        const opKey = s.op_id ? String(s.op_id) : '';
        if (opKey && seenOpKeys.has(opKey)) return;
        if (opKey) seenOpKeys.add(opKey);
        strokeQueue.push(s);
    }
}

class CanvasRealtimeMesh {
    constructor() {
        this.myId = null;
        this.roomCode = '';
        this.channel = null;
        this.peers = new Map();
        this.iceServers = [{ urls: ['stun:stun.l.google.com:19302', 'stun:stun1.l.google.com:19302'] }];
        this.outbound = [];
        this.signalTimer = null;
        this.signalInFlight = false;
        this.lastPeerKey = '';
    }

    initChannel(roomCode) {
        const code = String(roomCode || '').trim().toUpperCase();
        if (!code || this.roomCode === code) return;
        this.roomCode = code;

        if (this.channel) {
            try { this.channel.close(); } catch (e) { }
            this.channel = null;
        }

        if (typeof BroadcastChannel !== 'undefined') {
            try {
                this.channel = new BroadcastChannel(`dg_canvas_${code}`);
                this.channel.onmessage = (ev) => {
                    if (ev && ev.data) handleLiveRtPacket(ev.data);
                };
            } catch (e) {
                this.channel = null;
            }
        }
    }

    hasOpenPeer() {
        for (const peer of this.peers.values()) {
            if (peer.dc && peer.dc.readyState === 'open') return true;
        }
        return false;
    }

    broadcast(msg) {
        if (!msg) return;
        if (this.channel) {
            try { this.channel.postMessage(msg); } catch (e) { }
        }
        if (this.peers.size === 0) return;
        let encoded = null;
        for (const peer of this.peers.values()) {
            if (!peer.dc || peer.dc.readyState !== 'open') continue;
            if (peer.dc.bufferedAmount > 262144) continue;
            if (encoded === null) encoded = JSON.stringify(msg);
            try { peer.dc.send(encoded); } catch (e) { }
        }
    }

    syncPeers(myId, roomCode, players, iceServers) {
        if (roomCode) this.initChannel(roomCode);
        if (Array.isArray(iceServers) && iceServers.length > 0) {
            this.iceServers = iceServers;
        }
        this.myId = Number(myId) || this.myId;
        if (typeof RTCPeerConnection === 'undefined' || !this.myId || !Array.isArray(players)) return;

        const remoteIds = players
            .map(p => Number(p.id))
            .filter(pid => pid > 0 && pid !== this.myId)
            .sort((a, b) => a - b);

        const activeSet = new Set(remoteIds);
        for (const pid of this.peers.keys()) {
            if (!activeSet.has(pid)) this.closePeer(pid);
        }

        const peerKey = remoteIds.join(',');
        remoteIds.forEach(pid => {
            if (!this.peers.has(pid)) {
                this.ensurePeer(pid, this.myId < pid);
            }
        });

        const allOpen = remoteIds.length > 0 && remoteIds.every(pid => this.peers.get(pid)?.dc?.readyState === 'open');
        if (remoteIds.length === 0 || (allOpen && this.outbound.length === 0)) {
            this.stopSignaling();
        } else if (peerKey !== this.lastPeerKey || !this.signalTimer) {
            this.startSignaling();
        }
        this.lastPeerKey = peerKey;
    }

    ensurePeer(peerId, isInitiator) {
        if (this.peers.has(peerId)) return this.peers.get(peerId);
        let pc;
        try {
            pc = new RTCPeerConnection({ iceServers: this.iceServers });
        } catch (e) {
            return null;
        }

        const peer = { id: peerId, pc, dc: null, queuedIce: [] };
        this.peers.set(peerId, peer);

        const wireChannel = (dc) => {
            peer.dc = dc;
            dc.onmessage = (ev) => {
                if (!ev || typeof ev.data !== 'string') return;
                try { handleLiveRtPacket(JSON.parse(ev.data)); } catch (e) { }
            };
        };

        if (isInitiator) {
            try {
                const dc = pc.createDataChannel('draw', { ordered: true });
                wireChannel(dc);
            } catch (e) { }
        } else {
            pc.ondatachannel = (ev) => {
                if (ev && ev.channel) wireChannel(ev.channel);
            };
        }

        pc.onicecandidate = (ev) => {
            if (ev.candidate) {
                this.outbound.push({
                    target_id: peerId,
                    type: 'ice',
                    payload: JSON.stringify(ev.candidate),
                });
            }
        };

        pc.onconnectionstatechange = () => {
            if (pc.connectionState === 'failed' || pc.connectionState === 'closed') {
                this.closePeer(peerId);
            }
        };

        if (isInitiator) {
            pc.createOffer()
                .then(offer => pc.setLocalDescription(offer))
                .then(() => {
                    this.outbound.push({
                        target_id: peerId,
                        type: 'offer',
                        payload: JSON.stringify(pc.localDescription),
                    });
                    this.pollSignaling();
                })
                .catch(() => { });
        }

        return peer;
    }

    closePeer(peerId) {
        const peer = this.peers.get(peerId);
        if (!peer) return;
        this.peers.delete(peerId);
        try { if (peer.dc) peer.dc.close(); } catch (e) { }
        try { if (peer.pc) peer.pc.close(); } catch (e) { }
    }

    startSignaling() {
        if (this.signalTimer) return;
        this.pollSignaling();
        this.signalTimer = setInterval(() => this.pollSignaling(), 750);
    }

    stopSignaling() {
        if (this.signalTimer) {
            clearInterval(this.signalTimer);
            this.signalTimer = null;
        }
    }

    async pollSignaling() {
        if (this.signalInFlight || !this.myId || this.peers.size === 0) return;

        const allOpen = Array.from(this.peers.values()).every(p => p.dc && p.dc.readyState === 'open');
        if (allOpen && this.outbound.length === 0) {
            this.stopSignaling();
            return;
        }

        this.signalInFlight = true;
        const batch = this.outbound.splice(0, 20);
        try {
            const response = await fetch(`${APP_ROOT}api/draw/rtc`, {
                method: 'POST',
                headers: apiHeaders({ 'Content-Type': 'application/json' }),
                body: JSON.stringify({ outbound: batch })
            });
            if (!response.ok) return;
            const res = await response.json();
            const signals = (res && res.data && Array.isArray(res.data.signals)) ? res.data.signals : [];
            for (const sig of signals) {
                await this.handleSignal(sig);
            }
        } catch (e) {
            if (batch.length > 0) {
                this.outbound.unshift(...batch.slice(0, 10));
            }
        } finally {
            this.signalInFlight = false;
        }
    }

    async handleSignal(sig) {
        if (!sig || !sig.sender_id || !sig.type) return;
        const sid = Number(sig.sender_id);
        let payload = null;
        if (sig.payload) {
            try { payload = JSON.parse(sig.payload); } catch (e) { return; }
        }
        if (!payload) return;

        try {
            if (sig.type === 'offer') {
                const peer = this.ensurePeer(sid, false);
                if (!peer) return;
                await peer.pc.setRemoteDescription(new RTCSessionDescription(payload));
                for (const c of peer.queuedIce) {
                    await peer.pc.addIceCandidate(new RTCIceCandidate(c));
                }
                peer.queuedIce = [];
                const answer = await peer.pc.createAnswer();
                await peer.pc.setLocalDescription(answer);
                this.outbound.push({
                    target_id: sid,
                    type: 'answer',
                    payload: JSON.stringify(peer.pc.localDescription),
                });
                this.pollSignaling();
            } else if (sig.type === 'answer') {
                const peer = this.peers.get(sid);
                if (!peer || peer.pc.signalingState !== 'have-local-offer') return;
                await peer.pc.setRemoteDescription(new RTCSessionDescription(payload));
                for (const c of peer.queuedIce) {
                    await peer.pc.addIceCandidate(new RTCIceCandidate(c));
                }
                peer.queuedIce = [];
            } else if (sig.type === 'ice') {
                const peer = this.peers.get(sid) || this.ensurePeer(sid, false);
                if (!peer) return;
                if (peer.pc.remoteDescription && peer.pc.remoteDescription.type) {
                    await peer.pc.addIceCandidate(new RTCIceCandidate(payload));
                } else {
                    peer.queuedIce.push(payload);
                }
            }
        } catch (e) { }
    }

    destroy() {
        this.stopSignaling();
        for (const pid of Array.from(this.peers.keys())) {
            this.closePeer(pid);
        }
        if (this.channel) {
            try { this.channel.close(); } catch (e) { }
            this.channel = null;
        }
    }
}

window.rtCanvasMesh = new CanvasRealtimeMesh();

function commitStrokeBatchImmediate(s) {
    if (!s) return;

    if (s.color === 'CLEAR') {
        clearGuesserStreamState();
        clearCanvasPixels();
        strokeHistory = [];
        return;
    }

    if (s.color === 'UNDO') {
        clearGuesserStreamState();
        if (strokeHistory.length > 0) {
            let popped;
            do {
                popped = strokeHistory.pop();
            } while (strokeHistory.length > 0 && popped && !popped.is_start);
        }
        replayStrokeHistory();
        return;
    }

    if (typeof s.color === 'string' && s.color.startsWith('FILL:')) {
        clearGuesserStreamState();
        const fillColor = s.color.slice(5);
        const pt = Array.isArray(s.points) && s.points[0] ? s.points[0] : null;
        if (pt) {
            floodFillCanvas(pt.x, pt.y, fillColor);
            strokeHistory.push({ ...s, is_start: true });
        }
        return;
    }

    const shapeInfo = parseShapeColor(s.color);
    if (shapeInfo) {
        finalizeGuesserSpline();
        clearLiveCanvas();
        liveOverlaySpline = null;
        drawShapeOnContext(ctx, canvas, shapeInfo.kind, shapeInfo.color, s.size, s.points);
        strokeHistory.push(s);
        return;
    }

    const pts = Array.isArray(s.points) ? s.points : [];
    if (pts.length === 0) return;

    clearLiveCanvas();
    liveOverlaySpline = null;

    if (s.is_start) {
        finalizeGuesserSpline();
        for (let i = 0; i < pts.length; i++) {
            if (i === 0) drawDot(pts[0].x, pts[0].y, s.color, s.size);
            guesserCommitSpline = advanceSplinePoint(ctx, canvas, guesserCommitSpline, pts[i], s.color, s.size);
        }
    } else {
        const canContinue = Boolean(
            guesserCommitSpline
            && guesserCommitSpline.color === s.color
            && Number(guesserCommitSpline.size) === Number(s.size)
        );
        const startIdx = (canContinue && guesserCommitSpline.prevPt && Math.abs(pts[0].x - guesserCommitSpline.prevPt.x) < 0.002 && Math.abs(pts[0].y - guesserCommitSpline.prevPt.y) < 0.002)
            ? 1
            : 0;
        if (!canContinue) {
            finalizeGuesserSpline();
        }
        for (let i = startIdx; i < pts.length; i++) {
            if (!guesserCommitSpline) drawDot(pts[i].x, pts[i].y, s.color, s.size);
            guesserCommitSpline = advanceSplinePoint(ctx, canvas, guesserCommitSpline, pts[i], s.color, s.size);
        }
    }

    if (guesserCommitTailTimer) clearTimeout(guesserCommitTailTimer);
    guesserCommitTailTimer = setTimeout(() => finalizeGuesserSpline(), 120);

    strokeHistory.push(s);
}

// Start render loop (zero artificial holdback — renders queued ops at display refresh speed)
requestAnimationFrame(renderLoop);

function renderLoop() {
    if (strokeQueue.length > 0) {
        const startTime = performance.now();
        while (strokeQueue.length > 0) {
            if ((performance.now() - startTime) > 12) break;
            const s = strokeQueue.shift();
            commitStrokeBatchImmediate(s);
        }
    }
    requestAnimationFrame(renderLoop);
}

function scheduleDrawPoll(delayMs) {
    if (drawPollTimer) {
        clearTimeout(drawPollTimer);
        drawPollTimer = null;
    }
    const safeDelay = Math.max(40, Number(delayMs) || 110);
    drawPollTimer = setTimeout(() => {
        drawPollTimer = null;
        if (canPoll('draw')) {
            syncDraw(false);
        } else {
            scheduleDrawPoll(250);
        }
    }, safeDelay);
}

async function syncDraw(forceImmediate = false) {
    if (forceImmediate && drawPollTimer) {
        clearTimeout(drawPollTimer);
        drawPollTimer = null;
    }

    if (gameState.myTurn && gameState.status === 'drawing' && hasSyncedCurrentRoundStrokes && strokeHistory.length > 0) {
        return;
    }

    if (!['drawing', 'ended'].includes(gameState.status) || !gameState.roundId) {
        return;
    }

    if (gameState.status === 'ended' && endedDrawSynced && !forceImmediate) {
        return;
    }

    if (isSyncingDraw) {
        if (forceImmediate) pendingSyncDraw = true;
        return;
    }
    isSyncingDraw = true;
    const requestedRoundId = gameState.roundId;
    let receivedCount = 0;

    try {
        const response = await fetch(`${APP_ROOT}api/draw/strokes?last_id=${gameState.lastStrokeId}&round_id=${requestedRoundId}`, {
            headers: apiHeaders()
        });
        if (!response.ok) {
            handleFetchResult(response.status < 500 && response.status !== 429);
            return;
        }
        const res = await response.json();
        handleFetchResult(true);

        if (res.data && res.data.round_id && Number(res.data.round_id) !== Number(gameState.roundId)) {
            return;
        }

        if (res.data && Array.isArray(res.data.strokes)) {
            hasSyncedCurrentRoundStrokes = true;
            const incoming = [...res.data.strokes].sort((a, b) => a.id - b.id);
            receivedCount = incoming.length;
            incoming.forEach(s => {
                if (s.id > gameState.lastStrokeId) gameState.lastStrokeId = s.id;
                if (seenStrokeIds.has(s.id)) return;
                seenStrokeIds.add(s.id);
                const opKey = s.op_id ? String(s.op_id) : '';
                if (opKey && seenOpKeys.has(opKey)) return;
                if (opKey) seenOpKeys.add(opKey);
                strokeQueue.push(s);
            });
            if (incoming.length > 0) updatePersist();
            if (gameState.status === 'ended') {
                finalizeGuesserSpline();
                clearLiveCanvas();
                if (receivedCount === 0) {
                    endedDrawSynced = true;
                }
            }
        }
    } catch (e) {
        handleFetchResult(false);
    } finally {
        isSyncingDraw = false;
        if (pendingSyncDraw) {
            pendingSyncDraw = false;
            syncDraw(true);
        } else if (gameState.status === 'drawing' && !gameState.myTurn) {
            const p2pHealthy = (Date.now() - lastRealtimeStrokeAt) < 2500
                || Boolean(window.rtCanvasMesh && window.rtCanvasMesh.hasOpenPeer());
            scheduleDrawPoll(p2pHealthy ? 420 : (receivedCount > 0 ? 85 : 120));
        } else if (gameState.status === 'ended' && !endedDrawSynced) {
            scheduleDrawPoll(receivedCount > 0 ? 60 : 160);
        }
    }
}

function formatChatClock(rawTime) {
    try {
        const dt = typeof rawTime === 'number' && rawTime > 0
            ? new Date(rawTime)
            : (rawTime ? new Date(String(rawTime).replace(' ', 'T')) : new Date());
        if (Number.isNaN(dt.getTime())) return '';
        return dt.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', hour12: false });
    } catch (e) {
        return '';
    }
}

function getMessageTimestampMs(m) {
    if (m && typeof m.timestamp_ms === 'number' && m.timestamp_ms > 0) return m.timestamp_ms;
    if (m && m.created_at) {
        const parsed = Date.parse(String(m.created_at).replace(' ', 'T'));
        if (!Number.isNaN(parsed)) return parsed;
    }
    return Date.now();
}

function isChatNearBottom(box) {
    if (!box) return true;
    return Math.abs(box.scrollTop) <= 48;
}

function updateChatScrollButton(kind) {
    const btn = document.getElementById(kind === 'mobile' ? 'chat-scroll-btn-mobile' : 'chat-scroll-btn-desktop');
    if (!btn) return;
    const count = chatScrolledUnread[kind] || 0;
    const labelEl = btn.querySelector('span');
    if (labelEl) {
        labelEl.textContent = count > 1 ? `${count > 99 ? '99+' : count} new messages` : 'New messages';
    }
    if (count > 0) {
        btn.classList.remove('hidden');
        btn.classList.add('inline-flex');
    } else {
        btn.classList.add('hidden');
        btn.classList.remove('inline-flex');
    }
}

function scrollChatToBottom(target = 'all') {
    const pairs = target === 'desktop'
        ? [['desktop', 'chat-box']]
        : (target === 'mobile'
            ? [['mobile', 'chat-box-mobile']]
            : [['desktop', 'chat-box'], ['mobile', 'chat-box-mobile']]);

    pairs.forEach(([kind, boxId]) => {
        const box = document.getElementById(boxId);
        if (box) {
            try {
                box.scrollTo({ top: 0, behavior: 'smooth' });
            } catch (e) {
                box.scrollTop = 0;
            }
        }
        chatScrolledUnread[kind] = 0;
        updateChatScrollButton(kind);
    });
}
window.scrollChatToBottom = scrollChatToBottom;

function trimChatBoxOverflow(box, maxNodes = 140) {
    if (!box) return;
    while (box.children.length > maxNodes && box.lastElementChild) {
        box.removeChild(box.lastElementChild);
    }
}

function renderPendingChatBubble(clientOpId, msgText) {
    const boxes = [
        ['desktop', document.getElementById('chat-box')],
        ['mobile', document.getElementById('chat-box-mobile')],
    ];
    boxes.forEach(([kind, box]) => {
        if (!box) return;
        const div = document.createElement('div');
        div.dataset.pendingChat = clientOpId;
        div.className = 'flex flex-col mb-2 max-w-[88%] ml-auto items-end opacity-70 transition-opacity duration-150';
        div.innerHTML = `
            <div class="flex items-center gap-1.5 mb-0.5 px-1">
                <span class="text-[10px] font-black text-ink/55">You</span>
                <span class="font-mono text-[9px] text-ink/45">Sending...</span>
            </div>
            <div class="px-3.5 py-2 rounded-2xl border-2 border-dashed border-ink bg-pop-blue/45 text-ink rounded-tr-none font-bold text-sm leading-snug break-words">
                ${escapeHTML(msgText)}
            </div>
        `;
        box.prepend(div);
        box.scrollTop = 0;
        chatScrolledUnread[kind] = 0;
        updateChatScrollButton(kind);
        trimChatBoxOverflow(box);
    });
}

function removePendingChatBubble(clientOpId) {
    if (!clientOpId) return;
    [document.getElementById('chat-box'), document.getElementById('chat-box-mobile')].forEach(box => {
        if (!box) return;
        Array.from(box.children).forEach(child => {
            if (child.dataset && child.dataset.pendingChat === clientOpId) {
                child.remove();
            }
        });
    });
}

function handleIncomingMessage(m, playEffects = true, allowChatPing = true) {
    if (!m || !m.id) return false;
    if (m.client_id) {
        removePendingChatBubble(String(m.client_id));
    }
    if (processedMsgIds.has(m.id)) return false;
    processedMsgIds.add(m.id);

    if (m.id > gameState.lastMsgId) gameState.lastMsgId = m.id;
    clearTypingIndicator(m.player_id);

    const username = m.username || 'System';

    if (m.type === 'reaction') {
        if (playEffects) showReaction(m.message);
        return false;
    }

    const myId = player.id || player.player_id;
    const isMe = (m.player_id && myId && String(m.player_id) === String(myId))
        || (!m.player_id && m.username && player.username && m.username === player.username);

    let triggeredChatSound = false;
    if (m.type === 'chat' && playEffects && allowChatPing) {
        try {
            if (typeof sfx.isChatSfxActive !== 'function' || sfx.isChatSfxActive()) {
                sfx.play('chat');
                triggeredChatSound = true;
            }
        } catch (e) { }
    }

    if (m.type === 'guess' && playEffects) {
        try {
            sfx.play(isMe ? 'success' : 'achieve');
            if (isMe && GAME_SHOW_CONFETTI && typeof confetti === 'function') {
                confetti({ particleCount: 80, spread: 65, origin: { y: 0.8 }, colors: ['#b9f6ca', '#facc15'] });
            }
        } catch (e) { }
    }

    const msgTs = getMessageTimestampMs(m);
    const clockLabel = formatChatClock(m.timestamp_ms || m.created_at || msgTs);
    const avatarText = m.avatar ? String(m.avatar) : '';

    const createMsg = (box) => {
        const div = document.createElement('div');
        div.className = "chat-msg transition-all duration-200";

        if (m.type === 'guess' || m.is_system) {
            if (m.type === 'guess') {
                const guessLabel = isMe ? 'You guessed the word!' : `${username} guessed the word!`;
                div.className = "flex justify-center my-2 px-1 w-full";
                div.innerHTML = `
                    <div class="bg-pop-green border-2 border-ink px-3.5 py-1.5 rounded-xl shadow-[2px_2px_0px_#1e1e1e] text-xs font-black text-center inline-flex items-center justify-center gap-1.5">
                        ${renderUiIcon('sparkles', 'w-3.5 h-3.5 shrink-0')}
                        <span>${escapeHTML(guessLabel)}</span>
                    </div>
                `;
            } else {
                const isCloseHint = m.message === 'is so close!' && m.player_id;
                const systemText = isCloseHint ? `${username} is so close!` : m.message;
                div.className = "flex justify-center my-1.5 px-1 w-full";
                div.innerHTML = `
                    <div class="${isCloseHint ? 'bg-amber-200' : 'bg-pop-yellow/90'} border-2 border-ink px-3 py-1 rounded-full shadow-[2px_2px_0px_#1e1e1e] text-[11px] font-black text-center">
                        ${escapeHTML(systemText)}
                    </div>
                `;
            }
        } else {
            const topSibling = box ? box.firstElementChild : null;
            const prevAuthor = topSibling && topSibling.dataset ? topSibling.dataset.chatAuthor : '';
            const prevTs = topSibling && topSibling.dataset ? Number(topSibling.dataset.chatTs || 0) : 0;
            const isGrouped = Boolean(
                prevAuthor
                && m.player_id
                && prevAuthor === String(m.player_id)
                && !(topSibling.dataset && topSibling.dataset.pendingChat)
                && Math.abs(msgTs - prevTs) < 45000
            );

            div.dataset.chatAuthor = m.player_id ? String(m.player_id) : '';
            div.dataset.chatTs = String(msgTs);
            div.className = `flex flex-col ${isGrouped ? 'mb-1' : 'mb-2.5'} max-w-[88%] ${isMe ? 'ml-auto items-end' : 'mr-auto items-start'}`;

            const headerHtml = isGrouped ? '' : `
                <div class="flex items-center gap-1.5 mb-0.5 px-1">
                    ${avatarText ? `<span class="text-xs leading-none">${escapeHTML(avatarText)}</span>` : ''}
                    <span class="text-[10px] font-black text-ink/60">${escapeHTML(isMe ? 'You' : username)}</span>
                    ${clockLabel ? `<span class="font-mono text-[9px] text-ink/40">${escapeHTML(clockLabel)}</span>` : ''}
                </div>
            `;

            const bubbleCorners = isGrouped
                ? 'rounded-2xl'
                : (isMe ? 'rounded-2xl rounded-tr-none' : 'rounded-2xl rounded-tl-none');

            div.innerHTML = `
                ${headerHtml}
                <div class="px-3.5 py-2 ${bubbleCorners} border-2 border-ink shadow-[2px_2px_0px_#1e1e1e] font-bold text-sm leading-snug break-words
                    ${isMe ? 'bg-pop-blue/65 text-ink' : 'bg-white text-ink'}">
                    ${escapeHTML(m.message)}
                </div>
            `;
        }
        return div;
    };

    // Add to standard chat boxes while preserving scroll position when browsing history
    [
        ['desktop', document.getElementById('chat-box')],
        ['mobile', document.getElementById('chat-box-mobile')],
    ].forEach(([kind, box]) => {
        if (!box) return;
        const nearBottom = isChatNearBottom(box);
        box.prepend(createMsg(box));
        trimChatBoxOverflow(box);
        if (isMe || nearBottom) {
            box.scrollTop = 0;
            chatScrolledUnread[kind] = 0;
        } else {
            chatScrolledUnread[kind] = (chatScrolledUnread[kind] || 0) + 1;
        }
        updateChatScrollButton(kind);
    });

    // Unread indicator + Mobile floating chat over canvas
    if (playEffects && window.innerWidth < MOBILE_BREAKPOINT && currentTab !== 'chat') {
        unreadChatCount++;
        const badge = getEl('chat-unread-badge');
        if (badge) {
            badge.textContent = unreadChatCount > 9 ? '9+' : String(unreadChatCount);
            badge.classList.remove('hidden');
        }
        showToast(m);
    }

    return triggeredChatSound;
}

async function syncChat() {
    if (isSyncingChat) {
        pendingSyncChat = true;
        return initialChatPromise || undefined;
    }
    isSyncingChat = true;
    const req = (async () => {
        try {
            const res = await (await fetch(`${APP_ROOT}api/chat/messages?last_id=${gameState.lastMsgId}`, {
                headers: apiHeaders()
            })).json();
            handleFetchResult(true);
            updateChatLiveBadge(true);
            if (res.data && res.data.messages) {
                const playEffects = hasLoadedInitialChat;
                let playedChatPingInBatch = false;
                res.data.messages.forEach(m => {
                    const didPing = handleIncomingMessage(m, playEffects, !playedChatPingInBatch);
                    if (didPing) playedChatPingInBatch = true;
                });
                hasLoadedInitialChat = true;
                updatePersist();
            }
        } catch (e) {
            handleFetchResult(false);
            updateChatLiveBadge(false);
        } finally {
            isSyncingChat = false;
            if (pendingSyncChat) {
                pendingSyncChat = false;
                setTimeout(() => syncChat(), 80);
            }
        }
    })();
    if (!initialChatPromise) {
        initialChatPromise = req;
    }
    return req;
}

function syncChatSfxButtonsUI() {
    const mode = (typeof sfx.getChatSfxMode === 'function') ? sfx.getChatSfxMode() : 'enabled';
    const active = (typeof sfx.isChatSfxActive === 'function') ? sfx.isChatSfxActive() : true;
    const btns = [getEl('chat-sfx-btn-desktop'), getEl('chat-sfx-btn-mobile')];

    btns.forEach(btn => {
        if (!btn) return;
        if (mode === 'hidden') {
            btn.classList.add('hidden');
            btn.classList.remove('inline-flex');
            btn.disabled = true;
            return;
        }

        btn.classList.remove('hidden');
        btn.classList.add('inline-flex');

        if (mode === 'disabled') {
            btn.disabled = true;
            btn.innerHTML = renderUiIcon('bell-off', btn.id === 'chat-sfx-btn-desktop' ? 'w-3.5 h-3.5 shrink-0' : 'w-4 h-4 shrink-0');
            btn.title = 'Chat sounds disabled by admin';
            btn.classList.add('opacity-50', 'cursor-not-allowed');
        } else {
            btn.disabled = false;
            btn.innerHTML = renderUiIcon(active ? 'bell' : 'bell-off', btn.id === 'chat-sfx-btn-desktop' ? 'w-3.5 h-3.5 shrink-0' : 'w-4 h-4 shrink-0');
            btn.title = active ? 'Mute chat message sound' : 'Unmute chat message sound';
            btn.classList.remove('opacity-50', 'cursor-not-allowed');
        }
    });
}

function toggleChatSfxUI() {
    if (typeof sfx.getChatSfxMode === 'function' && sfx.getChatSfxMode() !== 'enabled') {
        syncChatSfxButtonsUI();
        return;
    }
    const unmuted = typeof sfx.toggleChatSfx === 'function' ? sfx.toggleChatSfx() : true;
    syncChatSfxButtonsUI();
    if (unmuted) {
        try { sfx.play('chat'); } catch (e) { }
    }
}

// Helper Functions
function showToast(m) {
    const toastContainer = document.getElementById('canvas-toasts');
    if (!toastContainer) return;

    const toast = document.createElement('div');
    const username = m.username || 'System';

    if (m.type === 'guess' || m.type === 'system') {
        toast.className = "backdrop-blur border-2 border-ink px-4 py-2 rounded-xl shadow-[4px_4px_0px_rgba(0,0,0,1)] text-xs font-black transition-all transform translate-y-2 opacity-0";
        if (m.type === 'guess') {
            toast.classList.add('bg-pop-green', 'text-black', 'inline-flex', 'items-center', 'gap-1.5');
            toast.innerHTML = `${renderUiIcon('sparkles', 'w-3.5 h-3.5 shrink-0')}<span>${escapeHTML(username)} guessed correctly!</span>`;
        } else {
            toast.classList.add('bg-pop-yellow', 'text-black');
            toast.innerHTML = `${escapeHTML(username)} ${escapeHTML(m.message)}`;
        }
    }
    else {
        toast.className = "bg-white/95 backdrop-blur border-2 border-ink px-3 py-1.5 rounded-lg shadow-[2px_2px_0px_#000] text-xs flex gap-1 transition-all transform translate-y-2 opacity-0";
        toast.innerHTML = `<span class="font-black text-ink uppercase tracking-wide shrink-0">${escapeHTML(username)}:</span> <span class="text-gray-800 truncate">${escapeHTML(m.message)}</span>`;
    }

    toastContainer.appendChild(toast);

    // Animate In
    requestAnimationFrame(() => {
        toast.classList.remove('translate-y-2', 'opacity-0');
    });

    // Remove after 4s
    setTimeout(() => {
        toast.classList.add('opacity-0', '-translate-x-4');
        setTimeout(() => toast.remove(), 300);
    }, 4000);

    // Limit to 3 toasts on canvas
    while (toastContainer.children.length > 3) {
        toastContainer.removeChild(toastContainer.firstChild);
    }
}



function switchTab(tab) {
    if (window.innerWidth >= MOBILE_BREAKPOINT) return;
    currentTab = tab;

    const tabs = {
        rank: document.getElementById('tab-rank'),
        draw: document.getElementById('tab-draw'),
        chat: document.getElementById('tab-chat')
    };

    const mobilePanel = document.getElementById('mobile-panel');
    const views = {
        rank: document.getElementById('view-rank'),
        chat: document.getElementById('view-chat-mobile')
    };

    Object.keys(tabs).forEach(k => {
        const t = tabs[k];
        if (!t) return;
        const isActive = k === tab;
        t.classList.toggle('active', isActive);
        t.classList.toggle('border-ink', isActive);
        t.classList.toggle('border-ink/20', !isActive);
    });

    if (tab === 'draw') {
        if (mobilePanel) mobilePanel.classList.add('mobile-panel-collapsed');
    } else {
        if (mobilePanel) mobilePanel.classList.remove('mobile-panel-collapsed');

        Object.keys(views).forEach(k => {
            const v = views[k];
            if (!v) return;
            if (k === tab) {
                v.classList.remove('hidden');
                v.classList.add('flex');
            } else {
                v.classList.add('hidden');
                v.classList.remove('flex');
            }
        });

        if (tab === 'chat') {
            unreadChatCount = 0;
            const badge = getEl('chat-unread-badge');
            if (badge) badge.classList.add('hidden');
            setTimeout(() => {
                const box = document.getElementById('chat-box-mobile');
                if (box) box.scrollTop = 0;
            }, 60);
        }
    }

    try { sfx.play('pop'); } catch (e) { }
    setTimeout(resizeCanvas, 240);
}

window.switchTab = switchTab;

async function sendChat(e) {
    return submitChatFromInput(e, 'chat-input');
}

async function sendChatMobile(e) {
    return submitChatFromInput(e, 'chat-input-mobile');
}

function updateChatCharCounter(kind, len) {
    const countEl = document.getElementById(kind === 'mobile' ? 'chat-char-count-mobile' : 'chat-char-count-desktop');
    if (countEl) {
        countEl.textContent = `${len}/255`;
        countEl.classList.toggle('hidden', len < 180);
        countEl.classList.toggle('text-pop-red', len >= 240);
    }
    if (kind === 'mobile') {
        const mobileMeta = document.getElementById('chat-meta-mobile');
        const typingEl = document.getElementById('chat-typing-mobile');
        if (mobileMeta) {
            const hasTyping = Boolean(typingEl && typingEl.textContent.trim().length > 0);
            mobileMeta.classList.toggle('hidden', !hasTyping && len < 180);
        }
    }
}

const voiceGuessState = {
    enabled: !window.GAME_CONFIG || window.GAME_CONFIG.voiceGuessEnabled !== false,
    autoSubmit: !window.GAME_CONFIG || window.GAME_CONFIG.voiceGuessAutoSubmit !== false,
    lang: (window.GAME_CONFIG && window.GAME_CONFIG.voiceGuessLang) ? String(window.GAME_CONFIG.voiceGuessLang) : 'en-US',
    listening: false,
    activeKind: 'desktop',
    recognition: null,
    abortedByUser: false,
    finalTranscript: '',
};

function getSpeechRecognitionCtor() {
    return window.SpeechRecognition || window.webkitSpeechRecognition || null;
}

function isSpeechGuessSupported() {
    return Boolean(getSpeechRecognitionCtor());
}

function syncVoiceGuessConfig(features) {
    if (!features || typeof features !== 'object') return;
    if (typeof features.voice_guess_enabled === 'boolean') {
        voiceGuessState.enabled = features.voice_guess_enabled;
    }
    if (typeof features.voice_guess_auto_submit === 'boolean') {
        voiceGuessState.autoSubmit = features.voice_guess_auto_submit;
    }
    if (typeof features.voice_guess_lang === 'string' && features.voice_guess_lang.trim() !== '') {
        voiceGuessState.lang = features.voice_guess_lang.trim();
    }
    if (!voiceGuessState.enabled && voiceGuessState.listening) {
        stopVoiceGuess(true);
    }
    syncVoiceGuessUI();
}

function syncVoiceGuessUI() {
    const supported = isSpeechGuessSupported() && voiceGuessState.enabled;
    const locked = Boolean(gameState.isDrawer && (gameState.status === 'drawing' || gameState.status === 'countdown'));

    [
        ['desktop', 'voice-guess-btn-desktop', 'chat-input'],
        ['mobile', 'voice-guess-btn-mobile', 'chat-input-mobile'],
    ].forEach(([kind, btnId, inputId]) => {
        const btn = document.getElementById(btnId);
        const input = document.getElementById(inputId);
        const isListeningHere = voiceGuessState.listening && voiceGuessState.activeKind === kind;

        if (btn) {
            btn.classList.toggle('hidden', !supported);
            btn.classList.toggle('inline-flex', supported);
            btn.disabled = locked;
            btn.setAttribute('aria-pressed', isListeningHere ? 'true' : 'false');
            btn.classList.toggle('opacity-45', locked);
            btn.classList.toggle('cursor-not-allowed', locked);
            btn.classList.toggle('bg-pop-red', isListeningHere);
            btn.classList.toggle('text-white', isListeningHere);
            btn.classList.toggle('animate-pulse', isListeningHere);
            btn.classList.toggle('bg-white', !isListeningHere);
            btn.classList.toggle('text-ink', !isListeningHere);
            btn.title = locked
                ? 'Voice guess disabled while you draw'
                : (isListeningHere ? 'Listening... tap to stop' : (voiceGuessState.autoSubmit ? 'Speak your guess (auto-sends)' : 'Speak to fill guess'));
        }

        if (input && !locked) {
            input.placeholder = isListeningHere ? 'Listening... speak your guess' : 'Type or speak guess...';
        }
    });

    if (typeof renderTypingIndicators === 'function') {
        renderTypingIndicators();
    }
}

function normalizeSpokenGuess(rawText) {
    let text = String(rawText || '').replace(/\s+/g, ' ').trim();
    if (!text) return '';

    text = text.replace(/[.,!?;:"'…]+$/g, '').trim();
    const withoutPrefix = text.replace(
        /^(?:i think it's|i think it is|it might be|could it be|is it an|is it a|is it|it's an|it's a|it is an|it is a|it's|maybe|probably|my guess is|guess)\s+/i,
        ''
    ).trim();

    if (withoutPrefix.length > 0) {
        text = withoutPrefix.replace(/[.,!?;:"'…]+$/g, '').trim();
    }

    return text.slice(0, 255);
}

function pickBestSpokenAlternative(resultItem) {
    if (!resultItem || resultItem.length === 0) return '';
    const candidates = [];
    for (let i = 0; i < resultItem.length; i++) {
        const cleaned = normalizeSpokenGuess(resultItem[i] && resultItem[i].transcript);
        if (cleaned) candidates.push(cleaned);
    }
    if (candidates.length === 0) return '';

    const targetLen = Number(gameState.currentWordLen || 0);
    if (gameState.status === 'drawing' && targetLen > 0) {
        const exactLenMatch = candidates.find(c => c.replace(/\s+/g, '').length === targetLen);
        if (exactLenMatch) return exactLenMatch;
    }

    return candidates[0];
}

function stopVoiceGuess(abortSilently = false) {
    voiceGuessState.abortedByUser = Boolean(abortSilently);
    if (voiceGuessState.recognition) {
        try {
            if (abortSilently && typeof voiceGuessState.recognition.abort === 'function') {
                voiceGuessState.recognition.abort();
            } else {
                voiceGuessState.recognition.stop();
            }
        } catch (e) { }
    }
    if (abortSilently) {
        voiceGuessState.listening = false;
        voiceGuessState.recognition = null;
        if (window.voiceChat && typeof window.voiceChat.setDictationPrivacyMute === 'function') {
            window.voiceChat.setDictationPrivacyMute(false);
        }
        syncVoiceGuessUI();
    }
}

function toggleVoiceGuess(kind = 'desktop') {
    if (!voiceGuessState.enabled) {
        showToast({ type: 'system', username: 'Voice Guess', message: 'Voice guessing is disabled by administrator.' });
        return;
    }
    if (!isSpeechGuessSupported()) {
        showToast({ type: 'system', username: 'Voice Guess', message: 'Speech recognition is not supported in this browser.' });
        return;
    }
    if (gameState.isDrawer && (gameState.status === 'drawing' || gameState.status === 'countdown')) {
        showToast({ type: 'system', username: 'Voice Guess', message: 'You cannot speak guesses while drawing!' });
        return;
    }
    if (!window.isSecureContext) {
        showToast({ type: 'system', username: 'Voice Guess', message: 'Voice recognition requires HTTPS or localhost.' });
        return;
    }

    if (voiceGuessState.listening) {
        const sameTarget = voiceGuessState.activeKind === kind;
        stopVoiceGuess(false);
        if (sameTarget) return;
    }

    const Ctor = getSpeechRecognitionCtor();
    const inputId = kind === 'mobile' ? 'chat-input-mobile' : 'chat-input';
    const input = document.getElementById(inputId);
    if (!Ctor || !input) return;

    const recognition = new Ctor();
    recognition.continuous = false;
    recognition.interimResults = true;
    recognition.maxAlternatives = 3;
    if (voiceGuessState.lang && voiceGuessState.lang !== 'auto') {
        recognition.lang = voiceGuessState.lang;
    } else if (navigator.language) {
        recognition.lang = navigator.language;
    }

    voiceGuessState.activeKind = kind;
    voiceGuessState.recognition = recognition;
    voiceGuessState.abortedByUser = false;
    voiceGuessState.finalTranscript = '';

    let submittedFromSession = false;

    recognition.onstart = () => {
        voiceGuessState.listening = true;
        if (window.voiceChat && typeof window.voiceChat.setDictationPrivacyMute === 'function') {
            window.voiceChat.setDictationPrivacyMute(true);
        }
        syncVoiceGuessUI();
    };

    recognition.onresult = (event) => {
        let interim = '';
        let committed = '';

        for (let i = event.resultIndex; i < event.results.length; i++) {
            const resItem = event.results[i];
            if (resItem.isFinal) {
                committed = pickBestSpokenAlternative(resItem);
            } else {
                const rawInterim = normalizeSpokenGuess(resItem[0] && resItem[0].transcript);
                if (rawInterim) interim = rawInterim;
            }
        }

        const preview = committed || interim;
        if (preview) {
            input.value = preview;
            updateChatCharCounter(kind, preview.length);
        }

        if (committed) {
            voiceGuessState.finalTranscript = committed;
            try { recognition.stop(); } catch (e) { }
        }
    };

    recognition.onerror = (event) => {
        const errCode = event && event.error ? String(event.error) : '';
        if (errCode === 'aborted' && voiceGuessState.abortedByUser) {
            return;
        }
        const errMap = {
            'no-speech': 'Did not hear anything — try speaking closer to the mic.',
            'audio-capture': 'No microphone detected on this device.',
            'not-allowed': 'Microphone permission denied — allow mic access to use voice guess.',
            'service-not-allowed': 'Speech service blocked — requires HTTPS or localhost in Chrome/Edge.',
            'network': 'Speech recognition network error — try again.',
        };
        if (errMap[errCode]) {
            showToast({ type: 'system', username: 'Voice Guess', message: errMap[errCode] });
        }
    };

    recognition.onend = () => {
        const finalText = (voiceGuessState.finalTranscript || '').trim();
        const shouldAutoSubmit = Boolean(
            !voiceGuessState.abortedByUser
            && finalText.length > 0
            && voiceGuessState.autoSubmit
            && !(gameState.isDrawer && (gameState.status === 'drawing' || gameState.status === 'countdown'))
        );

        voiceGuessState.listening = false;
        voiceGuessState.recognition = null;
        if (window.voiceChat && typeof window.voiceChat.setDictationPrivacyMute === 'function') {
            window.voiceChat.setDictationPrivacyMute(false);
        }
        syncVoiceGuessUI();

        if (!voiceGuessState.abortedByUser && finalText.length > 0 && !submittedFromSession) {
            submittedFromSession = true;
            if (shouldAutoSubmit) {
                input.value = '';
                updateChatCharCounter(kind, 0);
                broadcastTypingState(false);
                submitChat(finalText, input);
            } else {
                input.value = finalText;
                updateChatCharCounter(kind, finalText.length);
                try { input.focus(); } catch (e) { }
            }
        }
    };

    try {
        recognition.start();
    } catch (e) {
        voiceGuessState.listening = false;
        voiceGuessState.recognition = null;
        if (window.voiceChat && typeof window.voiceChat.setDictationPrivacyMute === 'function') {
            window.voiceChat.setDictationPrivacyMute(false);
        }
        syncVoiceGuessUI();
        showToast({ type: 'system', username: 'Voice Guess', message: 'Could not start microphone dictation.' });
    }
}

window.toggleVoiceGuess = toggleVoiceGuess;

function initChatExperienceHooks() {
    [
        ['desktop', 'chat-input', 'chat-box'],
        ['mobile', 'chat-input-mobile', 'chat-box-mobile'],
    ].forEach(([kind, inputId, boxId]) => {
        const input = document.getElementById(inputId);
        if (input && !input.dataset.chatBound) {
            input.dataset.chatBound = '1';
            input.addEventListener('input', () => {
                const len = input.value.length;
                updateChatCharCounter(kind, len);
                broadcastTypingState(len > 0 && input.value.trim().length > 0);
            });
            input.addEventListener('blur', () => {
                broadcastTypingState(false);
            });
        }

        const box = document.getElementById(boxId);
        if (box && !box.dataset.chatScrollBound) {
            box.dataset.chatScrollBound = '1';
            box.addEventListener('scroll', () => {
                if (isChatNearBottom(box) && chatScrolledUnread[kind] > 0) {
                    chatScrolledUnread[kind] = 0;
                    updateChatScrollButton(kind);
                }
            }, { passive: true });
        }
    });
    updateChatLiveBadge(true);
    syncVoiceGuessUI();
}

function scheduleChatPoll(delayMs = 1000) {
    if (chatPollTimer) clearTimeout(chatPollTimer);
    chatPollTimer = setTimeout(async () => {
        if (canPoll('chat')) {
            await syncChat();
        }
        const p2pHealthy = (Date.now() - lastRealtimeChatAt) < 12000
            || Boolean(window.rtCanvasMesh && window.rtCanvasMesh.hasOpenPeer());
        updateChatLiveBadge(true);
        scheduleChatPoll(p2pHealthy ? 2200 : 1000);
    }, delayMs);
}

async function submitChatFromInput(e, inputId) {
    if (e) e.preventDefault();
    if (typeof voiceGuessState !== 'undefined' && voiceGuessState.listening) {
        stopVoiceGuess(true);
    }

    const input = document.getElementById(inputId);
    if (!input) return;

    if (gameState.isDrawer && (gameState.status === 'drawing' || gameState.status === 'countdown')) {
        input.classList.add('ring-2', 'ring-red-500');
        setTimeout(() => input.classList.remove('ring-2', 'ring-red-500'), 500);
        return;
    }

    const msg = input.value.trim().slice(0, 255);
    if (!msg) return;
    input.value = '';
    updateChatCharCounter(inputId === 'chat-input-mobile' ? 'mobile' : 'desktop', 0);
    broadcastTypingState(false);

    await submitChat(msg, input);
}

async function submitChat(msg, sourceInput = null) {
    if (!hasLoadedInitialChat && initialChatPromise) {
        try { await initialChatPromise; } catch (e) { }
    }
    hasLoadedInitialChat = true;

    const myId = Number(player.id || player.player_id || 0);
    const clientOpId = `c_${myId || 'p'}_${Date.now().toString(36)}_${++chatClientSeq}`;
    renderPendingChatBubble(clientOpId, msg);

    try {
        const response = await fetch(`${APP_ROOT}api/chat/messages`, {
            method: 'POST',
            headers: apiHeaders({ 'Content-Type': 'application/x-www-form-urlencoded' }),
            body: new URLSearchParams({ message: msg, client_id: clientOpId })
        });
        const res = await response.json().catch(() => null);
        removePendingChatBubble(clientOpId);

        if (response.ok && res && res.success) {
            handleFetchResult(true);
            updateChatLiveBadge(true);
            const serverMessages = (res.data && Array.isArray(res.data.messages))
                ? res.data.messages
                : (Array.isArray(res.messages) ? res.messages : null);

            if (serverMessages) {
                if (serverMessages.length > 0) {
                    const rc = String((window.rtCanvasMesh && window.rtCanvasMesh.roomCode) || player.room_code || '').trim().toUpperCase();
                    if (window.rtCanvasMesh) {
                        lastRealtimeChatAt = Date.now();
                        window.rtCanvasMesh.broadcast({
                            t: 'chat',
                            rc,
                            messages: serverMessages,
                        });
                    }
                    let playedPing = false;
                    let hasGuess = false;
                    serverMessages.forEach(item => {
                        if (!item) return;
                        if (item.type === 'guess') hasGuess = true;
                        if (handleIncomingMessage(item, true, !playedPing)) {
                            playedPing = true;
                        }
                    });
                    updatePersist();
                    if (hasGuess) {
                        setTimeout(() => syncState(), 40);
                    }
                } else {
                    showToast({ type: 'system', username: 'System', message: 'You already guessed this word!' });
                }
            } else {
                syncChat();
            }
        } else {
            if (sourceInput && !sourceInput.value && (response.status >= 500 || response.status === 429)) {
                sourceInput.value = msg;
                updateChatCharCounter(sourceInput.id === 'chat-input-mobile' ? 'mobile' : 'desktop', msg.length);
            }
            if (res && res.error) {
                showToast({ type: 'system', username: 'System', message: res.error });
            }
        }
    } catch (e) {
        removePendingChatBubble(clientOpId);
        if (sourceInput && !sourceInput.value) {
            sourceInput.value = msg;
            updateChatCharCounter(sourceInput.id === 'chat-input-mobile' ? 'mobile' : 'desktop', msg.length);
        }
        handleFetchResult(false);
        updateChatLiveBadge(false);
        showToast({ type: 'system', username: 'System', message: 'Connection hiccup — message restored to input.' });
    }
}

window.sendChat = sendChat;
window.sendChatMobile = sendChatMobile;

async function sendReaction(emoji) {
    if (gameState.myTurn || gameState.status !== 'drawing') return;
    try { sfx.play('pop'); } catch (e) { }
    showReaction(emoji);

    try {
        const response = await fetch(`${APP_ROOT}api/chat/reactions`, {
            method: 'POST',
            headers: apiHeaders({ 'Content-Type': 'application/x-www-form-urlencoded' }),
            body: new URLSearchParams({ emoji: emoji })
        });
        const res = await response.json().catch(() => null);
        const reaction = (res && res.data && res.data.reaction) || (res && res.reaction) || null;
        if (response.ok && reaction) {
            if (reaction.id) {
                processedMsgIds.add(reaction.id);
                if (reaction.id > gameState.lastMsgId) gameState.lastMsgId = reaction.id;
                updatePersist();
            }
            if (window.rtCanvasMesh) {
                const rc = String((window.rtCanvasMesh && window.rtCanvasMesh.roomCode) || player.room_code || '').trim().toUpperCase();
                lastRealtimeChatAt = Date.now();
                window.rtCanvasMesh.broadcast({
                    t: 'reaction',
                    rc,
                    reaction,
                });
            }
        }
    } catch (e) { }
}

function showReaction(emoji) {
    const container = document.getElementById('canvas-container');
    if (!container) return;

    const el = document.createElement('div');
    el.className = "absolute pointer-events-none text-4xl z-40 transition-all duration-1000 ease-out";
    el.style.left = (20 + Math.random() * 60) + "%";
    el.style.bottom = "20%";
    el.innerText = emoji;

    container.appendChild(el);

    // Animate
    requestAnimationFrame(() => {
        el.style.transform = `translate(${(Math.random() - 0.5) * 100}px, -200px) scale(1.5)`;
        el.style.opacity = "0";
    });

    setTimeout(() => el.remove(), 1000);
}

function setColor(c, btnEl = null) {
    try { sfx.play('pop'); } catch (e) { }
    gameState.color = c;
    lastDrawingPaletteColor = c;
    isEraserActive = false;

    document.querySelectorAll('.color-dot').forEach(btn => {
        btn.classList.remove('active', 'ring-4', 'ring-ink', 'scale-110', 'ring-2');
    });

    const target = btnEl || document.querySelector(`.color-dot[data-color="${c.toLowerCase()}"]`);
    if (target) {
        target.classList.add('active');
    }

    if (gameState.tool !== 'fill') {
        gameState.tool = 'pen';
    }
    syncToolButtons();
    updateBrushPreview();
}

function useEraser() {
    isEraserActive = true;
    gameState.color = INITIAL_CANVAS_BG;
    gameState.tool = 'pen';
    document.querySelectorAll('.color-dot').forEach(btn => {
        btn.classList.remove('active', 'ring-4', 'ring-ink', 'scale-110', 'ring-2');
    });
    syncToolButtons();
    updateBrushPreview();
    try { sfx.play('pop'); } catch (e) { }
}

function syncToolButtons() {
    const activeName = isEraserActive ? 'eraser' : gameState.tool;
    document.querySelectorAll('.tool-btn').forEach(btn => {
        const isCurrent = btn.dataset.tool === activeName;
        btn.classList.toggle('active-tool', isCurrent);
    });
}

function setSize(s) {
    gameState.size = s;
    const slider = document.getElementById('brush-size');
    if (slider) slider.value = s;
    const label = document.getElementById('brush-size-value');
    if (label) label.textContent = String(s);
    document.querySelectorAll('[data-brush-preset]').forEach(btn => {
        btn.classList.toggle('active-preset', Number(btn.dataset.brushPreset) === Number(s));
    });
    updateBrushPreview();
}

function scrollPaletteStrip(delta) {
    const track = document.getElementById('palette-scroll-track');
    if (track) {
        track.scrollBy({ left: Number(delta) || 0, behavior: 'smooth' });
    }
    try { sfx.play('pop'); } catch (e) { }
}

function setTool(tool) {
    if (isEraserActive && tool === 'pen') {
        gameState.color = lastDrawingPaletteColor || '#000000';
        const matchBtn = document.querySelector(`.color-dot[data-color="${gameState.color.toLowerCase()}"]`);
        if (matchBtn) matchBtn.classList.add('active');
    }
    isEraserActive = false;
    gameState.tool = tool;
    syncToolButtons();
    updateBrushPreview();
    try { sfx.play('pop'); } catch (e) { }
}

// ---------- Flood Fill (Iterative Scanline) ----------
function hexToRgba(hex) {
    const h = hex.replace('#', '');
    const bigint = parseInt(h.length === 3
        ? h.split('').map(c => c + c).join('')
        : h, 16);
    return [(bigint >> 16) & 255, (bigint >> 8) & 255, bigint & 255, 255];
}

function colorsMatch(data, idx, target, tolerance) {
    return Math.abs(data[idx]     - target[0]) <= tolerance &&
           Math.abs(data[idx + 1] - target[1]) <= tolerance &&
           Math.abs(data[idx + 2] - target[2]) <= tolerance &&
           Math.abs(data[idx + 3] - target[3]) <= tolerance;
}

function floodFillOnContext(targetCtx, targetCanvas, startNX, startNY, fillColor) {
    if (!targetCtx || !targetCanvas) return;
    const w = Math.floor(targetCanvas.width);
    const h = Math.floor(targetCanvas.height);
    if (w <= 0 || h <= 0) return;

    const sx = Math.max(0, Math.min(w - 1, Math.round(startNX * w)));
    const sy = Math.max(0, Math.min(h - 1, Math.round(startNY * h)));

    const imageData = targetCtx.getImageData(0, 0, w, h);
    const data = imageData.data;

    const startIdx = (sy * w + sx) * 4;
    const targetColor = [
        data[startIdx],
        data[startIdx + 1],
        data[startIdx + 2],
        data[startIdx + 3]
    ];
    const fill = hexToRgba(fillColor);

    if (fill[0] === targetColor[0] && fill[1] === targetColor[1] &&
        fill[2] === targetColor[2] && fill[3] === targetColor[3]) return;

    const TOLERANCE = 20;
    const visited = new Uint8Array(w * h);
    const stack = [sx, sy];

    while (stack.length > 0) {
        const cy = stack.pop();
        const cx = stack.pop();
        const rowOffset = cy * w;
        if (visited[rowOffset + cx]) continue;
        if (!colorsMatch(data, (rowOffset + cx) * 4, targetColor, TOLERANCE)) continue;

        let xLeft = cx;
        while (
            xLeft > 0
            && !visited[rowOffset + xLeft - 1]
            && colorsMatch(data, (rowOffset + xLeft - 1) * 4, targetColor, TOLERANCE)
        ) {
            xLeft--;
        }

        let xRight = cx;
        while (
            xRight + 1 < w
            && !visited[rowOffset + xRight + 1]
            && colorsMatch(data, (rowOffset + xRight + 1) * 4, targetColor, TOLERANCE)
        ) {
            xRight++;
        }

        let spanAbove = false;
        let spanBelow = false;
        for (let x = xLeft; x <= xRight; x++) {
            const pPos = rowOffset + x;
            visited[pPos] = 1;
            const pIdx = pPos * 4;
            data[pIdx] = fill[0];
            data[pIdx + 1] = fill[1];
            data[pIdx + 2] = fill[2];
            data[pIdx + 3] = fill[3];

            if (cy > 0) {
                const upPos = pPos - w;
                const upMatch = !visited[upPos] && colorsMatch(data, upPos * 4, targetColor, TOLERANCE);
                if (!spanAbove && upMatch) {
                    stack.push(x, cy - 1);
                    spanAbove = true;
                } else if (spanAbove && !upMatch) {
                    spanAbove = false;
                }
            }

            if (cy + 1 < h) {
                const downPos = pPos + w;
                const downMatch = !visited[downPos] && colorsMatch(data, downPos * 4, targetColor, TOLERANCE);
                if (!spanBelow && downMatch) {
                    stack.push(x, cy + 1);
                    spanBelow = true;
                } else if (spanBelow && !downMatch) {
                    spanBelow = false;
                }
            }
        }
    }

    targetCtx.putImageData(imageData, 0, 0);
}

function floodFillCanvas(startNX, startNY, fillColor) {
    floodFillOnContext(ctx, canvas, startNX, startNY, fillColor);
}

function fillAction(nx, ny) {
    if (!gameState.myTurn || gameState.status !== 'drawing') return;
    try { sfx.play('pop'); } catch(e) {}

    flushPenBuffer(true);
    const safeX = Math.max(0, Math.min(1, Number.isFinite(nx) ? nx : 0.5));
    const safeY = Math.max(0, Math.min(1, Number.isFinite(ny) ? ny : 0.5));

    floodFillCanvas(safeX, safeY, gameState.color);
    strokeHistory.push({
        color: 'FILL:' + gameState.color,
        size: 0,
        points: [{ x: safeX, y: safeY }],
        is_start: true
    });

    enqueueDrawOp('api/draw/fill', {
        color: gameState.color,
        x: safeX,
        y: safeY
    }, gameState.roundId);
}
// ---------- End Flood Fill ----------

function updateBrushPreview() {
    const preview = document.getElementById('brush-preview');
    if (preview) {
        preview.style.backgroundColor = gameState.color;
        const dotSize = Math.min(20, Math.max(6, Math.round(Number(gameState.size) * 0.55)));
        preview.style.width = dotSize + 'px';
        preview.style.height = dotSize + 'px';
    }
    const label = document.getElementById('brush-size-value');
    if (label) label.textContent = String(gameState.size);

    // Dynamic Canvas Cursor
    if (canvas) {
        if (!gameState.myTurn) {
            canvas.style.cursor = 'default';
        } else if (gameState.tool === 'fill') {
            canvas.style.cursor = 'cell';
        } else if (SHAPE_TOOL_PREFIX[gameState.tool]) {
            canvas.style.cursor = 'crosshair';
        } else {
            // Create a colored dot cursor
            // We use a slightly larger cursor than the actual brush for visibility, 
            // but capped at a reasonable size (browsers have limits for custom cursors)
            const size = Math.min(32, Math.max(12, parseInt(gameState.size) + 4));
            const half = size / 2;
            const isLight = String(gameState.color || '').toLowerCase() === '#ffffff';
            const strokeColor = isLight ? '#1e1e1e' : 'white';
            const outerOpacity = isLight ? '0.85' : '0.3';
            const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${size}" height="${size}" viewBox="0 0 ${size} ${size}"><circle cx="${half}" cy="${half}" r="${half - 1.5}" fill="${gameState.color}" stroke="${strokeColor}" stroke-width="1.5"/><circle cx="${half}" cy="${half}" r="${half - 0.5}" fill="none" stroke="black" stroke-width="0.7" opacity="${outerOpacity}"/></svg>`;
            const cursorUrl = 'data:image/svg+xml;base64,' + btoa(svg);
            canvas.style.cursor = `url(${cursorUrl}) ${half} ${half}, crosshair`;
        }
    }
}
function clearCanvasAction() {
    if (!gameState.myTurn || gameState.status !== 'drawing') return;
    try { sfx.play('pop'); } catch (e) { }
    painting = false;
    activePointerId = null;
    liveSmoothState = null;
    liveRtStreamBuffer = [];
    pointsBuffer = [];
    shapeStartPos = null;
    shapeCurrentPos = null;
    shapeBaseCanvas = null;
    if (penFlushTimer) {
        clearTimeout(penFlushTimer);
        penFlushTimer = null;
    }
    isFirstBatchOfStroke = true;

    clearCanvasPixels();
    strokeHistory = [];

    enqueueDrawOp('api/draw/clear', {}, gameState.roundId);
}

function undoAction() {
    if (!gameState.myTurn || gameState.status !== 'drawing') return;
    try { sfx.play('pop'); } catch (e) { }

    flushPenBuffer(true);

    if (strokeHistory.length > 0) {
        let popped;
        do {
            popped = strokeHistory.pop();
        } while (strokeHistory.length > 0 && popped && !popped.is_start);
    }

    replayStrokeHistory();

    enqueueDrawOp('api/draw/undo', {}, gameState.roundId);
}

async function leaveRoom() {
    const confirmed = await dgConfirm('Leave this game room and return to the lobby?', {
        title: 'Leave Match',
        confirmText: 'Leave Room',
        cancelText: 'Stay',
        tone: 'danger',
        icon: 'logout',
    });
    if (!confirmed) return;

    await returnToLobby();
}

async function returnToLobby() {
    if (isReturningToLobby) return;
    isReturningToLobby = true;

    clearResultsEffects();
    try {
        if (window.voiceChat && typeof window.voiceChat.leaveVoice === 'function') {
            window.voiceChat.leaveVoice(true, null, true);
        }
        sfx.stopCue('results');
        if (typeof sfx.stopResultsMusic === 'function') sfx.stopResultsMusic();
        sfx.stopBGM();
    } catch (e) { }

    const returnBtn = document.getElementById('results-return-btn');
    const returnLabel = document.getElementById('results-return-label');
    if (returnBtn) returnBtn.disabled = true;
    if (returnLabel) returnLabel.textContent = 'Returning to Lobby...';

    try {
        await fetch(`${APP_ROOT}api/rooms/leave`, {
            method: 'POST',
            headers: apiHeaders({ 'Content-Type': 'application/x-www-form-urlencoded' }),
            body: new URLSearchParams({})
        });
    } catch (e) { console.error("Leave error:", e); }

    sessionStorage.removeItem('dg_player');
    sessionStorage.clear();
    window.location.href = APP_ROOT;
}

let copyBannerTimer = null;
let copyBtnTimer = null;

async function writeTextToClipboard(text) {
    if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
        try {
            await navigator.clipboard.writeText(text);
            return true;
        } catch (e) { }
    }

    const tmp = document.createElement('textarea');
    tmp.value = text;
    tmp.setAttribute('readonly', '');
    tmp.style.position = 'fixed';
    tmp.style.top = '0';
    tmp.style.left = '0';
    tmp.style.width = '1px';
    tmp.style.height = '1px';
    tmp.style.opacity = '0';
    document.body.appendChild(tmp);
    tmp.select();
    tmp.setSelectionRange(0, text.length);
    let copied = false;
    try {
        copied = document.execCommand('copy');
    } catch (e) {
        copied = false;
    }
    tmp.remove();
    return copied;
}

async function copyRoomCode(modeOrEvent = 'link', maybeEvent = null) {
    const evt = (modeOrEvent && typeof modeOrEvent === 'object') ? modeOrEvent : maybeEvent;
    if (evt && typeof evt.stopPropagation === 'function') evt.stopPropagation();

    const mode = modeOrEvent === 'code' ? 'code' : 'link';
    const code = (document.getElementById('room-code-display')?.textContent || player.room_code || '').trim().toUpperCase();
    if (!code) return;

    const payload = mode === 'code' ? code : `${APP_ROOT}?join=${encodeURIComponent(code)}`;

    try {
        const ok = await writeTextToClipboard(payload);
        if (!ok) return;

        const codeBtn = document.getElementById('copy-code-btn');
        const linkBtn = document.getElementById('copy-link-btn');
        const codeIcon = document.getElementById('copy-code-icon');
        const linkIcon = document.getElementById('copy-link-icon');
        const linkLabel = document.getElementById('copy-link-label');

        const copySvg = '<svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>';
        const linkSvg = '<svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"/><path stroke-linecap="round" stroke-linejoin="round" d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/></svg>';
        const checkSvg = '<svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-ink" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>';

        if (copyBtnTimer) clearTimeout(copyBtnTimer);
        if (codeBtn) codeBtn.classList.remove('bg-pop-green');
        if (linkBtn) {
            linkBtn.classList.remove('bg-pop-green');
            linkBtn.classList.add('bg-pop-blue/25');
        }
        if (codeIcon) codeIcon.innerHTML = copySvg;
        if (linkIcon) linkIcon.innerHTML = linkSvg;
        if (linkLabel) linkLabel.textContent = 'Invite';

        if (mode === 'code') {
            if (codeBtn) codeBtn.classList.add('bg-pop-green');
            if (codeIcon) codeIcon.innerHTML = checkSvg;
        } else {
            if (linkBtn) {
                linkBtn.classList.remove('bg-pop-blue/25');
                linkBtn.classList.add('bg-pop-green');
            }
            if (linkIcon) linkIcon.innerHTML = checkSvg;
            if (linkLabel) linkLabel.textContent = 'Copied!';
        }

        copyBtnTimer = setTimeout(() => {
            if (codeBtn) codeBtn.classList.remove('bg-pop-green');
            if (linkBtn) {
                linkBtn.classList.remove('bg-pop-green');
                linkBtn.classList.add('bg-pop-blue/25');
            }
            if (codeIcon) codeIcon.innerHTML = copySvg;
            if (linkIcon) linkIcon.innerHTML = linkSvg;
            if (linkLabel) linkLabel.textContent = 'Invite';
        }, 1800);

        const banner = document.getElementById('copy-feedback-banner');
        const bannerText = document.getElementById('copy-feedback-text');
        if (banner && bannerText) {
            bannerText.textContent = mode === 'code'
                ? `Room code ${code} copied!`
                : `Invite link for ${code} copied!`;
            banner.classList.remove('opacity-0', '-translate-y-3');
            banner.classList.add('opacity-100', 'translate-y-0');

            if (copyBannerTimer) clearTimeout(copyBannerTimer);
            copyBannerTimer = setTimeout(() => {
                banner.classList.remove('opacity-100', 'translate-y-0');
                banner.classList.add('opacity-0', '-translate-y-3');
            }, 2000);
        }

        try { sfx.play('success'); } catch (e) { }
    } catch (err) {
        console.error('Failed to copy: ', err);
    }
}

function exportCanvasAsPng(sourceCanvas, filename) {
    if (!sourceCanvas || sourceCanvas.width <= 0 || sourceCanvas.height <= 0) return;
    const tmp = document.createElement('canvas');
    tmp.width = sourceCanvas.width;
    tmp.height = sourceCanvas.height;
    const tCtx = tmp.getContext('2d');
    if (!tCtx) return;

    tCtx.fillStyle = INITIAL_CANVAS_BG;
    tCtx.fillRect(0, 0, tmp.width, tmp.height);
    tCtx.drawImage(sourceCanvas, 0, 0);

    const link = document.createElement('a');
    link.download = filename;
    link.href = tmp.toDataURL('image/png');
    document.body.appendChild(link);
    link.click();
    link.remove();
}

function sanitizeFilenamePart(value, fallback) {
    const cleaned = String(value || '')
        .trim()
        .replace(/[\\/:*?"<>|]+/g, '')
        .replace(/\s+/g, '-')
        .replace(/-+/g, '-')
        .replace(/^[-.]+|[-.]+$/g, '');
    return cleaned || fallback;
}

function buildDrawingFilename(playerName, drawingName) {
    const safePlayer = sanitizeFilenamePart(playerName, 'player');
    const safeDrawing = sanitizeFilenamePart(drawingName, 'drawing');
    return `${safePlayer}-${safeDrawing}.png`;
}

function downloadCanvasPng() {
    try { sfx.play('success'); } catch (e) { }
    const roundNum = (ui.roundText?.textContent || '1').trim();
    const artistName = gameState.drawerName || player.username || 'player';
    const drawingName = gameState.currentWord || `round-${roundNum}-sketch`;
    exportCanvasAsPng(canvas, buildDrawingFilename(artistName, drawingName));
}

function downloadGallerySketch(roundId) {
    const entry = (lastGalleryPayload || []).find(g => Number(g.round_id) === Number(roundId));
    if (!entry) return;
    try { sfx.play('success'); } catch (e) { }

    const offscreen = document.createElement('canvas');
    offscreen.width = 800;
    offscreen.height = 600;
    replayStrokeListToCanvas(offscreen, entry.strokes || [], true);

    exportCanvasAsPng(offscreen, buildDrawingFilename(entry.drawer_username, entry.word));
}

function renderResultsGallery(gallery) {
    const wrap = document.getElementById('results-gallery-wrap');
    const list = document.getElementById('results-gallery-list');
    const countEl = document.getElementById('results-gallery-count');
    if (!wrap || !list) return;

    const items = Array.isArray(gallery) ? gallery : [];
    if (items.length === 0) {
        list.innerHTML = '';
        wrap.classList.add('hidden');
        return;
    }

    if (countEl) {
        countEl.textContent = `${items.length} sketch${items.length === 1 ? '' : 'es'}`;
    }

    list.innerHTML = items.map(item => `
        <div class="bg-[#fdfbf7] border-2 border-ink rounded-xl p-2 flex flex-col gap-2 shadow-[2px_2px_0px_#1e1e1e]">
            <div class="w-full aspect-[4/3] bg-white border border-ink/40 rounded-lg overflow-hidden">
                <canvas id="gallery-canvas-${Number(item.round_id)}" width="320" height="240" class="w-full h-full block"></canvas>
            </div>
            <div class="flex items-center justify-between gap-1.5 min-w-0">
                <div class="min-w-0">
                    <div class="text-xs font-black text-ink truncate">${escapeHTML(item.word)}</div>
                    <div class="text-[10px] font-bold text-ink/60 truncate">${escapeHTML(item.drawer_avatar || '🎨')} ${escapeHTML(item.drawer_username)} &middot; R${Number(item.round_number)}</div>
                </div>
                <button type="button" onclick="downloadGallerySketch(${Number(item.round_id)})" title="Download PNG" aria-label="Download sketch PNG"
                    class="shrink-0 w-7 h-7 rounded-lg border-2 border-ink bg-white hover:bg-pop-green flex items-center justify-center transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg>
                </button>
            </div>
        </div>
    `).join('');

    wrap.classList.remove('hidden');

    items.forEach(item => {
        const thumbCanvas = document.getElementById(`gallery-canvas-${Number(item.round_id)}`);
        if (thumbCanvas) {
            replayStrokeListToCanvas(thumbCanvas, item.strokes || [], true);
        }
    });
}

async function skipTurnAction() {
    if (!skipTurnEnabled) {
        showToast({ type: 'system', username: 'System', message: 'Skip Turn is currently disabled by administrator.' });
        return;
    }
    const ok = await dgConfirm('Skip the current artist and advance to the next turn?', {
        title: 'Skip Turn (Host)',
        confirmText: 'Skip Turn',
        tone: 'warn',
        icon: 'skip',
    });
    if (!ok) return;

    try { sfx.play('pop'); } catch (e) { }
    try {
        const res = await fetch(`${APP_ROOT}api/game/skip-turn`, {
            method: 'POST',
            headers: apiHeaders({ 'Content-Type': 'application/x-www-form-urlencoded' }),
            body: new URLSearchParams({})
        }).then(r => r.json());
        if (res && !res.success && res.error) {
            showToast({ type: 'system', username: 'System', message: res.error });
        } else {
            syncState();
        }
    } catch (e) { }
}

async function kickPlayerAction(targetId, username) {
    const ok = await dgConfirm(`Kick ${username} out of this room?`, {
        title: 'Kick Player (Host)',
        confirmText: 'Kick Player',
        tone: 'danger',
        icon: 'ban',
    });
    if (!ok) return;

    try { sfx.play('pop'); } catch (e) { }
    try {
        const res = await fetch(`${APP_ROOT}api/game/kick`, {
            method: 'POST',
            headers: apiHeaders({ 'Content-Type': 'application/x-www-form-urlencoded' }),
            body: new URLSearchParams({ player_id: targetId })
        }).then(r => r.json());
        if (res && !res.success && res.error) {
            showToast({ type: 'system', username: 'System', message: res.error });
        } else {
            syncState();
        }
    } catch (e) { }
}

// Desktop Drawer Keyboard Shortcuts
document.addEventListener('keydown', (e) => {
    if (!gameState.myTurn || gameState.status !== 'drawing') return;
    const tag = document.activeElement?.tagName;
    if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || document.activeElement?.isContentEditable) return;

    const key = e.key.toLowerCase();
    if ((e.ctrlKey || e.metaKey) && key === 'z') {
        if (document.querySelector('[onclick="undoAction()"]')) {
            e.preventDefault();
            undoAction();
        }
        return;
    }

    if (e.ctrlKey || e.metaKey || e.altKey) return;

    if (key === 'b') {
        e.preventDefault();
        setTool('pen');
    } else if (key === 'e' && document.querySelector('[data-tool="eraser"]')) {
        e.preventDefault();
        useEraser();
    } else if (key === 'g' && document.querySelector('[data-tool="fill"]')) {
        e.preventDefault();
        setTool('fill');
    } else if (key === 'l' && document.querySelector('[data-tool="line"]')) {
        e.preventDefault();
        setTool('line');
    } else if (key === 'r' && document.querySelector('[data-tool="rect"]')) {
        e.preventDefault();
        setTool('rect');
    } else if (key === 'c' && document.querySelector('[data-tool="circle"]')) {
        e.preventDefault();
        setTool('circle');
    } else if (e.key === '[' || e.key === ']') {
        const slider = document.getElementById('brush-size');
        if (!slider) return;
        e.preventDefault();
        const min = parseInt(slider.min || '1', 10);
        const max = parseInt(slider.max || '40', 10);
        const cur = parseInt(slider.value || gameState.size || '5', 10);
        const next = Math.max(min, Math.min(max, cur + (e.key === ']' ? 2 : -2)));
        setSize(next);
    }
});

window.selectWord = selectWord;
window.startGame = startGame;
window.syncState = syncState;
window.sendReaction = sendReaction;
window.setColor = setColor;
window.useEraser = useEraser;
window.setSize = setSize;
window.scrollPaletteStrip = scrollPaletteStrip;
window.setTool = setTool;
window.fillAction = fillAction;
window.undoAction = undoAction;
window.clearCanvasAction = clearCanvasAction;
window.toggleMusicUI = toggleMusicUI;
window.toggleChatSfxUI = toggleChatSfxUI;
window.leaveRoom = leaveRoom;
window.returnToLobby = returnToLobby;
window.copyRoomCode = copyRoomCode;
window.downloadCanvasPng = downloadCanvasPng;
window.downloadGallerySketch = downloadGallerySketch;
window.skipTurnAction = skipTurnAction;
window.kickPlayerAction = kickPlayerAction;
window.dismissMobileKeyboard = dismissMobileKeyboard;

const stopAllGameAudio = () => {
    try {
        if (typeof stopVoiceGuess === 'function') {
            stopVoiceGuess(true);
        }
        if (window.rtCanvasMesh && typeof window.rtCanvasMesh.destroy === 'function') {
            window.rtCanvasMesh.destroy();
        }
        if (window.voiceChat && typeof window.voiceChat.leaveVoice === 'function') {
            window.voiceChat.leaveVoice(true, null, true);
        }
        if (typeof sfx.stopResultsMusic === 'function') sfx.stopResultsMusic();
        sfx.stopBGM();
    } catch (e) { }
};
window.addEventListener('pagehide', stopAllGameAudio);
window.addEventListener('beforeunload', stopAllGameAudio);

// --- Engine Start ---
updateBrushPreview();
syncChatSfxButtonsUI();
initChatExperienceHooks();
setTimeout(() => syncState(), 100);
setTimeout(() => syncChat(), 120);
setInterval(() => canPoll('state') && syncState(), 1000);
scheduleDrawPoll(140);
scheduleChatPoll(1000);
if (timerInterval) clearInterval(timerInterval);
timerInterval = setInterval(() => updateLocalTimer(), 250);

// End of Game Script
