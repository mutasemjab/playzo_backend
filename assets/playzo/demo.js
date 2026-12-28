const mode = document.body.dataset.game;
const english = document.documentElement.lang === 'en';
const game = english ? {
    rush: ['Neon Rush', 'Switch lanes, collect crystals and dodge barriers'],
    orbit: ['Orbit Pop', 'Pop the moving bubbles. Avoid the red ones!'],
    prism: ['Prism Grid', 'Tap numbers from lowest to highest'],
}[mode] : {
    rush: ['Neon Rush', 'بدّل المسار بلمسة، اجمع البلّورات وتجنّب الحواجز'],
    orbit: ['Orbit Pop', 'المس الكرات المتحركة، وابتعد عن الأحمر'],
    prism: ['Prism Grid', 'المس الأرقام بالترتيب من الأصغر للأكبر'],
}[mode];
const canvas = document.querySelector('canvas');
const ctx = canvas.getContext('2d');
const panel = document.querySelector('section');
const startButton = document.querySelector('button');
const hud = document.querySelector('#hud');
const points = document.querySelector('#points');
const clock = document.querySelector('#clock');
document.querySelector('h1').textContent = game[0];
document.querySelector('p').textContent = game[1];

let w,
    h,
    scale,
    active = false,
    score,
    finishAt,
    last,
    bubbles,
    grid,
    lane,
    objects,
    nextSpawn,
    number;
const colors = ['#5deaff', '#bafa5d', '#ff8bca', '#ac8cff'];
const send = (type, data = {}) => parent.postMessage({ type: 'playzo:' + type, ...data }, '*');

