<?php



/**
 * View: Layout/core/lavdin_loader
 * Global Preloader & Spinner Animation
 *
 * Architectural Role:
 * Full-page loading spinner overlay displayed during page load or asynchronous navigation transitions.
 *
 * Layout Mode:
 * Core layout partial included in Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var bool|null      $is_fast_cacheable     Flag indicating cacheable page state
 */
echo "<div id=\"ld-progress-wrap\"><div id=\"ld-progress\"></div></div>";

$lavdin_loader_is_ajax = !empty($is_ajax);

$show_loader = (empty($is_landing_page)) && (empty($is_katalog_page)) && (empty($is_google_campaign)) || !empty($is_forum_page) || !empty($is_tenant_page) && (empty($is_landing_page));

if (!$lavdin_loader_is_ajax && $show_loader):
    $booter_style = match ($loader_formatting ?? null) {
        'tenant', 'forum' => ' style="left: 0 !important;"',
        default => !empty($is_tenant_page) || !empty($is_forum_page) ? ' style="left: 0 !important;"' : '',
    }; ?>

<div id="lavdin-booter" <?= $booter_style ?>>
    <div class="ld-booter-content">
        <div class="ld-loader-container">
            <div class="ld-circle-bg"></div>
            <div class="ld-circle-liquid"></div>
            <div class="ld-circle-inner">
                <img src="<?= htmlspecialchars(\App\Models\Media::getUrl(get_option('site_logo', '/assets/images/brand/lavdin.png')), ENT_QUOTES, 'UTF-8') ?>"
                    alt="Logo" width="48" height="48">
            </div>
        </div>
        <div class="ld-text">Lavdin</div>
        <div class="ld-status-msg" id="ld-booter-msg">Inicializujem systém...</div>

        <div class="ld-boot-progress-wrap">
            <div class="ld-boot-progress-inner" id="ld-boot-progress"></div>
        </div>
    </div>
</div>
<?php endif; ?>

<script <?= $armor ?? ''; ?>>
<?php ob_start(); ?>

