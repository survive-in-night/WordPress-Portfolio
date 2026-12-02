const portfolio = document.querySelector('.portfolio');
const reduced = matchMedia('(prefers-reduced-motion: reduce)');

// Keep the block editor's markup and inline emphasis. Each word stays together
// while its letters settle independently onto the baseline.
function prepareTitle(title) {
    const walker = document.createTreeWalker(title, NodeFilter.SHOW_TEXT);
    const nodes = [];
    while (walker.nextNode()) nodes.push(walker.currentNode);
    let index = 0;
    for (const node of nodes) {
        const fragment = document.createDocumentFragment();
        for (const word of node.data.split(/(\s+)/)) {
            if (!word.trim()) {
                fragment.append(word);
                continue;
            }
            const mask = document.createElement('span');
            mask.className = 'word-mask';
            for (const character of word) {
                const letter = document.createElement('span');
                letter.textContent = character;
                letter.style.setProperty('--delay', Math.min(index++, 45) / 80);
                mask.append(letter);
            }
            fragment.append(mask);
        }
        node.replaceWith(fragment);
    }
    title.classList.add('type-ready');
}
if (portfolio) {
    const hero = portfolio.querySelector('.pf-hero');
    const track = document.createElement('div');
    track.className = 'pf-track';
    hero.before(track);
    track.append(hero);
    const titles = portfolio.querySelectorAll('h1,h2,h3');
    titles.forEach(prepareTitle);
    const elements = [...portfolio.querySelectorAll('p,figure,.pf-circuit,h2,h3')].filter(el => !el.closest('.pf-hero,.pf-nav'));
    elements.forEach(el => el.classList.add('scrub-item'));
    const clamp = value => Math.max(0, Math.min(1, value));
    const toggle = portfolio.querySelector('.pf-motion-control button, .pf-motion-control a');
    let preference = null;
    try { preference = localStorage.getItem('forma-motion'); } catch {}
    const enabled = () => preference === null ? !reduced.matches : preference === 'on';
    let queued = false;
    function draw() {
        queued = false;
        if (!enabled()) return;
        const height = document.documentElement.clientHeight;
        const bottom = scrollY + height >= document.documentElement.scrollHeight - 2;
        const values = elements.map(el => {
            const top = el.getBoundingClientRect().top;
            return bottom ? 1 : clamp((height * .97 - top) / Math.max(100, height * .32));
        });
        elements.forEach((el, i) => el.style.setProperty('--reveal', values[i]));
    }
    function schedule() {
        if (queued) return;
        queued = true;
        requestAnimationFrame(draw);
    }
    function configure() {
        portfolio.classList.toggle('scroll-story', enabled());
        toggle?.setAttribute('aria-pressed', String(enabled()));

        draw();
    }
    toggle?.addEventListener('click', event => {
        event.preventDefault();
        preference = enabled() ? 'off' : 'on';
        try { localStorage.setItem('forma-motion', preference); } catch {}
        configure();
    });
    reduced.addEventListener('change', configure);
    window.addEventListener('scroll', schedule, {passive:true});
    window.addEventListener('resize', schedule);
    window.addEventListener('pageshow', schedule);
    new ResizeObserver(schedule).observe(portfolio);
    configure();
}
for (const panel of document.querySelectorAll('.pf-circuit')) {
    const controls = panel.querySelector('.pf-switch');
    controls.hidden = false;
    panel.dataset.active = 'lcd';
    controls.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (!button) return;
        panel.dataset.active = button.dataset.channel;
        for (const item of controls.children) item.setAttribute('aria-pressed', String(item === button));
    });
}
