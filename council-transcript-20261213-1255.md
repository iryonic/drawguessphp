# LLM Council Transcript — DrawGuess Laravel 13 Audit

**Timestamp:** 2026-12-13 12:55 IST  
**Workspace:** `c:\xampp\htdocs\drawguessphp`

---

## Original Question

> @council what are the potentials errors aor issues with this app that needs to be fixed right now

---

## Framed Question (Context-Enriched)

> What are the potential errors, bugs, security vulnerabilities, runtime edge cases, or operational issues in this newly converted DrawGuess Laravel 13 application (`C:\xampp\htdocs\drawguessphp`) that need to be fixed right now?
>
> Workspace context:
> - Converted from vanilla PHP to Laravel 13.46.0 (PHP 8.5.5) with MySQL (`drawguess_v3`) locally under XAMPP Apache (`http://localhost/drawguessphp/`) and `php artisan serve`.
> - Key directories/files: `app/Services/` (`GameStateService`, `ChatService`, `DrawService`, `RoomService`), `app/Http/Controllers/`, `app/Http/Middleware/`, `app/Models/`, `database/migrations/`, `routes/web.php`, `routes/api.php`, `public/js/` (`game.js`, `lobby.js`, `sounds.js`, `pwa.js`), `public/sw.js`, `public/index.php`, `resources/views/`, `.htaccess`, `public/.htaccess`, `server/index.js`, `bootstrap/app.php`, `config/`.
> - Real-time gameplay uses HTTP polling (`250ms` draw sync, `1000ms` state/chat sync) and `sessionStorage` player tokens.
> - What's at stake: Real multiplayer breakage, data corruption, security exploits, or deployment failures.

---

## Step 2: Independent Advisor Responses

### 1. The Contrarian

1. **Broken Invite & Lobby Flows**: `APP_ROOT` is already a full URL (`game.blade.php:17`), yet `copyRoomCode()` (`public/js/game.js:1315`) prepends `window.location.origin + APP_ROOT`, breaking invite links (`http://localhosthttp://localhost/...`). In `public/js/lobby.js:93`, `showError()` overwrites `#error-msg`'s `innerText`, destroying `<span id="error-text">` so `openCreateModal()` (`modals/create_room.blade.php:57`) crashes with a `TypeError`.
2. **Canvas Wipe & Corrupt Undo/Fill**: `resizeCanvas()` (`game.js:148-171`) clears the canvas and resets `lastStrokeId = 0` on resize, tab switch, or mobile keyboard open; `syncDraw()` (`game.js:819`) then returns early when `myTurn && strokeHistory.length > 0`, permanently erasing the drawer's canvas. `floodFillCanvas()` (`game.js:1153-1198`) uses an unguarded 4-way DFS on DPR pixels, while `undoAction()`/`renderLoop()` passes `FILL:` entries into `drawStrokeBatch()`, breaking undo.
3. **State Machine & Endgame Traps**: When `GameOver`'s 15s timer expires, `GameStateService::advanceStateMachine()` (`app/Services/GameStateService.php:274-282`) resets scores and starts a new game, while `game.js` never hides `#results-screen` (`z-[110]`), trapping players behind the podium. Drawer deletion sets `rounds.drawer_id = NULL` (`nullOnDelete`), causing `startNextTurn()` (`348-370`) to reset rotation to player #1 and miscount `globalRound`. `selectWord()` (`149-150`) uses `|| Word::whereKey($wordId)->exists()`, letting drawers pick any DB word.
4. **Concurrency & Polling Bottlenecks**: `250ms` draw + `1s` state/chat polling hammers `CACHE_STORE=database` (`throttle:api`) and runs an unlocked global `Player::delete()` on every sync (`GameStateService.php:30-33`), starving single-process `php artisan serve` and risking MySQL deadlocks. `ChatService::handleCorrectGuess()` (`ChatService.php:120-162`) checks `$alreadyGuessed` and `$rank` without `lockForUpdate()`, allowing duplicate score awards.
5. **Security & Operational Holes**: `game.js:824,908` leaks `session_token` in GET query URLs; `ScoreController` (`routes/api.php:17-18`) exposes room players unauthenticated; `RoomService::joinRoom` enforces no `max_players` cap; `DrawController` lacks validation (`color` >20 chars causes MySQL 500s); `UpdateMusicRequest:23` checks only `extensions:mp3`; `AdminSeeder` seeds `admin`/`admin123`; and `public/sw.js:6,52` mutates `CACHE_NAME` on every wake-up and caches `/admin` dashboard fetches.

