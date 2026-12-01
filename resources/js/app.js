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

// Tabelas: rótulos de coluna em cada célula (no celular as linhas viram cartões)
$$('table.table').forEach((t) => {
    const ths = $$('thead th', t).map((th) => th.textContent.trim());
    if (!ths.length) return;
    $$('tbody tr', t).forEach((tr) => {
        $$(':scope > td', tr).forEach((td, i) => { if (!td.hasAttribute('colspan') && ths[i]) td.dataset.label = ths[i]; });
    });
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

// ---------------------------------------------------------------------------
// Reserva online: linhas de datas, disponibilidade e total em tempo real
// ---------------------------------------------------------------------------
$$('[data-reserva-form]').forEach((form) => {
    const modo = form.dataset.cobranca; // 'periodo' | 'hora'
    const valor = parseFloat(form.dataset.valor || '0');
    const urlDisp = form.dataset.disponibilidade;
    const rowsBox = $('.res-rows', form);
    const tpl = $('template', form);
    const brl = (n) => n.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
    const totalEl = $('[data-total]');
    const unidEl = $('[data-total-unidades]');
    let seq = 0;

    const minutos = (h) => { const [a, b] = h.split(':').map(Number); return a * 60 + b; };
    const unidadesDa = (row) => {
        if (modo === 'periodo') {
            const r = $('input[type=radio]:checked', row);
            return r ? parseFloat(r.dataset.unid) : 0;
        }
        const i = $('[data-ini]', row).value, f = $('[data-fim]', row).value;
        if (!i || !f || minutos(f) <= minutos(i)) return 0;
        return (minutos(f) - minutos(i)) / 60;
    };
    const recalcular = () => {
        let total = 0;
        $$('[data-row]', rowsBox).forEach((row) => {
            const u = unidadesDa(row);
            total += u;
            const p = $('[data-row-price]', row);
            p.textContent = u ? brl(u * valor) : '';
        });
        if (unidEl) unidEl.textContent = total.toLocaleString('pt-BR');
        if (totalEl) totalEl.textContent = brl(total * valor);
    };

    const carregarDisponibilidade = async (row) => {
        const data = $('[data-date]', row).value;
        const busy = $('[data-busy]', row);
        if (!data) { busy.textContent = 'Escolha a data para ver os horários livres.'; return; }
        busy.textContent = 'Consultando agenda…';
        try {
            const url = new URL(urlDisp, window.location.origin);
            url.searchParams.set('data', data);
            const r = await (await fetch(url, { headers: { Accept: 'application/json' } })).json();
            if (modo === 'periodo') {
                $$('input[type=radio]', row).forEach((inp) => {
                    const livre = r.periodos[inp.value] !== false;
                    inp.disabled = !livre;
                    if (!livre && inp.checked) inp.checked = false;
                });
            }
            if (r.ocupados.length) {
                busy.innerHTML = 'Já ocupado neste dia: <b>' + r.ocupados.map((o) => o[0] + '–' + o[1]).join(', ') + '</b>';
            } else {
                busy.textContent = 'Dia todo livre.';
            }
            row.dataset.ocupados = JSON.stringify(r.ocupados);
            validarHora(row);
        } catch (_) {
            busy.textContent = 'Não foi possível consultar a agenda agora.';
        }
        recalcular();
    };

    // No modo por hora, avisa se o horário escolhido bate com um ocupado
    const validarHora = (row) => {
        if (modo !== 'hora') return;
        const i = $('[data-ini]', row).value, f = $('[data-fim]', row).value;
        const oc = JSON.parse(row.dataset.ocupados || '[]');
        const conflito = i && f && oc.some((o) => i < o[1] && o[0] < f);
        row.style.borderColor = conflito ? 'var(--bad)' : '';
        const aviso = $('[data-conflito]', row);
        if (conflito && !aviso) $('[data-busy]', row).insertAdjacentHTML('afterend', '<div class="error small" data-conflito style="color:var(--bad)">Esse horário já está ocupado.</div>');
        if (!conflito && aviso) aviso.remove();
    };

    form.addEventListener('change', (e) => {
        const row = e.target.closest('[data-row]');
        if (!row) return;
        if (e.target.matches('[data-date]')) carregarDisponibilidade(row);
        if (e.target.matches('[data-ini], [data-fim]')) validarHora(row);
        recalcular();
    });
    form.addEventListener('click', (e) => {
        if (e.target.closest('[data-add-row]')) {
            const ultima = $$('[data-row]', rowsBox).pop();
            rowsBox.insertAdjacentHTML('beforeend', tpl.innerHTML.replaceAll('__i__', 'n' + (seq++)));
            const nova = $$('[data-row]', rowsBox).pop();
            if (ultima) {
                // sugere o dia seguinte com o mesmo horário
                const d = $('[data-date]', ultima).value;
                if (d) {
                    const prox = new Date(d + 'T12:00:00');
                    prox.setDate(prox.getDate() + 1);
                    $('[data-date]', nova).value = prox.toISOString().slice(0, 10);
                }
                const marcado = $('input[type=radio]:checked', ultima);
                if (marcado) { const igual = $(`input[value="${marcado.value}"]`, nova); if (igual) igual.checked = true; }
                ['[data-ini]', '[data-fim]'].forEach((s) => { if ($(s, ultima) && $(s, nova)) $(s, nova).value = $(s, ultima).value; });
                carregarDisponibilidade(nova);
            }
            recalcular();
        }
        const rm = e.target.closest('[data-remove-row]');
        if (rm && $$('[data-row]', rowsBox).length > 1) { rm.closest('[data-row]').remove(); recalcular(); }
    });

    $$('[data-row]', rowsBox).forEach((row) => { if ($('[data-date]', row).value) carregarDisponibilidade(row); });
    recalcular();
});

// Copiar (chave Pix, código copia e cola)
document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-copy]');
    if (!btn) return;
    const alvo = document.getElementById(btn.dataset.copy);
    try {
        await navigator.clipboard.writeText(alvo.textContent.trim());
        const antes = btn.innerHTML;
        btn.textContent = 'Copiado!';
        setTimeout(() => { btn.innerHTML = antes; }, 1600);
    } catch (_) {
        window.getSelection().selectAllChildren(alvo);
    }
});

// Contagem regressiva do prazo da pré-reserva
$$('[data-expira]').forEach((el) => {
    const fim = new Date(el.dataset.expira).getTime();
    const tick = () => {
        const s = Math.max(0, Math.floor((fim - Date.now()) / 1000));
        const h = Math.floor(s / 3600), m = Math.floor((s % 3600) / 60), ss = s % 60;
        el.textContent = s ? `${h}h ${String(m).padStart(2, '0')}min ${String(ss).padStart(2, '0')}s` : 'prazo encerrado';
        if (s) setTimeout(tick, 1000);
    };
    tick();
});

// Cadastro: mostra campos da empresa só para pessoa jurídica
$$('[data-tipo-cadastro]').forEach((form) => {
    const sync = () => {
        const pj = form.elements.tipo.value === 'pj';
        $$('[data-pj]', form).forEach((el) => { el.hidden = !pj; });
    };
    form.addEventListener('change', (e) => { if (e.target.name === 'tipo') sync(); });
    sync();
});
