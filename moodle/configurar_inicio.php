<?php
// Monta o início do curso, os menus, a página inicial do usuário e o botão de olho dos campos de senha.
// Reexecutável. Rode depois de publicar os complementos.
define('CLI_SCRIPT', true);
require('/opt/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/course/lib.php');
\core\session\manager::set_user(get_admin());

$curso = $DB->get_record('course', ['idnumber' => 'AULAS-120'], '*', MUST_EXIST);
$info = get_fast_modinfo($curso);
$atividades = [];
foreach ($info->get_cms() as $cm) {
    if ($cm->idnumber !== '' && !$cm->deletioninprogress) {
        $atividades[$cm->idnumber] = "/mod/{$cm->modname}/view.php?id={$cm->id}";
    }
}
$secoes = $info->get_section_info_all();
$inicio = "/course/view.php?id={$curso->id}";
$material = '';
foreach ($secoes as $secao) {
    if ($secao->name === 'Material para baixar') {
        $material = "/course/section.php?id={$secao->id}";
    }
}
$url = function (string $caminho) use ($CFG): string {
    return s($CFG->wwwroot . $caminho);
};
$item = function (string $idnumber, string $nome, string $nota) use ($atividades, $url): string {
    if (!isset($atividades[$idnumber])) {
        return '';
    }
    return '<li><a href="' . $url($atividades[$idnumber]) . '">' . $nome . '<small>' . $nota . '</small></a></li>';
};
$fixo = function (string $caminho, string $nome, string $nota) use ($url): string {
    return $caminho === '' ? '' : '<li><a href="' . $url($caminho) . '">' . $nome . '<small>' . $nota . '</small></a></li>';
};

$botoes = '';
foreach (['A120-INICIO' => 'Comece aqui', 'A120-S-TEP' => 'Fazer a prova completa',
        'A120-TUTOR' => 'Perguntar ao Dr.Psiqui'] as $idnumber => $nome) {
    if (isset($atividades[$idnumber])) {
        $botoes .= '<a href="' . $url($atividades[$idnumber]) . '">' . $nome . '</a>';
    }
}
$html = '<div class="academia-inicio">'
    . '<p class="academia-abre">120 aulas, 3.025 questões e material de consulta para a prova de título. '
    . 'Estude um módulo, resolva o treino dele e revise o que errar.</p>'
    . '<div class="academia-comeco">' . $botoes . '</div><div class="academia-mapa">'
    . '<section><h3>Estudar</h3><ul>'
    . $item('A120-PERCURSO', 'Percurso de 100 semanas', 'O que estudar em cada semana')
    . $item('A120-ANTIPSICOTICOS', 'Antipsicóticos: guia completo', 'Doses, injetáveis, clozapina e efeitos adversos')
    . $item('A120-FARMACOLOGIA-VISUAL', 'Psicofarmacologia visual', 'Vídeos curtos de mecanismo de ação')
    . $item('A120-INTEGRATIVA', 'Psiquiatria integrativa', 'Cada intervenção com o grau de evidência')
    . $item('A120-VIDEOTECA', 'Videoteca', 'Vídeos por tema')
    . '</ul></section><section><h3>Treinar</h3><ul>'
    . $item('A120-S-TEP', 'Prova completa', '100 questões em 5 horas, no formato do edital')
    . $item('A120-S-GERAL', 'Simulado geral', '50 questões para um treino mais curto')
    . $fixo('/local/academia/index.php', 'Meu desempenho', 'Acertos por módulo e o que revisar')
    . $item('A120-TEP-INFO', 'A prova de título', 'Formato, programa e bibliografia')
    . '</ul></section><section><h3>Consultar</h3><ul>'
    . $item('A120-TUTOR', 'Dr.Psiqui', 'Busca nas aulas e no guia')
    . $fixo($material, 'Material para baixar', 'Apostilas, caderno de questões, gabarito e flashcards')
    . $item('A120-MANOLE', 'Meus cursos da Manole', 'Onde cada curso se encaixa')
    . $item('A120-AJUDA', 'Ajuda', 'Como usar a plataforma')
    . $fixo('/login/change_password.php', 'Trocar senha', 'Com botão para conferir o que foi digitado')
    . '</ul></section></div><h2 class="academia-modulos">Módulos</h2></div>';

