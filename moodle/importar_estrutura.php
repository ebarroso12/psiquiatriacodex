<?php
// Curso oculto com os modelos de recursos da formação. Reexecutável.
define('CLI_SCRIPT', true);
require('/opt/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once(__DIR__ . '/lib_academia.php');
require_once($CFG->dirroot . '/mod/lesson/lib.php');
require_once($CFG->dirroot . '/mod/lesson/locallib.php');
require_once($CFG->dirroot . '/mod/book/locallib.php');
\core\session\manager::set_user(get_admin());

$categoria = $DB->get_record('course_categories', ['idnumber' => 'ACAD'], '*', MUST_EXIST);
$secoes = [1 => 'Apostilas', 2 => 'Videoaulas', 3 => 'Farmacoteca', 4 => 'Hospital virtual',
    5 => 'Biblioteca científica'];
// idnumber sem o prefixo ACAD- para não entrar na contagem curricular.
$curso = $DB->get_record('course', ['idnumber' => 'ESTRUTURA-ACAD']);
if (!$curso) {
    $curso = create_course((object)['category' => $categoria->id, 'fullname' => 'Recursos da formação (em construção)',
        'shortname' => 'ESTRUTURA-ACAD', 'idnumber' => 'ESTRUTURA-ACAD', 'format' => 'topics',
        'numsections' => count($secoes), 'visible' => 0, 'enablecompletion' => 1]);
}
course_create_sections_if_missing($curso, range(0, count($secoes)));
foreach ($secoes as $numero => $nome) {
    $secao = $DB->get_record('course_sections', ['course' => $curso->id, 'section' => $numero], '*', MUST_EXIST);
    if ((string)$secao->name === '') {
        course_update_section($curso, $secao, ['name' => $nome]);
    }
}
$comum = ['visible' => 0, 'completion' => COMPLETION_TRACKING_MANUAL];
$pagina = fn(int $secao, string $nome, string $html) => $comum + ['modulename' => 'page', 'section' => $secao,
    'name' => $nome, 'content' => $html, 'contentformat' => FORMAT_HTML, 'display' => RESOURCELIB_DISPLAY_AUTO,
    'printintro' => 0, 'printlastmodified' => 1];

academia_modulo($curso, 'EST-APOSTILA', $comum + ['modulename' => 'book', 'section' => 1,
    'name' => 'Modelo de apostila', 'numbering' => BOOK_NUM_NUMBERS, 'customtitles' => 0]);
academia_modulo($curso, 'EST-VIDEO', $pagina(2, 'Modelo de videoaula',
    '<p>Cada videoaula precisa de objetivo, legenda, transcrição, autor, revisor e data de revisão.</p>'));
academia_modulo($curso, 'EST-FARMACOTECA', $comum + ['modulename' => 'glossary', 'section' => 3,
    'name' => 'Farmacoteca', 'globalglossary' => 0, 'mainglossary' => 0, 'defaultapproval' => 0,
    'allowduplicatedentries' => 0, 'allowcomments' => 0, 'usedynalink' => 0, 'displayformat' => 'dictionary',
    'approvaldisplayformat' => 'default', 'entbypage' => 10, 'showalphabet' => 1, 'showall' => 1,
    'showspecial' => 1, 'allowprintview' => 1, 'rsstype' => 0, 'rssarticles' => 0, 'grade' => 0, 'assessed' => 0]);
$l = get_config('mod_lesson');
academia_modulo($curso, 'EST-HOSPITAL', $comum + ['modulename' => 'lesson', 'section' => 4,
    'name' => 'Hospital virtual · modelo de caso ramificado', 'progressbar' => $l->progressbar,
    'ongoing' => $l->ongoing, 'displayleft' => $l->displayleftmenu, 'displayleftif' => $l->displayleftif,
    'slideshow' => $l->slideshow, 'maxanswers' => $l->maxanswers, 'feedback' => $l->defaultfeedback,
    'activitylink' => 0, 'available' => 0, 'deadline' => 0, 'usepassword' => 0, 'password' => '',
    'dependency' => 0, 'timespent' => 0, 'completed' => 0, 'gradebetterthan' => 0,
    'modattempts' => $l->modattempts, 'review' => $l->displayreview,
    'maxattempts' => $l->maximumnumberofattempts, 'nextpagedefault' => $l->defaultnextpage,
    'maxpages' => $l->numberofpagestoshow, 'practice' => $l->practice, 'custom' => $l->customscoring,
    'retake' => $l->retakesallowed, 'usemaxgrade' => $l->handlingofretakes,
    'minquestions' => $l->minimumnumberofquestions, 'grade' => 100,
    'mediafile' => file_get_unused_draft_itemid()]);
$links = [
    'IPq HCFMUSP · residência médica' => 'https://ipqhc.org.br/ensino/pos-graduacao/residencia-medica/',
    'ABP · diretrizes' => 'https://www.abp.org.br/diretrizes',
    'OMS · mhGAP, 3ª edição' => 'https://www.who.int/publications-detail-redirect/9789240084278',
    'NICE NG222 · depressão em adultos' => 'https://www.nice.org.uk/guidance/ng222',
    'APA · avaliação psiquiátrica de adultos (2015)' => 'https://doi.org/10.1176/appi.ajp.2015.1720501',
];
$lista = implode('', array_map(fn($t, $u) => '<li><a href="' . s($u) . '">' . s($t) . '</a></li>',
    array_keys($links), $links));
academia_modulo($curso, 'EST-BIBLIOTECA', $pagina(5, 'Referências iniciais',
    "<ul>$lista</ul><p>Versão e data de revisão de cada referência a conferir pelo revisor clínico.</p>"));
rebuild_course_cache($curso->id, true);
mtrace(json_encode(['recursos' => $DB->count_records_select('course_modules',
    'course = ? AND deletioninprogress = 0 AND ' . $DB->sql_like('idnumber', '?'), [$curso->id, 'EST-%']),
    'visivel_ao_aluno' => false]));
