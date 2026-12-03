<?php
// Template preenchido por scripts/gerar-videoteca.py.
define('CLI_SCRIPT', true);
require('/opt/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once('/opt/academia/cli/lib_academia.php');

$html = base64_decode('__ACADEMIA_VIDEOTECA_BASE64__', true);
if (!$html || substr_count($html, '<summary>') !== 120) {
    cli_error('Gere o instalador com scripts/gerar-videoteca.py.');
}
\core\session\manager::set_user(get_admin());
$curso = $DB->get_record('course', ['idnumber' => 'AULAS-120'], '*', MUST_EXIST);

$transacao = $DB->start_delegated_transaction();
[$cmid, $criada] = academia_modulo($curso, 'A120-VIDEOTECA', [
    'modulename' => 'page', 'section' => 0, 'name' => 'Videoteca e recursos Manole',
    'content' => $html, 'contentformat' => FORMAT_HTML, 'display' => RESOURCELIB_DISPLAY_AUTO,
    'printintro' => 0, 'printlastmodified' => 0,
]);
if (!$criada) {
    $cm = get_coursemodule_from_id('page', $cmid, $curso->id, false, MUST_EXIST);
    $DB->update_record('page', (object)['id' => $cm->instance, 'content' => $html, 'timemodified' => time()]);
}
$transacao->allow_commit();
rebuild_course_cache($curso->id, true);
mtrace('VIDEOTECA_OK ' . (new moodle_url('/mod/page/view.php', ['id' => $cmid]))->out(false));
