// Tests for public/js/mirror.js. Run: node --test "tests/js/**/*.test.js"
import assert from 'node:assert/strict';
import { beforeEach, describe, mock, test } from 'node:test';
import '../../../public/js/mirror.js';

const mirror = globalThis.VesteMirror;

let stored;

beforeEach(() => {
    stored = {};
    globalThis.localStorage = {
        getItem: (key) => stored[key] ?? null,
        setItem: (key, value) => {
            stored[key] = value;
        },
    };
});

const CATEGORIES = [
    { value: 'tops', label: 'Tops' },
    { value: 'bottoms', label: 'Bottoms' },
    { value: 'shoes', label: 'Shoes' },
];

function make(pieces) {
    const component = mirror({
        pieces: pieces ?? [
            { id: 1, name: 'Shirt', category: 'tops', colour: 'White', image: '/1' },
            { id: 2, name: 'Jeans', category: 'bottoms', colour: 'Blue', image: '/2' },
            { id: 3, name: 'Tee', category: 'tops', colour: 'Black', image: null },
        ],
        categories: CATEGORIES,
        draftKey: 'draft',
    });

    component.focused = 0;
    component.$refs = {
        canvas: { getBoundingClientRect: () => ({ width: 200, height: 400 }) },
        name: {
            focus: () => {
                component.focused++;
            },
        },
    };
    component.$watch = mock.fn();

    return component;
}

const piece = (id, extra = {}) => ({ id, x: 30, y: 20, width: 40, height: 40, z: 1, ...extra });

const pointer = (extra = {}) => ({
    button: 0,
    pointerId: 7,
    clientX: 100,
    clientY: 100,
    preventDefault: mock.fn(),
    currentTarget: { setPointerCapture: mock.fn() },
    ...extra,
});

const keyEvent = (key, shiftKey = false) => ({ key, shiftKey, preventDefault: mock.fn() });

describe('setup', () => {
    test('the script makes the component available', () => {
        assert.equal(typeof mirror, 'function');
    });

    test('init restores the draft and watches for changes', () => {
        stored.draft = JSON.stringify({ name: 'Draft', items: [{ clothing_id: 1, x: 1, y: 2, width: 30, height: 30, z_index: 0 }] });
        const c = make();
        c.init();
        assert.equal(c.name, 'Draft');
        assert.deepEqual(c.placed.map((p) => p.id), [1]);
        assert.deepEqual(c.$watch.mock.calls.map((call) => call.arguments[0]), ['placed', 'name']);
    });
});

describe('reading the canvas', () => {
    test('tray groups pieces by category in category order', () => {
        assert.deepEqual(
            make().tray.map((group) => [group.label, group.pieces.map((p) => p.name)]),
            [['Tops', ['Shirt', 'Tee']], ['Bottoms', ['Jeans']]],
        );
    });

    test('tray leaves out categories with no pieces', () => {
        assert.equal(make().tray.some((group) => group.value === 'shoes'), false);
    });

    test('tray is empty for an empty closet', () => {
        assert.deepEqual(make([]).tray, []);
    });

    test('selected returns the picked piece, or null', () => {
        const c = make();
        assert.equal(c.selected, null);
        c.placed = [piece(1), piece(2)];
        c.selectedId = 2;
        assert.equal(c.selected.id, 2);
    });

    test('isPlaced says whether a piece is on the canvas', () => {
        const c = make();
        c.placed = [piece(1)];
        assert.equal(c.isPlaced(1), true);
        assert.equal(c.isPlaced(2), false);
    });

    test('style writes percentages and stacking', () => {
        assert.equal(make().style(piece(1, { z: 4 })), 'left:30%;top:20%;width:40%;height:40%;z-index:4');
    });

    test('topZ is the highest stacking value, or 0 when empty', () => {
        const c = make();
        assert.equal(c.topZ(), 0);
        c.placed = [piece(1, { z: 3 }), piece(2, { z: 8 })];
        assert.equal(c.topZ(), 8);
    });
});

