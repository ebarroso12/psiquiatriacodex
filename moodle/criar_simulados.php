<?php
// Simulado rápido ao fim de cada módulo e um simulado geral, com questões sorteadas do banco. Reexecutável.
define('CLI_SCRIPT', true);
require('/opt/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once(__DIR__ . '/lib_academia.php');
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
\core\session\manager::set_user(get_admin());

$curso = $DB->get_record('course', ['idnumber' => 'AULAS-120'], '*', MUST_EXIST);
$banco = $DB->get_field('course_modules', 'id', ['course' => $curso->id, 'idnumber' => 'A120-BANCO'], MUST_EXIST);
$contexto = context_module::instance($banco);
$categoria = function (string $nome) use ($DB, $contexto) {
    return $DB->get_record('question_categories', ['contextid' => $contexto->id, 'name' => $nome], '*', MUST_EXIST);
};

$base = [
    'modulename' => 'quiz', 'completion' => COMPLETION_TRACKING_MANUAL, 'timeopen' => 0, 'timeclose' => 0,
    'duedate' => 0, 'overduehandling' => 'autosubmit', 'graceperiod' => 86400,
    'preferredbehaviour' => 'deferredfeedback', 'attempts' => 0, 'attemptonlast' => 0,
    'grademethod' => QUIZ_GRADEHIGHEST, 'decimalpoints' => 1, 'questiondecimalpoints' => -1,
    'questionsperpage' => 1, 'shuffleanswers' => 1, 'sumgrades' => 0, 'grade' => 10, 'quizpassword' => '',
    'subnet' => '', 'browsersecurity' => '', 'delay1' => 0, 'delay2' => 0, 'showuserpicture' => 0,
    'showblocks' => 0, 'navmethod' => QUIZ_NAVMETHOD_FREE,
];
foreach (['during', 'immediately', 'open', 'closed'] as $momento) {
    foreach (['attempt', 'correctness', 'maxmarks', 'marks', 'specificfeedback', 'generalfeedback',
            'rightanswer', 'overallfeedback'] as $campo) {
        $base[$campo . $momento] = (int)($momento !== 'during' || $campo === 'attempt');
    }
}

$criar = function (string $id, int $secao, string $nome, string $catnome, int $quantas, int $minutos, string $intro)
        use ($DB, $curso, $base, $categoria) {
    [$cmid] = academia_modulo($curso, $id, [
        'section' => $secao, 'name' => $nome, 'timelimit' => $minutos * MINSECS,
        'introeditor' => ['text' => $intro, 'format' => FORMAT_HTML, 'itemid' => 0], 'showdescription' => 0,
    ] + $base);
    $quiz = $DB->get_record('quiz', ['id' => $DB->get_field('course_modules', 'instance', ['id' => $cmid])], '*',
        MUST_EXIST);
    if (!$DB->record_exists('quiz_slots', ['quizid' => $quiz->id])) {
        $config = \mod_quiz\quiz_settings::create($quiz->id);
        $config->get_structure()->add_random_questions(1, $quantas, ['filter' => ['category' => [
            'jointype' => \core_question\local\bank\condition::JOINTYPE_DEFAULT,
            'values' => [$categoria($catnome)->id],
            'filteroptions' => ['includesubcategories' => true],
        ]]]);
        quiz_repaginate_questions($quiz->id, 1);
        \mod_quiz\quiz_settings::create($quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();
    }
    return $DB->count_records('quiz_slots', ['quizid' => $quiz->id]);
};

$aviso = '<p>Questões de cinco alternativas, no formato de prova objetiva, sorteadas a cada tentativa entre as ' .
    'questões das aulas. Não são questões oficiais da ABP.</p>';
$resultado = [];
foreach (range(1, 14) as $m) {
    $codigo = sprintf('M%02d', $m);
    $resultado[$codigo] = $criar(sprintf('A120-S-%02d', $m), $m, "Simulado rápido · $codigo (10 questões, 15 min)",
        $codigo, 10, 15, $aviso);
}
$resultado['geral'] = $criar('A120-S-GERAL', 14, 'Simulado geral · 50 questões (75 min)', 'Psiquiatria', 50, 75,
    $aviso . '<p>Cobre todos os módulos. O tempo é uma escolha desta plataforma; confira o edital vigente.</p>');
rebuild_course_cache($curso->id, true);
mtrace(json_encode($resultado));
