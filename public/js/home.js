// The home page: the typed name on all websites, the kinds of designs, and the row behind the glass.
const field = document.getElementById('name');
const names = document.querySelectorAll('[data-your-name]');
const links = document.querySelectorAll('[data-design]');

const spread = () => {
    const name = field.value.trim().toLowerCase().split('.')[0].replace(/[^a-z0-9-]/g, '').slice(0, 30);
    names.forEach((one) => { one.textContent = name || 'yourname'; });
    links.forEach((link) => {
        link.href = `${link.dataset.design}/${name || 'your-name'}`;
    });
};
field.addEventListener('input', spread);
window.addEventListener('pageshow', spread);

document.querySelector('[data-to-name]').addEventListener('click', (event) => {
    event.preventDefault();
    field.focus({ preventScroll: true });
    field.closest('.plate').scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
});

// One kind of designs at a time. Without JavaScript all of them stay visible.
const list = document.querySelector('.kinds');
const tabs = [...list.children];
const shelf = (tab) => document.getElementById(tab.getAttribute('aria-controls'));
const show = (chosen) => tabs.forEach((tab) => {
    const on = tab === chosen;
    tab.setAttribute('aria-selected', on);
    tab.tabIndex = on ? 0 : -1;
    shelf(tab).hidden = !on;
});
const arrows = document.querySelector('.shelf__move');
const row = () => shelf(tabs.find((tab) => tab.ariaSelected === 'true')).firstElementChild;
const ends = () => {
    const now = row();
    const rest = now.scrollWidth - now.clientWidth;
    arrows.hidden = rest < 8;
    arrows.firstElementChild.disabled = now.scrollLeft < 8;
    arrows.lastElementChild.disabled = now.scrollLeft > rest - 8;
};
list.hidden = false;
show(tabs[0]);
tabs.forEach((tab, index) => {
    tab.addEventListener('click', () => { show(tab); ends(); });
    tab.addEventListener('keydown', (event) => {
        const step = { ArrowRight: 1, ArrowLeft: -1 }[event.key];
        if (!step) return;
        const next = tabs[(index + step + tabs.length) % tabs.length];
        event.preventDefault();
        show(next);
        ends();
        next.focus();
    });
    shelf(tab).firstElementChild.addEventListener('scroll', ends, { passive: true });
});
arrows.addEventListener('click', (event) => {
    const step = Number(event.target.closest('button')?.dataset.move);
    if (step) row().scrollBy({ left: step * row().clientWidth * 0.8, behavior: 'smooth' });
});
window.addEventListener('resize', ends);
ends();

// Movement that goes on by itself needs a way to stop it.
const pause = document.querySelector('[data-pause]');
const passing = document.querySelector('.passing');
if (getComputedStyle(passing.firstElementChild).animationName !== 'none') {
    pause.hidden = false;
    pause.addEventListener('click', () => {
        const stopped = passing.classList.toggle('passing--stopped');
        pause.textContent = stopped ? 'Start the movement' : 'Stop the movement';
    });
    new IntersectionObserver(([hero]) => passing.classList.toggle('passing--away', !hero.isIntersecting)).observe(passing);
}
