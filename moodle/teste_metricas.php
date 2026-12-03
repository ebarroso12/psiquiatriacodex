<?php
// Gera atividade de demonstração para uma conta temporária (visualteste*) e confere as métricas.
// uso: teste_metricas.php visualtesteXXXX   (a conta é criada e removida por conta_visual.php)
define('CLI_SCRIPT', true);
require('/opt/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/completionlib.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');

$nome = $argv[1] ?? '';
if (!preg_match('/^visualteste[a-z0-9]{6,}$/', $nome)) {
    cli_error('Use somente contas temporárias de teste.');
}
$usuario = $DB->get_record('user', ['username' => $nome, 'deleted' => 0], '*', MUST_EXIST);
$curso = $DB->get_record('course', ['idnumber' => 'AULAS-120'], '*', MUST_EXIST);
$falhas = 0;
$conferir = function (string $rotulo, bool $ok) use (&$falhas) {
    $falhas += (int)!$ok;
    mtrace(($ok ? 'OK     ' : 'FALHA  ') . $rotulo);
};

$utc = new DateTimeZone('UTC');
$dias = \local_academia\metricas::tempo_por_dia([0, 600, 1200, 5000, 5300], $utc);
$conferir('tempo ignora pausa longa', $dias === ['1970-01-01' => 1500]);
$hoje = new DateTimeImmutable('2026-11-29', $utc);
$conferir('sequência de dias', \local_academia\metricas::sequencia(
    ['2026-11-28' => 1, '2026-11-27' => 1, '2026-11-25' => 1], $hoje) === 2);

\core\session\manager::set_user($usuario);
$modinfo = get_fast_modinfo($curso, $usuario->id);
$porid = [];
foreach ($modinfo->get_cms() as $cm) {
    $porid[$cm->idnumber] = $cm;
}
$conclusao = new completion_info($curso);
$agora = time();
for ($n = 1; $n <= 8; $n++) {
    $cm = $porid[sprintf('A120-P-%03d', $n)];
    $conclusao->update_state($cm, COMPLETION_COMPLETE, $usuario->id);
    $DB->set_field('course_modules_completion', 'timemodified', $agora - (8 - $n) * 5 * DAYSECS,
        ['coursemoduleid' => $cm->id, 'userid' => $usuario->id]);
}
// Cinco tentativas: certas as aulas 2, 4 e 5; em branco as aulas 1 e 3.
foreach ([1 => false, 2 => true, 3 => false, 4 => true, 5 => true] as $n => $acertar) {
    $cm = $porid[sprintf('A120-Q-%03d', $n)];
    $config = \mod_quiz\quiz_settings::create($cm->instance, $usuario->id);
    $uso = question_engine::make_questions_usage_by_activity('mod_quiz', $config->get_context());
    $uso->set_preferred_behaviour('deferredfeedback');
    $tentativa = quiz_create_attempt($config, 1, false, time(), false, $usuario->id);
    quiz_start_new_attempt($config, $uso, $tentativa, 1, time());
    quiz_attempt_save_started($config, $uso, $tentativa);
    $objeto = \mod_quiz\quiz_attempt::create($tentativa->id);
    if ($acertar) {
        $uso2 = question_engine::load_questions_usage_by_activity($objeto->get_uniqueid());
        foreach ($objeto->get_slots() as $slot) {
            $uso2->process_action($slot, $uso2->get_question_attempt($slot)->get_correct_response());
        }
        question_engine::save_questions_usage_by_activity($uso2);
        $objeto = \mod_quiz\quiz_attempt::create($tentativa->id);
    }
    $objeto->process_submit(time(), false);
    $objeto->process_grade_submission(time());
    $DB->set_field('quiz_attempts', 'timefinish', $agora - (5 - $n) * 6 * DAYSECS, ['id' => $tentativa->id]);
}
// Registros de demonstração para o tempo de estudo (apagados junto com a conta temporária).
$modelo = $DB->get_record_sql('SELECT * FROM {logstore_standard_log} WHERE courseid = ? ORDER BY id DESC', [$curso->id],
    IGNORE_MULTIPLE);
if ($modelo) {
    unset($modelo->id);
    $modelo->userid = $usuario->id;
    foreach ([0 => 55, 1 => 40, 2 => 70, 8 => 90, 15 => 35, 22 => 120, 36 => 60] as $atras => $minutos) {
        for ($m = 0; $m <= $minutos; $m += 5) {
            $modelo->timecreated = $agora - $atras * DAYSECS - ($minutos - $m) * 60;
            $DB->insert_record('logstore_standard_log', $modelo);
        }
    }
}
\core\session\manager::set_user(get_admin());

$d = \local_academia\metricas::coletar($usuario->id);
$conferir('aulas concluídas 8 de 120', $d['aulas'] === ['total' => 120, 'feitas' => 8]);
$conferir('questionários 5 de 120', $d['quizzes'] === ['total' => 120, 'feitos' => 5]);
$conferir('média 60%', abs($d['media'] - 60.0) < 0.1);
$conferir('duas para revisar', count($d['revisar']) === 2);
$conferir('cinco tentativas em ordem', count($d['tentativas']) === 5
    && $d['tentativas'][0]['nota'] == 0 && $d['tentativas'][4]['nota'] == 100);
$conferir('tempo estimado positivo', $d['minutos_total'] >= 450);
$conferir('sequência de três dias', $d['sequencia'] >= 3);
$conferir('curva de aulas termina em 8', end($d['semanas'])['aulas'] === 8);
if ($falhas) {
    cli_error("$falhas verificação(ões) falharam.");
}
mtrace('METRICAS_OK');
