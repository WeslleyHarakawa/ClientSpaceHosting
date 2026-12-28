{{-- Every form: searchable country lists with flags, phone with dialing code, show/hide on passwords. --}}
<style>
    .cs-wrap { position: relative; display: block; }
    .cs-wrap.cs-grow { flex: 1 1 0%; min-width: 0; }
    .cs-eye { position: absolute; right: 10px; top: 50%; transform: translateY(-50%); padding: 4px; display: flex; color: #9ca3af; cursor: pointer; }
    .cs-eye:hover { color: #3b82f6; }
    .cs-pick { display: flex; align-items: center; gap: 8px; width: 100%; text-align: left; cursor: pointer; }
    .cs-pick img, .cs-list img { width: 22px; height: 15px; object-fit: cover; border-radius: 2px; flex: none; }
    .cs-native { position: absolute; left: 0; bottom: 0; width: 100%; height: 1px; opacity: 0; pointer-events: none; }
    .cs-phone { display: flex; gap: 8px; }
    .cs-phone > .cs-wrap { flex: none; }
    .cs-phone > input { flex: 1 1 0%; min-width: 0; }
    .cs-panel { position: absolute; z-index: 60; top: calc(100% + 4px); left: 0; width: max(100%, 290px); border: 1px solid rgba(128,128,128,.4); border-radius: 10px; box-shadow: 0 12px 32px rgba(0,0,0,.35); padding: 8px; }
    .cs-panel input { width: 100%; border: 1px solid rgba(128,128,128,.4); border-radius: 8px; padding: 7px 10px; background: transparent; color: inherit; font-size: 14px; }
    .cs-list { max-height: 240px; overflow-y: auto; margin-top: 6px; }
    .cs-list button { display: flex; align-items: center; gap: 8px; width: 100%; padding: 6px 8px; border-radius: 6px; text-align: left; font-size: 14px; }
    .cs-list button:hover, .cs-list button.cs-on { background: #2563eb; color: #fff; }
    .cs-list small { margin-left: auto; opacity: .7; }
</style>
<script>
(function () {
    const countries = @js(\App\Support\CountryList::forPicker());
    const defaultCountry = @js(\App\Models\Setting::get('country', 'PT'));
    const searchLabel = @js(__('Search...'));
    const byCode = Object.fromEntries(countries.map(c => [c.code, c]));
    const flag = code => 'https://flagcdn.com/' + code.toLowerCase() + '.svg';
    const plain = s => s.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase();
    let closeOpen = null;

    function el(tag, props) { return Object.assign(document.createElement(tag), props || {}); }

    /* the list takes the colors of the field, so it follows the light and dark themes */
    function paint(panel, field) {
        const s = getComputedStyle(field);
        let bg = s.backgroundColor;
        if (bg === 'transparent' || /, 0\)$/.test(bg)) bg = document.documentElement.classList.contains('dark') ? '#111827' : '#ffffff';
        panel.style.backgroundColor = bg;
        panel.style.color = s.color;
    }

    function openPanel(host, field, current, withDial, pick) {
        if (closeOpen) closeOpen();
        const panel = el('div', { className: 'cs-panel' });
        const search = el('input', { type: 'text', placeholder: searchLabel, autocomplete: 'off' });
        const list = el('div', { className: 'cs-list' });
        panel.append(search, list);
        paint(panel, field);
        host.append(panel);

        const close = () => { panel.remove(); document.removeEventListener('pointerdown', outside, true); closeOpen = null; };
        const outside = e => { if (!host.contains(e.target)) close(); };
        closeOpen = close;
        document.addEventListener('pointerdown', outside, true);

        function render() {
            const q = plain(search.value.trim()).replace(/^\+/, '');
            list.textContent = '';
            countries.filter(c => !withDial || c.dial)
                .filter(c => !q || plain(c.name).includes(q) || c.code.toLowerCase() === q || (c.dial && c.dial.startsWith(q)))
                .forEach(c => {
                    const b = el('button', { type: 'button', className: c.code === current ? 'cs-on' : '' });
                    b.append(el('img', { src: flag(c.code), alt: '', loading: 'lazy' }), el('span', { textContent: c.name }));
                    if (withDial) b.append(el('small', { textContent: '+' + c.dial }));
                    b.onclick = () => { close(); pick(c); };
                    list.append(b);
                });
        }
        search.addEventListener('input', render);
        search.addEventListener('keydown', e => {
            if (e.key === 'Escape') close();
            if (e.key === 'Enter') { e.preventDefault(); list.querySelector('button')?.click(); }
        });
        render();
        list.querySelector('.cs-on')?.scrollIntoView({ block: 'nearest' });
        search.focus({ preventScroll: true });
    }

    function countrySelect(select) {
        const wrap = el('span', { className: 'cs-wrap' });
        const button = el('button', { type: 'button', className: select.className + ' cs-pick' });
        select.before(wrap);
        wrap.append(button, select);
        select.classList.add('cs-native');
        select.tabIndex = -1;
        const draw = () => {
            button.textContent = '';
            const c = byCode[select.value];
            if (c) button.append(el('img', { src: flag(c.code), alt: '' }));
            button.append(el('span', { textContent: c ? c.name : (select.options[select.selectedIndex]?.text || '—') }));
        };
        draw();
        select.addEventListener('change', draw);
        button.onclick = () => openPanel(wrap, button, select.value, false, c => {
            select.value = c.code;
            select.dispatchEvent(new Event('change', { bubbles: true }));
        });
    }

    /* the longest dialing code at the start of the number; a shared code (+1) keeps the preferred country */
    function fromNumber(value, preferred) {
        const m = value.replace(/[\s().-]/g, '').match(/^(?:\+|00)(\d+)/);
        if (!m) return null;
        const hits = countries.filter(c => c.dial && m[1].startsWith(c.dial));
        const size = Math.max(0, ...hits.map(c => c.dial.length));
        const best = hits.filter(c => c.dial.length === size);
        return best.find(c => c.code === preferred) || best.find(c => ['US', 'GB', 'RU', 'IT', 'AU', 'NO', 'MA'].includes(c.code)) || best[0] || null;
    }

    function phone(input) {
        const row = el('span', { className: 'cs-phone' });
        const wrap = el('span', { className: 'cs-wrap' });
        const button = el('button', { type: 'button', className: input.className + ' cs-pick' });
        button.style.width = 'auto';
        input.before(row);
        wrap.append(button);
        row.append(wrap, input);
        const select = () => (input.name === 'company_phone' && input.form?.querySelector('select[name=company_country]')) || input.form?.querySelector('select[name=country]');
        const preferred = () => byCode[select()?.value] ? select().value : defaultCountry;
        let country = fromNumber(input.value, preferred()) || byCode[preferred()] || byCode.PT;
        const draw = () => {
            button.textContent = '';
            button.append(el('img', { src: flag(country.code), alt: country.name }), el('span', { textContent: '+' + country.dial }));
        };
        draw();
        button.onclick = () => openPanel(wrap, input, country.code, true, c => {
            const rest = input.value.replace(new RegExp('^\\s*(\\+|00)\\s*' + country.dial), '').replace(/^\s*(\+|00)\d*/, '').trim();
            country = c;
            input.value = '+' + c.dial + ' ' + rest;
            draw();
            input.focus();
        });
        input.addEventListener('input', () => { const c = fromNumber(input.value, country.code); if (c) { country = c; draw(); } });
        input.form?.addEventListener('change', e => {
            if (e.target === select() && !input.value.trim() && byCode[e.target.value]?.dial) { country = byCode[e.target.value]; draw(); }
        });
        // what the button shows is what gets saved
        input.form?.addEventListener('submit', () => {
            const v = input.value.trim();
            if (v && !/^(\+|00)/.test(v)) input.value = '+' + country.dial + ' ' + v;
            if (/^\+\d+$/.test(input.value.trim()) && input.value.trim() === '+' + country.dial) input.value = '';
        });
    }

    const eyeOn = '<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>';
    const eyeOff = '<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path stroke-linecap="round" d="M4 4l16 16"/></svg>';

    function password(input) {
        const wrap = el('span', { className: 'cs-wrap' + (input.classList.contains('flex-1') ? ' cs-grow' : '') });
        const button = el('button', { type: 'button', className: 'cs-eye', innerHTML: eyeOn, title: @js(__('Show or hide')) });
        input.before(wrap);
        wrap.append(input, button);
        input.style.width = '100%';
        input.style.paddingRight = '42px';
        button.onclick = () => {
            const hidden = input.type === 'password';
            input.type = hidden ? 'text' : 'password';
            button.innerHTML = hidden ? eyeOff : eyeOn;
        };
    }

    /* what each country calls its postal code, and an example of one */
    const postal = { US: ['ZIP Code', '12345'], GB: ['Postcode', 'SW1A 1AA'], AU: ['Postcode', '2000'], NZ: ['Postcode', '6011'], NL: ['Postcode', '1234 AB'],
        BR: ['CEP', '00000-000'], PT: ['Código Postal', '0000-000'], ES: ['Código Postal', '28001'], MX: ['Código Postal', '01000'], AR: ['Código Postal', 'C1000'],
        CL: ['Código Postal', '8320000'], CO: ['Código Postal', '110111'], PE: ['Código Postal', '15001'], FR: ['Code Postal', '75001'], IT: ['CAP', '00100'],
        DE: ['PLZ', '10115'], AT: ['PLZ', '1010'], CH: ['PLZ / NPA', '8001'], IE: ['Eircode', 'D02 X285'], IN: ['PIN Code', '110001'] };
    const zipDefault = @js(__('Postal code'));
    /* what the first level below the country is called there */
    const regionName = {
        state: [@js(__('State')), 'US BR AU DE MX IN AT VE NG MY SD MM FM PW'],
        province: [@js(__('Province')), 'CA ES IT AR CN ZA NL PK AF ID IR PH VN TH CU DO EC CR PA AO MZ BE TR'],
        district: [@js(__('District')), 'PT IL CY BD NP UG'],
        prefecture: [@js(__('Prefecture')), 'JP GR'],
        canton: [@js(__('Canton')), 'CH'],
    };
    const regionDefault = @js(__('State / Region'));
    let regionsFile = null;
    const regions = () => regionsFile ??= fetch(@js(asset('data/subdivisions.json'))).then(r => r.ok ? r.json() : {}).catch(() => ({}));

    function setLabel(field, text) {
        const label = field?.closest('div')?.querySelector('label');
        if (label) label.textContent = text + (field.required ? ' *' : '');
    }

    /* state becomes a list of the chosen country's regions; the postal code takes its local name */
    function address(select) {
        const prefix = select.name === 'company_country' ? 'company_' : '';
        const zip = select.form?.querySelector('input[name=' + prefix + 'zip]');
        const typed = select.form?.querySelector('input[name=' + prefix + 'state]');
        let current = typed;

        async function update() {
            const code = select.value;
            if (zip) {
                setLabel(zip, postal[code]?.[0] || zipDefault);
                zip.placeholder = postal[code]?.[1] || '';
            }
            if (!typed) return;
            const list = (await regions())[code];
            if (select.value !== code) return;
            const value = current.value;
            let next = typed;
            if (list) {
                next = el('select', { name: typed.name, id: typed.id, className: typed.className, required: typed.required });
                next.append(new Option('—', ''));
                // a saved abbreviation or a full name both find their line
                const found = list.find(([v, name]) => [plain(v), plain(name)].includes(plain(value.trim())));
                list.forEach(([v, name]) => next.append(new Option(name, v)));
                if (value.trim() && !found) next.append(new Option(value, value));
                next.value = found ? found[0] : value.trim() ? value : '';
            } else {
                typed.value = value;
            }
            if (next !== current) { current.replaceWith(next); current = next; }
            setLabel(current, Object.values(regionName).find(([, codes]) => codes.split(' ').includes(code))?.[0] || regionDefault);
        }
        // another country has other regions
        select.addEventListener('change', () => { if (current) current.value = ''; update(); });
        update();
    }

    function start() {
        document.querySelectorAll('select[name=country], select[name=company_country]').forEach(address);
        document.querySelectorAll('select[name=country], select[name=company_country]').forEach(countrySelect);
        document.querySelectorAll('input[name=phone], input[name=company_phone]').forEach(phone);
        // fields that already have their own eye (login, register, Cloudflare token) are left alone
        document.querySelectorAll('input[type=password]').forEach(i => {
            if (!i.hasAttribute(':type') && !i.hasAttribute('x-bind:type') && i.id !== 'cf_token') password(i);
        });
    }
    document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', start) : start();
})();
</script>
