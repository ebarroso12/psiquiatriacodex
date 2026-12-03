<?php
// Cria ou atualiza a página de bibliografia no topo de todas as disciplinas. Reexecutável.
define('CLI_SCRIPT', true);
require('/opt/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once(__DIR__ . '/lib_academia.php');
\core\session\manager::set_user(get_admin());

$html = file_get_contents('/opt/academia/conteudo/bibliografia.html');
$cursos = $DB->get_records_select('course', $DB->sql_like('idnumber', '?'), ['ACAD-%']);
$criadas = 0;
foreach ($cursos as $curso) {
    [$cmid, $criada] = academia_modulo($curso, 'BIB-' . $curso->idnumber, ['modulename' => 'page', 'section' => 0,
        'name' => 'Bibliografia de referência', 'content' => $html, 'contentformat' => FORMAT_HTML,
        'display' => RESOURCELIB_DISPLAY_AUTO, 'printintro' => 0, 'printlastmodified' => 1]);
    if ($criada) {
        $criadas++;
    } else {
        $instancia = $DB->get_field('course_modules', 'instance', ['id' => $cmid], MUST_EXIST);
        $DB->update_record('page', (object)['id' => $instancia, 'content' => $html, 'timemodified' => time()]);
    }
    rebuild_course_cache($curso->id, true);
}
mtrace(json_encode(['cursos' => count($cursos), 'paginas_criadas' => $criadas]));
