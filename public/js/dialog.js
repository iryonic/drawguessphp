/**
 * DrawGuess Custom Neo-Brutalist Alert & Confirm Dialog UI
 * Replaces browser window.alert / confirm with an accessible Sketchbook modal.
 */
(function () {
    if (window.__dgDialogLoaded) return;
    window.__dgDialogLoaded = true;

    const ICON_PATHS = {
        warn: '<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        info: '<circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>',
        question: '<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        success: '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
        install: '<rect x="5" y="2" width="14" height="20" rx="2" ry="2"/><line x1="12" y1="18" x2="12.01" y2="18"/><path d="M12 7v6"/><path d="m9.5 10.5 2.5 2.5 2.5-2.5"/>',
        mic: '<path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" y1="19" x2="12" y2="22"/>',
        'mic-off': '<line x1="2" y1="2" x2="22" y2="22"/><path d="M18.89 13.23A7.12 7.12 0 0 0 19 12v-2"/><path d="M5 10v2a7 7 0 0 0 12 5"/><path d="M15 9.34V5a3 3 0 0 0-5.68-1.33"/><path d="M9 9v3a3 3 0 0 0 5.12 2.12"/><line x1="12" y1="19" x2="12" y2="22"/>',
        headphones: '<path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/>',
        'volume-on': '<polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/>',
        'volume-off': '<polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><line x1="22" y1="9" x2="16" y2="15"/><line x1="16" y1="9" x2="22" y2="15"/>',
        bell: '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
        'bell-off': '<path d="M13.73 21a2 2 0 0 1-3.46 0"/><path d="M18.63 13A17.89 17.89 0 0 1 18 8"/><path d="M6.26 6.26A5.86 5.86 0 0 0 6 8c0 7-3 9-3 9h14"/><path d="M18 8a6 6 0 0 0-9.33-5"/><line x1="2" y1="2" x2="22" y2="22"/>',
        crown: '<path d="m2 4 3 12h14l3-12-6 7-4-7-4 7-6-7Zm3 16h14"/>',
        sparkles: '<path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/><path d="M5 3v4"/><path d="M19 17v4"/><path d="M3 5h4"/><path d="M17 19h4"/>',
        logout: '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4m7 14 5-5-5-5m5 5H9"/>',
        skip: '<polygon points="5 4 15 12 5 20 5 4"/><line x1="19" y1="5" x2="19" y2="19"/>',
        ban: '<circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>',
        star: '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
        rocket: '<path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09Z"/><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2Z"/><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"/><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"/>',
    };

    function sanitizeIconClass(className) {
        return String(className || 'w-4 h-4 shrink-0').replace(/[^a-zA-Z0-9_\-:\[\]\/. ]/g, '');
    }

    function renderIconSvg(name, className = 'w-4 h-4 shrink-0') {
        const key = ICON_PATHS[name] ? name : 'info';
        const safeClass = sanitizeIconClass(className);
        return `<svg class="${safeClass}" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">${ICON_PATHS[key]}</svg>`;
    }

    window.dgIcon = renderIconSvg;

    let activeResolver = null;
    let previousFocus = null;
    let modalRefs = null;

    function ensureStyles() {
        if (document.getElementById('dg-dialog-styles')) return;
        const style = document.createElement('style');
        style.id = 'dg-dialog-styles';
        style.textContent = `
            .dg-dialog-backdrop {
                position: fixed;
                inset: 0;
                z-index: 9999;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 1rem;
                background: rgba(30, 30, 30, 0.48);
                backdrop-filter: blur(4px);
                -webkit-backdrop-filter: blur(4px);
                opacity: 0;
                transition: opacity 160ms ease-out;
                font-family: 'Fredoka', system-ui, -apple-system, sans-serif;
            }
            .dg-dialog-backdrop.dg-open {
                opacity: 1;
            }
            .dg-dialog-backdrop.dg-hidden {
                display: none !important;
            }
            .dg-dialog-card {
                width: 100%;
                max-width: 24rem;
                background: #ffffff;
                color: #1e1e1e;
                border: 3px solid #1e1e1e;
                border-radius: 1.25rem;
                box-shadow: 8px 8px 0px #1e1e1e;
                overflow: hidden;
                transform: translateY(12px) scale(0.96);
                transition: transform 180ms cubic-bezier(0.22, 1, 0.36, 1);
            }
            .dg-dialog-backdrop.dg-open .dg-dialog-card {
                transform: translateY(0) scale(1);
            }
            .dg-dialog-strip {
                height: 0.65rem;
                border-bottom: 2.5px solid #1e1e1e;
                background: #ffeb3b;
            }
            .dg-dialog-strip.dg-tone-danger {
                background: #ff8a80;
            }
            .dg-dialog-strip.dg-tone-info {
                background: #4fc3f7;
            }
            .dg-dialog-body {
                padding: 1.25rem 1.35rem 1.35rem;
            }
            .dg-dialog-header {
                display: flex;
                align-items: flex-start;
                gap: 0.75rem;
                margin-bottom: 0.75rem;
            }
            .dg-dialog-icon {
                width: 2.4rem;
                height: 2.4rem;
                border-radius: 0.75rem;
                border: 2px solid #1e1e1e;
                box-shadow: 2px 2px 0px #1e1e1e;
                background: #fdfbf7;
                display: flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
                color: #1e1e1e;
            }
            .dg-dialog-icon svg {
                width: 1.25rem;
                height: 1.25rem;
                display: block;
            }
            .dg-dialog-title {
                margin: 0;
                font-size: 1.125rem;
                font-weight: 700;
                line-height: 1.25;
                color: #1e1e1e;
            }
            .dg-dialog-msg {
                margin: 0;
                font-size: 0.92rem;
                font-weight: 500;
                line-height: 1.45;
                color: #374151;
                white-space: pre-line;
                word-break: break-word;
            }
            .dg-dialog-actions {
                display: flex;
                justify-content: flex-end;
                gap: 0.65rem;
                margin-top: 1.25rem;
            }
            .dg-dialog-btn {
                border: 2.5px solid #1e1e1e;
                border-radius: 0.75rem;
                padding: 0.55rem 1.1rem;
                font-family: inherit;
                font-size: 0.85rem;
                font-weight: 700;
                cursor: pointer;
                box-shadow: 3px 3px 0px #1e1e1e;
                transition: transform 110ms ease, box-shadow 110ms ease, background-color 110ms ease;
                color: #1e1e1e;
                background: #ffffff;
            }
            .dg-dialog-btn:hover {
                transform: translate(-1px, -1px);
                box-shadow: 4px 4px 0px #1e1e1e;
            }
            .dg-dialog-btn:active {
                transform: translate(2px, 2px);
                box-shadow: 0px 0px 0px #1e1e1e;
            }
            .dg-dialog-btn:focus-visible {
                outline: 2px solid #1e1e1e;
                outline-offset: 2px;
            }
            .dg-dialog-btn-primary {
                background: #ffeb3b;
            }
            .dg-dialog-btn-primary.dg-tone-danger {
                background: #ff8a80;
            }
            .dg-dialog-btn-primary.dg-tone-info {
                background: #4fc3f7;
            }
            @media (prefers-reduced-motion: reduce) {
                .dg-dialog-backdrop,
                .dg-dialog-card,
                .dg-dialog-btn {
                    transition: none !important;
                }
            }
        `;
        document.head.appendChild(style);
    }

    function ensureDom() {
        if (modalRefs && document.body.contains(modalRefs.backdrop)) {
            return modalRefs;
        }
        ensureStyles();

        const backdrop = document.createElement('div');
        backdrop.id = 'dg-dialog-modal';
        backdrop.className = 'dg-dialog-backdrop dg-hidden';
        backdrop.setAttribute('role', 'dialog');
        backdrop.setAttribute('aria-modal', 'true');
        backdrop.setAttribute('aria-labelledby', 'dg-dialog-title');

        backdrop.innerHTML = `
            <div class="dg-dialog-card" id="dg-dialog-card">
                <div class="dg-dialog-strip" id="dg-dialog-strip"></div>
                <div class="dg-dialog-body">
                    <div class="dg-dialog-header">
                        <div class="dg-dialog-icon" id="dg-dialog-icon"></div>
                        <div style="flex:1; min-width:0;">
                            <h3 class="dg-dialog-title" id="dg-dialog-title">Notice</h3>
                        </div>
                    </div>
                    <p class="dg-dialog-msg" id="dg-dialog-msg"></p>
                    <div class="dg-dialog-actions">
                        <button type="button" class="dg-dialog-btn" id="dg-dialog-cancel">Cancel</button>
                        <button type="button" class="dg-dialog-btn dg-dialog-btn-primary" id="dg-dialog-confirm">OK</button>
                    </div>
                </div>
            </div>
        `;

        document.body.appendChild(backdrop);

        const refs = {
            backdrop,
            strip: backdrop.querySelector('#dg-dialog-strip'),
            icon: backdrop.querySelector('#dg-dialog-icon'),
            title: backdrop.querySelector('#dg-dialog-title'),
            msg: backdrop.querySelector('#dg-dialog-msg'),
            cancelBtn: backdrop.querySelector('#dg-dialog-cancel'),
            confirmBtn: backdrop.querySelector('#dg-dialog-confirm'),
        };

        refs.cancelBtn.addEventListener('click', () => closeDialog(false));
        refs.confirmBtn.addEventListener('click', () => closeDialog(true));
        backdrop.addEventListener('click', (e) => {
            if (e.target === backdrop) {
                closeDialog(false);
            }
        });

        document.addEventListener('keydown', (e) => {
            if (!activeResolver) return;
            if (e.key === 'Escape') {
                e.preventDefault();
                closeDialog(false);
            }
        });

        modalRefs = refs;
        return refs;
    }

    function playSoundSafe() {
        try {
            if (typeof sfx !== 'undefined' && typeof sfx.play === 'function') {
                sfx.play('pop');
            }
        } catch (e) {}
    }

    function closeDialog(result) {
        if (!modalRefs) return;
        const resolver = activeResolver;
        activeResolver = null;

        modalRefs.backdrop.classList.remove('dg-open');
        setTimeout(() => {
            if (!activeResolver && modalRefs) {
                modalRefs.backdrop.classList.add('dg-hidden');
            }
        }, 160);

        if (previousFocus && typeof previousFocus.focus === 'function') {
            try { previousFocus.focus(); } catch (e) {}
        }
        previousFocus = null;

        if (resolver) {
            resolver(Boolean(result));
        }
    }

    function openDialog(mode, message, options = {}) {
        return new Promise((resolve) => {
            if (activeResolver) {
                closeDialog(false);
            }

            const refs = ensureDom();
            previousFocus = document.activeElement;
            activeResolver = resolve;

            const isConfirm = mode === 'confirm';
            const tone = options.tone || (isConfirm ? 'default' : 'info');

            refs.strip.classList.remove('dg-tone-danger', 'dg-tone-info');
            refs.confirmBtn.classList.remove('dg-tone-danger', 'dg-tone-info');
            if (tone === 'danger') {
                refs.strip.classList.add('dg-tone-danger');
                refs.confirmBtn.classList.add('dg-tone-danger');
            } else if (tone === 'info') {
                refs.strip.classList.add('dg-tone-info');
                refs.confirmBtn.classList.add('dg-tone-info');
            }

            const defaultIcon = tone === 'danger' ? 'warn' : (isConfirm ? 'question' : 'info');
            const requestedIcon = typeof options.icon === 'string' && ICON_PATHS[options.icon]
                ? options.icon
                : defaultIcon;
            refs.icon.innerHTML = renderIconSvg(requestedIcon, '');
            refs.title.textContent = options.title || (isConfirm ? 'Confirm Action' : 'Notice');
            refs.msg.textContent = String(message ?? '');

            refs.cancelBtn.style.display = isConfirm ? 'inline-flex' : 'none';
            refs.cancelBtn.textContent = options.cancelText || 'Cancel';
            refs.confirmBtn.textContent = options.confirmText || (isConfirm ? 'Confirm' : 'OK');

            refs.backdrop.classList.remove('dg-hidden');
            void refs.backdrop.offsetWidth;
            refs.backdrop.classList.add('dg-open');

            playSoundSafe();

            setTimeout(() => {
                if (isConfirm && tone === 'danger') {
                    refs.cancelBtn.focus();
                } else {
                    refs.confirmBtn.focus();
                }
            }, 30);
        });
    }

    window.dgAlert = function (message, options = {}) {
        return openDialog('alert', message, options).then(() => undefined);
    };

    window.dgConfirm = function (message, options = {}) {
        return openDialog('confirm', message, options);
    };

    // Replace native window.alert visually across the app
    window.alert = function (message) {
        return window.dgAlert(message);
    };

    // Declarative [data-confirm] support for buttons and forms
    document.addEventListener('click', async function (e) {
        const trigger = e.target && e.target.closest ? e.target.closest('button[data-confirm], a[data-confirm]') : null;
        if (!trigger) return;

        if (trigger.dataset.dgConfirmed === '1') {
            delete trigger.dataset.dgConfirmed;
            return;
        }

        e.preventDefault();
        e.stopPropagation();

        const ok = await window.dgConfirm(trigger.dataset.confirm, {
            title: trigger.dataset.confirmTitle || 'Confirm Action',
            confirmText: trigger.dataset.confirmLabel || 'Confirm',
            tone: trigger.dataset.confirmTone || 'danger',
        });

        if (!ok) return;

        trigger.dataset.dgConfirmed = '1';
        trigger.click();
    }, true);

    document.addEventListener('submit', async function (e) {
        const form = e.target;
        if (!form || !form.dataset || !form.dataset.confirm) return;

        if (form.dataset.dgConfirmed === '1') {
            delete form.dataset.dgConfirmed;
            return;
        }

        e.preventDefault();
        e.stopPropagation();

        const ok = await window.dgConfirm(form.dataset.confirm, {
            title: form.dataset.confirmTitle || 'Confirm Action',
            confirmText: form.dataset.confirmLabel || 'Confirm',
            tone: form.dataset.confirmTone || 'danger',
        });

        if (!ok) return;

        form.dataset.dgConfirmed = '1';
        form.submit();
    }, true);
})();