### 2. The First Principles Thinker

A real-time multiplayer drawing game requires three invariants: an authoritative state clock, an ordered idempotent canvas event log, and hard capability boundaries. This codebase breaks all three at the architectural root:

**1. Poll-Driven State Machine Without Cross-Service Locking**
- `GameStateService::handle()` only advances turns during client `POST /api/game/sync` polls and deletes stale players *outside* its transaction. `ChatService` and `DrawService` never lock `Room` or `Round`: `ChatService::handleCorrectGuess()` races on concurrent guesses (double-awarding scores) and against `advanceStateMachine()` ending rounds.
- `startNextTurn()` computes `$globalRound = floor($doneCount / $playerCount) + 1` using live `$playerCount`, corrupting round numbers when players leave. Because `rounds.drawer_id` uses `nullOnDelete()`, drawer timeout/deletion sets `drawer_id = NULL`, causing `startNextTurn()` to reset rotation back to `$players->first()`.
- When `GameOver` expires (15s), `advanceStateMachine()` silently wipes rounds and restarts Round 1 (`RoomStatus::Playing`), while `public/js/game.js` never hides `#results-screen`. Client timer bars (`choosing=7`, `ended=10`) also diverge from server durations (`15`, `8`).

**2. Dual-State Canvas Desynchronization**
- `game.js` splices `pointsBuffer` before `fetch('/api/draw/strokes')` resolves and omits `seq`, silently dropping or reordering strokes. `fillAction()` skips pushing fills to local `strokeHistory`, so `undoAction()` erases the drawer's fills while guessers keep them in `renderLoop()`.
- `resizeCanvas()` (fired on resize and mobile `switchTab()`) wipes `<canvas>` and resets `lastStrokeId = 0`, then `syncDraw()` aborts for the drawer (`if (gameState.myTurn && strokeHistory.length > 0) return`), permanently blanking the drawer's canvas. `floodFillCanvas()` also pushes 4 neighbors before marking visited, risking OOM/freezes on HiDPI canvases.

**3. Inverted Auth & Validation Boundaries**
- `AppServiceProvider` keys `throttle:api` (`1000/min`) on user-supplied `token` before `$request->ip()`, allowing rate-limit bypass on unauthenticated `/api/rooms`, `/api/rooms/join`, and `/api/feedback`.
- `DrawController::store()` accepts unvalidated `points` and `color` (allowing `'CLEAR'`/`'UNDO'`/`'FILL:'` spoofing), `GameStateService::selectWord()` accepts any `Word` ID outside `word_options`, `/api/rooms/{roomId}/score` lacks `player.auth`, `game.js` leaks session tokens in GET query strings, and `public/sw.js` breaks caching via `new Date().getTime()`.

### 3. The Expansionist

**1. Polling Bottleneck & Database Lock Contention**
Every guesser generates 6 HTTP requests/second (`public/js/game.js`: `250ms` `syncDraw`, `1000ms` `syncState`/`syncChat`), plus `200ms` `sendStrokes` bursts from the drawer. With `CACHE_STORE=database` and `SESSION_DRIVER=database`, each poll boots Laravel and hits MySQL for rate limiting and queries. Worse, `GameStateService::handle()` runs a global delete on unindexed `players.last_active`, acquires `lockForUpdate()` on `rooms` every second per client, and executes `Word::inRandomOrder()` inside that transaction. Beyond small local tests, row-lock serialization and PHP worker exhaustion will stall gameplay. Meanwhile, `server/index.js` (Socket.IO) and `BROADCAST_CONNECTION=log` sit disconnected and drifted (hardcoded `+10` score, missing `round_id`, `cors: "*"`).

