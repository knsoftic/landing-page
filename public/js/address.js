// Tells the visitor whether the name they are typing is free.
const bar = document.querySelector('[data-availability]');

if (bar) {
    const input = bar.querySelector('input');
    const status = document.getElementById(input.getAttribute('aria-describedby'));
    const hint = status.dataset.state ? '' : status.textContent;
    let timer;
    let latest = 0;

    const show = (message, state) => {
        status.textContent = message;
        if (state) status.dataset.state = state;
        else delete status.dataset.state;
        if (state === 'taken') input.setAttribute('aria-invalid', 'true');
        else input.removeAttribute('aria-invalid');
    };

    const check = async () => {
        const name = input.value.trim();
        const turn = ++latest;
        if (!name) return show(hint);

        try {
            const response = await fetch(`${bar.dataset.availability}?name=${encodeURIComponent(name)}`, {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) throw new Error(response.status);
            const result = await response.json();
            if (turn === latest) show(result.message, result.available ? 'free' : 'taken');
        } catch {
            // The server checks the name again anyway.
            if (turn === latest) show('Could not check the name right now. You can still continue.');
        }
    };

    input.addEventListener('input', () => {
        clearTimeout(timer);
        latest++;
        show(input.value.trim() ? 'Checking…' : hint);
        timer = setTimeout(check, 350);
    });
    input.form.addEventListener('submit', () => clearTimeout(timer));
    if (input.value && !status.dataset.state) check();
}

// After a refused form, go to the first field that needs fixing.
document.querySelector('form [aria-invalid="true"]')?.focus();
