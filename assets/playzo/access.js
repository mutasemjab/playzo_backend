import { api } from './api.js';
import { countries } from './calling.js';

function flag(iso) {
    const image = document.createElement('img');
    image.src = new URL('./flags/'+iso.toLowerCase()+'.svg', import.meta.url).href;
    image.width = 26;
    image.height = 19;
    image.alt = '';
    image.loading = 'lazy';
    return image;
}
const digits = text => text.replace(/[٠-٩۰-۹]/g, c => String(c.charCodeAt(0) % 16));

function phoneField(form, data, element) {
    const wrapper = element('div', null, 'phone-line');
    const picker = element('details');
    const selected = element('summary');
    const search = element('input');
    search.type = 'search';
    search.placeholder = 'ابحث عن دولة أو مقدمة';
    search.dir = 'auto';
    const list = element('div', null, 'country-options');
    const region = element('input');
    region.type = 'hidden';
    region.name = 'phone_region';
    const pick = ([iso, prefix, ar]) => {
        selected.replaceChildren(flag(iso),' '+prefix+' ▾');
        selected.title = ar;
        region.value = iso;
        picker.open = false;
    };
    pick(countries.find(([iso]) => iso === (data.phone_region || 'JO')));
    const entries = [...countries].sort((a,b) => a[2].localeCompare(b[2],'ar'));
    function filter() {
        list.replaceChildren();
        const q = digits(search.value.trim()).toLowerCase();
        for (const entry of entries) {
            if (!entry.join(' ').toLowerCase().includes(q)) continue;
            const [iso, prefix, name] = entry;
            const option = element('button');
            option.append(flag(iso),name);
            option.type = 'button';
            option.append(element('bdi',prefix));
            option.onclick = () => pick(entry);
            list.append(option);
        }
    }
    search.oninput = filter;
    search.onkeydown = e => { if (e.key === 'Enter') e.preventDefault(); };
    picker.ontoggle = () => {
        if (!picker.open) return;
        search.value = '';
        filter();
        search.focus();
    };
    const menu = element('div',null,'country-menu');
    menu.append(search, list);
    picker.append(selected,menu);
    const number = element('input');
    number.type = 'tel';
    number.autocomplete = 'tel-national';
    number.name = 'phone';
    number.placeholder = 'رقم الهاتف';
    number.setAttribute('aria-label','رقم الهاتف');
    number.value = data.phone || '';
    number.maxLength = 40;
    number.required = true;
    wrapper.append(picker,number,region);
    form.append(wrapper);
}

export function accessForm(ui, register, done) {
    const { modal, append, button, element, handle } = ui;
    const data = {};
    let purpose, challenge, proof;
    const titles = { login:'تسجيل الدخول', register:'أنشئ حسابك', reset:'استرجاع الحساب', verify:'تأكيد البريد', password:'كلمة المرور الجديدة' };
    const labels = {email:'البريد الإلكتروني',name:'الاسم',password:'كلمة المرور',confirmation:'أعد كتابة كلمة المرور',code:'رمز التحقق'};
    const send = async () => {
        challenge = await api('auth/code','POST',{email:data.email,purpose});
        proof = null;
        render('verify');
    };
    function render(step) {
        modal(titles[step]);
        const recovering = step === 'reset';
        const checking = step === 'verify';
        const creating = step === 'register';
        const resetting = step === 'password';
        if (checking) {
            append('p',purpose === 'reset' ? 'إن كان بريدك مسجّلًا سيصلك رمز صالح لعشر دقائق.' : 'أدخل الرمز خلال عشر دقائق.');
            append('p', data.email).dir='ltr';
        } else if (recovering) append('p','استخدم بريد حسابك. إذا لم تربط رقم هاتف سابقًا، ستتمكن من إضافته بعد التحقق.');
        else if (resetting && proof.needs_phone) append('p','أضف رقمًا لتسجيل الدخول دون فقدان نقاطك.');
        else if (!resetting) append('small','نحفظ سجل الألعاب ومدة الجولات ونتائجها للتوصيات وتحليل اللعب من قبل المشرفين المخوّلين. يمكنك اللعب كضيف.');
        const form = append('form');
        function field(name, type='text') {
            const label=element('label',labels[name]);
            const input=element('input');
            input.type=type;
            input.name=name;
            input.required=true;
            input.dir=name==='name'?'auto':'ltr';
            if (name==='code') {
                input.autocomplete='one-time-code';
                input.inputMode='numeric';
                input.maxLength=input.minLength=challenge.digits;
                input.className='otp-entry';
            } else if(type==='password') {
                input.autocomplete=step==='login'?'current-password':'new-password';
                input.minLength=step==='login'?1:8;
                input.maxLength=72;
            } else {
                input.value=data[name]||'';
                input.maxLength=name==='name'?60:255;
                if (name==='email' && proof) input.readOnly=true;
            }
            label.append(input);
            form.append(label);
        }
        if (creating) field('name');
        if (creating || step==='login'|| (resetting && proof.needs_phone)) phoneField(form,data,element);
        if (creating || recovering) field('email','email');
        if (checking) field('code');
        if (!checking && !recovering) field('password','password');
        if (resetting) field('confirmation','password');
        const submit=element('button', checking?'تأكيد الرمز':recovering || (creating&&!proof)?'إرسال الرمز':resetting?'تغيير كلمة المرور':creating?'تسجيل':'دخول','action');
        form.append(submit);
        form.onsubmit=handle(async e=>{
            e.preventDefault();
            if (submit.disabled) return;
            submit.disabled=true;
            try {
                const fields=Object.fromEntries(new FormData(form));
                if(step==='login') return await done((await api('login','POST',fields)).data);
                if (resetting) {
                    if(fields.password!==fields.confirmation) throw new Error('كلمتا المرور غير متطابقتين');
                    await api('password/reset','POST',{email:data.email,ticket:proof.ticket,...fields});
                    proof=null;
                    render('login');
                    append('p','تم تغيير كلمة المرور. ادخل برقم الهاتف.');
                    return;
                }
                if(!checking) {
                    Object.assign(data,fields);
                    purpose=step;
                    if (!proof) return await send();
                }
                if(checking) proof=await api('auth/verify','POST',{email:data.email,purpose,code:digits(fields.code)});
                if(purpose==='reset')return render('password');
                try {
                    const result=await api('register','POST',{...data,ticket:proof.ticket});
                    await done(result.data);
                } catch(error) {
                    render('register');
                    throw error;
                }
            } finally {
                submit.disabled=false;
            }
        });
        if(checking){
            let remaining=challenge.retry_after;
            const resend=button('إعادة الإرسال ('+remaining+')',send);
            resend.disabled=true;
            const timer=setInterval(()=>{
                if (!resend.isConnected || --remaining<=0) {
                    clearInterval(timer);resend.disabled=false;resend.textContent='إعادة إرسال الرمز';
                } else resend.textContent='إعادة الإرسال ('+remaining+')';
            },1000);
        }
        const go = target => {
            proof=null;delete data.password;
            render(target);
        };
        if(checking || proof)button('تعديل البريد الإلكتروني',()=>go(purpose));
        if(step==='login')button('نسيت كلمة المرور؟',()=>go('reset'));
        button(step==='login'?'إنشاء حساب جديد':'عندي حساب',()=>go(step==='login'?'register':'login'));
    }
    render(register?'register':'login');
}
