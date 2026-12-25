// On built websites: closes the phone menu after a press on a link or outside of it.
document.addEventListener('click', (event) => {
    const menu = document.querySelector('.top__menu[open]');
    if (menu && (event.target.closest('.top__menu nav a') || !menu.contains(event.target))) menu.open = false;
});
