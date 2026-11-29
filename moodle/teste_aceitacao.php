<?php
// Teste de aceitação com contas temporárias: papéis, matrícula, conteúdo oculto, conclusão, quiz, notas.
// Cria um curso descartável por cópia de estrutura mínima e remove tudo ao final.
define('CLI_SCRIPT', true);
require('/opt/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once(__DIR__ . '/lib_academia.php');
require_once($CFG->dirroot . '/user/lib.php');
require_once($CFG->libdir . '/enrollib.php');
require_once($CFG->libdir . '/gradelib.php');
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->dirroot . '/question/format.php');
require_once($CFG->dirroot . '/question/format/gift/format.php');
\core\session\manager::set_user(get_admin());

$falhas = 0;
function conferir(string $nome, bool $ok): void {
    global $falhas;
    $falhas += (int)!$ok;
    mtrace(($ok ? 'OK     ' : 'FALHA  ') . $nome);
}

$marca = 'teste' . random_string(6);
$curso = null;
$usuarios = [];
try {
    $categoria = $DB->get_record('course_categories', ['idnumber' => 'ACAD'], '*', MUST_EXIST);
    $curso = create_course((object)['category' => $categoria->id, 'fullname' => $marca, 'shortname' => $marca,
        'format' => 'topics', 'numsections' => 1, 'visible' => 1, 'enablecompletion' => 1]);
    $manual = enrol_get_plugin('manual');
    $instancia = $DB->get_record('enrol', ['courseid' => $curso->id, 'enrol' => 'manual']);
    if (!$instancia) {
        $instancia = $DB->get_record('enrol', ['id' => $manual->add_instance($curso)]);
    }
    foreach (['aluno' => 'student', 'professor' => 'editingteacher', 'forasteiro' => null] as $perfil => $papel) {
        $id = user_create_user((object)['username' => strtolower("$marca$perfil"), 'password' => 'Aa1!' . random_string(20),
            'firstname' => 'Teste', 'lastname' => $perfil, 'email' => strtolower("$marca$perfil") . '@exemplo.invalid',
            'auth' => 'manual', 'confirmed' => 1, 'mnethostid' => $CFG->mnet_localhost_id], true, false);
        $usuarios[$perfil] = core_user::get_user($id);
        if ($papel) {
            $manual->enrol_user($instancia, $id, $DB->get_field('role', 'id', ['shortname' => $papel], MUST_EXIST));
        }
    }
    [$visivel] = academia_modulo($curso, "$marca-pv", ['modulename' => 'page', 'section' => 1, 'name' => 'Visível',
        'content' => 'ok', 'contentformat' => FORMAT_HTML, 'display' => RESOURCELIB_DISPLAY_AUTO, 'printintro' => 0,
        'printlastmodified' => 0, 'completion' => COMPLETION_TRACKING_MANUAL]);
    [$oculta] = academia_modulo($curso, "$marca-po", ['modulename' => 'page', 'section' => 1, 'name' => 'Oculta',
        'visible' => 0, 'content' => 'rascunho', 'contentformat' => FORMAT_HTML, 'display' => RESOURCELIB_DISPLAY_AUTO,
        'printintro' => 0, 'printlastmodified' => 0]);
    rebuild_course_cache($curso->id, true);

    $contexto = context_course::instance($curso->id);
    conferir('aluno matriculado', is_enrolled($contexto, $usuarios['aluno']));
    conferir('não matriculado sem acesso', !is_enrolled($contexto, $usuarios['forasteiro'])
        && !has_capability('moodle/course:view', $contexto, $usuarios['forasteiro']));
    conferir('aluno não edita atividades', !has_capability('moodle/course:manageactivities', $contexto, $usuarios['aluno']));
    conferir('professor edita atividades', has_capability('moodle/course:manageactivities', $contexto, $usuarios['professor']));
    $mod = get_fast_modinfo($curso, $usuarios['aluno']->id);
    conferir('aluno vê atividade publicada', $mod->get_cm($visivel)->uservisible);
    conferir('aluno não vê atividade em revisão', !$mod->get_cm($oculta)->uservisible);
    conferir('professor vê atividade em revisão',
        get_fast_modinfo($curso, $usuarios['professor']->id)->get_cm($oculta)->uservisible);

    // Os cursos reais permanecem ocultos para o aluno.
    $real = $DB->get_record_select('course', $DB->sql_like('idnumber', '?') . ' AND visible = 0', ['ACAD-%'],
        '*', IGNORE_MULTIPLE);
    conferir('curso em revisão oculto ao aluno', !core_course_category::can_view_course_info($real, $usuarios['aluno']));

    $conclusao = new completion_info($curso);
    $cm = $mod->get_cm($visivel);
    $conclusao->update_state($cm, COMPLETION_COMPLETE, $usuarios['aluno']->id);
    conferir('conclusão registrada',
        (int)$conclusao->get_data($cm, false, $usuarios['aluno']->id)->completionstate === COMPLETION_COMPLETE);

    // Quiz: reaproveita as configurações do importador por cópia das questões do piloto.
    $opcoes = ['modulename' => 'quiz', 'section' => 1, 'name' => 'Quiz de teste', 'timeopen' => 0, 'timeclose' => 0,
        'duedate' => 0, 'timelimit' => 0, 'overduehandling' => 'autosubmit', 'graceperiod' => 86400,
        'preferredbehaviour' => 'deferredfeedback', 'attempts' => 0, 'attemptonlast' => 0,
        'grademethod' => QUIZ_GRADEHIGHEST, 'decimalpoints' => 2, 'questiondecimalpoints' => -1,
        'questionsperpage' => 1, 'shuffleanswers' => 1, 'sumgrades' => 0, 'grade' => 10, 'quizpassword' => '',
        'subnet' => '', 'browsersecurity' => '', 'delay1' => 0, 'delay2' => 0, 'showuserpicture' => 0,
        'showblocks' => 0, 'navmethod' => QUIZ_NAVMETHOD_FREE];
    foreach (['during', 'immediately', 'open', 'closed'] as $momento) {
        foreach (['attempt', 'correctness', 'maxmarks', 'marks', 'specificfeedback', 'generalfeedback',
                'rightanswer', 'overallfeedback'] as $campo) {
            $opcoes[$campo . $momento] = (int)($momento !== 'during' || $campo === 'attempt');
        }
    }
    [$qcm] = academia_modulo($curso, "$marca-q", $opcoes);
    $quiz = $DB->get_record('quiz', ['id' => get_coursemodule_from_id('quiz', $qcm, 0, false, MUST_EXIST)->instance]);
    $quiz->cmid = $qcm;
    $formato = new qformat_gift();
    $arquivo = '/opt/academia/conteudo/D01/semana-01.gift';
    $formato->setCategory(question_get_default_category(context_module::instance($qcm)->id, true));
    $formato->setContexts([context_module::instance($qcm)]);
    $formato->setCourse($curso);
    $formato->setFilename($arquivo);
    $formato->setRealfilename(basename($arquivo));
    $formato->setMatchgrades('error');
    $formato->setCatfromfile(false);
    $formato->setContextfromfile(false);
    $formato->setStoponerror(true);
    $formato->set_display_progress(false);
    conferir('questões importadas', $formato->importpreprocess() && $formato->importprocess()
        && $formato->importpostprocess() && count($formato->questionids) === 10);
    foreach ($formato->questionids as $id) {
        quiz_add_quiz_question($id, $quiz);
    }
    \mod_quiz\quiz_settings::create($quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();

    \core\session\manager::set_user($usuarios['aluno']);
    $config = \mod_quiz\quiz_settings::create($quiz->id, $usuarios['aluno']->id);
    $uso = question_engine::make_questions_usage_by_activity('mod_quiz', $config->get_context());
    $uso->set_preferred_behaviour('deferredfeedback');
    $tentativa = quiz_create_attempt($config, 1, false, time(), false, $usuarios['aluno']->id);
    quiz_start_new_attempt($config, $uso, $tentativa, 1, time());
    quiz_attempt_save_started($config, $uso, $tentativa);
    $objeto = \mod_quiz\quiz_attempt::create($tentativa->id);
    $respostas = [];
    foreach ($objeto->get_slots() as $slot) {
        $respostas[$slot] = $objeto->get_question_attempt($slot)->get_correct_response();
    }
    $uso2 = question_engine::load_questions_usage_by_activity($objeto->get_uniqueid());
    foreach ($respostas as $slot => $resposta) {
        $uso2->process_action($slot, $resposta);
    }
    question_engine::save_questions_usage_by_activity($uso2);
    $objeto = \mod_quiz\quiz_attempt::create($tentativa->id);
    $objeto->process_submit(time(), false);
    $objeto->process_grade_submission(time());
    $comentario = question_engine::load_questions_usage_by_activity($objeto->get_uniqueid())
        ->get_question_attempt(1)->get_question()->generalfeedback;
    conferir('comentário da questão disponível', trim(strip_tags($comentario)) !== '');
    \core\session\manager::set_user(get_admin());
    $notas = grade_get_grades($curso->id, 'mod', 'quiz', $quiz->id, $usuarios['aluno']->id);
    $nota = $notas->items[0]->grades[$usuarios['aluno']->id]->grade ?? null;
    conferir('nota 10 no boletim', $nota !== null && abs((float)$nota - 10.0) < 0.001);
} finally {
    \core\session\manager::set_user(get_admin());
    if ($curso) {
        delete_course($curso, false);
    }
    foreach ($usuarios as $u) {
        delete_user($u);
    }
}
conferir('limpeza do curso de teste', !$DB->record_exists('course', ['shortname' => $marca]));
if ($falhas) {
    cli_error("$falhas verificação(ões) falharam.");
}
mtrace('ACEITACAO_OK');
