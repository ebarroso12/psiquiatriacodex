<?php
// Entrega o áudio e as imagens de uma aula. Os arquivos ficam fora do código, em conteudo/midia,
// e só são enviados a quem tem acesso à aula.
require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/filelib.php');

$cmid = required_param('cmid', PARAM_INT);
$arquivo = required_param('arquivo', PARAM_FILE);
[$curso, $cm] = get_course_and_cm_from_cmid($cmid, 'page');
require_login($curso, false, $cm);
require_capability('mod/page:view', context_module::instance($cm->id));
if ($curso->idnumber !== 'AULAS-120' || !preg_match('/^A120-P-(\d{3})$/', (string)$cm->idnumber, $m)
        || !preg_match('/^aula-' . $m[1] . '-[a-z0-9-]+\.(m4a|mp3|png|jpg|webp)$/', $arquivo)) {
    throw new moodle_exception('invalidcoursemodule');
}
$caminho = '/opt/academia/conteudo/midia/' . $arquivo;
if (!is_file($caminho)) {
    send_file_not_found();
}
// send_file aceita pedidos parciais, necessários para avançar o áudio no celular.
send_file($caminho, $arquivo, 3600, 0, false, optional_param('baixar', 0, PARAM_BOOL));