describe('changing the canvas', () => {
    test('toggle places a new piece on top and picks it', () => {
        const c = make();
        c.placed = [piece(1, { z: 5 })];
        c.toggle(2);
        assert.equal(c.placed.length, 2);
        assert.equal(c.placed[1].z, 6);
        assert.equal(c.selectedId, 2);
    });

    test('toggle staggers new pieces so they do not hide each other', () => {
        const c = make();
        c.toggle(1);
        c.toggle(2);
        assert.notEqual(c.placed[0].x, c.placed[1].x);
    });

    test('toggle only picks a piece that is already placed', () => {
        const c = make();
        c.placed = [piece(1)];
        c.toggle(1);
        assert.equal(c.placed.length, 1);
        assert.equal(c.selectedId, 1);
    });

    test('remove takes the piece off and clears its selection', () => {
        const c = make();
        c.placed = [piece(1), piece(2)];
        c.selectedId = 1;
        c.remove(1);
        assert.deepEqual(c.placed.map((p) => p.id), [2]);
        assert.equal(c.selectedId, null);
    });

    test('remove keeps the selection on a different piece', () => {
        const c = make();
        c.placed = [piece(1), piece(2)];
        c.selectedId = 2;
        c.remove(1);
        assert.equal(c.selectedId, 2);
    });

    test('bringToFront raises a piece above the others', () => {
        const c = make();
        c.placed = [piece(1, { z: 1 }), piece(2, { z: 2 })];
        c.bringToFront(1);
        assert.equal(c.placed[0].z, 3);
    });

    test('bringToFront leaves the top piece alone and ignores unknown ids', () => {
        const c = make();
        c.placed = [piece(1, { z: 1 }), piece(2, { z: 2 })];
        c.bringToFront(2);
        c.bringToFront(99);
        assert.deepEqual(c.placed.map((p) => p.z), [1, 2]);
    });

    test('sendToBack puts a piece behind every other', () => {
        const c = make();
        c.placed = [piece(1, { z: 0 }), piece(2, { z: 5 })];
        c.sendToBack(2);
        assert.ok(c.placed[1].z < c.placed[0].z);
    });

    test('sendToBack ignores unknown ids', () => {
        const c = make();
        c.placed = [piece(1, { z: 3 })];
        c.sendToBack(99);
        assert.equal(c.placed[0].z, 3);
    });

    test('move shifts a piece', () => {
        const p = piece(1);
        make().move(p, 5, -5);
        assert.deepEqual([p.x, p.y], [35, 15]);
    });

    test('move keeps at least half the piece on the canvas', () => {
        const p = piece(1);
        const c = make();
        c.move(p, -500, -500);
        assert.deepEqual([p.x, p.y], [-20, -20]);
        c.move(p, 500, 500);
        assert.deepEqual([p.x, p.y], [80, 80]);
    });

    test('resize changes width and height together', () => {
        const p = piece(1);
        make().resize(p, 10);
        assert.deepEqual([p.width, p.height], [50, 50]);
    });

    test('resize stops at the smallest and largest sizes', () => {
        const p = piece(1);
        const c = make();
        c.resize(p, -500);
        assert.equal(p.width, 5);
        c.resize(p, 500);
        assert.equal(p.width, 100);
    });

    test('clear empties the canvas and the name', () => {
        const c = make();
        Object.assign(c, { placed: [piece(1)], selectedId: 1, name: 'Look' });
        c.clear();
        assert.deepEqual([c.placed, c.selectedId, c.name], [[], null, '']);
    });
});

