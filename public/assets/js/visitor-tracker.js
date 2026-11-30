(function () {
    const cfg = window.__KL_VISIT__;
    if (!cfg || !cfg.id || !cfg.token || !cfg.ping_url) return;

    let activeMs = 0;
    let visibleSince = document.visibilityState === 'visible' ? performance.now() : null;
    let lastSentSeconds = -1;
    let geoData = null;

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

    function buildPayload(seconds) {
        const body = {
            visit_id: cfg.id,
            token: cfg.token,
            duration_seconds: seconds,
            page_title: (document.title || '').slice(0, 160)
        };
        if (geoData && geoData.city) {
            body.city = geoData.city;
            body.region = geoData.region || '';
            body.country = geoData.country || '';
        }
        return JSON.stringify(body);
    }

    function sendPing(force) {
        const seconds = currentActiveSeconds();
        if (!force && seconds === lastSentSeconds) return;
        lastSentSeconds = seconds;

        const payload = buildPayload(seconds);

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

    async function fetchJsonWithTimeout(url, timeoutMs) {
        const ctrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
        const timer = ctrl ? setTimeout(function () { ctrl.abort(); }, timeoutMs) : null;
        try {
            const res = await fetch(url, {
                headers: { 'Accept': 'application/json' },
                signal: ctrl ? ctrl.signal : undefined
            });
            if (!res.ok) return null;
            return await res.json();
        } catch (e) {
            return null;
        } finally {
            if (timer) clearTimeout(timer);
        }
    }

    // Layer 2 Browser-Side GeoIP Fallback (runs at most ONCE per browser tab session when server lacks city)
    async function resolveBrowserGeo() {
        if (!cfg.needs_geo) return;

        try {
            const cachedRaw = sessionStorage.getItem('kl_geo_v1');
            if (cachedRaw) {
                const parsed = JSON.parse(cachedRaw);
                if (parsed && parsed.city) {
                    geoData = parsed;
                    sendPing(true);
                    return;
                }
            }
        } catch (e) {
            // Ignore storage restrictions
        }

        // Provider 1: ipwho.is (HTTPS CORS)
        let data = await fetchJsonWithTimeout('https://ipwho.is/', 3000);
        if (data && data.success && data.city) {
            geoData = {
                city: String(data.city),
                region: String(data.region || ''),
                country: String(data.country_code || data.country || '')
            };
        } else {
            // Provider 2: get.geojs.io (HTTPS CORS, unlimited)
            data = await fetchJsonWithTimeout('https://get.geojs.io/v1/ip/geo.json', 3000);
            if (data && data.city) {
                geoData = {
                    city: String(data.city),
                    region: String(data.region || ''),
                    country: String(data.country_code || data.country || '')
                };
            }
        }

        if (geoData && geoData.city) {
            try {
                sessionStorage.setItem('kl_geo_v1', JSON.stringify(geoData));
            } catch (e) {}
            sendPing(true);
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

    // Trigger client-side city enrichment lightly after initial paint if server lacked city
    if (cfg.needs_geo) {
        setTimeout(resolveBrowserGeo, 800);
    }
})();
