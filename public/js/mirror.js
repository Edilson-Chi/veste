/**
 * Mirror canvas (VSEPG6-84, VSEPG6-85, design decision D38).
 *
 * One list of placed pieces is the single source of truth: { id, x, y,
 * width, height, z }, with x, y, width and height in percent of the canvas
 * (top-left origin) so an outfit looks the same on any screen. The canvas is
 * drawn from that list. Nothing here calls the server.
 *
 * payload() gives the outfit in the shared Sprint 2 format that the outfit
 * save/load endpoints (VSEPG6-86, HK) accept:
 *   { "name": "...", "items": [{ "clothing_id", "x", "y", "width", "height", "z_index" }] }
 * and load() puts that format back on the canvas. They keep a draft in this
 * browser, and saveOutfit() / openOutfit() / deleteOutfit() keep named outfits
 * in the app's database (app/Mirror/OutfitController.php).
 *
 * This file is a plain script loaded by resources/views/mirror/show.blade.php,
 * so the shared app.js and Vite config stay untouched. It registers itself with
 * Alpine on `alpine:init`, which app.js fires when it starts Alpine.
 */
(function (root) {
    'use strict';

    const DEFAULT_SIZE = 40;
    const MIN_SIZE = 5;
    const NUDGE = 2;
    const NAME_MAX = 100;

    const clamp = (value, min, max) => Math.min(Math.max(value, min), max);
    const round = (value) => Math.round(value * 1000) / 1000;
    const isNumber = (value) => typeof value === 'number' && Number.isFinite(value);

    function mirror({ pieces, categories, draftKey, suggestion = [], outfits = [], urls = {}, csrf = '' }) {
        return {
            closet: pieces,
            categories,
            catalogue: Object.fromEntries(pieces.map((piece) => [piece.id, piece])),
            placed: [],
            selectedId: null,
            name: '',
            gesture: null,
            saved: outfits,
            openId: null,
            saving: false,
            notice: null,

            init() {
                if (!this.restoreDraft() && suggestion.length) {
                    const columns = 2;
                    const rows = Math.ceil(suggestion.length / columns);
                    this.load({
                        items: suggestion.map((id, i) => ({
                            clothing_id: id,
                            x: 5 + (i % columns) * 50,
                            y: 5 + Math.floor(i / columns) * (90 / rows),
                            width: 40,
                            height: Math.min(80, 85 / rows),
                            z_index: i,
                        })),
                    });
                }
                this.$watch('placed', () => this.storeDraft(), { deep: true });
                this.$watch('name', () => this.storeDraft());
            },

            // ---- Reading the canvas ---------------------------------------

            /** The user's pieces grouped by category, empty groups left out. */
            get tray() {
                return this.categories
                    .map((category) => ({
                        ...category,
                        pieces: this.closet.filter((piece) => piece.category === category.value),
                    }))
                    .filter((group) => group.pieces.length > 0);
            },

            get selected() {
                return this.placed.find((piece) => piece.id === this.selectedId) ?? null;
            },

            isPlaced(id) {
                return this.placed.some((piece) => piece.id === id);
            },

            style(piece) {
                return `left:${piece.x}%;top:${piece.y}%;width:${piece.width}%;height:${piece.height}%;z-index:${piece.z}`;
            },

            topZ() {
                return this.placed.reduce((max, piece) => Math.max(max, piece.z), 0);
            },

            // ---- Changing the canvas --------------------------------------

            /** Tap a piece in the tray: place it, or pick it if it is already on. */
            toggle(id) {
                if (this.isPlaced(id)) {
                    this.selectedId = id;

                    return;
                }

                const offset = (this.placed.length % 5) * 4;

                this.placed.push({
                    id,
                    x: 30 + offset,
                    y: 20 + offset,
                    width: DEFAULT_SIZE,
                    height: DEFAULT_SIZE,
                    z: this.topZ() + 1,
                });
                this.selectedId = id;
            },

            remove(id) {
                this.placed = this.placed.filter((piece) => piece.id !== id);

                if (this.selectedId === id) {
                    this.selectedId = null;
                }
            },

            bringToFront(id) {
                const piece = this.placed.find((p) => p.id === id);

                if (piece && piece.z !== this.topZ()) {
                    piece.z = this.topZ() + 1;
                }
            },

            sendToBack(id) {
                const piece = this.placed.find((p) => p.id === id);

                if (!piece) {
                    return;
                }

                this.placed.forEach((p) => {
                    if (p.id !== id) {
                        p.z += 1;
                    }
                });
                piece.z = 0;
            },

            /** Move, keeping at least half the piece on the canvas. */
            move(piece, dx, dy) {
                piece.x = round(clamp(piece.x + dx, -piece.width / 2, 100 - piece.width / 2));
                piece.y = round(clamp(piece.y + dy, -piece.height / 2, 100 - piece.height / 2));
            },

            /**
             * Grow or shrink from the bottom-right handle. Width and height move
             * together; the image keeps its own proportions (object-contain).
             */
            resize(piece, delta) {
                const size = round(clamp(piece.width + delta, MIN_SIZE, 100));

                piece.width = size;
                piece.height = size;
            },

            clear() {
                this.placed = [];
                this.selectedId = null;
                this.name = '';
                this.openId = null;
                this.notice = null;
            },

            // ---- Pointer and keyboard -------------------------------------

            /** Start dragging a piece (mode "move") or its corner handle ("resize"). */
            grab(event, piece, mode) {
                if (event.button !== undefined && event.button !== 0) {
                    return;
                }

                event.preventDefault();
                this.selectedId = piece.id;

                this.gesture = {
                    id: piece.id,
                    mode,
                    pointerId: event.pointerId,
                    startX: event.clientX,
                    startY: event.clientY,
                    rect: this.$refs.canvas.getBoundingClientRect(),
                    origin: { ...piece },
                };

                event.currentTarget.setPointerCapture?.(event.pointerId);
            },

            drag(event) {
                const gesture = this.gesture;

                if (!gesture || event.pointerId !== gesture.pointerId) {
                    return;
                }

                const piece = this.placed.find((p) => p.id === gesture.id);

                if (!piece) {
                    return;
                }

                const dx = ((event.clientX - gesture.startX) / gesture.rect.width) * 100;
                const dy = ((event.clientY - gesture.startY) / gesture.rect.height) * 100;

                if (gesture.mode === 'move') {
                    Object.assign(piece, { x: gesture.origin.x, y: gesture.origin.y });
                    this.move(piece, dx, dy);
                } else {
                    Object.assign(piece, { width: gesture.origin.width, height: gesture.origin.height });
                    this.resize(piece, Math.max(dx, dy));
                }
            },

            release(event) {
                if (this.gesture && event.pointerId === this.gesture.pointerId) {
                    this.gesture = null;
                }
            },

            /** Arrow keys move, + and - resize, Delete removes the picked piece. */
            keydown(event, piece) {
                const step = event.shiftKey ? NUDGE * 5 : NUDGE;
                const actions = {
                    ArrowLeft: () => this.move(piece, -step, 0),
                    ArrowRight: () => this.move(piece, step, 0),
                    ArrowUp: () => this.move(piece, 0, -step),
                    ArrowDown: () => this.move(piece, 0, step),
                    '+': () => this.resize(piece, step),
                    '=': () => this.resize(piece, step),
                    '-': () => this.resize(piece, -step),
                    Delete: () => this.remove(piece.id),
                    Backspace: () => this.remove(piece.id),
                };

                if (actions[event.key]) {
                    event.preventDefault();
                    actions[event.key]();
                }
            },

            // ---- Outfit data (shared format with VSEPG6-86) ---------------

            /** The outfit in the shared format. Stacking is renumbered 0, 1, 2... */
            payload() {
                const order = [...this.placed].sort((a, b) => a.z - b.z).map((piece) => piece.id);

                return {
                    name: this.name.trim(),
                    items: this.placed.map((piece) => ({
                        clothing_id: piece.id,
                        x: piece.x,
                        y: piece.y,
                        width: piece.width,
                        height: piece.height,
                        z_index: order.indexOf(piece.id),
                    })),
                };
            },

            /** Is this one of the user's own pieces? (Own keys only, so "constructor" is not.) */
            owns(id) {
                return (typeof id === 'number' || typeof id === 'string') && Object.hasOwn(this.catalogue, id);
            },

            /**
             * Put an outfit in the shared format back on the canvas. Anything
             * that is not one of the user's pieces with proper numbers is
             * skipped; sizes, positions and the name are kept in range.
             *
             * @returns {{ loaded: number, skipped: number } | null} null if the data is not an outfit
             */
            load(outfit) {
                if (!outfit || typeof outfit !== 'object' || !Array.isArray(outfit.items)) {
                    return null;
                }

                const seen = new Set();
                const pieces = [];

                for (const item of outfit.items) {
                    if (!item || !this.owns(item.clothing_id)) {
                        continue;
                    }

                    const id = this.catalogue[item.clothing_id].id;

                    if (seen.has(id) || ![item.x, item.y, item.width, item.height].every(isNumber)) {
                        continue;
                    }

                    seen.add(id);

                    const piece = {
                        id,
                        x: 0,
                        y: 0,
                        width: clamp(item.width, MIN_SIZE, 100),
                        height: clamp(item.height, MIN_SIZE, 100),
                        z: isNumber(item.z_index) ? item.z_index : 0,
                    };

                    // Same rule as dragging: at least half the piece stays on the canvas.
                    this.move(piece, item.x, item.y);
                    pieces.push(piece);
                }

                this.placed = pieces;
                this.name = typeof outfit.name === 'string' ? outfit.name.slice(0, NAME_MAX) : '';
                this.selectedId = null;

                return { loaded: pieces.length, skipped: outfit.items.length - pieces.length };
            },

            // ---- Saved outfits (app database) -----------------------------

            /** Pieces of a saved outfit that are still in the closet, bottom layer first. */
            piecesIn(outfit) {
                return [...outfit.items]
                    .sort((a, b) => a.z_index - b.z_index)
                    .filter((item) => this.owns(item.clothing_id))
                    .map((item) => this.catalogue[item.clothing_id]);
            },

            async saveOutfit() {
                this.notice = null;

                if (this.placed.length === 0) {
                    this.notice = { type: 'error', text: 'Add at least one piece to the canvas first.' };

                    return;
                }

                if (this.name.trim() === '') {
                    this.notice = { type: 'error', text: 'Give your outfit a name first.' };
                    this.$refs.name?.focus();

                    return;
                }

                this.saving = true;

                try {
                    const response = await root.fetch(urls.store, {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                        },
                        body: JSON.stringify(this.payload()),
                    });
                    const body = await response.json().catch(() => ({}));

                    if (response.ok) {
                        this.saved = [body.outfit, ...this.saved];
                        this.openId = body.outfit.id;
                        this.notice = { type: 'success', text: body.message ?? 'Outfit saved.' };
                    } else {
                        this.notice = { type: 'error', text: this.problem(response.status, body) };
                    }
                } catch {
                    this.notice = { type: 'error', text: "Couldn't reach Veste. Check your connection and try again." };
                } finally {
                    this.saving = false;
                }
            },

            /** Put a saved outfit on the canvas. */
            openOutfit(outfit) {
                const result = this.load(outfit);

                this.openId = outfit.id;
                this.notice = result && result.skipped > 0
                    ? { type: 'error', text: `Opened ${outfit.name}. ${result.skipped} piece(s) are no longer in your closet.` }
                    : { type: 'success', text: `Opened ${outfit.name}.` };
            },

            async deleteOutfit(outfit) {
                if (!root.confirm(`Delete ${outfit.name}? This can't be undone.`)) {
                    return;
                }

                try {
                    const response = await root.fetch(urls.outfit.replace('__ID__', outfit.id), {
                        method: 'DELETE',
                        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                    });

                    if (!response.ok && response.status !== 404) {
                        this.notice = { type: 'error', text: this.problem(response.status, {}) };

                        return;
                    }

                    this.saved = this.saved.filter((o) => o.id !== outfit.id);

                    if (this.openId === outfit.id) {
                        this.openId = null;
                    }

                    this.notice = { type: 'success', text: `Deleted ${outfit.name}.` };
                } catch {
                    this.notice = { type: 'error', text: "Couldn't reach Veste. Check your connection and try again." };
                }
            },

            /** A plain-language reason a save or delete did not work. */
            problem(status, body) {
                if (status === 422 && body.errors) {
                    return Object.values(body.errors).flat()[0] ?? 'Check the outfit and try again.';
                }

                if (status === 419 || status === 401) {
                    return 'Your session ended. Reload the page and try again.';
                }

                if (status === 403) {
                    return 'You can only use pieces from your own closet.';
                }

                if (status === 429) {
                    return 'Too many saves at once. Wait a minute and try again.';
                }

                return 'Something went wrong. Please try again.';
            },

            // ---- Draft ----------------------------------------------------

            /** Keep the canvas in this browser, so a reload does not lose it. */
            storeDraft() {
                try {
                    root.localStorage.setItem(draftKey, JSON.stringify(this.payload()));
                } catch {
                    // Private windows and full storage: the canvas still works.
                }
            },

            restoreDraft() {
                try {
                    return this.load(JSON.parse(root.localStorage.getItem(draftKey) ?? 'null'));
                } catch {
                    // A broken draft is ignored rather than breaking the page.
                }
            },
        };
    }

    root.VesteMirror = mirror;

    if (typeof root.document !== 'undefined') {
        root.document.addEventListener('alpine:init', () => root.Alpine.data('mirror', mirror));
    }
})(globalThis);
