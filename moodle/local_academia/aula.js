// Camada interativa das aulas. Tudo é montado a partir do texto da própria aula, do banco de questões
// e das animações já publicadas. O progresso fica no navegador (localStorage).
(function () {
    'use strict';
    var eu = document.currentScript;
    var cfg = eu ? eu.dataset : {};

    function iniciar() {
        var raiz = document.querySelector('#region-main .generalbox .no-overflow') ||
            document.querySelector('#region-main .generalbox');
        if (!raiz || raiz.dataset.interativa) {
            return;
        }
        raiz.dataset.interativa = '1';

        // ---------- utilidades ----------
        function el(tag, classe, texto) {
            var e = document.createElement(tag);
            if (classe) { e.className = classe; }
            if (texto !== undefined) { e.textContent = texto; }
            return e;
        }
        function botao(texto, classe, acao) {
            var b = el('button', 'ai-botao ' + (classe || ''), texto);
            b.type = 'button';
            if (acao) { b.addEventListener('click', acao); }
            return b;
        }
        function simples(s) {
            return (s || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
        }
        function termos(s) {
            return (simples(s).match(/[a-z0-9]{4,}/g) || []);
        }
        function embaralhar(lista) {
            var v = lista.slice();
            for (var i = v.length - 1; i > 0; i--) {
                var j = Math.floor(Math.random() * (i + 1));
                var t = v[i]; v[i] = v[j]; v[j] = t;
            }
            return v;
        }
        var chave = 'academia:' + (cfg.usuario || '0') + ':aula:' + (cfg.aula || '0');
        var estado = {};
        try { estado = JSON.parse(localStorage.getItem(chave)) || {}; } catch (e) { estado = {}; }
        ['trechos', 'questoes', 'videos'].forEach(function (k) { estado[k] = estado[k] || {}; });
        function salvar() {
            try { localStorage.setItem(chave, JSON.stringify(estado)); } catch (e) { /* sem armazenamento */ }
        }

        // ---------- trechos da aula ----------
        var titulos = Array.prototype.slice.call(raiz.querySelectorAll('h3, h4'));
        function nome(h) { return h.textContent.trim(); }
        var apoio = /^(objetivos|videos|leitura recomendada|na bibliografia|pontos-chave|aula completa)/;
        var trechos = [];
        titulos.forEach(function (h) {
            if (apoio.test(simples(nome(h)))) { return; }
            var nos = [];
            var n = h.nextElementSibling;
            while (n && !/^H[34]$/.test(n.tagName)) { nos.push(n); n = n.nextElementSibling; }
            if (!nos.length) { return; }
            trechos.push({titulo: h, nos: nos, depois: n, pai: h.parentNode, id: 't' + trechos.length});
        });
        function blocoDe(padrao) {
            var h = titulos.filter(function (t) { return padrao.test(simples(nome(t))); })[0];
            if (!h) { return null; }
            var nos = [];
            var n = h.nextElementSibling;
            while (n && !/^H[34]$/.test(n.tagName)) { nos.push(n); n = n.nextElementSibling; }
            return {titulo: h, nos: nos, depois: n};
        }
        var blocoVideos = blocoDe(/^videos/);
        var blocoPontos = blocoDe(/^pontos-chave/);

        // ---------- barra de estudo ----------
        var barra = el('div', 'ai-barra');
        barra.setAttribute('role', 'toolbar');
        barra.setAttribute('aria-label', 'Ferramentas de estudo');
        var botoes = el('div', 'ai-barra-botoes');
        var grupos = {};
        [['estudar', 'Estudar'], ['praticar', 'Praticar'], ['ver', 'Ver'], ['movel', 'Praticar']].forEach(function (g) {
            grupos[g[0]] = el('div', 'ai-grupo ai-grupo-' + g[0]);
            grupos[g[0]].setAttribute('role', 'group');
            grupos[g[0]].setAttribute('aria-label', g[1]);
            botoes.appendChild(grupos[g[0]]);
        });
        // Coloca cada controle no seu grupo, na ordem combinada, mesmo quando chega depois (questões e animações).
        function noGrupo(grupo, ordem, no) {
            no.dataset.ordem = ordem;
            var g = grupos[grupo];
            var depois = Array.prototype.filter.call(g.children, function (c) { return Number(c.dataset.ordem) > ordem; })[0];
            g.insertBefore(no, depois || null);
            return no;
        }
        var trilho = el('div', 'ai-trilho');
        trilho.setAttribute('role', 'progressbar');
        trilho.setAttribute('aria-valuemin', '0');
        trilho.setAttribute('aria-valuemax', '100');
        var cheio = el('span');
        trilho.appendChild(cheio);
        barra.appendChild(botoes);
        barra.appendChild(trilho);
        raiz.parentNode.insertBefore(barra, raiz);
        var resumo = el('p', 'ai-resumo ai-extra');
        var contagem = el('span', 'ai-contagem');
        resumo.appendChild(contagem);
        raiz.parentNode.insertBefore(resumo, raiz);

        var placarQuestoes = 0;
        function atualizarProgresso() {
            var feitos = trechos.filter(function (t) { return estado.trechos[t.id] === 'ok'; }).length;
            var rever = trechos.filter(function (t) { return estado.trechos[t.id] === 'rever'; }).length;
            var pct = trechos.length ? Math.round(100 * feitos / trechos.length) : 0;
            cheio.style.width = pct + '%';
            var certas = Object.keys(estado.questoes).filter(function (k) { return estado.questoes[k]; }).length;
            var feitas = Object.keys(estado.questoes).length;
            contagem.textContent = feitos + ' de ' + trechos.length + ' trechos entendidos' +
                (rever ? ' · ' + rever + ' para rever' : '') +
                (placarQuestoes ? ' · ' + certas + ' acertos em ' + feitas + ' respondidas' : '');
            trilho.setAttribute('aria-valuenow', String(pct));
            trilho.setAttribute('aria-label', contagem.textContent);
        }
        function irPara(alvo) {
            alvo.scrollIntoView({behavior: 'smooth', block: 'start'});
        }

        // ---------- painel "Praticar e rever" (abas no fim da aula) ----------
        var painel = null, listaAbas = [], abaAtual = null, botaoPainel = null, escolheuAba = false;
        function abrirAba(chave) {
            listaAbas.forEach(function (a) {
                var ativa = a.chave === chave;
                a.botao.setAttribute('aria-selected', String(ativa));
                a.botao.tabIndex = ativa ? 0 : -1;
                if (!ativa && !a.corpo.hidden && a.parar) { a.parar(); }
                a.corpo.hidden = !ativa;
            });
            abaAtual = chave;
        }
        function irParaAba(chave) {
            escolheuAba = true;
            abrirAba(chave);
            irPara(painel);
        }
        function aba(chave, rotulo, conteudo, ordem, quantas, parar) {
            if (!painel) {
                painel = el('section', 'ai-painel ai-extra');
                painel.setAttribute('aria-label', 'Praticar e rever');
                var tit = el('div', 'ai-painel-titulo', 'Praticar e rever');
                tit.setAttribute('role', 'heading');
                tit.setAttribute('aria-level', '3');
                painel.appendChild(tit);
                painel.listaBotoes = el('div', 'ai-abas');
                painel.listaBotoes.setAttribute('role', 'tablist');
                painel.listaBotoes.setAttribute('aria-label', 'Praticar e rever');
                painel.appendChild(painel.listaBotoes);
                painel.corpos = el('div', 'ai-corpos');
                painel.appendChild(painel.corpos);
                painel.listaBotoes.addEventListener('keydown', function (ev) {
                    var d = ev.key === 'ArrowRight' ? 1 : ev.key === 'ArrowLeft' ? -1 : 0;
                    if (!d) { return; }
                    escolheuAba = true;
                    var i = listaAbas.findIndex(function (a) { return a.chave === abaAtual; });
                    var alvo = listaAbas[(i + d + listaAbas.length) % listaAbas.length];
                    abrirAba(alvo.chave);
                    alvo.botao.focus();
                    ev.preventDefault();
                });
                raiz.appendChild(painel);
            }
            var b = el('button', 'ai-aba');
            b.type = 'button';
            b.id = 'ai-aba-' + chave;
            b.setAttribute('role', 'tab');
            b.setAttribute('aria-controls', 'ai-corpo-' + chave);
            b.appendChild(document.createTextNode(rotulo));
            if (quantas) { b.appendChild(el('span', 'ai-qtd', String(quantas))); }
            b.addEventListener('click', function () { escolheuAba = true; abrirAba(chave); });
            var corpo = el('div', 'ai-corpo');
            corpo.id = 'ai-corpo-' + chave;
            corpo.setAttribute('role', 'tabpanel');
            corpo.setAttribute('aria-labelledby', b.id);
            corpo.hidden = true;
            corpo.appendChild(conteudo);
            var nova = {chave: chave, botao: b, corpo: corpo, ordem: ordem, parar: parar};
            var depois = listaAbas.filter(function (a) { return a.ordem > ordem; })[0];
            listaAbas.splice(depois ? listaAbas.indexOf(depois) : listaAbas.length, 0, nova);
            painel.listaBotoes.insertBefore(b, depois ? depois.botao : null);
            painel.corpos.insertBefore(corpo, depois ? depois.corpo : null);
            if (!botaoPainel) {
                botaoPainel = noGrupo('movel', 1, botao('Praticar', 'ai-forte', function () { irPara(painel); }));
                botaoPainel.setAttribute('aria-label', 'Praticar e rever: questões, cartões, vídeos');
            }
            abrirAba(escolheuAba ? abaAtual : listaAbas[0].chave);
            return nova;
        }

        // ---------- ouvir ----------
        var voz = window.speechSynthesis;
        var fila = [], lendo = null, ritmo = estado.ritmo || 1;
        var botaoOuvir = null, caixaRitmo = null;
        function pararLeitura() {
            fila = [];
            if (lendo) { lendo.classList.remove('ai-lendo'); lendo = null; }
            if (voz) { voz.cancel(); }
            if (botaoOuvir) { botaoOuvir.textContent = 'Ouvir'; botaoOuvir.setAttribute('aria-pressed', 'false'); }
        }
        function legiveis(nos) {
            var saida = [];
            nos.forEach(function (n) {
                if (n.classList && n.classList.contains('ai-extra')) { return; }
                if (/^(H3|H4|H5|P|LI|TR|SUMMARY)$/.test(n.tagName)) { saida.push(n); return; }
                // Respostas fechadas não são lidas, para não entregar o caso.
                if (n.tagName === 'DETAILS' && !n.open) { return; }
                saida = saida.concat(legiveis(Array.prototype.slice.call(n.children)));
            });
            return saida;
        }
        function proximaFala() {
            if (lendo) { lendo.classList.remove('ai-lendo'); }
            var item = fila.shift();
            if (!item) { pararLeitura(); return; }
            lendo = item;
            item.classList.add('ai-lendo');
            item.scrollIntoView({behavior: 'smooth', block: 'center'});
            var texto = item.tagName === 'TR'
                ? Array.prototype.map.call(item.cells, function (c) { return c.textContent; }).join('. ')
                : item.textContent;
            // Frases curtas evitam que alguns navegadores interrompam a fala no meio.
            var partes = texto.match(/[^.;!?]+[.;!?]*\s*/g) || [texto];
            var blocos = [''];
            partes.forEach(function (p) {
                if ((blocos[blocos.length - 1] + p).length > 220) { blocos.push(''); }
                blocos[blocos.length - 1] += p;
            });
            blocos.forEach(function (b, i) {
                var u = new SpeechSynthesisUtterance(b);
                u.lang = 'pt-BR';
                u.rate = ritmo;
                var pt = voz.getVoices().filter(function (v) { return /^pt[-_]BR/i.test(v.lang); })[0];
                if (pt) { u.voice = pt; }
                if (i === blocos.length - 1) {
                    u.onend = function () { if (lendo === item) { proximaFala(); } };
                }
                voz.speak(u);
            });
        }
        function ouvir(nos) {
            pararLeitura();
            fila = legiveis(nos);
            botaoOuvir.textContent = 'Parar';
            botaoOuvir.setAttribute('aria-pressed', 'true');
            proximaFala();
        }
        if (voz && window.SpeechSynthesisUtterance) {
            botaoOuvir = botao('Ouvir', 'ai-forte', function () {
                if (lendo) { pararLeitura(); return; }
                // Começa no primeiro trecho visível na tela.
                var todos = Array.prototype.slice.call(raiz.children);
                var i = todos.findIndex(function (n) { return n.getBoundingClientRect().bottom > 160; });
                ouvir(todos.slice(Math.max(i, 0)));
            });
            botaoOuvir.setAttribute('aria-pressed', 'false');
            botaoOuvir.setAttribute('aria-label', 'Ouvir a aula em voz alta');
            noGrupo('estudar', 1, botaoOuvir);
            caixaRitmo = el('select', 'ai-ritmo');
            caixaRitmo.setAttribute('aria-label', 'Velocidade do áudio');
            [0.8, 1, 1.2, 1.4, 1.6].forEach(function (v) {
                var o = el('option', '', String(v).replace('.', ',') + '×');
                o.value = v;
                o.selected = v === ritmo;
                caixaRitmo.appendChild(o);
            });
            caixaRitmo.addEventListener('change', function () { ritmo = Number(caixaRitmo.value); estado.ritmo = ritmo; salvar(); });
            noGrupo('estudar', 1.5, caixaRitmo);
            window.addEventListener('pagehide', pararLeitura);
        }

        // ---------- tampar palavras-chave ----------
        var chaves = Array.prototype.slice.call(raiz.querySelectorAll('p b, p strong, li b, li strong, td b, td strong'))
            .filter(function (b) { return !b.closest('small, summary, a'); });
        if (chaves.length) {
            var tampado = false;
            var botaoTampar = botao('Tampar', '', function () {
                tampado = !tampado;
                botaoTampar.textContent = tampado ? 'Mostrar' : 'Tampar';
                botaoTampar.setAttribute('aria-pressed', String(tampado));
                botaoTampar.setAttribute('aria-label', tampado ? 'Mostrar palavras-chave' : 'Tampar palavras-chave');
                chaves.forEach(function (b) {
                    b.classList.toggle('ai-tampa', tampado);
                    if (tampado) {
                        b.tabIndex = 0;
                        b.setAttribute('role', 'button');
                        b.setAttribute('aria-label', 'Palavra escondida. Toque para ver.');
                    } else {
                        b.removeAttribute('tabindex'); b.removeAttribute('role'); b.removeAttribute('aria-label');
                    }
                });
            });
            botaoTampar.setAttribute('aria-pressed', 'false');
            botaoTampar.title = 'Esconde as palavras-chave do texto para você tentar lembrar';
            botaoTampar.setAttribute('aria-label', 'Tampar palavras-chave');
            noGrupo('estudar', 2, botaoTampar);
            var revelar = function (ev) {
                var b = ev.target.closest('.ai-tampa');
                if (!b || (ev.type === 'keydown' && ev.key !== 'Enter' && ev.key !== ' ')) { return; }
                ev.preventDefault();
                b.classList.remove('ai-tampa');
                b.removeAttribute('role'); b.removeAttribute('aria-label'); b.removeAttribute('tabindex');
            };
            raiz.addEventListener('click', revelar);
            raiz.addEventListener('keydown', revelar);
        }

        // ---------- treinar tabelas ----------
        Array.prototype.forEach.call(raiz.querySelectorAll('table'), function (tabela) {
            var celulas = [];
            Array.prototype.forEach.call(tabela.rows, function (linha) {
                if (linha.parentNode.tagName === 'THEAD') { return; }
                Array.prototype.forEach.call(linha.cells, function (c, i) {
                    if (i > 0 && c.tagName === 'TD') { celulas.push(c); }
                });
            });
            if (celulas.length < 2) { return; }
            var ativo = false;
            var b = botao('Treinar esta tabela', 'ai-extra ai-mini ai-tabela', function () {
                ativo = !ativo;
                b.textContent = ativo ? 'Mostrar a tabela inteira' : 'Treinar esta tabela';
                celulas.forEach(function (c) {
                    c.classList.toggle('ai-oculta', ativo);
                    if (ativo) { c.tabIndex = 0; c.setAttribute('aria-label', 'Célula escondida. Toque para ver.'); } else {
                        c.removeAttribute('tabindex'); c.removeAttribute('aria-label');
                    }
                });
            });
            var destino = tabela.parentNode.classList.contains('tbl') ? tabela.parentNode : tabela;
            destino.parentNode.insertBefore(b, destino);
            var abrir = function (ev) {
                var c = ev.target.closest('.ai-oculta');
                if (!c || (ev.type === 'keydown' && ev.key !== 'Enter' && ev.key !== ' ')) { return; }
                ev.preventDefault();
                c.classList.remove('ai-oculta');
                c.removeAttribute('aria-label');
            };
            tabela.addEventListener('click', abrir);
            tabela.addEventListener('keydown', abrir);
        });

        // ---------- mapa visual ----------
        if (trechos.length > 1) {
            var mapa = el('details', 'ai-mapa ai-extra');
            mapa.open = false;
            mapa.appendChild(el('summary', '', 'Mapa da aula'));
            var arvore = el('ol', 'ai-arvore');
            trechos.forEach(function (t) {
                var item = el('li');
                var ir = botao(nome(t.titulo), 'ai-no', function () { irPara(t.titulo); });
                item.appendChild(ir);
                var vistos = {};
                var folhas = el('ul');
                t.nos.forEach(function (n) {
                    Array.prototype.forEach.call(n.querySelectorAll('b, strong'), function (b) {
                        var s = b.textContent.trim().replace(/[.:;,]+$/, '');
                        if (s.length > 2 && s.length <= 48 && !vistos[simples(s)] && folhas.children.length < 5 &&
                                !b.closest('small, details')) {
                            vistos[simples(s)] = 1;
                            folhas.appendChild(el('li', '', s));
                        }
                    });
                });
                if (folhas.children.length) { item.appendChild(folhas); }
                t.marca = item;
                arvore.appendChild(item);
            });
            mapa.appendChild(arvore);
            trechos[0].pai.insertBefore(mapa, trechos[0].titulo);
            noGrupo('estudar', 3, botao('Mapa', '', function () { mapa.open = true; irPara(mapa); }));
        }
        function pintarMapa() {
            trechos.forEach(function (t) {
                if (!t.marca) { return; }
                t.marca.className = estado.trechos[t.id] === 'ok' ? 'ai-ok' : estado.trechos[t.id] === 'rever' ? 'ai-rever' : '';
            });
        }

        // ---------- fim de cada trecho: controles discretos ----------
        trechos.forEach(function (t) {
            var fim = el('div', 'ai-fim ai-extra');
            var linha = el('div', 'ai-linha');
            linha.setAttribute('role', 'group');
            linha.setAttribute('aria-label', 'Marcar este trecho: ' + nome(t.titulo));
            var sim = botao('Entendi', 'ai-mini ai-sim');
            var nao = botao('Rever', 'ai-mini ai-nao');
            sim.title = 'Antes de seguir, diga de memória o ponto principal.';
            function marcar() {
                sim.setAttribute('aria-pressed', String(estado.trechos[t.id] === 'ok'));
                nao.setAttribute('aria-pressed', String(estado.trechos[t.id] === 'rever'));
            }
            [[sim, 'ok'], [nao, 'rever']].forEach(function (par) {
                par[0].addEventListener('click', function () {
                    if (estado.trechos[t.id] === par[1]) { delete estado.trechos[t.id]; } else { estado.trechos[t.id] = par[1]; }
                    salvar(); marcar(); pintarMapa(); atualizarProgresso();
                });
            });
            marcar();
            linha.appendChild(sim);
            linha.appendChild(nao);
            if (botaoOuvir) {
                linha.appendChild(botao('Ouvir o trecho', 'ai-mini ai-leve', function () { ouvir([t.titulo].concat(t.nos)); }));
            }
            t.linha = linha;
            t.perguntas = el('div', 'ai-perguntas');
            t.perguntas.hidden = true;
            fim.appendChild(linha);
            fim.appendChild(t.perguntas);
            t.pai.insertBefore(fim, t.depois);
        });

        // ---------- cartões dos pontos-chave ----------
        if (blocoPontos) {
            var frases = [];
            blocoPontos.nos.forEach(function (n) {
                Array.prototype.forEach.call(n.querySelectorAll('li'), function (li) { frases.push(li.textContent.trim()); });
            });
            var cartas = frases.map(function (f) {
                var corte = f.indexOf(': ');
                if (corte > 8 && corte < f.length * 0.7) {
                    return {frente: f.slice(0, corte + 1), verso: f.slice(corte + 2)};
                }
                var p = f.split(/\s+/);
                if (p.length < 5) { return null; }
                var meio = Math.ceil(p.length * 0.5);
                return {frente: p.slice(0, meio).join(' '), verso: p.slice(meio).join(' ')};
            }).filter(Boolean);
            if (cartas.length) {
                var baralho = el('div', 'ai-cartas');
                var jogar = function (lista) {
                    var i = 0, erradas = [];
                    function mostrar() {
                        baralho.textContent = '';
                        if (i >= lista.length) {
                            baralho.appendChild(el('p', '', erradas.length
                                ? 'Você lembrou ' + (lista.length - erradas.length) + ' de ' + lista.length + '.'
                                : 'Você lembrou todos os ' + lista.length + '. Volte aqui em alguns dias.'));
                            var l = el('div', 'ai-linha');
                            if (erradas.length) { l.appendChild(botao('Repetir os que faltaram', 'ai-forte', function () { jogar(erradas); })); }
                            l.appendChild(botao('Recomeçar', '', function () { jogar(embaralhar(cartas)); }));
                            baralho.appendChild(l);
                            return;
                        }
                        var c = lista[i];
                        var cartao = el('div', 'ai-cartao');
                        cartao.appendChild(el('span', 'ai-rotulo', 'Cartão ' + (i + 1) + ' de ' + lista.length + ' · complete em voz alta'));
                        cartao.appendChild(el('p', 'ai-frente', c.frente + ' …'));
                        var acoes = el('div', 'ai-linha');
                        acoes.appendChild(botao('Virar o cartão', 'ai-forte', function () {
                            cartao.appendChild(el('p', 'ai-verso', c.verso));
                            cartao.appendChild(acoes);
                            acoes.textContent = '';
                            var proximo = function (certo) {
                                return function () { if (!certo) { erradas.push(c); } i++; mostrar(); };
                            };
                            acoes.appendChild(botao('Lembrei', 'ai-sim', proximo(true)));
                            acoes.appendChild(botao('Não lembrei', 'ai-nao', proximo(false)));
                            acoes.querySelector('button').focus();
                        }));
                        cartao.appendChild(acoes);
                        baralho.appendChild(cartao);
                    }
                    mostrar();
                };
                jogar(cartas);
                aba('cartoes', 'Cartões', baralho, 2, cartas.length);
                noGrupo('praticar', 2, botao('Cartões', '', function () { irParaAba('cartoes'); }));
            }
        }

        // ---------- vídeos dentro da aula ----------
        if (blocoVideos) {
            var lista = null, itens = [];
            blocoVideos.nos.forEach(function (n) {
                Array.prototype.forEach.call(n.querySelectorAll('li'), function (li) {
                    var a = li.querySelector('a[href*="youtube.com/watch?v="]');
                    var id = a && (a.href.match(/[?&]v=([A-Za-z0-9_-]{11})/) || [])[1];
                    if (!id) { return; }
                    // O filtro de mídia do Moodle troca o link por um player; o título fica nele ou no link.
                    var player = li.querySelector('.mediaplugin [title]');
                    var titulo = (player && player.getAttribute('title')) || a.textContent.trim();
                    var ficha = Array.prototype.filter.call(li.childNodes, function (c) { return c.nodeType === 3; })
                        .map(function (c) { return c.textContent; }).join('').replace(/^[\s·]+/, '').trim();
                    lista = li.parentNode;
                    itens.push({id: id, titulo: titulo, ficha: ficha});
                });
            });
            if (lista) {
                var grade = el('div', 'ai-videos');
                var rodape = el('div', 'ai-linha');
                var palcos = [];
                var verOcultos = false;
                var botaoOcultos = botao('', 'ai-leve', function () { verOcultos = !verOcultos; filtrar(); });
                rodape.appendChild(botaoOcultos);
                var filtrar = function () {
                    var n = 0;
                    itens.forEach(function (v) {
                        var oculto = estado.videos[v.id] === 'oculto';
                        n += oculto ? 1 : 0;
                        v.cartao.hidden = oculto && !verOcultos;
                        v.descartar.textContent = oculto ? 'Trazer de volta' : 'Não serve';
                    });
                    rodape.hidden = !n;
                    botaoOcultos.textContent = verOcultos ? 'Esconder os que não servem' : 'Ver ' + n + ' escondido(s)';
                };
                itens.forEach(function (v) {
                    var cartao = el('figure', 'ai-video');
                    var palco = el('div', 'ai-palco');
                    var tocar = botao('', 'ai-tocar', function () {
                        pararLeitura();
                        var f = document.createElement('iframe');
                        f.src = 'https://www.youtube-nocookie.com/embed/' + v.id + '?autoplay=1&rel=0&hl=pt-BR';
                        f.title = v.titulo;
                        f.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
                        f.allowFullscreen = true;
                        f.referrerPolicy = 'strict-origin-when-cross-origin';
                        palco.textContent = '';
                        palco.appendChild(f);
                    });
                    tocar.setAttribute('aria-label', 'Tocar o vídeo: ' + v.titulo);
                    palcos.push(function () { palco.textContent = ''; palco.appendChild(tocar); });
                    var capa = document.createElement('img');
                    capa.src = 'https://i.ytimg.com/vi/' + v.id + '/hqdefault.jpg';
                    capa.alt = '';
                    capa.loading = 'lazy';
                    tocar.appendChild(capa);
                    palco.appendChild(tocar);
                    cartao.appendChild(palco);
                    var legenda = el('figcaption');
                    var link = el('a', '', v.titulo);
                    link.href = 'https://www.youtube.com/watch?v=' + v.id;
                    link.target = '_blank';
                    link.rel = 'noopener';
                    legenda.appendChild(link);
                    if (v.ficha) { legenda.appendChild(el('div', 'ai-ficha', v.ficha)); }
                    var acoes = el('div', 'ai-linha');
                    var visto = botao('Assisti', 'ai-sim', function () {
                        if (estado.videos[v.id] === 'visto') { delete estado.videos[v.id]; } else { estado.videos[v.id] = 'visto'; }
                        salvar(); visto.setAttribute('aria-pressed', String(estado.videos[v.id] === 'visto')); filtrar();
                    });
                    visto.setAttribute('aria-pressed', String(estado.videos[v.id] === 'visto'));
                    v.descartar = botao('', 'ai-leve', function () {
                        if (estado.videos[v.id] === 'oculto') { delete estado.videos[v.id]; } else {
                            estado.videos[v.id] = 'oculto'; palco.textContent = ''; palco.appendChild(tocar);
                        }
                        salvar(); visto.setAttribute('aria-pressed', 'false'); filtrar();
                    });
                    acoes.appendChild(visto);
                    acoes.appendChild(v.descartar);
                    cartao.appendChild(legenda);
                    cartao.appendChild(acoes);
                    v.cartao = cartao;
                    grade.appendChild(cartao);
                });
                var conteudoVideos = el('div');
                conteudoVideos.appendChild(grade);
                conteudoVideos.appendChild(rodape);
                // As notas de fonte que acompanham a lista vão junto, para o texto continuar inteiro.
                blocoVideos.nos.forEach(function (n) { if (n !== lista && n.contains(lista) === false) { conteudoVideos.appendChild(n); } });
                // Sai da página para o Moodle não carregar um segundo player escondido.
                lista.remove();
                blocoVideos.titulo.hidden = true;
                filtrar();
                aba('videos', 'Vídeos', conteudoVideos, 3, itens.length, function () { palcos.forEach(function (f) { f(); }); });
                noGrupo('ver', 1, botao('Vídeos (' + itens.length + ')', '', function () { irParaAba('videos'); }));
            }
        }

        // ---------- questões ----------
        var cartoesQuestao = {};
        function cartaoQuestao(q, aoResponder) {
            var caixa = el('div', 'ai-questao');
            var enunciado = el('div', 'ai-enunciado');
            enunciado.innerHTML = q.t;
            caixa.appendChild(enunciado);
            var opcoes = el('div', 'ai-opcoes');
            var retorno = el('div', 'ai-retorno');
            retorno.setAttribute('aria-live', 'polite');
            embaralhar(q.a).forEach(function (alt) {
                var b = botao('', 'ai-opcao', function () {
                    Array.prototype.forEach.call(opcoes.children, function (o) {
                        o.querySelector('button').disabled = true;
                        if (o.dataset.certa) { o.classList.add('ai-certa'); o.querySelector('.ai-porque').hidden = false; }
                    });
                    if (!alt.c) { linha.classList.add('ai-errada'); linha.querySelector('.ai-porque').hidden = false; }
                    retorno.textContent = '';
                    retorno.appendChild(el('strong', '', alt.c ? 'Certo.' : 'Não foi desta vez.'));
                    if (q.g) { var g = el('div'); g.innerHTML = q.g; retorno.appendChild(g); }
                    var acoes = el('div', 'ai-linha');
                    acoes.appendChild(botao('Ver o porquê de todas', 'ai-leve', function () {
                        Array.prototype.forEach.call(opcoes.querySelectorAll('.ai-porque'), function (p) { p.hidden = false; });
                    }));
                    retorno.appendChild(acoes);
                    estado.questoes[q.id] = alt.c;
                    salvar(); atualizarProgresso();
                    if (aoResponder) { aoResponder(alt.c, retorno); }
                });
                b.innerHTML = alt.t;
                var linha = el('div', 'ai-alternativa');
                if (alt.c) { linha.dataset.certa = '1'; }
                linha.appendChild(b);
                var porque = el('div', 'ai-porque');
                porque.innerHTML = alt.f;
                porque.hidden = true;
                linha.appendChild(porque);
                opcoes.appendChild(linha);
            });
            caixa.appendChild(opcoes);
            caixa.appendChild(retorno);
            return caixa;
        }

        function distribuir(questoes) {
            // Cada pergunta rápida vai para o trecho com mais palavras em comum, ponderadas pela raridade.
            var conjuntos = trechos.map(function (t) {
                var s = {};
                termos(nome(t.titulo) + ' ' + t.nos.map(function (n) { return n.textContent; }).join(' '))
                    .forEach(function (p) { s[p] = 1; });
                return s;
            });
            var peso = {};
            conjuntos.forEach(function (s) { Object.keys(s).forEach(function (p) { peso[p] = (peso[p] || 0) + 1; }); });
            var pares = [];
            questoes.forEach(function (q) {
                var d = el('div');
                d.innerHTML = q.t + ' ' + q.a.filter(function (a) { return a.c; })[0].t + ' ' + q.g;
                var palavras = termos(d.textContent);
                conjuntos.forEach(function (s, i) {
                    // Os casos clínicos já têm perguntas próprias.
                    if (/caso clinico/.test(simples(nome(trechos[i].titulo)))) { return; }
                    var nota = 0, comuns = 0;
                    palavras.forEach(function (p) { if (s[p]) { nota += 1 / (peso[p] * peso[p]); comuns++; } });
                    if (comuns >= 3) { pares.push({q: q, i: i, nota: nota / Math.sqrt(Object.keys(s).length)}); }
                });
            });
            pares.sort(function (a, b) { return b.nota - a.nota; });
            var usadas = {}, porTrecho = {};
            // Primeiro uma pergunta por trecho; depois a segunda.
            [1, 2].forEach(function (limite) {
                pares.forEach(function (p) {
                    if (usadas[p.q.id] || (porTrecho[p.i] || 0) >= limite) { return; }
                    usadas[p.q.id] = 1;
                    porTrecho[p.i] = (porTrecho[p.i] || 0) + 1;
                    var d = el('div', 'ai-rapida');
                    d.appendChild(el('span', 'ai-rotulo', 'Pergunta rápida'));
                    d.appendChild(cartaoQuestao(p.q));
                    trechos[p.i].perguntas.appendChild(d);
                });
            });
            trechos.forEach(function (t) {
                var n = t.perguntas.children.length;
                if (!n) { return; }
                var ver = botao('Perguntas rápidas (' + n + ')', 'ai-mini ai-leve ai-mais', function () {
                    t.perguntas.hidden = !t.perguntas.hidden;
                    ver.setAttribute('aria-expanded', String(!t.perguntas.hidden));
                });
                ver.setAttribute('aria-expanded', 'false');
                t.linha.appendChild(ver);
            });
        }

        function pratica(questoes) {
            var area = el('div', 'ai-pratica');
            function inicio() {
                area.textContent = '';
                var erradas = questoes.filter(function (q) { return estado.questoes[q.id] === false; });
                var novas = questoes.filter(function (q) { return estado.questoes[q.id] === undefined; });
                area.appendChild(el('p', '', questoes.length + ' questões comentadas, uma de cada vez. ' +
                    'Não contam na nota nem em "Meu desempenho".'));
                var l = el('div', 'ai-linha');
                if (novas.length) { l.appendChild(botao('Responder as novas (' + novas.length + ')', 'ai-forte', function () { rodada(novas); })); }
                if (erradas.length) { l.appendChild(botao('Refazer as que errei (' + erradas.length + ')', 'ai-nao', function () { rodada(erradas); })); }
                l.appendChild(botao('Todas, embaralhadas', '', function () { rodada(questoes); }));
                area.appendChild(l);
            }
            function rodada(conjunto) {
                var ordem = embaralhar(conjunto), i = 0, certas = 0;
                function mostrar() {
                    area.textContent = '';
                    if (i >= ordem.length) {
                        area.appendChild(el('p', 'ai-placar', 'Você acertou ' + certas + ' de ' + ordem.length + '.'));
                        area.appendChild(botao('Voltar', 'ai-forte', inicio));
                        return;
                    }
                    area.appendChild(el('span', 'ai-rotulo', 'Questão ' + (i + 1) + ' de ' + ordem.length));
                    area.appendChild(cartaoQuestao(ordem[i], function (certo, retorno) {
                        certas += certo ? 1 : 0;
                        var seguir = botao(i + 1 < ordem.length ? 'Próxima' : 'Ver resultado', 'ai-forte', function () {
                            i++; mostrar(); irPara(painel);
                        });
                        retorno.querySelector('.ai-linha').appendChild(seguir);
                    }));
                    area.appendChild(botao('Parar', 'ai-leve', inicio));
                }
                mostrar();
            }
            inicio();
            aba('questoes', 'Questões', area, 1, questoes.length);
            noGrupo('praticar', 1, botao('Questões (' + questoes.length + ')', '', function () { inicio(); irParaAba('questoes'); }));
        }

        function animacoes(lista) {
            var texto = ' ' + simples(raiz.textContent).replace(/[^a-z0-9]+/g, ' ') + ' ';
            var achadas = lista.map(function (a) {
                var n = simples(a.nome).split('-')[0];
                var vezes = texto.split(' ' + n + ' ').length - 1;
                var noTitulo = simples(document.title).indexOf(n) >= 0;
                return {a: a, vezes: vezes + (noTitulo ? 100 : 0)};
            }).filter(function (x) { return x.vezes >= 2; }).sort(function (a, b) { return b.vezes - a.vezes; });
            if (!achadas.length) { return; }
            var area = el('div', 'ai-animacoes');
            area.appendChild(el('p', '', 'Animações de 10 segundos dos fármacos citados nesta aula. ' +
                'São esquemas: não comparam dose nem potência.'));
            var escolhas = el('div', 'ai-linha');
            var palco = el('div', 'ai-mecanismo');
            achadas.forEach(function (x) {
                var b = botao(x.a.titulo, '', function () {
                    Array.prototype.forEach.call(escolhas.children, function (o) { o.setAttribute('aria-pressed', String(o === b)); });
                    palco.textContent = '';
                    var v = document.createElement('video');
                    v.controls = true; v.loop = true; v.muted = true; v.playsInline = true; v.preload = 'metadata';
                    v.src = x.a.url;
                    v.setAttribute('aria-label', 'Animação: ' + x.a.titulo);
                    var d = el('div');
                    d.innerHTML = x.a.texto;
                    palco.appendChild(v);
                    palco.appendChild(d);
                    if (palco.dataset.pronto && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                        v.play().catch(function () { /* o botão do vídeo continua disponível */ });
                    }
                });
                escolhas.appendChild(b);
            });
            area.appendChild(escolhas);
            area.appendChild(palco);
            escolhas.firstChild.click();
            palco.dataset.pronto = '1';
            aba('animacoes', 'Animações', area, 4, achadas.length, function () {
                Array.prototype.forEach.call(area.querySelectorAll('video'), function (v) { v.pause(); });
            });
            noGrupo('ver', 2, botao('Animações (' + achadas.length + ')', '', function () { irParaAba('animacoes'); }));
        }

        // ---------- podcast da aula (player compacto no topo) ----------
        function midia(lista) {
            if (!lista.length) { return; }
            var area = el('section', 'ai-midia ai-extra');
            area.setAttribute('aria-label', 'Podcast e imagens desta aula');
            function velocidade(rotulo, aplicar) {
                var vel = el('select', 'ai-ritmo ai-velocidade');
                vel.setAttribute('aria-label', rotulo);
                [0.8, 1, 1.2, 1.4, 1.6].forEach(function (v) {
                    var o = el('option', '', String(v).replace('.', ',') + '×');
                    o.value = v; o.selected = v === ritmo; vel.appendChild(o);
                });
                vel.addEventListener('change', function () { aplicar(Number(vel.value)); });
                return vel;
            }
            lista.filter(function (m) { return m.tipo === 'audio'; }).forEach(function (m, i) {
                var caixa = el('div', 'ai-podcast');
                var cab = el('div', 'ai-pod-cab');
                cab.appendChild(el('strong', '', m.titulo || 'Podcast da aula'));
                var baixar = el('a', 'ai-botao ai-mini ai-leve', 'Baixar');
                baixar.href = m.url + '&baixar=1';
                baixar.title = 'Baixar para ouvir sem internet';
                baixar.setAttribute('aria-label', 'Baixar o podcast para ouvir sem internet');
                cab.appendChild(baixar);
                caixa.appendChild(cab);
                var a = document.createElement('audio');
                a.controls = true; a.preload = 'metadata'; a.src = m.url;
                var marca = 'audio' + i;
                a.addEventListener('loadedmetadata', function () {
                    a.playbackRate = ritmo;
                    if (estado[marca] && estado[marca] < a.duration - 10) { a.currentTime = estado[marca]; }
                });
                a.addEventListener('play', pararLeitura);
                var ultimo = 0;
                a.addEventListener('timeupdate', function () {
                    if (Math.abs(a.currentTime - ultimo) > 5) { ultimo = a.currentTime; estado[marca] = Math.floor(ultimo); salvar(); }
                });
                a.addEventListener('ended', function () { delete estado[marca]; salvar(); });
                caixa.appendChild(a);
                var linha = el('div', 'ai-linha ai-pod-controles');
                if (m.capitulos && m.capitulos.length) {
                    var ir = el('select', 'ai-ritmo ai-velocidade ai-capitulos');
                    ir.setAttribute('aria-label', 'Ir para o trecho do podcast');
                    ir.appendChild(el('option', '', 'Ir para o trecho…'));
                    m.capitulos.forEach(function (c) {
                        var min = Math.floor(c.t / 60), seg = ('0' + (c.t % 60)).slice(-2);
                        var o = el('option', '', min + ':' + seg + '  ' + c.titulo);
                        o.value = c.t;
                        ir.appendChild(o);
                    });
                    ir.addEventListener('change', function () {
                        if (!ir.value) { return; }
                        a.currentTime = Number(ir.value);
                        a.play().catch(function () { /* o botão do áudio continua disponível */ });
                        ir.selectedIndex = 0;
                    });
                    linha.appendChild(ir);
                }
                [[-15, '−15 s', 'Voltar 15 segundos'], [15, '+15 s', 'Avançar 15 segundos']].forEach(function (p) {
                    var b = botao(p[1], 'ai-mini', function () { a.currentTime = Math.max(0, a.currentTime + p[0]); });
                    b.setAttribute('aria-label', p[2]);
                    linha.appendChild(b);
                });
                linha.appendChild(velocidade('Velocidade do podcast', function (v) { a.playbackRate = v; }));
                caixa.appendChild(linha);
                if (m.nota) { caixa.appendChild(el('p', 'ai-ficha', m.nota)); }
                area.appendChild(caixa);
            });
            var imagens = lista.filter(function (m) { return m.tipo === 'imagem'; });
            if (imagens.length) {
                var info = el('details', 'ai-info');
                info.appendChild(el('summary', '', imagens.length === 1 ? 'Ver infográfico' : 'Ver imagens (' + imagens.length + ')'));
                imagens.forEach(function (m) {
                    var f = el('figure', 'ai-figura');
                    var ampliar = el('a');
                    ampliar.href = m.url; ampliar.target = '_blank'; ampliar.rel = 'noopener';
                    var img = document.createElement('img');
                    img.src = m.url; img.loading = 'lazy'; img.alt = m.titulo || 'Imagem de estudo da aula';
                    ampliar.appendChild(img);
                    f.appendChild(ampliar);
                    f.appendChild(el('figcaption', '', [m.titulo, m.nota, 'Toque para ampliar.'].filter(Boolean).join(' · ')));
                    info.appendChild(f);
                });
                area.appendChild(info);
            }
            raiz.insertBefore(area, raiz.firstChild);
        }

        // ---------- carga ----------
        pintarMapa();
        atualizarProgresso();
        var aviso = el('span', 'ai-aviso', ' · Carregando questões e animações…');
        aviso.setAttribute('role', 'status');
        resumo.appendChild(aviso);
        fetch(cfg.dados, {credentials: 'same-origin', headers: {Accept: 'application/json'}})
            .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
            .then(function (d) {
                if (!d.questoes) { throw new Error('sem dados'); }
                aviso.remove();
                animacoes(d.animacoes || []);
                if (d.questoes.length) {
                    placarQuestoes = d.questoes.length;
                    distribuir(d.questoes);
                    pratica(d.questoes);
                    atualizarProgresso();
                }
                midia(d.midia || []);
            })
            .catch(function () {
                aviso.textContent = ' · Questões e animações não carregaram. Atualize a página (entre de novo se a sessão expirou).';
            });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', iniciar);
    } else {
        iniciar();
    }
}());
