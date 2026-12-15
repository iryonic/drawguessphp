/**
 * Consolidate PWA Installation, Service Worker & Real-Time Icon Sync
 */
(function() {
    let deferredPrompt;
    let refreshing = false;
    const pwaCfg = window.PWA_CONFIG || { enabled: true, showPrompt: true };
    if (pwaCfg.enabled === false) {
        return;
    }

    function isStandaloneApp() {
        return window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    }

    async function runDirectInstallPrompt() {
        const banner = document.getElementById('pwa-install-prompt');
        if (deferredPrompt) {
            if (banner) banner.classList.add('hidden');
            try {
                deferredPrompt.prompt();
                const { outcome } = await deferredPrompt.userChoice;
                if (outcome === 'accepted') {
                    deferredPrompt = null;
                    try { if (typeof sfx !== 'undefined') sfx.play('success'); } catch (e) {}
                }
            } catch (e) {}
            return;
        }

        const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent || '') && !window.MSStream;
        if (isStandaloneApp()) {
            if (typeof dgAlert === 'function') {
                dgAlert('DrawGuess is already running as an installed app!', { title: 'Already Installed', icon: 'success' });
            }
            return;
        }

        if (isIOS) {
            if (typeof dgAlert === 'function') {
                dgAlert("1. Tap Safari's Share button\n2. Tap 'Add to Home Screen'\n3. Tap 'Add'", {
                    title: 'Install on iPhone / iPad',
                    icon: 'install',
                });
            }
            return;
        }

        if (typeof dgAlert === 'function') {
            dgAlert("Click the Install (+) icon in your browser's address bar (or menu -> Install page as app).", {
                title: 'Install App',
                icon: 'install',
            });
        }
    }

    function bindFloatingBannerControls() {
        const el = document.getElementById('pwa-install-prompt');
        if (!el) return;
        const btn = document.getElementById('pwa-install-btn');
        const close = document.getElementById('pwa-close');

        if (btn && !btn.dataset.bound) {
            btn.dataset.bound = 'true';
            btn.addEventListener('click', runDirectInstallPrompt);
        }
        if (close && !close.dataset.bound) {
            close.dataset.bound = 'true';
            close.addEventListener('click', () => {
                el.classList.add('hidden');
                try { sessionStorage.setItem('pwa_dismissed', 'true'); } catch (e) {}
            });
        }
    }

    function showSingleInstallDialog() {
        const el = document.getElementById('pwa-install-prompt');
        if (!el || isStandaloneApp()) return;
        bindFloatingBannerControls();
        el.classList.remove('hidden');
        el.classList.add('animate-slide-up');
    }

    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;

        if (!pwaCfg.showPrompt) return;

        setTimeout(() => {
            if (!sessionStorage.getItem('pwa_dismissed')) {
                showSingleInstallDialog();
            }
        }, 2000);
    });

    window.showPwaPrompt = function() {
        runDirectInstallPrompt();
    };

    window.addEventListener('appinstalled', () => {
        document.getElementById('pwa-install-prompt')?.classList.add('hidden');
        deferredPrompt = null;
    });

    let currentIconVersion = String(pwaCfg.iconVersion || '1');
    let swRegistration = null;
    let lastVersionCheckAt = 0;

    function rewriteVersionParam(rawUrl, ver) {
        if (!rawUrl) return rawUrl;
        try {
            const parsed = new URL(rawUrl, window.location.origin);
            parsed.searchParams.set('v', ver);
            return parsed.toString();
        } catch (e) {
            return rawUrl;
        }
    }

    function applyLiveIconVersion(newVer) {
        const ver = String(newVer || '').trim();
        if (!ver || ver === currentIconVersion) return;
        currentIconVersion = ver;
        try {
            localStorage.setItem('dg_pwa_icon_v', ver);
        } catch (e) {}

        document.querySelectorAll('link[rel*="icon"], link[rel="apple-touch-icon"], link[rel="manifest"]').forEach(link => {
            if (link.href) {
                link.href = rewriteVersionParam(link.href, ver);
            }
        });

        const tileMeta = document.querySelector('meta[name="msapplication-TileImage"]');
        if (tileMeta && tileMeta.content) {
            tileMeta.content = rewriteVersionParam(tileMeta.content, ver);
        }

        document.querySelectorAll('#pwa-install-prompt img, .pwa-live-icon-img').forEach(img => {
            if (img.src) {
                img.src = rewriteVersionParam(img.src, ver);
            }
        });

        purgeCachedSwIcons();
    }

    function purgeCachedSwIcons() {
        try {
            navigator.serviceWorker?.controller?.postMessage({ type: 'PURGE_PWA_ICONS' });
            swRegistration?.update();
        } catch (e) {}
    }

    async function checkLivePwaIconVersion(force = false) {
        if (typeof APP_ROOT === 'undefined') return;
        const now = Date.now();
        if (!force && now - lastVersionCheckAt < 15000) return;
        lastVersionCheckAt = now;

        try {
            const res = await fetch(APP_ROOT + 'api/settings?t=' + now, { cache: 'no-store' });
            if (!res.ok) return;
            const json = await res.json();
            const latestVer = json?.data?.settings?.pwa_icon_version;
            if (latestVer && String(latestVer) !== currentIconVersion) {
                applyLiveIconVersion(latestVer);
            }
        } catch (e) {}
    }

    // Register SW and handle updates
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register(APP_ROOT + 'sw.js', { updateViaCache: 'none' }).then(reg => {
            swRegistration = reg;
            reg.update();

            try {
                const seenVer = localStorage.getItem('dg_pwa_icon_v');
                if (seenVer && seenVer !== currentIconVersion) {
                    purgeCachedSwIcons();
                }
                localStorage.setItem('dg_pwa_icon_v', currentIconVersion);
            } catch (e) {}

            // Check for updates periodically
            setInterval(() => {
                reg.update();
            }, 60 * 60 * 1000);
        }).catch(err => console.error('SW Error:', err));

        // Reload the page when a new service worker takes control (skip mid-game)
        navigator.serviceWorker.addEventListener('controllerchange', () => {
            if (refreshing || window.location.pathname.includes('/room/')) return;
            refreshing = true;
            window.location.reload();
        });
    }

    window.addEventListener('focus', () => checkLivePwaIconVersion(false));
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            checkLivePwaIconVersion(false);
        }
    });
    setInterval(() => {
        if (document.visibilityState === 'visible') {
            checkLivePwaIconVersion(false);
        }
    }, 30000);
})();