if (!window.LavdinLoader || !window.LavdinLoader.full) {
    window.LavdinLoader = (function() {
        const hasLoader =
            <?= $show_loader ? 'true' : 'false'; ?>;

        // Stalling logic for admins (longer boot for environment prep)
        <?php
            if (!isset($is_admin) && isset($role)) {
                $is_admin = in_array($role, ['company_admin', 'superadmin']);
            } ?>
        const isStalling =
            <?= ($is_admin ?? false) ? 'true' : 'false'; ?>;
        const minLoadTime = isStalling ? 1200 : 800;
        const startTime = Date.now();

        // Initial UI state
        if (isStalling) {
            setTimeout(() => {
                const msg = document.getElementById('ld-booter-msg');
                if (msg) msg.textContent = 'Pripravujem administrátorské prostredie...';
            }, 800);
        }

        const updateProgressBar = (val, opacity) => {
            const prog = document.getElementById('ld-progress');
            if (!prog) return;
            if (opacity !== undefined) prog.style.opacity = opacity;
            if (val !== undefined) prog.style.width = val + '%';

            if (val === 100) {
                setTimeout(() => {
                    if (prog.style.width === '100%') prog.style.opacity = 0;
                }, 400);
                setTimeout(() => {
                    if (prog.style.width === '100%') prog.style.width = '0%';
                }, 800);
            }
        };

        const updateBootProgress = (val) => {
            const inner = document.getElementById('ld-boot-progress');
            if (inner) {
                const currentWidth = parseFloat(inner.style.width) || 0;
                if (val > currentWidth || val === 100) inner.style.width = val + '%';
            }
        };

        // Start boot progress animation
        let bootInterval = null;
        if (hasLoader &&
            !<?= $lavdin_loader_is_ajax ? 'true' : 'false'; ?>) {
            let p = 0;
            bootInterval = setInterval(() => {
                p += Math.random() * 8 + 2; // Smaller, more frequent steps
                if (p > 92) {
                    clearInterval(bootInterval);
                    p = 92;
                }
                updateBootProgress(p);
            }, 300);
        }

        const loader = {
            full: {
                setMessage: function(msg) {
                    const el = document.getElementById('ld-booter-msg');
                    if (el && msg) el.textContent = msg;
                },
                show: function(msg) {
                    if (!hasLoader) return;
                    console.log('[LavdinLoader] show called:', msg);
                    const el = document.getElementById('lavdin-booter');
                    if (el) {
                        el._isHiding = false;
                        el.classList.remove('hidden');
                        document.body.classList.add('system-booting');
                        if (msg) this.setMessage(msg);
                    }
                },
                hide: function() {
                    if (!hasLoader) {
                        document.body.classList.remove('system-booting', 'page-transitioning',
                            'is-transitioning');
                        document.documentElement.classList.remove('nooverflow');
                        document.body.classList.add('connection-established', 'session-secured');
                        const mainContent = document.querySelector(
                            '.main-content, .main-content-no-padding-top');
                        if (mainContent) mainContent.classList.remove('page-transitioning');
                        return;
                    }
                    const el = document.getElementById('lavdin-booter');
                    if (!el || el.classList.contains('hidden')) {
                        document.body.classList.remove('system-booting', 'page-transitioning',
                            'is-transitioning');
                        document.documentElement.classList.remove('nooverflow');
                        return;
                    }
                    if (el._isHiding) return;
                    el._isHiding = true;

                    console.log('[LavdinLoader] hide called');
                    if (bootInterval) clearInterval(bootInterval);
                    const inner = document.getElementById('ld-boot-progress');
                    if (!el) return;

                    // Final "Completion" status
                    this.setMessage('Dokončujem...');

                    // Final fluent sprint to 100%
                    if (inner) {
                        inner.style.transition = "width 0.6s cubic-bezier(0.22, 1, 0.36, 1)";
                        inner.style.width = "100%";
                    }

                    // Synchronized hide: Wait for bar completion + success beat
                    const elapsed = Date.now() - startTime;
                    const remaining = Math.max(800, minLoadTime - elapsed);

                    setTimeout(() => {
                        el.classList.add('hidden');
                        document.body.classList.remove('system-booting', 'page-transitioning',
                            'is-transitioning');
                        document.documentElement.classList.remove('nooverflow');

                        const mainContent = document.querySelector(
                            '.main-content, .main-content-no-padding-top');
                        if (mainContent) mainContent.classList.remove('page-transitioning');

                        document.body.classList.add('connection-established',
                            'session-secured');
                    }, remaining);
                }
            },
            inline: {
                updateProgress: function(val) {
                    const prog = document.getElementById('ld-progress');
                    if (!prog) return;
                    const currentWidth = parseFloat(prog.style.width) || 0;
                    if (val > currentWidth || val === 0) {
                        updateProgressBar(val, val > 0 && val < 100 ? 1 : 0);
                    }
                },
                show: function(target, msg = 'Pracujem...') {
                    this.updateProgress(30);
                    setTimeout(() => this.updateProgress(75), 200);

                    let parent = null;
                    try {
                        parent = typeof target === 'string' ? document.querySelector(target) : target;
                    } catch (e) {
                        if (typeof target === 'string') {
                            loader.full.show(target);
                            return;
                        }
                    }
                    if (!parent) return;

                    let loader = parent.querySelector('.ld-inline-wrap');
                    if (!loader) {
                        loader = document.createElement('div');
                        loader.className = 'ld-inline-wrap';
                        loader.innerHTML = `
    <i class="fas fa-check-circle ld-state-icon success"></i>
    <i class="fas fa-times-circle ld-state-icon error"></i>
    <div class="ld-loader-container" style="width:40px;height:40px;">
        <div class="ld-circle-bg" style="border-width:2px;"></div>
        <div class="ld-circle-liquid" style="border-width:2px;inset:-1px;"></div>
        <div class="ld-circle-inner" style="width:24px;height:24px;background:transparent;">
            <img src="<?= htmlspecialchars(\App\Models\Media::getUrl(get_option('site_logo', '/assets/images/brand/lavdin.png')), ENT_QUOTES, 'UTF-8') ?>"
                style="width:100%;height:100%;object-fit:contain;" width="24" height="24" alt="Loader Logo">
        </div>
    </div>
    <div class="ld-text" style="font-size:0.65rem;margin-top:16px;"></div>
    `;
                        loader.querySelector('.ld-text').textContent = msg;
                        parent.appendChild(loader);
                    } else {
                        loader.querySelector('.ld-text').textContent = msg;
                        loader.classList.remove('success', 'error');
                    }

                    if (window.getComputedStyle(parent).position === 'static') parent.style.position =
                        'relative';
                    requestAnimationFrame(() => loader.classList.add('active'));
                },
                hide: function(target, state = null) {
                    const parent = typeof target === 'string' ? document.querySelector(target) : target;
                    if (!parent) return;
                    const loader = parent.querySelector('.ld-inline-wrap');
                    if (!loader) return;

                    if (state === 'success' || state === 'error') {
                        loader.classList.add(state);
                        this.updateProgress(100);
                        setTimeout(() => this.hide(target), 1200);
                        return;
                    }

                    this.updateProgress(100);
                    setTimeout(() => {
                        this.updateProgress(0);
                        loader.classList.remove('active');
                        setTimeout(() => loader.remove(), 400);
                    }, 300);
                }
            },
            button: {
                show: function(btn) {
                    const el = typeof btn === 'string' ? document.querySelector(btn) : btn;
                    if (!el || el.disabled) return;
                    el.disabled = true;
                    el.dataset.oldHtml = el.innerHTML;
                    el.style.minWidth = el.offsetWidth + 'px';
                    el.innerHTML =
                        `<span class="spinner-border spinner-border-sm" role="status"></span>`;
                },
                hide: function(btn, state = null) {
                    const el = typeof btn === 'string' ? document.querySelector(btn) : btn;
                    if (!el || !el.dataset.oldHtml) return;

                    if (state === 'success') el.innerHTML = `<i class="fas fa-check"></i>`;
                    else if (state === 'error') el.innerHTML = `<i class="fas fa-times"></i>`;

                    setTimeout(() => {
                        el.innerHTML = el.dataset.oldHtml;
                        el.disabled = false;
                        el.style.minWidth = '';
                    }, state ? 1500 : 0);
                }
            }
        };

        // Backward compatibility aliases
        loader.hide = function() {
            this.full.hide();
        };
        loader.setMessage = function(msg) {
            this.full.setMessage(msg);
        };
        loader.show = function(t, m) {
            // If no arguments or it looks like a message, use full loader (legacy support)
            if (!t || (typeof t === 'string' && !t.startsWith('.') &&
                    !t.startsWith('#') && (t.includes(' ') || t.length > 15))) {
                this.full.show(t);
            } else {
                this.inline.show(t, m);
            }
        };

        return loader;
    })();
}

