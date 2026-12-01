const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const source = fs.readFileSync(path.join(__dirname, '../../public/js/suki-delivery-map.js'), 'utf8');

function load(extra = {}) {
    const sandbox = {console, Math, Date, JSON, Number, Object, Array, Promise, setTimeout, clearTimeout, ...extra};
    sandbox.globalThis = sandbox;
    vm.runInNewContext(source, sandbox);
    return sandbox;
}

const a = {lat: 14.5995, lng: 120.9842}, corner = {lat: 14.6095, lng: 120.9842}, end = {lat: 14.6095, lng: 120.9942};
const road = [a, corner, end];

test('distance, bearing and projection are accurate at city scale', () => {
    const {SukiGeo} = load();
    assert.ok(Math.abs(SukiGeo.distance(a, corner) - 1112) < 5);
    assert.ok(Math.abs(SukiGeo.bearing(a, corner)) < 0.01);
    const p = SukiGeo.project({lat: 14.6045, lng: 120.98438}, road);
    assert.ok(p.offset > 15 && p.offset < 25);
});

test('glide between two real fixes follows the road only when both fixes are on it and moving forward', () => {
    const {SukiGeo} = load();
    const f1 = {lat: 14.6070, lng: 120.9842}, f2 = {lat: 14.6095, lng: 120.9870};
    const g = SukiGeo.glidePath(f1, f2, road, 60);
    assert.equal(g.snapped, true);
    assert.ok(g.points.some(p => SukiGeo.distance(p, corner) < 0.5), 'turns at the corner');
    const cum = SukiGeo.cumulative(g.points);
    for (let i = 0; i <= 10; i++) assert.ok(SukiGeo.project(SukiGeo.pointAt(g.points, cum, cum.at(-1) * i / 10), road).offset < 1);

    assert.equal(SukiGeo.glidePath(f1, {lat: 14.60, lng: 121.0}, road, 60).snapped, false, 'off-route fix: straight between real fixes');
    assert.equal(SukiGeo.glidePath(f2, f1, road, 60).snapped, false, 'never glides backwards along the route');
});

test('rider share throttle stays under the 30/min server limit and drops inaccurate fixes', () => {
    const {SukiRiderShare} = load();
    const s = new SukiRiderShare('/x', () => {});
    const t = 1e6;
    assert.equal(s.shouldSend({...a, accuracy: 250}, t), 'inaccurate');
    assert.equal(s.shouldSend({...a, accuracy: 10}, t), 'send');
    s.last = a; s.lastSentAt = t;
    assert.equal(s.shouldSend({lat: a.lat + 0.0005, lng: a.lng, accuracy: 10}, t + 3000), 'skip');
    assert.equal(s.shouldSend({lat: a.lat + 0.0005, lng: a.lng, accuracy: 10}, t + 9000), 'send');
    assert.equal(s.shouldSend({lat: a.lat + 0.00001, lng: a.lng, accuracy: 10}, t + 9000), 'skip');
    assert.equal(s.shouldSend({lat: a.lat + 0.00001, lng: a.lng, accuracy: 10}, t + 31000), 'send', 'heartbeat');
    assert.ok(60000 / s.opts.minMs < 30);
});

function fakeLeaflet() {
    const markers = [];
    const layer = () => ({latlngs: [], style: {}, setLatLngs(v) { this.latlngs = v; return this; }, setStyle(v) { Object.assign(this.style, v); }, addTo() { return this; }});
    const L = {
        markers,
        map: () => ({setView() { return this; }, fitBounds() {}, removeLayer() {}, remove() {}, getZoom: () => 15}),
        tileLayer: () => ({addTo() { return this; }}),
        polyline: () => layer(),
        divIcon: o => o,
        marker: (ll, o) => { const m = {ll, o, moves: [ll], setLatLng(v) { this.ll = v; this.moves.push(v); }, addTo() { markers.push(this); return this; }, getElement: () => null}; return m; },
    };
    return L;
}

function element() {
    return {textContent: '', classList: {add() {}, remove() {}, toggle() {}}, replaceChildren(...c) { this.children = c; }, dataset: {}};
}

test('truck appears at the real fix, stays put without a new fix, and badge is honest about staleness', () => {
    const L = fakeLeaflet();
    const ctx = load({window: {L, matchMedia: () => ({matches: true})}, document: {createElement: () => ({})}, fetch: () => new Promise(() => {}), requestAnimationFrame: fn => fn(0), cancelAnimationFrame() {}, performance: {now: () => 0}});
    const status = {textContent: '', dataset: {}}, meta = {textContent: ''};
    const map = new ctx.SukiDeliveryMap(element(), {statusElement: status, metaElement: meta});
    const fix = {lat: 14.6070, lng: 120.9842, updated_at: '2026-12-01T10:00:00Z', age_seconds: 20, live: true, heading: null};
    const payload = {active: true, rider: fix, trail: [], destination: {lat: end.lat, lng: end.lng, label: 'Home'}, pickup: null, map: {routing_url: null}};

    map.update(payload);
    const truck = L.markers.find(m => m.o.title === 'Delivery rider');
    assert.ok(truck);
    assert.deepEqual(Array.from(truck.ll), [fix.lat, fix.lng]);
    assert.equal(status.dataset.tone, 'live');
    assert.match(meta.textContent, /straight line/, 'no router configured: labelled as straight-line');

    const moves = truck.moves.length;
    map.update({...payload, rider: {...fix, age_seconds: 400, live: false}});
    assert.equal(truck.moves.length, moves, 'same fix again: the truck does not move');
    assert.equal(status.dataset.tone, 'stale');
    assert.match(status.textContent, /Last seen 7 min ago/);

    map.update({...payload, rider: {...fix, lat: 14.6080, updated_at: '2026-12-01T10:00:20Z', age_seconds: 5, live: true}});
    assert.deepEqual(Array.from(truck.ll), [14.6080, fix.lng], 'moves to the new real fix');
});

test('without Leaflet the map shows plain text and never invents a position', () => {
    const ctx = load({window: {}, document: {createElement: () => ({})}});
    const el = element(), status = {textContent: '', dataset: {}};
    const map = new ctx.SukiDeliveryMap(el, {statusElement: status});
    map.update({active: true, rider: null, trail: [], destination: null, pickup: null, map: {}});
    assert.match(status.textContent, /Waiting for the rider’s first location/);
    assert.match(el.children.map(c => c.textContent).join(' '), /No location has been shared/);

    map.update({active: true, rider: {lat: 14.5, lng: 121, age_seconds: 30, live: true}, trail: [], destination: null, pickup: null, map: {}});
    assert.match(el.children.map(c => c.textContent).join(' '), /last reported position: 14\.50000, 121\.00000/);
});
