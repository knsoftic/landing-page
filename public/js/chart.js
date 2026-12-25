// The readout over the columns: follows the pointer, a finger or the arrow keys.
for (const chart of document.querySelectorAll('.chart')) {
    const days = [...chart.querySelectorAll('.chart__day')];
    const plot = chart.querySelector('.chart__plot');
    const tip = chart.querySelector('.chart__tip');
    let current = -1;

    const show = (index) => {
        days[current]?.classList.remove('is-on');
        current = index;
        const day = days[index];
        tip.hidden = !day;
        if (!day) return;
        day.classList.add('is-on');
        const number = Object.assign(document.createElement('strong'), { textContent: `${day.dataset.visitors} ${day.dataset.visitors === '1' ? 'visitor' : 'visitors'}` });
        const rest = Object.assign(document.createElement('span'), { textContent: `${day.dataset.views} page views, ${day.dataset.clicks} clicks` });
        const name = Object.assign(document.createElement('span'), { textContent: day.dataset.name });
        tip.replaceChildren(number, rest, name);
        const middle = day.offsetLeft + day.offsetWidth / 2;
        tip.style.left = `${Math.min(Math.max(0, middle - tip.offsetWidth / 2), plot.clientWidth - tip.offsetWidth)}px`;
    };

    plot.addEventListener('pointermove', (event) => {
        const box = plot.getBoundingClientRect();
        show(Math.min(days.length - 1, Math.max(0, Math.floor((event.clientX - box.left) / box.width * days.length))));
    });
    plot.addEventListener('pointerleave', () => show(-1));
    chart.addEventListener('blur', () => show(-1));
    chart.addEventListener('focus', () => chart.matches(':focus-visible') && show(days.length - 1));
    chart.addEventListener('keydown', (event) => {
        const step = { ArrowLeft: -1, ArrowRight: 1 }[event.key];
        if (!step) return;
        event.preventDefault();
        show(Math.min(days.length - 1, Math.max(0, (current < 0 ? days.length - 1 : current) + step)));
    });
}
