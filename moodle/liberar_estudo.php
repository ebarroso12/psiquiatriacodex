<?php
// Cria (se faltar) uma conta de aluno, libera disciplinas com material e matricula. Reexecutável.
// uso: liberar_estudo.php usuario D01,D02   (a senha inicial vem do stdin; ignorada se a conta existir)
define('CLI_SCRIPT', true);
require('/opt/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/user/lib.php');
require_once($CFG->libdir . '/enrollib.php');
\core\session\manager::set_user(get_admin());

[$nome, $lista] = [$argv[1] ?? '', $argv[2] ?? ''];
if (!preg_match('/^[a-z][a-z0-9._-]{2,}$/', $nome) || !preg_match('/^[DC]\d\d(,[DC]\d\d)*$/', $lista)) {
    cli_error('uso: liberar_estudo.php usuario D01,D02');
}
$usuario = $DB->get_record('user', ['username' => $nome, 'deleted' => 0]);
if (!$usuario) {
    $id = user_create_user((object)['username' => $nome, 'password' => trim(fgets(STDIN)), 'firstname' => 'Aluno',
        'lastname' => 'Academia', 'email' => "$nome@exemplo.invalid", 'auth' => 'manual', 'confirmed' => 1,
        'mnethostid' => $CFG->mnet_localhost_id], true, false);
    set_user_preference('auth_forcepasswordchange', 1, $id);
    $usuario = core_user::get_user($id);
}
$papel = $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST);
$manual = enrol_get_plugin('manual');
$resultado = [];
foreach (explode(',', $lista) as $codigo) {
    $curso = $DB->get_record('course', ['idnumber' => "ACAD-$codigo"], '*', MUST_EXIST);
    course_change_visibility($curso->id, true);
    // Libera somente o material importado (resumos, questões e casos).
    $modulos = $DB->get_records_select('course_modules', 'course = ? AND deletioninprogress = 0', [$curso->id]);
    $liberados = 0;
    foreach ($modulos as $cm) {
        if (preg_match('/^ACAD-(R|Q|C|P)-/', (string)$cm->idnumber)) {
            set_coursemodule_visible($cm->id, 1);
            $liberados++;
        }
    }
    $instancia = $DB->get_record('enrol', ['courseid' => $curso->id, 'enrol' => 'manual']);
    if (!$instancia) {
        $instancia = $DB->get_record('enrol', ['id' => $manual->add_instance($curso)], '*', MUST_EXIST);
    }
    $manual->enrol_user($instancia, $usuario->id, $papel);
    rebuild_course_cache($curso->id, true);
    $visiveis = 0;
    foreach (get_fast_modinfo($curso, $usuario->id)->get_cms() as $info) {
        $visiveis += (int)$info->uservisible;
    }
    $resultado[$codigo] = ['materiais_liberados' => $liberados, 'atividades_visiveis_ao_aluno' => $visiveis];
}
mtrace(json_encode($resultado));
