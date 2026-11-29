<?php
// Página da prova de título, lote de questões inéditas e simulado no formato do edital. Reexecutável.
define('CLI_SCRIPT', true);
require('/opt/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once(__DIR__ . '/lib_academia.php');
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->libdir . '/gradelib.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->dirroot . '/question/format.php');
require_once($CFG->dirroot . '/question/format/gift/format.php');
\core\session\manager::set_user(get_admin());

$curso = $DB->get_record('course', ['idnumber' => 'AULAS-120'], '*', MUST_EXIST);
$banco = $DB->get_field('course_modules', 'id', ['course' => $curso->id, 'idnumber' => 'A120-BANCO'], MUST_EXIST);
$contexto = context_module::instance($banco);

$html = file_get_contents('/opt/academia/conteudo/tep/prova-de-titulo.html');
[$pagina, $nova] = academia_modulo($curso, 'A120-TEP-INFO', ['modulename' => 'page', 'section' => 0,
    'name' => 'Prova de título (ABP): formato, programa e bibliografia', 'content' => $html,
    'contentformat' => FORMAT_HTML, 'display' => RESOURCELIB_DISPLAY_AUTO, 'printintro' => 0,
    'printlastmodified' => 1]);
if (!$nova) {
    $DB->set_field('page', 'content', $html,
        ['id' => $DB->get_field('course_modules', 'instance', ['id' => $pagina])]);
}

$base = [
    'modulename' => 'quiz', 'section' => 14, 'completion' => COMPLETION_TRACKING_MANUAL, 'timeopen' => 0,
    'timeclose' => 0, 'duedate' => 0, 'overduehandling' => 'autosubmit', 'graceperiod' => 86400,
    'preferredbehaviour' => 'deferredfeedback', 'attempts' => 0, 'attemptonlast' => 0,
    'grademethod' => QUIZ_GRADEHIGHEST, 'decimalpoints' => 2, 'questiondecimalpoints' => -1,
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
$obter = function (int $cmid) use ($DB) {
    $quiz = $DB->get_record('quiz', ['id' => $DB->get_field('course_modules', 'instance', ['id' => $cmid])], '*',
        MUST_EXIST);
    $quiz->cmid = $cmid;
    return $quiz;
};

// Lote de questões inéditas.
$lotes = ['01' => ['Questões inéditas · casos clínicos, lote 1', 90],
    '02' => ['Questões inéditas · critérios diagnósticos, lote 2', 60]];
$ineditas = [];
foreach ($lotes as $numero => [$titulo, $minutos]) {
[$cmid] = academia_modulo($curso, "A120-S-INEDITAS-$numero", ['name' => $titulo,
    'timelimit' => $minutos * MINSECS] + $base);
$quiz = $obter($cmid);
if (!$DB->record_exists('quiz_slots', ['quizid' => $quiz->id])) {
    $arquivo = "/opt/academia/conteudo/tep/lote-$numero.gift";
    $formato = new qformat_gift();
    $formato->setCategory(question_get_default_category($contexto->id, true));
    $formato->setContexts([$contexto]);
    $formato->setCourse($curso);
    $formato->setFilename($arquivo);
    $formato->setRealfilename(basename($arquivo));
    $formato->setMatchgrades('error');
    $formato->setCatfromfile(true);
    $formato->setContextfromfile(false);
    $formato->setStoponerror(true);
    $formato->set_display_progress(false);
    if (!$formato->importpreprocess() || !$formato->importprocess() || !$formato->importpostprocess()) {
        cli_error('Falha ao importar o lote.');
    }
    foreach ($formato->questionids as $id) {
        quiz_add_quiz_question($id, $quiz);
    }
    \mod_quiz\quiz_settings::create($quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();
}
$ineditas[$numero] = $DB->count_records('quiz_slots', ['quizid' => $quiz->id]);
}

// Prova completa no formato do edital.
[$cmid] = academia_modulo($curso, 'A120-S-TEP', ['name' => 'Prova completa · formato TEP (100 questões, 5 h)',
    'timelimit' => 5 * HOURSECS, 'introeditor' => ['format' => FORMAT_HTML, 'itemid' => 0,
        'text' => '<p>Cem questões sorteadas do banco da plataforma. Mínimo do edital 2026.2: 7,00. ' .
            'Não são questões oficiais da ABP.</p>']] + $base);
$quiz = $obter($cmid);
if (!$DB->record_exists('quiz_slots', ['quizid' => $quiz->id])) {
    $categoria = $DB->get_record('question_categories', ['contextid' => $contexto->id, 'name' => 'Psiquiatria'], '*',
        MUST_EXIST);
    \mod_quiz\quiz_settings::create($quiz->id)->get_structure()->add_random_questions(1, 100, ['filter' => ['category' => [
        'jointype' => \core_question\local\bank\condition::JOINTYPE_DEFAULT, 'values' => [$categoria->id],
        'filteroptions' => ['includesubcategories' => true]]]]);
    quiz_repaginate_questions($quiz->id, 1);
    \mod_quiz\quiz_settings::create($quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();
}
$item = grade_item::fetch(['itemtype' => 'mod', 'itemmodule' => 'quiz', 'iteminstance' => $quiz->id,
    'courseid' => $curso->id]);
if ($item) {
    $item->gradepass = 7;
    $item->update();
}
rebuild_course_cache($curso->id, true);
mtrace(json_encode(['ineditas' => $ineditas, 'prova_completa' => $DB->count_records('quiz_slots',
    ['quizid' => $quiz->id])]));
