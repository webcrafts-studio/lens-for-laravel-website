const $ = (selector, context = document) => context.querySelector(selector);
const $$ = (selector, context = document) => [...context.querySelectorAll(selector)];
const root = document.documentElement;

// The film in the hero is silent. It starts on its own only for people who are fine with motion.
const loop = $('[data-loop]');
const pause = $('[data-pause]');
const calm = matchMedia('(prefers-reduced-motion: reduce)');
function showLoop() {
    pause.classList.toggle('playing', !loop.paused);
    $('[data-pause-text]').textContent = loop.paused ? 'Play film' : 'Pause film';
}
loop.src = innerWidth < 700 ? loop.dataset.srcSmall : loop.dataset.src;
pause.hidden = false;
pause.addEventListener('click', () => (loop.paused ? loop.play() : loop.pause()));
['play', 'pause'].forEach((type) => loop.addEventListener(type, showLoop));
calm.addEventListener('change', () => calm.matches && loop.pause());
if (!calm.matches && !navigator.connection?.saveData) loop.play().catch(showLoop);
if (calm.matches) loop.poster = loop.dataset.still; // the first frame is only an opening
showLoop();

// The whole film with sound
const player = $('[data-player]');
const film = $('[data-film]');
let resume = false;
$('[data-watch]').addEventListener('click', () => {
    resume = !loop.paused;
    loop.pause();
    film.src ||= $('[name=sound]:checked').value;
    player.showModal();
    film.play().catch(() => {});
});
$$('[name=sound]').forEach((input) => input.addEventListener('change', () => {
    const { paused } = film;
    film.src = input.value;
    $('track', film).src = input.value.replace('.mp4', '.vtt');
    if (!paused) film.play();
}));
player.addEventListener('close', () => {
    film.pause();
    if (resume) loop.play();
});

// Inspector
const panel = $('[data-inspector]');
let layer;
const visible = (element) => element.checkVisibility({ visibilityProperty: true }) && !element.closest('.sr-only, .skip-link, .inspector, .layer, dialog') && element.getBoundingClientRect().width > 1;
const canvas = document.createElement('canvas').getContext('2d', { willReadFrequently: true });
function rgba(color) {
    canvas.clearRect(0, 0, 1, 1);
    canvas.fillStyle = color;
    canvas.fillRect(0, 0, 1, 1);
    return [...canvas.getImageData(0, 0, 1, 1).data];
}
const luminance = (color) => color.slice(0, 3).map((value) => value / 255).map((value) => (value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4)).reduce((sum, value, index) => sum + value * [0.2126, 0.7152, 0.0722][index], 0);
function contrast(element) {
    let ground = element;
    while (ground.parentElement && rgba(getComputedStyle(ground).backgroundColor)[3] < 255) ground = ground.parentElement;
    const [a, b] = [getComputedStyle(element).color, getComputedStyle(ground).backgroundColor].map((color) => luminance(rgba(color)) + 0.05);
    return Math.max(a, b) / Math.min(a, b);
}
const floor = (value) => (Math.floor(value * 10) / 10).toFixed(1);
const views = {
    headings() {
        const items = $$('h1, h2, h3').filter(visible).map((element) => [element, element.localName]);
        const levels = $$('h1, h2, h3').filter((element) => !element.closest('dialog, .inspector')).map((element) => +element.localName[1]);
        const skipped = levels.some((level, index) => index && level > levels[index - 1] + 1);
        return [items, `${levels.length} headings, ${skipped ? 'with a skipped level' : 'and no level is skipped'}.`];
    },
    landmarks() {
        const items = $$('header.wrap, nav, main, footer.wrap').filter(visible).map((element) => [element, [{ HEADER: 'banner', NAV: 'navigation', MAIN: 'main', FOOTER: 'contentinfo' }[element.tagName], element.ariaLabel].filter(Boolean).join(': ')]);
        return [items, `${items.length} landmarks you can jump between with a screen reader.`];
    },
    contrast() {
        const seen = $$('body *').filter((element) => visible(element) && [...element.childNodes].some((node) => node.nodeType === 3 && node.data.trim())).map((element) => [element, contrast(element)]);
        const items = seen.filter(([element]) => element.matches('h1, h2, h3, p, .button, .list dt, summary, .tile li')).map(([element, ratio]) => [element, `${floor(ratio)}:1`]);
        return [items, `${seen.length} pieces of text. The lowest contrast is ${floor(Math.min(...seen.map(([, ratio]) => ratio)))}:1. Level AA asks for 4.5:1.`];
    },
    targets() {
        const items = $$('a, button, summary').filter(visible).map((element) => { const box = element.getBoundingClientRect(); return [element, `${Math.round(box.width)} × ${Math.round(box.height)}`, Math.min(box.width, box.height)]; });
        return [items, `${items.length} links and buttons. The smallest side is ${Math.floor(Math.min(...items.map((item) => item[2])))} pixels. Level AA asks for 24.`];
    },
};
/** Where a label fits beside the text without covering it. */
function besideText(element) {
    const range = document.createRange();
    range.selectNodeContents(element);
    const lines = [...range.getClientRects()].filter((box) => box.width > 1);
    const first = lines.filter((box) => box.top < lines[0].bottom - 4);
    const button = element.matches('.button') && element.getBoundingClientRect();
    const right = button ? button.right : Math.max(...first.map((box) => box.right));
    const fits = right + 74 < root.clientWidth;
    return { left: fits ? right + 8 : root.clientWidth - 72, top: fits ? lines[0].top + lines[0].height / 2 - 11 : lines[0].top - 20, width: 0, height: 0 };
}
function inspect() {
    layer?.remove();
    document.body.style.paddingBottom = panel.hidden ? '' : `${panel.offsetHeight}px`;
    if (panel.hidden) return;
    const view = $('[name=show]:checked').value;
    const [items, result] = views[view]();
    layer = document.createElement('div');
    layer.className = `layer ${{ headings: '', contrast: 'beside' }[view] ?? 'inside'}`;
    layer.setAttribute('aria-hidden', 'true');
    for (const [element, text] of items) {
        const box = view === 'contrast' ? besideText(element) : element.getBoundingClientRect();
        const mark = document.createElement('i');
        const label = document.createElement('b');
        label.textContent = text;
        mark.style.cssText = `left:${box.left + scrollX}px;top:${box.top + scrollY}px;width:${box.width}px;height:${box.height}px`;
        mark.append(label);
        layer.append(mark);
    }
    document.body.append(layer);
    $('[data-result]').textContent = result;
}
const opener = $('[data-inspect]');
function closeInspector() {
    panel.hidden = true;
    root.classList.remove('inspecting');
    inspect();
    opener.focus();
}
opener.addEventListener('click', () => {
    panel.hidden = false;
    root.classList.add('inspecting');
    inspect();
    $('[name=show]:checked').focus();
});
$('[data-inspect-close]').addEventListener('click', closeInspector);
$$('[name=show]').forEach((input) => input.addEventListener('change', inspect));
addEventListener('keydown', (event) => event.key === 'Escape' && !panel.hidden && closeInspector());

$$('main details').forEach((item) => item.addEventListener('toggle', inspect));
addEventListener('resize', inspect);
addEventListener('themechange', inspect);
