<?php
// Importa resumos, questões e casos de conteudo/DNN como atividades OCULTAS, aguardando revisão clínica.
// Arquivos: resumo-SS.html, semana-SS.gift, caso-SS.html (SS = semana da matriz).
define('CLI_SCRIPT', true);
require('/opt/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once(__DIR__ . '/lib_academia.php');
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->dirroot . '/question/format.php');
require_once($CFG->dirroot . '/question/format/gift/format.php');
\core\session\manager::set_user(get_admin());

// Seção do curso = posição da semana dentro da disciplina.
$secoes = [];
$posicao = [];
foreach (academia_csv('/opt/academia/curriculo/Matriz_100_semanas.csv') as $s) {
    $posicao[$s['Código']] = ($posicao[$s['Código']] ?? 0) + 1;
    $secoes[$s['Código'] . '-' . sprintf('%02d', $s['Semana'])] = $posicao[$s['Código']];
}

$opcoes = [
    'modulename' => 'quiz', 'visible' => 0, 'completion' => COMPLETION_TRACKING_MANUAL,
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

$total = ['resumos' => 0, 'quizzes' => 0, 'questoes' => 0, 'casos' => 0, 'visivel_ao_aluno' => false];
$arquivos = glob('/opt/academia/conteudo/D*/*-[0-9][0-9].{gift,html}', GLOB_BRACE);
sort($arquivos);
foreach ($arquivos as $arquivo) {
    if (!preg_match('#/(D\d\d)/(resumo|semana|caso)-(\d\d)\.(gift|html)$#', $arquivo, $m)) {
        cli_error("Nome de arquivo inesperado: $arquivo");
    }
    [, $codigo, $tipo, $semana] = $m;
    $chave = "$codigo-$semana";
    if (!isset($secoes[$chave])) {
        cli_error("Semana fora da matriz: $arquivo");
    }
    $curso = $DB->get_record('course', ['idnumber' => "ACAD-$codigo"], '*', MUST_EXIST);
    $secao = $secoes[$chave];
    $n = (int)$semana;

    if ($tipo !== 'semana') {
        // A semana 1 mantém o identificador usado na primeira importação.
        $id = $tipo === 'resumo' ? "ACAD-R-$chave" : ($chave === 'D01-01' ? 'ACAD-P-C01' : "ACAD-C-$chave");
        $nome = $tipo === 'resumo' ? "Resumo de estudo · semana $n (em revisão)"
            : "Caso clínico fictício · semana $n (em revisão)";
        academia_modulo($curso, $id, ['modulename' => 'page', 'section' => $secao, 'name' => $nome, 'visible' => 0,
            'content' => file_get_contents($arquivo), 'contentformat' => FORMAT_HTML,
            'display' => RESOURCELIB_DISPLAY_AUTO, 'printintro' => 0, 'printlastmodified' => 1,
            'completion' => COMPLETION_TRACKING_MANUAL]);
        $total[$tipo === 'resumo' ? 'resumos' : 'casos']++;
    } else {
        $id = $chave === 'D01-01' ? 'ACAD-P-Q01' : "ACAD-Q-$chave";
        [$cmid] = academia_modulo($curso, $id, $opcoes + ['section' => $secao,
            'name' => "Questões comentadas · semana $n (em revisão)"]);
        $quiz = $DB->get_record_sql('SELECT q.* FROM {quiz} q JOIN {course_modules} cm ON cm.instance = q.id
            WHERE cm.id = ?', [$cmid], MUST_EXIST);
        $quiz->cmid = $cmid;
        if (!$DB->record_exists('quiz_slots', ['quizid' => $quiz->id])) {
            $contexto = context_module::instance($cmid);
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
                cli_error("Falha ao importar $arquivo");
            }
            foreach ($formato->questionids as $qid) {
                quiz_add_quiz_question($qid, $quiz);
            }
            \mod_quiz\quiz_settings::create($quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();
        }
        $esperado = preg_match_all('/^::/m', file_get_contents($arquivo));
        $importado = $DB->count_records('quiz_slots', ['quizid' => $quiz->id]);
        if ($importado !== $esperado) {
            cli_error("Contagem divergente em $arquivo: $importado de $esperado.");
        }
        $total['quizzes']++;
        $total['questoes'] += $importado;
    }
    rebuild_course_cache($curso->id, true);
}
mtrace(json_encode($total));
