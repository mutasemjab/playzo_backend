import { api, loggedIn, signOut } from './api.js';

import { createStudio } from './studio.js';

const studio = createStudio({ modal, append, button, element, handle });
const $ = (id) => document.getElementById(id);
const sheet = $('sheet');
const content = $('content');
const params = document.body.dataset;
let games = [],
    index = 0,
    frame,
    prepared,
    challenge,
    code,
    session,
    feed = 'feed',
    nextPage;
let timer,
    loader,
    loadId = 0,
    switching = false,
    lastWheel = 0,
    touchY;
let profile = null;
const current = () => games[index];
const base = () => 'games/' + current().id;
const isDemo = (game) => game && game.url.startsWith(new URL('../../demo/', params.api + '/').href);

function element(tag, text, className) {
    const node = document.createElement(tag);
    if (text != null) node.textContent = text;
    if (className) node.className = className;
    return node;
}
function append(tag, text, className) {
    const node = element(tag, text, className);
    content.append(node);
    return node;
}
function message(text) {
    if (sheet.open) {
        content.querySelector('.error')?.remove();
        append('p', text, 'error');
        return;
    }
    clearTimeout(timer);
    $('toast').textContent = text;
    $('toast').hidden = false;
    timer = setTimeout(() => ($('toast').hidden = true), 3200);
}
function handle(fn) {
    return async (...args) => {
        try {
            await fn(...args);
        } catch (error) {
            message(error.message);
        }
    };
}
function modal(title) {
    content.replaceChildren();
    append('h2', title);
    if (!sheet.open) sheet.showModal();
}
function button(text, fn, primary = false) {
    const node = append('button', text, primary ? 'action' : '');
    node.onclick = handle(async () => {
        node.disabled = true;
        try {
            await fn();
        } finally {
            node.disabled = false;
        }
    });
    return node;
}
function describe(game) {
    return (
        game.category.name_ar +
        ' · ' +
        game.play_count +
        ' لعب' +
        (game.rating ? ' · ★ ' + game.rating : '')
    );
}
function queue() {
    $('queue').replaceChildren();
    $('position').textContent = index + 1 + ' / ' + games.length;
    games.forEach((game, i) => {
        const row = element('button', null, 'queue-item' + (i === index ? ' current' : ''));
        const img = element(game.cover_url ? 'img' : 'div', null, 'thumbnail');
        if (game.cover_url) {
            img.src = game.cover_url;
            img.alt = '';
            img.loading = 'lazy';
            img.referrerPolicy = 'no-referrer';
        }
        const label = element('div');
        label.append(element('strong', game.name), element('small', game.category.name_ar));
        row.append(img, label);
        row.onclick = handle(() => open(i));
        $('queue').append(row);
    });
    $('queue').querySelector('.current')?.scrollIntoView({ block: 'nearest' });
}
function prepare(game) {
    prepared?.remove();
    prepared = null;
    if (!game || game.id === current().id || navigator.connection?.saveData || game.provider) return;
    if (isDemo(game)) {
        prepared = createFrame(game);
        prepared.hidden = true;
        $('screen').append(prepared);
    } else {
        prepared = element('link');
        prepared.rel = 'prefetch';
        prepared.as = 'document';
        prepared.href = game.url;
        prepared.referrerPolicy = 'no-referrer';
        document.head.append(prepared);
    }
}
function createFrame(game) {
    const iframe = element('iframe');
    iframe.title = game.name;
    iframe.setAttribute('sandbox', 'allow-scripts');
    iframe.referrerPolicy = 'no-referrer';
    iframe.src = game.url;
    iframe.onload = () => {
        iframe.dataset.loaded = 'yes';
        if (iframe === frame) loaded();
    };
    iframe.onerror = () => {
        if (iframe === frame) failed();
    };
    return iframe;
}
function failed() {
    clearTimeout(loader);
    $('loading').hidden = false;
    $('loading').textContent = 'تعذّر تشغيل اللعبة';
    const retry = element('button', 'حاول مرة ثانية', 'action');
    retry.onclick = handle(() => (games.length ? open(index, challenge, code) : boot()));
    $('loading').append(retry);
}
function loaded() {
    clearTimeout(loader);
    $('loading').hidden = true;
    if (!isDemo(current())) handle(start)();
}
function display() {
    const game = current();
    const usePrepared = prepared?.tagName === 'IFRAME' && prepared.src === game.url;
    frame?.remove();
    clearTimeout(loader);
    frame = usePrepared ? prepared : createFrame(game);
    if (usePrepared) prepared = null;
    frame.hidden = false;
    $('loading').hidden = false;
    $('loading').textContent = 'جاري التحميل…';
    loader = setTimeout(failed, 12000);
    if (!usePrepared) $('screen').append(frame);
    if (frame.dataset.loaded) loaded();
    $('provider').hidden = !game.provider;
    $('board').hidden = game.score_mode === 'time_only';
    if (game.provider === 'Mentogames') {
        $('credit').textContent = game.name;
        $('credit').href = game.url.replace('/embed/', '/game/');
    }
    $('title').textContent = game.name;
    $('meta').textContent = describe(game);
    $('favorite').classList.toggle('liked', game.is_favorite);
    $('banner').hidden = !challenge;
    $('banner').textContent = challenge
        ? (challenge.type === 'friend' ? 'تحدّي صديق' : challenge.title) + ' · الهدف ' + challenge.target
        : '';
    queue();
    prepare(games[(index + 1) % games.length]);
}
// Session writes stay ordered while the next frame can appear immediately.
let writes = Promise.resolve();
function serialize(action) {
    const request = writes.then(action);
    writes = request.catch(() => {});
    return request;
}

