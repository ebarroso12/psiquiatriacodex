<?php
// Escreve uma introdução curta (número de questões, tempo e nota) nos questionários do curso que não têm texto.
// Só mexe em introdução vazia. uso: descrever_questionarios.php [aplicar]; sem argumento, só mostra o que faria.
define('CLI_SCRIPT', true);
require('/opt/moodle/config.php');
require_once($CFG->dirroot . '/course/lib.php');
\core\session\manager::set_user(get_admin());

$aplicar = ($argv[1] ?? '') === 'aplicar';
$curso = $DB->get_record('course', ['idnumber' => 'AULAS-120'], '*', MUST_EXIST);
$feitos = [];
foreach ($DB->get_records('quiz', ['course' => $curso->id]) as $q) {
    if (trim(strip_tags((string)$q->intro)) !== '') {
        continue;
    }
    $n = $DB->count_records('quiz_slots', ['quizid' => $q->id]);
    if ($n < 1) {
        continue;
    }
    $tempo = $q->timelimit > 0 ? 'tempo de ' . round($q->timelimit / 60) . ' min' : 'sem limite de tempo';
    $nota = $q->attempts == 1 ? 'uma tentativa' : ($q->attempts > 1 ? $q->attempts . ' tentativas' : 'tentativas ilimitadas');
    $texto = "<p>$n questões · $tempo · $nota; vale a nota mais alta. O resultado aparece em Meu desempenho. "
        . 'Refaça depois as que errou.</p>';
    if ($aplicar) {
        $DB->update_record('quiz', (object)['id' => $q->id, 'intro' => $texto, 'introformat' => FORMAT_HTML,
            'timemodified' => time()]);
    }
    $feitos[] = $q->id;
}
if ($aplicar) {
    rebuild_course_cache($curso->id, true);
}
mtrace(($aplicar ? 'atualizados ' : 'atualizaria ') . count($feitos) . ' questionários: ' . implode(',', $feitos));
