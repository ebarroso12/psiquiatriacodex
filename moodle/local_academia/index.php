<?php
// Painel "Meu desempenho".
require(__DIR__ . '/../../config.php');

require_login(null, false);
if (isguestuser()) {
    redirect(new moodle_url('/login/index.php'));
}
$userid = optional_param('userid', $USER->id, PARAM_INT);
$administrador = has_capability('moodle/site:config', context_system::instance());
if ($userid != $USER->id) {
    require_capability('moodle/site:config', context_system::instance());
}
$pessoa = core_user::get_user($userid, '*', MUST_EXIST);

$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/academia/index.php', $userid != $USER->id ? ['userid' => $userid] : []));
$PAGE->set_pagelayout('standard');
$titulo = $userid == $USER->id ? 'Meu desempenho' : 'Desempenho de ' . fullname($pessoa);
$PAGE->set_title($titulo);
$PAGE->set_heading($titulo);
$PAGE->add_body_class('local-academia-painel');

$d = \local_academia\metricas::coletar($pessoa->id);
echo $OUTPUT->header();
if (!$d) {
    echo $OUTPUT->notification('O curso de aulas ainda não foi criado.', 'info');
    echo $OUTPUT->footer();
    exit;
}

$horas = function (int $min): string {
    return $min < 60 ? "$min min" : intdiv($min, 60) . ' h ' . str_pad((string)($min % 60), 2, '0', STR_PAD_LEFT) . ' min';
};
$pct = fn($v) => $v === null ? 'sem dados' : str_replace('.', ',', (string)$v) . '%';

if ($administrador && $userid == $USER->id) {
    $estudo = $DB->get_record('user', ['username' => 'estudo', 'deleted' => 0]);
    if ($estudo) {
        echo $OUTPUT->notification('Como administrador, as suas tentativas são prévias e não entram nas notas. ' .
            html_writer::link(new moodle_url('/local/academia/index.php', ['userid' => $estudo->id]),
                'Ver o desempenho da conta de estudo.'), 'info', false);
    }
}

$resumo = [
    'Aulas concluídas' => $d['aulas']['feitas'] . ' de ' . $d['aulas']['total'],
    'Questionários respondidos' => $d['quizzes']['feitos'] . ' de ' . $d['quizzes']['total'],
    'Média das melhores notas' => $pct($d['media']),
    'Estudo nesta semana' => $horas($d['minutos_semana']),
    'Estudo total estimado' => $horas($d['minutos_total']),
    'Dias seguidos' => (string)$d['sequencia'],
];
echo html_writer::start_tag('dl', ['class' => 'academia-resumo']);
foreach ($resumo as $nome => $valor) {
    echo html_writer::div(html_writer::tag('dt', s($nome)) . html_writer::tag('dd', s($valor)));
}
echo html_writer::end_tag('dl');

$azul = '#1676a3';
$ambar = '#b8690f';
$secao = function (string $titulo, string $explica) use ($OUTPUT) {
    echo $OUTPUT->heading($titulo, 3);
    echo html_writer::tag('p', s($explica), ['class' => 'academia-explica']);
};
$eixo = function ($grafico, ?int $max = null) {
    // No gráfico horizontal o Moodle troca os eixos: o eixo de valores continua sendo o y.
    $e = $grafico->get_yaxis(0, true);
    $e->set_min(0);
    if ($max !== null) {
        $e->set_max($max);
    }
};

$secao('Evolução nos testes', 'Nota de cada tentativa e média das cinco últimas. A meta é ' .
    \local_academia\metricas::META . '%.');
if ($d['tentativas']) {
    $rotulos = $notas = $movel = [];
    foreach ($d['tentativas'] as $i => $t) {
        $curto = preg_match('/Aula (\d+)/', $t['nome'], $m) ? "A{$m[1]}" : '';
        $rotulos[] = userdate($t['quando'], '%d/%m') . " $curto";
        $notas[] = $t['nota'];
        $janela = array_slice($notas, max(0, $i - 4));
        $movel[] = round(array_sum($janela) / count($janela), 1);
    }
    $g = new \core\chart_line();
    $a = new \core\chart_series('Nota da tentativa (%)', array_slice($notas, -60));
    $a->set_color($azul);
    $b = new \core\chart_series('Média das 5 últimas (%)', array_slice($movel, -60));
    $b->set_color($ambar);
    $g->add_series($a);
    $g->add_series($b);
    $g->set_labels(array_slice($rotulos, -60));
    $eixo($g, 100);
    echo $OUTPUT->render_chart($g);
} else {
    echo $OUTPUT->notification('Nenhum questionário finalizado ainda. Faça o da Aula 1 para começar o gráfico.', 'info', false);
}

