<?php
// Atualiza o texto das páginas das aulas informadas, a partir do pacote.
// uso: atualizar_aulas.php /caminho/do/pacote 9,25
define('CLI_SCRIPT', true);
require('/opt/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/course/lib.php');
\core\session\manager::set_user(get_admin());

[$pasta, $lista] = [rtrim($argv[1] ?? '', '/'), $argv[2] ?? ''];
if (!is_dir($pasta) || !preg_match('/^\d+(,\d+)*$/', $lista)) {
    cli_error('uso: atualizar_aulas.php /caminho/do/pacote 9,25');
}
$curso = $DB->get_record('course', ['idnumber' => 'AULAS-120'], '*', MUST_EXIST);
$feitas = [];
foreach (array_map('intval', explode(',', $lista)) as $n) {
    $arquivos = glob(sprintf('%s/M*/aula-%03d.html', $pasta, $n));
    if (count($arquivos) !== 1) {
        cli_error("Arquivo da aula $n não encontrado.");
    }
    $cm = $DB->get_record('course_modules',
        ['course' => $curso->id, 'idnumber' => sprintf('A120-P-%03d', $n)], '*', MUST_EXIST);
    $DB->update_record('page', (object)['id' => $cm->instance, 'content' => file_get_contents($arquivos[0]),
        'timemodified' => time()]);
    $feitas[] = $n;
}
rebuild_course_cache($curso->id, true);
mtrace(json_encode(['paginas_atualizadas' => $feitas]));
