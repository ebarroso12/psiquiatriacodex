<?php
// Importa 28 cursos, 100 semanas e 300 sessões sem duplicar em reexecuções.
define('CLI_SCRIPT', true);
require('/opt/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once(__DIR__ . '/lib_academia.php');
\core\session\manager::set_user(get_admin());

$fonte = '/opt/academia/curriculo';
$semanas = academia_csv("$fonte/Matriz_100_semanas.csv");
$sessoes = academia_csv("$fonte/Plano_300_sessoes.csv");
if (count($semanas) !== 100 || count($sessoes) !== 300) {
    cli_error('Matriz inesperada: ' . count($semanas) . ' semanas, ' . count($sessoes) . ' sessões.');
}
$distribuicao = [
    'Fundamentos' => ['45 min de aula', '45 min de leitura guiada', '30 min de recuperação ativa'],
    'Aplicação' => ['20 min de discussão inicial', '70 min de prática com vinhetas', '30 min de devolutiva'],
    'Avaliação' => ['45 min de questões', '45 min de revisão comentada', '30 min de síntese'],
];

$categoria = $DB->get_record('course_categories', ['idnumber' => 'ACAD']);
if (!$categoria) {
    $categoria = core_course_category::create((object)[
        'name' => 'Academia Digital de Psiquiatria',
        'idnumber' => 'ACAD',
        'description' => 'Formação continuada independente. Sem certificação, parceria ou chancela institucional.',
    ]);
}

$cursos = [];
foreach ($semanas as $s) {
    $cursos[$s['Código']][] = $s;
}
$novos = ['cursos' => 0, 'sessoes' => 0];
foreach ($cursos as $codigo => $itens) {
    $nome = str_starts_with($codigo, 'C') ? $itens[0]['Tema'] : $itens[0]['Disciplina'];
    $curso = $DB->get_record('course', ['idnumber' => "ACAD-$codigo"]);
    if (!$curso) {
        // Oculto até a revisão clínica liberar a disciplina.
        $curso = create_course((object)[
            'category' => $categoria->id,
            'fullname' => "$codigo · $nome",
            'shortname' => "ACAD-$codigo",
            'idnumber' => "ACAD-$codigo",
            'format' => 'topics',
            'numsections' => count($itens),
            'visible' => 0,
            'enablecompletion' => 1,
            'summary' => '<p>Semanas ' . $itens[0]['Semana'] . ' a ' . end($itens)['Semana'] .
                ' da formação. Conteúdo em produção editorial.</p>',
            'summaryformat' => FORMAT_HTML,
        ]);
        $novos['cursos']++;
    }
    course_create_sections_if_missing($curso, range(0, count($itens)));
    foreach ($itens as $i => $semana) {
        $numero = $i + 1;
        $secao = $DB->get_record('course_sections', ['course' => $curso->id, 'section' => $numero], '*', MUST_EXIST);
        if ((string)$secao->name === '') {
            course_update_section($curso, $secao, ['name' => "Semana {$semana['Semana']} · {$semana['Tema']}"]);
        }
        foreach ($sessoes as $x) {
            if ($x['Semana'] !== $semana['Semana']) {
                continue;
            }
            $itensHtml = implode('', array_map(fn($t) => '<li>' . s($t) . '</li>', $distribuicao[$x['Modalidade']]));
            [, $criada] = academia_modulo($curso, sprintf('ACAD-S%03d', $x['Sessão']), [
                'modulename' => 'page',
                'section' => $numero,
                'name' => "Sessão {$x['Sessão']} · {$x['Modalidade']}",
                'content' => '<p><strong>Objetivo:</strong> ' . s($x['Objetivo da sessão']) . '.</p>' .
                    '<p><strong>Tema:</strong> ' . s($x['Tema']) . '. Duração: 120 minutos.</p><ul>' . $itensHtml . '</ul>' .
                    '<p><em>Roteiro da sessão. Material didático em produção.</em></p>',
                'contentformat' => FORMAT_HTML,
                'display' => RESOURCELIB_DISPLAY_AUTO,
                'printintro' => 0,
                'printlastmodified' => 1,
                'completion' => COMPLETION_TRACKING_MANUAL,
            ]);
            $novos['sessoes'] += (int)$criada;
        }
    }
    rebuild_course_cache($curso->id, true);
}

$total = [
    'cursos' => $DB->count_records_select('course', $DB->sql_like('idnumber', '?'), ['ACAD-%']),
    'semanas' => $DB->count_records_sql("SELECT COUNT(1) FROM {course_sections} s JOIN {course} c ON c.id = s.course
        WHERE " . $DB->sql_like('c.idnumber', '?') . " AND s.section > 0", ['ACAD-%']),
    'sessoes' => $DB->count_records_select('course_modules',
        $DB->sql_like('idnumber', '?') . ' AND deletioninprogress = 0', ['ACAD-S%']),
];
mtrace(json_encode(['criados' => $novos, 'no_moodle' => $total]));
if ($total !== ['cursos' => 28, 'semanas' => 100, 'sessoes' => 300]) {
    cli_error('Contagens divergentes da matriz.');
}
