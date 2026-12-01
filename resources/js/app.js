const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];

// Menu lateral no celular
document.addEventListener('click', (e) => {
    if (e.target.closest('[data-menu-toggle]')) {
        document.body.classList.toggle('menu-open');
    } else if (document.body.classList.contains('menu-open') && !e.target.closest('.sidebar')) {
        document.body.classList.remove('menu-open');
    }
});

// Confirmação antes de excluir
document.addEventListener('submit', (e) => {
    const msg = e.target.dataset.confirm;
    if (msg && !window.confirm(msg)) e.preventDefault();
});

// Linhas de tabela clicáveis
document.addEventListener('click', (e) => {
    const row = e.target.closest('tr[data-href]');
    if (row && !e.target.closest('a, button, input, form')) window.location = row.dataset.href;
});

// Filtros que enviam sozinhos ao mudar
$$('[data-autosubmit]').forEach((form) => {
    form.addEventListener('change', (e) => {
        if (e.target.matches('select, input[type=date], input[type=checkbox], input[type=month]')) form.requestSubmit();
    });
});

// Autocomplete: <div class="ac" data-ac="/busca/usuarios"> <input type=hidden> <input class=input> </div>
$$('[data-ac]').forEach((box) => {
    const hidden = $('input[type=hidden]', box);
    const text = $('input.input', box);
    const list = document.createElement('div');
    list.className = 'ac-list';
    list.hidden = true;
    box.appendChild(list);
    let timer, items = [], pos = -1;

    const render = () => {
        list.innerHTML = '';
        if (!items.length) {
            list.innerHTML = '<div class="ac-item muted">Nada encontrado</div>';
        }
        items.forEach((it, i) => {
            const d = document.createElement('div');
            d.className = 'ac-item' + (i === pos ? ' on' : '');
            d.textContent = it.nome;
            if (it.detalhe) {
                const s = document.createElement('small');
                s.textContent = it.detalhe;
                d.appendChild(s);
            }
            d.addEventListener('mousedown', (ev) => { ev.preventDefault(); pick(it); });
            list.appendChild(d);
        });
        list.hidden = false;
    };
    const pick = (it) => {
        hidden.value = it.id;
        text.value = it.nome;
        list.hidden = true;
        hidden.dispatchEvent(new Event('change', { bubbles: true }));
    };
    const search = async () => {
        const q = text.value.trim();
        if (q.length < 2) { list.hidden = true; return; }
        const url = new URL(box.dataset.ac, window.location.origin);
        url.searchParams.set('q', q);
        const dep = box.dataset.acDepends && document.getElementById(box.dataset.acDepends);
        if (dep && dep.value) url.searchParams.set('empresa_id', dep.value);
        const res = await fetch(url, { headers: { Accept: 'application/json' } });
        items = await res.json();
        pos = -1;
        render();
    };
    text.addEventListener('input', () => {
        hidden.value = '';
        clearTimeout(timer);
        timer = setTimeout(search, 220);
    });
    text.addEventListener('keydown', (e) => {
        if (list.hidden) return;
        if (e.key === 'ArrowDown') { pos = Math.min(pos + 1, items.length - 1); render(); e.preventDefault(); }
        if (e.key === 'ArrowUp') { pos = Math.max(pos - 1, 0); render(); e.preventDefault(); }
        if (e.key === 'Enter' && pos >= 0) { pick(items[pos]); e.preventDefault(); }
        if (e.key === 'Escape') list.hidden = true;
    });
    text.addEventListener('blur', () => setTimeout(() => { list.hidden = true; if (!hidden.value) text.value = ''; }, 150));
});

