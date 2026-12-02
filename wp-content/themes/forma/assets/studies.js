const reduced = matchMedia('(prefers-reduced-motion: reduce)');
const press = document.querySelector('.press');
if (press) {
    const input = press.querySelector('input');
    const proof = press.querySelector('.proof');
    const output = press.querySelector('output');
    press.querySelector('label').hidden = false;
    function resize() {
        proof.style.width = input.value + '%';
        output.textContent = Math.round(proof.getBoundingClientRect().width) + ' px';
    }
    input.addEventListener('input', resize);
    const edge = document.createElement('span');
    edge.className = 'drag-edge';
    edge.setAttribute('aria-hidden', 'true');
    proof.append(edge);
    edge.onpointerdown = event => edge.setPointerCapture(event.pointerId);
    edge.onpointermove = event => {
        if (!edge.hasPointerCapture(event.pointerId)) return;
        const track = press.querySelector('label').getBoundingClientRect();
        input.value = Math.round(100 * (event.clientX - track.left) / track.width);
        resize();
    };
    new ResizeObserver(resize).observe(press);
    resize();
}
const scope = document.querySelector('.scope');
if (scope) {
    scope.addEventListener('pointermove', event => {
        if (reduced.matches) return;
        const bounds = scope.getBoundingClientRect();
        const angle = ((event.clientX - bounds.left) / bounds.width - .5) * 40;
        scope.style.setProperty('--tilt', angle + 'deg');
    });
    scope.addEventListener('pointerdown', event => scope.dispatchEvent(new PointerEvent('pointermove', {clientX:event.clientX})));
}
const meter = document.querySelector('.meter');
if (meter) {
    const button = meter.querySelector('button');
    const output = meter.querySelector('output');
    button.hidden = false;
    button.onclick = () => {
        button.disabled = true;
        output.textContent = 'Идёт запись…';
        const frames = [];
        let first, previous;
        function record(time) {
            if (previous !== undefined) frames.push(time - previous);
            first ??= time;
            previous = time;
            if (time - first < 3000) return requestAnimationFrame(record);
            const peak = Math.max(...frames, 20);
            const points = frames.map((ms, i) => (600*i/Math.max(1,frames.length-1)) + ',' + (118-116*ms/peak));
            meter.querySelector('polyline').setAttribute('points', points.join(' '));
            output.textContent = 'Среднее ' + ((time-first)/frames.length).toFixed(1) + ' мс · пик ' + Math.max(...frames).toFixed(1) + ' мс';
            button.disabled = false;
        }
        requestAnimationFrame(record);
    };
}
const layers = document.querySelector('.layers');
if (layers) {
    layers.querySelector('.switches').hidden = false;
    const buttons = Array.from(layers.querySelectorAll('button'));
    const notes = [layers.querySelector('output').textContent, 'Крупный курсив открывает разворот. Пояснение читается вторым.', 'Подчёркнутая ссылка завершает маршрут чтения.'];
    function select(i) {
        layers.querySelector('.specimen').dataset.layer = i;
        layers.querySelector('output').textContent = notes[i];
        buttons.forEach((b,j) => b.setAttribute('aria-pressed',String(i===j)));
    }
    buttons.forEach((b,i) => b.onclick = () => select(i));
    select(0);
}

const edition = document.querySelector('.edition:has(.cover)');
if (edition && !reduced.matches) {
    const heading = edition.querySelector('h1');
    const fragment = document.createDocumentFragment();
    let line;
    let index = 0;
    for (const node of Array.from(heading.childNodes)) {
        if (node.nodeName === 'BR') {
            line = null;
            continue;
        }
        if (!line) {
            const mask = document.createElement('span');
            mask.className = 'motion-line';
            mask.style.setProperty('--line', index++);
            line = document.createElement('span');
            mask.append(line);
            fragment.append(mask);
        }
        line.append(node);
    }
    heading.replaceChildren(fragment);
    edition.classList.add('playing');
    const observer = new IntersectionObserver(entries => {
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            entry.target.classList.add('arrived');
            observer.unobserve(entry.target);
        }
    }, {threshold:.16});
    edition.querySelectorAll('.chapter-title,.stage,.meter,.press,.colophon').forEach(el => observer.observe(el));
    const cover = edition.querySelector('.cover');
    let waiting = false;
    function progress() {
        const bounds = cover.getBoundingClientRect();
        edition.style.setProperty('--progress', Math.min(1,Math.max(0,-bounds.top / bounds.height)));
        if (edition.classList.contains('afisha')) {
            const distance = Math.min(115, bounds.height * .15);
            const phase = Math.max(0, Math.min(1, (bounds.bottom - innerHeight * .42) / (innerHeight * .5)));
            edition.style.setProperty('--handoff', (-distance * phase) + 'px');
        }
        waiting = false;
    }
    window.addEventListener('scroll', () => {
        if (!waiting) requestAnimationFrame(progress);
        waiting = true;
    }, {passive:true});
    progress();
}