**2. Missing Capacity Caps, Guardrails & Request Validation**
`public/js/lobby.js` sends `max_players`, yet the `rooms` migration, `StoreRoomRequest`, and `RoomService::createRoom()` drop it—leaving rooms uncapped against unbounded poll fan-out. `GameStateService::startGame()` lacks a minimum-player check, and `RoundStatus::GameOver` auto-restarts a fresh game after 15s while `game.js`'s `results-screen` stays permanently visible. `DrawController::store()` and `ChatController::store()` lack `FormRequest` validation, array/size limits on `points` (`mediumText`), or action-specific rate limits (`throttle:api` gives `1000/min` shared across polling and writes).

**3. Asset/SW Fragility, Zero Caching & Blind Observability**
`public/sw.js` dynamically computes `CACHE_VERSION` via `new Date().getTime()` and calls `skipWaiting()`/`clients.claim()`, causing `pwa.js`'s `controllerchange` handler to trigger `window.location.reload()` mid-game on any SW update. `game.blade.php` relies on `cdn.tailwindcss.com` and loads `canvas-confetti` twice (`1.6.0` and `1.9.2`), leaving `vite.config.js` unused. `AvatarController` and `SettingController` hit MySQL uncached. Finally, `LOG_STACK=single` without log rotation, silent `RuntimeException` catches, and probabilistic in-request cleanup (`random_int(1, 500)`) instead of active queue/cron workers leave production failures unmonitored.

### 4. The Outsider

**1. Broken Onboarding, Invite Links & Dead Ends**
- Copying a room invite (`public/js/game.js:1315`) builds `window.location.origin + APP_ROOT + '?join=' + code`. Because `game.blade.php:17` sets `APP_ROOT` via `url('/')` (already an absolute `http://...` URL), every copied share link is malformed (`http://localhosthttp://localhost/.../?join=CODE`).
- In `lobby.blade.php:99-101`, `#error-msg` wraps `<span id="error-text">`. Calling `showError()` (`public/js/lobby.js:93`) replaces `#error-msg.innerText`, destroying `#error-text`. After any API error, clicking **Create Room** with a blank nickname throws a `TypeError` in `modals/create_room.blade.php:57`, freezing the button.
- `/feedback` (`resources/views/feedback.blade.php`) is unreachable from any screen and lacks a back-to-lobby link until after submission.

**2. Rulebook vs. Code Lies (`resources/views/how_to_play.blade.php`)**
- Rules promise `+300` first-guess, `+200` subsequent, `+50` speed, and `+50` drawer points. `ChatService::handleCorrectGuess()` actually awards 5–50 points, and `GameStateService` awards drawers `+15` per guesser.
- Rules promise `2–8` players and `1–10` rounds. The Create Room modal only allows `2, 3, 5, 8` rounds and no player-limit picker; `RoomService::joinRoom()` enforces zero player cap (`admin/rooms.blade.php:83` hardcodes `/ 10`); and hosts can start a 1-player game.

**3. Broken Mobile UX & Trapped End-Game State**
- Docs tell mobile users to tap a bottom pull handle to collapse the leaderboard and ignore the Fill Bucket (`🪣`). No pull handle exists, the **Focus** tab (`switchTab('draw')`, `game.js:989-992`) is an empty no-op, and `#floating-word-hud` (`game.blade.php:106`) overlaps `#drawing-tools` on mobile.
- Using Fill Bucket then Undo breaks sync (`game.js:1200`): `fillAction()` skips `strokeHistory`, wiping fills locally and failing replay in `renderLoop()`.
- After 15s on Game Over (`RoundStatus::GameOver`), `GameStateService` auto-restarts a new match, but `game.js` never hides `#results-screen`, trapping players behind the old podium. `overlaySubtitle` also never updates during `choosing` (guessers) or `ended`, showing stale room-code/countdown text instead of the revealed word.

