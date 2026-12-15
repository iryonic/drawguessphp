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

// Throttling Logic
let isTabActive = !document.hidden;
document.addEventListener('visibilitychange', () => {
    isTabActive = !document.hidden;
    if (isTabActive && typeof syncState === 'function') {
        syncState();
        syncDraw();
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
let isSyncingDraw = false;
let pendingSyncDraw = false;
let hasSyncedCurrentRoundStrokes = false;
let lastTouchTimestamp = 0;
let lastPos = { x: 0, y: 0 };
let strokeHistory = [];
let lastSendTime = 0;
let timerInterval = null;
let isFirstBatchOfStroke = true;
let strokeSeq = 0;
let hasLoadedInitialChat = false;
let initialChatPromise = null;

// Geometric Shape & Shortcut Constants
const SHAPE_TOOL_PREFIX = { line: 'LINE', rect: 'RECT', circle: 'CIRC' };
let shapeStartPos = null;
let shapeCurrentPos = null;
let shapeBaseSnapshot = null;
let lastGalleryPayload = [];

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

    effective.forEach(batch => {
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
    if (canvas.width === targetW && canvas.height === targetH) return;

    canvas.width = targetW;
    canvas.height = targetH;
    canvas.style.width = w + 'px';
    canvas.style.height = h + 'px';

    if (ctx) {
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = 'high';
    }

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
    resizeCanvas();
    updateMobileKeyboardState();
});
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
    
    // Bind Drawing Events (guard against touch->mouse synthesis and off-canvas releases)
    canvas.addEventListener('mousedown', (e) => {
        if (Date.now() - lastTouchTimestamp < 600) return;
        startDraw(e);
    });
    canvas.addEventListener('mousemove', (e) => {
        if (Date.now() - lastTouchTimestamp < 600) return;
        draw(e);
    });
    window.addEventListener('mousemove', (e) => {
        if (!painting || e.target === canvas || Date.now() - lastTouchTimestamp < 600) return;
        draw(e);
    });
    canvas.addEventListener('mouseup', () => {
        if (Date.now() - lastTouchTimestamp < 600) return;
        endDraw();
    });
    window.addEventListener('mouseup', () => {
        if (painting) endDraw();
    });
    window.addEventListener('blur', () => {
        if (painting) endDraw();
    });

    canvas.addEventListener('touchstart', (e) => {
        lastTouchTimestamp = Date.now();
        if (document.activeElement && document.activeElement.id === 'chat-input-mobile') {
            document.activeElement.blur();
        }
        if (gameState.myTurn) e.preventDefault();
        const touch = e.touches[0];
        if (touch) startDraw({ clientX: touch.clientX, clientY: touch.clientY });
    }, { passive: false });

    canvas.addEventListener('touchmove', (e) => {
        lastTouchTimestamp = Date.now();
        if (gameState.myTurn) e.preventDefault();
        const touch = e.touches[0];
        if (touch) draw({ clientX: touch.clientX, clientY: touch.clientY });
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

// (Polling and engine start moved to bottom)

// --- Functions --- //
updateBrushPreview();

// --- Core Actions & UI Logic ---

// Initial Mobile View
if (window.innerWidth < MOBILE_BREAKPOINT) {
    setTimeout(() => { if (typeof switchTab === 'function') window.switchTab('chat'); }, 100);
}

function updateLocalTimer() {
    // If not in a state with a timer, clear timer visual
    const statesWithTimer = ['drawing', 'choosing', 'countdown', 'ended', 'game_over'];
    if (!statesWithTimer.includes(gameState.status)) {
        if (ui.timer) ui.timer.innerText = "--";
        if (ui.timerProgress) ui.timerProgress.style.strokeDashoffset = 0;
        return;
    }

    const serverNowMs = Date.now() + serverClockOffsetMs;
    const now = serverNowMs / 1000;
    const deadlineSec = gameState.endTimestampMs > 0 ? (gameState.endTimestampMs / 1000) : gameState.endTime;
    let left = deadlineSec > 0 ? Math.max(0, Math.ceil(deadlineSec - now)) : 0;
    const timings = gameState.timings || {};
    const warnSec = timings.countdown_warning_seconds !== undefined ? Number(timings.countdown_warning_seconds) : 10;

    if (ui.timer) {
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

    if (gameState.status === 'choosing' && gameState.isDrawer && ui.overlaySubtitle) {
        const countdownSpan = ui.overlaySubtitle.querySelector('[data-choosing-countdown]');
        if (countdownSpan) countdownSpan.textContent = left + 's';
    }

    if (gameState.status === 'finished' || gameState.status === 'game_over') {
        updateResultsCountdownUI();
    }

    if (ui.timerProgress) {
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
    const rect = canvas.getBoundingClientRect();
    if (!rect || rect.width <= 0 || rect.height <= 0) {
        return { x: 0.5, y: 0.5 };
    }
    const nx = (evt.clientX - rect.left) / rect.width;
    const ny = (evt.clientY - rect.top) / rect.height;
    return {
        x: Math.max(0, Math.min(1, Number.isFinite(nx) ? nx : 0.5)),
        y: Math.max(0, Math.min(1, Number.isFinite(ny) ? ny : 0.5))
    };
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
        try {
            shapeBaseSnapshot = ctx.getImageData(0, 0, canvas.width, canvas.height);
        } catch (err) {
            shapeBaseSnapshot = null;
        }
        return;
    }

    painting = true;
    lastPos = pos;
    pointsBuffer = [lastPos];
    isFirstBatchOfStroke = true;
    lastSendTime = Date.now();
    drawDot(lastPos.x, lastPos.y, gameState.color, gameState.size);
}

function drawDot(nx, ny, color, size) {
    const dpr = window.devicePixelRatio || 1;
    const w = canvas.width / dpr;
    const h = canvas.height / dpr;
    const x = nx * w;
    const y = ny * h;
    ctx.beginPath();
    ctx.arc(x, y, getScaledWidth(size, w) / 2, 0, Math.PI * 2);
    ctx.fillStyle = color;
    ctx.fill();
}

function drawLine(nx1, ny1, nx2, ny2, color, size) {
    const dpr = window.devicePixelRatio || 1;
    const w = canvas.width / dpr;
    const h = canvas.height / dpr;
    const x1 = nx1 * w;
    const y1 = ny1 * h;
    const x2 = nx2 * w;
    const y2 = ny2 * h;

    ctx.lineWidth = getScaledWidth(size, w);
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    ctx.strokeStyle = color;

    ctx.beginPath();
    ctx.moveTo(x1, y1);
    ctx.lineTo(x2, y2);
    ctx.stroke();
}

function drawShapeOnContext(targetCtx, targetCanvas, kind, color, size, points) {
    if (!targetCtx || !targetCanvas || !Array.isArray(points) || points.length < 2) return;

    const dpr = targetCanvas === canvas ? (window.devicePixelRatio || 1) : 1;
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

function drawStrokeBatchOnContext(targetCtx, targetCanvas, s) {
    if (!targetCtx || !targetCanvas || !s || !s.points || s.points.length === 0) return;

    const shapeInfo = parseShapeColor(s.color);
    if (shapeInfo) {
        drawShapeOnContext(targetCtx, targetCanvas, shapeInfo.kind, shapeInfo.color, s.size, s.points);
        return;
    }

    targetCtx.beginPath();
    targetCtx.lineCap = 'round';
    targetCtx.lineJoin = 'round';
    targetCtx.strokeStyle = s.color;
    targetCtx.fillStyle = s.color;

    const dpr = targetCanvas === canvas ? (window.devicePixelRatio || 1) : 1;
    const w = targetCanvas.width / dpr;
    const h = targetCanvas.height / dpr;
    const scaledSize = getScaledWidth(s.size, w);
    const points = s.points;

    if (points.length === 1) {
        targetCtx.arc(points[0].x * w, points[0].y * h, scaledSize / 2, 0, Math.PI * 2);
        targetCtx.fill();
    } else {
        targetCtx.lineWidth = scaledSize;
        if (points.length > 2) {
            targetCtx.moveTo(points[0].x * w, points[0].y * h);
            for (let i = 1; i < points.length - 2; i++) {
                const xc = (points[i].x + points[i + 1].x) / 2;
                const yc = (points[i].y + points[i + 1].y) / 2;
                targetCtx.quadraticCurveTo(points[i].x * w, points[i].y * h, xc * w, yc * h);
            }
            targetCtx.quadraticCurveTo(
                points[points.length - 2].x * w,
                points[points.length - 2].y * h,
                points[points.length - 1].x * w,
                points[points.length - 1].y * h
            );
        } else {
            targetCtx.moveTo(points[0].x * w, points[0].y * h);
            for (let i = 1; i < points.length; i++) {
                targetCtx.lineTo(points[i].x * w, points[i].y * h);
            }
        }
        targetCtx.stroke();
    }
}

function drawStrokeBatch(s) {
    drawStrokeBatchOnContext(ctx, canvas, s);
}

function draw(e) {
    if (!painting || !gameState.myTurn) return;
    const pos = getNormalizedPos(e);

    if (SHAPE_TOOL_PREFIX[gameState.tool] && shapeStartPos) {
        shapeCurrentPos = pos;
        if (shapeBaseSnapshot) {
            ctx.putImageData(shapeBaseSnapshot, 0, 0);
        } else {
            replayStrokeHistory();
        }
        drawShapeOnContext(ctx, canvas, SHAPE_TOOL_PREFIX[gameState.tool], gameState.color, gameState.size, [shapeStartPos, shapeCurrentPos]);
        return;
    }

    // Advanced Local Smoothing (Live Interpolation)
    const dpr = window.devicePixelRatio || 1;
    const factorW = canvas.width / dpr;
    const factorH = canvas.height / dpr;

    ctx.lineWidth = getScaledWidth(gameState.size, factorW);
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    ctx.strokeStyle = gameState.color;

    // Drawing locally for instant feedback
    ctx.beginPath();
    ctx.moveTo(lastPos.x * factorW, lastPos.y * factorH);
    ctx.lineTo(pos.x * factorW, pos.y * factorH);
    ctx.stroke();

    lastPos = pos;
    pointsBuffer.push(pos);

    // Flush stream promptly over strict FIFO outbox so guessers receive every segment in order
    const now = Date.now();
    if (pointsBuffer.length >= 12 || (now - lastSendTime >= 110)) {
        flushPenBuffer(false);
        lastSendTime = now;
    }
}

function endDraw() {
    if (!painting) return;
    painting = false;

    const shapeKind = SHAPE_TOOL_PREFIX[gameState.tool];
    if (shapeKind && shapeStartPos) {
        const endPt = shapeCurrentPos || shapeStartPos;
        if (shapeBaseSnapshot) {
            ctx.putImageData(shapeBaseSnapshot, 0, 0);
            shapeBaseSnapshot = null;
        }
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

    flushPenBuffer(true);
}

function enqueueDrawOp(endpoint, payload, targetRoundId) {
    if (!targetRoundId || targetRoundId <= 0) return;
    const opId = `${targetRoundId}_${++strokeSeq}_${Math.random().toString(36).slice(2, 8)}`;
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
            syncChatSfxButtonsUI();
        }

        // Round Change / Data Sync
        const incomingRoundId = (data.round && data.round.id) ? parseInt(data.round.id) : 0;
        if (incomingRoundId !== gameState.roundId) {
            painting = false;
            pointsBuffer = [];
            outboundDrawQueue = [];
            isFirstBatchOfStroke = true;
            shapeStartPos = null;
            shapeCurrentPos = null;
            shapeBaseSnapshot = null;
            if (drawRetryTimer) {
                clearTimeout(drawRetryTimer);
                drawRetryTimer = null;
            }
            seenStrokeIds.clear();
            hasSyncedCurrentRoundStrokes = false;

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
        gameState.status = (data.round && data.round.status) ? data.round.status : 'lobby';

        if (oldStatus === 'choosing' && gameState.status !== 'choosing') {
            if (ui.wordSelect) ui.wordSelect.innerHTML = '';
        }

        if (oldStatus === 'drawing' && gameState.status === 'ended') {
            try { sfx.play('ding'); } catch (e) { }
            if (gameState.myTurn) flushPenBuffer(true);
            setTimeout(() => syncDraw(true), 40);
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
            if (isMe) {
                if (ui.overlayTitle) ui.overlayTitle.textContent = "IT'S YOUR TURN!";
                if (ui.overlaySubtitle) {
                    const left = Math.max(0, Math.ceil(gameState.endTime - Date.now() / 1000));
                    ui.overlaySubtitle.innerHTML = `Choose a word <span data-choosing-countdown class="ml-1 inline-block px-2 py-0.5 rounded bg-pop-yellow border border-ink font-mono text-sm font-black text-ink tabular-nums">${left}s</span>`;
                    ui.overlaySubtitle.classList.remove('hidden');
                }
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
                if (ui.overlaySubtitle) {
                    ui.overlaySubtitle.textContent = "Picking a secret word...";
                    ui.overlaySubtitle.classList.remove('hidden');
                }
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
            ctx.clearRect(0, 0, canvas.width, canvas.height); 

        } else if (gameState.status === 'drawing') {
            if (ui.overlay) ui.overlay.classList.add('hidden');
            if (ui.wordDisplay) ui.wordDisplay.textContent = data.round.word || "";
            if (gameState.myTurn) syncDraw(true);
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
    const inputs = [getEl('chat-input'), getEl('chat-input-mobile')];
    const btns = [getEl('chat-send-btn'), getEl('chat-send-btn-mobile')];

    inputs.forEach(el => {
        if (!el) return;
        el.disabled = locked;
        el.placeholder = locked ? "You're drawing — chat disabled" : "Type guess or chat...";
        el.classList.toggle('bg-gray-100', locked);
        el.classList.toggle('text-gray-400', locked);
    });
    btns.forEach(btn => {
        if (!btn) return;
        btn.disabled = locked;
        btn.classList.toggle('opacity-50', locked);
        btn.classList.toggle('cursor-not-allowed', locked);
    });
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
                ? `<button type="button" onclick="kickPlayerAction(${Number(p.id)}, ${JSON.stringify(String(p.username || 'Player'))})" title="Kick player" aria-label="Kick ${escapeHTML(p.username)}" class="shrink-0 w-6 h-6 rounded-md border border-ink/40 bg-red-50 hover:bg-pop-red text-ink font-black text-xs flex items-center justify-center">&times;</button>`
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

// Queue for incoming strokes (smoother rendering)
let strokeQueue = [];

// Start render loop
requestAnimationFrame(renderLoop);

function renderLoop() {
    if (strokeQueue.length > 0) {
        const start = performance.now();
        // Process queue with 10ms frame budget to prevent freeze
        while (strokeQueue.length > 0) {
            if (performance.now() - start > 10) break; // Yield to next frame

            const s = strokeQueue.shift();

            if (s.color === 'CLEAR') {
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                strokeHistory = [];
                continue;
            }

            if (s.color === 'UNDO') {
                if (strokeHistory.length > 0) {
                    let popped;
                    do {
                        popped = strokeHistory.pop();
                    } while (strokeHistory.length > 0 && popped && !popped.is_start);
                }
                replayStrokeHistory();
                continue;
            }

            if (typeof s.color === 'string' && s.color.startsWith('FILL:')) {
                const fillColor = s.color.slice(5);
                const pt = Array.isArray(s.points) && s.points[0] ? s.points[0] : null;
                if (pt) {
                    floodFillCanvas(pt.x, pt.y, fillColor);
                    strokeHistory.push({ ...s, is_start: true });
                }
                continue;
            }

            // Normal Stroke
            drawStrokeBatch(s);
            strokeHistory.push(s);
        }
    }
    requestAnimationFrame(renderLoop);
}

async function syncDraw(forceImmediate = false) {
    if (gameState.myTurn && gameState.status === 'drawing' && hasSyncedCurrentRoundStrokes && strokeHistory.length > 0) return;

    if (!['drawing', 'ended'].includes(gameState.status) || !gameState.roundId) return;

    if (isSyncingDraw) {
        if (forceImmediate) pendingSyncDraw = true;
        return;
    }
    isSyncingDraw = true;
    const requestedRoundId = gameState.roundId;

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
            incoming.forEach(s => {
                if (s.id > gameState.lastStrokeId) gameState.lastStrokeId = s.id;
                if (seenStrokeIds.has(s.id)) return;
                seenStrokeIds.add(s.id);
                strokeQueue.push(s);
            });
            if (incoming.length > 0) updatePersist();
        }
    } catch (e) {
        handleFetchResult(false);
    } finally {
        isSyncingDraw = false;
        if (pendingSyncDraw) {
            pendingSyncDraw = false;
            syncDraw(false);
        }
    }
}

function handleIncomingMessage(m, playEffects = true, allowChatPing = true) {
    if (processedMsgIds.has(m.id)) return false;
    processedMsgIds.add(m.id);

    if (m.id > gameState.lastMsgId) gameState.lastMsgId = m.id;

    const username = m.username || 'System';

    if (m.type === 'reaction') {
        if (playEffects) showReaction(m.message);
        return false;
    }

    let triggeredChatSound = false;
    if (m.type === 'chat' && playEffects && allowChatPing) {
        try {
            if (typeof sfx.isChatSfxActive !== 'function' || sfx.isChatSfxActive()) {
                sfx.play('chat');
                triggeredChatSound = true;
            }
        } catch (e) { }
    }

    const createMsg = () => {
        const div = document.createElement('div');
        div.className = "chat-msg transition-all duration-300";

        if (m.type === 'guess' || m.is_system) {
            if (m.type === 'guess') {
                if (playEffects) {
                    try {
                        const myId = player.id || player.player_id;
                        const isMe = (m.player_id && myId && String(m.player_id) === String(myId))
                            || (!m.player_id && m.username && player.username && m.username === player.username);
                        sfx.play(isMe ? 'success' : 'achieve');
                        if (GAME_SHOW_CONFETTI && typeof confetti === 'function') {
                            confetti({ particleCount: isMe ? 80 : 55, spread: isMe ? 65 : 50, origin: { y: 0.8 }, colors: ['#b9f6ca', '#facc15'] });
                        }
                    } catch (e) { }
                }
                div.className = "flex justify-center my-2 px-1 w-full";
                div.innerHTML = `
                    <div class="bg-pop-green border-2 border-ink px-3.5 py-1.5 rounded-xl shadow-[2px_2px_0px_#1e1e1e] text-xs font-black text-center inline-flex items-center justify-center gap-1.5">
                        ${renderUiIcon('sparkles', 'w-3.5 h-3.5 shrink-0')}
                        <span>${escapeHTML(username)} guessed the word!</span>
                    </div>
                `;
            } else {
                div.className = "flex justify-center my-1.5 px-1 w-full";
                div.innerHTML = `
                    <div class="bg-pop-yellow/90 border-2 border-ink px-3 py-1 rounded-full shadow-[2px_2px_0px_#1e1e1e] text-[11px] font-black text-center">
                        ${escapeHTML(m.message)}
                    </div>
                `;
            }
        } else {
            const myId = player.id || player.player_id;
            const isMe = m.player_id == myId;
            div.className = `flex flex-col mb-2.5 max-w-[88%] ${isMe ? 'ml-auto items-end' : 'mr-auto items-start'}`;
            div.innerHTML = `
                <div class="flex items-center gap-1.5 mb-0.5 px-1">
                    <span class="text-[10px] font-black text-ink/55">${escapeHTML(username)}</span>
                </div>
                <div class="px-3.5 py-2 rounded-2xl border-2 border-ink shadow-[2px_2px_0px_#1e1e1e] font-bold text-sm leading-snug break-words
                    ${isMe ? 'bg-pop-blue/65 text-ink rounded-tr-none' : 'bg-white text-ink rounded-tl-none'}">
                    ${escapeHTML(m.message)}
                </div>
            `;
        }
        return div;
    };

    // Add to standard chat boxes
    const chatBoxDesktop = document.getElementById('chat-box');
    const chatBoxMobile = document.getElementById('chat-box-mobile');
    [chatBoxDesktop, chatBoxMobile].forEach(box => {
        if (box) box.prepend(createMsg());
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
    const req = (async () => {
        try {
            const res = await (await fetch(`${APP_ROOT}api/chat/messages?last_id=${gameState.lastMsgId}`, {
                headers: apiHeaders()
            })).json();
            handleFetchResult(true);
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

async function submitChatFromInput(e, inputId) {
    if (e) e.preventDefault();

    const input = document.getElementById(inputId);
    if (!input) return;

    if (gameState.isDrawer && (gameState.status === 'drawing' || gameState.status === 'countdown')) {
        input.classList.add('ring-2', 'ring-red-500');
        setTimeout(() => input.classList.remove('ring-2', 'ring-red-500'), 500);
        return;
    }

    const msg = input.value.trim();
    if (!msg) return;
    input.value = '';

    await submitChat(msg);
}

async function submitChat(msg) {
    if (!hasLoadedInitialChat && initialChatPromise) {
        try { await initialChatPromise; } catch (e) { }
    }
    hasLoadedInitialChat = true;
    try {
        const response = await fetch(`${APP_ROOT}api/chat/messages`, {
            method: 'POST',
            headers: apiHeaders({ 'Content-Type': 'application/x-www-form-urlencoded' }),
            body: new URLSearchParams({ message: msg })
        });
        const res = await response.json().catch(() => null);
        if (response.ok && res && res.success) {
            syncChat();
        } else if (res && res.error) {
            showToast({ type: 'system', username: 'System', message: res.error });
        }
    } catch (e) {
        handleFetchResult(false);
    }
}

window.sendChat = sendChat;
window.sendChatMobile = sendChatMobile;

async function sendReaction(emoji) {
    if (gameState.myTurn || gameState.status !== 'drawing') return;
    try { sfx.play('pop'); } catch (e) { }
    showReaction(emoji);

    await fetch(`${APP_ROOT}api/chat/reactions`, {
        method: 'POST',
        headers: apiHeaders({ 'Content-Type': 'application/x-www-form-urlencoded' }),
        body: new URLSearchParams({ emoji: emoji })
    });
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
    const stack = [sy * w + sx];
    visited[sy * w + sx] = 1;

    while (stack.length > 0) {
        const idx = stack.pop();
        const cx = idx % w;
        const cy = (idx - cx) / w;
        const pIdx = idx * 4;

        if (!colorsMatch(data, pIdx, targetColor, TOLERANCE)) continue;

        data[pIdx]     = fill[0];
        data[pIdx + 1] = fill[1];
        data[pIdx + 2] = fill[2];
        data[pIdx + 3] = fill[3];

        if (cx + 1 < w && !visited[idx + 1]) { visited[idx + 1] = 1; stack.push(idx + 1); }
        if (cx - 1 >= 0 && !visited[idx - 1]) { visited[idx - 1] = 1; stack.push(idx - 1); }
        if (cy + 1 < h && !visited[idx + w]) { visited[idx + w] = 1; stack.push(idx + w); }
        if (cy - 1 >= 0 && !visited[idx - w]) { visited[idx - w] = 1; stack.push(idx - w); }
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
    pointsBuffer = [];
    shapeStartPos = null;
    shapeCurrentPos = null;
    shapeBaseSnapshot = null;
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

async function copyRoomCode(e) {
    if (e) e.stopPropagation();
    const code = (document.getElementById('room-code-display')?.textContent || '').trim();
    const shareUrl = APP_ROOT + '?join=' + code;

    try {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            await navigator.clipboard.writeText(shareUrl);
        } else {
            const tmp = document.createElement('input');
            tmp.value = shareUrl;
            document.body.appendChild(tmp);
            tmp.select();
            document.execCommand('copy');
            tmp.remove();
        }
        const tooltip = document.getElementById('copy-tooltip');
        if (tooltip) {
            tooltip.classList.remove('opacity-0');
            setTimeout(() => tooltip.classList.add('opacity-0'), 2000);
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
setTimeout(() => syncState(), 100);
setTimeout(() => syncChat(), 120);
setInterval(() => canPoll('state') && syncState(), 1000);
setInterval(() => canPoll('draw') && syncDraw(), 200);
setInterval(() => canPoll('chat') && syncChat(), 1000);
setInterval(() => {
    if (gameState.myTurn && gameState.status === 'drawing' && pointsBuffer.length > 0) {
        flushPenBuffer(false);
    }
}, 180);
if (timerInterval) clearInterval(timerInterval);
timerInterval = setInterval(() => updateLocalTimer(), 1000);

// End of Game Script