// ── Global Boot Management (Always Executes) ──
(function() {
    if (window._lavdin_boot_managed) return;
    window._lavdin_boot_managed = true;

    const bootReady = () => {
        // console.log('[LavdinLoader] bootReady triggered, state:', document.readyState);
        if (window.LavdinLoader && window.LavdinLoader.full &&
            typeof window.LavdinLoader.full.hide === 'function') {
            window.LavdinLoader.full.hide();
        } else {
            const booter = document.getElementById('lavdin-booter');
            if (booter) booter.classList.add('hidden');
            document.body.classList.remove('system-booting');
        }
    };

    // DOM Ready triggers
    const booterEl = document.getElementById('lavdin-booter');
    if (!booterEl) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', bootReady);
        } else {
            setTimeout(bootReady, 50);
        }
    } else {
        if (document.readyState === 'complete' || document.readyState === 'interactive') {
            setTimeout(bootReady, 100);
        } else {
            window.addEventListener('load', bootReady);
        }
    }

    // BFcache support: Hide loader when returning to the page
    window.addEventListener("pageshow", (e) => {
        if (e.persisted) {
            // console.log('LavdinLoader: BFcache restore detected');
            bootReady();
        }
    });

    // Network Interceptors (only if not already set)
    if (!window._lavdin_network_intercepted) {
        window._lavdin_network_intercepted = true;

        const isSameOrigin = (resource) => {
            try {
                let urlStr;
                if (resource instanceof Request) {
                    urlStr = resource.url;
                } else if (resource instanceof URL) {
                    urlStr = resource.href;
                } else {
                    urlStr = String(resource);
                }
                if (!/^(https?:)?\/\//i.test(urlStr)) {
                    return true;
                }
                const url = new URL(urlStr, window.location.href);
                return url.origin === window.location.origin;
            } catch (e) {
                return false;
            }
        };

        const originalFetch = window.fetch;
        window.fetch = function() {
            const resource = arguments[0];
            const shouldTrack = isSameOrigin(resource);
            if (shouldTrack && window.LavdinLoader && window.LavdinLoader.inline) {
                window.LavdinLoader.inline.updateProgress(35);
            }
            const promise = originalFetch.apply(this, arguments);
            if (shouldTrack && promise && typeof promise.finally === 'function') {
                return promise.finally(() => {
                    if (window.LavdinLoader && window.LavdinLoader.inline) {
                        setTimeout(() => window.LavdinLoader.inline.updateProgress(100), 200);
                    }
                });
            }
            return promise;
        };

        const originalOpen = XMLHttpRequest.prototype.open;
        XMLHttpRequest.prototype.open = function() {
            const url = arguments[1];
            const shouldTrack = isSameOrigin(url);
            if (shouldTrack) {
                this.addEventListener('loadstart', () => {
                    if (window.LavdinLoader && window.LavdinLoader.inline)
                        window.LavdinLoader.inline.updateProgress(35);
                });
                this.addEventListener('loadend', () => {
                    if (window.LavdinLoader && window.LavdinLoader.inline) {
                        setTimeout(() => window.LavdinLoader.inline.updateProgress(100), 200);
                    }
                });
            }
            return originalOpen.apply(this, arguments);
        };
    }

    // Safety Override (Global)
    setTimeout(() => {
        const booter = document.getElementById('lavdin-booter');
        if (!booter || !booter.classList.contains('hidden')) {
            // console.warn('LavdinLoader: Safety timeout triggered');
            bootReady();
        }
    }, 5000);
})();
<?= \App\Core\Classes\AssetBuilder::minifyJs(ob_get_clean()); ?>
</script>