### 5. The Executor

1. **Game Over trap (`GameStateService.php:274`, `public/js/game.js:620-635`)**: Backend restarts Round 1 after 15s of `game_over`, but `game.js` never hides `#results-screen`, trapping players behind the podium. **Fix:** Hide `#results-screen` when `status` becomes `choosing` or `lobby`.
2. **Canvas wipe & Fill/Undo bugs (`public/js/game.js:148-171, 819, 1016, 1153-1223`)**: `resizeCanvas()` (called on mobile `switchTab`) clears the canvas and resets `lastStrokeId = 0`, yet `syncDraw()` returns early when `myTurn && strokeHistory.length > 0`, erasing the drawer's canvas (and duplicating guessers' `strokeHistory`). `fillAction()` never pushes fills to `strokeHistory`, breaking Undo sync, while `floodFillCanvas()` enqueues 4 neighbors before marking `visited` and lacks bounds checks. **Fix:** Redraw `strokeHistory` on resize, push fills locally, mark `visited` before enqueue, and clamp `sx`/`sy`.
3. **Broken invite URL & Lobby crash (`public/js/game.js:1315`, `public/js/lobby.js:93`, `create_room.blade.php:57`)**: `APP_ROOT` includes origin, so `window.location.origin + APP_ROOT` outputs `http://localhosthttp://localhost/...`. In `lobby.js`, `showError()` overwrites `#error-msg.innerText`, destroying `#error-text` and crashing `openCreateModal()`. **Fix:** Drop `window.location.origin` and update `#error-text`.
4. **State & scoring exploits (`GameStateService.php`, `ChatService.php`, `create_players_table.php:19`)**:
   - `selectWord()` accepts any DB `word_id` outside `word_options`; enforce `in_array($wordId, $optionIds, true)`.
   - `startNextTurn()` resets drawer to index 0 when `drawer_id` becomes `NULL` and divides `doneCount` by shrinking `$playerCount`; persist turn/round on `rooms`.
   - `players.last_active` uses `useCurrentOnUpdate()`, so score updates reset offline players' timeouts; remove it.
   - `handleCorrectGuess()` lacks `lockForUpdate()`, letting concurrent POSTs double-score; lock rows or add a unique guess constraint.
5. **Security & SW (`DrawController.php`, `UpdateMusicRequest.php:23`, `game.js:824`, `public/sw.js:6,52`)**: Validate `points` size, hex colors (`FILL:` overflows `varchar(20)`), and MP3 MIME/size; send `X-Player-Token` header instead of `GET ?token=`; replace `Date.now()` `CACHE_VERSION` in `sw.js` and exclude `/admin`.

---

## Step 3: Anonymous Peer Reviews

**Anonymization Mapping Revealed:**
- **Response A** = The Outsider
- **Response B** = The Executor
- **Response C** = The Expansionist
- **Response D** = The Contrarian
- **Response E** = The First Principles Thinker

