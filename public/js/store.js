// Pictures of a product in the store admin: choose, upload, put in order.
(() => {
    const data = JSON.parse(document.getElementById('picture-data').textContent);
    const form = document.getElementById('product');
    const list = form.querySelector('[data-pictures]');
    const choose = form.querySelector('[data-choose]');
    const box = document.getElementById('pictures');
    let chosen = [...form.querySelectorAll('input[name="images[]"]')].map((field) => { field.remove(); return field.value; });

    const small = (url) => url.replace('.webp', '-s.webp');
    const el = (tag, props = {}, ...children) => {
        const node = document.createElement(tag);
        for (const [key, value] of Object.entries(props)) key in node ? node[key] = value : node.setAttribute(key, value);
        node.append(...children.filter((child) => child !== null));
        return node;
    };

    const draw = (focus = null) => {
        list.replaceChildren(...chosen.map((url, index) => {
            const button = (text, label, action, hidden = false) => el('button', { type: 'button', textContent: text, 'aria-label': `${label} picture ${index + 1}`, title: label, hidden, onclick: action });
            const move = (to) => { chosen.splice(to, 0, ...chosen.splice(index, 1)); draw([to, to > index ? 'Later' : 'Earlier']); };
            return el('li', {},
                el('img', { src: small(url), alt: `Picture ${index + 1}` }),
                el('input', { type: 'hidden', name: 'images[]', value: url }),
                el('div', {},
                    button('←', 'Earlier', () => move(index - 1), index === 0),
                    button('→', 'Later', () => move(index + 1), index === chosen.length - 1),
                    button('×', 'Remove', () => { chosen.splice(index, 1); draw(); choose.focus(); })));
        }));
        list.hidden = !chosen.length;
        choose.disabled = chosen.length >= data.most;
        if (focus) {
            const buttons = [...list.children[focus[0]].querySelectorAll('button:not([hidden])')];
            (buttons.find((item) => item.title === focus[1]) ?? buttons[0]).focus();
        }
    };

    /** Smaller before it is sent, and photos from phones the right way up. */
    const shrink = async (file) => {
        const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' }).catch(() => null);
        if (!bitmap) throw new Error(`“${file.name}” does not work here. Use a JPG, PNG or WebP picture.`);
        const scale = Math.min(1, 1800 / Math.max(bitmap.width, bitmap.height));
        const sheet = el('canvas', { width: Math.max(1, Math.round(bitmap.width * scale)), height: Math.max(1, Math.round(bitmap.height * scale)) });
        sheet.getContext('2d').drawImage(bitmap, 0, 0, sheet.width, sheet.height);
        bitmap.close();
        return new Promise((resolve) => { sheet.toBlob(resolve, 'image/webp', 0.9); });
    };

    const send = async (file) => {
        const body = new FormData();
        body.append('image', await shrink(file), 'picture');
        const answer = await fetch(data.upload, { method: 'POST', headers: { 'X-CSRF-TOKEN': data.token, Accept: 'application/json' }, body }).catch(() => null);
        const image = await answer?.json().catch(() => null);
        if (!answer?.ok) throw new Error(image?.message ?? 'The picture was not sent. Check your connection and try again.');
        return image;
    };

    const open = () => {
        const status = el('p', { className: 'quiet', role: 'status' });
        const shelf = el('div', { className: 'picture-box__shelf' });
        const toggle = (url) => {
            if (chosen.includes(url)) chosen = chosen.filter((item) => item !== url);
            else if (chosen.length < data.most) chosen = [...chosen, url];
            status.textContent = `${chosen.length} of ${data.most} pictures`;
        };
        const row = (pictures) => el('div', { className: 'picture-box__row' }, ...pictures.map((image, index) => {
            const button = el('button', { type: 'button', 'aria-label': image.label ?? `Your picture ${index + 1}`, title: image.label ?? '', 'aria-pressed': String(chosen.includes(image.url)), onclick: () => {
                toggle(image.url);
                button.setAttribute('aria-pressed', String(chosen.includes(image.url)));
            } }, el('img', { src: image.small, alt: '', loading: 'lazy', width: 110, height: 110 }));
            return button;
        }));
        const fill = () => shelf.replaceChildren(
            ...(data.own.length ? [el('h3', { textContent: 'Your pictures' }), row(data.own)] : []),
            el('h3', { textContent: 'Ready pictures, free to use' }), row(data.ready));
        const input = el('input', { type: 'file', accept: 'image/*', multiple: true, className: 'visually-hidden', onchange: async () => {
            const problems = [];
            for (const [index, file] of [...input.files].entries()) {
                status.textContent = `Sending picture ${index + 1} of ${input.files.length}`;
                try {
                    const image = await send(file);
                    data.own.unshift(image);
                    toggle(image.url);
                } catch (error) {
                    problems.push(error.message);
                }
            }
            input.value = '';
            fill();
            status.textContent = problems.length ? problems.join(' ') : `${chosen.length} of ${data.most} pictures`;
        } });
        fill();
        status.textContent = `${chosen.length} of ${data.most} pictures`;
        box.replaceChildren(
            el('h2', { id: 'pictures-title', textContent: 'Choose pictures' }),
            el('div', { className: 'button-row' }, el('label', { className: 'button picture-box__upload' }, 'Upload pictures', input), status),
            shelf,
            el('div', {}, el('button', { type: 'button', className: 'button', textContent: 'Done', onclick: () => box.close() })));
        box.showModal();
    };

    choose.addEventListener('click', open);
    box.addEventListener('close', () => { draw(); choose.focus(); });
    draw();
})();