$secao('Simulados', 'Notas dos simulados de módulo e do simulado geral, da mais recente para a mais antiga.');
if ($d['simulados']) {
    $tabelasim = new html_table();
    $tabelasim->head = ['Data', 'Simulado', 'Nota'];
    foreach (array_slice(array_reverse($d['simulados']), 0, 20) as $x) {
        $tabelasim->data[] = [userdate($x['quando'], '%d/%m/%Y'), s($x['nome']), $pct($x['nota'])];
    }
    echo html_writer::table($tabelasim);
} else {
    echo $OUTPUT->notification('Nenhum simulado finalizado ainda. Há um ao fim de cada módulo.', 'info', false);
}

$secao('Tempo de estudo por semana', 'Estimativa em minutos, pelas ações registradas na plataforma. Pausas ' .
    'maiores que 30 minutos não contam, e leitura sem nenhum clique pode ficar de fora.');
if ($d['minutos_total'] > 0) {
    $g = new \core\chart_bar();
    $a = new \core\chart_series('Minutos', array_column($d['semanas'], 'minutos'));
    $a->set_color($azul);
    $g->add_series($a);
    $g->set_legend_options(['display' => false]);
    $g->set_labels(array_column($d['semanas'], 'rotulo'));
    $eixo($g);
    echo $OUTPUT->render_chart($g);
} else {
    echo $OUTPUT->notification('Ainda não há tempo suficiente registrado.', 'info', false);
}

$secao('Aulas concluídas ao longo das semanas', 'Total acumulado de aulas marcadas como feitas.');
if ($d['aulas']['feitas'] > 0) {
    $g = new \core\chart_line();
    $a = new \core\chart_series('Aulas concluídas', array_column($d['semanas'], 'aulas'));
    $a->set_color($azul);
    $g->add_series($a);
    $g->set_legend_options(['display' => false]);
    $g->set_labels(array_column($d['semanas'], 'rotulo'));
    $eixo($g);
    echo $OUTPUT->render_chart($g);
} else {
    echo $OUTPUT->notification('Marque uma aula como feita para ver a curva.', 'info', false);
}

$nomes = $andamento = $medias = [];
foreach ($d['modulos'] as $m) {
    $nomes[] = core_text::substr($m['nome'], 0, 3);
    $total = $m['aulas'] + $m['quizzes'];
    $andamento[] = $total ? round(100 * ($m['lidas'] + $m['respondidos']) / $total) : 0;
    $medias[] = $m['notas'] ? round(array_sum($m['notas']) / count($m['notas']), 1) : null;
}
$barras = function (string $serie, array $valores, array $rotulos) use ($OUTPUT, $azul, $eixo) {
    $g = new \core\chart_bar();
    $a = new \core\chart_series($serie, $valores);
    $a->set_color($azul);
    $g->add_series($a);
    $g->set_labels($rotulos);
    $eixo($g, 100);
    $g->set_legend_options(['display' => false]);
    echo $OUTPUT->render_chart($g);
};
$secao('Andamento por módulo', 'Parte das aulas concluídas e dos questionários respondidos em cada módulo.');
$barras('Andamento (%)', $andamento, $nomes);
if (array_filter($medias, fn($v) => $v !== null)) {
    $secao('Nota média por módulo', 'Mostra apenas módulos com questionário respondido.');
    $tabelamedia = new html_table();
    $tabelamedia->head = ['Módulo', 'Média das melhores notas'];
    foreach ($medias as $i => $media) {
        if ($media !== null) {
            $tabelamedia->data[] = [s(array_values($d['modulos'])[$i]['nome']), $pct($media)];
        }
    }
    echo html_writer::table($tabelamedia);
}

$secao('O que revisar', 'Questionários em que a melhor nota está abaixo de ' . \local_academia\metricas::META . '%.');
if ($d['revisar']) {
    $tabela = new html_table();
    $tabela->head = ['Questionário', 'Melhor nota'];
    foreach (array_slice($d['revisar'], 0, 20) as $q) {
        $tabela->data[] = [html_writer::link(new moodle_url('/mod/quiz/view.php', ['id' => $q['cmid']]),
            s($q['nome'])), $pct($q['melhor'])];
    }
    echo html_writer::table($tabela);
} else {
    echo $OUTPUT->notification($d['tentativas'] ? 'Nada abaixo da meta por enquanto.'
        : 'A lista aparece depois do primeiro questionário.', 'info', false);
}
echo $OUTPUT->footer();
