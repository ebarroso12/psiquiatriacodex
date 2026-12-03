// Bloco de anotações de cada aula: grava no servidor (e guarda cópia no aparelho) e, quando a IA está configurada,
// reescreve as anotações como uma explicação clara e técnica. O texto do aluno nunca é inserido como HTML.
(function () {
    'use strict';
    var eu = document.currentScript;
    var cfg = eu ? eu.dataset : {};
    if (!cfg.notas || window.__academiaNotas) { return; }
    window.__academiaNotas = true;

    var chaveLocal = 'academia:' + (cfg.usuario || '0') + ':nota:' + (cfg.aula || '0');
    var estado = {texto: '', base: 0, sujo: false};
    try { estado = Object.assign(estado, JSON.parse(localStorage.getItem(chaveLocal)) || {}); } catch (e) { /* sem cópia local */ }
    var temporizador = null;
    var salvando = null;

    function el(tag, classe, texto) {
        var e = document.createElement(tag);
        if (classe) { e.className = classe; }
        if (texto !== undefined) { e.textContent = texto; }
        return e;
    }
    function sesskey() { return (window.M && M.cfg && M.cfg.sesskey) || ''; }
    function guardarLocal() {
        try { localStorage.setItem(chaveLocal, JSON.stringify(estado)); } catch (e) { /* sem armazenamento */ }
    }
    function corpo(dados) {
        var p = new URLSearchParams();
        Object.keys(dados).forEach(function (k) { p.append(k, dados[k]); });
        return p;
    }

    // ---------- interface ----------
    var painel = el('section', 'academia-notas');
    painel.id = 'academia-notas';
    painel.setAttribute('role', 'dialog');
    painel.setAttribute('aria-label', 'Minhas anotações da aula ' + (cfg.aula || ''));
    painel.hidden = true;
    var topo = el('div', 'academia-notas-topo');
    topo.appendChild(el('strong', '', 'Minhas anotações · aula ' + parseInt(cfg.aula || '0', 10)));
    var fechar = el('button', 'academia-notas-x', '✕');
    fechar.type = 'button';
    fechar.setAttribute('aria-label', 'Fechar anotações');
    topo.appendChild(fechar);
    var campo = el('textarea', 'academia-notas-campo');
    campo.setAttribute('aria-label', 'Texto das anotações');
    campo.placeholder = 'Escreva aqui o que quiser lembrar desta aula. Fica salvo para você, no site e neste aparelho. Não escreva dados de pacientes.';
    var situacao = el('div', 'academia-notas-situacao', '');
    situacao.setAttribute('role', 'status');
    var acoes = el('div', 'academia-notas-acoes');
    var botaoIa = el('button', 'academia-notas-ia', '✨ Explicar com IA');
    botaoIa.type = 'button';
    botaoIa.title = 'Reescreve suas anotações como uma explicação clara, em nível técnico';
    acoes.appendChild(botaoIa);
    var resposta = el('div', 'academia-notas-resposta');
    resposta.hidden = true;
    var respostaTexto = el('div', 'academia-notas-resposta-texto');
    var aviso = el('p', 'academia-notas-aviso', 'Rascunho gerado por IA e não revisado: pode conter erros. Confira com a aula e as fontes. ' +
        'Ao pedir, o texto das anotações é enviado ao serviço de IA.');
    var acoesResposta = el('div', 'academia-notas-acoes');
    var copiar = el('button', 'academia-notas-sec', 'Copiar');
    copiar.type = 'button';
    var juntar = el('button', 'academia-notas-sec', 'Juntar às anotações');
    juntar.type = 'button';
    acoesResposta.appendChild(copiar);
    acoesResposta.appendChild(juntar);
    resposta.appendChild(respostaTexto);
    resposta.appendChild(aviso);
    resposta.appendChild(acoesResposta);
    painel.appendChild(topo);
    painel.appendChild(campo);
    painel.appendChild(situacao);
    painel.appendChild(acoes);
    painel.appendChild(resposta);
    document.body.appendChild(painel);

    var abrir = el('button', 'academia-app-botao');
    abrir.type = 'button';
    abrir.id = 'academia-abrir-notas';
    abrir.setAttribute('aria-expanded', 'false');
    abrir.setAttribute('aria-controls', 'academia-notas');
    var marca = el('span', 'academia-app-texto', 'Anotações');
    abrir.appendChild(el('span', 'academia-app-icone', '✎'));
    abrir.appendChild(marca);
    (typeof window.__academiaPilha === 'function' ? window.__academiaPilha() : (function () {
        var p = el('div', 'academia-app');
        p.id = 'academia-app';
        document.body.appendChild(p);
        return p;
    }())).insertBefore(abrir, null);

    function marcar() {
        marca.textContent = estado.texto.trim() ? 'Anotações •' : 'Anotações';
    }
    function mostrar(texto, erro) {
        situacao.textContent = texto;
        situacao.classList.toggle('academia-notas-erro', !!erro);
    }
    function abrirPainel(abrirAgora) {
        painel.hidden = !abrirAgora;
        abrir.setAttribute('aria-expanded', abrirAgora ? 'true' : 'false');
        document.body.classList.toggle('academia-notas-aberto', abrirAgora);
        if (abrirAgora) { campo.focus(); } else { abrir.focus(); }
    }
    abrir.addEventListener('click', function () { abrirPainel(painel.hidden); });
    fechar.addEventListener('click', function () { abrirPainel(false); });
    painel.addEventListener('keydown', function (e) { if (e.key === 'Escape') { abrirPainel(false); } });

    // ---------- gravação ----------
    function combinar(servidor) {
        // Nunca descarta texto: junta a versão do servidor com a deste aparelho.
        if (servidor.texto === estado.texto || !estado.texto.trim()) {
            estado.texto = servidor.texto;
        } else if (servidor.texto.trim()) {
            estado.texto = servidor.texto + '\n\n--- versão deste aparelho ---\n' + estado.texto;
        }
        estado.base = servidor.modificado;
        estado.sujo = true;
        campo.value = estado.texto;
        mostrar('Esta anotação foi alterada em outro aparelho. As duas versões foram juntas; revise.', true);
    }
    function salvar() {
        clearTimeout(temporizador);
        if (!estado.sujo) { return Promise.resolve(); }
        if (salvando) { return salvando; }
        mostrar('Salvando…');
        var enviado = estado.texto;
        salvando = fetch(cfg.notas, {method: 'POST', credentials: 'same-origin', keepalive: enviado.length < 30000,
            headers: {Accept: 'application/json'},
            body: corpo({sesskey: sesskey(), texto: enviado, base: estado.base})})
            .then(function (r) {
                if (r.status === 409) {
                    return r.json().then(function (s) { combinar(s); guardarLocal(); });
                }
                if (!r.ok) { throw new Error(r.status); }
                return r.json().then(function (d) {
                    estado.base = d.modificado || 0;
                    if (estado.texto === enviado) { estado.sujo = false; mostrar('Salvo'); } else { agendar(); }
                    guardarLocal();
                });
            })
            .catch(function () {
                mostrar('Sem conexão com o site: guardado neste aparelho. Tentarei de novo.', true);
            })
            .then(function () { salvando = null; });
        return salvando;
    }
    function agendar() {
        clearTimeout(temporizador);
        temporizador = setTimeout(salvar, 1200);
    }
    window.__academiaSalvarNotas = salvar;
    campo.addEventListener('input', function () {
        estado.texto = campo.value;
        estado.sujo = true;
        guardarLocal();
        marcar();
        mostrar('Digitando…');
        agendar();
    });
    document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'hidden') { salvar(); } });
    window.addEventListener('pagehide', function () { salvar(); });
    window.addEventListener('online', function () { salvar(); });

    // ---------- carregar ----------
    campo.value = estado.texto;
    marcar();
    fetch(cfg.notas, {credentials: 'same-origin', headers: {Accept: 'application/json'}})
        .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
        .then(function (s) {
            if (!estado.sujo) {
                estado.texto = s.texto || '';
                estado.base = s.modificado || 0;
                campo.value = estado.texto;
                guardarLocal();
            } else if (s.modificado > estado.base && s.texto !== estado.texto) {
                combinar(s);
                guardarLocal();
            } else {
                estado.base = Math.max(estado.base, s.modificado || 0);
            }
            marcar();
            if (estado.sujo) { salvar(); }
        })
        .catch(function () {
            if (estado.sujo) { mostrar('Sem conexão com o site: guardado neste aparelho.', true); }
        });

    // ---------- explicação com IA ----------
    var respostaAtual = '';
    botaoIa.addEventListener('click', function () {
        var texto = campo.value.trim();
        if (texto.length < 20) { mostrar('Escreva um pouco mais nas anotações antes de pedir a explicação.', true); return; }
        if (cfg.iaAtiva !== '1') {
            mostrar('A explicação com IA ainda não foi ativada neste site.', true);
            return;
        }
        botaoIa.disabled = true;
        botaoIa.textContent = 'Gerando…';
        mostrar('A IA está reescrevendo suas anotações. Pode levar até um minuto.');
        salvar().then(function () {
            return fetch(cfg.ia, {method: 'POST', credentials: 'same-origin', headers: {Accept: 'application/json'},
                body: corpo({sesskey: sesskey(), texto: texto})});
        }).then(function (r) {
            return r.json().catch(function () { return {erro: 'Resposta inesperada do site.'}; })
                .then(function (d) { if (!r.ok || d.erro) { throw new Error(d.erro || r.status); } return d; });
        }).then(function (d) {
            respostaAtual = d.texto;
            respostaTexto.textContent = d.texto;
            resposta.hidden = false;
            mostrar('Pronto. Confira o rascunho abaixo.');
        }).catch(function (e) {
            mostrar(e && e.message && isNaN(Number(e.message)) ? e.message : 'Não consegui falar com o serviço de IA. Tente de novo.', true);
        }).then(function () {
            botaoIa.disabled = false;
            botaoIa.textContent = '✨ Explicar com IA';
        });
    });
    copiar.addEventListener('click', function () {
        if (navigator.clipboard) {
            navigator.clipboard.writeText(respostaAtual).then(function () { mostrar('Copiado.'); },
                function () { mostrar('Não consegui copiar; selecione o texto e copie.', true); });
        }
    });
    juntar.addEventListener('click', function () {
        estado.texto = campo.value.replace(/\s+$/, '') + '\n\n--- Explicação da IA (rascunho, não revisado) ---\n' + respostaAtual + '\n';
        campo.value = estado.texto;
        estado.sujo = true;
        guardarLocal();
        marcar();
        resposta.hidden = true;
        salvar();
    });
}());