### Contrarian Peer Reviewer
1. **Strongest: D.** It nails canvas/UX bugs (`APP_ROOT` double URL, `#error-text` wipe, `resizeCanvas` blanking, `floodFillCanvas`/undo), state traps (`GameOver` lock, `drawer_id=NULL` reset, `selectWord` bypass), concurrency (polling locks, `handleCorrectGuess` race), and security (`token` in URLs, unauthed `ScoreController`, `DrawController` validation, `sw.js` caching `/admin` due to `/admin/`). **B** uniquely caught `players.last_active`'s `useCurrentOnUpdate()`; **E** uniquely caught `AppServiceProvider`'s `token`-first rate-limit bypass.
2. **Biggest blind spot: A.** It audits only UI/rulebook mismatches and misses every security, concurrency, and canvas-sync bug: `selectWord` bypass, `handleCorrectGuess` race, `drawer_id=NULL` reset, `resizeCanvas` wipe, `GET ?token=` leaks, `throttle:api` bypass, `last_active` auto-update, and `sw.js` reload loops.
3. **Missed by all five:**
   - `RoomService` returns `player_id`, not `id`, so `game.js:877` (`player.id`) is `undefined`, breaking self-chat styling.
   - Lobby `data.round` lacks `id`, setting `gameState.roundId=undefined` (`game.js:477`); on Round 1, `1 > undefined` is `false`, skipping the round-change reset.
   - `DrawService::recordFill()` sets `is_start=>false`, so `UNDO` (`!popped.is_start`) deletes the fill *and* prior stroke, while `renderLoop()` (`game.js:791`) drops guessers' fills too (contra **E**).
   - `lastMsgId=0` replays past `guess` confetti/reactions on refresh; `(string)` casts on `input()` (`ChatController`, `DrawController`) 500 on JSON arrays; and `game.js:24-27` stays in the old room when visiting another `/room/CODE`.

### First Principles Peer Reviewer
1. **Strongest: Response E.** E reasons from first principles around three broken invariants—authoritative clock, idempotent stroke log, and trust boundaries. It uniquely catches `AppServiceProvider`'s `throttle:api` keying on user-supplied `token` before IP (rate-limit bypass), `ChatService` racing `advanceStateMachine()` round endings, `sendStrokes()` mutating `pointsBuffer` pre-resolve without `seq`, `DrawController::store()` permitting `CLEAR`/`UNDO`/`FILL:` spoofing, and client/server timer drift (`7/10` vs `15/8`). (D is runner-up for `AdminSeeder`, `UpdateMusicRequest`, and `max_players`.)
2. **Biggest blind spot: Response A.** A covers only UI/UX and rulebook mismatches, missing every security flaw (`selectWord()` bypass, unvalidated draw/chat payloads, `throttle:api` bypass, unauthenticated `/score`, GET token leaks, `AdminSeeder` defaults, `extensions:mp3`), all concurrency/state bugs (`handleCorrectGuess()` double-scoring, `nullOnDelete` rotation reset, `doneCount` drift, `last_active` `useCurrentOnUpdate()`), `resizeCanvas()` wiping the drawer's canvas, and DB polling contention.
3. **Missed by ALL five:**
   - **Round-end 400 storm:** `game.js:821` polls `syncDraw()` during `ended`, while `DrawService::fetchStrokes()` (`DrawService.php:119`) throws 400 unless `status === drawing`.
   - **Hidden-tab eviction:** `canPoll('state')` (`game.js:81`) drops 80% of background syncs; `GameStateService` deletes players at 60s, and `RoomService::joinRoom()` blocks `playing` rejoins (`409`).
   - **Post-expiry guesses & room mismatch:** `ChatService` ignores `end_time`; `game.js:24` only warns when `sessionStorage` holds another room's token, syncing the wrong room.

