// Botões flutuantes da Academia em todas as páginas: Atualizar (substitui o Ctrl+F5) e Instalar app (celular).
(function () {
    'use strict';
    if (window.__academiaApp) { return; }
    window.__academiaApp = true;
    // Durante uma tentativa de questionário, recarregar a página atrapalha: os botões ficam de fora.
    var emTentativa = /^page-mod-quiz-(attempt|summary)$/.test(document.body.id || '');
    var instalado = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) ||
        window.navigator.standalone === true;
    var convite = null;

    function el(tag, classe, texto) {
        var e = document.createElement(tag);
        if (classe) { e.className = classe; }
        if (texto !== undefined) { e.textContent = texto; }
        return e;
    }
    function pilha() {
        var p = document.getElementById('academia-app');
        if (!p) {
            p = el('div', 'academia-app');
            p.id = 'academia-app';
            document.body.appendChild(p);
        }
        return p;
    }
    window.__academiaPilha = pilha;

    function atualizar(b) {
        b.disabled = true;
        b.lastChild.textContent = 'Atualizando…';
        var tarefas = [];
        // Grava a anotação aberta antes de recarregar, se houver.
        if (typeof window.__academiaSalvarNotas === 'function') {
            tarefas.push(Promise.resolve(window.__academiaSalvarNotas()));
        }
        if (window.navigator.serviceWorker && navigator.serviceWorker.getRegistrations) {
            tarefas.push(navigator.serviceWorker.getRegistrations().then(function (rs) {
                return Promise.all(rs.map(function (r) { return r.unregister(); }));
            }));
        }
        if (window.caches && caches.keys) {
            tarefas.push(caches.keys().then(function (ks) {
                return Promise.all(ks.map(function (k) { return caches.delete(k); }));
            }));
        }
        var limite = new Promise(function (ok) { setTimeout(ok, 4000); });
        Promise.race([Promise.all(tarefas.map(function (t) { return t.catch(function () {}); })), limite])
            .then(function () {
                // Busca de novo a página, ignorando o cache do navegador (o que o Ctrl+F5 faz).
                return fetch(location.href, {cache: 'reload', credentials: 'same-origin'}).catch(function () {});
            })
            .then(function () { location.reload(); });
    }

    function montar() {
        if (emTentativa || document.getElementById('academia-atualizar')) { return; }
        var p = pilha();
        var b = el('button', 'academia-app-botao');
        b.type = 'button';
        b.id = 'academia-atualizar';
        b.title = 'Baixa de novo esta página e as atualizações do curso';
        b.appendChild(el('span', 'academia-app-icone', '↻'));
        b.appendChild(el('span', 'academia-app-texto', 'Atualizar'));
        b.addEventListener('click', function () { atualizar(b); });
        p.appendChild(b);
        if (convite && !instalado) { instalar(); }
    }

    function instalar() {
        if (emTentativa || instalado || !convite || document.getElementById('academia-instalar')) { return; }
        var b = el('button', 'academia-app-botao');
        b.type = 'button';
        b.id = 'academia-instalar';
        b.title = 'Instala a Academia como app na tela inicial';
        b.appendChild(el('span', 'academia-app-icone', '⬇'));
        b.appendChild(el('span', 'academia-app-texto', 'Instalar app'));
        b.addEventListener('click', function () {
            var c = convite;
            convite = null;
            b.remove();
            c.prompt();
        });
        pilha().appendChild(b);
    }

    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        convite = e;
        instalar();
    });
    window.addEventListener('appinstalled', function () {
        convite = null;
        var b = document.getElementById('academia-instalar');
        if (b) { b.remove(); }
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', montar);
    } else {
        montar();
    }
}());