describe('pointer and keyboard', () => {
    test('grab starts a gesture, picks the piece and captures the pointer', () => {
        const c = make();
        const event = pointer();
        c.placed = [piece(1)];
        c.grab(event, c.placed[0], 'move');
        assert.equal(c.selectedId, 1);
        assert.equal(c.gesture.mode, 'move');
        assert.equal(event.preventDefault.mock.callCount(), 1);
        assert.equal(event.currentTarget.setPointerCapture.mock.callCount(), 1);
    });

    test('grab ignores the right mouse button', () => {
        const c = make();
        c.placed = [piece(1)];
        c.grab(pointer({ button: 2 }), c.placed[0], 'move');
        assert.equal(c.gesture, null);
    });

    test('drag moves by percent of the canvas', () => {
        const c = make();
        c.placed = [piece(1)];
        c.grab(pointer(), c.placed[0], 'move');
        c.drag(pointer({ clientX: 120, clientY: 140 }));
        assert.deepEqual([c.placed[0].x, c.placed[0].y], [40, 30]);
    });

    test('drag measures from the start, so moves do not add up', () => {
        const c = make();
        c.placed = [piece(1)];
        c.grab(pointer(), c.placed[0], 'move');
        c.drag(pointer({ clientX: 120 }));
        c.drag(pointer({ clientX: 120 }));
        assert.equal(c.placed[0].x, 40);
    });

    test('drag in resize mode grows by the larger movement', () => {
        const c = make();
        c.placed = [piece(1)];
        c.grab(pointer(), c.placed[0], 'resize');
        c.drag(pointer({ clientX: 120, clientY: 180 }));
        assert.deepEqual([c.placed[0].width, c.placed[0].height], [60, 60]);
    });

    test('drag ignores a different pointer and works only during a gesture', () => {
        const c = make();
        c.placed = [piece(1)];
        c.drag(pointer({ clientX: 300 }));
        assert.equal(c.placed[0].x, 30);
        c.grab(pointer(), c.placed[0], 'move');
        c.drag(pointer({ pointerId: 8, clientX: 300 }));
        assert.equal(c.placed[0].x, 30);
    });

    test('drag stops safely if the piece was removed', () => {
        const c = make();
        c.placed = [piece(1)];
        c.grab(pointer(), c.placed[0], 'move');
        c.placed = [];
        assert.doesNotThrow(() => c.drag(pointer({ clientX: 300 })));
    });

    test('release ends the gesture for the same pointer only', () => {
        const c = make();
        c.placed = [piece(1)];
        c.grab(pointer(), c.placed[0], 'move');
        c.release(pointer({ pointerId: 8 }));
        assert.notEqual(c.gesture, null);
        c.release(pointer());
        assert.equal(c.gesture, null);
    });

    for (const [key, change] of [
        ['ArrowLeft', { x: 28 }],
        ['ArrowRight', { x: 32 }],
        ['ArrowUp', { y: 18 }],
        ['ArrowDown', { y: 22 }],
        ['+', { width: 42, height: 42 }],
        ['=', { width: 42, height: 42 }],
        ['-', { width: 38, height: 38 }],
    ]) {
        test(`keydown ${key} changes the piece`, () => {
            const p = piece(1);
            const event = keyEvent(key);
            make().keydown(event, p);
            assert.deepEqual(p, { ...piece(1), ...change });
            assert.equal(event.preventDefault.mock.callCount(), 1);
        });
    }

    test('keydown with Shift moves further', () => {
        const p = piece(1);
        make().keydown(keyEvent('ArrowRight', true), p);
        assert.equal(p.x, 40);
    });

    for (const key of ['Delete', 'Backspace']) {
        test(`keydown ${key} removes the piece`, () => {
            const c = make();
            c.placed = [piece(1)];
            c.keydown(keyEvent(key), c.placed[0]);
            assert.deepEqual(c.placed, []);
        });
    }

    test('keydown leaves other keys alone', () => {
        const p = piece(1);
        const event = keyEvent('a');
        make().keydown(event, p);
        assert.deepEqual(p, piece(1));
        assert.equal(event.preventDefault.mock.callCount(), 0);
    });
});

