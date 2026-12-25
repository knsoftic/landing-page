// The shop on built websites. Runs after site.js and uses its report().
// The cart stays in the browser. Prices always come from the server.
(() => {
    const key = `cart-${document.body.dataset.shop}`;
    const live = Boolean(document.body.dataset.events);
    const $ = (selector, root = document) => root.querySelector(selector);
    const read = (name = key) => { try { return JSON.parse(localStorage.getItem(name)); } catch { return null; } };
    const keep = (value, name = key) => { try { localStorage.setItem(name, JSON.stringify(value)); } catch { /* A private window can refuse this. */ } };
    let items = read() ?? [];

    const badge = () => {
        const count = items.reduce((sum, item) => sum + item.quantity, 0);
        for (const field of document.querySelectorAll('[data-cart-count]')) {
            field.textContent = count;
            field.hidden = !count;
        }
    };
    const save = (next) => { items = next; keep(items); badge(); };
    const say = (box, text) => { box.textContent = text; box.hidden = !text; };
    const post = async (path, body) => {
        const zone = Intl.DateTimeFormat().resolvedOptions().timeZone;
        const answer = await fetch(path, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ ...body, zone }) });
        return { status: answer.status, data: await answer.json().catch(() => ({})) };
    };
    badge();
    window.addEventListener('pageshow', (event) => { if (event.persisted) { items = read() ?? []; badge(); } });

    // A product ------------------------------------------------------------------------------
    const product = $('[data-product]');
    if (product && $('[data-add]', product)) {
        const message = $('[data-message]', product);
        const add = () => {
            const groups = [...product.querySelectorAll('.picks')];
            const choices = groups.map((group) => $('input:checked', group)?.value);
            const missing = groups.filter((group, index) => choices[index] === undefined);
            if (missing.length) {
                say(message, `${message.dataset.choose} ${missing.map((group) => $('legend', group).textContent).join(', ')}`);
                $('input', missing[0]).focus();
                return false;
            }
            const id = Number(product.dataset.product);
            const field = $('#quantity');
            const quantity = Math.min(Number(field.max), Math.max(1, Math.floor(Number(field.value)) || 1));
            const same = items.find((item) => item.id === id && JSON.stringify(item.choices) === JSON.stringify(choices));
            save(same
                ? items.map((item) => (item === same ? { ...item, quantity: Math.min(99, item.quantity + quantity) } : item))
                : [...items, { id, choices, quantity }]);
            report('cart', { label: product.dataset.name });
            return true;
        };
        $('[data-add]', product).addEventListener('click', () => {
            if (!add()) return;
            say(message, message.dataset.added);
            $('[data-to-cart]', product).hidden = false;
        });
        $('[data-buy]', product).addEventListener('click', () => { if (add()) location.href = $('[data-to-cart] a', product).href; });
    }
    for (const button of document.querySelectorAll('[data-picture]')) {
        button.addEventListener('click', () => {
            const large = $('.product__large');
            large.srcset = button.dataset.srcset;
            large.src = button.dataset.picture;
            for (const other of document.querySelectorAll('[data-picture]')) other.setAttribute('aria-pressed', String(other === button));
        });
    }

    // The cart and the order -------------------------------------------------------------------
    const cart = $('[data-cart]');
    if (!cart) return;
    const message = $('[data-message]', cart);
    const lines = $('[data-lines]', cart);
    const form = $('[data-checkout]', cart);
    const button = $('[data-order]', cart);
    let total = 0;
    let turn = 0;

    const show = async (code = read(`${key}-code`) ?? '') => {
        if (!live) return say(message, cart.dataset.preview);
        const mine = ++turn;
        try {
            const { status, data } = await post('/_cart', { items, code });
            if (status !== 200) throw new Error();
            if (mine !== turn) return;
            save(data.items);
            keep(data.code, `${key}-code`);
            total = data.total;
            lines.innerHTML = data.html;
            form.hidden = !data.items.length;
            const sum = $('.sums__total dd', lines)?.textContent;
            if (button) $('[data-total]', button).textContent = sum ? `· ${sum}` : '';
        } catch {
            say(message, cart.dataset.problem);
        }
    };

    lines.addEventListener('change', (event) => {
        const index = event.target.dataset.line;
        if (index === undefined) return;
        save(items.map((item, place) => (place === Number(index) ? { ...item, quantity: Math.min(99, Math.max(1, Math.floor(Number(event.target.value)) || 1)) } : item)));
        show();
    });
    lines.addEventListener('click', (event) => {
        const pressed = event.target.closest('button');
        if (pressed?.dataset.remove !== undefined) {
            save(items.filter((item, place) => place !== Number(pressed.dataset.remove)));
            show();
        } else if (pressed && 'code' in pressed.dataset) {
            show($('#code').value);
        }
    });
    lines.addEventListener('keydown', (event) => { if (event.key === 'Enter' && event.target.id === 'code') show(event.target.value); });

    const problems = (errors) => {
        let first = null;
        for (const box of form.querySelectorAll('[data-problem-for]')) {
            const text = errors[box.dataset.problemFor]?.[0] ?? '';
            say(box, text);
            const field = form.querySelector(`[name="${box.dataset.problemFor}"]`);
            field?.toggleAttribute('aria-invalid', Boolean(text));
            if (text && !first) first = field;
        }
        say(message, errors.cart?.[0] ?? '');
        if (errors.cart) message.scrollIntoView({ block: 'center' });
        else first?.focus();
    };
    const order = async () => {
        if (button.disabled) return;
        button.disabled = true;
        try {
            const fields = Object.fromEntries([...form.querySelectorAll('input:not([type=radio]), input:checked')].map((field) => [field.name, field.value]));
            const { status, data } = await post('/_checkout', { ...fields, items, total, code: read(`${key}-code`) ?? '' });
            if (status === 201) {
                save([]);
                keep('', `${key}-code`);
                location.href = data.page;
                return;
            }
            if (status !== 422) throw new Error();
            problems(data.errors ?? {});
            if (data.errors?.cart) await show();
        } catch {
            say(message, cart.dataset.problem);
            message.scrollIntoView({ block: 'center' });
        }
        button.disabled = false;
    };
    button?.addEventListener('click', order);
    form.addEventListener('keydown', (event) => { if (event.key === 'Enter' && event.target.matches('input:not([type=radio])')) order(); });
    show();
})();
