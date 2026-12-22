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
    const modo = form.dataset.cobranca; // 'periodo' | 'hora' (como escolher o horário)
    const valorBase = parseFloat(form.dataset.valor || '0');
    // Espaços com opções (FotoLab com/sem fotógrafo): o valor e a forma de cobrar vêm da opção
    const opcao = () => $('input[data-opcao]:checked', form);
    const valorAtual = () => (opcao() ? parseFloat(opcao().dataset.valor) : valorBase);
    const porFoto = () => opcao()?.dataset.cobranca === 'foto';
    const fotosBox = $('[data-fotos]', form);
    const unidLabel = $('[data-unidades-label]');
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
        const valor = valorAtual();
        const foto = porFoto();
        if (fotosBox) fotosBox.hidden = !foto;
        let total = 0;
        $$('[data-row]', rowsBox).forEach((row) => {
            const u = unidadesDa(row);
            total += u;
            const p = $('[data-row-price]', row);
            p.textContent = u && !foto ? brl(u * valor) : '';
        });
        if (foto) total = Math.max(1, parseInt(form.elements.qtd_fotos?.value || '0', 10) || 0);
        if (unidLabel) unidLabel.textContent = foto ? 'Fotos' : (modo === 'hora' ? 'Horas' : 'Períodos');
        if (unidEl) unidEl.textContent = total.toLocaleString('pt-BR');
        if (totalEl) totalEl.textContent = brl(total * valor);
    };
    form.addEventListener('input', (e) => { if (e.target.name === 'qtd_fotos') recalcular(); });

    const carregarDisponibilidade = async (row) => {
        const data = $('[data-date]', row).value;
        const busy = $('[data-busy]', row);
        if (!data) { busy.textContent = 'Escolha a data para ver os horários livres.'; return; }
        busy.textContent = 'Consultando agenda…';
        try {
            const url = new URL(urlDisp, window.location.origin);
            url.searchParams.set('data', data);
            const r = await (await fetch(url, { headers: { Accept: 'application/json' } })).json();
            const escolha = $('.periods, .hours', row);
            row.classList.toggle('dia-todo', !!r.dia_todo);
            if (escolha) escolha.hidden = !!r.dia_todo;
            if (modo === 'periodo') {
                $$('input[type=radio]', row).forEach((inp) => {
                    const livre = !r.dia_todo && r.periodos[inp.value] !== false;
                    const small = $('small', inp.nextElementSibling);
                    if (small) { small.dataset.hora ??= small.textContent; small.textContent = livre ? small.dataset.hora : (inp.value === 'todos' ? 'indisponível' : 'ocupado'); }
                    inp.disabled = !livre;
                    if (!livre && inp.checked) inp.checked = false;
                });
            } else if (r.dia_todo) {
                $$('[data-ini], [data-fim]', row).forEach((s) => { s.value = ''; });
            }
            const faixas = r.ocupados.map((o) => o[0] + '–' + o[1]).join(', ');
            if (r.dia_todo) {
                busy.innerHTML = '<b>Dia inteiro já reservado.</b> Nenhum horário disponível nesta data — escolha outro dia.';
            } else if (r.ocupados.length) {
                busy.innerHTML = 'Já ocupado neste dia: <b>' + faixas + '</b>. Os outros horários estão livres'
                    + (modo === 'periodo' && r.periodos.todos === false ? ', mas não dá para reservar o dia inteiro.' : '.');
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
        if (e.target.matches('[data-opcao]')) { recalcular(); return; }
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

// ---------------------------------------------------------------------------
// Impressões: cota da empresa ao vivo enquanto a recepção registra
// ---------------------------------------------------------------------------
$$('[data-impressao]').forEach((form) => {
    const empresa = form.querySelector('#f_empresa_id');
    const nomeEmpresa = form.querySelector('#f_empresa_id_texto');
    const folhas = form.elements.folhas;
    const data = form.elements.data;
    const pessoas = $('[data-pessoas]', form);
    const live = $('[data-live]', form);
    let atual = null;

    const pinta = (chave, usado, limite) => {
        const box = $(`[data-cota="${chave}"]`, form);
        box.classList.remove('cota-ok', 'cota-warn', 'cota-bad');
        box.classList.add(usado > limite ? 'cota-bad' : (usado >= limite * 0.8 ? 'cota-warn' : 'cota-ok'));
        $('b', box).textContent = usado;
        $('.cota-bar span', box).style.width = Math.min(100, Math.round((usado / limite) * 100)) + '%';
    };
    const atualiza = () => {
        if (!atual) { live.hidden = true; return; }
        const n = Math.max(0, parseInt(folhas.value || '0', 10));
        const dia = atual.uso.dia + n, mes = atual.uso.mes + n;
        pinta('dia', dia, atual.limites.dia);
        pinta('mes', mes, atual.limites.mes);
        $('[data-live-nome]', form).textContent = nomeEmpresa.value;
        const aviso = $('[data-live-aviso]', form);
        const passou = [];
        if (dia > atual.limites.dia) passou.push(`o limite do dia (${atual.limites.dia})`);
        if (mes > atual.limites.mes) passou.push(`o limite do mês (${atual.limites.mes})`);
        aviso.innerHTML = passou.length
            ? `<span style="color:var(--bad)">Passa ${passou.join(' e ')}. Dá para registrar como excedente.</span>`
            : `<span class="muted">Ainda restam ${atual.limites.dia - dia} hoje e ${atual.limites.mes - mes} no mês.</span>`;
        live.hidden = false;
    };
    const carrega = async () => {
        if (!empresa.value) { atual = null; atualiza(); pessoas.innerHTML = '<option value="">Escolha a empresa primeiro</option>'; return; }
        const url = new URL(form.dataset.uso, window.location.origin);
        url.searchParams.set('empresa_id', empresa.value);
        if (data.value) url.searchParams.set('data', data.value);
        atual = await (await fetch(url, { headers: { Accept: 'application/json' } })).json();
        const antes = pessoas.dataset.old || pessoas.value;
        pessoas.innerHTML = '<option value="">' + (atual.pessoas.length ? 'Escolha a pessoa…' : 'Ninguém cadastrado nesta empresa') + '</option>'
            + atual.pessoas.map((p) => `<option value="${p.id}">${p.nome.replace(/</g, '&lt;')}</option>`).join('');
        if (antes) pessoas.value = antes;
        pessoas.dataset.old = '';
        atualiza();
    };

    empresa.addEventListener('change', carrega);
    data.addEventListener('change', carrega);
    folhas.addEventListener('input', atualiza);
    form.addEventListener('click', (e) => {
        const b = e.target.closest('[data-step]');
        if (!b) return;
        folhas.value = Math.max(1, (parseInt(folhas.value || '0', 10) || 0) + parseInt(b.dataset.step, 10));
        atualiza();
    });
    if (empresa.value) carrega();
    if (!empresa.value) nomeEmpresa.focus();
});

// Trocar opção de um espaço no pedido: campo de fotos só para a opção cobrada por foto
$$('[data-swap]').forEach((f) => {
    const sel = $('[data-swap-opcao]', f), fotos = $('[data-swap-fotos]', f);
    const sync = () => { fotos.hidden = sel.selectedOptions[0]?.dataset.cobranca !== 'foto'; };
    sel.addEventListener('change', sync);
    sync();
});

// ---------------------------------------------------------------------------
// Vários dias seguidos: gera uma linha por dia, copiando o período/horário da 1ª linha
// ---------------------------------------------------------------------------
const diasEntre = (de, ate, soUteis) => {
    const out = [];
    const d = new Date(de + 'T12:00:00'), fim = new Date(ate + 'T12:00:00');
    while (d <= fim && out.length < 400) {
        const dow = d.getDay();
        if (!soUteis || (dow !== 0 && dow !== 6)) out.push(d.toISOString().slice(0, 10));
        d.setDate(d.getDate() + 1);
    }
    return out;
};
const fmtDia = (iso) => iso.slice(8, 10) + '/' + iso.slice(5, 7);

/**
 * Liga o painel "Vários dias seguidos" de um formulário.
 * gerar(datas) recria as linhas; cada formulário diz como.
 */
const ligarIntervalo = (scope, gerar) => {
    const box = $('[data-range]', scope);
    if (!box) return;
    const de = $('[data-range-de]', box), ate = $('[data-range-ate]', box), uteis = $('[data-range-uteis]', box);
    const prev = $('[data-range-preview]', box), aplicar = $('[data-range-apply]', box);
    const max = parseInt(box.dataset.max || '31', 10);
    let dias = [];
    const atualiza = () => {
        dias = de.value && ate.value && ate.value >= de.value ? diasEntre(de.value, ate.value, uteis.checked) : [];
        aplicar.disabled = !dias.length || dias.length > max;
        if (!de.value || !ate.value) prev.textContent = 'Escolha o primeiro e o último dia.';
        else if (ate.value < de.value) prev.innerHTML = '<span style="color:var(--bad)">O último dia precisa ser depois do primeiro.</span>';
        else if (!dias.length) prev.textContent = 'Nenhum dia útil nesse intervalo.';
        else if (dias.length > max) prev.innerHTML = `<span style="color:var(--bad)">São ${dias.length} dias; o máximo por reserva é ${max}.</span>`;
        else prev.innerHTML = `<b>${dias.length} ${dias.length === 1 ? 'dia' : 'dias'}:</b> ` + (dias.length <= 10 ? dias.map(fmtDia).join(', ') : `${fmtDia(dias[0])} a ${fmtDia(dias[dias.length - 1])}`);
    };
    [de, ate, uteis].forEach((el) => el.addEventListener('change', atualiza));
    de.addEventListener('change', () => { if (!ate.value || ate.value < de.value) { ate.value = de.value; } ate.min = de.value; atualiza(); });
    scope.addEventListener('click', (e) => {
        if (e.target.closest('[data-range-open]')) {
            box.hidden = !box.hidden;
            const primeira = $('input[type=date]:not([data-range-de]):not([data-range-ate])', scope);
            if (!box.hidden && !de.value && primeira?.value) { de.value = primeira.value; ate.min = de.value; }
            if (!box.hidden) de.focus();
            atualiza();
        }
        if (e.target.closest('[data-range-close]')) box.hidden = true;
        if (e.target.closest('[data-range-apply]') && dias.length) {
            gerar(dias);
            box.hidden = true;
        }
    });
};

// Reserva online
$$('[data-reserva-form]').forEach((form) => {
    const rowsBox = $('.res-rows', form);
    const tpl = $('template', form);
    let seq = 1000;
    ligarIntervalo(form, (dias) => {
        const modelo = $('[data-row]', rowsBox);
        const periodo = modelo && $('input[type=radio]:checked', modelo)?.value;
        const ini = modelo && $('[data-ini]', modelo)?.value, fim = modelo && $('[data-fim]', modelo)?.value;
        rowsBox.innerHTML = '';
        dias.forEach((dia) => {
            rowsBox.insertAdjacentHTML('beforeend', tpl.innerHTML.replaceAll('__i__', 'r' + (seq++)));
            const row = $$('[data-row]', rowsBox).pop();
            $('[data-date]', row).value = dia;
            if (periodo) { const r = $(`input[value="${periodo}"]`, row); if (r) r.checked = true; }
            if (ini && $('[data-ini]', row)) $('[data-ini]', row).value = ini;
            if (fim && $('[data-fim]', row)) $('[data-fim]', row).value = fim;
            $('[data-date]', row).dispatchEvent(new Event('change', { bubbles: true })); // consulta a disponibilidade e recalcula
        });
    });
});

// Cadastro interno de reservas e visitas
$$('[data-date-rows]').forEach((wrap) => {
    const rows = $('.date-rows', wrap);
    const tpl = $('template', wrap);
    let seq = 1000;
    ligarIntervalo(wrap, (dias) => {
        const modelo = $('.date-row', rows);
        const campos = modelo ? $$('select[data-field], input[type=time][data-field]', modelo).map((el) => [el.dataset.field, el.value]) : [];
        rows.innerHTML = '';
        dias.forEach((dia) => {
            rows.insertAdjacentHTML('beforeend', tpl.innerHTML.replaceAll('__i__', 'r' + (seq++)));
            const row = $$('.date-row', rows).pop();
            $('input[type=date]', row).value = dia;
            campos.forEach(([f, v]) => { const el = $(`[data-field="${f}"]`, row); if (el) el.value = v; });
            const per = $('[data-periodo]', row);
            if (per) per.dispatchEvent(new Event('change', { bubbles: true }));
        });
    });
});

// ---------------------------------------------------------------------------
// Salas: chave de disponibilidade para reserva
// ---------------------------------------------------------------------------
$$('[data-sala-toggle]').forEach((box) => {
    const chk = $('[data-switch]', box);
    const dlg = $('dialog', box);
    chk.addEventListener('change', () => {
        if (chk.checked) {
            $('[data-ligar]', box).submit();
        } else {
            chk.checked = true; // só desliga depois de confirmar no diálogo
            dlg.showModal();
            $('input[name=motivo]', dlg)?.focus();
        }
    });
    dlg.addEventListener('click', (e) => {
        if (e.target === dlg || e.target.closest('[data-modal-close]')) dlg.close();
    });
});
