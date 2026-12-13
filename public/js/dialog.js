/**
 * DrawGuess Custom Neo-Brutalist Alert & Confirm Dialog UI
 * Replaces browser window.alert / confirm with an accessible Sketchbook modal.
 */
(function () {
    if (window.__dgDialogLoaded) return;
    window.__dgDialogLoaded = true;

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
                font-size: 1.15rem;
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
                        <div class="dg-dialog-icon" id="dg-dialog-icon">💬</div>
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

            refs.icon.textContent = options.icon || (tone === 'danger' ? '⚠️' : (isConfirm ? '❓' : '💡'));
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