// Linhas de datas (reservas e visitas)
$$('[data-date-rows]').forEach((wrap) => {
    const tpl = $('template', wrap);
    const rows = $('.date-rows', wrap);
    let n = Date.now();
    const sync = (row) => {
        const per = $('[data-periodo]', row);
        if (!per) return;
        const hasPeriod = per.value !== '';
        $$('[data-hora]', row).forEach((h) => { h.disabled = hasPeriod; if (hasPeriod) h.value = ''; });
    };
    $$('.date-row', rows).forEach(sync);
    wrap.addEventListener('change', (e) => {
        const row = e.target.closest('.date-row');
        if (row && e.target.matches('[data-periodo]')) sync(row);
        if (row && e.target.matches('[data-cancel]')) row.classList.toggle('is-cancelled', e.target.checked);
    });
    wrap.addEventListener('click', (e) => {
        if (e.target.closest('[data-add-date]')) {
            const last = $$('.date-row', rows).pop();
            const html = tpl.innerHTML.replaceAll('__i__', 'n' + (n++));
            rows.insertAdjacentHTML('beforeend', html);
            const novo = $$('.date-row', rows).pop();
            if (last) {
                // repete a última linha no dia seguinte, para agilizar
                const d = $('input[type=date]', last).value;
                if (d) {
                    const next = new Date(d + 'T12:00:00');
                    next.setDate(next.getDate() + 1);
                    $('input[type=date]', novo).value = next.toISOString().slice(0, 10);
                }
                $$('select, input[type=time]', last).forEach((el) => {
                    const twin = $(`[data-field="${el.dataset.field}"]`, novo);
                    if (twin) twin.value = el.value;
                });
            }
            sync(novo);
        }
        const rm = e.target.closest('[data-remove-date]');
        if (rm) {
            const all = $$('.date-row', rows);
            if (all.length > 1) rm.closest('.date-row').remove();
        }
    });
});

// CEP -> endereço (ViaCEP)
$$('[data-cep]').forEach((input) => {
    input.addEventListener('blur', async () => {
        const cep = input.value.replace(/\D/g, '');
        if (cep.length !== 8) return;
        try {
            const r = await (await fetch(`https://viacep.com.br/ws/${cep}/json/`)).json();
            if (r.erro) return;
            const f = input.form;
            const set = (name, v) => { if (f.elements[name] && !f.elements[name].value) f.elements[name].value = v || ''; };
            set('logradouro', r.logradouro); set('bairro', r.bairro); set('municipio', r.localidade); set('estado', r.uf);
        } catch (_) { /* sem internet: segue manual */ }
    });
});

// CNPJ -> dados da empresa (BrasilAPI)
$$('[data-cnpj-lookup]').forEach((btn) => {
    btn.addEventListener('click', async () => {
        const f = btn.form;
        const cnpj = f.elements.cnpj.value.replace(/\D/g, '');
        if (cnpj.length !== 14) return alert('Informe um CNPJ com 14 dígitos.');
        btn.disabled = true;
        try {
            const r = await (await fetch(`https://brasilapi.com.br/api/cnpj/v1/${cnpj}`)).json();
            if (!r.cnpj) throw new Error();
            const set = (name, v) => { if (f.elements[name] && v) f.elements[name].value = v; };
            set('razao_social', r.razao_social); set('nome_fantasia', r.nome_fantasia || r.razao_social);
            set('atividade_principal', r.cnae_fiscal_descricao); set('cep', r.cep);
            set('logradouro', r.logradouro); set('numero', r.numero); set('complemento', r.complemento);
            set('bairro', r.bairro); set('municipio', r.municipio); set('estado', r.uf); set('email', r.email);
            set('telefone', r.ddd_telefone_1);
        } catch (_) {
            alert('Não foi possível consultar este CNPJ agora.');
        }
        btn.disabled = false;
    });
});

// Afastamento: calcula dias entre início e término
$$('[data-calc-dias]').forEach((form) => {
    const calc = () => {
        const i = form.elements.data_inicio.value, t = form.elements.data_termino.value;
        if (i && t && !form.elements.horas.value) {
            const d = Math.round((new Date(t) - new Date(i)) / 86400000) + 1;
            if (d > 0) form.elements.dias.value = d;
        }
    };
    form.addEventListener('change', calc);
});
