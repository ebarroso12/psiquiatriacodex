<?php
// Importa o lote piloto (questões e caso) como atividades OCULTAS, aguardando revisão clínica.
define('CLI_SCRIPT', true);
require('/opt/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once(__DIR__ . '/lib_academia.php');
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->dirroot . '/question/format.php');
require_once($CFG->dirroot . '/question/format/gift/format.php');
\core\session\manager::set_user(get_admin());

$curso = $DB->get_record('course', ['idnumber' => 'ACAD-D01'], '*', MUST_EXIST);
$opcoes = [
    'modulename' => 'quiz', 'section' => 1, 'name' => 'Questões comentadas · semana 1 (em revisão)',
    'visible' => 0, 'completion' => COMPLETION_TRACKING_MANUAL,
    'timeopen' => 0, 'timeclose' => 0, 'duedate' => 0, 'timelimit' => 0, 'overduehandling' => 'autosubmit',
    'graceperiod' => 86400, 'preferredbehaviour' => 'deferredfeedback', 'attempts' => 0, 'attemptonlast' => 0,
    'grademethod' => QUIZ_GRADEHIGHEST, 'decimalpoints' => 2, 'questiondecimalpoints' => -1,
    'questionsperpage' => 1, 'shuffleanswers' => 1, 'sumgrades' => 0, 'grade' => 10, 'quizpassword' => '',
    'subnet' => '', 'browsersecurity' => '', 'delay1' => 0, 'delay2' => 0, 'showuserpicture' => 0,
    'showblocks' => 0, 'navmethod' => QUIZ_NAVMETHOD_FREE,
];
// Durante a tentativa nada é revelado; após o envio, nota e comentários aparecem.
foreach (['during', 'immediately', 'open', 'closed'] as $momento) {
    foreach (['attempt', 'correctness', 'maxmarks', 'marks', 'specificfeedback', 'generalfeedback',
            'rightanswer', 'overallfeedback'] as $campo) {
        $opcoes[$campo . $momento] = (int)($momento !== 'during' || $campo === 'attempt');
    }
}
[$cmid] = academia_modulo($curso, 'ACAD-P-Q01', $opcoes);
$quiz = $DB->get_record_sql('SELECT q.* FROM {quiz} q JOIN {course_modules} cm ON cm.instance = q.id WHERE cm.id = ?',
    [$cmid], MUST_EXIST);
$quiz->cmid = $cmid;

if (!$DB->record_exists('quiz_slots', ['quizid' => $quiz->id])) {
    $contexto = context_module::instance($cmid);
    $arquivo = '/opt/academia/conteudo/D01/semana-01.gift';
    $formato = new qformat_gift();
    $formato->setCategory(question_get_default_category($contexto->id, true));
    $formato->setContexts([$contexto]);
    $formato->setCourse($curso);
    $formato->setFilename($arquivo);
    $formato->setRealfilename(basename($arquivo));
    $formato->setMatchgrades('error');
    $formato->setCatfromfile(false);
    $formato->setContextfromfile(false);
    $formato->setStoponerror(true);
    $formato->set_display_progress(false);
    if (!$formato->importpreprocess() || !$formato->importprocess() || !$formato->importpostprocess()) {
        cli_error('Falha ao importar o GIFT.');
    }
    foreach ($formato->questionids as $id) {
        quiz_add_quiz_question($id, $quiz);
    }
    \mod_quiz\quiz_settings::create($quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();
}

academia_modulo($curso, 'ACAD-P-C01', [
    'modulename' => 'page', 'section' => 1, 'name' => 'Caso clínico fictício 1 (em revisão)', 'visible' => 0,
    'content' => file_get_contents('/opt/academia/conteudo/D01/caso-01.html'), 'contentformat' => FORMAT_HTML,
    'display' => RESOURCELIB_DISPLAY_AUTO, 'printintro' => 0, 'printlastmodified' => 1,
    'completion' => COMPLETION_TRACKING_MANUAL,
]);
rebuild_course_cache($curso->id, true);
mtrace(json_encode(['questoes_no_quiz' => $DB->count_records('quiz_slots', ['quizid' => $quiz->id]),
    'casos' => 1, 'visivel_ao_aluno' => false]));
