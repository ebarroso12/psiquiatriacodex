<?php
// Funções comuns aos importadores. Identificadores estáveis via idnumber.
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->libdir . '/completionlib.php');
require_once($CFG->libdir . '/resourcelib.php');

function academia_csv(string $arquivo): array {
    $linhas = file($arquivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!$linhas) {
        throw new RuntimeException("CSV ilegível: $arquivo");
    }
    $cabecalho = str_getcsv(preg_replace('/^\xEF\xBB\xBF/', '', array_shift($linhas)), ';', '"', '');
    return array_map(fn($l) => array_combine($cabecalho, str_getcsv($l, ';', '"', '')), $linhas);
}

/** Cria a atividade somente se o idnumber ainda não existir no curso. Retorna [cmid, criada]. */
function academia_modulo(stdClass $curso, string $idnumber, array $dados): array {
    global $DB;
    $existente = $DB->get_field('course_modules', 'id',
        ['course' => $curso->id, 'idnumber' => $idnumber, 'deletioninprogress' => 0]);
    if ($existente) {
        return [(int)$existente, false];
    }
    $info = (object)($dados + [
        'module' => $DB->get_field('modules', 'id', ['name' => $dados['modulename']], MUST_EXIST),
        'cmidnumber' => $idnumber,
        'visible' => 1,
        'visibleoncoursepage' => 1,
        'groupmode' => 0,
        'groupingid' => 0,
        'introeditor' => ['text' => '', 'format' => FORMAT_HTML, 'itemid' => 0],
    ]);
    $criado = add_moduleinfo($info, $curso);
    return [(int)$criado->coursemodule, true];
}
