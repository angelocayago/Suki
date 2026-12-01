/*!
 * SUKI SHOP delivery map
 * ----------------------------------------------------------------------------
 * - Renders real data only: rider GPS fixes and pins people placed.
 * - The truck marker moves ONLY when a new real fix arrives. Between two fixes
 *   it glides along the planned road route (if both fixes lie on it) or along
 *   the straight line between the two real fixes. It never moves on its own.
 * - When fixes stop arriving the truck stops and the badge says "Last seen …".
 * - Works without Leaflet (CDN blocked/offline): shows an honest text fallback.
 * - Respects prefers-reduced-motion (no gliding, no pulse).
 *
 * Exposes: window.SukiGeo (pure math), window.SukiDeliveryMap, window.SukiRiderShare
 */
(function (root, factory) {
    const api = factory();
    if (typeof module === 'object' && module.exports) module.exports = api;
    else Object.assign(root, api);
})(typeof globalThis !== 'undefined' ? globalThis : (typeof self !== 'undefined' ? self : this), function () {
    'use strict';

    // ------------------------------------------------------------------ math
    const R = 6371000;
    const rad = d => d * Math.PI / 180;
    const deg = r => r * 180 / Math.PI;

    const SukiGeo = {
        /** Great-circle distance in metres between {lat,lng} points. */
        distance(a, b) {
            const dLat = rad(b.lat - a.lat), dLng = rad(b.lng - a.lng);
            const h = Math.sin(dLat / 2) ** 2 + Math.cos(rad(a.lat)) * Math.cos(rad(b.lat)) * Math.sin(dLng / 2) ** 2;
            return 2 * R * Math.asin(Math.min(1, Math.sqrt(h)));
        },

        /** Initial bearing a→b in degrees (0 = north, clockwise). */
        bearing(a, b) {
            const y = Math.sin(rad(b.lng - a.lng)) * Math.cos(rad(b.lat));
            const x = Math.cos(rad(a.lat)) * Math.sin(rad(b.lat)) - Math.sin(rad(a.lat)) * Math.cos(rad(b.lat)) * Math.cos(rad(b.lng - a.lng));
            return (deg(Math.atan2(y, x)) + 360) % 360;
        },

        lerp(a, b, t) {
            return { lat: a.lat + (b.lat - a.lat) * t, lng: a.lng + (b.lng - a.lng) * t };
        },

        /** Cumulative distances along a polyline. */
        cumulative(line) {
            const out = [0];
            for (let i = 1; i < line.length; i++) out.push(out[i - 1] + SukiGeo.distance(line[i - 1], line[i]));
            return out;
        },

        /**
         * Nearest point on a polyline (local equirectangular projection; accurate
         * at city scale). Returns {point, along (m from start), offset (m from line)}.
         */
        project(p, line, cum) {
            cum = cum || SukiGeo.cumulative(line);
            let best = null;
            const kx = Math.cos(rad(p.lat)) * 111320, ky = 110540;
            for (let i = 1; i < line.length; i++) {
                const a = line[i - 1], b = line[i];
                const ax = a.lng * kx, ay = a.lat * ky, bx = b.lng * kx, by = b.lat * ky, px = p.lng * kx, py = p.lat * ky;
                const dx = bx - ax, dy = by - ay, len2 = dx * dx + dy * dy;
                const t = len2 === 0 ? 0 : Math.max(0, Math.min(1, ((px - ax) * dx + (py - ay) * dy) / len2));
                const q = SukiGeo.lerp(a, b, t);
                const offset = SukiGeo.distance(p, q);
                if (!best || offset < best.offset) best = { point: q, along: cum[i - 1] + (cum[i] - cum[i - 1]) * t, offset, index: i - 1 };
            }
            return best || { point: p, along: 0, offset: Infinity, index: 0 };
        },

        /** Point at a distance along the polyline. */
        pointAt(line, cum, along) {
            if (along <= 0) return line[0];
            const total = cum[cum.length - 1];
            if (along >= total) return line[line.length - 1];
            let i = 1;
            while (cum[i] < along) i++;
            const seg = cum[i] - cum[i - 1];
            return SukiGeo.lerp(line[i - 1], line[i], seg === 0 ? 0 : (along - cum[i - 1]) / seg);
        },

        /**
         * Path the marker should follow between two REAL fixes. Uses the road
         * route when both fixes are within `snapMeters` of it and progress is
         * forward; otherwise the straight segment between the fixes.
         */
        glidePath(from, to, line, snapMeters) {
            if (line && line.length > 1) {
                const cum = SukiGeo.cumulative(line);
                const a = SukiGeo.project(from, line, cum), b = SukiGeo.project(to, line, cum);
                if (a.offset <= snapMeters && b.offset <= snapMeters && b.along >= a.along) {
                    const pts = [a.point];
                    for (let i = a.index + 1; i <= b.index; i++) pts.push(line[i]);
                    pts.push(b.point);
                    return { points: pts, snapped: true };
                }
            }
            return { points: [from, to], snapped: false };
        },

        /** Remaining distance from a point to the end of the route (m). */
        remaining(p, line) {
            if (!line || line.length < 2) return null;
            const cum = SukiGeo.cumulative(line);
            return Math.max(0, cum[cum.length - 1] - SukiGeo.project(p, line, cum).along);
        },
    };

    // -------------------------------------------------------------- helpers
    const reducedMotion = () => typeof window !== 'undefined' && !!window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const fmtDistance = m => m == null ? '' : (m >= 1000 ? (m / 1000).toFixed(1) + ' km' : Math.round(m) + ' m');
    const fmtAge = s => s == null ? 'unknown' : s < 60 ? 'just now' : s < 3600 ? Math.round(s / 60) + ' min ago' : Math.round(s / 3600) + ' h ago';

    const TRUCK_SVG = '<svg viewBox="0 0 48 48" width="44" height="44" aria-hidden="true" focusable="false">'
        + '<circle cx="24" cy="24" r="22" fill="#173F35" stroke="#fff" stroke-width="3"/>'
        + '<g transform="translate(10 14)" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">'
        + '<path d="M2 3h15v13H2z"/><path d="M17 8h5l4 4v4h-9"/><circle cx="7" cy="18" r="2.4" fill="#173F35"/><circle cx="21" cy="18" r="2.4" fill="#173F35"/></g>'
        + '<path class="suki-truck-heading" d="M24 0 L29 7 L19 7 Z" fill="#F5B841" stroke="#fff" stroke-width="1"/></svg>';

    const PIN = (color, glyph) => '<svg viewBox="0 0 32 42" width="30" height="40" aria-hidden="true" focusable="false">'
        + '<path d="M16 1C8 1 2 7 2 15c0 10.5 14 25 14 25s14-14.5 14-25C30 7 24 1 16 1z" fill="' + color + '" stroke="#fff" stroke-width="2"/>'
        + '<text x="16" y="20" text-anchor="middle" font-size="13" font-family="system-ui,sans-serif" font-weight="700" fill="#fff">' + glyph + '</text></svg>';

    // ------------------------------------------------------------ the map
    function SukiDeliveryMap(element, options) {
        this.el = element;
        this.opts = Object.assign({ viewer: 'buyer', snapMeters: 60, maxGlideMs: 4000, rerouteMeters: 150, rerouteEveryMs: 120000 }, options || {});
        this.payload = null;
        this.map = null;
        this.layers = {};
        this.route = null;          // [{lat,lng}] road route rider→destination
        this.routeMeta = null;      // {distance, duration, source:'road'|'straight'}
        this.routeFetchedAt = 0;
        this.routeFrom = null;
        this.shown = null;          // where the truck currently is drawn
        this.lastFixKey = null;
        this.anim = null;
        this.statusEl = this.opts.statusElement || null;
        this.metaEl = this.opts.metaElement || null;
    }

    SukiDeliveryMap.prototype.hasLeaflet = function () {
        return typeof window !== 'undefined' && !!window.L && typeof window.L.map === 'function';
    };

    SukiDeliveryMap.prototype.ensureMap = function (center) {
        if (this.map || !this.hasLeaflet()) return !!this.map;
        const L = window.L, cfg = (this.payload && this.payload.map) || {};
        this.el.textContent = '';
        this.el.classList.add('suki-map-ready');
        this.map = L.map(this.el, { zoomControl: true, attributionControl: true, scrollWheelZoom: false }).setView([center.lat, center.lng], 15);
        L.tileLayer(cfg.tile_url || 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19, attribution: cfg.tile_attribution || '&copy; OpenStreetMap contributors',
        }).addTo(this.map);
        this.layers.trail = L.polyline([], { color: '#7A8F86', weight: 3, opacity: .6, dashArray: '2 8', lineCap: 'round' }).addTo(this.map);
        this.layers.route = L.polyline([], { color: '#1F6F5B', weight: 6, opacity: .85, lineCap: 'round', lineJoin: 'round' }).addTo(this.map);
        this.layers.done = L.polyline([], { color: '#9FB8AE', weight: 6, opacity: .55, lineCap: 'round' }).addTo(this.map);
        return true;
    };

    SukiDeliveryMap.prototype.marker = function (key, point, html, title, size, z) {
        const L = window.L;
        if (!point) {
            if (this.layers[key]) { this.map.removeLayer(this.layers[key]); delete this.layers[key]; }
            return null;
        }
        if (!this.layers[key]) {
            const icon = L.divIcon({ className: 'suki-map-icon suki-map-icon--' + key, html, iconSize: size, iconAnchor: key === 'truck' ? [size[0] / 2, size[1] / 2] : [size[0] / 2, size[1]] });
            this.layers[key] = L.marker([point.lat, point.lng], { icon, title, alt: title, keyboard: true, zIndexOffset: z || 0 }).addTo(this.map);
        } else {
            this.layers[key].setLatLng([point.lat, point.lng]);
        }
        return this.layers[key];
    };

    SukiDeliveryMap.prototype.setStatus = function (text, tone) {
        if (!this.statusEl) return;
        this.statusEl.textContent = text;
        this.statusEl.dataset.tone = tone;
    };

    SukiDeliveryMap.prototype.setMeta = function (text) {
        if (this.metaEl) this.metaEl.textContent = text;
    };

    /** Feed a fresh payload from the server (DeliveryMapPresenter). */
    SukiDeliveryMap.prototype.update = function (payload) {
        if (!payload) return;
        this.payload = payload;
        const rider = payload.rider, dest = payload.destination, pickup = payload.pickup;

        // Status badge — always honest about freshness.
        if (!rider) this.setStatus(payload.active ? 'Waiting for the rider’s first location' : 'Live location not available', 'idle');
        else if (rider.live) this.setStatus('Live · updated ' + fmtAge(rider.age_seconds), 'live');
        else this.setStatus('Last seen ' + fmtAge(rider.age_seconds) + (payload.active ? ' · waiting for a new GPS fix' : ''), 'stale');

        const center = rider || dest || pickup;
        if (!center) { this.fallback('No location has been shared for this delivery yet.'); return; }
        if (!this.ensureMap(center)) { this.fallback(); return; }

        const L = window.L;
        this.marker('destination', dest, PIN('#C2410C', '⌂'), dest ? dest.label : '', [30, 40], 100);
        this.marker('pickup', pickup, PIN('#1D4ED8', 'P'), pickup ? pickup.label : '', [30, 40], 50);
        this.layers.trail.setLatLngs((payload.trail || []).map(p => [p.lat, p.lng]));

        if (rider) {
            const fixKey = rider.lat.toFixed(6) + ',' + rider.lng.toFixed(6) + ',' + rider.updated_at;
            const isNew = fixKey !== this.lastFixKey;
            this.lastFixKey = fixKey;
            // Truck position is owned by moveTruck(); only create the marker here.
            const truck = this.layers.truck || this.marker('truck', rider, TRUCK_SVG, 'Delivery rider', [44, 44], 1000);
            truck.getElement && truck.getElement() && truck.getElement().classList.toggle('is-live', !!rider.live);
            if (isNew) this.moveTruck(rider);
            this.maybeRoute(rider, dest);
        } else {
            this.marker('truck', null);
        }

        if (!this.fitted) {
            const pts = [rider, dest, pickup].filter(Boolean).map(p => [p.lat, p.lng]);
            if (pts.length > 1) this.map.fitBounds(pts, { padding: [48, 48], maxZoom: 16 });
            this.fitted = true;
        }
    };

    /** Glide from the drawn position to the new REAL fix. */
    SukiDeliveryMap.prototype.moveTruck = function (fix) {
        const from = this.shown || fix;
        const path = SukiGeo.glidePath(from, fix, this.route, this.opts.snapMeters);
        const heading = fix.heading != null ? fix.heading : (SukiGeo.distance(from, fix) > 3 ? SukiGeo.bearing(from, fix) : null);
        this.rotate(heading);
        if (this.anim) cancelAnimationFrame(this.anim);

        const pts = path.points, cum = SukiGeo.cumulative(pts), total = cum[cum.length - 1];
        if (reducedMotion() || total < 1 || !fix.live) { this.place(fix); this.afterMove(fix); return; }

        const duration = Math.min(this.opts.maxGlideMs, Math.max(600, total * 25));
        const start = performance.now();
        const step = now => {
            const t = Math.min(1, (now - start) / duration);
            const eased = t < .5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2;
            this.place(SukiGeo.pointAt(pts, cum, total * eased));
            if (t < 1) this.anim = requestAnimationFrame(step);
            else { this.anim = null; this.place(fix); this.afterMove(fix); }
        };
        this.anim = requestAnimationFrame(step);
    };

    SukiDeliveryMap.prototype.place = function (p) {
        this.shown = { lat: p.lat, lng: p.lng };
        if (this.layers.truck) this.layers.truck.setLatLng([p.lat, p.lng]);
    };

    SukiDeliveryMap.prototype.rotate = function (heading) {
        const el = this.layers.truck && this.layers.truck.getElement && this.layers.truck.getElement();
        const arrow = el && el.querySelector('.suki-truck-heading');
        if (!arrow) return;
        arrow.style.display = heading == null ? 'none' : '';
        if (heading != null) arrow.setAttribute('transform', 'rotate(' + Math.round(heading) + ' 24 24)');
    };

    /** Progress: split the route into travelled / remaining around the real fix. */
    SukiDeliveryMap.prototype.afterMove = function (fix) {
        if (!this.route || this.route.length < 2) return;
        const cum = SukiGeo.cumulative(this.route), proj = SukiGeo.project(fix, this.route, cum);
        if (proj.offset > this.opts.snapMeters) { this.layers.done.setLatLngs([]); return; }
        const done = this.route.slice(0, proj.index + 1).concat([proj.point]);
        const ahead = [proj.point].concat(this.route.slice(proj.index + 1));
        this.layers.done.setLatLngs(done.map(p => [p.lat, p.lng]));
        this.layers.route.setLatLngs(ahead.map(p => [p.lat, p.lng]));
        const left = cum[cum.length - 1] - proj.along;
        this.describeRoute(left);
    };

    SukiDeliveryMap.prototype.describeRoute = function (left) {
        if (!this.routeMeta) return;
        if (this.routeMeta.source === 'road') {
            const share = this.routeMeta.distance > 0 ? left / this.routeMeta.distance : 1;
            const mins = Math.max(1, Math.round(this.routeMeta.duration * share / 60));
            this.setMeta('About ' + fmtDistance(left) + ' to go · roughly ' + mins + ' min by road (estimate)');
        } else {
            this.setMeta('About ' + fmtDistance(left) + ' away in a straight line · road route unavailable');
        }
    };

    /** (Re)plan the road route from the rider's real position to the destination. */
    SukiDeliveryMap.prototype.maybeRoute = function (rider, dest) {
        if (!dest || !this.payload.active) {
            this.route = null; this.layers.route.setLatLngs([]); this.layers.done.setLatLngs([]);
            if (!dest) this.setMeta(this.opts.viewer === 'rider' ? 'The customer has not pinned this address. Use the written address below.' : 'Pin your address on the map to see the route.');
            return;
        }
        const now = Date.now();
        const offRoute = this.route && SukiGeo.project(rider, this.route).offset > this.opts.rerouteMeters;
        if (this.route && !offRoute && now - this.routeFetchedAt < this.opts.rerouteEveryMs) return;
        if (this.routing) return;
        this.routeFetchedAt = now;
        const straight = () => {
            this.route = [{ lat: rider.lat, lng: rider.lng }, { lat: dest.lat, lng: dest.lng }];
            this.routeMeta = { distance: SukiGeo.distance(rider, dest), duration: null, source: 'straight' };
            this.layers.route.setStyle({ dashArray: '10 10' });
            this.layers.route.setLatLngs(this.route.map(p => [p.lat, p.lng]));
            this.describeRoute(this.routeMeta.distance);
        };
        const url = this.payload.map && this.payload.map.routing_url;
        if (!url || typeof fetch !== 'function') { straight(); return; }
        this.routing = true;
        const ctrl = typeof AbortController === 'function' ? new AbortController() : null;
        const timer = setTimeout(() => ctrl && ctrl.abort(), 8000);
        fetch(url.replace(/\/$/, '') + '/' + rider.lng + ',' + rider.lat + ';' + dest.lng + ',' + dest.lat + '?overview=full&geometries=geojson', { signal: ctrl ? ctrl.signal : undefined })
            .then(r => r.ok ? r.json() : Promise.reject(new Error('route ' + r.status)))
            .then(json => {
                const best = json && json.routes && json.routes[0];
                if (!best || !best.geometry || !best.geometry.coordinates || best.geometry.coordinates.length < 2) throw new Error('no route');
                this.route = best.geometry.coordinates.map(c => ({ lat: c[1], lng: c[0] }));
                this.routeMeta = { distance: best.distance, duration: best.duration, source: 'road' };
                this.layers.route.setStyle({ dashArray: null });
                this.layers.route.setLatLngs(this.route.map(p => [p.lat, p.lng]));
                this.afterMove(this.payload.rider || rider);
            })
            .catch(straight)
            .finally(() => { clearTimeout(timer); this.routing = false; });
    };

    /** No Leaflet (offline/CDN blocked) or no data: plain, honest text. */
    SukiDeliveryMap.prototype.fallback = function (message) {
        const p = this.payload || {}, r = p.rider, d = p.destination;
        const lines = [];
        if (message) lines.push(message);
        else lines.push('The map could not load on this connection.');
        if (r) lines.push('Rider’s last reported position: ' + r.lat.toFixed(5) + ', ' + r.lng.toFixed(5) + ' (' + fmtAge(r.age_seconds) + ').');
        if (r && d) lines.push('Straight-line distance to destination: ' + fmtDistance(SukiGeo.distance(r, d)) + '.');
        this.el.classList.remove('suki-map-ready');
        this.el.replaceChildren(...lines.map(text => { const el = document.createElement('p'); el.textContent = text; return el; }));
    };

    SukiDeliveryMap.prototype.destroy = function () {
        if (this.anim) cancelAnimationFrame(this.anim);
        if (this.map) this.map.remove();
        this.map = null;
    };

    // ------------------------------------------------- rider location share
    /**
     * Shares the rider's GPS while the page is open, after an explicit tap.
     * Client-side throttle keeps us well under the server limit (30/min):
     * send when moved ≥15 m and ≥8 s passed, or every 30 s as a heartbeat.
     * Fixes with accuracy worse than 100 m are not sent.
     */
    function SukiRiderShare(endpoint, onState, options) {
        this.endpoint = endpoint;
        this.onState = onState || function () {};
        this.opts = Object.assign({ minMeters: 15, minMs: 8000, heartbeatMs: 30000, maxAccuracy: 100 }, options || {});
        this.watchId = null;
        this.last = null;
        this.lastSentAt = 0;
        this.inFlight = false;
    }

    SukiRiderShare.prototype.shouldSend = function (fix, now) {
        if (fix.accuracy != null && fix.accuracy > this.opts.maxAccuracy) return 'inaccurate';
        if (this.inFlight) return 'busy';
        if (!this.last) return 'send';
        const elapsed = now - this.lastSentAt, moved = SukiGeo.distance(this.last, fix);
        if (elapsed >= this.opts.heartbeatMs) return 'send';
        if (elapsed >= this.opts.minMs && moved >= this.opts.minMeters) return 'send';
        return 'skip';
    };

    SukiRiderShare.prototype.start = function () {
        if (typeof navigator === 'undefined' || !navigator.geolocation) { this.onState('unsupported', 'This device cannot share location.'); return; }
        if (this.watchId != null) return;
        this.onState('starting', 'Waiting for GPS…');
        this.watchId = navigator.geolocation.watchPosition(pos => {
            const fix = { lat: pos.coords.latitude, lng: pos.coords.longitude, accuracy: pos.coords.accuracy, heading: pos.coords.heading, speed: pos.coords.speed };
            const decision = this.shouldSend(fix, Date.now());
            if (decision === 'inaccurate') { this.onState('weak', 'GPS signal is weak (±' + Math.round(fix.accuracy) + ' m). Move to an open area.'); return; }
            if (decision !== 'send') return;
            this.send(fix);
        }, err => {
            this.onState('denied', err && err.code === 1 ? 'Location permission is off. Allow location for this site to share your delivery position.' : 'Could not read GPS. Check that location is turned on.');
        }, { enableHighAccuracy: true, maximumAge: 5000, timeout: 20000 });
    };

    SukiRiderShare.prototype.send = function (fix) {
        this.inFlight = true;
        const token = document.querySelector('meta[name="csrf-token"]');
        const body = { latitude: fix.lat, longitude: fix.lng };
        if (Number.isFinite(fix.accuracy)) body.accuracy = Math.round(fix.accuracy);
        if (Number.isFinite(fix.heading)) body.heading = fix.heading;
        if (Number.isFinite(fix.speed)) body.speed = fix.speed;
        fetch(this.endpoint, {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token ? token.content : '' },
            body: JSON.stringify(body),
        }).then(r => {
            if (r.status === 429) throw Object.assign(new Error('slow'), { soft: true });
            if (r.status === 422 || r.status === 403) throw Object.assign(new Error('closed'), { stop: true });
            if (!r.ok) throw new Error('http');
            this.last = fix; this.lastSentAt = Date.now();
            this.onState('sharing', 'Sharing live location · ±' + Math.round(fix.accuracy || 0) + ' m');
        }).catch(e => {
            if (e.stop) { this.stop(); this.onState('closed', 'This delivery no longer accepts location updates.'); }
            else this.onState('retrying', e.soft ? 'Updating a little slower to save data…' : 'Connection problem. Will retry with the next GPS fix.');
        }).finally(() => { this.inFlight = false; });
    };

    SukiRiderShare.prototype.stop = function () {
        if (this.watchId != null && navigator.geolocation) navigator.geolocation.clearWatch(this.watchId);
        this.watchId = null;
    };

    return { SukiGeo, SukiDeliveryMap, SukiRiderShare };
});