### Expansionist Peer Reviewer
1. **Strongest: D.** **D** covers the widest set of production blockers across every layer: onboarding crashes (`APP_ROOT`, `#error-text`), canvas/fill/undo corruption, state-machine exploits (`selectWord`, `nullOnDelete`, `GameOver` trap), polling/DB bottlenecks (`CACHE_STORE=database`, unlocked `Player::delete()`, `handleCorrectGuess` race), and security/SW holes (`ScoreController`, `AdminSeeder`, `sw.js` `/admin` caching). (**E** excels on `throttle:api` bypass, `CLEAR`/`UNDO` spoofing, and `pointsBuffer` loss, but misses onboarding and DB-cache issues.)
2. **Biggest Blind Spot: A.** **A** focuses only on UI/rulebook parity, missing all backend security, concurrency, and ops risks: `handleCorrectGuess` race, `selectWord` bypass, `nullOnDelete` rotation reset, `last_active` `useCurrentOnUpdate`, `throttle:api` bypass, unauthenticated `/score`, `GET ?token=` leaks, DB contention, and `sw.js` reloads.
3. **Missed by All Five:**
   - **Canvas mismatch:** `game.blade.php` mixes mobile `16:9` and desktop `4:3` canvases with unscaled brush/fill coordinates.
   - **State/session bugs:** Empty `round: []` sets `roundId = undefined` (`1 > undefined` skips Round-1 clear); drawers can chat the word during `Countdown`; 0 active guessers stall turns; `game.js` ignores URL/session room mismatches.
   - **Admin/input gaps:** `AuthController` IP lockout lacks `TrustProxies` (10m query vs 15m text); array inputs trigger `(string)` 500s; `AvatarController` `//u` splits composite emojis; `max_rooms` is unenforced; `MusicController` leaks old MP3s and unvalidated URLs.

### Outsider Peer Reviewer
1. **Strongest: Response D** (**E** close behind). D accurately covers every layer: broken onboarding (`copyRoomCode`, `lobby.js` `showError` crash), canvas wipe/undo bugs, state-machine flaws (`GameOver` trap, `nullOnDelete` rotation reset, `selectWord` bypass), concurrency (`handleCorrectGuess` race, `250ms` polling on `CACHE_STORE=database`), and security/ops (GET token leaks, unauthenticated `ScoreController`, unvalidated `DrawController`, `UpdateMusicRequest`, `admin123`, `sw.js` `/admin` caching). E uniquely adds `AppServiceProvider`'s `throttle:api` token-bypass and `pointsBuffer` pre-splice/missing `seq`, while B uniquely catches `players.last_active` `useCurrentOnUpdate()`.
2. **Biggest blind spot: Response A.** It focuses on UI/rulebook mismatches while missing all backend security, concurrency, validation, and operational issues (`selectWord`, `handleCorrectGuess` race, GET token leaks, `ScoreController`, `DrawController`/`ChatController` validation, `throttle:api` bypass, DB polling contention, `resizeCanvas` drawer wipe, `sw.js` `Date.now()` cache/reloads). (**C** also misses concrete security and onboarding/canvas bugs.)
3. **Missed by all five:**
   - **`levenshtein()` 500 (`ChatService.php:42`):** Unvalidated >255-byte guesses hit `levenshtein()` before `mb_substr(..., 0, 255)` (line 68), throwing PHP 8 `ValueError`.
   - **Ghost exit (`game.blade.php:270`):** "Return to Lobby" redirects without calling `/api/rooms/leave` or clearing `sessionStorage`.
   - **`roundId = undefined` (`game.js:465-477`):** Lobby's empty `round` makes `1 > undefined` `false` on Round 1.

