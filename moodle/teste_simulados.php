<?php
// Faz uma tentativa de cada simulado com uma conta temporária (visualteste*) e confere sorteio e nota.
define('CLI_SCRIPT', true);
require('/opt/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');

$nome = $argv[1] ?? '';
if (!preg_match('/^visualteste[a-z0-9]{6,}$/', $nome)) {
    cli_error('Use somente contas temporárias de teste.');
}
$usuario = $DB->get_record('user', ['username' => $nome, 'deleted' => 0], '*', MUST_EXIST);
$curso = $DB->get_record('course', ['idnumber' => 'AULAS-120'], '*', MUST_EXIST);
\core\session\manager::set_user($usuario);
$falhas = 0;
$cms = $DB->get_records_select('course_modules', 'course = ? AND ' . $DB->sql_like('idnumber', '?'),
    [$curso->id, 'A120-S-%'], 'idnumber');
foreach ($cms as $cm) {
    $config = \mod_quiz\quiz_settings::create($cm->instance, $usuario->id);
    $tentativa = quiz_prepare_and_start_new_attempt($config, 1, null);
    $objeto = \mod_quiz\quiz_attempt::create($tentativa->id);
    $uso = question_engine::load_questions_usage_by_activity($objeto->get_uniqueid());
    $ids = [];
    foreach ($objeto->get_slots() as $slot) {
        $ids[] = $uso->get_question_attempt($slot)->get_question_id();
        $uso->process_action($slot, $uso->get_question_attempt($slot)->get_correct_response());
    }
    question_engine::save_questions_usage_by_activity($uso);
    $objeto = \mod_quiz\quiz_attempt::create($tentativa->id);
    $objeto->process_submit(time(), false);
    $objeto->process_grade_submission(time());
    $final = $DB->get_record('quiz_attempts', ['id' => $tentativa->id], '*', MUST_EXIST);
    $esperado = ['A120-S-GERAL' => 50, 'A120-S-TEP' => 100, 'A120-S-INEDITAS-01' => 30,
        'A120-S-INEDITAS-02' => 20][$cm->idnumber] ?? (str_starts_with($cm->idnumber, 'A120-S-BANCO-')
        ? $DB->count_records('quiz_slots', ['quizid' => $cm->instance]) : 10);
    $ok = count($ids) === $esperado && count(array_unique($ids)) === $esperado
        && abs((float)$final->sumgrades - $esperado) < 0.001;
    $falhas += (int)!$ok;
    mtrace(($ok ? 'OK     ' : 'FALHA  ') . "$cm->idnumber questoes=" . count($ids) . ' distintas=' .
        count(array_unique($ids)) . ' acertos=' . round((float)$final->sumgrades));
}
$novos = count(array_filter($cms, fn($c) => str_starts_with($c->idnumber, 'A120-S-BANCO-')));
if ($falhas || count($cms) - $novos !== 18) {
    cli_error('Simulados com problema. Total encontrado: ' . count($cms));
}
mtrace('SIMULADOS_OK');
