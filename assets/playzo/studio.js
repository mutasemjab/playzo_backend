import { api } from './api.js';

const labels = {
    pending: 'قيد المراجعة',
    rejected: 'تحتاج تعديل',
    published: 'منشورة',
    archived: 'مؤرشفة',
};

export function createStudio({ modal, append, button, element, handle }) {
    const path = 'developer/games';

    async function library(page = 1) {
        const response = await api(path + '?page=' + page);
        modal('استوديو المطوّرين');
        button('إضافة لعبة HTML5', () => edit(), true);
        if (!response.data.length) append('p', 'أرسل رابط لعبتك وصورة الغلاف لمراجعتها قبل النشر.');
        for (const game of response.data) {
            button(game.name + ' · ' + labels[game.status], () => analytics(game));
        }
        if (response.next_page_url) button('التالي', () => library(page + 1));
        if (page > 1) button('السابق', () => library(page - 1));
    }

    async function analytics(game) {
        const { data } = await api(path + '/' + game.id + '/analytics');
        modal(game.name);
        append('p', labels[game.status]);
        if (game.review_note) append('p', game.review_note);
        append('p', data.players + ' لاعب · ' + data.plays + ' جولة · ' + data.seconds + ' ثانية');
        append('p', 'الرصيد التقديري بالدولار ' + (data.estimated_usd_micros / 1e6).toFixed(4));
        const rate = data.rate_usd_micros / 1e6;
        append(
            'small',
            'لكل لاعب مختلف في اليوم ' +
                rate +
                ' دولار عن أول جولة موقّعة مدتها ١٠ ثوانٍ على الأقل. لا تُحسب جولات المطوّر. لا يوجد دفع تلقائي.',
        );
        if (game.signed_scores) {
            button('إظهار مفتاح خادم اللعبة', async () => {
                const result = await api(path + '/' + game.id + '/key');
                append('p', 'خزّنه على الخادم فقط. لا تضعه في اللعبة أو التطبيق.');
                const field = append('input');
                field.value = result.signing_key;
                field.readOnly = true;
                field.dir = 'ltr';
                field.select();
            });
        }
        if (['rejected', 'pending'].includes(game.status)) button('تعديل الطلب', () => edit(game));
        button('كل الألعاب', () => library());
    }

    async function edit(game = {}) {
        const { data } = await api('categories');
        modal(game.id ? 'تعديل الطلب' : 'لعبة جديدة');
        const form = append('form');
        function field(key, label, type = 'text', required = true, value = '') {
            const line = element('label', label);
            const input = element(type === 'select' ? 'select' : 'input');
            input.name = key;
            input.required = required;
            input.dir = 'auto';
            if (type !== 'select') input.type = type;
            if (type !== 'file') input.value = game[key] ?? value;
            line.append(input);
            form.append(line);
            return input;
        }
        field('name', 'اسم اللعبة');
        field('description', 'وصف وطريقة اللعب');
        field('url', 'رابط اللعبة HTTPS', 'url');
        const category = field('category_id', 'التصنيف', 'select');
        for (const item of data)
            category.add(new Option(item.name_ar, item.id, false, item.id === game.category_id));
        field('image', 'غلاف JPG أو PNG أو WebP', 'file', false).accept =
            'image/jpeg,image/png,image/webp';
        field('preview_url', 'رابط فيديو معاينة اختياري', 'url', false);
        field('target_score', 'هدف الإتقان', 'number', true, 100).min = 1;
        field('max_score', 'الحد الأعلى للنقاط', 'number', true, 1000000).min = 1;
        const mode = field('signed_scores', 'طريقة تسجيل النتائج', 'select');
        mode.add(new Option('ترفيهية', '0'));
        mode.add(new Option('توقيع خادم اللعبة', '1', false, !!game.signed_scores));
        const submit = element('button', 'إرسال للمراجعة', 'action');
        form.append(submit);
        form.onsubmit = handle(async (event) => {
            event.preventDefault();
            submit.disabled = true;
            const body = new FormData(form);
            if (!body.get('image').name) body.delete('image');
            if (game.id) body.set('_method', 'PUT');
            try {
                await api(path + (game.id ? '/' + game.id : ''), 'POST', body);
                await library();
            } finally {
                submit.disabled = false;
            }
        });
        button('رجوع', () => library());
    }
    return () => library();
}