### Executor Peer Reviewer
1. **Strongest: D.** It provides the broadest, code-verified execution checklist across the full stack: onboarding crashes (`copyRoomCode` doubled `APP_ROOT`, `showError` destroying `#error-text`), canvas/undo bugs (`resizeCanvas` wipe, `floodFillCanvas`, `FILL:` in `drawStrokeBatch`), state traps (`#results-screen` stuck after `GameOver` restart, `selectWord` bypass, `nullOnDelete` rotation reset), DB polling contention, `ChatService` race, and security/ops holes (unauth `ScoreController`, GET token leaks, `AdminSeeder` defaults, `UpdateMusicRequest`, `sw.js` `/admin` cache). **E** is second (uniquely catching `throttle:api` token-before-IP bypass, pre-fetch `pointsBuffer` splice, `color` spoofing, timer mismatches), but misses the lobby/invite crashes.
2. **Biggest blind spot: A.** It covers only UI/rulebook discrepancies, missing every backend security, concurrency, and canvas-sync issue (`ChatService` race, `selectWord` exploit, `last_active` `useCurrentOnUpdate()`, `resizeCanvas` wipe, unauth `ScoreController`, GET token leaks, `throttle:api` bypass, DB contention, `sw.js` reload loop).
3. **Missed by all five:**
   - **`ChatService.php:42` 500 crash:** `levenshtein()` runs before `mb_substr(..., 0, 255)`; >255-byte guesses throw uncaught PHP 8 `ValueError`.
   - **`Ended` 400 storm:** `game.js:821` polls `/api/draw/strokes` during `ended`, where `DrawService::requireDrawingRound()` throws HTTP 400.
   - **`AvatarController.php:33`:** `preg_split('//u')` shatters multi-codepoint emojis.
   - **`game.js:24,146,477`:** New `/room/{code}` links stay trapped in old `sessionStorage` rooms; line 477 makes 607–612 dead code.

---

## Step 4: Chairman Synthesis

## Where the Council Agrees
All five advisors converged on deterministic failures that break core play immediately:
- **Broken lobby & invite flows:** `resources/views/game.blade.php:17` sets `APP_ROOT` to a full URL, so `copyRoomCode()` (`public/js/game.js:1315`) prepends `window.location.origin` (`http://localhosthttp://localhost/...`). In `public/js/lobby.js:93`, `showError()` overwrites `#error-msg.innerText`, destroying `<span id="error-text">` (`lobby.blade.php:100`) and crashing `openCreateModal()` (`modals/create_room.blade.php:57`).
- **Canvas wipe & fill/undo corruption:** `resizeCanvas()` (`game.js:146-169`) clears `<canvas>` and resets `lastStrokeId = 0` on resize or mobile tab switches; `syncDraw()` (`game.js:818`) then returns early when `myTurn && strokeHistory.length > 0`, blanking the drawer's canvas. `fillAction()` (`game.js:1200`) skips `strokeHistory`, `undoAction()`/`renderLoop()` route `FILL:` entries into `drawStrokeBatch()`, and `floodFillCanvas()` (`game.js:1178-1194`) enqueues neighbors before marking `visited`.
- **Endgame trap & state bugs:** After 15s in `GameOver`, `GameStateService::advanceStateMachine()` (`app/Services/GameStateService.php:274-282`) resets scores and restarts Round 1, while `game.js:620-657` never hides `#results-screen` (`z-[110]`). `selectWord()` (`149-150`) accepts any DB `word_id` outside `word_options`, and `startNextTurn()` (`329-370`) resets rotation on `nullOnDelete()` (`drawer_id`) and miscounts `globalRound` from shrinking `$playerCount`.
- **Concurrency & security holes:** `ChatService::handleCorrectGuess()` (`app/Services/ChatService.php:118-162`) lacks `lockForUpdate()`, permitting double-scoring. `DrawController::store()` accepts unvalidated `points`/`color` (`varchar(20)` overflow and `'CLEAR'`/`'UNDO'`/`'FILL:'` spoofing), `RoomService::joinRoom()` enforces no `max_players` cap, `ScoreController` (`routes/api.php:17-18`) lacks `player.auth`, `game.js:823,907` leaks tokens in GET queries, `UpdateMusicRequest:23` checks only `extensions:mp3`, `AdminSeeder` seeds `admin`/`admin123`, and `public/sw.js:6` regenerates `CACHE_VERSION` via `new Date().getTime()` while `pwa.js:82` reloads active games on `controllerchange`.

