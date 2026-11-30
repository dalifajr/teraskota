(function () {
    const cfg = window.__KL_VISIT__;
    if (!cfg || !cfg.id || !cfg.token || !cfg.ping_url) return;

    let activeMs = 0;
    let visibleSince = document.visibilityState === 'visible' ? performance.now() : null;
    let lastSentSeconds = -1;

    function accumulateVisibleTime() {
        if (visibleSince !== null) {
            const now = performance.now();
            activeMs += Math.max(0, now - visibleSince);
            visibleSince = document.visibilityState === 'visible' ? now : null;
        }
    }

    function currentActiveSeconds() {
        accumulateVisibleTime();
        return Math.min(86400, Math.max(1, Math.round(activeMs / 1000)));
    }

    function sendPing(force) {
        const seconds = currentActiveSeconds();
        if (!force && seconds === lastSentSeconds) return;
        lastSentSeconds = seconds;

        const payload = JSON.stringify({
            visit_id: cfg.id,
            token: cfg.token,
            duration_seconds: seconds,
            page_title: (document.title || '').slice(0, 160)
        });

        try {
            if (navigator.sendBeacon) {
                const blob = new Blob([payload], { type: 'application/json' });
                if (navigator.sendBeacon(cfg.ping_url, blob)) {
                    return;
                }
            }
        } catch (e) {
            // Fallback to keepalive fetch below
        }

        try {
            fetch(cfg.ping_url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: payload,
                keepalive: true,
                credentials: 'same-origin'
            }).catch(function () {});
        } catch (e) {
            // Ignore offline errors
        }
    }

    // Track real active foreground time using Page Visibility API (BFCache-safe)
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'hidden') {
            accumulateVisibleTime();
            visibleSince = null;
            sendPing(true);
        } else {
            visibleSince = performance.now();
        }
    });

    // Reliable final flush on navigation / tab close (modern replacement for unload)
    window.addEventListener('pagehide', function () {
        accumulateVisibleTime();
        visibleSince = null;
        sendPing(true);
    });

    // Periodic heartbeat every 30s while tab is active so "Online Sekarang" & duration stay fresh
    setInterval(function () {
        if (document.visibilityState === 'visible') {
            sendPing(false);
        }
    }, 30000);
})();
