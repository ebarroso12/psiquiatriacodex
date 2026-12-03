<?php
// Atualiza no banco o texto de questões já importadas, a partir dos arquivos GIFT (mesmo nome e mesma ordem
// de alternativas). Não cria nem apaga questões. Uso: sincronizar_questoes.php [--aplicar]
define('CLI_SCRIPT', true);
require('/opt/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/question/format.php');
require_once($CFG->dirroot . '/question/format/gift/format.php');
\core\session\manager::set_user(get_admin());

$gravar = in_array('--aplicar', $argv, true);
$curso = $DB->get_record('course', ['idnumber' => 'AULAS-120'], '*', MUST_EXIST);
$banco = $DB->get_field('course_modules', 'id', ['course' => $curso->id, 'idnumber' => 'A120-BANCO'], MUST_EXIST);
$contexto = context_module::instance($banco);

$existentes = [];
foreach ($DB->get_records_sql('SELECT q.* FROM {question} q
        JOIN {question_versions} v ON v.questionid = q.id
        JOIN {question_bank_entries} e ON e.id = v.questionbankentryid
        JOIN {question_categories} c ON c.id = e.questioncategoryid
        WHERE c.contextid = ?', [$contexto->id]) as $q) {
    $existentes[$q->name][] = $q;
}

$simples = fn($t) => trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string)$t), ENT_QUOTES)));
$texto = fn($v) => is_array($v) ? $v['text'] : (string)$v;
$arquivos = array_merge(glob('/opt/academia/conteudo/importado-120-aulas/M*/*.gift'),
    glob('/opt/academia/conteudo/banco/[MN]*.gift'), glob('/opt/academia/conteudo/tep/*.gift'));
$vistas = $mudadas = 0;
$problemas = [];
foreach ($arquivos as $arquivo) {
    $formato = new qformat_gift();
    $formato->set_display_progress(false);
    // Blocos separados por linha em branco, sem comentários nem categorias.
    $linhas = preg_grep('~^\s*(//|\$CATEGORY)~', file($arquivo, FILE_IGNORE_NEW_LINES), PREG_GREP_INVERT);
    $blocos = preg_split('/\n\s*\n/', preg_replace('/^\xEF\xBB\xBF/', '', implode("\n", $linhas)));
    foreach (array_filter($blocos, 'trim') as $bloco) {
        $novo = $formato->readquestion(explode("\n", trim($bloco)));
        if (!$novo || ($novo->qtype ?? '') !== 'multichoice') {
            continue;
        }
        $achadas = $existentes[$novo->name] ?? [];
        if (count($achadas) !== 1) {
            $problemas[] = "$novo->name: " . count($achadas) . ' registros';
            continue;
        }
        $atual = reset($achadas);
        $vistas++;
        $alternativas = array_values($DB->get_records('question_answers', ['question' => $atual->id], 'id'));
        $respostas = array_values($novo->answer);
        if (count($alternativas) !== count($respostas)) {
            $problemas[] = "$novo->name: número de alternativas diferente";
            continue;
        }
        $mudou = false;
        $registro = ['id' => $atual->id];
        foreach (['questiontext' => $novo->questiontext, 'generalfeedback' => $novo->generalfeedback ?? ''] as $campo => $v) {
            if ($simples($atual->$campo) !== $simples($texto($v))) {
                $registro[$campo] = s($simples($texto($v)));
                $mudou = true;
            }
        }
        $retornos = array_values($novo->feedback);
        foreach ($alternativas as $i => $alt) {
            // A alternativa correta precisa continuar na mesma posição.
            if (((float)$alt->fraction > 0.9) !== ((float)array_values($novo->fraction)[$i] > 0.9)) {
                $problemas[] = "$novo->name: gabarito em outra posição, não alterada";
                $mudou = false;
                continue 2;
            }
        }
        foreach ($alternativas as $i => $alt) {
            $a = ['id' => $alt->id];
            if ($simples($alt->answer) !== $simples($texto($respostas[$i]))) {
                $a['answer'] = s($simples($texto($respostas[$i])));
            }
            if ($simples($alt->feedback) !== $simples($texto($retornos[$i]))) {
                $a['feedback'] = s($simples($texto($retornos[$i])));
            }
            if (count($a) > 1) {
                $mudou = true;
                if ($gravar) {
                    $DB->update_record('question_answers', (object)$a);
                }
            }
        }
        if ($mudou) {
            $mudadas++;
            mtrace(($gravar ? 'atualizada ' : 'mudaria    ') . $novo->name);
            if ($gravar) {
                $registro['timemodified'] = time();
                $DB->update_record('question', (object)$registro);
                \question_bank::notify_question_edited($atual->id);
            }
        }
    }
}
foreach ($problemas as $p) {
    mtrace("PROBLEMA $p");
}
mtrace(($gravar ? 'SINCRONIZADAS' : 'SIMULACAO') . " vistas=$vistas alteradas=$mudadas problemas=" . count($problemas));
