<?php
// Atualiza o comentário geral de uma questão das aulas. O texto novo vem do stdin.
// uso: atualizar_comentario.php A045-Q2 [enunciado]   (com "enunciado", troca o texto da pergunta)
define('CLI_SCRIPT', true);
require('/opt/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/questionlib.php');
\core\session\manager::set_user(get_admin());

$nome = $argv[1] ?? '';
$texto = trim((string)stream_get_contents(STDIN));
if (!preg_match('/^A\d{3}-Q\d+$/', $nome) || $texto === '') {
    cli_error('uso: atualizar_comentario.php A045-Q2 < texto');
}
$curso = $DB->get_record('course', ['idnumber' => 'AULAS-120'], '*', MUST_EXIST);
$banco = $DB->get_field('course_modules', 'id', ['course' => $curso->id, 'idnumber' => 'A120-BANCO'], MUST_EXIST);
$ids = $DB->get_fieldset_sql('SELECT q.id FROM {question} q
    JOIN {question_versions} v ON v.questionid = q.id
    JOIN {question_bank_entries} e ON e.id = v.questionbankentryid
    JOIN {question_categories} c ON c.id = e.questioncategoryid
    WHERE c.contextid = ? AND q.name = ?', [context_module::instance($banco)->id, $nome]);
if (count($ids) !== 1) {
    cli_error("Questão $nome: " . count($ids) . ' registros.');
}
$campo = ($argv[2] ?? '') === 'enunciado' ? 'questiontext' : 'generalfeedback';
$DB->update_record('question', (object)['id' => $ids[0], $campo => s($texto), 'timemodified' => time()]);
\question_bank::notify_question_edited($ids[0]);
mtrace("Atualizado ($campo): $nome");
