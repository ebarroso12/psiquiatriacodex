<?php
// Reescreve a anotação do aluno com IA (Gemini, OpenAI ou Claude, conforme a configuração).
// Só POST, com sesskey; limite de pedidos por hora por aluno. Nada é gravado aqui.
define('AJAX_SCRIPT', true);
require(__DIR__ . '/../../config.php');

$cmid = required_param('cmid', PARAM_INT);
[$curso, $cm] = get_course_and_cm_from_cmid($cmid, 'page');
require_login($curso, false, $cm);
require_capability('mod/page:view', context_module::instance($cm->id));
if ($curso->idnumber !== 'AULAS-120' || !preg_match('/^A120-P-\d{3}$/', (string)$cm->idnumber)) {
    throw new moodle_exception('invalidcoursemodule');
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');

function responder(int $codigo, array $dados): void {
    http_response_code($codigo);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(405, ['erro' => 'Método não permitido.']);
}
require_sesskey();
if (!\local_academia\ia::configurada()) {
    responder(503, ['erro' => get_string('iaindisponivel', 'local_academia')]);
}
$texto = trim(str_replace("\r\n", "\n", (string)required_param('texto', PARAM_RAW)));
if (mb_strlen($texto) < 20) {
    responder(400, ['erro' => 'Escreva um pouco mais nas anotações antes de pedir a explicação.']);
}
if (mb_strlen($texto) > \local_academia\ia::MAX_ENTRADA) {
    responder(413, ['erro' => 'As anotações passam de ' . \local_academia\ia::MAX_ENTRADA . ' caracteres. Envie por partes.']);
}
if (!\local_academia\ia::consumir_cota($USER->id)) {
    responder(429, ['erro' => 'Limite de ' . \local_academia\ia::MAX_POR_HORA . ' pedidos por hora atingido. Tente mais tarde.']);
}
try {
    $resposta = \local_academia\ia::explicar($cm->name, $texto);
} catch (moodle_exception $e) {
    responder(502, ['erro' => $e->getMessage()]);
}
responder(200, ['texto' => $resposta]);
