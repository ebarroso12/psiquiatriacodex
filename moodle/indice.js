/* Academia: arruma o índice lateral do curso e a página do curso. Instalado por aplicar_tema.php no rodapé
   adicional do Moodle. Só reorganiza a interface; não cria nem altera conteúdo. */
(function () {
  if (window.__academiaIndice) { return; }
  window.__academiaIndice = true;
  var recolhido = false;
  var tentativas = 0;

  function txt(e) { return (e.textContent || '').replace(/\s+/g, ' ').trim(); }
  function criar(tag, classe, texto) {
    var e = document.createElement(tag);
    if (classe) { e.className = classe; }
    if (texto) { e.textContent = texto; }
    return e;
  }

  // Questionários de cada aula ficam em segundo plano; simulados e treinos continuam em evidência.
  function marcar(raiz) {
    raiz.querySelectorAll('li[data-for="cm"]').forEach(function (li) {
      var a = li.querySelector('a[data-for="cm_name"]');
      if (!a) { return; }
      var t = txt(a);
      if (!a.getAttribute('title')) { a.setAttribute('title', t); }
      if (/^Question[aá]rio\s*[·\-–]/i.test(t)) { li.classList.add('academia-q'); }
      else if (/^(Simulado|Treino)/i.test(t)) { li.classList.add('academia-prova'); }
      else if (/^Aula\s+\d+/i.test(t)) { li.classList.add('academia-aula'); }
    });
  }

  function primeiraAulaPendente(raiz) {
    var lista = raiz.querySelectorAll('li.academia-aula');
    for (var i = 0; i < lista.length; i++) {
      if (lista[i].querySelector('.completion_incomplete')) { return lista[i]; }
    }
    return null;
  }

  // Só o módulo da aula aberta (ou da próxima aula pendente) fica expandido.
  function recolher(raiz) {
    var secoes = raiz.querySelectorAll('.courseindex-section');
    if (recolhido || secoes.length < 5 || !raiz.querySelector('li.academia-aula')) { return; }
    var atual = raiz.querySelector('li.pageitem');
    var foco = atual || primeiraAulaPendente(raiz);
    // Espera a situação de conclusão aparecer; depois de alguns segundos segue sem ela.
    if (!foco && tentativas < 14) { return; }
    recolhido = true;
    var alvo = foco ? foco.closest('.courseindex-section') : null;
    secoes.forEach(function (s) {
      var seta = s.querySelector('.courseindex-chevron');
      if (!seta) { return; }
      var aberto = seta.getAttribute('aria-expanded') === 'true';
      if ((s === alvo) !== aberto) { seta.click(); }
    });
    if (foco) {
      setTimeout(function () {
        var caixa = raiz.closest('.drawercontent') || raiz.parentElement;
        if (!caixa) { return; }
        var d = foco.getBoundingClientRect().top - caixa.getBoundingClientRect().top;
        caixa.scrollTop += d - caixa.clientHeight / 3;
      }, 450);
    }
  }

  function paginaDoCurso(raiz) {
    var cl = document.body.classList;
    if (!cl.contains('path-course-view') || cl.contains('path-course-view-section') || cl.contains('editing')) { return; }
    document.querySelectorAll('li.section-summary:not(.academia-ok)').forEach(function (li) {
      var sec = raiz.querySelector('#course-index-section-' + li.getAttribute('data-id'));
      if (!sec) { return; }
      var inner = li.querySelector('.section-content-inner');
      var link = li.querySelector('.sectionname a');
      var info = li.querySelector('.section-summary-activities');
      if (!inner || !link || !info) { return; }
      var nums = [];
      sec.querySelectorAll('a[data-for="cm_name"]').forEach(function (a) {
        var m = /^Aula\s+(\d+)\./i.exec(txt(a));
        if (m) { nums.push(parseInt(m[1], 10)); }
      });
      var m = /^(M\d+)\s*[·\-–]\s*(.+)$/.exec(txt(link));
      if (m) {
        link.textContent = '';
        link.appendChild(criar('span', 'academia-n', m[1]));
        link.appendChild(criar('span', 'academia-t', m[2]));
      }
      var meta = criar('div', 'academia-meta');
      if (nums.length) {
        var min = Math.min.apply(null, nums), max = Math.max.apply(null, nums);
        meta.appendChild(criar('p', 'academia-faixa', min === max ? 'Aula ' + min : 'Aulas ' + min + ' a ' + max));
      }
      var p = /Progresso:\s*(\d+)\s*\/\s*(\d+)/.exec(txt(info));
      if (p) {
        var feitas = parseInt(p[1], 10), total = parseInt(p[2], 10) || 1;
        var barra = criar('div', 'academia-barra');
        barra.setAttribute('role', 'progressbar');
        barra.setAttribute('aria-valuemin', '0');
        barra.setAttribute('aria-valuemax', String(total));
        barra.setAttribute('aria-valuenow', String(feitas));
        barra.setAttribute('aria-label', 'Progresso do módulo');
        var cheio = criar('span');
        cheio.style.width = Math.round(100 * feitas / total) + '%';
        barra.appendChild(cheio);
        meta.appendChild(barra);
        meta.appendChild(criar('p', 'academia-progresso', feitas + ' de ' + total + ' atividades concluídas'));
      } else {
        var q = /Atividades:\s*(\d+)/.exec(txt(info));
        li.classList.add('academia-extra');
        if (q) { meta.appendChild(criar('p', 'academia-faixa', q[1] + ' itens')); }
      }
      inner.appendChild(meta);
      li.classList.add('academia-ok');
    });
    var botoes = document.querySelector('.academia-comeco');
    if (botoes && !botoes.querySelector('.academia-continuar')) {
      var pendente = primeiraAulaPendente(raiz);
      var a = pendente && pendente.querySelector('a[data-for="cm_name"]');
      if (a) {
        var c = criar('a', 'academia-continuar');
        c.href = a.href;
        c.appendChild(criar('span', '', 'Continuar de onde parei'));
        c.appendChild(criar('small', '', txt(a)));
        botoes.insertBefore(c, botoes.firstChild);
      }
    }
  }

  // Página de um módulo: aulas em evidência, questionários discretos e um título para simulado e treinos.
  function paginaDoModulo() {
    var cl = document.body.classList;
    if (!cl.contains('path-course-view') || cl.contains('editing') || document.querySelector('li.section-summary')) { return; }
    var itens = document.querySelectorAll('ul.section > li.activity:not(.academia-ok)');
    if (!itens.length) { return; }
    var aulas = false, treinos = false;
    itens.forEach(function (li) {
      var nome = li.querySelector('.instancename, .activityname a');
      if (!nome) { return; }
      var t = txt(nome).replace(/\s*(Página|Questionário|Arquivo|Fórum)$/i, '');
      li.classList.add('academia-ok');
      if (/^Question[aá]rio\s*[·\-–]/i.test(t)) { li.classList.add('academia-q-mod'); return; }
      if (/^Aula\s+\d+/i.test(t)) {
        li.classList.add('academia-aula-mod');
        if (!aulas) { aulas = true; li.parentNode.insertBefore(criar('li', 'academia-grupo', 'Aulas, cada uma com o seu questionário'), li); }
      } else if (/^(Simulado|Treino)/i.test(t) && !treinos) {
        treinos = true;
        li.parentNode.insertBefore(criar('li', 'academia-grupo', 'Para fechar o módulo: simulado e treinos'), li);
      }
    });
  }

  function passo() {
    var raiz = document.getElementById('courseindex');
    if (!raiz) { return; }
    marcar(raiz);
    recolher(raiz);
    paginaDoCurso(raiz);
    paginaDoModulo();
  }

  var cronometro = setInterval(function () {
    passo();
    if (++tentativas > 40) { clearInterval(cronometro); }
  }, 350);
  document.addEventListener('DOMContentLoaded', function () {
    var raiz = document.getElementById('courseindex');
    if (!raiz || !window.MutationObserver) { return; }
    var agendado = false;
    new MutationObserver(function () {
      if (agendado) { return; }
      agendado = true;
      requestAnimationFrame(function () { agendado = false; marcar(raiz); });
    }).observe(raiz, { childList: true, subtree: true });
  });
}());