async function finish(data = {}) {
    const round = session;
    session = null;
    if (!round?.id) return;
    return (await serialize(() => api('sessions/' + round.id + '/finish', 'POST', data))).data;
}
function pulse(leave = false) {
    if (!session?.id || (!leave && document.hidden)) return;
    const id = session.id;
    api('sessions/' + id + '/pulse', 'POST', { leave }).catch(() => {});
}
setInterval(() => pulse(), 15000);
document.addEventListener('visibilitychange', () => {
    if (document.hidden) leave();
    else if (frame && !session && !sheet.open && frame.dataset.loaded) display();
});
window.addEventListener('pagehide', leave);
function leave() {
    if (session?.id && !challenge && Date.now() - session.at >= 1000) {
        finish()
            .then((result) => {
                if (result) profile = result.profile;
            })
            .catch(() => {});
    } else if (session?.id) {
        pulse(true);
    }
    session = null;
}
async function open(i, target = null, shareCode = null) {
    if (switching || !games.length) return;
    switching = true;
    try {
        sheet.close();
        loadId++;
        leave();
        index = i;
        challenge = target;
        code = shareCode;
        display();
    } finally {
        switching = false;
    }
}
async function start() {
    if (session) return;
    const version = loadId;
    session = { starting: true };
    try {
        let round = {};
        if (loggedIn()) {
            const body = { challenge_id: challenge?.id, code };
            const path = base() + '/sessions';
            const response = await serialize(() =>
                version === loadId ? api(path, 'POST', body) : null,
            );
            if (!response) return;
            round = response.data;
        }
        if (version !== loadId || document.hidden) {
            if (round.id) api('sessions/' + round.id + '/pulse', 'POST', { leave: true }).catch(() => {});
            if (version === loadId) session = null;
            return;
        }
        session = { ...round, at: Date.now() };
        frame.contentWindow.postMessage(
            { type: 'playzo:init', id: round.id, progress: round.progress, challenge },
            '*',
        );
    } catch (error) {
        if (version === loadId) {
            session = null;
            failed();
        }
        throw error;
    }
}
async function load(mode) {
    const result = await api(mode);
    const list = result.data;
    let target = null,
        invite = null;
    if (params.code && mode === 'feed') {
        const link = await api('shares/' + params.code);
        const existing = list.findIndex((g) => g.id === link.game.id);
        if (existing >= 0) list.splice(existing, 1);
        list.unshift(link.game);
        if (link.data.active) {
            target = link.data.challenge;
            invite = params.code;
        } else if (link.data.challenge) message('انتهى التحدي، تقدر تلعب جولة عادية');
        params.code = '';
    }
    if (!list.length) {
        if (!games.length) {
            $('loading').textContent = 'لسه ما تم نشر ألعاب';
            $('gestures').hidden = true;
        }
        return message('ما في ألعاب في هالقسم حاليًا');
    }
    $('gestures').hidden = false;
    games = list;
    nextPage = result.links.next ? 2 : null;
    feed = mode;
    document
        .querySelectorAll('[data-feed]')
        .forEach((n) => n.classList.toggle('selected', n.dataset.feed === mode));
    await open(0, target, invite);
}
async function move(step) {
    if (!games.length || sheet.open || switching) return;
    if (step === 1 && index === games.length - 1 && nextPage) {
        const query = new URLSearchParams();
        if (games.length <= 100) games.forEach((game) => query.append('exclude[]', game.id));
        else query.set('page', nextPage);
        const result = await api(feed + '?' + query);
        nextPage = result.links.next ? nextPage + 1 : null;
        games.push(...result.data.filter((g) => !games.some((old) => old.id === g.id)));
    }
    await open((index + step + games.length) % games.length);
}
async function jump(id, target = null) {
    const i = games.findIndex((g) => g.id === id);
    if (i !== -1) return open(i, target);
    games.push((await api('games/' + id)).data);
    return open(games.length - 1, target);
}
function account(register = false) {
    if (profile && loggedIn()) {
        modal(profile.name);
        append(
            'p',
            [profile.title, 'المستوى ' + profile.level, profile.xp + ' XP', profile.coins + ' عملة']
                .filter(Boolean)
                .join(' · '),
        );
        append('p', 'سلسلة الدخول ' + profile.streak + ' يوم');
        if (Number.isInteger(profile.daily_originals)) {
            append('p', profile.daily_originals === 3 ? 'أنجزت ثلاثية اليوم! ربحت ٤٠ XP و٨ عملات.' :
                'ثلاثية اليوم · ' + profile.daily_originals + '/3. حقّق الهدف في ثلاث ألعاب مختلفة من ألعابنا لربح ٤٠ XP و٨ عملات.');
        }
        if (profile.achievements.length) {
            const select = append('select');
            select.add(new Option('بدون لقب', ''));
            const titles = new Set(profile.achievements.map((badge) => badge.title));
            for (const title of titles)
                select.add(new Option('✦ ' + title, title, false, title === profile.title));
            select.onchange = handle(async () => {
                profile = (await api('me', 'PATCH', { title: select.value || null })).data;
                account();
            });
        }
        button('تفضيلات الألعاب', interests);
        button('ألعابي المفضلة', () => load('favorites'));
        button('لعبتها مؤخرًا', () => load('recent'));
        button('استوديو المطوّرين', studio);
        button('تسجيل الخروج', async () => {
            await api('logout', 'POST');
            signOut();
            location.reload();
        });
        return;
    }
    modal(register ? 'أنشئ حسابك' : 'تسجيل الدخول');
    const form = append('form');
    append('small', 'عند الدخول نحفظ سجل الألعاب ومدة الجولات ونتائجها للتوصيات وتحليل اللعب من قبل المشرفين المخوّلين. يمكنك اللعب كضيف.');
    const fields = register ? ['name', 'country', 'email', 'password'] : ['email', 'password'];
    const labels = {
        name: 'الاسم',
        country: 'رمز الدولة مثل JO (اختياري)',
        email: 'البريد الإلكتروني',
        password: 'كلمة المرور',
    };
    for (const field of fields) {
        const label = element('label', labels[field]);
        const input = element('input');
        input.name = field;
        input.type = ['email', 'password'].includes(field) ? field : 'text';
        input.required = field !== 'country';
        input.dir = 'auto';
        if (field === 'country') input.maxLength = 2;
        if (field === 'password') input.minLength = 8;
        label.append(input);
        form.append(label);
    }
    form.append(element('button', register ? 'إنشاء حساب' : 'دخول', 'action'));
    form.onsubmit = handle(async (e) => {
        e.preventDefault();
        const data = Object.fromEntries(new FormData(form));
        if (data.country) data.country = data.country.toUpperCase();
        await api(register ? 'register' : 'login', 'POST', data);
        location.reload();
    });
    button(register ? 'عندي حساب' : 'إنشاء حساب جديد', () => account(!register));
}
async function interests() {
    const categories = (await api('categories')).data;
    const selected = new Set(profile.preferred_categories);
    modal('تفضيلات الألعاب');
    categories.forEach((category) => {
        const item = button(
            category.name_ar,
            () => {
                if (selected.has(category.id)) selected.delete(category.id);
                else selected.add(category.id);
                item.classList.toggle('action', selected.has(category.id));
            },
            selected.has(category.id),
        );
    });
    button('حفظ التفضيلات', async () => {
        profile = (await api('me', 'PATCH', { preferred_categories: [...selected] })).data;
        await load('feed');
    });
}
async function details() {
    const result = await api(base());
    const game = result.data;
    modal(game.name);
    if (game.preview_url || game.cover_url) {
        const preview = append(game.preview_url ? 'video' : 'img');
        preview.controls = true;
        preview.src = game.preview_url || game.cover_url;
    }
    append('p', game.description);
    append('p', describe(game) + ' · أعلى نتيجة ' + (game.high_score ?? '—'));
    append(
        'small',
        game.score_mode === 'time_only' ? 'يُسجّل وقت اللعب، والنتائج تبقى داخل اللعبة.' : game.score_mode === 'signed' ? 'نتائج بتوقيع خادم اللعبة' : 'نتائج ترفيهية غير موثّقة',
    );
    const select = append('select');
    select.add(new Option('قيّم اللعبة', ''));
    for (let n = 1; n <= 5; n++) select.add(new Option('★'.repeat(n), n, false, n === game.my_rating));
    select.onchange = handle(async () => {
        if (!loggedIn()) return account();
        await api(base() + '/state', 'PUT', { rating: Number(select.value) || null });
        const fresh = (await api(base())).data;
        games[index] = fresh;
        $('meta').textContent = describe(fresh);
        sheet.close();
    });
    for (const target of game.challenges) challengeButton(target);
    if (result.similar.length) append('p', 'ألعاب مشابهة');
    for (const item of result.similar) button(item.name, () => jump(item.id));
}
function challengeButton(target) {
    const limit = target.time_limit ? ' · ' + target.time_limit + ' ثانية' : '';
    button(target.title + ' · ' + target.target + ' نقطة' + limit, () => jump(target.game_id, target));
}
async function board(country = false) {
    const query = new URLSearchParams();
    if (challenge) query.set('challenge_id', challenge.id);
    if (code) query.set('code', code);
    if (country) query.set('country', profile.country);
    const scores = (await api(base() + '/leaderboard?' + query)).data;
    modal(challenge?.title || current().name);
    append('p', country ? 'ترتيب ' + profile.country : 'الترتيب العالمي');
    if (current().score_mode === 'casual') append('small', 'النتائج غير موثّقة');
    if (profile?.country) button(country ? 'العالم' : 'دولتي', () => board(!country));
    if (!scores.length) append('p', 'ما في نتائج حتى الآن');
    for (const entry of scores) {
        const row = append('div', null, 'rank');
        row.append(element('span', entry.rank + '. ' + entry.name), element('strong', entry.score));
    }
}
async function share(friend = false, roundId) {
    if (!loggedIn()) return account();
    const { data } = await api(base() + '/shares', 'POST', { challenge: friend, session_id: roundId });
    modal(current().name);
    append('p', data.message);
    const link = append('input');
    link.readOnly = true;
    link.dir = 'ltr';
    link.value = data.url;
    if (navigator.share)
        button('مشاركة', () => navigator.share({ text: data.message, url: data.url }), true);
    const copy = button(
        'نسخ الرابط',
        async () => {
            link.select();
            if (navigator.clipboard) await navigator.clipboard.writeText(data.url);
            else if (!document.execCommand('copy')) return;
            copy.textContent = 'تم النسخ';
        },
        !navigator.share,
    );
}
window.addEventListener(
    'message',
    handle(async (e) => {
        if (!frame || e.source !== frame.contentWindow || e.origin !== 'null' || !e.data) return;
        const { type, score, signature, progress, direction } = e.data;
        if (type === 'playzo:swipe' && (isDemo(current()) || current().original)) return move(direction === 1 ? 1 : -1);
        if (type === 'playzo:start' && isDemo(current())) return start();
        if (type === 'playzo:error') {
            leave();
            return failed();
        }
        if (current().score_mode === 'time_only') return;
        if (type === 'playzo:save' && session?.id) await api(base() + '/state', 'PUT', { progress });
        if (
            type !== 'playzo:finish' ||
            !session ||
            session.starting ||
            !Number.isSafeInteger(score) ||
            score < 0
        )
            return;
        const id = session.id;
        const version = loadId;
        const result = await finish({ score, signature });
        if (version !== loadId) return;
        modal(current().name);
        append('div', score, 'score');
        if (result) {
            profile = result.profile;
            append('p', result.challenge_won ? 'فزت بالتحدّي!' : 'أفضل نتيجة لك ' + result.best_score);
            for (const reward of result.rewards)
                append('p', '+' + reward.xp + ' XP · +' + reward.coins + ' عملة');
            if (score < current().max_score) button('تحدَّ صديقًا', () => share(true, id), true);
            current().my_best = result.best_score;
            current().play_count++;
            $('meta').textContent = describe(current());
        } else {
            if (challenge) append('p', score >= challenge.target ? 'فزت بالتحدّي!' : 'جرّب مرة ثانية');
            button('انضم لحفظ الجولات القادمة', () => account(true), true);
        }
        button('إعادة اللعب', () => open(index, challenge, code));
    }),
);
$('close').onclick = () => sheet.close();
$('profile').onclick = () => account();
$('details').onclick = handle(details);
$('board').onclick = handle(() => board());
$('share-game').onclick = handle(() => share());
$('reload').onclick = handle(() => open(index, challenge, code));
$('favorite').onclick = handle(async () => {
    if (!loggedIn()) return account();
    const game = current();
    const { data } = await api(base() + '/state', 'PUT', { favorite: !game.is_favorite });
    game.is_favorite = data.favorite;
    if (game === current()) $('favorite').classList.toggle('liked', data.favorite);
});
$('competitions').onclick = handle(async () => {
    const { data } = await api('challenges');
    modal('التحديات');
    if (!data.length) append('p', 'لا يوجد تحدٍّ نشط');
    data.forEach(challengeButton);
});
document
    .querySelectorAll('[data-feed]')
    .forEach((item) => (item.onclick = handle(() => load(item.dataset.feed))));