function resize() {
    const dpr = Math.min(2, devicePixelRatio);
    canvas.width = innerWidth * dpr;
    canvas.height = innerHeight * dpr;
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    w = innerWidth;
    h = innerHeight;
    scale = Math.min(w / 360, h / 530);
    setup();
}
function gradient(top, bottom, from = 0, to = h) {
    const g = ctx.createLinearGradient(0, from, 0, to);
    g.addColorStop(0, top);
    g.addColorStop(1, bottom);
    return g;
}
function fill(color, x = 0, y = 0, width = w, height = h) {
    ctx.fillStyle = color;
    ctx.fillRect(x, y, width, height);
}
function polygon(color, ...coords) {
    ctx.fillStyle = color;
    ctx.beginPath();
    for (let i = 0; i < coords.length; i += 2) ctx.lineTo(coords[i], coords[i + 1]);
    ctx.closePath();
    ctx.fill();
}
function circle(x, y, r, color) {
    ctx.fillStyle = color;
    ctx.beginPath();
    ctx.arc(x, y, r, 0, Math.PI * 2);
    ctx.fill();
}
function setup() {
    lane = 1;
    objects = [
        { lane: 0, pos: 0.63 },
        { lane: 2, pos: 0.41, danger: true },
        { lane: 1, pos: 0.23 },
    ];
    nextSpawn = 0.5;
    bubbles = Array.from({ length: 10 }, (_, i) => ({
        x: (0.16 + ((i * 0.271) % 0.7)) * w,
        y: (0.22 + ((i * 0.39) % 0.6)) * h,
        vx: (Math.random() - 0.5) * 210,
        vy: (Math.random() - 0.5) * 250,
        r: (22 + (i % 4) * 5) * scale,
        color: i % 5 === 4 ? '#ff3348' : colors[i % 4],
    }));
    shuffle();
}
function shuffle() {
    number = 1;
    grid = Array.from({ length: 9 }, (_, i) => i + 1);
    for (let i = 8; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [grid[i], grid[j]] = [grid[j], grid[i]];
    }
}
function backdrop(t) {
    fill(gradient('#101238', '#44298e'));
    for (let i = 0; i < 80; i++) {
        circle((i * 91.7) % w, (i * 53.8 + t * 4) % h, ((i % 3) + 1) * 0.7, '#d4caff61');
    }
}
function drawOrbit(t, delta) {
    backdrop(t);
    for (const b of bubbles) {
        b.x += b.vx * delta * scale;
        b.y += b.vy * delta * scale;
        if ((b.x < b.r && b.vx < 0) || (b.x > w - b.r && b.vx > 0)) b.vx *= -1;
        if ((b.y < b.r + 42 && b.vy < 0) || (b.y > h - b.r && b.vy > 0)) b.vy *= -1;
        const g = ctx.createRadialGradient(b.x - 0.33 * b.r, b.y - 0.4 * b.r, 0, b.x, b.y, b.r);
        g.addColorStop(0, '#fff');
        g.addColorStop(0.35, b.color);
        g.addColorStop(0.9, b.color + '66');
        g.addColorStop(1, b.color);
        ctx.shadowColor = b.color;
        ctx.shadowBlur = 14;
        circle(b.x, b.y, b.r, g);
        ctx.shadowBlur = 0;
        circle(b.x - 0.38 * b.r, b.y - 0.43 * b.r, b.r * 0.13, '#fff');
    }
}
function drawPrism(t) {
    backdrop(t);
    const size = 102 * scale;
    grid.forEach((value, i) => {
        const x = w / 2 + ((i % 3) - 1.5) * size;
        const y = h / 2 + (Math.floor(i / 3) - 1.5) * size;
        const done = value < number;
        ctx.fillStyle = done ? '#0002' : colors[value % 4];
        ctx.beginPath();
        ctx.roundRect(x + 4, y + 4, size - 8, size - 8, 18 * scale);
        ctx.fill();
        ctx.fillStyle = done ? '#fff5' : '#1d1740';
        ctx.font = 'bold ' + 44 * scale + 'px system-ui';
        ctx.textAlign = 'center';
        ctx.fillText(done ? '✓' : value, x + size / 2, y + 0.66 * size);
    });
}
function car(x, y, s) {
    ctx.save();
    ctx.translate(x, y);
    ctx.scale(s, s);
    ctx.shadowBlur = 20;
    ctx.shadowColor = '#05e7ff';
    polygon('#60fcff', -32, 18, -20, -22, 20, -22, 32, 18, 29, 28, -29, 28);
    ctx.shadowBlur = 0;
    polygon('#117cc0', -29, 20, -15, -24, 15, -24, 29, 20);
    polygon('#15214d', -20, 6, -13, -14, 13, -14, 20, 6);
    fill('#13142e', -34, 13, 68, 9);
    fill('#ff3c74', -30, 14, 22, 5);
    fill('#ff3c74', 8, 14, 22, 5);
    fill('#edffff', -5, 16, 10, 3);
    for (const side of [-1, 1]) polygon('#b2fcff', side * 18 - 4, 27, side * 18 + 4, 27, side * 18, 46);
    ctx.restore();
}
function drawRush(t, delta) {
    const horizon = h * 0.37;
    const center = w / 2;
    fill(gradient('#180e45', '#c143b0', 0, horizon));
    const r = Math.min(w * 0.24, h * 0.16);
    ctx.save();
    ctx.beginPath();
    ctx.arc(center, horizon - r * 0.66, r, 0, Math.PI * 2);
    ctx.clip();
    fill(gradient('#fff699', '#ff426e', horizon - 1.65 * r, horizon));
    for (let i = 0; i < 9; i++) fill('#942778', 0, horizon - r * 0.94 + i * r * 0.13, w, 1 + i * 0.45);
    ctx.restore();
    for (let i = 0; i < 28; i++) {
        const x = (w * i) / 28;
        const height = ((Math.abs(x - center) / w) * 140 + 7) * (1 + 0.48 * Math.sin(i * 45)) * scale;
        fill('#271a54', x, horizon - height, w / 27, height);
        for (let j = 4; j < height; j += 9) fill('#f26bb088', x + 3, horizon - height + j, 3, 3);
    }
    fill(gradient('#472269', '#101034', horizon, h), 0, horizon, w, h);
    const road = (p) => w * (0.09 + 0.53 * p);
    const lineY = (p) => horizon + (h - horizon) * p;
    for (let i = 0; i < 16; i++) {
        const p = (((i + t * 3) % 16) / 16) ** 2;
        fill('#cb49fb', 0, lineY(p), w, 1 + p * 2);
    }
    polygon(
        '#11112c',
        center - road(0),
        horizon,
        center + road(0),
        horizon,
        center + road(1),
        h,
        center - road(1),
        h,
    );
    for (const sign of [-1, 1]) {
        for (const k of [1, 1 / 3]) {
            const x = center + sign * road(0) * k,
                end = center + sign * road(1) * k;
            polygon(
                k === 1 ? '#5cffff' : '#615da4',
                x - 1,
                horizon,
                x + 1,
                horizon,
                end + 2,
                h,
                end - 2,
                h,
            );
        }
    }
    if (active && (nextSpawn -= delta) <= 0) {
        objects.push({ lane: Math.floor(Math.random() * 3), pos: 0, danger: Math.random() < 0.33 });
        nextSpawn = 0.5;
    }
    for (const obj of objects) {
        obj.pos += delta * 0.59;
        const p = obj.pos;
        const x = center + (obj.lane - 1) * road(p) * 0.67,
            y = lineY(p),
            a = scale * (6 + 16 * p);
        if (obj.danger) {
            fill('#ff405c', x - 1.4 * a, y - a, 2.8 * a, 1.5 * a);
            fill('#fff', x - 1.2 * a, y - 0.5 * a, 2.4 * a, 0.35 * a);
        } else {
            ctx.shadowBlur = 14;
            ctx.shadowColor = '#c0ff58';
            polygon('#baff51', x, y - a, x + a * 0.76, y, x, y + a, x - a * 0.76, y);
            polygon('#fff', x, y - a, x, y, x - a * 0.76, y);
            ctx.shadowBlur = 0;
        }
        if (active && p >= 0.74 && !obj.hit) {
            obj.hit = true;
            if (obj.lane === lane) {
                change(obj.danger ? -15 : 10);
                obj.pos = 2;
            }
        }
    }
    objects = objects.filter((o) => o.pos <= 1.1);
    car(center + (lane - 1) * road(0.76) * 0.67, lineY(active ? 0.76 : 0.58), scale * 1.12);
}
function change(amount) {
    score = Math.max(0, score + amount);
    points.textContent = score + ' ✦';
}
function draw(ms) {
    const delta = Math.min(0.05, (ms - last) / 1000) || 0;
    last = ms;
    if (mode === 'rush') drawRush(ms / 1000, delta);
    if (mode === 'orbit') drawOrbit(ms / 1000, delta);
    if (mode === 'prism') drawPrism(ms / 1000);
    if (active) {
        clock.textContent = Math.max(0, Math.ceil((finishAt - ms) / 1000)) + ' s';
        if (ms >= finishAt) {
            active = false;
            send('finish', { score });
            hud.hidden = true;
            panel.hidden = false;
            document.querySelector('p').textContent = english ? 'You scored ' + score : 'نتيجتك ' + score + ' نقطة';
            startButton.textContent = english ? 'Play again' : 'جولة جديدة';
        }
    }
    requestAnimationFrame(draw);
}
let pointer;
canvas.addEventListener('pointerdown', (e) => {
    pointer = e.clientY;
});
canvas.addEventListener('pointerup', (e) => {
    const x = e.clientX,
        y = e.clientY;
    if (Math.abs(y - pointer) > 70) return send('swipe', { direction: y < pointer ? 1 : -1 });
    if (!active) return;
    if (mode === 'rush') lane = Math.min(2, Math.floor((x / w) * 3));
    if (mode === 'orbit') {
        const b = [...bubbles].reverse().find((ball) => Math.hypot(x - ball.x, y - ball.y) < ball.r);
        if (!b) return;
        change(b.color === '#ff3348' ? -10 : 5);
        b.x = b.r + Math.random() * (w - b.r * 2);
        b.y = 50 + b.r + Math.random() * (h - 50 - b.r * 2);
    }
    if (mode === 'prism') {
        const col = Math.floor((x - w / 2) / (102 * scale) + 1.5),
            row = Math.floor((y - h / 2) / (102 * scale) + 1.5);
        if (row < 0 || row > 2 || col < 0 || col > 2) return;
        if (grid[row * 3 + col] === number) {
            change(5);
            if (++number === 10) shuffle();
        } else change(-5);
    }
});
panel.addEventListener('pointerdown', (e) => {
    pointer = e.clientY;
});
panel.addEventListener('pointerup', (e) => {
    if (Math.abs(e.clientY - pointer) > 70) send('swipe', { direction: e.clientY < pointer ? 1 : -1 });
});
startButton.onclick = () => {
    startButton.disabled = true;
    send('start');
};
window.addEventListener('message', (e) => {
    if (e.source !== parent || e.data?.type !== 'playzo:init' || active) return;
    startButton.disabled = false;
    active = true;
    panel.hidden = true;
    hud.hidden = false;
    score = 0;
    change(0);
    setup();
    finishAt =
        performance.now() +
        (e.data.challenge?.time_limit ? Math.max(1, e.data.challenge.time_limit - 2) : 30) * 1000;
});
window.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowLeft') lane = Math.max(0, lane - 1);
    if (e.key === 'ArrowRight') lane = Math.min(2, lane + 1);
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp')
        send('swipe', { direction: e.key === 'ArrowDown' ? 1 : -1 });
});
window.addEventListener('resize', resize);
resize();
requestAnimationFrame(draw);
send('ready');
