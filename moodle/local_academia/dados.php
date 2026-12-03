<?php
// Dados da camada interativa de uma aula: questões comentadas do banco e animações de mecanismo.
// Somente leitura. Exige acesso à própria aula.
define('AJAX_SCRIPT', true);
require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/filelib.php');

$cmid = required_param('cmid', PARAM_INT);
[$curso, $cm] = get_course_and_cm_from_cmid($cmid, 'page');
require_login($curso, false, $cm);
$contexto = context_module::instance($cm->id);
require_capability('mod/page:view', $contexto);
if ($curso->idnumber !== 'AULAS-120' || !preg_match('/^A120-P-(\d{3})$/', (string)$cm->idnumber, $m)) {
    throw new moodle_exception('invalidcoursemodule');
}
$aula = $m[1];
$info = get_fast_modinfo($curso);
$atividades = [];
foreach ($info->get_cms() as $outra) {
    if ($outra->idnumber !== '') {
        $atividades[$outra->idnumber] = $outra;
    }
}

$questoes = [];
if (isset($atividades['A120-BANCO'])) {
    $banco = context_module::instance($atividades['A120-BANCO']->id);
    // Versão mais recente e pronta de cada questão da aula (A = da aula; B = treino).
    $registros = $DB->get_records_sql('SELECT q.id, q.name, q.questiontext, q.questiontextformat,
            q.generalfeedback, q.generalfeedbackformat
        FROM {question} q
        JOIN {question_versions} v ON v.questionid = q.id
        JOIN {question_bank_entries} e ON e.id = v.questionbankentryid
        JOIN {question_categories} c ON c.id = e.questioncategoryid
        WHERE c.contextid = :ctx AND q.qtype = :tipo AND v.status = :pronta
            AND (' . $DB->sql_like('q.name', ':a') . ' OR ' . $DB->sql_like('q.name', ':b') . ')
            AND v.version = (SELECT MAX(v2.version) FROM {question_versions} v2
                WHERE v2.questionbankentryid = e.id AND v2.status = :pronta2)
        ORDER BY q.name', ['ctx' => $banco->id, 'tipo' => 'multichoice', 'pronta' => 'ready', 'pronta2' => 'ready',
            'a' => "A$aula-%", 'b' => "B$aula-%"]);
    $respostas = [];
    if ($registros) {
        [$em, $parametros] = $DB->get_in_or_equal(array_keys($registros));
        foreach ($DB->get_records_select('question_answers', "question $em", $parametros, 'id') as $r) {
            $respostas[$r->question][] = $r;
        }
    }
    $texto = fn($valor, $formato) => trim((string)$valor) === '' ? ''
        : format_text($valor, $formato, ['context' => $contexto, 'filter' => false, 'para' => false]);
    foreach ($registros as $q) {
        $alternativas = [];
        foreach ($respostas[$q->id] ?? [] as $r) {
            $alternativas[] = ['t' => $texto($r->answer, $r->answerformat), 'c' => (float)$r->fraction > 0.9,
                'f' => $texto($r->feedback, $r->feedbackformat)];
        }
        // Só entram questões com exatamente uma alternativa correta.
        if (count($alternativas) > 1 && count(array_filter(array_column($alternativas, 'c'))) === 1) {
            $questoes[] = ['id' => $q->name, 't' => $texto($q->questiontext, $q->questiontextformat),
                'g' => $texto($q->generalfeedback, $q->generalfeedbackformat), 'a' => $alternativas];
        }
    }
}

$animacoes = [];
$visual = $atividades['A120-FARMACOLOGIA-VISUAL'] ?? null;
if ($visual && $visual->modname === 'page' && $visual->uservisible) {
    $pagina = $DB->get_record('page', ['id' => $visual->instance], 'content, revision', MUST_EXIST);
    $html = file_rewrite_pluginfile_urls($pagina->content, 'pluginfile.php',
        context_module::instance($visual->id)->id, 'mod_page', 'content', $pagina->revision);
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?><div>' . $html . '</div>');
    libxml_clear_errors();
    foreach ($doc->getElementsByTagName('section') as $secao) {
        $titulo = $secao->getElementsByTagName('h2')->item(0);
        $video = $secao->getElementsByTagName('video')->item(0);
        if (!$titulo || !$video) {
            continue;
        }
        $arquivo = pathinfo(parse_url($video->getAttribute('src'), PHP_URL_PATH), PATHINFO_FILENAME);
        $textos = [];
        foreach ($secao->getElementsByTagName('p') as $p) {
            if (strpos($doc->saveHTML($p), 'nomediaplugin') === false) {
                $textos[] = clean_text($doc->saveHTML($p), FORMAT_HTML);
            }
        }
        $animacoes[] = ['nome' => $arquivo, 'titulo' => trim($titulo->textContent),
            'url' => $video->getAttribute('src'), 'texto' => implode('', $textos)];
    }
}

// Podcast e imagens gerados para a aula: conteudo/midia/aula-NNN-nome.ext, com legenda em aula-NNN.json.
$midia = [];
$pasta = '/opt/academia/conteudo/midia';
$legendas = is_file("$pasta/aula-$aula.json") ? json_decode(file_get_contents("$pasta/aula-$aula.json"), true) : [];
foreach (glob("$pasta/aula-$aula-*.{m4a,mp3,png,jpg,webp}", GLOB_BRACE) ?: [] as $caminho) {
    $nome = basename($caminho);
    $midia[] = ['tipo' => preg_match('/\.(m4a|mp3)$/', $nome) ? 'audio' : 'imagem',
        'titulo' => $legendas[$nome]['titulo'] ?? '', 'nota' => $legendas[$nome]['nota'] ?? '',
        'capitulos' => $legendas[$nome]['capitulos'] ?? [],
        'url' => (new moodle_url('/local/academia/midia.php', ['cmid' => $cm->id, 'arquivo' => $nome,
            'v' => filemtime($caminho)]))->out(false)];
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
echo json_encode(['questoes' => $questoes, 'animacoes' => $animacoes, 'midia' => $midia],
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