describe('outfit data', () => {
    test('payload uses the shared Sprint 2 format', () => {
        const c = make();
        Object.assign(c, { name: ' Casual Outfit ', placed: [piece(12, { x: 15.5, y: 20, width: 35, height: 45, z: 1 })] });
        c.catalogue[12] = { id: 12 };
        assert.deepEqual(c.payload(), {
            name: 'Casual Outfit',
            items: [{ clothing_id: 12, x: 15.5, y: 20, width: 35, height: 45, z_index: 0 }],
        });
    });

    test('payload renumbers stacking from 0 and keeps the order', () => {
        const c = make();
        c.placed = [piece(1, { z: 5000 }), piece(2, { z: 12 }), piece(3, { z: 900 })];
        assert.deepEqual(c.payload().items.map((item) => item.z_index), [2, 0, 1]);
    });

    test('load rebuilds the arrangement from the shared format', () => {
        const c = make();
        const result = c.load({
            name: 'Brunch',
            items: [
                { clothing_id: 1, x: 10, y: 20, width: 30, height: 30, z_index: 1 },
                { clothing_id: 2, x: 40, y: 50, width: 25, height: 25, z_index: 0 },
            ],
        });
        assert.deepEqual(result, { loaded: 2, skipped: 0 });
        assert.equal(c.name, 'Brunch');
        assert.deepEqual(c.placed, [
            { id: 1, x: 10, y: 20, width: 30, height: 30, z: 1 },
            { id: 2, x: 40, y: 50, width: 25, height: 25, z: 0 },
        ]);
    });

    test('export then load gives back the same arrangement', () => {
        const c = make();
        Object.assign(c, { name: 'Round trip', placed: [piece(1, { x: 12.5, z: 2 }), piece(2, { y: 60, z: 1 })] });
        const data = c.payload();
        const other = make();
        other.load(data);
        assert.deepEqual(other.payload(), data);
    });

    test('load skips pieces no longer in the closet, repeats and broken placement', () => {
        const c = make();
        const result = c.load({
            name: 'Messy',
            items: [
                { clothing_id: 1, x: 10, y: 10, width: 30, height: 30, z_index: 0 },
                { clothing_id: 1, x: 50, y: 50, width: 30, height: 30, z_index: 1 },
                { clothing_id: 99, x: 10, y: 10, width: 30, height: 30, z_index: 2 },
                { clothing_id: 2, x: 'left', y: 10, width: 30, height: 30, z_index: 3 },
                null,
            ],
        });
        assert.deepEqual(result, { loaded: 1, skipped: 4 });
        assert.deepEqual(c.placed.map((p) => [p.id, p.x]), [[1, 10]]);
    });

    test('load keeps sizes within the allowed range and defaults missing stacking', () => {
        const c = make();
        c.load({ name: 'Odd', items: [{ clothing_id: 1, x: 0, y: 0, width: 400, height: 1 }] });
        assert.deepEqual(c.placed[0], { id: 1, x: 0, y: 0, width: 100, height: 5, z: 0 });
    });

    test('load refuses data that is not an outfit and leaves the canvas alone', () => {
        const c = make();
        c.placed = [piece(1)];
        for (const data of [null, 'text', 42, {}, { items: 'nope' }]) {
            assert.equal(c.load(data), null);
        }
        assert.equal(c.placed.length, 1);
    });

    test('load clears the selection and copes with a missing name', () => {
        const c = make();
        c.selectedId = 1;
        c.load({ items: [] });
        assert.equal(c.selectedId, null);
        assert.equal(c.name, '');
    });

    test('owns accepts only the user\'s own pieces', () => {
        const c = make();
        assert.equal(c.owns(1), true);
        assert.equal(c.owns('1'), true);
        for (const id of [99, 'constructor', '__proto__', 'toString', null, undefined, {}, [1]]) {
            assert.equal(c.owns(id), false, String(id));
        }
    });

    test('load skips ids that only look like pieces', () => {
        const c = make();
        const result = c.load({ items: [
            { clothing_id: 'constructor', x: 1, y: 1, width: 30, height: 30 },
            { clothing_id: '__proto__', x: 1, y: 1, width: 30, height: 30 },
        ] });
        assert.deepEqual(result, { loaded: 0, skipped: 2 });
    });

    test('load stores a piece by its real id, even when written as text', () => {
        const c = make();
        c.load({ items: [
            { clothing_id: '1', x: 1, y: 1, width: 30, height: 30 },
            { clothing_id: 1, x: 5, y: 5, width: 30, height: 30 },
        ] });
        assert.deepEqual(c.placed.map((p) => p.id), [1]);
    });

    test('load keeps at least half of each piece on the canvas', () => {
        const c = make();
        c.load({ items: [
            { clothing_id: 1, x: 5000, y: -5000, width: 40, height: 40 },
            { clothing_id: 2, x: -100, y: 900, width: 20, height: 20 },
        ] });
        assert.deepEqual(c.placed.map((p) => [p.x, p.y]), [[80, -20], [-10, 90]]);
    });

    test('load cuts an overlong name to 100 characters', () => {
        const c = make();
        c.load({ name: 'x'.repeat(500), items: [] });
        assert.equal(c.name.length, 100);
    });

    test('the paste-in and show-data parts are gone', () => {
        const c = make();
        for (const key of ['exportOutfit', 'copyExport', 'importOutfit', 'importText', 'exported', 'message']) {
            assert.equal(key in c, false, key);
        }
    });
});

