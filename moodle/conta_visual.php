<?php
// Conta temporária de aluno para conferir o layout. A senha vem do stdin. Remover após o uso.
// uso: conta_visual.php criar|remover nomedaconta
define('CLI_SCRIPT', true);
require('/opt/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/user/lib.php');
require_once($CFG->libdir . '/enrollib.php');
\core\session\manager::set_user(get_admin());

[$acao, $nome] = [$argv[1] ?? '', $argv[2] ?? ''];
if (!preg_match('/^visualteste[a-z0-9]{6,}$/', $nome)) {
    cli_error('Nome de conta temporária inválido.');
}
$curso = $DB->get_record('course', ['idnumber' => 'AULAS-120'], '*', MUST_EXIST);
if ($acao === 'criar') {
    $id = user_create_user((object)['username' => $nome, 'password' => trim(fgets(STDIN)), 'firstname' => 'Aluno',
        'lastname' => 'Demonstração', 'email' => "$nome@exemplo.invalid", 'auth' => 'manual', 'confirmed' => 1,
        'lang' => 'pt_br', 'mnethostid' => $CFG->mnet_localhost_id], true, false);
    // Evita o tour de boas-vindas na captura.
    foreach ($DB->get_records('tool_usertours_tours') as $tour) {
        set_user_preference('tool_usertours_tour_completion_time_' . $tour->id, time(), $id);
    }
    $inst = $DB->get_record('enrol', ['courseid' => $curso->id, 'enrol' => 'manual'], '*', MUST_EXIST);
    enrol_get_plugin('manual')->enrol_user($inst, $id,
        $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST));
    mtrace("/course/view.php?id=$curso->id");
} else if ($acao === 'remover') {
    if ($u = $DB->get_record('user', ['username' => $nome, 'deleted' => 0])) {
        delete_user($u);
        // Remove os registros de demonstração gerados para o painel.
        $DB->delete_records('logstore_standard_log', ['userid' => $u->id]);
    }
    mtrace('removida');
} else {
    cli_error('uso: conta_visual.php criar|remover nome');
}
