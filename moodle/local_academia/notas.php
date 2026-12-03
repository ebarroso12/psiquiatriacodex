<?php
// Anotação pessoal do aluno em cada aula. GET devolve o texto; POST (com sesskey) grava.
// Cada aluno só lê e grava a própria anotação.
define('AJAX_SCRIPT', true);
require(__DIR__ . '/../../config.php');

$cmid = required_param('cmid', PARAM_INT);
[$curso, $cm] = get_course_and_cm_from_cmid($cmid, 'page');
require_login($curso, false, $cm);
require_capability('mod/page:view', context_module::instance($cm->id));
if ($curso->idnumber !== 'AULAS-120' || !preg_match('/^A120-P-(\d{3})$/', (string)$cm->idnumber, $m)) {
    throw new moodle_exception('invalidcoursemodule');
}
$aula = $m[1];
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');

$registro = $DB->get_record('local_academia_notas', ['userid' => $USER->id, 'aula' => $aula]);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_sesskey();
    $texto = str_replace("\r\n", "\n", (string)required_param('texto', PARAM_RAW));
    $base = optional_param('base', 0, PARAM_INT);
    if (mb_strlen($texto) > 30000) {
        http_response_code(413);
        echo json_encode(['erro' => 'A anotação passou de 30.000 caracteres.']);
        exit;
    }
    // Outro aparelho gravou depois da versão que este carregou: devolve a do servidor, sem sobrescrever.
    if ($registro && $base && (int)$registro->timemodified > $base) {
        http_response_code(409);
        echo json_encode(['conflito' => true, 'texto' => $registro->texto, 'modificado' => (int)$registro->timemodified],
            JSON_UNESCAPED_UNICODE);
        exit;
    }
    $agora = time();
    if (trim($texto) === '') {
        if ($registro) {
            $DB->delete_records('local_academia_notas', ['id' => $registro->id]);
        }
        echo json_encode(['ok' => true, 'modificado' => 0]);
        exit;
    }
    if ($registro) {
        $DB->update_record('local_academia_notas', (object)['id' => $registro->id, 'texto' => $texto, 'timemodified' => $agora]);
    } else {
        $DB->insert_record('local_academia_notas', (object)['userid' => $USER->id, 'aula' => $aula, 'texto' => $texto,
            'timemodified' => $agora]);
    }
    echo json_encode(['ok' => true, 'modificado' => $agora]);
    exit;
}
echo json_encode(['texto' => $registro->texto ?? '', 'modificado' => (int)($registro->timemodified ?? 0)],
    JSON_UNESCAPED_UNICODE);
