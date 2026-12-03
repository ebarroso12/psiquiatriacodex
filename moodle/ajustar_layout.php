<?php
// Ajusta a leitura do curso de aulas: um módulo por página, nomes em português e página "Comece aqui".
define('CLI_SCRIPT', true);
require('/opt/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once(__DIR__ . '/lib_academia.php');
\core\session\manager::set_user(get_admin());

$curso = $DB->get_record('course', ['idnumber' => 'AULAS-120'], '*', MUST_EXIST);
update_course((object)['id' => $curso->id, 'shortname' => 'Aulas', 'coursedisplay' => 1]);
$curso = get_course($curso->id);

foreach ($DB->get_records('forum', ['course' => $curso->id, 'type' => 'news']) as $forum) {
    $DB->set_field('forum', 'name', 'Avisos', ['id' => $forum->id]);
}

$linhas = '';
foreach ($DB->get_records_select('course_sections', 'course = ? AND section > 0', [$curso->id], 'section') as $s) {
    $aulas = $DB->count_records_sql("SELECT COUNT(1) FROM {course_modules} WHERE course = ? AND section = ?
        AND deletioninprogress = 0 AND " . $DB->sql_like('idnumber', '?'), [$curso->id, $s->id, 'A120-P-%']);
    $url = new moodle_url('/course/section.php', ['id' => $s->id]);
    $linhas .= '<tr><td><a href="' . $url->out(true) . '">' . s($s->name) . "</a></td><td>$aulas</td></tr>";
}
$html = '<p>Siga os módulos em ordem. Em cada aula: leia o texto, responda ao caso antes de abrir a discussão, ' .
    'faça o questionário e marque como feito. Ao fim de cada módulo, faça o simulado rápido; os resultados aparecem em Meu desempenho.</p><h3>Ritmo sugerido</h3><ul>' .
    '<li>Três aulas por semana, de até 2 horas cada.</li>' .
    '<li>Refaça na semana seguinte as questões que errou.</li></ul>' .
    '<h3>Módulos</h3><table class="table"><thead><tr><th scope="col">Módulo</th><th scope="col">Aulas</th></tr>' .
    "</thead><tbody>$linhas</tbody></table><p><strong>Atenção:</strong> material gerado com IA, com revisão " .
    'parcial e sem revisão clínica humana. Não é certificado por ABP ou CFM. Confira doses e condutas nas ' .
    'fontes antes de aplicar.</p>';

[$cmid, $criada] = academia_modulo($curso, 'A120-INICIO', ['modulename' => 'page', 'section' => 0,
    'name' => 'Comece aqui', 'content' => $html, 'contentformat' => FORMAT_HTML,
    'display' => RESOURCELIB_DISPLAY_AUTO, 'printintro' => 0, 'printlastmodified' => 0]);
if (!$criada) {
    $DB->set_field('page', 'content', $html,
        ['id' => $DB->get_field('course_modules', 'instance', ['id' => $cmid], MUST_EXIST)]);
}
// "Comece aqui" no topo da seção geral.
$geral = $DB->get_record('course_sections', ['course' => $curso->id, 'section' => 0], '*', MUST_EXIST);
$ids = array_values(array_filter(explode(',', (string)$geral->sequence)));
if ((int)($ids[0] ?? 0) !== $cmid) {
    \core_courseformat\formatactions::cm($curso)->move_before($cmid, (int)$ids[0]);
}
rebuild_course_cache($curso->id, true);
$formato = course_get_format($curso->id)->get_format_options();
mtrace(json_encode(['um_modulo_por_pagina' => (int)($formato['coursedisplay'] ?? 0) === 1]));