course_update_section($curso, $DB->get_record('course_sections', ['course' => $curso->id, 'section' => 0], '*',
    MUST_EXIST), ['summary' => $html, 'summaryformat' => FORMAT_HTML]);

// Menu superior.
$menu = ["Início|$inicio"];
foreach (['A120-S-TEP' => 'Prova completa', 'A120-TUTOR' => 'Dr.Psiqui', 'A120-AJUDA' => 'Ajuda'] as $id => $nome) {
    if (isset($atividades[$id])) {
        $menu[] = "$nome|{$atividades[$id]}";
    }
}
// O desempenho entra aqui para vir depois do início.
array_splice($menu, 1, 0, ['Meu desempenho|/local/academia/index.php']);
set_config('custommenuitems', implode("\n", $menu));

// Menu do usuário, com a troca de senha logo no alto.
set_config('customusermenuitems', implode("\n", [
    'profile,moodle|/user/profile.php',
    'Trocar senha|/login/change_password.php',
    'grades,grades|/grade/report/mygrades.php',
    'calendar,core_calendar|/calendar/view.php?view=month',
    'privatefiles,moodle|/user/files.php',
]));

// O painel padrão não ajudava a estudar: a entrada passa a ser o início do curso.
set_config('enabledashboard', 0);
set_config('defaulthomepage', $inicio);

// Botão de olho nos campos de senha (a tela de entrada já tem o seu).
$olho = <<<'HTML'
<!--academia-olho--><script>
(function () {
  var aberto = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>';
  var fechado = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/><path d="M4 4l16 16"/></svg>';
  function equipar() {
    if (document.body && document.body.id === 'page-login-index') { return; }
    document.querySelectorAll('input[type="password"]:not([data-olho])').forEach(function (campo) {
      if (campo.closest('.academia-senha, [data-passwordunmask], .toggle-sensitive-wrapper')) { return; }
      campo.setAttribute('data-olho', '1');
      var caixa = document.createElement('span');
      caixa.className = 'academia-senha';
      campo.parentNode.insertBefore(caixa, campo);
      caixa.appendChild(campo);
      var botao = document.createElement('button');
      botao.type = 'button';
      botao.className = 'academia-olho';
      botao.innerHTML = aberto;
      botao.setAttribute('aria-pressed', 'false');
      botao.setAttribute('aria-label', 'Mostrar a senha');
      botao.title = 'Mostrar a senha';
      botao.addEventListener('click', function () {
        var mostrar = campo.type === 'password';
        campo.type = mostrar ? 'text' : 'password';
        var rotulo = mostrar ? 'Ocultar a senha' : 'Mostrar a senha';
        botao.innerHTML = mostrar ? fechado : aberto;
        botao.setAttribute('aria-pressed', String(mostrar));
        botao.setAttribute('aria-label', rotulo);
        botao.title = rotulo;
      });
      caixa.appendChild(botao);
      if (campo.form) {
        campo.form.addEventListener('submit', function () { campo.type = 'password'; });
      }
    });
  }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', equipar); } else { equipar(); }
}());
</script><!--/academia-olho-->
HTML;
$rodape = preg_replace('~<!--academia-olho-->.*?<!--/academia-olho-->~s', '', (string)($CFG->additionalhtmlfooter ?? ''));
set_config('additionalhtmlfooter', trim($rodape . "\n" . $olho));

rebuild_course_cache($curso->id, true);
purge_all_caches();
mtrace('INICIO_OK menu=' . count($menu) . ' atividades=' . count($atividades));
