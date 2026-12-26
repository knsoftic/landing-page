// The page builder. The server keeps the website as one document; every change here edits that document,
// sends it, and shows the HTML that comes back. The controls are drawn from the field list in app/Builder/Schema.php.
(() => {
    const $ = (selector, root = document) => root.querySelector(selector);
    const data = JSON.parse($('#builder-data').textContent);
    const { schema, urls, icons } = data;
    const canvas = $('#canvas');
    const panel = $('#panel-body');
    const isPhone = () => window.matchMedia('(max-width: 767px)').matches;
    const copy = (value) => JSON.parse(JSON.stringify(value));

    let doc = data.document;
    let version = data.version;
    let images = data.images;
    let videos = data.videos;
    let pageId = doc.pages[0].id;
    let selected = null;
    let tab = 'add';
    let device = null; // follows the window until the person picks a size

    // Small helpers ---------------------------------------------------------------------------

    function el(tag, props = {}, ...children) {
        const node = document.createElement(tag);
        for (const [key, value] of Object.entries(props)) {
            if (value === undefined || value === null || value === false) continue;
            if (key.startsWith('on')) node.addEventListener(key.slice(2), value);
            else if (key in node && key !== 'list' && key !== 'form') node[key] = value;
            else node.setAttribute(key, value === true ? '' : value);
        }
        node.append(...children.flat().filter((child) => child !== null && child !== undefined && child !== false));
        return node;
    }

    function icon(path, size = 20, root = document) {
        const svg = root.createElementNS('http://www.w3.org/2000/svg', 'svg');
        for (const [key, value] of Object.entries({ viewBox: '0 0 24 24', width: size, height: size, fill: 'none', stroke: 'currentColor', 'stroke-width': 1.8, 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'aria-hidden': 'true' })) svg.setAttribute(key, value);
        const line = root.createElementNS('http://www.w3.org/2000/svg', 'path');
        line.setAttribute('d', path);
        svg.append(line);
        return svg;
    }

    const SIGNS = {
        up: 'M6 14l6-6 6 6', down: 'M6 10l6 6 6-6', copy: 'M8 8h12v12H8zM16 8V4H4v12h4', remove: 'M5 7h14M10 7V4h4v3M7 7l1 13h8l1-13',
        grip: 'M9 6h.01M15 6h.01M9 12h.01M15 12h.01M9 18h.01M15 18h.01', edit: 'M4 20l1-5L16 4l4 4L9 19zM14 6l4 4', parent: 'M12 19V6M6 12l6-6 6 6',
        add: 'M12 5v14M5 12h14', link: 'M10 14a4 4 0 0 0 6 0l3-3a4 4 0 0 0-6-6l-1 1M14 10a4 4 0 0 0-6 0l-3 3a4 4 0 0 0 6 6l1-1',
        bullets: 'M9 6h11M9 12h11M9 18h11M4.5 6h.01M4.5 12h.01M4.5 18h.01', numbers: 'M10 6h10M10 12h10M10 18h10M4 5l1.5-1v5M4 15h2.5L4 19h2.5',
    };

    function newId() {
        const letters = 'abcdefghijklmnopqrstuvwxyz0123456789';
        return Array.from(crypto.getRandomValues(new Uint8Array(8)), (n) => letters[n % 36]).join('');
    }

    function slugify(text) {
        return text.normalize('NFKD').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 40);
    }

    let toastTimer;
    function toast(text, action) {
        const box = $('#toast');
        box.replaceChildren(text, action ? el('button', { type: 'button', textContent: action.label, onclick: () => { box.hidden = true; action.run(); } }) : '');
        box.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => { box.hidden = true; }, 6000);
    }

    /** Shows a question. Resolves to the typed text or true, and to null when it is closed. */
    function ask({ title, text, input, ok = 'OK', cancel = 'Cancel', extra }) {
        return new Promise((resolve) => {
            const box = $('#ask');
            const field = input ? el('input', { type: 'text', id: 'ask-input', value: input.value || '', maxLength: input.max || 300, autocomplete: 'off' }) : null;
            box.replaceChildren(el('form', { method: 'dialog', onsubmit: () => resolve(field ? field.value.trim() : true) },
                el('h2', { id: 'ask-title', textContent: title }),
                text ? el('p', { textContent: text }) : null,
                extra || null,
                field ? el('label', { htmlFor: 'ask-input', textContent: input.label }) : null, field,
                el('div', { className: 'row' }, el('button', { type: 'submit', className: 'main', textContent: ok }),
                    cancel ? el('button', { type: 'button', textContent: cancel, onclick: () => box.close() }) : null)));
            // Also runs after an answer, but then the first one counts.
            box.onclose = () => resolve(null);
            box.showModal();
            field?.select();
        });
    }

    async function api(method, url, body) {
        const form = body instanceof FormData;
        const response = await fetch(url, {
            method,
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': $('meta[name=csrf-token]').content, ...(form || !body ? {} : { 'Content-Type': 'application/json' }) },
            body: form ? body : body && JSON.stringify(body),
        });
        const answer = await response.json().catch(() => null);
        if (!response.ok) {
            const first = answer?.errors && Object.values(answer.errors)[0]?.[0];
            throw Object.assign(new Error(first || answer?.message || 'The server did not answer.'), { status: response.status });
        }
        return answer;
    }

    // The document ------------------------------------------------------------------------------

    const page = () => doc.pages.find((item) => item.id === pageId) || doc.pages[0];

    function locate(id) {
        if (id === 'header' || id === 'footer') return { kind: id, node: doc[id] };
        const sections = page().sections;
        for (const [index, section] of sections.entries()) {
            if (section.id === id) return { kind: 'section', node: section, list: sections, index, section };
            for (const column of section.columns) {
                if (column.id === id) return { kind: 'column', node: column, section, column };
                const at = column.blocks.findIndex((block) => block.id === id);
                if (at >= 0) return { kind: 'block', node: column.blocks[at], list: column.blocks, index: at, section, column };
            }
        }
        return null;
    }

    function fieldsOf(place) {
        return place.kind === 'block' ? schema.blocks[place.node.type].fields : schema[place.kind];
    }

    function nameOf(place) {
        return place.kind === 'block' ? schema.blocks[place.node.type].label : { header: 'Header', footer: 'Footer', section: 'Section', column: 'Column' }[place.kind];
    }

    function renew(node) {
        node.id = newId();
        node.columns?.forEach(renew);
        node.blocks?.forEach(renew);
        return node;
    }

    // Undo --------------------------------------------------------------------------------------

    const snapshot = () => JSON.stringify({ doc, pageId });
    let history = [snapshot()];
    let at = 0;
    let lastKey = '';
    let lastTime = 0;

    /** Call after every change. Changes with the same key right after each other are one step for undo. */
    function changed(key = '') {
        const now = Date.now();
        if (key && key === lastKey && now - lastTime < 1500) {
            history[at] = snapshot();
        } else {
            history = history.slice(Math.max(0, at - 98), at + 1);
            history.push(snapshot());
            at = history.length - 1;
        }
        lastKey = key;
        lastTime = now;
        schedule();
    }

    function travel(step) {
        if (!history[at + step]) return;
        finishTyping();
        at += step;
        lastKey = '';
        const old = pageId;
        const state = JSON.parse(history[at]);
        doc = state.doc;
        pageId = state.pageId;
        if (selected && !locate(selected)) selected = null;
        schedule(0);
        if (old !== pageId) openPage(pageId);
        drawPages();
        drawPanel();
    }

    // Saving ------------------------------------------------------------------------------------

    let dirty = false;
    let saving = null;
    let stopped = false;
    let timer;

    function showState(text, bad = false) {
        const state = $('#state');
        state.textContent = text;
        state.classList.toggle('is-bad', bad);
        $('#undo').disabled = at === 0;
        $('#redo').disabled = at >= history.length - 1;
        const publish = $('#publish');
        publish.disabled = !data.changed;
        publish.textContent = data.changed ? 'Publish' : 'Published';
    }

    function schedule(delay = 300) {
        dirty = true;
        data.changed = true;
        showState('Saving');
        clearTimeout(timer);
        timer = setTimeout(save, delay);
    }

    function save() {
        saving ??= (async () => {
            while (dirty && !stopped) {
                dirty = false;
                const shown = pageId;
                try {
                    const answer = await api('PUT', urls.save, { document: doc, version, page: shown });
                    version = answer.version;
                    if (!dirty) {
                        doc = answer.document;
                        data.changed = answer.changed;
                        history[at] = snapshot();
                        syncs.forEach((sync) => sync());
                    }
                    if (shown === pageId) paint(answer);
                } catch (error) {
                    dirty = true;
                    await saveFailed(error);
                    return;
                }
            }
            showState('Saved');
        })().finally(() => { saving = null; });
        return saving;
    }

    async function saveFailed(error) {
        showState('Not saved', true);
        if (error.status === 409) {
            stopped = true;
            await ask({ title: 'Changed in another window', text: 'This website is open somewhere else too, and was changed there. Load it again to continue here.', ok: 'Load again', cancel: null });
            location.reload();
        } else if (error.status === 401 || error.status === 419) {
            stopped = true;
            await ask({ title: 'You are logged out', text: 'Log in again to continue. Everything up to the last “Saved” is safe.', ok: 'Log in', cancel: null });
            location.reload();
        } else if (error.status === 413 || error.status === 422) {
            toast(error.message);
        } else {
            clearTimeout(timer);
            timer = setTimeout(save, error.status === 429 ? 15000 : 4000);
        }
    }

    /** Waits until everything is on the server. */
    async function flush() {
        clearTimeout(timer);
        await saving;
        if (dirty) await save();
        return !dirty && !stopped;
    }

    window.addEventListener('beforeunload', (event) => {
        if (dirty && !stopped) event.preventDefault();
    });

    // The page in the middle --------------------------------------------------------------------

    let frame = null; // document inside the iframe
    let website = null;
    let bar = null;
    let line = null;
    let sources = new Map();
    let typing = null;
    let waiting = null;
    let holding = false;
    let focusNext = null;

    const PARTS = '[data-kind="header"], [data-kind="section"], [data-kind="footer"]';
    const inFrame = (id) => id && frame?.querySelector(`[data-id="${CSS.escape(id)}"]`);

    function openPage(id) {
        pageId = id;
        frame = null;
        canvas.src = `${urls.canvas}?page=${encodeURIComponent(id)}`;
    }

    canvas.addEventListener('load', () => {
        frame = canvas.contentDocument;
        website = frame?.getElementById('website');
        if (!website) {
            frame = null;
            return showState('The page could not be shown', true);
        }
        typing = waiting = null;
        sources = new Map([...website.querySelectorAll(PARTS)].map((part) => [part.dataset.id, part.outerHTML]));
        line = frame.createElement('div');
        line.id = 'edit-line';
        line.hidden = true;
        bar = frame.createElement('div');
        bar.id = 'edit-bar';
        bar.hidden = true;
        // The bar is drawn again on a press, so the page below cannot tell that the press was meant for it.
        bar.addEventListener('click', (event) => event.stopPropagation());
        frame.body.append(line, bar);
        frame.execCommand('defaultParagraphSeparator', false, 'p');
        listen();
        mark();
    });

    /** Puts new HTML on the page, but only the parts that differ, so videos and pictures do not blink. */
    function paint(answer) {
        if (!frame) return;
        if (typing) {
            waiting = answer;
            return;
        }
        const root = frame.documentElement;
        root.setAttribute('style', answer.style);
        root.lang = answer.language;
        root.dir = answer.direction;
        const fonts = $('[data-fonts]', frame);
        if (fonts.getAttribute('href') !== answer.fonts) fonts.setAttribute('href', answer.fonts);

        const next = frame.createElement('div');
        next.innerHTML = answer.html;
        const fresh = [...next.querySelectorAll(PARTS)];
        const old = [...website.querySelectorAll(PARTS)];
        const before = sources;
        sources = new Map(fresh.map((part) => [part.dataset.id, part.outerHTML]));
        if (fresh.length === old.length && fresh.every((part, i) => part.dataset.id === old[i].dataset.id)) {
            fresh.forEach((part, i) => {
                if (before.get(part.dataset.id) !== sources.get(part.dataset.id)) old[i].replaceWith(part);
            });
        } else {
            website.replaceChildren(...next.childNodes);
        }
        // Browsers start a video only when the page itself loads.
        for (const film of website.querySelectorAll('video[autoplay]')) {
            if (film.paused) { film.muted = true; film.play().catch(() => {}); }
        }
        mark();

        if (focusNext) {
            const { id, path } = focusNext;
            const target = path === null ? inFrame(id) : inFrame(id)?.querySelector(`[data-edit="${path}"]`);
            focusNext = null;
            if (path !== null && target) startTyping(target, true);
            target?.scrollIntoView({ block: 'nearest' });
        }
    }

    function listen() {
        frame.addEventListener('pointerdown', (event) => {
            if (event.pointerType !== 'mouse' || event.button !== 0) return;
            const text = event.target.closest('[data-edit]');
            // Editable before the press reaches the text, so the cursor lands where the person pressed.
            if (text && text !== typing) startTyping(text);
        });
        frame.addEventListener('click', (event) => {
            const target = event.target;
            if (target.closest('a, summary') && !target.closest('.top__menu summary')) event.preventDefault();

            const add = target.closest('[data-add-block]');
            if (add) {
                select(add.dataset.addBlock, false);
                return openTab('add');
            }
            if (target.closest('[data-add-section]')) {
                select(null);
                openTab('add');
                return $('#ready-sections')?.scrollIntoView();
            }

            select(target.closest('[data-id]')?.dataset.id ?? null);
            if (target.closest('.edit-empty')) return fillPicture(selected);
            const text = target.closest('[data-edit]');
            if (text && text !== typing) startTyping(text, true, event);
        });
        frame.addEventListener('focusout', () => setTimeout(() => {
            if (!holding && typing && frame.activeElement !== typing) finishTyping();
            else if (!holding && typing && !frame.hasFocus()) finishTyping();
        }));
        frame.addEventListener('input', () => {
            if (!typing) return;
            const place = locate(typing.closest('[data-id]').dataset.id);
            if (!place) return;
            const rich = typing.hasAttribute('data-rich');
            if (!typing.textContent.trim()) typing.replaceChildren();
            put(place.node, typing.dataset.edit, rich ? typing.innerHTML : typing.innerText);
            changed(`type:${selected}:${typing.dataset.edit}`);
            syncs.forEach((sync) => sync());
            placeBar();
        });
        frame.addEventListener('paste', (event) => {
            if (!typing) return;
            event.preventDefault();
            const text = event.clipboardData.getData('text/plain');
            frame.execCommand('insertText', false, isOneLine() ? text.replace(/\s+/g, ' ') : text);
        });
        frame.addEventListener('keydown', (event) => {
            if (!typing) return shortcuts(event);
            if (event.key === 'Escape') {
                event.preventDefault();
                return finishTyping();
            }
            if (event.key === 'Enter' && isOneLine()) {
                event.preventDefault();
                const place = locate(selected);
                const row = typing.dataset.edit.match(/^items\.(\d+)\.text$/);
                if (place?.node.type !== 'list' || !row) return finishTyping();
                const next = Number(row[1]) + 1;
                place.node.items.splice(next, 0, { text: '' });
                focusNext = { id: selected, path: `items.${next}.text` };
                finishTyping();
                changed();
                drawPanel();
            }
        });
        // A space inside a question would close it.
        frame.addEventListener('keyup', (event) => {
            if (event.key === ' ' && event.target.closest('summary')) event.preventDefault();
        });
        frame.addEventListener('scroll', placeBar, { passive: true });
        frame.addEventListener('load', placeBar, true);
        canvas.contentWindow.addEventListener('resize', placeBar);
    }

    function put(node, path, value) {
        const keys = path.split('.');
        const last = keys.pop();
        const owner = keys.reduce((part, key) => part?.[key], node);
        if (owner) owner[last] = value;
    }

    // Typing into the page ----------------------------------------------------------------------

    function isOneLine() {
        const place = locate(typing.closest('[data-id]').dataset.id);
        const keys = typing.dataset.edit.split('.');
        let field = fieldsOf(place).find((item) => item.key === keys[0]);
        if (keys.length === 3) field = field.fields.find((item) => item.key === keys[2]);
        return field.type === 'text';
    }

    function startTyping(text, focus = false, point = null) {
        finishTyping();
        typing = text;
        const rich = text.hasAttribute('data-rich');
        text.contentEditable = rich ? 'true' : 'plaintext-only';
        if (text.contentEditable !== 'plaintext-only' && !rich) text.contentEditable = 'true';
        const id = text.closest('[data-id]').dataset.id;
        if (selected !== id) select(id);
        else drawBar();
        if (!focus) return;
        text.focus();
        const range = (point && frame.caretRangeFromPoint?.(point.clientX, point.clientY)) || frame.createRange();
        if (!point || !text.contains(range.startContainer)) {
            range.selectNodeContents(text);
            range.collapse(false);
        }
        frame.getSelection().removeAllRanges();
        frame.getSelection().addRange(range);
    }

    function finishTyping() {
        if (!typing) return;
        const text = typing;
        typing = null;
        text.removeAttribute('contenteditable');
        text.blur();
        drawBar();
        if (waiting) {
            const answer = waiting;
            waiting = null;
            paint(answer);
        }
        if (locate(selected)?.kind) drawPanel();
    }

    async function format(command) {
        if (command !== 'link') {
            frame.execCommand(command);
            return;
        }
        const selection = frame.getSelection();
        if (!selection.rangeCount) return;
        const range = selection.getRangeAt(0).cloneRange();
        const parent = range.startContainer.parentElement?.closest('a');
        if (range.collapsed && !parent) return toast('Mark some words first, then add the link.');
        holding = true;
        const link = await ask({ title: 'Link', input: { label: 'Address, page (/about), email or phone number. Empty removes the link.', value: parent?.getAttribute('href') || '' }, ok: 'Save' });
        holding = false;
        if (!typing) return;
        typing.focus();
        if (parent) range.selectNodeContents(parent);
        selection.removeAllRanges();
        selection.addRange(range);
        if (link === '') frame.execCommand('unlink');
        else if (link) frame.execCommand('createLink', false, /^(https?:|mailto:|tel:|\/|#)/i.test(link) || !link.includes('.') || link.includes('@') ? link : `https://${link}`);
    }

    // Selecting ---------------------------------------------------------------------------------

    function select(id, open = true) {
        if (typing && typing.closest('[data-id]').dataset.id !== id) finishTyping();
        selected = id;
        mark();
        if (!open) return;
        if (id === 'header' || id === 'footer') tab = id;
        else tab = id ? 'part' : (tab === 'part' ? 'add' : tab);
        drawPanel();
    }

    function mark() {
        if (!frame) return;
        frame.querySelectorAll('.edit-selected').forEach((node) => node.classList.remove('edit-selected'));
        inFrame(selected)?.classList.add('edit-selected');
        drawBar();
    }

    function drawBar() {
        if (!frame) return;
        const place = selected && locate(selected);
        bar.hidden = !place || !inFrame(selected);
        if (bar.hidden) return;

        const button = (label, sign, run, extra = {}) => {
            const node = frame.createElement('button');
            node.type = 'button';
            node.title = label;
            node.setAttribute('aria-label', label);
            node.append(typeof sign === 'string' && SIGNS[sign] ? icon(SIGNS[sign], 18, frame) : sign);
            // Keeps the cursor in the text while a format button is pressed.
            node.addEventListener('mousedown', (event) => event.preventDefault());
            node.addEventListener('click', run);
            Object.assign(node, extra);
            return node;
        };
        const row = (...children) => {
            const node = frame.createElement('div');
            node.append(...children.filter(Boolean));
            return node;
        };
        const name = frame.createElement('span');
        name.textContent = nameOf(place);

        const parts = [row(
            place.kind === 'block' || place.kind === 'column'
                ? button(`Select the ${place.kind === 'block' ? 'column' : 'section'} around it`, 'parent', () => select(place.kind === 'block' ? place.column.id : place.section.id)) : null,
            name,
            button('Settings', 'edit', () => { select(selected); openSheet(); }, { className: 'only-phone' }),
            ...(place.list ? [
                button('Move up', 'up', () => shift(-1), { disabled: !canShift(-1) }),
                button('Move down', 'down', () => shift(1), { disabled: !canShift(1) }),
                button('Duplicate', 'copy', duplicate),
                button('Delete', 'remove', remove),
            ] : []),
        )];
        if (place.list) {
            const grip = button('Drag to move', 'grip', () => {}, { className: 'grip' });
            grip.addEventListener('pointerdown', dragPlaced);
            parts[0].prepend(grip);
        }
        if (typing?.hasAttribute('data-rich')) {
            const letter = (tag, text) => Object.assign(frame.createElement(tag), { textContent: text });
            parts.push(row(
                button('Bold', letter('b', 'B'), () => format('bold')),
                button('Italic', letter('i', 'I'), () => format('italic')),
                button('Underline', letter('u', 'U'), () => format('underline')),
                button('Link', 'link', () => format('link')),
                button('List', 'bullets', () => format('insertUnorderedList')),
                button('Numbered list', 'numbers', () => format('insertOrderedList')),
            ));
        }
        bar.replaceChildren(...parts);
        placeBar();
    }

    function placeBar() {
        const target = inFrame(selected);
        if (!bar || bar.hidden || !target) return;
        const box = target.getBoundingClientRect();
        const view = canvas.contentWindow;
        const top = Math.min(Math.max(box.top - bar.offsetHeight - 6, 6), Math.max(6, box.bottom - 6));
        const left = Math.min(Math.max(box.left, 6), view.innerWidth - bar.offsetWidth - 18);
        bar.style.top = `${top + view.scrollY}px`;
        bar.style.left = `${Math.max(6, left)}px`;
    }

    // Moving, copying, deleting ------------------------------------------------------------------

    function neighbours(place) {
        return place.kind === 'section' ? null : place.section.columns;
    }

    function canShift(step) {
        const place = locate(selected);
        if (place.list[place.index + step]) return true;
        const columns = neighbours(place);
        return Boolean(columns?.[columns.indexOf(place.column) + step]);
    }

    function shift(step) {
        const place = locate(selected);
        const [node] = place.list.splice(place.index, 1);
        if (place.index + step >= 0 && place.index + step <= place.list.length) {
            place.list.splice(place.index + step, 0, node);
        } else {
            const columns = neighbours(place);
            const target = columns[columns.indexOf(place.column) + step].blocks;
            target.splice(step > 0 ? 0 : target.length, 0, node);
        }
        focusNext = { id: node.id, path: null };
        changed();
    }

    function duplicate() {
        const place = locate(selected);
        const node = renew(copy(place.node));
        if (node.anchor) node.anchor = '';
        place.list.splice(place.index + 1, 0, node);
        selected = node.id;
        focusNext = { id: node.id, path: null };
        changed();
        drawPanel();
    }

    function remove() {
        const place = locate(selected);
        if (!place?.list) return;
        finishTyping();
        place.list.splice(place.index, 1);
        select(null);
        changed();
        toast(`${nameOf(place)} deleted.`, { label: 'Undo', run: () => travel(-1) });
    }

    /** Puts a new part next to the selected one, or where it was dropped. */
    function insert(node, target = null) {
        finishTyping();
        const place = selected && locate(selected);
        let { list, index } = target || {};
        if (!list && node.columns) {
            list = page().sections;
            index = place?.section ? list.indexOf(place.section) + 1 : list.length;
        } else if (!list) {
            const column = place?.column || place?.section?.columns[0] || page().sections.at(-1)?.columns[0];
            if (column) {
                list = column.blocks;
                index = place?.kind === 'block' ? place.index + 1 : list.length;
            } else {
                const section = renew(copy(data.sections['blank-1'].section));
                page().sections.push(section);
                list = section.columns[0].blocks;
                index = 0;
            }
        }
        if (node.anchor && page().sections.some((section) => section.anchor === node.anchor)) node.anchor = '';
        list.splice(index, 0, node);
        focusNext = { id: node.id, path: null };
        select(node.id);
        changed();
        closeSheet();
    }

    function newBlock(type) {
        const node = { id: newId(), type };
        schema.blocks[type].fields.forEach((field) => { node[field.key] = copy(field.default); });
        return node;
    }

    const newSection = (key) => renew(copy(data.sections[key].section));

    // Dragging ----------------------------------------------------------------------------------

    function dropPlace(x, y, kind) {
        const boxes = (nodes) => nodes.map((node) => node.getBoundingClientRect());
        const pick = (list, all, area) => {
            const index = all.findIndex((box) => y < box.top + box.height / 2);
            const found = index < 0 ? all.length : index;
            const height = all.length ? (found < all.length ? all[found].top - 4 : all.at(-1).bottom + 4) : area.top + 6;
            return { list, index: found, top: height, left: area.left, width: area.width };
        };
        if (kind === 'section') {
            const area = $('#content', frame).getBoundingClientRect();
            return pick(page().sections, boxes([...frame.querySelectorAll('[data-kind="section"]')]), area);
        }
        const column = frame.elementsFromPoint(x, y).map((node) => node.closest('[data-kind="column"]')).find(Boolean);
        const place = column && locate(column.dataset.id);
        return place ? pick(place.node.blocks, boxes([...column.querySelectorAll('[data-kind="block"]')]), column.getBoundingClientRect()) : null;
    }

    function showLine(target) {
        line.hidden = !target;
        if (!target) return;
        line.style.top = `${target.top + canvas.contentWindow.scrollY}px`;
        line.style.left = `${target.left}px`;
        line.style.width = `${target.width}px`;
    }

    /** Follows the pointer until it is released. "toPage" turns its position into one on the page. */
    function follow(event, holder, kind, toPage, drop) {
        const view = canvas.contentWindow;
        let point = toPage(event);
        let target = null;
        holder.setPointerCapture(event.pointerId);
        frame.documentElement.classList.add('edit-dragging');

        const update = () => {
            const inside = point.x >= 0 && point.y >= 0 && point.x < view.innerWidth && point.y < view.innerHeight;
            target = inside ? dropPlace(point.x, point.y, kind) : null;
            showLine(target);
        };
        const move = (next) => {
            point = toPage(next);
            update();
        };
        const roll = setInterval(() => {
            const speed = point.x < 0 ? 0 : point.y < 70 ? -14 : point.y > view.innerHeight - 70 ? 14 : 0;
            if (!speed) return;
            view.scrollBy({ top: speed, behavior: 'instant' });
            update();
        }, 16);
        const stop = (last) => {
            clearInterval(roll);
            ['pointermove', 'pointerup', 'pointercancel'].forEach((name) => holder.removeEventListener(name, name === 'pointermove' ? move : stop));
            frame?.documentElement.classList.remove('edit-dragging');
            line.hidden = true;
            drop(last.type === 'pointerup' ? target : null);
        };
        holder.addEventListener('pointermove', move);
        holder.addEventListener('pointerup', stop);
        holder.addEventListener('pointercancel', stop);
        update();
    }

    /** Moves the selected part with the handle in its bar. */
    function dragPlaced(event) {
        event.preventDefault();
        finishTyping();
        const place = locate(selected);
        follow(event, bar.querySelector('.grip'), place.kind, (at) => ({ x: at.clientX, y: at.clientY }), (target) => {
            if (!target) return;
            const same = target.list === place.list;
            if (same && (target.index === place.index || target.index === place.index + 1)) return;
            place.list.splice(place.index, 1);
            target.list.splice(same && target.index > place.index ? target.index - 1 : target.index, 0, place.node);
            focusNext = { id: place.node.id, path: null };
            changed();
        });
    }

    /** Lets a button of the panel be dragged onto the page. With a finger a press is enough. */
    function draggable(button, kind, make) {
        let moved = false;
        button.addEventListener('pointerdown', (start) => {
            moved = false;
            if (start.pointerType === 'touch' || start.button !== 0) return;
            const watch = (event) => {
                if (Math.hypot(event.clientX - start.clientX, event.clientY - start.clientY) < 6 || !frame) return;
                leave();
                moved = true;
                finishTyping();
                const ghost = el('div', { className: 'ghost', textContent: button.textContent });
                document.body.append(ghost);
                const toPage = (at) => {
                    ghost.style.transform = `translate(${at.clientX + 14}px, ${at.clientY + 10}px)`;
                    const box = canvas.getBoundingClientRect();
                    const scale = box.width / canvas.offsetWidth;
                    return { x: (at.clientX - box.left) / scale, y: (at.clientY - box.top) / scale };
                };
                follow(event, button, kind, toPage, (target) => {
                    ghost.remove();
                    if (target) insert(make(), target);
                });
            };
            const leave = () => ['pointermove', 'pointerup', 'pointercancel'].forEach((name) => button.removeEventListener(name, name === 'pointermove' ? watch : leave));
            button.addEventListener('pointermove', watch);
            button.addEventListener('pointerup', leave);
            button.addEventListener('pointercancel', leave);
            button.setPointerCapture(start.pointerId);
        });
        // Releasing the mouse after dragging also counts as a press on the button.
        button.addEventListener('click', (event) => {
            if (moved) event.stopImmediatePropagation();
            moved = false;
        }, true);
        return button;
    }

    // Controls ----------------------------------------------------------------------------------

    let syncs = [];
    let count = 0;
    const COLOR_NAMES = { '': 'Automatic', $accent: 'Main color', $background: 'Background', $surface: 'Cards', $text: 'Text color' };

    /** One control. "owner" finds the current values, because the document is replaced after every save. */
    function control(field, owner, key, redraw = drawPanel) {
        const id = `field-${++count}`;
        const value = owner()[field.key] ?? field.default;
        const set = (next, again = false) => {
            const target = owner();
            if (!target) return;
            target[field.key] = next;
            changed(`${key}.${field.key}`);
            if (again) redraw();
        };
        const wrap = (...children) => el('div', { className: `field field--${field.type}` }, ...children, field.hint ? el('p', { className: 'hint', id: `${id}-hint`, textContent: field.hint }) : null);
        const label = () => el('label', { htmlFor: id, textContent: field.label });
        const group = (...children) => {
            const box = wrap(el('span', { className: 'label', id, textContent: field.label }), ...children);
            box.setAttribute('role', 'group');
            box.setAttribute('aria-labelledby', id);
            return box;
        };
        const described = field.hint ? `${id}-hint` : null;

        switch (field.type) {
            case 'text':
            case 'area': {
                const input = el(field.type === 'area' ? 'textarea' : 'input', { id, value, maxLength: field.max, 'aria-describedby': described, dir: 'auto', oninput: (event) => set(event.target.value) });
                if (field.type === 'area') input.rows = 3;
                else input.type = 'text';
                // Follows what is typed on the page itself.
                syncs.push(() => { if (document.activeElement !== input) input.value = owner()?.[field.key] ?? ''; });
                return wrap(label(), input);
            }

            case 'link': {
                const error = el('p', { className: 'field__error', textContent: 'This is not a link that works.', hidden: true });
                const input = el('input', { id, type: 'text', value, list: 'link-list', placeholder: '/about, #contact, example.com or +92 300…', autocomplete: 'off', oninput: (event) => set(event.target.value), onblur: () => sync() });
                input.setAttribute('list', 'link-list');
                const sync = () => {
                    const real = owner()?.[field.key];
                    if (real === undefined || dirty) return;
                    if (document.activeElement !== input && real) input.value = real;
                    error.hidden = !(input.value.trim() && !real && document.activeElement !== input);
                };
                syncs.push(sync);
                return wrap(label(), input, error);
            }

            case 'pixel': {
                const error = el('p', { className: 'field__error', id: `${id}-error`, textContent: 'This is not a Pixel ID. It has 20 letters and numbers.', hidden: true });
                const input = el('input', { id, type: 'text', value, autocomplete: 'off', spellcheck: false, dir: 'ltr', 'aria-describedby': `${described} ${error.id}`, oninput: (event) => set(event.target.value), onblur: () => sync() });
                // The server answers with the ID only, also when somebody pastes the whole code.
                const sync = () => {
                    const real = owner()?.[field.key];
                    if (real === undefined || dirty) return;
                    if (document.activeElement !== input && real) input.value = real;
                    error.hidden = !(input.value.trim() && !real && document.activeElement !== input);
                };
                syncs.push(sync);
                return wrap(label(), input, error);
            }

            case 'moment': {
                // Kept in UTC, shown in the time of the person.
                const local = value ? new Date(new Date(value).getTime() - new Date(value).getTimezoneOffset() * 60000).toISOString().slice(0, 16) : '';
                return wrap(label(), el('input', { id, type: 'datetime-local', value: local, onchange: (event) => set(event.target.value ? `${new Date(event.target.value).toISOString().slice(0, 16)}Z` : '') }));
            }

            case 'category':
                return wrap(label(), el('select', { id, onchange: (event) => set(event.target.value) }, Object.entries({ '': 'All products', ...data.categories }).map(([name, text]) => el('option', { value: name, textContent: text, selected: name === value }))));

            case 'toggle':
                return wrap(el('label', { className: 'switch' }, el('input', { id, type: 'checkbox', checked: value, onchange: (event) => set(event.target.checked) }), el('span', { textContent: field.label })));

            case 'range': {
                const out = el('output', { textContent: value + field.unit });
                return wrap(el('div', { className: 'field__top' }, label(), out),
                    el('input', { id, type: 'range', min: field.min, max: field.max, value, oninput: (event) => { out.textContent = event.target.value + field.unit; set(Number(event.target.value)); } }));
            }

            case 'select': {
                const options = Object.entries(field.options);
                if (options.length > 4 || options.some(([, text]) => text.length > 12) || options.map(([, text]) => text).join('').length > 26) {
                    return wrap(label(), el('select', { id, onchange: (event) => set(event.target.value) }, options.map(([name, text]) => el('option', { value: name, textContent: text, selected: name === value }))));
                }
                return group(el('div', { className: 'choices' }, options.map(([name, text]) => el('label', {},
                    el('input', { type: 'radio', name: id, checked: name === value, onchange: () => set(name) }), el('span', { textContent: text })))));
            }

            case 'hex': {
                const text = el('input', { type: 'text', value, maxLength: 7, 'aria-label': `${field.label} as code`, oninput: (event) => /^#[0-9a-f]{6}$/i.test(event.target.value) && apply(event.target.value) });
                const well = el('input', { id, type: 'color', value, oninput: (event) => apply(event.target.value) });
                const apply = (next) => {
                    if (text !== document.activeElement) text.value = next;
                    well.value = next;
                    frame?.documentElement.style.setProperty(`--${field.key}`, next);
                    set(next);
                };
                return wrap(label(), el('div', { className: 'hex' }, well, text));
            }

            case 'color': {
                const own = value.startsWith('#');
                const pick = (name) => el('button', { type: 'button', className: 'swatch', title: COLOR_NAMES[name], 'aria-label': COLOR_NAMES[name], 'aria-pressed': String(value === name), style: name ? `background:${doc.theme[name.slice(1)]}` : '', textContent: name ? '' : 'Auto', onclick: () => set(name, true) });
                return group(el('div', { className: 'swatches' }, Object.keys(COLOR_NAMES).map(pick),
                    el('label', { className: 'swatch swatch--own', title: 'Own color', 'aria-pressed': String(own), style: own ? `background:${value}` : '' },
                        el('span', { className: 'visually-hidden', textContent: 'Own color' }), own ? null : icon(SIGNS.add, 16),
                        el('input', { type: 'color', value: own ? value : doc.theme.accent, oninput: (event) => { event.target.parentNode.style.background = event.target.value; set(event.target.value); }, onchange: () => redraw() }))));
            }

            case 'icon':
                return group(el('div', { className: 'icons' }, Object.entries(field.options).map(([name, text]) =>
                    el('button', { type: 'button', title: text, 'aria-label': text, 'aria-pressed': String(name === value), onclick: () => set(name, true) }, icon(icons[name], 22)))));

            case 'image':
                return group(value
                    ? el('div', { className: 'picked' }, el('img', { src: small(value), alt: '' }), el('div', {},
                        el('button', { type: 'button', textContent: 'Change', onclick: async () => { const [next] = await pickPictures() || []; if (next) set(next, true); } }),
                        el('button', { type: 'button', textContent: 'Remove', onclick: () => set('', true) })))
                    : el('button', { type: 'button', className: 'wide', textContent: 'Choose a picture', onclick: async () => { const [next] = await pickPictures() || []; if (next) set(next, true); } }));

            case 'video': {
                const choose = async () => { const next = await pickVideo(); if (next) set(next, true); };
                return group(value
                    ? el('div', { className: 'picked' }, el('img', { src: poster(value), alt: '' }), el('div', {},
                        el('button', { type: 'button', textContent: 'Change', onclick: choose }),
                        el('button', { type: 'button', textContent: 'Remove', onclick: () => set('', true) })))
                    : el('button', { type: 'button', className: 'wide', textContent: 'Choose a video', onclick: choose }));
            }

            case 'rich':
                return group(el('p', { className: 'hint', textContent: 'Write on the page itself. Mark words to make them bold or to add a link.' }),
                    el('button', { type: 'button', className: 'wide', textContent: 'Write on the page', onclick: () => { closeSheet(); const text = inFrame(selected)?.querySelector('[data-rich]'); if (text) { canvas.focus(); startTyping(text, true); } } }));

            case 'items':
                return itemsControl(field, owner, key, group, set, redraw);
        }
        throw new Error(`Unknown field type ${field.type}`);
    }

    function itemsControl(field, owner, key, group, set, redraw) {
        const list = owner()[field.key] ?? [];
        const change = (next) => set(next, true);
        const rows = list.map((item, index) => {
            const name = `${field.label} ${index + 1}`;
            const button = (text, sign, run, disabled) => el('button', { type: 'button', title: text, 'aria-label': `${text}: ${name}`, disabled, onclick: run }, icon(SIGNS[sign], 16));
            const move = (step) => { const next = [...owner()[field.key]]; next.splice(index + step, 0, next.splice(index, 1)[0]); change(next); };
            return el('li', {},
                el('div', { className: 'item__top' }, el('span', { textContent: index + 1 }),
                    button('Move up', 'up', () => move(-1), index === 0),
                    button('Move down', 'down', () => move(1), index === list.length - 1),
                    button('Delete', 'remove', () => change(owner()[field.key].filter((_, i) => i !== index)))),
                field.fields.map((part) => control(part, () => owner()?.[field.key]?.[index], `${key}.${field.key}.${index}`, redraw)));
        });
        const blank = () => Object.fromEntries(field.fields.map((part) => [part.key, copy(part.default)]));
        const pictures = field.fields[0].type === 'image';
        const full = list.length >= field.max;
        return group(rows.length ? el('ol', { className: 'items' }, rows) : null,
            el('button', {
                type: 'button', className: 'wide', textContent: full ? `No more than ${field.max}` : pictures ? 'Add pictures' : 'Add', disabled: full,
                onclick: async () => {
                    const added = pictures ? (await pickPictures(true) || []).map((src) => ({ ...blank(), src })) : [blank()];
                    if (added.length) change([...owner()[field.key], ...added].slice(0, field.max));
                },
            }));
    }

    function controls(fields, owner, key) {
        return fields.filter((field) => !field.needs?.some((need) => !owner()[need])).map((field) => control(field, owner, key));
    }

    // The panel ---------------------------------------------------------------------------------

    const TITLES = { add: 'Add', outline: 'Outline', pages: 'Pages', header: 'Header', footer: 'Footer', design: 'Design', pictures: 'Pictures', settings: 'Settings' };

    const PANELS = {
        add() {
            const place = selected && locate(selected);
            return [
                el('p', { className: 'hint', textContent: `${place?.column ? 'Press to add below the selected part' : 'Press to add'}${window.matchMedia('(pointer: coarse)').matches ? '.' : ', or drag it to its place on the page.'}` }),
                el('div', { className: 'blocks' }, Object.entries(schema.blocks).map(([type, block]) =>
                    draggable(el('button', { type: 'button', onclick: () => insert(newBlock(type)) }, icon(block.icon, 24), el('span', { textContent: block.label })), 'block', () => newBlock(type)))),
                el('h3', { id: 'ready-sections', textContent: 'Ready sections' }),
                el('div', { className: 'ready' }, Object.entries(data.sections).map(([key, preset]) =>
                    draggable(el('button', { type: 'button', onclick: () => insert(newSection(key)) }, sketch(preset.section), el('span', { textContent: preset.label })), 'section', () => newSection(key)))),
            ];
        },
        part() {
            const place = locate(selected);
            if (!place) return PANELS.add();
            const id = selected;
            const trail = [place.section, place.column, place.kind === 'block' ? place.node : null].filter(Boolean);
            return [
                el('nav', { className: 'trail', 'aria-label': 'Where it is' }, trail.map((node) => el('button', { type: 'button', textContent: nameOf(locate(node.id)), 'aria-current': node.id === id ? 'true' : null, onclick: () => select(node.id) }))),
                place.kind === 'section' ? el('div', { className: 'trail' }, place.section.columns.map((column, i) => el('button', { type: 'button', textContent: `Column ${i + 1}`, onclick: () => select(column.id) }))) : null,
                ...controls(fieldsOf(place), () => locate(id)?.node, id),
                place.kind === 'section' ? el('button', { type: 'button', className: 'danger wide', textContent: 'Delete this section', onclick: remove }) : null,
            ];
        },
        outline() {
            const words = (node) => (node.text || node.items?.[0]?.text || node.name || node.address || (node.html || '').replace(/<[^>]*>/g, ' ') || '').trim().slice(0, 40);
            const row = (node, text) => el('button', { type: 'button', 'aria-current': node.id === selected ? 'true' : null, textContent: text, onclick: () => { select(node.id); inFrame(node.id)?.scrollIntoView({ block: 'center' }); } });
            return [page().sections.length ? el('ol', { className: 'outline' }, page().sections.map((section, i) => el('li', {},
                row(section, `Section ${i + 1}${section.anchor ? ` (${section.anchor})` : ''}`),
                el('ul', {}, section.columns.flatMap((column) => column.blocks).map((block) => el('li', {}, row(block, [schema.blocks[block.type].label, words(block)].filter(Boolean).join(': '))))))))
                : el('p', { className: 'hint', textContent: 'This page is empty.' })];
        },
        pages() {
            const current = page();
            const index = doc.pages.indexOf(current);
            return [
                el('ol', { className: 'pages' }, doc.pages.map((item) => el('li', {}, el('button', { type: 'button', 'aria-current': item.id === pageId ? 'true' : null, onclick: () => goTo(item.id) },
                    el('strong', { textContent: item.title || 'No name' }), el('small', { textContent: `/${item.slug}` }))))),
                el('button', { type: 'button', className: 'main wide', textContent: 'New page', disabled: doc.pages.length >= 20, onclick: addPage }),
                el('h3', { textContent: `Page “${current.title || 'No name'}”` }),
                ...controls(schema.page, page, `page:${current.id}`),
                index > 0 ? slugControl(current) : null,
                index > 0 ? el('button', { type: 'button', className: 'danger wide', textContent: 'Delete this page', onclick: removePage }) : null,
            ];
        },
        header: () => controls(schema.header, () => doc.header, 'header'),
        footer: () => controls(schema.footer, () => doc.footer, 'footer'),
        design: () => [
            el('h3', { textContent: 'Ready colors' }),
            el('div', { className: 'palettes' }, Object.entries(data.palettes).map(([name, colors]) =>
                el('button', { type: 'button', 'aria-pressed': String(Object.entries(colors).every(([key, value]) => doc.theme[key] === value)), onclick: () => { Object.assign(doc.theme, colors); changed(); drawPanel(); } },
                    el('span', { className: 'palette' }, Object.values(colors).map((color) => el('i', { style: `background:${color}` }))), name))),
            ...controls(schema.theme, () => doc.theme, 'theme'),
        ],
        pictures: () => [
            uploadButton(drawPanel),
            images.length ? el('div', { className: 'pictures' }, images.map((image) => el('div', {}, el('img', { src: image.small, alt: '', loading: 'lazy' }),
                el('button', { type: 'button', title: 'Delete', 'aria-label': 'Delete this picture', onclick: () => deletePicture(image) }, icon(SIGNS.remove, 16)))))
                : el('p', { className: 'hint', textContent: 'You have no pictures yet.' }),
            el('h3', { textContent: 'Videos' }),
            videoButton(() => drawPanel()),
            videos.length ? el('div', { className: 'pictures' }, videos.map((video) => el('div', {}, el('img', { src: video.poster, alt: '', loading: 'lazy' }),
                el('button', { type: 'button', title: 'Delete', 'aria-label': 'Delete this video', onclick: () => deleteVideo(video) }, icon(SIGNS.remove, 16)))))
                : null,
        ],
        settings: () => [
            ...controls(schema.settings, () => doc.settings, 'settings'),
            el('h3', { textContent: 'Start over' }),
            el('p', { className: 'hint', textContent: data.published ? 'Drops every change since you last published.' : 'Deletes this draft, so you can choose another design.' }),
            el('button', { type: 'button', className: 'danger wide', textContent: data.published ? 'Drop my changes' : 'Delete the draft', onclick: discard }),
        ],
    };

    function drawPanel() {
        const scroll = panel.scrollTop;
        const same = panel.dataset.tab === tab + (tab === 'part' ? selected : '');
        // Keeps the keyboard where it was when the same panel is drawn again.
        const focused = same && panel.contains(document.activeElement) ? [...panel.querySelectorAll('button, input, select, textarea')].indexOf(document.activeElement) : -1;
        syncs = [];
        count = 0;
        const place = tab === 'part' && locate(selected);
        $('#panel-title').textContent = place ? nameOf(place) : TITLES[tab] ?? TITLES.add;
        panel.replaceChildren(...PANELS[tab]().filter(Boolean));
        panel.dataset.tab = tab + (tab === 'part' ? selected : '');
        panel.scrollTop = same ? scroll : 0;
        if (focused >= 0) panel.querySelectorAll('button, input, select, textarea')[focused]?.focus();
        document.querySelectorAll('[data-tab-button]').forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.tabButton === tab)));
        drawLinks();
    }

    function openTab(name) {
        tab = name;
        if (name === 'header' || name === 'footer') {
            selected = name;
            mark();
            inFrame(name)?.scrollIntoView({ block: 'nearest' });
        }
        drawPanel();
        openSheet();
    }

    const openSheet = () => document.body.classList.add('sheet-open');
    const closeSheet = () => document.body.classList.remove('sheet-open');

    /** A tiny drawing of a ready section. */
    function sketch(section) {
        const colors = { $accent: 'dark', $surface: 'light', $text: 'dark' };
        return el('span', { className: `sketch sketch--${section.layout} ${colors[section.background] || ''}`, 'aria-hidden': 'true' }, section.columns.map((column) =>
            el('span', { className: `${colors[column.background] || ''} ${column.align === 'center' ? 'center' : ''}` }, column.blocks.length ? column.blocks.slice(0, 4).map((block) => el('i', { className: `s-${block.type}` })) : el('i', { className: 's-empty' }))));
    }

    function drawLinks() {
        const anchors = page().sections.filter((section) => section.anchor).map((section) => `#${section.anchor}`);
        $('#link-list').replaceChildren(...doc.pages.map((item) => el('option', { value: `/${item.slug}`, textContent: item.title })), ...anchors.map((value) => el('option', { value })), ...data.shop.map(([value, textContent]) => el('option', { value, textContent })));
    }

    // Pages -------------------------------------------------------------------------------------

    function drawPages() {
        $('#page-select').replaceChildren(...doc.pages.map((item) => el('option', { value: item.id, textContent: item.title || 'No name', selected: item.id === pageId })));
    }

    async function goTo(id) {
        if (id === pageId) return;
        finishTyping();
        await flush();
        selected = null;
        openPage(id);
        if (tab === 'part') tab = 'add';
        drawPages();
        drawPanel();
    }

    function freeSlug(text, own = null) {
        const start = slugify(text) || 'page';
        const taken = [...doc.pages.filter((item) => item !== own).map((item) => item.slug), ...data.reserved];
        let slug = start;
        for (let number = 2; taken.includes(slug); number++) slug = `${start}-${number}`;
        return slug;
    }

    async function addPage() {
        const title = await ask({ title: 'New page', input: { label: 'Name of the page, for example Prices', max: 60 }, ok: 'Create' });
        if (!title) return;
        const item = { id: newId(), slug: freeSlug(title), title, description: '', sections: [] };
        doc.pages.push(item);
        if (doc.header.links.length < 10) doc.header.links.push({ text: title.slice(0, 40), link: `/${item.slug}` });
        changed();
        await goTo(item.id);
        toast(`“${title}” is in the menu too. You can change that under Header.`);
    }

    async function removePage() {
        const current = page();
        if (!await ask({ title: `Delete “${current.title}”?`, text: 'The page and everything on it goes away. Links to it are removed from the menu.', ok: 'Delete' })) return;
        const address = `/${current.slug}`;
        doc.pages = doc.pages.filter((item) => item.id !== current.id);
        doc.header.links = doc.header.links.filter((item) => item.link !== address);
        doc.footer.links = doc.footer.links.filter((item) => item.link !== address);
        pageId = doc.pages[0].id;
        selected = null;
        changed();
        await flush();
        openPage(pageId);
        drawPages();
        drawPanel();
        toast('Page deleted.', { label: 'Undo', run: () => travel(-1) });
    }

    function slugControl(current) {
        const id = current.id;
        return el('div', { className: 'field' }, el('label', { htmlFor: 'page-slug', textContent: 'Address of the page' }),
            el('div', { className: 'slug' }, el('span', { textContent: '/' }), el('input', {
                id: 'page-slug', type: 'text', value: current.slug, maxLength: 40, autocapitalize: 'none', spellcheck: false,
                onchange: (event) => {
                    const item = doc.pages.find((other) => other.id === id);
                    const old = `/${item.slug}`;
                    item.slug = freeSlug(event.target.value, item);
                    event.target.value = item.slug;
                    // Links to the old address follow along.
                    const follow = (part) => {
                        if (Array.isArray(part)) return part.forEach(follow);
                        if (!part || typeof part !== 'object') return;
                        for (const [key, value] of Object.entries(part)) {
                            if (typeof value !== 'string') follow(value);
                            else if (/link/i.test(key) && value === old) part[key] = `/${item.slug}`;
                            else if (key === 'html') part[key] = value.replaceAll(`href="${old}"`, `href="/${item.slug}"`);
                        }
                    };
                    follow(doc);
                    changed();
                    drawPanel();
                },
            })));
    }

    // Pictures ----------------------------------------------------------------------------------

    const small = (url) => url.replace('.webp', '-s.webp');

    /** Makes the picture smaller before it is sent. This also turns photos from phones the right way up. */
    async function shrink(file) {
        const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' }).catch(() => null);
        if (!bitmap) throw new Error(`“${file.name}” does not work here. Use a JPG, PNG or WebP picture.`);
        const scale = Math.min(1, 1800 / Math.max(bitmap.width, bitmap.height));
        const sheet = el('canvas', { width: Math.max(1, Math.round(bitmap.width * scale)), height: Math.max(1, Math.round(bitmap.height * scale)) });
        sheet.getContext('2d').drawImage(bitmap, 0, 0, sheet.width, sheet.height);
        bitmap.close();
        return new Promise((resolve) => { sheet.toBlob(resolve, 'image/webp', 0.9); });
    }

    async function upload(files) {
        const added = [];
        for (const [index, file] of [...files].entries()) {
            showState(`Picture ${index + 1} of ${files.length}`);
            try {
                const form = new FormData();
                form.append('image', await shrink(file), 'picture');
                const image = await api('POST', urls.images, form);
                images.unshift(image);
                added.push(image.url);
            } catch (error) {
                toast(error.message);
            }
        }
        showState(dirty ? 'Saving' : 'Saved');
        return added;
    }

    function uploadButton(done) {
        const input = el('input', { type: 'file', accept: 'image/*', multiple: true, className: 'visually-hidden', onchange: async () => {
            button.classList.add('is-busy');
            const added = await upload(input.files);
            button.classList.remove('is-busy');
            input.value = '';
            done(added);
        } });
        const button = el('label', { className: 'button main wide upload' }, 'Upload pictures', input);
        return button;
    }

    async function deletePicture(image) {
        if (!await ask({ title: 'Delete this picture?', text: 'You cannot get it back.', ok: 'Delete' })) return;
        try {
            await flush();
            await api('DELETE', image.remove);
            images = images.filter((item) => item !== image);
            drawPanel();
        } catch (error) {
            toast(error.message);
        }
    }

    // Videos ------------------------------------------------------------------------------------

    const poster = (url) => url.replace(/\.(mp4|webm)$/, '.webp');

    /** Draws the beginning of a video. Fails when this browser cannot play it, so nobody uploads a video that stays black. */
    async function firstPicture(file) {
        const film = el('video', { muted: true, playsInline: true, preload: 'auto' });
        const link = URL.createObjectURL(file);
        const wait = (event) => new Promise((resolve, reject) => {
            const late = setTimeout(reject, 20000);
            film.addEventListener(event, () => { clearTimeout(late); resolve(); }, { once: true });
            film.addEventListener('error', () => { clearTimeout(late); reject(); }, { once: true });
        });
        try {
            film.src = link;
            await wait('loadeddata');
            const moved = wait('seeked');
            film.currentTime = Math.min(0.4, film.duration / 2 || 0);
            await moved;
            const scale = Math.min(1, 1280 / Math.max(film.videoWidth, film.videoHeight));
            const sheet = el('canvas', { width: Math.max(1, Math.round(film.videoWidth * scale)), height: Math.max(1, Math.round(film.videoHeight * scale)) });
            sheet.getContext('2d').drawImage(film, 0, 0, sheet.width, sheet.height);
            return await new Promise((resolve) => { sheet.toBlob(resolve, 'image/webp', 0.85); });
        } catch {
            throw new Error('This video does not play in the browser. Use an MP4 video, for example the copy WhatsApp makes.');
        } finally {
            film.removeAttribute('src');
            URL.revokeObjectURL(link);
        }
    }

    /** Sends a video and tells how far it is, because it can take minutes on a phone. */
    async function uploadVideo(file, tell) {
        if (file.size > data.maxVideo * 1048576) throw new Error(`This video is larger than ${data.maxVideo} MB. Make it shorter or smaller first.`);
        const form = new FormData();
        form.append('poster', await firstPicture(file), 'poster');
        form.append('video', file, 'video');
        const video = await new Promise((resolve, reject) => {
            const request = new XMLHttpRequest();
            request.open('POST', urls.videos);
            request.setRequestHeader('Accept', 'application/json');
            request.setRequestHeader('X-CSRF-TOKEN', $('meta[name="csrf-token"]').content);
            request.upload.onprogress = (event) => tell(event.loaded < event.total ? `Uploading ${Math.floor(event.loaded / event.total * 100)}%` : 'Almost done');
            request.onload = () => {
                let answer = {};
                try { answer = JSON.parse(request.responseText); } catch { /* the message below is enough */ }
                if (request.status === 201) resolve(answer);
                else reject(new Error(request.status === 413 ? `This video is larger than ${data.maxVideo} MB. Make it shorter or smaller first.` : Object.values(answer.errors ?? {})[0]?.[0] || answer.message || 'The video could not be uploaded. Try again.'));
            };
            request.onerror = () => reject(new Error('The connection was lost. Try again.'));
            request.send(form);
        });
        videos.unshift(video);
        return video.url;
    }

    function videoButton(done) {
        const text = el('span', { textContent: 'Upload a video' });
        const input = el('input', { type: 'file', accept: 'video/mp4,video/webm,video/quicktime,.mp4,.m4v,.mov,.webm', className: 'visually-hidden', onchange: async () => {
            const [file] = input.files;
            if (!file) return;
            button.classList.add('is-busy');
            text.textContent = 'Reading the video';
            try {
                done(await uploadVideo(file, (state) => { text.textContent = state; }));
            } catch (error) {
                toast(error.message);
            }
            button.classList.remove('is-busy');
            text.textContent = 'Upload a video';
            input.value = '';
        } });
        const button = el('label', { className: 'button main wide upload' }, text, input);
        return button;
    }

    async function deleteVideo(video) {
        if (!await ask({ title: 'Delete this video?', text: 'You cannot get it back.', ok: 'Delete' })) return;
        try {
            await flush();
            await api('DELETE', video.remove);
            videos = videos.filter((item) => item !== video);
            drawPanel();
        } catch (error) {
            toast(error.message);
        }
    }

    /** Opens the videos. Resolves to the chosen address, or null. */
    function pickVideo() {
        return new Promise((resolve) => {
            const box = $('#pictures');
            const finish = (url) => { resolve(url); if (box.open) box.close(); };
            const shelf = (list) => el('div', { className: 'pictures' }, list.map((video) => el('button', {
                type: 'button', title: video.label, 'aria-label': video.label, onclick: () => finish(video.url),
            }, el('img', { src: poster(video.url), alt: '', loading: 'lazy' }))));
            box.replaceChildren(
                el('header', {}, el('h2', { id: 'pictures-title', textContent: 'Choose a video' }), el('button', { type: 'button', 'aria-label': 'Close', textContent: '×', onclick: () => box.close() })),
                videoButton(finish),
                el('p', { className: 'hint', textContent: `MP4 up to ${data.maxVideo} MB. Short videos of 5 to 20 seconds open fastest on phones.` }),
                el('div', { className: 'shelf' },
                    videos.length ? el('h3', { textContent: 'Your videos' }) : null, videos.length ? shelf(videos.map((video) => ({ ...video, label: `Video ${video.id}` }))) : null,
                    el('h3', { textContent: 'Ready videos, free to use' }), shelf(Object.entries(data.stockVideos).map(([url, label]) => ({ url, label })))));
            box.onclose = () => resolve(null);
            box.showModal();
        });
    }

    /** A press on an empty picture, gallery or video goes straight to the files. */
    async function fillPicture(id) {
        const type = locate(id)?.node.type;
        if (type === 'video') {
            const url = await pickVideo();
            const video = locate(id)?.node;
            if (!url || !video) return;
            video.file = url;
            changed();
            return drawPanel();
        }
        if (type !== 'image' && type !== 'gallery') return openSheet();
        const list = await pickPictures(type === 'gallery');
        const node = locate(id)?.node;
        if (!list || !node) return;
        if (type === 'image') node.src = list[0];
        else node.items = list.slice(0, 40).map((src) => ({ src, alt: '' }));
        changed();
        drawPanel();
    }

    /** Opens the pictures. Resolves to the chosen addresses, or null. */
    function pickPictures(many = false) {
        return new Promise((resolve) => {
            const box = $('#pictures');
            let chosen = [];
            const finish = (list) => { resolve(list); box.close(); };
            const shelf = (list) => el('div', { className: 'pictures' }, list.map((image) => el('button', {
                type: 'button', title: image.label, 'aria-label': image.label, 'aria-pressed': String(chosen.includes(image.url)),
                onclick: () => {
                    if (!many) return finish([image.url]);
                    chosen = chosen.includes(image.url) ? chosen.filter((url) => url !== image.url) : [...chosen, image.url];
                    const scroll = $('.shelf', box).scrollTop;
                    draw();
                    $('.shelf', box).scrollTop = scroll;
                },
            }, el('img', { src: image.small, alt: '', loading: 'lazy' }))));
            const draw = () => {
                const use = el('button', { type: 'button', className: 'main', textContent: chosen.length > 1 ? `Use ${chosen.length} pictures` : 'Use picture', disabled: !chosen.length, onclick: () => finish(chosen) });
                box.replaceChildren(
                    el('header', {}, el('h2', { id: 'pictures-title', textContent: many ? 'Choose pictures' : 'Choose a picture' }), el('button', { type: 'button', 'aria-label': 'Close', textContent: '×', onclick: () => box.close() })),
                    uploadButton((added) => {
                        if (added.length && !many) return finish([added[0]]);
                        chosen = [...chosen, ...added];
                        draw();
                    }),
                    el('div', { className: 'shelf' },
                        images.length ? el('h3', { textContent: 'Your pictures' }) : null, images.length ? shelf(images.map((image) => ({ ...image, label: `Picture ${image.id}` }))) : null,
                        el('h3', { textContent: 'Ready pictures, free to use' }), shelf(Object.entries(data.stock).map(([url, label]) => ({ url, small: small(url), label })))),
                    many ? el('div', { className: 'row' }, use) : '');
            };
            draw();
            box.onclose = () => resolve(null);
            box.showModal();
        });
    }

    // Preview, publish, screen sizes -------------------------------------------------------------

    $('#preview').addEventListener('click', async () => {
        finishTyping();
        // Opened right away, because browsers block windows that open later.
        const view = window.open('about:blank', '_blank');
        const ok = await flush();
        if (!ok) return view?.close();
        const address = `${urls.preview}${page().slug ? `/${page().slug}` : ''}`;
        if (view) view.location = address;
        else location.href = address;
    });

    $('#publish').addEventListener('click', async (event) => {
        const button = event.currentTarget;
        finishTyping();
        button.disabled = true;
        button.textContent = 'Publishing';
        try {
            if (!await flush()) throw new Error('Your last changes are not saved yet. Try again in a moment.');
            const answer = await api('POST', urls.publish, { version });
            data.changed = false;
            data.published = true;
            showState('Saved');
            const link = el('p', {}, el('a', { href: answer.address, target: '_blank', rel: 'noopener', textContent: answer.address }));
            await ask({ title: 'Your website is online', text: 'Everybody can see it at this address:', extra: link, ok: 'Continue', cancel: null });
        } catch (error) {
            toast(error.message);
            showState(dirty ? 'Not saved' : 'Saved', dirty);
        }
    });

    async function discard() {
        const text = data.published ? 'Your website goes back to how it is online now.' : 'The draft is deleted. Your pictures stay.';
        if (!await ask({ title: data.published ? 'Drop all changes?' : 'Delete the draft?', text: `${text} This cannot be undone.`, ok: data.published ? 'Drop changes' : 'Delete' })) return;
        stopped = true;
        $('#discard').submit();
    }

    const stage = $('#stage');
    function fit() {
        const size = device ?? (isPhone() ? 'phone' : 'desktop');
        const width = { desktop: Math.max(stage.clientWidth, 1100), tablet: 768, phone: 390 }[size];
        const scale = Math.min(1, stage.clientWidth / width);
        canvas.style.width = `${width}px`;
        canvas.style.height = `${stage.clientHeight / scale}px`;
        canvas.style.transform = `scale(${scale})`;
        canvas.style.left = `${Math.max(0, (stage.clientWidth - width * scale) / 2)}px`;
        document.querySelectorAll('[data-device]').forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.device === size)));
        placeBar();
    }
    new ResizeObserver(fit).observe(stage);

    document.querySelectorAll('[data-device]').forEach((button) => button.addEventListener('click', () => { device = button.dataset.device; fit(); }));
    document.querySelectorAll('[data-tab-button]').forEach((button) => button.addEventListener('click', () => openTab(button.dataset.tabButton)));
    $('#panel-close').addEventListener('click', closeSheet);
    $('#undo').addEventListener('click', () => travel(-1));
    $('#redo').addEventListener('click', () => travel(1));
    $('#page-select').addEventListener('change', (event) => goTo(event.target.value));

    function shortcuts(event) {
        if (event.target.closest?.('input, textarea, select, dialog')) return;
        const control = event.ctrlKey || event.metaKey;
        const key = event.key.toLowerCase();
        if (control && (key === 'z' || key === 'y')) {
            event.preventDefault();
            travel(key === 'y' || event.shiftKey ? 1 : -1);
        } else if (key === 'escape' && selected) {
            select(null);
        } else if ((key === 'delete' || key === 'backspace') && selected && locate(selected)?.list && !event.target.closest?.('button')) {
            event.preventDefault();
            remove();
        }
    }
    document.addEventListener('keydown', shortcuts);

    drawPages();
    drawPanel();
    showState('Saved');
    fit();
    openPage(pageId);
})();