## Where the Council Clashes
- **Throughput architecture vs. immediate correctness:** Expansionist (C) prioritizes replacing `250ms`/`1s` HTTP polling against `CACHE_STORE=database` and wiring disconnected `server/index.js`. Contrarian (D), Executor (B), and Outsider (A) prioritize fixing single-room code bugs first because the app breaks with two players. First Principles (E) bridges both: fix cross-service locking and sequence invariants before migrating transports.
- **Game Over UX:** Executor (B) treats auto-rematch as intended and advises hiding `#results-screen` on restart; Contrarian (D) and First Principles (E) argue silent auto-restart is itself broken without explicit host action.
- **Documentation vs. runtime risk:** Outsider (A) focuses on rulebook lies (`how_to_play.blade.php` claiming `+300/+200` points vs. 5–50 awarded, dead mobile Focus tab), which reviewers noted came at the expense of concrete security/runtime crashes.

## Blind Spots the Council Caught
Peer review exposed critical code-verified defects missed by most or all initial reports:
1. **`levenshtein()` 500 `ValueError` (`ChatService.php:42`):** Runs before `mb_substr(..., 0, 255)` (line 68), crashing PHP 8 on guesses over 255 bytes.
2. **Round 1 reset skipped (`GameStateService.php`, `game.js:464-477`):** Lobby returns `round: []`, setting `gameState.roundId = undefined`; `1 > undefined` is `false`, skipping Round 1 canvas/stroke reset and rendering lines `606-611` dead code.
3. **`Ended` 400 storm (`game.js:820` vs. `DrawService.php:123`):** Clients poll `/api/draw/strokes` every 250ms during `ended` while the server throws HTTP 400.
4. **Self-chat & room-exit gaps (`RoomService.php`, `game.js:24-27,877`, `game.blade.php:270`):** API returns `player_id` instead of `id` (`m.player_id == player.id` fails); visiting `/room/OTHER` only warns; "Return to Lobby" skips `/api/rooms/leave` and leaves `sessionStorage`.
5. **Backend fill-undo bug (`DrawService.php:83`):** `recordFill()` sets `is_start => false`, so guesser `UNDO` pops the fill *and* the prior stroke.
6. **Array-input 500s (`DrawController.php`, `ChatController.php`, `AuthenticatePlayer.php`):** Direct `(string) $request->input(...)` casts crash on array payloads.
7. **Emoji corruption (`Admin/AvatarController.php:33`):** `preg_split('//u')` splits composite emojis.
8. **Auth/timeout edge cases:** Only E flagged `AppServiceProvider`'s `throttle:api` trusting user `token` before IP; only B flagged `players.last_active` having `useCurrentOnUpdate()` (`create_players_table.php:19`), refreshing timeouts on score updates. Reviewers also caught `canPoll()` dropping 80% of background heartbeats (60s eviction), post-`end_time` guesses, and `lastMsgId = 0` replaying confetti on refresh.

## The Recommendation
Stabilize the existing Laravel HTTP polling engine and frontend state machine **before** introducing WebSockets (`server/index.js`):
1. Fix the client contract (`APP_ROOT`, `#error-text`, `resizeCanvas()` replaying `strokeHistory`, unified `FILL:` history, `#results-screen` teardown, `roundId` initialization, stopping `syncDraw()` in `ended`, header-only auth tokens, and static `CACHE_VERSION` in `sw.js` excluding `/admin`).
2. Enforce backend invariants via `FormRequest` validation, `lockForUpdate()` in `ChatService`, removing `useCurrentOnUpdate()` on `last_active`, `word_options` validation in `selectWord()`, `max_players` caps, and IP-keyed public rate limits.

## The One Thing to Do First
Ship a backend hardening patch that adds `FormRequest` validation and `lockForUpdate()` across `DrawController`, `ChatController`, `ChatService`, and `GameStateService`—eliminating the `levenshtein()` 255-byte `ValueError`, array-cast 500s, `word_options` bypass, duplicate guess scoring, and `players.last_active` `useCurrentOnUpdate()` before touching frontend or transport layers.
