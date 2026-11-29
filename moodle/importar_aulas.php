<?php
// Importa o pacote de aulas (indice.csv) em um curso próprio, uma seção por módulo. Reexecutável.
// uso: importar_aulas.php /caminho/do/pacote 1 [outros módulos: 2,3]
define('CLI_SCRIPT', true);
require('/opt/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once(__DIR__ . '/lib_academia.php');
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->dirroot . '/question/format.php');
require_once($CFG->dirroot . '/question/format/gift/format.php');
\core\session\manager::set_user(get_admin());

[$pasta, $lista] = [rtrim($argv[1] ?? '', '/'), $argv[2] ?? ''];
if (!is_file("$pasta/indice.csv") || !preg_match('/^\d+(,\d+)*$/', $lista)) {
    cli_error('uso: importar_aulas.php /caminho/do/pacote 1,2');
}
$modulos = array_map('intval', explode(',', $lista));

$linhas = file("$pasta/indice.csv", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
$cab = str_getcsv(preg_replace('/^\xEF\xBB\xBF/', '', array_shift($linhas)), ',', '"', '');
$aulas = array_map(fn($l) => array_combine($cab, str_getcsv($l, ',', '"', '')), $linhas);

$categoria = $DB->get_record('course_categories', ['idnumber' => 'ACAD'], '*', MUST_EXIST);
// idnumber sem o prefixo ACAD- para não entrar na contagem curricular das 100 semanas.
$curso = $DB->get_record('course', ['idnumber' => 'AULAS-120']);
if (!$curso) {
    $curso = create_course((object)['category' => $categoria->id, 'fullname' => 'Academia Digital de Psiquiatria',
        'shortname' => 'AULAS-120', 'idnumber' => 'AULAS-120', 'format' => 'topics', 'numsections' => 0,
        'visible' => 1, 'enablecompletion' => 1, 'summaryformat' => FORMAT_HTML,
        'summary' => '<p>Aulas por módulo. Material gerado com IA, sem revisão clínica e sem certificação. ' .
            'Conferir nas fontes antes de aplicar na prática.</p>']);
}

$ids = $DB->get_fieldset_sql("SELECT cm.id FROM {course_modules} cm JOIN {modules} m ON m.id = cm.module
    WHERE cm.course = ? AND cm.idnumber = ? AND m.name = 'qbank'", [$curso->id, 'A120-BANCO']);
if ($ids) {
    $banco = (int)reset($ids);
} else {
    $banco = (int)\core_question\local\bank\question_bank_helper::create_default_open_instance(
        $curso, 'Banco de questões das aulas')->id;
    $DB->set_field('course_modules', 'idnumber', 'A120-BANCO', ['id' => $banco]);
}
$contexto = context_module::instance($banco);

$opcoes = [
    'modulename' => 'quiz', 'completion' => COMPLETION_TRACKING_MANUAL,
    'timeopen' => 0, 'timeclose' => 0, 'duedate' => 0, 'timelimit' => 0, 'overduehandling' => 'autosubmit',
    'graceperiod' => 86400, 'preferredbehaviour' => 'deferredfeedback', 'attempts' => 0, 'attemptonlast' => 0,
    'grademethod' => QUIZ_GRADEHIGHEST, 'decimalpoints' => 2, 'questiondecimalpoints' => -1,
    'questionsperpage' => 1, 'shuffleanswers' => 1, 'sumgrades' => 0, 'grade' => 10, 'quizpassword' => '',
    'subnet' => '', 'browsersecurity' => '', 'delay1' => 0, 'delay2' => 0, 'showuserpicture' => 0,
    'showblocks' => 0, 'navmethod' => QUIZ_NAVMETHOD_FREE,
];
foreach (['during', 'immediately', 'open', 'closed'] as $momento) {
    foreach (['attempt', 'correctness', 'maxmarks', 'marks', 'specificfeedback', 'generalfeedback',
            'rightanswer', 'overallfeedback'] as $campo) {
        $opcoes[$campo . $momento] = (int)($momento !== 'during' || $campo === 'attempt');
    }
}

$resultado = [];
foreach ($modulos as $m) {
    $doModulo = array_values(array_filter($aulas, fn($a) => (int)$a['modulo'] === $m));
    if (!$doModulo) {
        cli_error("Módulo $m ausente no índice.");
    }
    course_create_sections_if_missing($curso, range(0, $m));
    $secao = $DB->get_record('course_sections', ['course' => $curso->id, 'section' => $m], '*', MUST_EXIST);
    if ((string)$secao->name === '') {
        course_update_section($curso, $secao,
            ['name' => sprintf('M%02d · %s', $m, $doModulo[0]['nome_modulo'])]);
    }
    $conta = ['aulas' => 0, 'questionarios' => 0, 'questoes' => 0];
    foreach ($doModulo as $a) {
        $n = (int)$a['aula'];
        $titulo = "Aula $n. {$a['titulo']}";
        $html = file_get_contents("$pasta/{$a['pagina_html']}");
        $arquivo = "$pasta/{$a['questoes_gift']}";
        $gift = file_get_contents($arquivo);
        if ($html === false || $gift === false) {
            cli_error("Arquivo ausente na aula $n.");
        }
        academia_modulo($curso, sprintf('A120-P-%03d', $n), ['modulename' => 'page', 'section' => $m,
            'name' => $titulo, 'content' => $html, 'contentformat' => FORMAT_HTML,
            'display' => RESOURCELIB_DISPLAY_AUTO, 'printintro' => 0, 'printlastmodified' => 1,
            'completion' => COMPLETION_TRACKING_MANUAL]);
        [$cmid] = academia_modulo($curso, sprintf('A120-Q-%03d', $n),
            $opcoes + ['section' => $m, 'name' => core_text::substr("Questionário · $titulo", 0, 250)]);
        $quiz = $DB->get_record_sql('SELECT q.* FROM {quiz} q JOIN {course_modules} cm ON cm.instance = q.id
            WHERE cm.id = ?', [$cmid], MUST_EXIST);
        $quiz->cmid = $cmid;
        $esperado = preg_match_all('/^::/m', $gift);
        if (!$DB->record_exists('quiz_slots', ['quizid' => $quiz->id])) {
            // Reaproveita questões já importadas numa execução interrompida.
            $sql = 'SELECT q.id FROM {question} q
                JOIN {question_versions} v ON v.questionid = q.id
                JOIN {question_bank_entries} e ON e.id = v.questionbankentryid
                JOIN {question_categories} c ON c.id = e.questioncategoryid
                WHERE c.contextid = ? AND ' . $DB->sql_like('q.name', '?') . ' ORDER BY q.id';
            $existentes = $DB->get_fieldset_sql($sql, [$contexto->id, sprintf('A%03d-Q%%', $n)]);
            if (!$existentes) {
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
                    cli_error("Falha ao importar as questões da aula $n.");
                }
                $existentes = $formato->questionids;
            }
            if (count($existentes) !== $esperado) {
                cli_error("Aula $n: " . count($existentes) . " questões no banco, esperadas $esperado.");
            }
            foreach ($existentes as $qid) {
                quiz_add_quiz_question($qid, $quiz);
            }
            \mod_quiz\quiz_settings::create($quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();
        }
        $noquiz = $DB->count_records('quiz_slots', ['quizid' => $quiz->id]);
        if ($noquiz !== $esperado) {
            cli_error("Aula $n: $noquiz questões no questionário, esperadas $esperado.");
        }
        $conta['aulas']++;
        $conta['questionarios']++;
        $conta['questoes'] += $noquiz;
    }
    // Confere a ordem: cada questionário logo abaixo da sua página.
    rebuild_course_cache($curso->id, true);
    $info = get_fast_modinfo($curso);
    $ordem = [];
    foreach ($info->sections[$m] ?? [] as $id) {
        $ordem[] = $info->get_cm($id)->idnumber;
    }
    $certa = [];
    foreach ($doModulo as $a) {
        array_push($certa, sprintf('A120-P-%03d', $a['aula']), sprintf('A120-Q-%03d', $a['aula']));
    }
    $conta['ordem_correta'] = $ordem === $certa;
    $resultado[sprintf('M%02d', $m)] = $conta;
}

// Matricula a conta de estudo, se existir.
if ($aluno = $DB->get_record('user', ['username' => 'estudo', 'deleted' => 0])) {
    $manual = enrol_get_plugin('manual');
    $inst = $DB->get_record('enrol', ['courseid' => $curso->id, 'enrol' => 'manual']);
    if (!$inst) {
        $inst = $DB->get_record('enrol', ['id' => $manual->add_instance($curso)], '*', MUST_EXIST);
    }
    $manual->enrol_user($inst, $aluno->id, $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST));
    $visiveis = 0;
    foreach (get_fast_modinfo($curso, $aluno->id)->get_cms() as $cm) {
        $visiveis += (int)($cm->uservisible && str_starts_with((string)$cm->idnumber, 'A120-'));
    }
    $resultado['atividades_visiveis_ao_aluno'] = $visiveis;
}
$resultado['curso'] = "$CFG->wwwroot/course/view.php?id=$curso->id";
mtrace(json_encode($resultado, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