describe('saved outfits', () => {
    const URLS = { store: '/mirror/outfits', outfit: '/mirror/outfits/__ID__' };
    const outfit = (id, name, items = [{ clothing_id: 1, x: 10, y: 10, width: 30, height: 30, z_index: 0 }]) => ({ id, name, items });

    function makeSaving(saved = []) {
        const c = mirror({
            pieces: [
                { id: 1, name: 'Shirt', category: 'tops', colour: 'White', image: '/1' },
                { id: 2, name: 'Jeans', category: 'bottoms', colour: 'Blue', image: '/2' },
            ],
            categories: CATEGORIES,
            draftKey: 'draft',
            outfits: saved,
            urls: URLS,
            csrf: 'token-123',
        });
        c.focused = 0;
        c.$refs = { name: { focus: () => c.focused++ } };
        c.$watch = mock.fn();

        return c;
    }

    const reply = (status, body) => mock.fn(async () => ({ ok: status >= 200 && status < 300, status, json: async () => body }));

    test('starts with the outfits the page was given', () => {
        const c = makeSaving([outfit(5, 'Friday')]);
        assert.deepEqual(c.saved.map((o) => o.name), ['Friday']);
        assert.equal(c.openId, null);
    });

    test('piecesIn lists the outfit\'s pieces bottom layer first, skipping deleted ones', () => {
        const c = makeSaving();
        const pieces = c.piecesIn(outfit(1, 'Look', [
            { clothing_id: 2, z_index: 1 }, { clothing_id: 99, z_index: 2 }, { clothing_id: 1, z_index: 0 },
        ]));
        assert.deepEqual(pieces.map((p) => p.name), ['Shirt', 'Jeans']);
    });

    test('saveOutfit needs at least one piece', async () => {
        globalThis.fetch = mock.fn();
        const c = makeSaving();
        c.name = 'Look';
        await c.saveOutfit();
        assert.match(c.notice.text, /at least one piece/);
        assert.equal(globalThis.fetch.mock.callCount(), 0);
    });

    test('saveOutfit needs a name and focuses the box', async () => {
        globalThis.fetch = mock.fn();
        const c = makeSaving();
        Object.assign(c, { name: '  ', placed: [piece(1)] });
        await c.saveOutfit();
        assert.match(c.notice.text, /name/);
        assert.equal(c.focused, 1);
        assert.equal(globalThis.fetch.mock.callCount(), 0);
    });

    test('saveOutfit sends the shared format with the CSRF token and shows the new outfit first', async () => {
        const saved = outfit(9, 'Brunch');
        globalThis.fetch = reply(201, { message: 'Saved Brunch.', outfit: saved });
        const c = makeSaving([outfit(5, 'Friday')]);
        Object.assign(c, { name: 'Brunch', placed: [piece(1)] });

        await c.saveOutfit();

        const [url, options] = globalThis.fetch.mock.calls[0].arguments;
        assert.equal(url, '/mirror/outfits');
        assert.equal(options.method, 'POST');
        assert.equal(options.headers['X-CSRF-TOKEN'], 'token-123');
        assert.equal(options.headers.Accept, 'application/json');
        assert.deepEqual(JSON.parse(options.body), c.payload());
        assert.deepEqual(c.saved.map((o) => o.id), [9, 5]);
        assert.equal(c.openId, 9);
        assert.deepEqual({ ...c.notice }, { type: 'success', text: 'Saved Brunch.' });
        assert.equal(c.saving, false);
    });

    test('saveOutfit shows the server\'s reason when the outfit is refused', async () => {
        globalThis.fetch = reply(422, { errors: { name: ['You already have an outfit with this name.'] } });
        const c = makeSaving();
        Object.assign(c, { name: 'Brunch', placed: [piece(1)] });
        await c.saveOutfit();
        assert.deepEqual({ ...c.notice }, { type: 'error', text: 'You already have an outfit with this name.' });
        assert.deepEqual(c.saved, []);
    });

    test('saveOutfit explains when Veste cannot be reached', async () => {
        globalThis.fetch = mock.fn(async () => {
            throw new TypeError('offline');
        });
        const c = makeSaving();
        Object.assign(c, { name: 'Brunch', placed: [piece(1)] });
        await c.saveOutfit();
        assert.match(c.notice.text, /Couldn't reach Veste/);
        assert.equal(c.saving, false);
    });

    test('saveOutfit marks itself busy while saving', async () => {
        let during;
        const c = makeSaving();
        globalThis.fetch = mock.fn(async () => {
            during = c.saving;
            return { ok: true, status: 201, json: async () => ({ outfit: outfit(1, 'A') }) };
        });
        Object.assign(c, { name: 'A', placed: [piece(1)] });
        await c.saveOutfit();
        assert.equal(during, true);
        assert.equal(c.saving, false);
    });

    test('openOutfit puts a saved outfit on the canvas', () => {
        const c = makeSaving();
        c.openOutfit(outfit(4, 'Friday'));
        assert.deepEqual(c.placed.map((p) => p.id), [1]);
        assert.equal(c.name, 'Friday');
        assert.equal(c.openId, 4);
        assert.equal(c.notice.type, 'success');
    });

    test('openOutfit says when pieces were deleted from the closet', () => {
        const c = makeSaving();
        c.openOutfit(outfit(4, 'Old', [{ clothing_id: 99, x: 1, y: 1, width: 30, height: 30, z_index: 0 }]));
        assert.match(c.notice.text, /1 piece\(s\) are no longer in your closet/);
    });

    test('deleteOutfit does nothing when the user cancels', async () => {
        globalThis.confirm = () => false;
        globalThis.fetch = mock.fn();
        const c = makeSaving([outfit(4, 'Friday')]);
        await c.deleteOutfit(c.saved[0]);
        assert.equal(globalThis.fetch.mock.callCount(), 0);
        assert.equal(c.saved.length, 1);
    });

    test('deleteOutfit deletes it on the server and removes it from the list', async () => {
        globalThis.confirm = () => true;
        globalThis.fetch = reply(204, {});
        const c = makeSaving([outfit(4, 'Friday'), outfit(5, 'Brunch')]);
        c.openId = 4;
        await c.deleteOutfit(c.saved[0]);
        const [url, options] = globalThis.fetch.mock.calls[0].arguments;
        assert.equal(url, '/mirror/outfits/4');
        assert.equal(options.method, 'DELETE');
        assert.equal(options.headers['X-CSRF-TOKEN'], 'token-123');
        assert.deepEqual(c.saved.map((o) => o.id), [5]);
        assert.equal(c.openId, null);
        assert.equal(c.notice.text, 'Deleted Friday.');
    });

    test('deleteOutfit keeps the outfit when the server refuses', async () => {
        globalThis.confirm = () => true;
        globalThis.fetch = reply(403, {});
        const c = makeSaving([outfit(4, 'Friday')]);
        await c.deleteOutfit(c.saved[0]);
        assert.equal(c.saved.length, 1);
        assert.equal(c.notice.type, 'error');
    });

    test('deleteOutfit treats an outfit that is already gone as deleted', async () => {
        globalThis.confirm = () => true;
        globalThis.fetch = reply(404, {});
        const c = makeSaving([outfit(4, 'Friday')]);
        await c.deleteOutfit(c.saved[0]);
        assert.deepEqual(c.saved, []);
    });

    test('problem gives a plain reason for each kind of failure', () => {
        const c = makeSaving();
        assert.equal(c.problem(422, { errors: { name: ['Give your outfit a name.'] } }), 'Give your outfit a name.');
        assert.equal(c.problem(422, { errors: {} }), 'Check the outfit and try again.');
        assert.match(c.problem(419, {}), /session ended/);
        assert.match(c.problem(403, {}), /your own closet/);
        assert.match(c.problem(429, {}), /Too many/);
        assert.match(c.problem(500, {}), /Something went wrong/);
    });

    test('clear also forgets which outfit is open and the last notice', () => {
        const c = makeSaving();
        Object.assign(c, { openId: 3, notice: { type: 'success', text: 'x' } });
        c.clear();
        assert.deepEqual([c.openId, c.notice], [null, null]);
    });
});

describe('draft', () => {
    test('storeDraft keeps the outfit in the shared format', () => {
        const c = make();
        Object.assign(c, { name: 'Look', placed: [piece(1)] });
        c.storeDraft();
        assert.deepEqual(JSON.parse(stored.draft), c.payload());
    });

    test('storeDraft survives storage being unavailable', () => {
        localStorage.setItem = () => {
            throw new Error('full');
        };
        assert.doesNotThrow(() => make().storeDraft());
    });

    test('restoreDraft drops pieces deleted from the closet', () => {
        stored.draft = JSON.stringify({ name: 'D', items: [
            { clothing_id: 1, x: 1, y: 1, width: 30, height: 30, z_index: 0 },
            { clothing_id: 99, x: 1, y: 1, width: 30, height: 30, z_index: 1 },
        ] });
        const c = make();
        c.restoreDraft();
        assert.deepEqual(c.placed.map((p) => p.id), [1]);
    });

    test('restoreDraft ignores a missing or broken draft', () => {
        for (const draft of [undefined, '{not json', '{"items":"nope"}']) {
            if (draft === undefined) {
                delete stored.draft;
            } else {
                stored.draft = draft;
            }

            const c = make();
            assert.doesNotThrow(() => c.restoreDraft());
            assert.deepEqual(c.placed, []);
        }
    });
});
