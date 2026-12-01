<?php
// Importa o banco de questões por módulo (conteudo/banco/MNN.gift e, no segundo lote, NNN.gift) e cria um
// treino para cada arquivo.
// Reexecutável: módulo cujo treino já tem questões é mantido como está.
define('CLI_SCRIPT', true);
require('/opt/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once(__DIR__ . '/lib_academia.php');
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->dirroot . '/question/format.php');
require_once($CFG->dirroot . '/question/format/gift/format.php');
\core\session\manager::set_user(get_admin());

$curso = $DB->get_record('course', ['idnumber' => 'AULAS-120'], '*', MUST_EXIST);
$banco = $DB->get_field('course_modules', 'id', ['course' => $curso->id, 'idnumber' => 'A120-BANCO'], MUST_EXIST);
$contexto = context_module::instance($banco);

$base = [
    'modulename' => 'quiz', 'completion' => COMPLETION_TRACKING_MANUAL, 'timeopen' => 0, 'timeclose' => 0,
    'duedate' => 0, 'timelimit' => 0, 'overduehandling' => 'autosubmit', 'graceperiod' => 86400,
    'preferredbehaviour' => 'immediatefeedback', 'attempts' => 0, 'attemptonlast' => 0,
    'grademethod' => QUIZ_GRADEHIGHEST, 'decimalpoints' => 2, 'questiondecimalpoints' => -1,
    'questionsperpage' => 1, 'shuffleanswers' => 1, 'sumgrades' => 0, 'grade' => 10, 'quizpassword' => '',
    'subnet' => '', 'browsersecurity' => '', 'delay1' => 0, 'delay2' => 0, 'showuserpicture' => 0,
    'showblocks' => 0, 'navmethod' => QUIZ_NAVMETHOD_FREE,
];
foreach (['during', 'immediately', 'open', 'closed'] as $momento) {
    foreach (['attempt', 'correctness', 'maxmarks', 'marks', 'specificfeedback', 'generalfeedback',
            'rightanswer', 'overallfeedback'] as $campo) {
        $base[$campo . $momento] = 1;
    }
}
$base['overallfeedbackduring'] = 0;

$arquivos = glob('/opt/academia/conteudo/banco/[MN]*.gift');
if (!$arquivos) {
    cli_error('Nenhum arquivo em conteudo/banco.');
}
$total = 0;
foreach ($arquivos as $arquivo) {
    $modulo = (int)substr(basename($arquivo, '.gift'), 1);
    $sigla = sprintf('M%02d', $modulo);
    $segundo = basename($arquivo)[0] === 'N';
    $nome = $segundo ? "Treino TEP · $sigla (2º lote)" : "Treino TEP · $sigla (questões novas)";
    [$cmid] = academia_modulo($curso, "A120-S-BANCO-" . basename($arquivo, '.gift'), ['name' => $nome,
        'section' => $modulo] + $base);
    $quiz = $DB->get_record('quiz', ['id' => $DB->get_field('course_modules', 'instance', ['id' => $cmid])], '*',
        MUST_EXIST);
    $quiz->cmid = $cmid;
    if (!$DB->record_exists('quiz_slots', ['quizid' => $quiz->id])) {
        $esperadas = preg_match_all('/^::B\d{3}-\d{2}::/m', file_get_contents($arquivo));
        $categoria = $segundo ? "Banco $sigla lote 2" : "Banco $sigla";
        $temporario = make_request_directory() . "/$sigla.gift";
        file_put_contents($temporario, "\$CATEGORY: \$course\$/Psiquiatria/TEP-ineditas/$categoria\n\n"
            . file_get_contents($arquivo));
        $formato = new qformat_gift();
        $formato->setCategory(question_get_default_category($contexto->id, true));
        $formato->setContexts([$contexto]);
        $formato->setCourse($curso);
        $formato->setFilename($temporario);
        $formato->setRealfilename(basename($arquivo));
        $formato->setMatchgrades('error');
        $formato->setCatfromfile(true);
        $formato->setContextfromfile(false);
        $formato->setStoponerror(true);
        $formato->set_display_progress(false);
        if (!$formato->importpreprocess() || !$formato->importprocess() || !$formato->importpostprocess()
                || count($formato->questionids) !== $esperadas) {
            cli_error("Falha ao importar $sigla.");
        }
        foreach ($formato->questionids as $id) {
            quiz_add_quiz_question($id, $quiz);
        }
        \mod_quiz\quiz_settings::create($quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();
    }
    $n = $DB->count_records('quiz_slots', ['quizid' => $quiz->id]);
    $total += $n;
    mtrace(basename($arquivo, '.gift') . ": $n questões");
}
rebuild_course_cache($curso->id, true);
mtrace("BANCO_OK " . count($arquivos) . " módulos, $total questões");