$('prev').onclick = handle(() => move(-1));
$('next').onclick = $('swipe').onclick = handle(() => move(1));
$('gestures').addEventListener('pointerdown', (e) => (touchY = e.clientY));
$('gestures').addEventListener(
    'pointerup',
    handle((e) => {
        if (Math.abs(e.clientY - touchY) > 38) return move(e.clientY < touchY ? 1 : -1);
    }),
);
window.addEventListener(
    'keydown',
    handle((e) => {
        if (['ArrowDown', 'ArrowUp'].includes(e.key)) return move(e.key === 'ArrowDown' ? 1 : -1);
    }),
);
window.addEventListener(
    'wheel',
    handle(async (e) => {
        if (
            sheet.open ||
            Math.abs(e.deltaY) < 28 ||
            Date.now() - lastWheel < 600 ||
            e.target.closest('aside')
        )
            return;
        lastWheel = Date.now();
        await move(e.deltaY > 0 ? 1 : -1);
    }),
);
async function boot() {
    if (loggedIn()) {
        try {
            profile = (await api('me')).data;
            $('profile').querySelector('span').textContent = profile.name;
        } catch (error) {
            message(error.message);
        }
    }
    try {
        await load('feed');
    } catch (error) {
        failed();
        message(error.message);
    }
}
boot();
